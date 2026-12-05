<?php

namespace App\Services\Notices;

use App\Services\Imports\HtmlCharsetNormalizer;
use App\Services\Posters\PosterExtractionException;
use App\Services\Posters\PosterTextExtractor;
use App\Services\Security\RemoteFetchRefused;
use App\Services\Security\SafeRemoteFetcher;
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
            if (str_contains($type, $mime) || ($extension === 'pdf' && str_starts_with($body, '%PDF-'))) {
                return $this->fromDownload($body, $extension, $mime);
            }
        }

        if ($type !== '' && ! str_contains($type, 'html') && ! str_starts_with($type, 'text/')) {
            throw new PosterExtractionException(__('bulletin.url_no_text'));
        }

        $text = $this->htmlToText($this->charsets->normalize($body, $response->header('Content-Type')));

        // Stránka, ktorá sa skladá až v prehliadači (alebo chce prihlásenie), text nenesie.
        if (mb_strlen($text) < 100) {
            throw new PosterExtractionException(__('bulletin.url_no_text'));
        }

        return $text;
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
