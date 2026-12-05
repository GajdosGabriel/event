<?php

namespace App\Console\Commands;

use App\Enums\CanalNotificationTopic;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\CanalInvitation;
use App\Models\Event;
use App\Models\EventInterest;
use App\Notifications\NoticeAttendanceDigest;
use App\Services\Canals\CanalRecipients;
use App\Services\Canals\CanalTakeover;
use App\Services\SystemLog\Recorder;
use App\Services\Tickets\EventSignup;
use App\Support\EventTimeframe;
use App\Support\MailText;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Raz denne povie organizátorom, kto nové prisľúbil účasť na ich oznamoch.
 * Spravovaný kanál dostane súhrn tímu; nespravovaný ponuku prevzatia na
 * kontakt — len keď je zapnutá `canals.notice_attendance_offer`, najviac raz
 * za EventSignup::OFFER_COOLDOWN_DAYS na adresu.
 */
class NoticeAttendanceDigestCommand extends Command
{
    protected $signature = 'app:notice-attendance-digest {--dry-run : Len vypíše, komu by súhrn odišiel}';

    protected $description = 'Notify organizers about new attendance on their notices';

    public function handle(CanalRecipients $recipients, CanalTakeover $takeover): int
    {
        $upcoming = EventTimeframe::upcoming(Event::query()->notices(), 'events')
            ->where('events.status', ModelStatus::Published->value)
            ->select('events.id');

        $byCanal = EventInterest::query()
            ->whereNull('organizer_notified_at')
            ->whereIn('event_id', $upcoming)
            ->with('event.canal')
            ->orderBy('id')
            ->get()
            // O práve uzavretej akcii píše sumár (app:event-reaction-summary).
            ->reject(fn (EventInterest $interest) => config('canals.reaction_summary')
                && EventTimeframe::registrationJustClosed($interest->event))
            ->groupBy(fn (EventInterest $interest) => $interest->event->canal_id);

        foreach ($byCanal as $interests) {
            $canal = $interests->first()->event->canal;

            if (! $canal) {
                continue;
            }

            $channel = $canal->isManaged()
                ? $this->notifyTeam($canal, $interests, $recipients)
                : $this->offerTakeover($canal, $interests, $takeover);

            $this->line(sprintf('%s: %d → %s', $canal->name, $interests->count(), $channel));
        }

        return self::SUCCESS;
    }

    /** @param  Collection<int, EventInterest>  $interests */
    private function notifyTeam(Canal $canal, Collection $interests, CanalRecipients $recipients): string
    {
        if ($this->option('dry-run')) {
            return 'tím kanála';
        }

        $notice = new NoticeAttendanceDigest($canal, $this->rows($interests));

        $owners = $canal->owners()->whereNotNull('email')->get();
        $enabled = $owners
            ->filter(fn ($owner) => $recipients->mayNotify($canal, $owner, CanalNotificationTopic::Signups, $notice, $canal))
            ->values();

        Notification::send($enabled, $notice);
        $recipients->fanOut($canal, CanalNotificationTopic::Signups, $notice, $owners, $canal);
        $this->markNotified($interests);
        $this->log($canal, $notice->rows, $enabled->pluck('email')->implode(', ') ?: null, 'tím kanála');

        return 'tím kanála';
    }

    /** @param  Collection<int, EventInterest>  $interests */
    private function offerTakeover(Canal $canal, Collection $interests, CanalTakeover $takeover): string
    {
        ['reason' => $reason, 'email' => $contact] = $takeover->contact($canal, $interests->first()->event);

        if ($reason !== null) {
            return 'bez kontaktu ('.$reason.')';
        }

        // Neoznačené ostávajú — po zapnutí odídu, ak akcia ešte len bude.
        if (! config('canals.notice_attendance_offer')) {
            return 'ponuka prevzatia je vypnutá';
        }

        $recent = CanalInvitation::query()
            ->where('email', $contact)
            ->where('signup_notified_at', '>', now()->subDays(EventSignup::OFFER_COOLDOWN_DAYS))
            ->exists();

        if ($recent) {
            return 'ponuka odišla nedávno';
        }

        if ($this->option('dry-run')) {
            return 'ponuka prevzatia na '.$contact;
        }

        $invitation = $takeover->invitation($canal, $contact);
        $notice = new NoticeAttendanceDigest($canal, $this->rows($interests), $invitation);
        $takeover->send($contact, $notice, $canal);
        $invitation->forceFill(['signup_notified_at' => now()])->save();
        $this->markNotified($interests);
        $this->log($canal, $notice->rows, $contact, 'ponuka prevzatia, bez mien v e-maile');

        return 'ponuka prevzatia';
    }

    /**
     * @param  Collection<int, EventInterest>  $interests
     * @return list<array{event_id: int, name: string, date: string, count: int, people: list<string>}>
     */
    private function rows(Collection $interests): array
    {
        return $interests->groupBy('event_id')
            ->sortBy(fn (Collection $group) => $group->first()->event->start_at)
            ->map(fn (Collection $group) => [
                'event_id' => (int) $group->first()->event_id,
                'name' => $group->first()->event->name,
                'date' => (string) MailText::day($group->first()->event->start_at),
                'count' => $group->count(),
                'people' => $group->map(fn (EventInterest $i) => trim($i->name.($i->email ? " ({$i->email})" : '')))->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Záznam do denníka: komu súhrn išiel a kto sa prihlásil. Mená vidí len
     * administrátor — aj keď ich e-mail nespravovanému kanálu neobsahuje.
     *
     * @param  list<array{event_id: int, name: string, date: string, count: int, people: list<string>}>  $rows
     */
    private function log(Canal $canal, array $rows, ?string $recipient, string $kind): void
    {
        $context = ['druh' => $kind];

        foreach ($rows as $row) {
            $context["{$row['name']} ({$row['date']}) #{$row['event_id']}"] = implode(', ', $row['people']);
        }

        Recorder::info('canals', 'attendance_digest', sprintf('%s: noví prihlásení %d', $canal->name, array_sum(array_column($rows, 'count'))),
            status: 'ok',
            recipient: $recipient,
            subject: $canal,
            context: $context,
        );
    }

    /** @param  Collection<int, EventInterest>  $interests */
    private function markNotified(Collection $interests): void
    {
        EventInterest::query()->whereKey($interests->modelKeys())->update(['organizer_notified_at' => now()]);
    }
}
