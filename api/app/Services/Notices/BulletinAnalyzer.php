<?php

namespace App\Services\Notices;

use App\Models\Canal;
use App\Models\Event;
use App\Services\OpenAI\AiUsageRecorder;
use App\Services\OpenAI\ChatGPT;
use App\Services\OpenAI\PromptBulletin;
use App\Support\LocalDateTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Informačný list, webová stránka alebo vložený text → návrh oznamov na
 * schválenie. Nič neukladá.
 *
 * AI len prepisuje, čo v liste stojí; rok, súlad dňa s dátumom, minulé
 * termíny a duplicity rozhoduje kód. Kontakty a úmysly omší z textu odchádzajú
 * ešte pred volaním AI a kontakty sa z jej odpovede čistia znova.
 */
class BulletinAnalyzer
{
    private const MAX_CHARS = 40000;

    /** O koľko dní dozadu smie ukazovať dátum bez roka, kým ho berieme ako budúcoročný. */
    private const PAST_TOLERANCE_DAYS = 60;

    /** Od akej zhody názvov (%) ide pri rovnakom termíne o tú istú položku. */
    private const SAME_SLOT_SIMILARITY = 40;

    /** Prísnejšie, keď sa v ten istý deň líši čas. */
    private const MOVED_SIMILARITY = 75;

    public function __construct(
        private readonly BulletinSource $source,
        private readonly ChatGPT $chatGPT,
        private readonly AiUsageRecorder $usage,
    ) {}

    /** @return array{title: ?string, items: list<array<string, mixed>>} */
    public function analyze(Canal $canal, UploadedFile $file): array
    {
        return $this->analyzeText($canal, $this->source->fromFile($file));
    }

    /** @return array{title: ?string, items: list<array<string, mixed>>} */
    public function analyzeUrl(Canal $canal, string $url): array
    {
        return $this->analyzeText($canal, $this->source->fromUrl($url), fromWeb: true);
    }

