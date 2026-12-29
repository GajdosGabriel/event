<?php

namespace App\Console\Commands;

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\PushSubscription;
use App\Models\Subscription;
use App\Services\Push\WebPushSender;
use Illuminate\Console\Command;

/**
 * Odošle Web Push pripomienku 1–20 minút pred začiatkom live oznamu / webinára.
 */
class NotifyStartingNoticesCommand extends Command
{
    protected $signature = 'app:notices-notify-starting';

    protected $description = 'Odošle Web Push pripomienky pred začiatkom webinárov a live oznamov';

    public function handle(WebPushSender $sender): int
    {
        $now = now();
        $from = $now->copy()->addMinute();
        $until = $now->copy()->addMinutes(20);

        $events = Event::query()
            ->notices()
            ->where('status', ModelStatus::Published->value)
            ->whereBetween('start_at', [$from, $until])
            ->whereNull('meta->notice->starting_notified_at')
            ->with('questionBoard')
            ->get()
            ->filter(function (Event $event) {
                $hasStream = filled(data_get($event->meta, 'notice.stream_url')) || filled($event->website);
                $hasOpenBoard = (bool) $event->questionBoard?->is_open;

                return $hasStream || $hasOpenBoard;
            });

        $notifiedNotices = 0;
        $sentPush = 0;

        foreach ($events as $event) {
            $canalId = (int) $event->canal_id;

            $followerUserIds = Subscription::query()
                ->where('subscribable_type', Canal::class)
                ->where('subscribable_id', $canalId)
                ->whereNotNull('user_id')
                ->whereNull('unsubscribed_at')
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $subscriptions = PushSubscription::query()
                ->where(function ($query) use ($canalId, $followerUserIds) {
                    $query->whereJsonContains('canal_ids', $canalId);

                    if ($followerUserIds !== []) {
                        $query->orWhereIn('user_id', $followerUserIds);
                    }
                })
                ->get();

            $payload = [
                'title' => 'Začína čoskoro: '.$event->name,
                'body' => 'Webinár alebo live program sa začne za pár minút.',
                'url' => '/kanal/'.$canalId,
                'tag' => 'notice-starting-'.$event->id,
            ];

            foreach ($subscriptions as $subscription) {
                if ($sender->send($subscription, $payload)) {
                    $subscription->update(['last_notified_at' => now()]);
                    $sentPush++;
                }
            }

            $meta = $event->meta ?? [];
            $meta['notice']['starting_notified_at'] = now()->toIso8601String();
            $event->forceFill(['meta' => $meta])->save();
            $notifiedNotices++;
        }

        $this->info("Spracovaných oznamov: {$notifiedNotices}, odoslaných push notifikácií: {$sentPush}");

        return self::SUCCESS;
    }
}
