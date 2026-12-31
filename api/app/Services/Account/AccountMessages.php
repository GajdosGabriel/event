<?php

namespace App\Services\Account;

use App\Jobs\ProcessNoticeEmail;
use App\Jobs\ProcessPosterEmail;
use App\Models\Canal;
use App\Models\CanalEmail;
use App\Models\CanalRelayThread;
use App\Services\Canals\CanalEmails;
use App\Services\Canals\CanalRelay;
use App\Services\Notices\NoticeEmailIntake;
use App\Services\Posters\PosterEmailIntake;
use App\Services\SystemLog\Recorder;

/**
 * Udalosti o e-mailoch z Accountu (`message.*`).
 *
 * Event posiela cez Account maily kanálom; odpoveď alebo nedoručenie sa
 * vracia sem a zapíše sa do `canal_emails` – presne to, čo sa doteraz
 * zadávalo ručne príkazom `app:canal-email`.
 *
 * Vec, ktorá medzičasom zmizla (zmazaný kanál), sa ticho preskočí:
 * Account by inak doručenie opakoval celé hodiny.
 */
class AccountMessages
{
    public function __construct(
        private readonly CanalEmails $emails,
        private readonly CanalRelay $relay,
    ) {}

    /**
     * @param  array<string, mixed>  $conversation
     * @param  array<string, mixed>  $message
     */
    public function handle(string $event, array $conversation, array $message): void
    {
        $id = $conversation['ref']['id'] ?? null;

        // Nový e-mail na kontakt mimo konverzácie — oznamy kanála alebo pozvánka na zverejnenie.
        if ($event === 'message.unassigned') {
            if (app(PosterEmailIntake::class)->enabled() || app(NoticeEmailIntake::class)->enabled()) {
                ProcessPosterEmail::dispatch('unassigned', $conversation, $message);
            }

            return;
        }

        // Odpoveď na vlákno oznamov kanála z e-mailu.
        if (($conversation['ref']['type'] ?? null) === NoticeEmailIntake::ACCOUNT_REF) {
            if ($event === 'message.received' && is_string($id)) {
                ProcessNoticeEmail::dispatch($conversation, $message, $id);
            }

            return;
        }

        // Odpoveď na otázky ku konceptu podujatia z e-mailu.
        if (($conversation['ref']['type'] ?? null) === PosterEmailIntake::ACCOUNT_REF) {
            if ($event === 'message.received' && is_string($id)) {
                ProcessPosterEmail::dispatch('received', $conversation, $message, $id);
            }

            return;
        }

        // Preposlaná otázka alebo správa: konverzácia patrí jednému pisateľovi.
        $thread = ($conversation['ref']['type'] ?? null) === CanalRelay::ACCOUNT_REF
            ? CanalRelayThread::find($id)
            : null;

        $canal = match ($conversation['ref']['type'] ?? null) {
            'canal' => Canal::find($id),
            CanalRelay::ACCOUNT_REF => $thread?->canal,
            default => null,
        };

        if (! $canal) {
            return;
        }

        $contact = CanalEmails::normalize($conversation['contact_email'] ?? null);

        match ($event) {
            'message.received' => $this->received($canal, $contact, $message),
            'message.bounced' => $this->bounced($canal, $contact, $message),
            default => null,
        };

        if ($event === 'message.received' && $thread) {
            $this->relay->forwardReply($thread, $message);
        }
    }

    /** @param array<string, mixed> $message */
    private function received(Canal $canal, ?string $contact, array $message): void
    {
        $from = CanalEmails::normalize($message['from'] ?? null);

        // Odpoveď z adresy, na ktorú sme písali, ju potvrdzuje. Keď odpíše
        // kolega z inej adresy, tú len zaznamenáme – kanálu ju nepridávame.
        if ($from !== null && $from === $contact) {
            $this->emails->recordReply($from);
        }

        Recorder::info('canals', 'email_replied', "Kanál {$canal->name}: odpoveď od {$from}",
            status: 'replied',
            recipient: $from,
            subject: $canal,
            context: ['message' => $message['id'] ?? null, 'kind' => $message['kind'] ?? null],
        );
    }

    /** @param array<string, mixed> $message */
    private function bounced(Canal $canal, ?string $contact, array $message): void
    {
        $address = CanalEmails::normalize($message['to'] ?? null) ?? $contact;

        $this->emails->recordBounce(
            $address,
            ($message['bounce_type'] ?? 'hard') === 'soft' ? CanalEmail::BOUNCE_SOFT : CanalEmail::BOUNCE_HARD,
            $message['error'] ?? null,
        );
    }
}
