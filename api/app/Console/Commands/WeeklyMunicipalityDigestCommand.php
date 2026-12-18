<?php

namespace App\Console\Commands;

use App\Enums\ModelStatus;
use App\Models\EmailSuppression;
use App\Models\Event;
use App\Models\Municipality;
use App\Models\Subscription;
use App\Notifications\WeeklyMunicipalityDigest;
use App\Support\PublicUrl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Týždenný e-mailový prehľad podujatí pre odoberané mestá („Tento víkend u vás").
 * Ak v danom meste v najbližších 7 dňoch nie je žiadne podujatie, e-mail sa neodošle.
 */
class WeeklyMunicipalityDigestCommand extends Command
{
    protected $signature = 'app:weekly-digest';

    protected $description = 'Odošle týždenný prehľad nadchádzajúcich podujatí odberateľom miest.';

    public function handle(): int
    {
        $now = now();
        $until = $now->copy()->addDays(7);

        $municipalityIds = Subscription::query()
            ->active()
            ->where('subscribable_type', Municipality::class)
            ->distinct()
            ->pluck('subscribable_id');

        $sent = 0;

        foreach ($municipalityIds as $municipalityId) {
            $municipality = Municipality::query()->find($municipalityId);
            if (! $municipality instanceof Municipality) {
                continue;
            }

            $ids = Municipality::cityWithDistrictIds((int) $municipality->id);

            $events = Event::query()
                ->regular()
                ->where('status', ModelStatus::Published->value)
                ->whereNotNull('start_at')
                ->whereBetween('start_at', [$now, $until])
                ->whereHas('venue', fn ($v) => $v->whereIn('village_id', $ids))
                ->with(['venue.municipality'])
                ->orderBy('start_at')
                ->limit(15)
                ->get();

            if ($events->isEmpty()) {
                continue;
            }

            $subscriptions = Subscription::query()
                ->active()
                ->where('subscribable_type', Municipality::class)
                ->where('subscribable_id', $municipality->id)
                ->where(fn ($q) => $q->whereNull('notified_at')->orWhere('notified_at', '<', $now->copy()->subDays(6)))
                ->get();

            foreach ($subscriptions as $subscription) {
                if (EmailSuppression::bounced((string) $subscription->email)) {
                    continue;
                }

                $mail = new WeeklyMunicipalityDigest(
                    $municipality,
                    $events,
                    PublicUrl::unsubscribe((string) $subscription->token),
                );

                if (is_string($subscription->locale) && $subscription->locale !== '') {
                    $mail->locale($subscription->locale);
                }

                Notification::route('mail', $subscription->email)->notify($mail);
                $subscription->forceFill(['notified_at' => $now])->save();
                $sent++;
            }
        }

        $this->info("Weekly digest sent: {$sent}");

        return self::SUCCESS;
    }
}
