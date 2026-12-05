<?php

namespace App\Console\Commands;

use App\Enums\AdmissionStatus;
use App\Enums\CanalNotificationTopic;
use App\Enums\ModelStatus;
use App\Models\Admission;
use App\Models\Canal;
use App\Models\Event;
use App\Models\EventInterest;
use App\Models\View;
use App\Notifications\EventReactionSummary;
use App\Services\Canals\CanalRecipients;
use App\Services\Canals\CanalTakeover;
use App\Services\Notices\NoticeRsvp;
use App\Services\SystemLog\Recorder;
use App\Support\EventTimeframe;
use App\Support\MailText;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Pri uzavretí prihlasovania (termín uzávierky, inak začiatok akcie) povie
 * organizátorovi, koľko ľudí na akciu cez portál reagovalo. Spravovaný kanál:
 * sumár s menami tímu. Nespravovaný: len počty a ponuka prevzatia na kontakt.
 * Píše sa len o akciách, na ktoré niekto reagoval, a nič sa nedoháňa spätne.
 * Odosielanie zapína `canals.reaction_summary`.
 */
class EventReactionSummaryCommand extends Command
{
    protected $signature = 'app:event-reaction-summary {--dry-run : Len vypíše, komu by sumár odišiel}';

    protected $description = 'Send organizers a summary of reactions when registration closes';

    public function handle(CanalTakeover $takeover, CanalRecipients $recipients): int
    {
        $byCanal = $this->closedEvents()->groupBy('canal_id');

        foreach ($byCanal as $events) {
            $canal = $events->first()->canal;

            if (! $canal) {
                continue;
            }

            $channel = $canal->isManaged()
                ? $this->notifyTeam($canal, $events, $recipients)
                : $this->offerTakeover($canal, $events, $takeover);

            $this->line(sprintf('%s: %d → %s', $canal->name, $events->count(), $channel));
        }

        return self::SUCCESS;
    }

    /**
     * Akcie a oznamy s reakciou, ktorým sa prihlasovanie práve uzavrelo.
     *
     * @return Collection<int, Event>
     */
    private function closedEvents(): Collection
    {
        // Hrubý výber v SQL s rezervou na celodenné akcie, presne rozhodne PHP.
        $from = now()->subHours(EventTimeframe::CLOSING_GRACE_HOURS + 12);

        return Event::query()
            ->with('canal')
            ->whereIn('status', [ModelStatus::Published->value, ModelStatus::Archived->value])
            ->whereNull('reaction_summary_at')
            ->whereRaw('COALESCE(registration_deadline_at, start_at) BETWEEN ? AND ?', [$from, now()])
            ->where(fn ($q) => $q
                ->whereIn('id', EventInterest::query()->select('event_id'))
                ->orWhereIn('id', Admission::query()->where('status', AdmissionStatus::Valid->value)->select('event_id')))
            ->orderBy('start_at')
            ->orderBy('id')
            ->get()
            ->filter(fn (Event $event) => EventTimeframe::registrationJustClosed($event))
            ->values();
    }

    /** @param  Collection<int, Event>  $events */
    private function notifyTeam(Canal $canal, Collection $events, CanalRecipients $recipients): string
    {
        if (! config('canals.reaction_summary') || $this->option('dry-run')) {
            return 'tím kanála'.(config('canals.reaction_summary') ? '' : ' (odosielanie je vypnuté)');
        }

        $rows = $this->rows($events);
        $notice = new EventReactionSummary($canal, $rows);

        $owners = $canal->owners()->whereNotNull('email')->get();
        $enabled = $owners
            ->filter(fn ($owner) => $recipients->mayNotify($canal, $owner, CanalNotificationTopic::Signups, $notice, $canal))
            ->values();

        Notification::send($enabled, $notice);
        $recipients->fanOut($canal, CanalNotificationTopic::Signups, $notice, $owners, $canal);
        $this->markSent($events);
        $this->log($canal, $rows, $enabled->pluck('email')->implode(', ') ?: null, $notice->total());

        return 'tím kanála';
    }

