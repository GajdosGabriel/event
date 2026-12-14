<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\NoticeSource;
use App\Models\NoticeSourceAssessment;
use App\Services\Notices\BulletinAnalyzer;
use App\Services\Notices\NoticePublisher;
use App\Services\OpenAI\AiUsageRecorder;
use App\Services\Posters\PosterExtractionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Zoznam organizácií, z ktorých webov sa berú oznamy. Načítanie je vždy len
 * jednorazové, na kliknutie; uloží návrh, ktorý sa zverejňuje až po schválení
 * (DashboardBulletinController::publish s `notice_source_id`).
 */
class NoticeSourceController extends Controller
{
    public function index(): JsonResponse
    {
        $sources = NoticeSource::query()->with('canal:id,name,slug')->get()
            ->filter(fn (NoticeSource $source) => $source->canal !== null)
            ->sortBy(fn (NoticeSource $source) => Str::ascii(mb_strtolower($source->canal->name)))
            ->values();

        $canalIds = $sources->pluck('canal_id')->unique()->values();

        $notices = Event::query()
            ->notices()
            ->where('status', ModelStatus::Published->value)
            ->whereIn('canal_id', $canalIds)
            ->where(fn ($q) => $q->where('end_at', '>=', now())->orWhere('start_at', '>=', now()))
            ->groupBy('canal_id')
            ->selectRaw('canal_id, COUNT(*) as total')
            ->pluck('total', 'canal_id');

        $usage = $this->usage($sources);

        return response()->json(['data' => $sources->map(
            fn (NoticeSource $source) => $this->row($source, (int) ($notices[$source->canal_id] ?? 0), $usage),
        )]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'canal_id' => ['required', 'integer', Rule::exists('canals', 'id')->whereNull('deleted_at')],
            'url' => ['required', 'url:http,https', 'max:500'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        abort_if(
            NoticeSource::query()->where('canal_id', $data['canal_id'])->where('url', $data['url'])->exists(),
            422,
            'Táto adresa už pri organizácii je.',
        );

        $source = NoticeSource::query()->create($data + ['approved_at' => now()]);

        return response()->json(['data' => ['id' => $source->id]], 201);
    }

    /** Schváli navrhnutý zdroj oznamov — odteraz sa bude kontrolovať a zverejňovať automaticky. */
    public function approve(NoticeSource $noticeSource): Response
    {
        $noticeSource->update([
            'approved_at' => $noticeSource->approved_at ?? now(),
            'paused_at' => null,
        ]);

        return response()->noContent();
    }

    /** Dočasne pozastaví zdroj — prestane sa kontrolovať a v zozname je odlíšený od neschválených. */
    public function pause(NoticeSource $noticeSource): Response
    {
        $noticeSource->update([
            'approved_at' => null,
            'paused_at' => now(),
        ]);

        return response()->noContent();
    }

    /** Prehľad všetkých posúdených webov kanálov (aj zamietnutých, nečinných či nedostupných). */
    public function assessments(Request $request): JsonResponse
    {
        $verdict = (string) $request->query('verdict', '');
        $search = trim((string) $request->query('search', ''));
        $perPage = min(100, max(10, (int) $request->query('per_page', 50)));

        $counts = NoticeSourceAssessment::query()
            ->whereHas('canal')
            ->groupBy('verdict')
            ->selectRaw('verdict, COUNT(*) as total')
            ->pluck('total', 'verdict');

        $query = NoticeSourceAssessment::query()
            ->whereHas('canal')
            ->with('canal:id,name');

        if (in_array($verdict, [
            NoticeSourceAssessment::WORTHWHILE,
            NoticeSourceAssessment::NOT_WORTHWHILE,
            NoticeSourceAssessment::INACTIVE,
            NoticeSourceAssessment::UNREACHABLE,
        ], true)) {
            $query->where('verdict', $verdict);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q
                ->where('website', 'like', $like)
                ->orWhere('reason', 'like', $like)
                ->orWhereHas('canal', fn ($c) => $c->where('name', 'like', $like)));
        }

        $page = $query->orderByDesc('assessed_at')->orderByDesc('id')->paginate($perPage);
        $sourceCanalIds = NoticeSource::query()
            ->whereIn('canal_id', $page->getCollection()->pluck('canal_id')->unique()->values())
            ->pluck('canal_id')
            ->flip();

        $rows = $page->getCollection()->map(fn (NoticeSourceAssessment $assessment) => [
            'id' => $assessment->id,
            'canal' => ['id' => $assessment->canal->id, 'name' => $assessment->canal->name],
            'website' => $assessment->website,
            'verdict' => $assessment->verdict,
            'sourceUrl' => $assessment->source_url,
            'reason' => $assessment->reason,
            'attempts' => (int) $assessment->attempts,
            'assessedAt' => $assessment->assessed_at?->toIso8601String(),
            'nextReviewAt' => $assessment->next_review_at?->toIso8601String(),
            'hasSource' => $sourceCanalIds->has($assessment->canal_id),
        ]);

        return response()->json([
            'data' => $rows,
            'counts' => [
                'total' => (int) $counts->sum(),
                'worthwhile' => (int) ($counts[NoticeSourceAssessment::WORTHWHILE] ?? 0),
                'not_worthwhile' => (int) ($counts[NoticeSourceAssessment::NOT_WORTHWHILE] ?? 0),
                'inactive' => (int) ($counts[NoticeSourceAssessment::INACTIVE] ?? 0),
                'unreachable' => (int) ($counts[NoticeSourceAssessment::UNREACHABLE] ?? 0),
            ],
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    /** Posledné nahraté oznamy (udalosti) na serveri. */
    public function notices(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = min(100, max(10, (int) $request->query('per_page', 50)));

        $query = Event::query()
            ->notices()
            ->whereHas('canal')
            ->with('canal:id,name');

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q
                ->where('name', 'like', $like)
                ->orWhereHas('canal', fn ($c) => $c->where('name', 'like', $like)));
        }

        $page = $query->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate($perPage);

        $rows = $page->getCollection()->map(function (Event $event) {
            $noticeMeta = is_array($event->meta['notice'] ?? null) ? $event->meta['notice'] : [];

            return [
                'id' => $event->id,
                'name' => $event->name,
                'canal' => ['id' => $event->canal->id, 'name' => $event->canal->name],
                'status' => $event->status instanceof ModelStatus ? $event->status->value : (string) $event->status,
                'startAt' => $event->start_at?->toIso8601String(),
                'endAt' => $event->end_at?->toIso8601String(),
                'publishedAt' => $event->published_at?->toIso8601String(),
                'createdAt' => $event->created_at?->toIso8601String(),
                'sourceUrl' => $noticeMeta['source_url'] ?? null,
                'sourceLabel' => $noticeMeta['source_label'] ?? null,
                'place' => $noticeMeta['place'] ?? null,
            ];
        });

        return response()->json([
            'data' => $rows,
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function update(Request $request, NoticeSource $noticeSource): Response
    {
        $noticeSource->update($request->validate([
            'url' => ['required', 'url:http,https', 'max:500'],
            'note' => ['nullable', 'string', 'max:255'],
        ]));

        return response()->noContent();
    }

    /** Odoberie len zdroj zo zoznamu — kanál ani zverejnené oznamy sa nemenia. */
    public function destroy(NoticeSource $noticeSource): Response
    {
        $canalId = $noticeSource->canal_id;
        $wasAutoOrPending = $noticeSource->auto || $noticeSource->approved_at === null;
        $noticeSource->delete();

        // Ak správca odmietol navrhnutý zdroj, nezakladáme ho znova, kým sa nezmení web kanála.
        if ($wasAutoOrPending) {
            NoticeSourceAssessment::query()
                ->where('canal_id', $canalId)
                ->update([
                    'verdict' => NoticeSourceAssessment::NOT_WORTHWHILE,
                    'reason' => 'Odobraté správcom.',
                    'next_review_at' => now()->addYears(10),
                ]);
        }

        return response()->noContent();
    }

    /** Návrh čakajúci na schválenie. */
    public function show(BulletinAnalyzer $analyzer, NoticeSource $noticeSource): JsonResponse
    {
        $canal = $noticeSource->canal()->firstOrFail();
        $draft = $noticeSource->draft;

        return response()->json([
            'canal_id' => $canal->id,
            'url' => $noticeSource->url,
            'title' => $draft['title'] ?? null,
            'items' => $draft ? $analyzer->review($canal, $draft['items'] ?? []) : [],
        ]);
    }

    /** Jednorazové načítanie webu — volá OpenAI a nájdené budúce termíny hneď zverejní. */
    public function load(Request $request, BulletinAnalyzer $analyzer, NoticePublisher $publisher, AiUsageRecorder $usage, NoticeSource $noticeSource): JsonResponse
    {
        $canal = $noticeSource->canal()->firstOrFail();

        set_time_limit(240);

        try {
            $result = $usage->from($noticeSource->usageSource(), fn () => $analyzer->analyzeUrl($canal, $noticeSource->url));
        } catch (PosterExtractionException $e) {
            $this->fail($noticeSource, $e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            Log::warning('Načítanie oznamov z webu zlyhalo.', ['notice_source_id' => $noticeSource->id, 'error' => $e->getMessage()]);

            $this->fail($noticeSource, __('bulletin.failed'), 503);
        }

        // Minulé termíny nemá zmysel zverejňovať.
        $items = array_values(array_filter($result['items'], fn (array $item) => ! in_array('past', $item['warnings'], true)));

        if ($items !== []) {
            $publisher->publishFromSource($noticeSource, $items, $result['title'], $request->user());
        } else {
            $noticeSource->update([
                'draft' => null,
                'loaded_at' => now(),
                'last_error' => null,
            ]);
        }

        return response()->json(['found' => count($items)]);
    }

    private function fail(NoticeSource $source, string $message, int $status): never
    {
        $source->update(['loaded_at' => now(), 'last_error' => Str::limit($message, 250)]);

        abort($status, $message);
    }

    /** Spotreba AI po zdrojoch (kanál + web). */
    private function usage(Collection $sources): Collection
    {
        return DB::table('ai_usages')
            ->where('feature', 'bulletin_detection')
            ->whereIn('canal_id', $sources->pluck('canal_id')->unique()->values())
            ->where('source', 'like', 'notices:%')
            ->groupBy('canal_id', 'source')
            ->selectRaw('canal_id, source, COUNT(*) as calls, SUM(prompt_tokens + completion_tokens) as tokens, SUM(cost_usd) as cost_usd')
            ->get()
            ->keyBy(fn ($row) => $row->canal_id.'|'.$row->source);
    }

    /** @return array<string, mixed> */
    private function row(NoticeSource $source, int $notices, Collection $usage): array
    {
        $spent = $usage->get($source->canal_id.'|'.$source->usageSource());

        return [
            'id' => $source->id,
            'canal' => ['id' => $source->canal->id, 'name' => $source->canal->name],
            'url' => $source->url,
            'note' => $source->note,
            'auto' => (bool) $source->auto,
            'approvedAt' => $source->approved_at?->toIso8601String(),
            'pausedAt' => $source->paused_at?->toIso8601String(),
            'pending' => count($source->draft['items'] ?? []),
            'upcomingNotices' => $notices,
            'loadedAt' => $source->loaded_at?->toIso8601String(),
            'publishedAt' => $source->published_at?->toIso8601String(),
            'lastError' => $source->last_error,
            'lastCheckedAt' => $source->last_checked_at?->toIso8601String(),
            'lastChangedAt' => $source->last_changed_at?->toIso8601String(),
            'estimatedIntervalDays' => $source->estimated_interval_days,
            'newDocumentUrl' => $source->new_document_url,
            'newDocumentAt' => $source->new_document_at?->toIso8601String(),
            'usage' => [
                'calls' => (int) ($spent->calls ?? 0),
                'tokens' => (int) ($spent->tokens ?? 0),
                'costUsd' => round((float) ($spent->cost_usd ?? 0), 6),
            ],
        ];
    }
}
