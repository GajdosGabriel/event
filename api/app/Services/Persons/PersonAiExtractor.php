<?php

namespace App\Services\Persons;

use App\Enums\FileType;
use App\Enums\PersonRole;
use App\Models\Event;
use App\Services\OpenAI\AiUsageRecorder;
use App\Services\OpenAI\ChatGPT;
use App\Support\AppSettings;
use App\Support\EventTimeframe;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * AI nad pozvánkou a plagátom budúceho podujatia, pri ktorom pravidlá nenašli
 * nikoho — mená bývajú len v grafike. Každé podujatie najviac raz (kým sa mu
 * nezmení text) a v rámci denného stropu.
 */
class PersonAiExtractor
{
    private const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public function __construct(
        private readonly PersonRegistry $registry,
        private readonly ChatGPT $chatGPT,
    ) {}

    public function enabled(): bool
    {
        return (bool) AppSettings::get('persons.ai.enabled', true) && (string) config('openai.api_key') !== '';
    }

    public function remainingToday(): int
    {
        $used = DB::table('events')->where('persons_ai_at', '>=', now()->startOfDay())->count();

        return max(0, (int) config('persons.ai.daily_limit') - $used);
    }

    /** @return Builder<Event> */
    public function candidates(): Builder
    {
        return EventTimeframe::upcoming(Event::query()->regular(), 'events')
            ->whereIn('events.status', ['published', 'scheduled'])
            ->whereNotNull('persons_checked_at')
            ->whereNull('persons_ai_at')
            ->whereDoesntHave('persons', fn (Builder $q) => $q->where('event_person.confidence', '>=', (int) config('persons.public_confidence'))
                ->where('event_person.role', '<>', PersonRole::Organizer->value))
            ->orderBy('start_at');
    }

    /** Vráti počet priradených osôb; null, keď volanie zlyhalo. */
    public function extract(Event $event): ?int
    {
        // Pred volaním: pád nesmie nechať podujatie vo fronte donekonečna.
        DB::table('events')->where('id', $event->id)->update(['persons_ai_at' => now()]);

        $limit = (int) config('persons.ai.text_limit');
        $poster = (string) data_get($event->meta, 'import.poster_text');
        $text = trim($event->name."\n".Str::limit(trim(strip_tags(str_replace('<', ' <', (string) $event->body))."\n".$poster), $limit, ''));

        try {
            $people = app(AiUsageRecorder::class)->within(
                $event,
                fn () => $this->chatGPT->extractPersons($text, $this->images($event)),
            );
        } catch (Throwable $e) {
            Log::warning('Rozpoznanie osôb cez AI zlyhalo.', ['event_id' => $event->id, 'error' => $e->getMessage()]);

            return null;
        }

        $linked = 0;
        foreach (array_slice($people, 0, 20) as $person) {
            $name = PersonName::parse($person['name']);
            $role = PersonRole::tryFrom($person['role']);
            if ($name === null || $role === null) {
                continue;
            }
            $id = $this->registry->resolve($name, true, (int) $event->canal_id ?: null);
            if ($id === null || DB::table('persons')->where('id', $id)->whereNotNull('ignored_at')->exists()) {
                continue;
            }
            // Existujúcu väzbu (aj ručne odobratú) AI neprepisuje.
            $linked += DB::table('event_person')->insertOrIgnore([
                'event_id' => $event->id,
                'person_id' => $id,
                'role' => $role->value,
                'role_label' => Str::limit(trim((string) ($person['role_label'] ?? '')), 147) ?: null,
                'source' => 'ai',
                // Neistá zhoda ostane pod verejným prahom — na kontrolu.
                'confidence' => ($person['certain'] ?? false) ? 80 : 50,
                'matched_text' => Str::limit($person['name'], 147),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $linked;
    }

    /** @return list<string> hlavné obrázky (plagát) ako data URL */
    private function images(Event $event): array
    {
        $files = $event->files()->where('type', FileType::IMAGE->value)
            ->orderByDesc('is_primary')->orderBy('sort_order')
            ->limit((int) config('persons.ai.images'))->get();

        $urls = [];
        foreach ($files as $file) {
            try {
                $disk = Storage::disk($file->disk ?: 'public');
                $path = $file->large ?: $file->path;
                if (! $disk->exists($path) || $disk->size($path) > (int) config('persons.ai.max_image_bytes')) {
                    continue;
                }
                $binary = (string) $disk->get($path);
                $info = @getimagesizefromstring($binary);
                if (is_array($info) && in_array($info['mime'], self::IMAGE_MIMES, true)) {
                    $urls[] = 'data:'.$info['mime'].';base64,'.base64_encode($binary);
                }
            } catch (Throwable $e) {
                Log::warning('Plagát pre rozpoznanie osôb sa nepodarilo načítať.', ['file_id' => $file->id, 'error' => $e->getMessage()]);
            }
        }

        return $urls;
    }
}
