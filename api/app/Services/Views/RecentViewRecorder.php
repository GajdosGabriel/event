<?php

namespace App\Services\Views;

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Záznam naposledy pozretých podujatí a kanálov prihláseného používateľa.
 *
 * Zapisuje sa cez upsert po zloženom primárnom kľúči, takže opakované kliknutie
 * na rovnaké podujatie či kanál nevytvára nové riadky. Expirované podujatia sa
 * do histórie neukladajú — v takom prípade sa zapíše iba ich kanál, aby sa
 * používateľ vedel prihlásiť na odber.
 */
class RecentViewRecorder
{
    public const TYPE_EVENT = 'event';

    public const TYPE_CANAL = 'canal';

    public const MAX_EVENTS = 20;

    public const MAX_CANALS = 15;

    private const BOT_PATTERN = '~bot|crawl|spider|slurp|headless|preview|monitor|curl|wget|python-requests|facebookexternalhit|whatsapp|telegram~i';

    public function recordEvent(?User $user, Event $event, ?string $userAgent = null): void
    {
        if (! $this->shouldRecord($user, $userAgent)) {
            return;
        }

        try {
            $now = now();
            $rows = [];

            if (! $this->isExpired($event)) {
                $rows[] = [
                    'user_id' => $user->id,
                    'viewable_type' => self::TYPE_EVENT,
                    'viewable_id' => $event->id,
                    'viewed_at' => $now,
                ];
            }

            if ($event->canal_id !== null) {
                $rows[] = [
                    'user_id' => $user->id,
                    'viewable_type' => self::TYPE_CANAL,
                    'viewable_id' => (int) $event->canal_id,
                    'viewed_at' => $now,
                ];
            }

            if ($rows === []) {
                return;
            }

            DB::table('user_recent_views')->upsert(
                $rows,
                ['user_id', 'viewable_type', 'viewable_id'],
                ['viewed_at'],
            );

            $this->maybeTrimUser($user->id);
        } catch (\Throwable) {
            // Zlyhanie histórie nesmie zhodiť verejný detail podujatia.
        }
    }

    public function recordCanal(?User $user, Canal $canal, ?string $userAgent = null): void
    {
        if (! $this->shouldRecord($user, $userAgent)) {
            return;
        }

        try {
            DB::table('user_recent_views')->upsert(
                [[
                    'user_id' => $user->id,
                    'viewable_type' => self::TYPE_CANAL,
                    'viewable_id' => $canal->id,
                    'viewed_at' => now(),
                ]],
                ['user_id', 'viewable_type', 'viewable_id'],
                ['viewed_at'],
            );

            $this->maybeTrimUser($user->id);
        } catch (\Throwable) {
            // Zlyhanie histórie nesmie zhodiť verejný detail kanála.
        }
    }

    public function isExpired(Event $event): bool
    {
        if ($event->end_at !== null) {
            return $event->end_at->isPast();
        }

        if ($event->start_at !== null) {
            return $event->start_at->lt(now()->startOfDay());
        }

        return false;
    }

    /**
     * Zmaže expirované alebo nepublikované podujatia a oreže históriu na
     * maximálny počet položiek na používateľa.
     */
    public function pruneAll(): int
    {
        $todayStart = now()->startOfDay();
        $now = now();

        $deleted = DB::table('user_recent_views')
            ->where('viewable_type', self::TYPE_EVENT)
            ->whereNotExists(function ($query) use ($todayStart, $now) {
                $query->select(DB::raw(1))
                    ->from('events')
                    ->whereColumn('events.id', 'user_recent_views.viewable_id')
                    ->whereIn('events.status', ModelStatus::publiclyReadableValues())
                    ->where(function ($date) use ($todayStart, $now) {
                        $date->where('events.end_at', '>=', $now)
                            ->orWhere(function ($noEnd) use ($todayStart) {
                                $noEnd->whereNull('events.end_at')
                                    ->where(function ($start) use ($todayStart) {
                                        $start->whereNull('events.start_at')
                                            ->orWhere('events.start_at', '>=', $todayStart);
                                    });
                            });
                    });
            })
            ->delete();

        $deleted += $this->trimTypeExcess(self::TYPE_EVENT, self::MAX_EVENTS);
        $deleted += $this->trimTypeExcess(self::TYPE_CANAL, self::MAX_CANALS);

        return $deleted;
    }

    public function trimUser(int $userId): int
    {
        return $this->trimUserType($userId, self::TYPE_EVENT, self::MAX_EVENTS)
            + $this->trimUserType($userId, self::TYPE_CANAL, self::MAX_CANALS);
    }

    private function maybeTrimUser(int $userId): void
    {
        if (random_int(1, 20) === 1) {
            $this->trimUser($userId);
        }
    }

    private function trimTypeExcess(string $type, int $limit): int
    {
        $userIds = DB::table('user_recent_views')
            ->select('user_id')
            ->where('viewable_type', $type)
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > ?', [$limit])
            ->pluck('user_id');

        $deleted = 0;
        foreach ($userIds as $userId) {
            $deleted += $this->trimUserType((int) $userId, $type, $limit);
        }

        return $deleted;
    }

    private function trimUserType(int $userId, string $type, int $limit): int
    {
        $cutoff = DB::table('user_recent_views')
            ->where('user_id', $userId)
            ->where('viewable_type', $type)
            ->orderByDesc('viewed_at')
            ->offset($limit - 1)
            ->limit(1)
            ->value('viewed_at');

        if ($cutoff === null) {
            return 0;
        }

        $keepIds = DB::table('user_recent_views')
            ->where('user_id', $userId)
            ->where('viewable_type', $type)
            ->orderByDesc('viewed_at')
            ->limit($limit)
            ->pluck('viewable_id');

        return DB::table('user_recent_views')
            ->where('user_id', $userId)
            ->where('viewable_type', $type)
            ->whereNotIn('viewable_id', $keepIds)
            ->delete();
    }

    private function shouldRecord(?User $user, ?string $userAgent): bool
    {
        if ($user === null) {
            return false;
        }

        if ($userAgent !== null && $userAgent !== '' && preg_match(self::BOT_PATTERN, $userAgent) === 1) {
            return false;
        }

        return true;
    }
}
