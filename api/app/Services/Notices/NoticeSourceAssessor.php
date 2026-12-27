<?php

namespace App\Services\Notices;

use App\Enums\ModelStatus;
use App\Models\AiUsage;
use App\Models\Canal;
use App\Models\Event;
use App\Models\NoticeSource;
use App\Models\NoticeSourceAssessment;
use App\Models\User;
use App\Notifications\NoticeSourcePendingApproval;
use App\Services\Canals\CanalWebsitePages;
use App\Services\OpenAI\AiUsageRecorder;
use App\Services\OpenAI\ChatGPT;
use App\Services\Posters\PosterExtractionException;
use App\Services\SystemLog\Recorder;
use App\Support\AppSettings;
use App\Support\Url;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * „Pečiatka“ kanála: stojí jeho web za sledovanie nepravidelných akcií?
 *
 * Web sa stiahne, nájde sa stránka s podujatiami či oznamami a podľa
 * najnovších dátumov sa zistí, či je web živý. Až keď má zmysel sa pýtať, AI
 * vyberie najlepšiu stránku — mŕtvy, prázdny či nedostupný web nestojí nič.
 * Výsledok je záznam s dôvodom; posúdenie sa opakuje po čase a vždy po zmene
 * adresy webu. Pri kladnom výsledku vznikne zdroj oznamov (návrhy sa potom
 * načítavajú ako pri ručne pridanom zdroji, nič sa nezverejní samo).
 */
class NoticeSourceAssessor
{
    public const FEATURE = 'notice_source_assessment';

    /** Najviac podstránok, ktoré sa posudzujú okrem úvodnej. */
    private const MAX_PAGES = 4;

    /** Web bez dátumu novšieho než toto (dni) je nečinný. */
    private const STALE_DAYS = 365;

    /** Kedy sa posudzuje znova (dni) podľa výsledku. */
    private const REVIEW_DAYS = [
        NoticeSourceAssessment::WORTHWHILE => 180,
        NoticeSourceAssessment::NOT_WORTHWHILE => 90,
        NoticeSourceAssessment::INACTIVE => 60,
        NoticeSourceAssessment::UNREACHABLE => 7,
    ];

    /** Po koľkých nedostupných pokusoch sa čaká dlho. */
    private const MAX_UNREACHABLE = 3;

    private const KEYWORDS = [
        'podujat' => 3, 'kalendar' => 3, 'udalost' => 3, 'event' => 2, 'akci' => 2,
        'oznam' => 2, 'pozvan' => 2, 'aktualit' => 1, 'program' => 1, 'news' => 1,
    ];

    private const IGNORED = ['fotogal', 'galeri', 'archiv', 'gdpr', 'ochrana', 'kontakt', 'obchod', 'kosik', 'login', 'wp-json',
        'feed', 'xmlrpc', '/tag/', '/author/', 'replytocom', 'cookie', 'mailto:', 'tel:', 'javascript:'];

    private const MONTHS = ['januára' => 1, 'februára' => 2, 'marca' => 3, 'apríla' => 4, 'mája' => 5, 'júna' => 6,
        'júla' => 7, 'augusta' => 8, 'septembra' => 9, 'októbra' => 10, 'novembra' => 11, 'decembra' => 12];

    public function __construct(
        private readonly CanalWebsitePages $pages,
        private readonly BulletinSource $source,
        private readonly ChatGPT $chatGPT,
        private readonly AiUsageRecorder $usage,
    ) {}

    /** Posúdenie beží (kľúč OpenAI a vypínač). */
    public function enabled(): bool
    {
        return (bool) AppSettings::get('notice_sources.assess_enabled', true) && (string) config('openai.api_key') !== '';
    }

    /** Mesačný limit sa uvoľňuje po dňoch ako pri dopĺňaní profilov. 0 = bez limitu. */
    public function budgetAvailable(): bool
    {
        $limit = max(0, (float) AppSettings::get('notice_sources.assess_monthly_limit_usd', 1));

        if ($limit === 0.0) {
            return true;
        }

        $spent = (float) AiUsage::query()->where('feature', self::FEATURE)
            ->where('created_at', '>=', now()->startOfMonth())->sum('cost_usd');

        return $spent < $limit * now()->day / now()->daysInMonth;
    }

