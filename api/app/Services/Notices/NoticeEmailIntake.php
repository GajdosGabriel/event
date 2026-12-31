<?php

namespace App\Services\Notices;

use App\Enums\CanalEmailStatus;
use App\Models\Canal;
use App\Models\CanalEmail;
use App\Models\EmailSuppression;
use App\Models\User;
use App\Notifications\NoticeEmailReply;
use App\Services\Account\AccountClient;
use App\Services\Canals\CanalEmails;
use App\Services\Imports\ImportedCanalManager;
use App\Services\OpenAI\AiUsageRecorder;
use App\Services\Posters\PosterExtractionException;
use App\Services\SystemLog\Recorder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Oznamy kanála poslané e-mailom z overenej adresy zboru/farnosti na
 * prijímaciu schránku portálu (`services.poster_email.inbox`).
 *
 * Správa z overenej adresy kanála prejde rozborom textu, príloh (PDF/DOCX/ODT)
 * aj priamo odkazovaných dokumentov a budúce termíny sa hneď zverejnia
 * (NoticePublisher). Odosielateľ dostane krátke potvrdenie len na svoju adresu
 * (`NoticeEmailReply`), nikdy nie Reply-All. Odpoveď v tom istom vlákne sa
 * cez `ref.type = notice_email` vráti sem ako oprava/doplnenie.
 */
class NoticeEmailIntake
{
    public const ACCOUNT_REF = 'notice_email';

    private const MAX_ATTACHMENT_BYTES = 12 * 1024 * 1024;

    private const MAX_ATTACHMENTS = 3;

    private const MAX_LINKED_DOCUMENTS = 2;

    private const ATTACHMENT_EXTENSIONS = ['pdf', 'docx', 'odt'];

