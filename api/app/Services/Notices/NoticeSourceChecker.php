<?php

namespace App\Services\Notices;

use App\Models\NoticeSource;
use App\Models\NoticeSourceAssessment;
use App\Services\OpenAI\AiUsageRecorder;
use App\Services\Posters\PosterExtractionException;
use App\Services\SystemLog\Recorder;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Lacná kontrola, či sa web zdroja oznamov zmenil. Text stránky sa porovná
 * hashom; AI sa volá len pri zmene a nájdené budúce termíny sa hneď zverejnia.
 * Každá kontrola sa zapíše do histórie, z ktorej sa odhadne, ako často sa
 * web mení.
 */
class NoticeSourceChecker
{
    /** Pri odhade sa interval zaokrúhli na najbližšiu z týchto hodnôt (dni). */
    private const STEPS = [1, 2, 3, 7, 14, 30];

    /** Od koľkých zmien sa frekvencia odhaduje. */
    private const MIN_CHANGES = 3;

    /** Najviac nových príloh, ktoré sa pri jednej kontrole prečítajú. */
    private const MAX_DOCUMENTS = 2;

    /** Po koľkých zlyhaniach za sebou sa web posúdi znova (presťahoval sa?). */
    private const FAILURES_BEFORE_REASSESS = 5;

    public function __construct(
        private readonly BulletinSource $source,
        private readonly BulletinAnalyzer $analyzer,
        private readonly NoticePublisher $publisher,
        private readonly AiUsageRecorder $usage,
    ) {}

    /**
     * @param  bool  $allowAi  Ak je false, zmena sa nezapíše a zistí sa pri ďalšom behu.
     * @return bool false, ak sa zmena odložila (vyčerpaný limit volaní AI)
     */
    public function check(NoticeSource $source, bool $allowAi = true): bool
    {
        try {
            ['text' => $text, 'main' => $main, 'documents' => $documents] = $this->source->snapshot($source->url);
        } catch (PosterExtractionException $e) {
            return $this->recordFailure($source, $e->getMessage());
        }

        $hash = sha1(preg_replace('/\s+/u', ' ', $main) ?? $main);
        $baseline = $source->content_hash === null;
        $textChanged = ! $baseline && $source->content_hash !== $hash;
        // Prvý uložený zoznam dokumentov je len východisko.
        $newDocuments = $source->documents === null ? [] : array_values(array_diff($documents, $source->documents));
        $changed = $textChanged || $newDocuments !== [];
        // Prvé načítanie: prílohy, ktoré na stránke už sú, môžu niesť aktuálny program,
        // preto sa prečíta posledná z nich (nová zmena to nie je).
        $toRead = $newDocuments !== []
            ? $this->readableDocuments($source, $newDocuments)
            : ($source->documents === null ? $this->readableDocuments($source, $documents, latest: true) : []);

        if (($changed || $toRead !== []) && ! $allowAi) {
            return false;
        }

        $found = 0;
        $aiCalled = false;

        $items = [];
        $title = null;
        $read = [];

        if ($textChanged) {
            try {
                $result = $this->analyze($source, $text);
                $items = $result['items'];
                $title = $result['title'];
                $aiCalled = true;
            } catch (PosterExtractionException|RuntimeException $e) {
                return $this->recordFailure($source, $e->getMessage());
            }
        }

        // Nová príloha (PDF, Word) môže niesť program, ktorý v texte stránky nie je.
        // Nečitateľná príloha kontrolu nezhodí — administrátor dostane odkaz.
        foreach ($toRead as $url) {
            try {
                $result = $this->analyze($source, $this->source->snapshot($url)['text']);
                $items = $this->merge($items, $result['items']);
                $title ??= $result['title'];
                $aiCalled = true;
                $read[] = $url;
            } catch (Throwable $e) {
                Recorder::warning('notices', 'document_failed', 'Prílohu zdroja oznamov sa nepodarilo prečítať.', subject: $source,
                    context: ['url' => $url, 'error' => Str::limit($e->getMessage(), 250)]);
            }
        }

        if ($items !== []) {
            $this->publisher->publishFromSource($source, $items, $title);
        } elseif (! empty($source->draft['items'])) {
            $today = now()->toDateString();
            $pending = array_values(array_filter(
                $source->draft['items'],
                fn (array $item) => (($item['end_date'] ?? null) ?: ($item['date'] ?? '')) >= $today,
            ));

            if ($pending !== []) {
                $this->publisher->publishFromSource($source, $pending, $source->draft['title'] ?? null);
            } else {
                $source->update(['draft' => null]);
            }
        }

        $found = count($items);

        $now = now();

        if ($newDocuments !== []) {
            $source->update([
                'new_document_url' => Str::limit((string) UriResolver::resolve(new Uri($source->url), new Uri($newDocuments[0])), 1000, ''),
                'new_document_at' => $now,
            ]);
        }

        $source->update([
            'documents' => $documents,
            'content_hash' => $hash,
            'last_checked_at' => $now,
            'last_changed_at' => $changed ? $now : $source->last_changed_at,
            'last_error' => null,
        ]);

        $source->checks()->create([
            'checked_at' => $now,
            'changed' => $changed,
            'ai_called' => $aiCalled,
            'found' => $found,
        ]);

        if ($changed || $read !== []) {
            Recorder::info('notices', 'source_changed', $changed ? 'Zdroj oznamov sa zmenil: '.$source->url : 'Prečítané existujúce prílohy zdroja: '.$source->url, subject: $source->canal, status: $found > 0 ? 'found' : 'empty',
                context: ['source_id' => $source->id, 'text_changed' => $textChanged, 'new_documents' => $newDocuments, 'documents_read' => $read, 'found' => $found]);
        }

        // Úvodný odhad ostáva, kým nie je dosť zmien na vlastný.
        if ($estimate = $this->estimate($source)) {
            $source->update(['estimated_interval_days' => $estimate]);
        }

        return true;
    }

