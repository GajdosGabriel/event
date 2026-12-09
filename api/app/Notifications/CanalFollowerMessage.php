<?php

namespace App\Notifications;

use App\Models\Canal;
use App\Models\Subscription;
use App\Support\MailText;
use App\Support\PublicUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Správa správcu kanála jeho sledovateľom (CanalContacts::messageFollowers).
 *
 * Chodí len tým, čo si e-maily vypýtali sami — tichí sledovatelia z importu
 * ich nedostanú. Každá správa má odkaz na odhlásenie.
 */
class CanalFollowerMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Canal $canal,
        protected Subscription $subscription,
        protected string $subject,
        protected string $body,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(MailText::subjectName($this->canal->name).': '.$this->subject)
            ->markdown('mail.canal-follower-message', [
                'greeting' => __('mail.common.greeting'),
                'canalName' => MailText::name($this->canal->name),
                'lines' => preg_split('/\R{2,}/', trim($this->body)) ?: [],
                'canalUrl' => PublicUrl::canal($this->canal),
                'unsubscribeUrl' => PublicUrl::unsubscribe((string) $this->subscription->token),
            ]);
    }
}