    /**
     * @return NoticeSourceAssessment|null null, keď sa nedá posúdiť (nie je web, nie je AI či rozpočet)
     */
    public function assess(Canal $canal): ?NoticeSourceAssessment
    {
        $website = Url::normalize($canal->website);

        if ($website === null || ! $this->enabled()) {
            return null;
        }

        $previous = NoticeSourceAssessment::query()->where('canal_id', $canal->id)->first();
        $today = CarbonImmutable::today();

        $home = $this->pages->fetchPage($website);

        if ($home === null) {
            $attempts = ($previous?->website_hash === NoticeSourceAssessment::hashFor($canal->website) ? $previous->attempts : 0) + 1;

            return $this->store($canal, $previous, NoticeSourceAssessment::UNREACHABLE, null, 'Web sa nepodarilo načítať.', [], attempts: $attempts);
        }

        $pages = $this->collect($home, $today);
        $dates = array_filter(array_column($pages, 'newest_date'));
        $signals = array_map(fn (array $page) => Arr::except($page, ['excerpt', 'newest_date']), $pages);

        if ($dates !== [] && max($dates)->lt($today->subDays(self::STALE_DAYS))) {
            return $this->store($canal, $previous, NoticeSourceAssessment::INACTIVE, null,
                'Najnovší dátum na webe je z '.max($dates)->format('n/Y').'.', $signals);
        }

        if (array_sum(array_column($pages, 'length')) < 300 || array_sum(array_column($pages, 'dates')) === 0) {
            return $this->store($canal, $previous, NoticeSourceAssessment::NOT_WORTHWHILE, null, 'Web neobsahuje stránku s akciami a dátumami.', $signals);
        }

        if (! $this->budgetAvailable()) {
            return null;
        }

        try {
            $verdict = $this->usage->from('notice-assess:'.preg_replace('/^www\./i', '', (string) parse_url($website, PHP_URL_HOST)),
                fn () => $this->usage->within($canal, fn () => $this->chatGPT->extractNoticeSourceVerdict(
                    (string) $canal->name,
                    array_map(fn (array $page) => [
                        'url' => $page['url'], 'title' => $page['title'], 'newest' => $page['newest'], 'future' => $page['future'], 'excerpt' => $page['excerpt'],
                    ], $pages),
                    $today->toDateString(),
                )));
        } catch (Throwable $e) {
            Recorder::warning('notices', 'assessment_failed', 'Posúdenie webu zlyhalo: '.$canal->name, subject: $canal,
                context: ['error' => Str::limit($e->getMessage(), 300)]);

            return null;
        }

        $url = $this->chosenUrl($verdict['url'], $pages);
        $reason = Str::limit(trim($verdict['reason']), 240, '');

        if (! $verdict['worthwhile'] || $url === null) {
            return $this->store($canal, $previous, NoticeSourceAssessment::NOT_WORTHWHILE, null, $reason !== '' ? $reason : 'Web nemá stránku s akciami.', $signals);
        }

        return $this->store($canal, $previous, NoticeSourceAssessment::WORTHWHILE, $url, $reason, $signals, interval: $verdict['interval_days']);
    }

    /**
     * Úvodná stránka a niekoľko najlepších podstránok so signálmi aktivity.
     *
     * @param  array{url: string, body: string}  $home
     * @return list<array<string, mixed>>
     */
    private function collect(array $home, CarbonImmutable $today): array
    {
        $pages = [$this->describe($home['url'], $this->source->mainText($home['body']), $this->title($home['body']), $today)];

        foreach ($this->candidateLinks($home) as $url) {
            try {
                $snapshot = $this->source->snapshot($url);
            } catch (PosterExtractionException) {
                continue;
            }

            $pages[] = $this->describe($url, $snapshot['main'], Str::before($snapshot['main'], "\n"), $today);
        }

        return $pages;
    }

    /** @return array<string, mixed> */
    private function describe(string $url, string $text, string $title, CarbonImmutable $today): array
    {
        $url = mb_scrub($url, 'UTF-8');
        $text = mb_scrub($text, 'UTF-8');
        $title = mb_scrub($title, 'UTF-8');
        $found = $this->dates($text);

        return [
            'url' => $url,
            'title' => Str::limit(trim($title), 120, ''),
            'length' => mb_strlen($text),
            'dates' => count($found),
            'newest_date' => $found === [] ? null : max($found),
            'newest' => $found === [] ? null : max($found)->toDateString(),
            'future' => count(array_filter($found, fn (CarbonImmutable $date) => $date->gte($today))),
            'excerpt' => Str::limit(preg_replace('/\s+/u', ' ', $text) ?? $text, 1200, ''),
        ];
    }

