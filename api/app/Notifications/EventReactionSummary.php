<?php

namespace App\Notifications;

use App\Models\Canal;
use App\Models\CanalInvitation;
use App\Notifications\Channels\BellChannel;
use App\Notifications\Concerns\SendsViaAccount;
use App\Support\DashboardUrl;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sumár pri uzavretí prihlasovania (app:event-reaction-summary). Tím spravovaného kanála dostane
 * aj mená. S pozvánkou ide na kontakt nespravovaného kanála s ponukou
 * prevzatia — len počty, adresát ešte nie je overený organizátor.
 */
class EventReactionSummary extends Notification implements ShouldQueue
{
    use Queueable, SendsViaAccount;

    /** @param  list<array{event_id: int, name: string, date: string, attend: int, interest: int, tickets: int, views: int, names: list<string>}>  $rows */
    public function __construct(
        public Canal $canal,
        public array $rows,
        public ?CanalInvitation $invitation = null,
    ) {}

    public function via(object $notifiable): array
    {
        return [BellChannel::class, ...$this->mailVia($notifiable)];
    }

    public function accountRef(object $notifiable): array
    {
        return $this->canalRef($this->canal);
    }

    public function accountKind(): string
    {
        return 'canal.signup_offer';
    }

    /** Reakcie spolu; zobrazenia medzi ne nepatria. */
    public function total(): int
    {
        return array_sum(array_column($this->rows, 'attend'))
            + array_sum(array_column($this->rows, 'interest'))
            + array_sum(array_column($this->rows, 'tickets'));
    }

    public function toBell(object $notifiable): array
    {
        return [
            'message' => __('mail.reaction_summary.subject', ['count' => $this->total()]),
            'link' => '/dashboard/events/'.$this->rows[0]['event_id'].'/attendees',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $claim = $this->invitation !== null;
        $site = (string) config('app.name');
        $canal = MailText::name($this->canal->name) ?: __('mail.canal_invitation.canal_fallback');

        $mail = (new MailMessage)
            ->subject(__('mail.reaction_summary.subject', ['count' => $this->total()]))
            ->greeting(__('mail.common.greeting'))
            ->line(__('mail.reaction_summary.intro', ['canal' => $canal, 'site' => $site]));

        foreach ($this->rows as $row) {
            $facts = collect(['attend', 'interest', 'tickets', 'views'])
                ->filter(fn (string $key) => $row[$key] > 0)
                ->map(fn (string $key) => __('mail.reaction_summary.'.$key, ['count' => $row[$key]]))
                ->implode(', ');

            $mail->line(__('mail.reaction_summary.row', [
                'name' => MailText::name($row['name']),
                'date' => $row['date'],
                'facts' => $facts,
            ]));

            if (! $claim && $row['names'] !== []) {
                $mail->line(__('mail.notice_attendance.people', [
                    'people' => collect($row['names'])->map(fn (string $name) => MailText::name($name))->implode(', '),
                ]));
            }
        }

        if (! $claim) {
            return $mail->action(
                __('mail.notice_attendance.action'),
                DashboardUrl::base().'/events/'.$this->rows[0]['event_id'].'/attendees',
            );
        }

        return $mail
            ->line(__('mail.reaction_summary.claim_intro', ['canal' => $canal, 'site' => $site]))
            ->line(__('mail.reaction_summary.claim_benefits'))
            ->action(
                __('mail.reaction_summary.claim_action'),
                rtrim((string) config('app.frontend_url'), '/').'/pozvanka/'.$this->invitation->token,
            )
            ->line(__('mail.event_signup_organizer.claim_email_note', ['email' => $this->invitation->email]))
            ->line(__('mail.event_signup_organizer.claim_ignore'));
    }
}
