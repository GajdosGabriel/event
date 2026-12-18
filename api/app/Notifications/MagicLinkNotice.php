<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MagicLinkNotice extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $url,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Prihlásenie do '.config('app.name'))
            ->greeting('Dobrý deň,')
            ->line('Kliknutím na tlačidlo nižšie sa prihlásite do svojho účtu bez potreby hesla. Odkaz platí 15 minút.')
            ->action('Prihlásiť sa', $this->url)
            ->line('Ak ste o prihlásenie nežiadali, tento e-mail môžete pokojne ignorovať.');
    }
}
