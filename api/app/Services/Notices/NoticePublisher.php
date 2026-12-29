<?php

namespace App\Services\Notices;

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\NoticeSource;
use App\Models\User;
use App\Services\Imports\ImportedCanalManager;
use App\Support\LocalDateTime;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Schválené (alebo zo súboru importované) položky programu → oznamy kanála. */
class NoticePublisher
{
    private const DEFAULT_MINUTES = 90;

    /**
     * Položka bez `time` je celodenná. `existing_id` aktualizuje daný oznam,
     * inak sa hľadá rovnaký termín a názov — opakovaný beh nič nezdvojí.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{label?: ?string, url?: ?string}  $source
     * @return array{created: int, updated: int}
     */
    public function publish(Canal $canal, User $user, array $items, array $source = []): array
    {
        return DB::transaction(function () use ($canal, $user, $items, $source) {
            $result = ['created' => 0, 'updated' => 0];

            foreach ($items as $item) {
                [$start, $end] = $this->span($item);
                $event = $this->find($canal, $item, $start);
                $result[$event->exists ? 'updated' : 'created']++;

                $streamUrl = filled($item['stream_url'] ?? null) ? trim((string) $item['stream_url']) : null;
                $recordingUrl = filled($item['recording_url'] ?? null) ? trim((string) $item['recording_url']) : null;

                $meta = $event->meta ?? [];
                $meta['notice'] = [
                    'category' => $item['category'] ?? null,
                    'place' => $item['place'] ?? null,
                    'rsvp' => NoticeRsvp::normalize($item['rsvp'] ?? null),
                    'source_label' => $source['label'] ?? null,
                    'source_url' => $source['url'] ?? null,
                    'stream_url' => $streamUrl,
                    'recording_url' => $recordingUrl,
                    'require_attendance' => ! empty($item['require_attendance']),
                ];

                $event->fill([
                    'format' => Event::FORMAT_NOTICE,
                    'name' => $item['name'],
                    'user_id' => $event->user_id ?? $user->id,
                    'body' => filled($item['note'] ?? null) ? '<p>'.e($item['note']).'</p>' : null,
                    'website' => $streamUrl ?? $event->website,
                    'start_at' => $start,
                    'end_at' => $end,
                    'status' => ModelStatus::Published,
                    'published_at' => $event->published_at ?? now(),
                    'meta' => $meta,
                ])->save();

                if (! empty($item['enable_questions'])) {
                    $event->ensureQuestionBoard();
                }
            }

            return $result;
        });
    }

    /**
     * Automaticky zverejní nájdené termíny zo zdroja oznamov a vyčistí návrh.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{created: int, updated: int}
     */
    public function publishFromSource(NoticeSource $source, array $items, ?string $title = null, ?User $actor = null): array
    {
        if ($items === []) {
            return ['created' => 0, 'updated' => 0];
        }

        $canal = $source->canal()->firstOrFail();
        $author = $actor
            ?? $canal->claimedBy()->first()
            ?? app(ImportedCanalManager::class)->systemOwner();

        if ($author === null) {
            $source->update(['draft' => ['title' => $title, 'items' => $items], 'loaded_at' => now()]);

            return ['created' => 0, 'updated' => 0];
        }

        $label = $title ?: (parse_url($source->url, PHP_URL_HOST) ?: null);

        $result = $this->publish($canal, $author, $items, [
            'label' => $label,
            'url' => $source->url,
        ]);

        $source->update([
            'draft' => null,
            'loaded_at' => now(),
            'published_at' => now(),
            'last_error' => null,
        ]);

        return $result;
    }

    private function find(Canal $canal, array $item, Carbon $start): Event
    {
        if (! empty($item['existing_id'])) {
            // Cudzie ani obyčajné podujatie sa cez toto id prepísať nedá.
            return Event::query()->notices()->where('canal_id', $canal->id)->findOrFail($item['existing_id']);
        }

        return Event::query()->notices()->firstOrNew([
            'canal_id' => $canal->id,
            'start_at' => $start,
            'name' => $item['name'],
        ]);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function span(array $item): array
    {
        $date = $item['date'];
        $endDate = $item['end_date'] ?? null;

        if (empty($item['time'])) {
            return [LocalDateTime::toUtc($date.' 00:00'), LocalDateTime::toUtc(($endDate ?: $date).' 23:59')];
        }

        $start = LocalDateTime::toUtc($date.' '.$item['time']);
        $endTime = $item['end_time'] ?? null;

        if ($endDate || $endTime) {
            $end = LocalDateTime::toUtc(($endDate ?: $date).' '.($endTime ?: $item['time']));

            if ($end->gt($start)) {
                return [$start, $end];
            }
        }

        return [$start, $start->copy()->addMinutes(self::DEFAULT_MINUTES)];
    }
}