    /** @return array{title: ?string, items: list<array<string, mixed>>} */
    public function analyzeText(Canal $canal, string $text, bool $fromWeb = false): array
    {
        $text = Str::limit($this->scrub($this->dropIntentions($text)), self::MAX_CHARS, '');
        $today = CarbonImmutable::now(LocalDateTime::TIMEZONE)->startOfDay();

        $data = $this->usage->within($canal, fn () => $this->chatGPT->extractBulletin($text, $today->toDateString(), $fromWeb));

        return [
            'title' => $this->clean($data['title'] ?? null, 190),
            'items' => $this->items($canal, $data['items'] ?? [], $today),
        ];
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return list<array<string, mixed>>
     */
    public function items(Canal $canal, array $raw, CarbonImmutable $today): array
    {
        $items = [];

        foreach ($raw as $row) {
            $item = is_array($row) ? $this->item($row, $today) : null;

            if ($item !== null) {
                $items[] = $item;
            }
        }

        usort($items, fn (array $a, array $b) => [$a['date'], $a['time']] <=> [$b['date'], $b['time']]);

        return $this->matchExisting($canal, $items);
    }

    /**
     * Uložený návrh pred schválením: od načítania mohli termíny prejsť a
     * položky sa mohli dostať do programu či medzi podujatia.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public function review(Canal $canal, array $items): array
    {
        $today = CarbonImmutable::now(LocalDateTime::TIMEZONE)->toDateString();

        $items = array_map(function (array $item) use ($canal, $today) {
            $warnings = array_values(array_intersect($item['warnings'] ?? [], ['year_fixed', 'weekday_mismatch']));

            if (empty($item['time'])) {
                $warnings[] = 'no_time';
            }

            if ((($item['end_date'] ?? null) ?: $item['date']) < $today) {
                $warnings[] = 'past';
            }

            if ($this->isKnownEvent($canal, $item)) {
                $warnings[] = 'known_event';
            }

            return array_merge($item, ['warnings' => $warnings, 'existing_id' => null]);
        }, $items);

        usort($items, fn (array $a, array $b) => [$a['date'], $a['time']] <=> [$b['date'], $b['time']]);

        return $this->matchExisting($canal, $items);
    }

    /** Plnohodnotné podujatie v ten istý deň s podobným názvom — oznam by ho zdvojil. */
    private function isKnownEvent(Canal $canal, array $item): bool
    {
        return Event::query()
            ->regular()
            ->whereBetween('start_at', [
                LocalDateTime::toUtc($item['date'].' 00:00'),
                LocalDateTime::toUtc($item['date'].' 23:59'),
            ])
            ->get(['id', 'name', 'canal_id'])
            ->contains(function (Event $event) use ($canal, $item) {
                similar_text(mb_strtolower($event->name), mb_strtolower($item['name']), $score);

                return $score >= ((int) $event->canal_id === (int) $canal->id ? 45 : 65);
            });
    }

    /** @return array<string, mixed>|null */
    private function item(array $row, CarbonImmutable $today): ?array
    {
        $name = $this->clean($row['name'] ?? null, 250);
        $day = (int) ($row['day'] ?? 0);
        $month = (int) ($row['month'] ?? 0);

        if ($name === null) {
            return null;
        }

        $written = is_int($row['year'] ?? null) ? $row['year'] : null;
        $weekday = is_int($row['weekday'] ?? null) ? $row['weekday'] : null;
        [$date, $warnings] = $this->resolveDate($day, $month, $written, $weekday, $today);

        if ($date === null) {
            return null;
        }

        $time = preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', (string) ($row['time'] ?? '')) === 1
            ? str_pad((string) $row['time'], 5, '0', STR_PAD_LEFT)
            : null;

        $endDate = null;
        $endDay = (int) ($row['end_day'] ?? 0);
        $endMonth = (int) ($row['end_month'] ?? 0) ?: $month;

        if ($endDay > 0 && checkdate($endMonth, $endDay, $date->year)) {
            $end = $date->setDate($date->year, $endMonth, $endDay);
            $end = $end->lt($date) ? $end->addYear() : $end;
            $endDate = $end->gt($date) ? $end->toDateString() : null;
        }

        if ($time === null) {
            $warnings[] = 'no_time';
        }

        if (($endDate ?? $date->toDateString()) < $today->toDateString()) {
            $warnings[] = 'past';
        }

        return [
            'name' => $name,
            'date' => $date->toDateString(),
            'time' => $time,
            'end_date' => $endDate,
            'note' => $this->clean($row['note'] ?? null, 1000),
            'place' => $this->clean($row['place'] ?? null, 200),
            'category' => in_array($row['category'] ?? null, PromptBulletin::CATEGORIES, true) ? $row['category'] : 'other',
            'rsvp' => NoticeRsvp::normalize($row['rsvp'] ?? null),
            'warnings' => $warnings,
            'existing_id' => null,
        ];
    }

    /**
     * Rok doplní alebo opraví podľa dňa v týždni — listy z konca roka mávajú
     * pri januárových termínoch ešte starý rok.
     *
     * @return array{0: ?CarbonImmutable, 1: list<string>}
     */
    private function resolveDate(int $day, int $month, ?int $written, ?int $weekday, CarbonImmutable $today): array
    {
        $make = fn (int $year) => checkdate($month, $day, $year)
            ? $today->setDate($year, $month, $day)
            : null;

        if ($written !== null) {
            $date = $make($written);
        } else {
            $date = $make($today->year);

            if ($date === null || $date->lt($today->subDays(self::PAST_TOLERANCE_DAYS))) {
                $date = $make($today->year + 1);
            }
        }

        if ($date === null) {
            return [null, []];
        }

        if ($weekday === null || $date->dayOfWeekIso === $weekday) {
            // Napísaný rok, ktorý je dávno preč, je preklep aj bez dňa v týždni.
            return [$date, []];
        }

        foreach ([$date->year + 1, $date->year - 1] as $year) {
            $other = $make($year);

            if ($other !== null && $other->dayOfWeekIso === $weekday && $other->gte($today->subDays(self::PAST_TOLERANCE_DAYS))) {
                return [$other, ['year_fixed']];
            }
        }

        return [$date, ['weekday_mismatch']];
    }

    /**
     * Položky, ktoré kanál už má — z predošlého listu alebo z opakovaného
     * nahratia. Zverejnenie ich aktualizuje, prihlásení ostanú.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function matchExisting(Canal $canal, array $items): array
    {
        if ($items === []) {
            return [];
        }

        $existing = Event::query()
            ->notices()
            ->where('canal_id', $canal->id)
            ->where('start_at', '>=', LocalDateTime::toUtc($items[0]['date'].' 00:00'))
            ->get(['id', 'name', 'start_at', 'meta']);

        $used = [];

        // Najprv zhoda termínu, až potom presunutý čas — presun nesmie zobrať
        // záznam položke, ktorá naň sedí presne.
        foreach ([true, false] as $sameTime) {
            foreach ($items as &$item) {
                if ($item['existing_id'] !== null) {
                    continue;
                }

                $best = null;
                $bestScore = 0.0;

                foreach ($existing as $event) {
                    $local = $event->start_at->copy()->setTimezone(LocalDateTime::TIMEZONE);

                    if (isset($used[$event->id]) || $local->toDateString() !== $item['date']
                        || ($local->format('H:i') === ($item['time'] ?? '00:00')) !== $sameTime) {
                        continue;
                    }

                    similar_text(mb_strtolower($event->name), mb_strtolower($item['name']), $score);

                    // AI tú istú položku zakaždým nazve trochu inak — v rovnakom
                    // termíne preto stačí aj rovnaká skupina.
                    $fits = $sameTime
                        ? $score >= self::SAME_SLOT_SIMILARITY || data_get($event->meta, 'notice.category') === $item['category']
                        : $score >= self::MOVED_SIMILARITY;

                    if ($fits && $score > $bestScore) {
                        [$best, $bestScore] = [$event, $score];
                    }
                }

                if ($best !== null) {
                    $used[$best->id] = true;
                    $item['existing_id'] = $best->id;
                    // Rozhodnutie organizátora o „Prídem" má prednosť pred návrhom AI.
                    $item['rsvp'] = NoticeRsvp::normalize(data_get($best->meta, 'notice.rsvp', $item['rsvp']));
                    $item['warnings'][] = $sameTime ? 'exists' : 'time_changed';
                }
            }
            unset($item);
        }

        return $items;
    }

    /**
     * Úmysly omší („+ Ján a Mária“, „za † rodičov“) nesú mená ľudí. Značky na
     * začiatku riadka či bunky zahodíme hneď; zvyšok má zakázaný prompt.
     */
    private function dropIntentions(string $text): string
    {
        return preg_replace([
            '/(?:^|(?<=\t))[ ]*\+[ ]*(?=\p{L})[^\n\t]*/mu',
            '/\bza[ ]+\+[^\n\t]*/iu',
            '/†[^\n\t]*/u',
        ], '', $text) ?? $text;
    }

    /** E-maily, telefóny a čísla účtov preč. */
    private function scrub(string $text): string
    {
        return (string) preg_replace([
            '/[\p{L}\d._%+\-]+@[\p{L}\d.\-]+\.[\p{L}.\-]+/u',
            '/\b[A-Z]{2}\d{2}(?:[ ]?\d{4}){4,6}\b/',
            '/(?<![\d.])(?:\+\d{3}[ ]?|0)9\d{2}(?:[ ]?\d{3}){2}(?!\d)/',
        ], '', $text);
    }

    private function clean(mixed $value, int $limit): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim((string) preg_replace('/\s+/u', ' ', $this->scrub(strip_tags($value))));

        return $value === '' ? null : Str::limit($value, $limit - 1, '…');
    }
}
