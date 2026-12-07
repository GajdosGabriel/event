<?php

namespace App\Services\Notices;

use App\Models\NoticeSource;
use App\Services\OpenAI\AiUsageRecorder;
use App\Services\Posters\PosterExtractionException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Lacná kontrola, či sa web zdroja oznamov zmenil. Text stránky sa porovná
 * hashom; AI sa volá len pri zmene a vznikne návrh na schválenie (nič sa
 * nezverejní samo). Každá kontrola sa zapíše do histórie, z ktorej sa odhadne,
 * ako často sa web mení.
 */
class NoticeSourceChecker
{
    /** Pri odhade sa interval zaokrúhli na najbližšiu z týchto hodnôt (dni). */
    private const STEPS = [1, 2, 3, 7, 14, 30];

    /** Od koľkých zmien sa frekvencia odhaduje. */
    private const MIN_CHANGES = 3;

    public function __construct(
        private readonly BulletinSource $source,
        private readonly BulletinAnalyzer $analyzer,
        private readonly AiUsageRecorder $usage,
    ) {}

    /**
     * @param  bool  $allowAi  Ak je false, zmena sa nezapíše a zistí sa pri ďalšom behu.
     * @return bool false, ak sa zmena odložila (vyčerpaný limit volaní AI)
     */
    public function check(NoticeSource $source, bool $allowAi = true): bool
    {
        try {
            ['text' => $text, 'main' => $main, 'documents' => $documents] = $this->source->snapshot($source->url);
        } catch (PosterExtractionException $e) {
            return $this->recordFailure($source, $e->getMessage());
        }

        $hash = sha1(preg_replace('/\s+/u', ' ', $main) ?? $main);
        $baseline = $source->content_hash === null;
        $textChanged = ! $baseline && $source->content_hash !== $hash;
        // Prvý uložený zoznam dokumentov je len východisko.
        $newDocuments = $source->documents === null ? [] : array_values(array_diff($documents, $source->documents));
        $changed = $textChanged || $newDocuments !== [];

        if ($textChanged && ! $allowAi) {
            return false;
        }

        $found = 0;
        $aiCalled = false;

        // AI číta len text stránky: pri samotnom novom dokumente by nič nenašla,
        // administrátor naň preto dostane odkaz.
        if ($textChanged) {
            try {
                $found = $this->analyze($source, $text);
                $aiCalled = true;
            } catch (PosterExtractionException|RuntimeException $e) {
                return $this->recordFailure($source, $e->getMessage());
            }
        }

        $now = now();

        if ($newDocuments !== []) {
            $source->update([
                'new_document_url' => Str::limit((string) UriResolver::resolve(new Uri($source->url), new Uri($newDocuments[0])), 1000, ''),
                'new_document_at' => $now,
            ]);
        }

        $source->update([
            'documents' => $documents,
            'content_hash' => $hash,
            'last_checked_at' => $now,
            'last_changed_at' => $changed ? $now : $source->last_changed_at,
            'last_error' => null,
        ]);

        $source->checks()->create([
            'checked_at' => $now,
            'changed' => $changed,
            'ai_called' => $aiCalled,
            'found' => $found,
        ]);

        // Úvodný odhad ostáva, kým nie je dosť zmien na vlastný.
        if ($estimate = $this->estimate($source)) {
            $source->update(['estimated_interval_days' => $estimate]);
        }

        return true;
    }

    /** @return int počet nájdených budúcich termínov */
    private function analyze(NoticeSource $source, string $text): int
    {
        $canal = $source->canal()->firstOrFail();

        $result = $this->usage->from($source->usageSource(), fn () => $this->analyzer->analyzeText($canal, $text, fromWeb: true));

        // Minulé termíny nemá zmysel schvaľovať.
        $items = array_values(array_filter($result['items'], fn (array $item) => ! in_array('past', $item['warnings'], true)));

        // Starý návrh čakajúci na schválenie sa neprepíše prázdnym.
        if ($items !== []) {
            $source->update(['draft' => ['title' => $result['title'], 'items' => $items], 'loaded_at' => now()]);
        }

        return count($items);
    }

    private function recordFailure(NoticeSource $source, string $message): bool
    {
        $now = now();

        $source->update(['last_checked_at' => $now, 'last_error' => Str::limit($message, 250)]);
        $source->checks()->create(['checked_at' => $now, 'failed' => true, 'error' => Str::limit($message, 250)]);

        return true;
    }

    /** Medián odstupov medzi zmenami v dňoch, zaokrúhlený; bez dosť dát null. */
    public function estimate(NoticeSource $source): ?int
    {
        $times = $source->checks()->where('changed', true)->orderBy('checked_at')->pluck('checked_at');

        if ($times->count() < self::MIN_CHANGES) {
            return null;
        }

        $gaps = [];

        for ($i = 1; $i < $times->count(); $i++) {
            $gaps[] = max(1, $times[$i - 1]->diffInDays($times[$i]));
        }

        sort($gaps);
        $median = $gaps[intdiv(count($gaps), 2)];

        return collect(self::STEPS)->sortBy(fn (int $step) => abs($step - $median))->first();
    }
}