    private const MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.oasis.opendocument.text' => 'odt',
    ];

    private const MIN_TEXT = 30;

    private const PER_SENDER_DAILY = 10;

    private const GLOBAL_DAILY = 100;

    public function __construct(
        private readonly BulletinSource $source,
        private readonly BulletinAnalyzer $analyzer,
        private readonly NoticePublisher $publisher,
        private readonly AccountClient $account,
        private readonly AiUsageRecorder $usage,
        private readonly ImportedCanalManager $canalManager,
    ) {}

    public function enabled(): bool
    {
        return (bool) config('services.poster_email.enabled') && $this->account->messagingEnabled();
    }

    /**
     * Nový e-mail mimo konverzácie. Vráti `true`, ak ho tento príjem vybavil
     * (alebo už bol v minulosti vybavený); `false` znamená nechať ho ďalej
     * pre `PosterEmailIntake`.
     *
     * @param  array<string, mixed>  $conversation
     * @param  array<string, mixed>  $message
     */
    public function unassigned(array $conversation, array $message): bool
    {
        $conversationId = (string) ($conversation['id'] ?? '');
        $from = $this->sender($message);

        if (! $this->enabled() || $conversationId === '' || $from === null || ! $this->fromInbox($conversation)) {
            return false;
        }

        $canal = $this->resolveCanal($from);

        if ($canal === null) {
            return false;
        }

        return $this->process($canal, $from, $conversationId, $message);
    }

    /**
     * Odpoveď odosielateľa v konverzácii priradenej ku kanálu (`notice_email`).
     *
     * @param  array<string, mixed>  $conversation
     * @param  array<string, mixed>  $message
     */
    public function received(Canal $canal, array $conversation, array $message): bool
    {
        $conversationId = (string) ($conversation['id'] ?? '');
        $from = $this->sender($message);

        if (! $this->enabled() || $conversationId === '' || $from === null) {
            return false;
        }

        if (! $this->isVerifiedForCanal($canal, $from)) {
            Recorder::warning('notices', 'email_unauthorized_reply', 'Neoverená odpoveď na vlákno oznamov: '.($canal->name ?? $canal->id),
                status: 'unauthorized',
                recipient: $from,
                subject: $canal,
                context: ['message' => $message['id'] ?? null, 'conversation' => $conversationId],
            );

            return false;
        }

        return $this->process($canal, $from, $conversationId, $message);
    }

    /**
     * Vyhľadá práve jeden aktívny kanál, ktorému patrí overená adresa.
     * Pri viacerých kanáloch sa nič nezverejní naslepo.
     */
    public function resolveCanal(string $from): ?Canal
    {
        $canals = $this->verifiedCanals($from);

        if ($canals->count() === 1) {
            return $canals->first();
        }

        if ($canals->count() > 1) {
            Recorder::info('notices', 'email_ambiguous', 'Overená adresa patrí viacerým kanálom — oznamy z e-mailu neboli zverejnené.',
                status: 'ambiguous',
                recipient: $from,
                context: ['canal_ids' => $canals->pluck('id')->all()],
            );
        }

        return null;
    }

    private function isVerifiedForCanal(Canal $canal, string $from): bool
    {
        return ! $canal->trashed() && $this->verifiedCanals($from)->contains('id', $canal->id);
    }

    /** @return Collection<int, Canal> */
    private function verifiedCanals(string $from)
    {
        $canals = CanalEmail::query()
            ->where('email', $from)
            ->where('status', CanalEmailStatus::Verified)
            ->whereNull('pending_at')
            ->with('canal')
            ->get()
            ->pluck('canal')
            ->filter(fn ($canal) => $canal instanceof Canal && ! $canal->trashed())
            ->unique('id')
            ->values();

        if ($canals->isNotEmpty()) {
            return $canals;
        }

        $user = User::query()
            ->where('email', $from)
            ->whereNotNull('email_verified_at')
            ->first();

        if ($user === null) {
            return collect();
        }

        return $user->canals()->get()->unique('id')->values();
    }

    private function resolveAuthor(Canal $canal, string $from): ?User
    {
        return $canal->users()->where('email', $from)->first()
            ?? $canal->claimedBy()->first()
            ?? $this->canalManager->systemOwner();
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function process(Canal $canal, string $from, string $conversationId, array $message): bool
    {
        $messageId = $this->messageId($message);

        if ($messageId !== null && Cache::has($this->cacheKey($messageId))) {
            return true;
        }

        if (! $this->withinLimits($from)) {
            Recorder::info('notices', 'email_limited', 'Prekročený denný limit oznamov z e-mailu.',
                status: 'limited',
                recipient: $from,
                subject: $canal,
                context: ['message' => $messageId],
            );

            return false;
        }

        $subject = trim((string) ($message['subject'] ?? ''));
        $body = $this->messageText($message);
        $html = (string) ($message['html'] ?? '');

        $attachments = $this->attachments($message);
        $documentUrls = $this->documentUrls($body, $html);

        try {
            if ($attachments === [] && $documentUrls === [] && ! $this->looksLikeBulletin($subject."\n".$body)) {
                return false;
            }

            $items = [];
            $title = null;
            $documentsRead = [];

            $combinedBody = $subject !== '' ? trim($subject."\n\n".$body) : $body;

            if (mb_strlen($combinedBody) >= self::MIN_TEXT) {
                try {
                    $result = $this->analyze($canal, $combinedBody, fromWeb: false);
                    $items = $this->merge($items, $result['items']);
                    $title ??= $result['title'];
                } catch (PosterExtractionException|Throwable $e) {
                    Recorder::warning('notices', 'email_body_failed', 'Text e-mailu s oznamami sa nepodarilo analyzovať.',
                        subject: $canal,
                        recipient: $from,
                        context: ['message' => $messageId, 'error' => Str::limit($e->getMessage(), 250)],
                    );
                }
            }

            foreach ($attachments as $file) {
                try {
                    $text = $this->source->fromFile($file);
                    $result = $this->analyze($canal, $text, fromWeb: false);
                    $items = $this->merge($items, $result['items']);
                    $title ??= $result['title'];
                    $documentsRead[] = $file->getClientOriginalName();
                } catch (PosterExtractionException|Throwable $e) {
                    Recorder::warning('notices', 'email_attachment_failed', 'Prílohu e-mailu s oznamami sa nepodarilo prečítať.',
                        subject: $canal,
                        recipient: $from,
                        context: ['filename' => $file->getClientOriginalName(), 'message' => $messageId, 'error' => Str::limit($e->getMessage(), 250)],
                    );
                }
            }

            foreach ($documentUrls as $url) {
                try {
                    $text = $this->source->snapshot($url)['text'];
                    $result = $this->analyze($canal, $text, fromWeb: true);
                    $items = $this->merge($items, $result['items']);
                    $title ??= $result['title'];
                    $documentsRead[] = $url;
                } catch (PosterExtractionException|Throwable $e) {
                    Recorder::warning('notices', 'email_document_failed', 'Odkazovaný dokument z e-mailu sa nepodarilo prečítať.',
                        subject: $canal,
                        recipient: $from,
                        context: ['url' => $url, 'message' => $messageId, 'error' => Str::limit($e->getMessage(), 250)],
                    );
                }
            }

            if ($items === []) {
                Recorder::info('notices', 'email_empty', 'V e-maili sa nenašli žiadne budúce oznamy.',
                    status: 'empty',
                    recipient: $from,
                    subject: $canal,
                    context: ['message' => $messageId, 'subject' => Str::limit($subject, 120)],
                );

                return false;
            }

            $author = $this->resolveAuthor($canal, $from);

            if ($author === null) {
                Recorder::warning('notices', 'email_no_author', 'Kanál nemá autora ani systémového vlastníka — oznamy z e-mailu neboli zverejnené.',
                    subject: $canal,
                    recipient: $from,
                    context: ['message' => $messageId],
                );

                return false;
            }

            $result = $this->publisher->publish($canal, $author, $items, [
                'label' => $title ?: ($subject !== '' ? Str::limit($subject, 190, '…') : null),
                'url' => $documentUrls[0] ?? null,
            ]);

            if ($messageId !== null) {
                Cache::put($this->cacheKey($messageId), true, now()->addDays(7));
            }

            Notification::route('mail', $from)->notify(new NoticeEmailReply(
                canalId: $canal->id,
                canalName: (string) $canal->name,
                conversationId: $conversationId,
                created: $result['created'],
                updated: $result['updated'],
                items: $items,
                subject: $subject,
            ));

            Recorder::info('notices', 'email_published', 'Oznamy z e-mailu: '.Str::limit($subject !== '' ? $subject : (string) $canal->name, 120),
                status: 'published',
                recipient: $from,
                subject: $canal,
                context: [
                    'created' => $result['created'],
                    'updated' => $result['updated'],
                    'documents' => $documentsRead,
                    'message' => $messageId,
                ],
            );

            return true;
        } finally {
            foreach ($attachments as $file) {
                @unlink($file->getPathname());
            }
        }
    }

    /** @return array{title: ?string, items: list<array<string, mixed>>} */
    private function analyze(Canal $canal, string $text, bool $fromWeb): array
    {
        $result = $this->usage->from('notice_email:'.$canal->id, fn () => $this->analyzer->analyzeText($canal, $text, fromWeb: $fromWeb));

        return [
            'title' => $result['title'],
            'items' => array_values(array_filter($result['items'], fn (array $item) => ! in_array('past', $item['warnings'] ?? [], true))),
        ];
    }

    /**
     * Lacné sito pred platenou AI: e-mail bez príloh a odkazov musí obsahovať
     * aspoň niečo pripomínajúce dátum.
     */
    private function looksLikeBulletin(string $text): bool
    {
        if (mb_strlen(trim($text)) < self::MIN_TEXT) {
            return false;
        }

        $months = 'janu|febru|marc|apríl|april|máj|maj|jún|jun|júl|jul|augus|septem|októ|okto|novem|decem';

        return (bool) preg_match('/\b\d{1,2}\.\s?(\d{1,2}\.|('.$months.'))|\b\d{4}-\d{2}-\d{2}\b/iu', $text);
    }

    /**
     * Prílohy, ktoré vieme prečítať (PDF, DOCX, ODT), stiahnuté z dočasnej
     * URL Accountu.
     *
     * @param  array<string, mixed>  $message
     * @return array<int, UploadedFile>
     */
    private function attachments(array $message): array
    {
        $files = [];

        foreach ((array) ($message['attachments'] ?? []) as $item) {
            if (count($files) >= self::MAX_ATTACHMENTS) {
                break;
            }

            $name = (string) ($item['filename'] ?? '');
            $url = (string) ($item['url'] ?? '');
            $mime = strtolower(trim((string) ($item['mime'] ?? '')));
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if (! in_array($extension, self::ATTACHMENT_EXTENSIONS, true) && isset(self::MIME_EXTENSIONS[$mime])) {
                $extension = self::MIME_EXTENSIONS[$mime];
                $name = ($name !== '' ? $name : 'priloha').'.'.$extension;
            }

            if ($url === '' || ! in_array($extension, self::ATTACHMENT_EXTENSIONS, true)
                || (int) ($item['size'] ?? 0) > self::MAX_ATTACHMENT_BYTES) {
                continue;
            }

            try {
                $response = Http::timeout(30)->get($url);
            } catch (Throwable) {
                continue;
            }

            $body = $response->successful() ? $response->body() : '';

            if ($body === '' || strlen($body) > self::MAX_ATTACHMENT_BYTES) {
                continue;
            }

            $path = tempnam(sys_get_temp_dir(), 'notice-mail-');
            file_put_contents($path, $body);

            $files[] = new UploadedFile($path, $name, $mime !== '' ? $mime : null, null, true);
        }

        return $files;
    }

    /**
     * Absolútne odkazy na PDF/DOCX/ODT dokumenty v texte alebo HTML e-mailu.
     *
     * @return list<string>
     */
    private function documentUrls(string $body, string $html): array
    {
        $haystack = $body."\n".html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        preg_match_all('~https?://[^\s<>"\'\)]+\.(?:pdf|docx|odt)(?:\?[^\s<>"\'\)]*)?~i', $haystack, $matches);

        $urls = [];
        foreach ($matches[0] ?? [] as $url) {
            $clean = rtrim($url, '.,;:)');

            if (! in_array($clean, $urls, true) && filter_var($clean, FILTER_VALIDATE_URL)) {
                $urls[] = $clean;
            }

            if (count($urls) >= self::MAX_LINKED_DOCUMENTS) {
                break;
            }
        }

        return $urls;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $more
     * @return list<array<string, mixed>>
     */
    private function merge(array $items, array $more): array
    {
        $seen = [];

        foreach ($items as $item) {
            $seen[$this->key($item)] = true;
        }

        foreach ($more as $item) {
            if (! isset($seen[$this->key($item)])) {
                $items[] = $item;
                $seen[$this->key($item)] = true;
            }
        }

        usort($items, fn (array $a, array $b) => [$a['date'] ?? '', $a['time'] ?? ''] <=> [$b['date'] ?? '', $b['time'] ?? '']);

        return $items;
    }

    /** @param array<string, mixed> $item */
    private function key(array $item): string
    {
        return ($item['date'] ?? '').'|'.($item['time'] ?? '').'|'.Str::slug((string) ($item['name'] ?? ''));
    }

    /** @param array<string, mixed> $message */
    private function messageText(array $message): string
    {
        $text = trim((string) ($message['reply_text'] ?? ''));

        return $text !== '' ? $text : trim((string) ($message['text'] ?? ''));
    }

    /** @param array<string, mixed> $message */
    private function sender(array $message): ?string
    {
        $email = CanalEmails::normalize($message['from'] ?? null);

        if ($email === null || EmailSuppression::has($email)) {
            return null;
        }

        return $email;
    }

    /** @param array<string, mixed> $message */
    private function messageId(array $message): ?string
    {
        $id = trim((string) ($message['id'] ?? ''));

        return $id !== '' ? Str::limit($id, 64, '') : null;
    }

    private function cacheKey(string $messageId): string
    {
        return 'notice-email:handled:'.sha1($messageId);
    }

    /** @param array<string, mixed> $conversation */
    private function fromInbox(array $conversation): bool
    {
        $inbox = mb_strtolower(trim((string) config('services.poster_email.inbox')));
        $mailbox = mb_strtolower(trim((string) ($conversation['mailbox'] ?? '')));

        return $inbox === '' || $mailbox === '' || $inbox === $mailbox;
    }

    private function withinLimits(string $from): bool
    {
        $sender = 'notice-email:sender:'.sha1($from);
        $all = 'notice-email:all';

        if (RateLimiter::tooManyAttempts($sender, self::PER_SENDER_DAILY)
            || RateLimiter::tooManyAttempts($all, self::GLOBAL_DAILY)) {
            return false;
        }

        RateLimiter::hit($sender, 86400);
        RateLimiter::hit($all, 86400);

        return true;
    }
}
