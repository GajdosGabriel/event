<?php

namespace App\Services\Notices;

use App\Services\Imports\HtmlCharsetNormalizer;
use App\Services\Posters\PosterExtractionException;
use App\Services\Posters\PosterTextExtractor;
use App\Services\Security\RemoteFetchRefused;
use App\Services\Security\SafeRemoteFetcher;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Text oznamov z nahratého súboru alebo z adresy, ktorú vložil organizátor.
 * Adresa môže viesť na stránku aj priamo na PDF či DOCX.
 */
class BulletinSource
{
    private const MAX_BYTES = 12 * 1024 * 1024;

    private const FILE_TYPES = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'odt' => 'application/vnd.oasis.opendocument.text',
    ];

    public function __construct(
        private readonly PosterTextExtractor $extractor,
        private readonly SafeRemoteFetcher $fetcher,
        private readonly HtmlCharsetNormalizer $charsets,
    ) {}

    public function fromFile(UploadedFile $file): string
    {
        $extraction = $this->extractor->fromUploadedFile($file);

        if (! $extraction->hasUsableText()) {
            throw new PosterExtractionException(__('bulletin.no_text'));
        }

        return $extraction->text;
    }

    public function fromUrl(string $url): string
    {
        return $this->snapshot($url)['text'];
    }

    /**
     * Text stránky a adresy dokumentov, na ktoré odkazuje. Nový dokument pod
     * rovnakým textom odkazu („Farské oznamy“) sa v samotnom texte neprejaví.
     *
     * @return array{text: string, main: string, documents: list<string>} `main` je text bez menu a pätičky
     */
    public function snapshot(string $url): array
    {
        try {
            $response = $this->fetcher->get($url, 'text/html,application/pdf,*/*;q=0.8', timeout: 20, maxBytes: self::MAX_BYTES)['response'];
        } catch (RemoteFetchRefused $e) {
            throw new PosterExtractionException(__('bulletin.url_refused'));
        } catch (Throwable $e) {
            Log::info('Stránku s oznamami sa nepodarilo stiahnuť.', ['url' => $url, 'error' => $e->getMessage()]);

            throw new PosterExtractionException(__('bulletin.url_failed'));
        }

        if (! $response->successful()) {
            throw new PosterExtractionException(__('bulletin.url_failed'));
        }

        $type = strtolower((string) $response->header('Content-Type'));
        $body = $response->body();

        foreach (self::FILE_TYPES as $extension => $mime) {
            // Servery prílohy často posielajú ako octet-stream — pozná sa aj podľa prípony adresy.
            $byName = (bool) preg_match('~\.'.$extension.'$~i', (string) parse_url($url, PHP_URL_PATH));

            if (str_contains($type, $mime) || ($extension === 'pdf' && str_starts_with($body, '%PDF-')) || ($byName && ! str_contains($type, 'html'))) {
                $text = $this->fromDownload($body, $extension, $mime);

                return ['text' => $text, 'main' => $text, 'documents' => []];
            }
        }

        if ($type !== '' && ! str_contains($type, 'html') && ! str_starts_with($type, 'text/')) {
            throw new PosterExtractionException(__('bulletin.url_no_text'));
        }

        $html = $this->charsets->normalize($body, $response->header('Content-Type'));
        $text = $this->htmlToText($html);

        // Stránka, ktorá sa skladá až v prehliadači (alebo chce prihlásenie), text nenesie.
        if (mb_strlen($text) < 100) {
            throw new PosterExtractionException(__('bulletin.url_no_text'));
        }

        return ['text' => $text, 'main' => $this->mainText($html, $text), 'documents' => $this->documentLinks($html)];
    }

    /**
     * Text bez menu, hlavičky, pätičky a bočných panelov — meniny či posledné
     * články v nich by vyzerali ako zmena oznamov. Slúži len na porovnanie,
     * AI dostáva celý text. Ak by po orezaní skoro nič neostalo (neobvyklá
     * stavba stránky), vráti sa celý text.
     */
    public function mainText(string $html, ?string $fallback = null): string
    {
        $fallback ??= $this->htmlToText($html);
        $stripped = $this->stripChrome($html);

        if ($stripped === null) {
            return $fallback;
        }

        $text = $this->withoutDailyNoise($this->htmlToText($stripped));

        return mb_strlen($text) >= 200 ? $text : $this->withoutDailyNoise($fallback);
    }

    /** Odstráni menu, hlavičku, pätičku a bočné panely — meniny či PDF v pätičke nie sú oznamy. */
    private function stripChrome(string $html): ?string
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML('<?xml encoding="UTF-8">'.mb_scrub($html, 'UTF-8'), LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return null;
        }

        // Celé názvy tried, nie podreťazce: `has-sidebar` býva na obale celej stránky.
        $names = ['menu', 'navbar', 'sidebar', 'widget-area', 'site-header', 'site-footer', 'footer', 'breadcrumb', 'breadcrumbs'];
        $conditions = [
            '//nav', '//aside', '//footer',
            // Hlavička článku nesie jeho nadpis, tá ostáva.
            '//header[not(ancestor::article) and not(ancestor::main)]',
            '//*[@role="navigation" or @role="banner" or @role="contentinfo" or @role="complementary"]',
        ];

        foreach ($names as $name) {
            $conditions[] = "//*[@id='$name' or contains(concat(' ', normalize-space(@class), ' '), ' $name ')]";
        }

        foreach (iterator_to_array((new DOMXPath($document))->query(implode(' | ', $conditions))) as $node) {
            if (! in_array($node->nodeName, ['html', 'body', 'main', 'article'], true)) {
                $node->parentNode?->removeChild($node);
            }
        }

        return (string) $document->saveHTML();
    }

    /**
     * Riadky, ktoré sa menia každý deň bez ohľadu na oznamy (dnešný dátum,
     * meniny, liturgický kalendár, evanjelium dňa) — inak by sa web hlásil
     * ako zmenený pri každej kontrole. Vzory sú úzke, aby nezmizol skutočný oznam.
     */
    private function withoutDailyNoise(string $text): string
    {
        $days = 'pondelok|utorok|streda|štvrtok|piatok|sobota|nedeľa';
        $pattern = "/^(?:dnes\\s+je\\s+(?:$days)\\b|(?:dnes\\s+)?meniny\\s*(?:má|majú|:)|zajtra\\s+má\\s+meniny|liturgický\\s+kalendár\\s*:|evanjelium\\s+na\\s+dnes\\b).*$/miu";

        return trim(preg_replace($pattern, '', $text) ?? $text);
    }

    /**
     * Adresy tak, ako sú v stránke (aj relatívne), bez kotvy, zoradené — iné
     * poradie nie je zmena. Obrázky a bežné odkazy sa neberú, menia sa často.
     *
     * @return list<string>
     */
    public function documentLinks(string $html): array
    {
        $html = $this->stripChrome($html) ?? $html;

        preg_match_all('~<a\b[^>]*?\bhref\s*=\s*(["\'])(.*?)\1~is', $html, $matches);

        $links = [];

        foreach ($matches[2] as $href) {
            $href = trim(explode('#', html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'))[0]);

            if (preg_match('~\.(pdf|docx?|odt|rtf|xlsx?)($|\?)|^https?://(drive|docs)\.google\.com/~i', $href)) {
                $links[$href] = true;
            }
        }

        $links = array_map('strval', array_keys($links));
        sort($links);

        return $links;
    }

    private function fromDownload(string $body, string $extension, string $mime): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'bulletin');

        try {
            file_put_contents($path, $body);

            return $this->fromFile(new UploadedFile($path, "oznamy.$extension", $mime, null, true));
        } finally {
            @unlink($path);
        }
    }

    /** Bunky tabuliek oddeľuje tabulátorom — rozpisy bývajú v tabuľke. */
    private function htmlToText(string $html): string
    {
        $html = mb_scrub($html, 'UTF-8');
        // Bez spätného prehľadávania: lenivé `.*?` na stránke so stovkami kB
        // vloženého CSS vyčerpá pcre.backtrack_limit a do textu by prešlo všetko.
        $html = preg_replace(
            '~<!--(?>[^-]++|-(?!->))*+-->|<(script|style|noscript|svg|select|template|iframe)\b[^>]*+>(?>[^<]++|<(?!/\1\s*+>))*+</\1\s*+>~i',
            ' ',
            $html,
        ) ?? $html;
        $html = preg_replace('~\s+~u', ' ', $html) ?? $html;
        $html = preg_replace('~</t[dh]\s*>~i', "\t", $html) ?? $html;
        $html = preg_replace('~<br\b[^>]*>|</(p|div|li|tr|h[1-6]|section|article|table|title)\s*>~i', "\n", $html) ?? $html;

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = preg_replace('/ {2,}/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s*\n\s*/u', "\n", $text) ?? $text;

        return trim($text);
    }
}