    /** @return array{title: ?string, items: list<array<string, mixed>>} budúce termíny z textu */
    private function analyze(NoticeSource $source, string $text): array
    {
        $canal = $source->canal()->firstOrFail();

        $result = $this->usage->from($source->usageSource(), fn () => $this->analyzer->analyzeText($canal, $text, fromWeb: true));

        // Minulé termíny nemá zmysel schvaľovať.
        return [
            'title' => $result['title'],
            'items' => array_values(array_filter($result['items'], fn (array $item) => ! in_array('past', $item['warnings'], true))),
        ];
    }

    /**
     * Nové prílohy, z ktorých vieme vytiahnuť text (PDF, DOCX), ako absolútne adresy.
     *
     * @param  list<string>  $documents
     * @return list<string>
     */
    private function readableDocuments(NoticeSource $source, array $documents, bool $latest = false): array
    {
        $urls = [];

        foreach ($documents as $document) {
            if (preg_match('~\.(pdf|docx|odt)($|\?)~i', $document)) {
                $urls[] = Str::limit((string) UriResolver::resolve(new Uri($source->url), new Uri($document)), 1000, '');
            }
        }

        // Zoznam je zoradený podľa adresy; názvy príloh bývajú s dátumom či číslom, najnovšie sú na konci.
        return $latest ? array_slice($urls, -self::MAX_DOCUMENTS) : array_slice($urls, 0, self::MAX_DOCUMENTS);
    }

    /**
     * Rovnaký termín a názov z textu aj z prílohy je jedna položka.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $more
     * @return list<array<string, mixed>>
     */
    private function merge(array $items, array $more): array
    {
        $seen = [];

        foreach ($items as $item) {
            $seen[$this->key($item)] = true;
        }

        foreach ($more as $item) {
            if (! isset($seen[$this->key($item)])) {
                $items[] = $item;
                $seen[$this->key($item)] = true;
            }
        }

        usort($items, fn (array $a, array $b) => [$a['date'], $a['time']] <=> [$b['date'], $b['time']]);

        return $items;
    }

    private function key(array $item): string
    {
        return $item['date'].'|'.($item['time'] ?? '').'|'.mb_strtolower((string) $item['name']);
    }

    private function recordFailure(NoticeSource $source, string $message): bool
    {
        $now = now();

        $source->update(['last_checked_at' => $now, 'last_error' => Str::limit($message, 250)]);
        $source->checks()->create(['checked_at' => $now, 'failed' => true, 'error' => Str::limit($message, 250)]);

        Recorder::warning('notices', 'source_failed', 'Zdroj oznamov sa nepodarilo skontrolovať: '.$source->url, subject: $source->canal,
            context: ['source_id' => $source->id, 'error' => Str::limit($message, 250)]);

        // Web, ktorý stále zlyháva, sa mohol presťahovať — posúdi sa znova.
        $recent = $source->checks()->latest('checked_at')->latest('id')->limit(self::FAILURES_BEFORE_REASSESS)->pluck('failed');

        if ($recent->count() === self::FAILURES_BEFORE_REASSESS && $recent->every(fn ($failed) => (bool) $failed)) {
            NoticeSourceAssessment::markStale((int) $source->canal_id);
        }

        return true;
    }

    /** Medián odstupov medzi zmenami v dňoch, zaokrúhlený; bez dosť dát null. */
    public function estimate(NoticeSource $source): ?int
    {
        // Zmeny, po ktorých AI nenašla žiadnu budúcu akciu (napr. bočný blok článkov),
        // nie sú skutočnou aktualizáciou oznamov a nesmú skracovať interval kontrol.
        $times = $source->checks()
            ->where('changed', true)
            ->where(fn ($q) => $q->where('ai_called', false)->orWhere('found', '>', 0))
            ->orderBy('checked_at')
            ->pluck('checked_at');

        if ($times->count() < self::MIN_CHANGES) {
            // Ak sa web dlho nezmenil ani pri opakovaných úspešných kontrolách,
            // interval sa postupne natiahne, aby sa nekontroloval zbytočne každý deň.
            $firstCheck = $source->checks()->where('failed', false)->orderBy('checked_at')->value('checked_at');

            if ($firstCheck === null) {
                return null;
            }

            $since = $times->isNotEmpty() ? $times->last() : $firstCheck;
            $quietDays = (int) $since->diffInDays(now());

            if ($quietDays < 7 || $source->checks()->where('failed', false)->count() < 7) {
                return null;
            }

            return collect(self::STEPS)->sortBy(fn (int $step) => abs($step - $quietDays))->first();
        }

        $gaps = [];

        for ($i = 1; $i < $times->count(); $i++) {
            $gaps[] = max(1, $times[$i - 1]->diffInDays($times[$i]));
        }

        sort($gaps);
        $median = $gaps[intdiv(count($gaps), 2)];
        $quietDays = (int) $times->last()->diffInDays(now());
        $target = $quietDays > $median * 2 ? $quietDays : $median;

        return collect(self::STEPS)->sortBy(fn (int $step) => abs($step - $target))->first();
    }
}
