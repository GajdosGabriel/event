<?php

namespace App\Notifications;

use App\Models\Person;
use App\Models\Subscription;
use App\Support\MailText;
use App\Support\PublicUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Uvítanie po tlačidle „Daj mi vedieť" pri osobe (PersonFollowing::follow). */
class PersonFollowStarted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Person $person,
        protected Subscription $subscription,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.person_follow.subject', ['person' => MailText::subjectName($this->person->name)]))
            ->markdown('mail.person-follow-started', [
                'greeting' => __('mail.common.greeting'),
                'personName' => MailText::name($this->person->name),
                'personUrl' => PublicUrl::person($this->person),
                'unsubscribeUrl' => PublicUrl::unsubscribe((string) $this->subscription->token),
            ]);
    }
}