    /** @param  Collection<int, Event>  $events */
    private function offerTakeover(Canal $canal, Collection $events, CanalTakeover $takeover): string
    {
        ['reason' => $reason, 'email' => $contact] = $takeover->contact($canal, $events->first());

        if ($reason !== null) {
            return 'bez kontaktu ('.$reason.')';
        }

        $enabled = (bool) config('canals.reaction_summary');

        if (! $enabled || $this->option('dry-run')) {
            return 'sumár na '.$contact.($enabled ? '' : ' (odosielanie je vypnuté)');
        }

        $rows = $this->rows($events);
        $invitation = $takeover->invitation($canal, $contact);
        $notice = new EventReactionSummary($canal, $rows, $invitation);

        $takeover->send($contact, $notice, $canal);

        $invitation->forceFill(['reaction_summary_at' => now()])->save();
        $this->markSent($events);
        $this->log($canal, $rows, $contact, $notice->total());

        return 'sumár na '.$contact;
    }

    /** @param  Collection<int, Event>  $events */
    private function rows(Collection $events): array
    {
        return $events->map(fn (Event $event) => $this->row($event))->values()->all();
    }

    /** @param  Collection<int, Event>  $events */
    private function markSent(Collection $events): void
    {
        // Bez modelových udalostí a updated_at — na akcii sa nič nezmenilo.
        Event::query()->whereKey($events->modelKeys())->toBase()->update(['reaction_summary_at' => now()]);
        // Mená sú v sumári, denný súhrn ich už neopakuje.
        EventInterest::query()->whereIn('event_id', $events->modelKeys())->whereNull('organizer_notified_at')
            ->update(['organizer_notified_at' => now()]);
    }

    /** @return array{event_id: int, name: string, date: string, attend: int, interest: int, tickets: int, views: int, names: list<string>, people: string} */
    private function row(Event $event): array
    {
        $interests = EventInterest::query()->where('event_id', $event->id)->orderBy('id')->get();
        // Len hlavné miesta — workshop by toho istého človeka zarátal druhýkrát.
        $admissions = Admission::query()
            ->mainSeats($event->id)
            ->with('ticket')
            ->orderBy('id')
            ->get();
        // Pri ozname s „Prídem" je zápis prísľub účasti, inak len záujem.
        $attending = $event->format === Event::FORMAT_NOTICE && NoticeRsvp::of($event) === NoticeRsvp::ATTEND;

        $interested = $interests->map(fn (EventInterest $i) => trim($i->name.($i->email ? " ({$i->email})" : '')));
        $holders = $admissions
            ->map(fn (Admission $a) => trim((string) ($a->attendee_name ?: $a->ticket?->holder_name)))->filter();
        $people = array_filter([
            ($attending ? 'Prídu' : 'Záujem') => $interested->implode(', '),
            'Vstupenky' => $holders->implode(', '),
        ]);

        return [
            'event_id' => (int) $event->id,
            'name' => $event->name,
            'date' => (string) MailText::day($event->start_at),
            'attend' => $attending ? $interests->count() : 0,
            'interest' => $attending ? 0 : $interests->count(),
            'tickets' => $admissions->count(),
            'views' => View::query()
                ->where('viewable_type', $event->getMorphClass())
                ->where('viewable_id', $event->id)
                ->count(),
            'names' => $interested->concat($holders)->values()->all(),
            'people' => collect($people)->map(fn (string $names, string $label) => "{$label}: {$names}")->implode('; '),
        ];
    }

    /**
     * Do denníka aj s menami — vidí ich len administrátor; nespravovanému
     * kanálu e-mail mená neposiela.
     *
     * @param  list<array{event_id: int, name: string, date: string, people: string}>  $rows
     */
    private function log(Canal $canal, array $rows, ?string $recipient, int $total): void
    {
        $context = [];

        foreach ($rows as $row) {
            $context["{$row['name']} ({$row['date']}) #{$row['event_id']}"] = $row['people'];
        }

        Recorder::info('canals', 'reaction_summary', sprintf('%s: reakcií na skončené akcie %d', $canal->name, $total),
            status: 'ok',
            recipient: $recipient,
            subject: $canal,
            context: $context,
        );
    }
}
