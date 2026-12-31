<?php

namespace App\Notifications;

use App\Notifications\Channels\AccountMailChannel;
use App\Services\Notices\NoticeEmailIntake;
use App\Support\DashboardUrl;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Potvrdenie po automatickom zverejnení oznamov z e-mailu (NoticeEmailIntake).
 * Posiela sa výhradne odosielateľovi (`$from`), nikdy nie Reply-All,
 * a viaže konverzáciu v Accounte na `notice_email` pre prípadné opravy.
 */
class NoticeEmailReply extends Notification implements ShouldQueue
{
    use Queueable;

    private const MAX_LISTED = 15;

    /** @param list<array<string, mixed>> $items */
    public function __construct(
        public readonly int $canalId,
        public readonly string $canalName,
        public readonly string $conversationId,
        public readonly int $created,
        public readonly int $updated,
        public readonly array $items,
        public readonly string $subject = '',
    ) {}

    public function via(object $notifiable): array
    {
        return [AccountMailChannel::class];
    }

    public function accountRef(object $notifiable): array
    {
        return [
            'type' => NoticeEmailIntake::ACCOUNT_REF,
            'id' => (string) $this->canalId,
            'label' => Str::limit('Oznamy z e-mailu: '.$this->canalName, 250, ''),
            'url' => null,
        ];
    }

    public function accountConversation(): string
    {
        return $this->conversationId;
    }

    public function accountKind(): string
    {
        return 'notices.email_reply';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = trim($this->subject) !== ''
            ? (str_starts_with(mb_strtolower($this->subject), 're:') ? $this->subject : 'Re: '.$this->subject)
            : __('mail.notice_email.subject', ['canal' => $this->canalName]);

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting(__('mail.common.greeting'))
            ->line(__('mail.notice_email.intro', [
                'canal' => $this->canalName,
                'created' => $this->created,
                'updated' => $this->updated,
            ]));

        foreach (array_slice($this->items, 0, self::MAX_LISTED) as $item) {
            $mail->line($this->formatItem($item));
        }

        $remaining = count($this->items) - self::MAX_LISTED;
        if ($remaining > 0) {
            $mail->line(__('mail.notice_email.more', ['count' => $remaining]));
        }

        $url = DashboardUrl::base().'/canals/'.$this->canalId.'/bulletin';

        return $mail
            ->action(__('mail.notice_email.action'), $url)
            ->line(__('mail.notice_email.reply_hint'));
    }

    /** @param array<string, mixed> $item */
    private function formatItem(array $item): string
    {
        $date = (string) ($item['date'] ?? '');
        $time = trim((string) ($item['time'] ?? ''));

        try {
            $formattedDate = $date !== '' ? Carbon::createFromFormat('Y-m-d', $date)->format('j. n. Y') : $date;
        } catch (\Throwable) {
            $formattedDate = $date;
        }

        $when = $time !== '' ? trim($formattedDate.' '.$time) : $formattedDate;
        $place = trim((string) ($item['place'] ?? ''));
        $suffix = $place !== '' ? ' ('.$place.')' : '';

        return '- **'.$when.'** – '.($item['name'] ?? '').$suffix;
    }
}
