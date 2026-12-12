<?php

namespace App\Http\Controllers\Me;

use App\Enums\ModelStatus;
use App\Http\Controllers\Controller;
use App\Models\Canal;
use App\Models\Event;
use App\Models\Subscription;
use App\Services\Views\RecentViewRecorder;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Naposledy pozreté podujatia a kanály prihláseného používateľa.
 *
 * Expirované podujatia sa nevracajú (hlavný zámer je rýchly odber kanálov
 * z aktuálne navštívených akcií).
 */
class RecentViewController extends Controller
{
    private const LIMIT_EVENTS = 5;

    private const LIMIT_CANALS = 6;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $email = mb_strtolower(trim((string) $user->email));

        $followedIds = $email !== ''
            ? Subscription::query()
                ->active()
                ->where('subscribable_type', Canal::class)
                ->where('email', $email)
                ->pluck('subscribable_id')
                ->flip()
            : collect();

        $eventRows = DB::table('user_recent_views')
            ->where('user_id', $user->id)
            ->where('viewable_type', RecentViewRecorder::TYPE_EVENT)
            ->orderByDesc('viewed_at')
            ->limit(RecentViewRecorder::MAX_EVENTS)
            ->get(['viewable_id', 'viewed_at']);

        $eventsById = $eventRows->isNotEmpty()
            ? Event::query()
                ->with('canal:id,name,slug,status')
                ->whereIn('id', $eventRows->pluck('viewable_id'))
                ->whereIn('status', ModelStatus::publiclyReadableValues())
                ->where(function ($date) {
                    $now = now();
                    $todayStart = $now->copy()->startOfDay();
                    $date->where('end_at', '>=', $now)
                        ->orWhere(function ($noEnd) use ($todayStart) {
                            $noEnd->whereNull('end_at')
                                ->where(function ($start) use ($todayStart) {
                                    $start->whereNull('start_at')
                                        ->orWhere('start_at', '>=', $todayStart);
                                });
                        });
                })
                ->get(['id', 'name', 'slug', 'start_at', 'end_at', 'canal_id', 'status'])
                ->keyBy('id')
            : collect();

        $events = [];
        foreach ($eventRows as $row) {
            /** @var Event|null $event */
            $event = $eventsById->get($row->viewable_id);
            if (! $event) {
                continue;
            }
            $canal = $event->getRelation('canal');
            $canalVisible = $canal instanceof Canal && in_array(
                $canal->status instanceof ModelStatus ? $canal->status->value : $canal->status,
                ModelStatus::publiclyReadableValues(),
                true,
            );

            $events[] = [
                'id' => $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
                'start_at' => $event->start_at instanceof CarbonInterface ? $event->start_at->toIso8601String() : $event->start_at,
                'viewed_at' => (string) $row->viewed_at,
                'canal' => $canalVisible ? [
                    'id' => $canal->id,
                    'name' => $canal->name,
                    'slug' => $canal->slug,
                    'following' => $followedIds->has($canal->id),
                ] : null,
            ];

            if (count($events) >= self::LIMIT_EVENTS) {
                break;
            }
        }

        $canalRows = DB::table('user_recent_views')
            ->where('user_id', $user->id)
            ->where('viewable_type', RecentViewRecorder::TYPE_CANAL)
            ->orderByDesc('viewed_at')
            ->limit(RecentViewRecorder::MAX_CANALS)
            ->get(['viewable_id', 'viewed_at']);

        $canalsById = $canalRows->isNotEmpty()
            ? Canal::query()
                ->whereIn('id', $canalRows->pluck('viewable_id'))
                ->whereIn('status', ModelStatus::publiclyReadableValues())
                ->get(['id', 'name', 'slug', 'status'])
                ->keyBy('id')
            : collect();

        $canals = [];
        foreach ($canalRows as $row) {
            /** @var Canal|null $canal */
            $canal = $canalsById->get($row->viewable_id);
            if (! $canal) {
                continue;
            }
            $canals[] = [
                'id' => $canal->id,
                'name' => $canal->name,
                'slug' => $canal->slug,
                'viewed_at' => (string) $row->viewed_at,
                'following' => $followedIds->has($canal->id),
            ];

            if (count($canals) >= self::LIMIT_CANALS) {
                break;
            }
        }

        return response()->json([
            'events' => $events,
            'canals' => $canals,
        ]);
    }

    public function destroy(Request $request, string $type, int $id): JsonResponse
    {
        DB::table('user_recent_views')
            ->where('user_id', $request->user()->id)
            ->where('viewable_type', $type)
            ->where('viewable_id', $id)
            ->delete();

        return response()->json(['status' => 'ok']);
    }
}
