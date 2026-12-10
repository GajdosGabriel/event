<?php

namespace App\Notifications;

use App\Models\CanalInvitation;
use App\Models\Event;
use App\Notifications\Concerns\SendsViaAccount;
use App\Support\MailText;
use App\Support\PublicUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Kontaktu nespravovaného kanála: zverejnili sme jeho akciu, kanál si môže
 * prevziať (App\Services\Canals\CanalEventOffer). E-mail oznamuje podujatie,
 * o založení kanála nehovorí; pri prvej akcii nového kanála len pridá odkaz
 * pre organizátorov.
 *
 * Technický e-mail, nie kampaň: nedá sa odhlásiť (bez odkazu aj bez hlavičky
 * List-Unsubscribe). Ide cez Account messaging (keď je zapnutý),
 * aby sa nedoručenie vrátilo webhookom a adresa sa vyradila.
 */
class CanalEventPublishedOffer extends Notification implements ShouldQueue
{
    use Queueable, SendsViaAccount;

    public function __construct(
        protected Event $event,
        protected CanalInvitation $invitation,
        protected bool $newCanal = false,
    ) {}

    public function via(object $notifiable): array
    {
        return $this->mailVia($notifiable);
    }

    public function accountRef(object $notifiable): array
    {
        return $this->canalRef($this->event->loadMissing('canal')->canal);
    }

    public function accountKind(): string
    {
        return 'canal.event_offer';
    }

    public function isNewCanal(): bool
    {
        return $this->newCanal;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->event->loadMissing(['canal', 'venue']);

        $event = MailText::name($this->event->name) ?: __('mail.common.event_fallback');
        $url = rtrim((string) config('app.frontend_url'), '/').'/pozvanka/'.$this->invitation->token;
        $when = MailText::range($this->event->start_at, $this->event->end_at);

        $mail = (new MailMessage)
            ->subject(__('mail.canal_event_offer.subject', ['event' => MailText::subjectName($event)]))
            ->greeting(__('mail.common.greeting'))
            ->line(__('mail.canal_event_offer.intro', ['event' => $event, 'site' => (string) config('app.name')]));

        if ($when) {
            $mail->line(__('mail.canal_event_offer.when', ['when' => $when]));
        }

        if ($this->event->venue?->name) {
            $mail->line(__('mail.canal_event_offer.where', ['where' => $this->event->venue->name]));
        }

        $mail
            ->line(__('mail.canal_event_offer.event_link', ['url' => PublicUrl::event($this->event)]))
            ->line(__('mail.canal_event_offer.contact_note'))
            ->line(__('mail.event_signup_organizer.claim_benefits'))
            ->action(__('mail.canal_event_offer.action'), $url);

        // Čo portál ponúka, hovoríme len v prvom kontakte (nový kanál), nie pri
        // každej ďalšej zverejnenej akcii.
        if ($this->newCanal) {
            $mail->line(__('mail.common.for_organizers', ['url' => PublicUrl::forOrganizers()]));
        }

        return $mail
            ->line(__('mail.event_signup_organizer.claim_email_note', ['email' => $this->invitation->email]))
            ->line(__('mail.event_signup_organizer.claim_ignore'));
    }
}
