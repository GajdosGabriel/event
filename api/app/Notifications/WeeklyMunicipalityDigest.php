<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\Municipality;
use App\Support\EventDateRange;
use App\Support\PublicUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class WeeklyMunicipalityDigest extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, Event>  $events
     */
    public function __construct(
        private readonly Municipality $municipality,
        private readonly Collection $events,
        private readonly string $unsubscribeUrl,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $city = $this->municipality->shortname;

        $mail = (new MailMessage)
            ->subject("Tento týždeň v meste {$city} — ".config('app.name'))
            ->greeting("Podujatia na najbližší týždeň ({$city})")
            ->line('Vybrali sme pre vás nadchádzajúce podujatia vo vašom meste na najbližších 7 dní:');

        foreach ($this->events->take(10) as $event) {
            $when = EventDateRange::label($event->start_at, $event->end_at) ?? '';
            $place = $event->venue?->name ? ' · '.$event->venue->name : '';
            $mail->line("• **{$event->name}** — {$when}{$place} (".PublicUrl::event($event).')');
        }

        return $mail
            ->action("Všetky podujatia v meste {$city}", PublicUrl::municipality($this->municipality))
            ->line('Ak už tento týždenný prehľad nechcete dostávať, môžete sa jedným klikom odhlásiť: '.$this->unsubscribeUrl);
    }
}