    /** @return list<string> */
    private function candidateLinks(array $home): array
    {
        preg_match_all('~<a\b[^>]*?\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>~is', $home['body'], $matches, PREG_SET_ORDER);

        $host = $this->host($home['url']);
        $prefix = $this->subpagePrefix($home['url']);
        $scored = [];

        foreach ($matches as $match) {
            $href = trim(explode('#', html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'))[0]);
            $absolute = $href === '' ? null : $this->pages->absolute($home['url'], $href);

            if ($absolute === null || $this->host($absolute) !== $host || rtrim($absolute, '/') === rtrim($home['url'], '/')) {
                continue;
            }

            if ($prefix !== null && ! str_starts_with(mb_strtolower((string) parse_url($absolute, PHP_URL_PATH)), $prefix)) {
                continue;
            }

            if ($this->isImportedSource($absolute)) {
                continue;
            }

            $haystack = Str::ascii(mb_strtolower($absolute.' '.strip_tags($match[3])));

            if (Str::contains($haystack, self::IGNORED) || preg_match('~\.(pdf|docx?|jpe?g|png|gif|zip)(\?|$)~i', $absolute)) {
                continue;
            }

            $score = 0;

            foreach (self::KEYWORDS as $word => $weight) {
                if (str_contains($haystack, $word)) {
                    $score += $weight;
                }
            }

            if ($score > 0) {
                $scored[$absolute] = max($scored[$absolute] ?? 0, $score);
            }
        }

        uksort($scored, fn (string $a, string $b) => [$scored[$b], strlen($a)] <=> [$scored[$a], strlen($b)]);

        return array_slice(array_keys($scored), 0, self::MAX_PAGES);
    }

    /** @return list<CarbonImmutable> */
    private function dates(string $text): array
    {
        $dates = [];
        $make = function (int $day, int $month, int $year) use (&$dates): void {
            if ($year >= 2000 && $year <= 2100 && checkdate($month, $day, $year)) {
                $dates[] = CarbonImmutable::create($year, $month, $day)->startOfDay();
            }
        };

        preg_match_all('/\b(\d{1,2})\s*\.\s*(\d{1,2})\s*\.\s*(20\d{2})\b/u', $text, $numeric, PREG_SET_ORDER);

        foreach ($numeric as $m) {
            $make((int) $m[1], (int) $m[2], (int) $m[3]);
        }

        $months = implode('|', array_keys(self::MONTHS));
        preg_match_all('/\b(\d{1,2})\s*\.\s*('.$months.')\s+(20\d{2})\b/iu', $text, $named, PREG_SET_ORDER);

        foreach ($named as $m) {
            $make((int) $m[1], self::MONTHS[mb_strtolower($m[2])], (int) $m[3]);
        }

        return $dates;
    }

    private function title(string $html): string
    {
        $html = mb_scrub($html, 'UTF-8');

        return preg_match('~<title[^>]*>(.*?)</title>~is', $html, $m)
            ? mb_scrub(trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 'UTF-8')
            : '';
    }

    private function host(string $url): string
    {
        return preg_replace('/^www\./i', '', mb_strtolower((string) parse_url($url, PHP_URL_HOST))) ?? '';
    }

    /** Adresa od AI platí, len keď je to jedna zo skutočne posúdených stránok a nejde o už importovaný portál. */
    private function chosenUrl(?string $url, array $pages): ?string
    {
        foreach ($pages as $page) {
            if ($url !== null && rtrim($page['url'], '/') === rtrim($url, '/')) {
                return $this->isImportedSource($page['url']) ? null : $page['url'];
            }
        }

        return null;
    }

    /**
     * Keď web kanála vedie na hlbšiu podstránku zdieľaného portálu (napr. ecav.sk/distrikt/seniorat/zbor),
     * hľadanie nesmie utiecť do nadradených sekcií celého portálu.
     */
    private function subpagePrefix(string $url): ?string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        if ($path === '' || ! str_contains($path, '/')) {
            return null;
        }

        return '/'.mb_strtolower($path).'/';
    }

    private function isImportedSource(string $url): bool
    {
        $normalized = $this->normalizeUrl($url);

        foreach ((array) config('services.imports.sources.urls', []) as $imported) {
            if (is_string($imported) && $this->normalizeUrl($imported) === $normalized) {
                return true;
            }
        }

        return false;
    }

    private function normalizeUrl(string $url): string
    {
        $host = $this->host($url);
        $path = rtrim((string) parse_url($url, PHP_URL_PATH), '/');
        $query = (string) parse_url($url, PHP_URL_QUERY);

        return $host.mb_strtolower($path).($query !== '' ? '?'.$query : '');
    }

    /** @param  array<int, array<string, mixed>>  $signals */
    private function store(Canal $canal, ?NoticeSourceAssessment $previous, string $verdict, ?string $url, string $reason, array $signals,
        int $attempts = 0, int $interval = 30): NoticeSourceAssessment
    {
        $days = $verdict === NoticeSourceAssessment::UNREACHABLE && $attempts >= self::MAX_UNREACHABLE
            ? self::REVIEW_DAYS[NoticeSourceAssessment::NOT_WORTHWHILE]
            : self::REVIEW_DAYS[$verdict];

        $assessment = NoticeSourceAssessment::query()->updateOrCreate(['canal_id' => $canal->id], [
            'website' => Str::limit((string) $canal->website, 500, ''),
            'website_hash' => NoticeSourceAssessment::hashFor($canal->website),
            'verdict' => $verdict,
            'source_url' => $url !== null ? Str::limit($url, 500, '') : null,
            'reason' => Str::limit($reason, 250, ''),
            'signals' => $signals,
            'attempts' => $attempts,
            'assessed_at' => now(),
            'next_review_at' => now()->addDays($days),
        ]);

        $created = $verdict === NoticeSourceAssessment::WORTHWHILE && $url !== null
            ? $this->syncSource($canal, $url, $interval, $reason)
            : (in_array($verdict, [NoticeSourceAssessment::NOT_WORTHWHILE, NoticeSourceAssessment::INACTIVE], true) ? $this->dropOutdatedSources($canal) : 'kept');

        Recorder::info('notices', 'source_assessed', 'Posúdenie webu: '.$canal->name.' → '.$verdict, subject: $canal, status: $verdict, context: [
            'website' => $canal->website, 'source_url' => $url, 'reason' => $reason, 'source' => $created, 'previous' => $previous?->verdict,
        ]);

        return $assessment;
    }

    /** @return string created|updated|existing */
    private function syncSource(Canal $canal, string $url, int $interval, string $reason): string
    {
        $existing = NoticeSource::query()->where('canal_id', $canal->id)->get();

        // Ručne spravovaný zdroj neprepisujeme ani neduplikujeme automatickým.
        if ($existing->contains('auto', false)) {
            return 'existing';
        }

        $normalized = $this->normalizeUrl($url);

        if ($existing->contains(fn (NoticeSource $source) => $this->normalizeUrl($source->url) === $normalized)) {
            return 'existing';
        }

        $stale = $existing->where('auto', true)->sortBy('id')->values();
        $first = $stale->shift();

        // Web zmenil adresu: automatický zdroj sa presmeruje a sleduje od začiatku.
        foreach ($stale as $extra) {
            $this->deleteIfUnused($extra);
        }

        $attributes = ['url' => $url, 'note' => Str::limit('Automaticky: '.$reason, 250, ''), 'estimated_interval_days' => $interval];

        if ($first !== null) {
            $first->update($attributes + [
                'content_hash' => null, 'documents' => null, 'last_checked_at' => null, 'last_changed_at' => null,
                'new_document_url' => null, 'new_document_at' => null, 'last_error' => null,
            ]);

            return 'updated';
        }

        $alreadyPublished = Event::query()
            ->notices()
            ->where('canal_id', $canal->id)
            ->where('status', ModelStatus::Published)
            ->exists();

        $created = NoticeSource::query()->create($attributes + [
            'canal_id' => $canal->id,
            'auto' => true,
            'approved_at' => $alreadyPublished ? now() : null,
        ]);

        if (! $alreadyPublished) {
            $this->notifyAdmins($created);
        }

        return 'created';
    }

    private function notifyAdmins(NoticeSource $source): void
    {
        $admins = User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))
            ->whereNotNull('email_verified_at')
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new NoticeSourcePendingApproval($source));
        }
    }

    /** Web už nemá zmysel sledovať — automatické zdroje bez návrhu a bez histórie zanikajú. */
    private function dropOutdatedSources(Canal $canal): string
    {
        NoticeSource::query()->where('canal_id', $canal->id)->where('auto', true)->get()->each(fn (NoticeSource $source) => $this->deleteIfUnused($source));

        return 'none';
    }

    private function deleteIfUnused(NoticeSource $source): void
    {
        if ($source->draft === null && $source->published_at === null) {
            $source->delete();
        }
    }
}
