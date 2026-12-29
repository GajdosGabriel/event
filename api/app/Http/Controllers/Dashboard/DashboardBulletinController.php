<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Canal;
use App\Models\NoticeSource;
use App\Services\Notices\BulletinAnalyzer;
use App\Services\Notices\NoticePublisher;
use App\Services\Notices\NoticeRsvp;
use App\Services\OpenAI\PromptBulletin;
use App\Services\Posters\PosterExtractionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Oznamy zboru: súbor, adresa stránky alebo text → návrh položiek → zverejnenie
 * vybraných.
 * Slúži dashboardu aj administrácii (tá kvôli kanálom, ktoré nikto nespravuje).
 */
class DashboardBulletinController extends Controller
{
    public function analyze(Request $request, BulletinAnalyzer $analyzer, Canal $canal): JsonResponse
    {
        $this->authorizeCanal($request, $canal);

        $data = $request->validate([
            'file' => ['required_without_all:url,text', 'prohibits:url,text', 'file', 'max:12288', 'mimes:pdf,docx,txt'],
            'url' => ['nullable', 'prohibits:text', 'url:http,https', 'max:500'],
            'text' => ['nullable', 'string', 'min:20', 'max:100000'],
        ]);

        // Dlhý list = dlhá odpoveď modelu.
        set_time_limit(240);

        try {
            return response()->json(match (true) {
                $request->hasFile('file') => $analyzer->analyze($canal, $request->file('file')),
                isset($data['url']) => $analyzer->analyzeUrl($canal, $data['url']),
                default => $analyzer->analyzeText($canal, $data['text']),
            });
        } catch (PosterExtractionException $e) {
            abort(422, $e->getMessage());
        } catch (\RuntimeException $e) {
            Log::warning('Rozbor oznamov zlyhal.', ['canal_id' => $canal->id, 'error' => $e->getMessage()]);

            abort(503, __('bulletin.failed'));
        }
    }

    public function publish(Request $request, NoticePublisher $publisher, Canal $canal): JsonResponse
    {
        $this->authorizeCanal($request, $canal);

        $data = $request->validate([
            'source_label' => ['nullable', 'string', 'max:190'],
            'source_url' => ['nullable', 'url:http,https', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:150'],
            'items.*.name' => ['required', 'string', 'max:250'],
            'items.*.date' => ['required', 'date_format:Y-m-d'],
            'items.*.time' => ['nullable', 'date_format:H:i'],
            'items.*.end_date' => ['nullable', 'date_format:Y-m-d'],
            'items.*.note' => ['nullable', 'string', 'max:1000'],
            'items.*.place' => ['nullable', 'string', 'max:200'],
            'items.*.category' => ['nullable', Rule::in(PromptBulletin::CATEGORIES)],
            'items.*.rsvp' => ['nullable', Rule::in(NoticeRsvp::ALL)],
            'items.*.stream_url' => ['nullable', 'url:http,https', 'max:500'],
            'items.*.recording_url' => ['nullable', 'url:http,https', 'max:500'],
            'items.*.require_attendance' => ['nullable', 'boolean'],
            'items.*.enable_questions' => ['nullable', 'boolean'],
            'items.*.existing_id' => ['nullable', 'integer'],
            'notice_source_id' => ['nullable', 'integer'],
        ]);

        $result = $publisher->publish($canal, $request->user(), $data['items'], [
            'label' => $data['source_label'] ?? null,
            'url' => $data['source_url'] ?? null,
        ]);

        // Schválený návrh zo zoznamu zdrojov je vybavený — aj s neoznačenými položkami.
        if (isset($data['notice_source_id']) && $request->routeIs('admin.*')) {
            NoticeSource::query()
                ->where('canal_id', $canal->id)
                ->whereKey($data['notice_source_id'])
                ->update(['draft' => null, 'published_at' => now()]);
        }

        return response()->json($result);
    }

    /** Oznamy sa rovno zverejňujú, preto treba právo zakladať aj upravovať. */
    private function authorizeCanal(Request $request, Canal $canal): void
    {
        if ($request->routeIs('admin.*')) {
            return;
        }

        $user = $request->user();

        abort_unless(
            $user->canInCanal((int) $canal->id, 'event.create') && $user->canInCanal((int) $canal->id, 'event.update'),
            403,
        );
    }
}
