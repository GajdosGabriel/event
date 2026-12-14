<?php

namespace App\Console\Commands;

use App\Models\NoticeSource;
use App\Services\Notices\NoticeSourceChecker;
use Illuminate\Console\Command;

/**
 * Denná kontrola webov zdrojov oznamov. Stiahnutie je lacné, AI sa volá len pri
 * zmene a len do limitu na jeden beh (zvyšok sa dorobí pri ďalšom behu).
 * Beží v krátkych dávkach, lebo sa zmestí do jedného webcron requestu.
 */
class CheckNoticeSources extends Command
{
    protected $signature = 'app:notice-sources-check {--batch=8 : Najviac zdrojov na beh} {--ai=3 : Najviac volaní AI na beh}';

    protected $description = 'Check notice source websites for changes and prepare drafts when they changed';

    public function handle(NoticeSourceChecker $checker): int
    {
        $sources = NoticeSource::query()
            ->whereHas('canal')
            ->whereNotNull('approved_at')
            ->whereNull('paused_at')
            // Web sa kontroluje dvakrát za svoj odhadnutý interval zmien (denne,
            // kým odhad nie je): zmena sa tak zistí najneskôr do polovice intervalu.
            ->where(fn ($q) => $q->whereNull('last_checked_at')->orWhereRaw(
                'last_checked_at <= DATE_SUB(NOW(), INTERVAL GREATEST(23, CEIL(COALESCE(estimated_interval_days, 1) / 2) * 24 - 1) HOUR)',
            ))
            ->orderBy('last_checked_at')
            ->limit((int) $this->option('batch'))
            ->get();

        $aiLeft = (int) $this->option('ai');
        $changed = 0;

        foreach ($sources as $source) {
            $before = $source->last_changed_at;

            if (! $checker->check($source, $aiLeft > 0)) {
                continue;
            }

            if ($source->last_changed_at != $before) {
                $changed++;
            }

            // AI sa mohla volať aj bez zmeny — pri čítaní príloh zdroja pri prvom načítaní.
            if ($source->checks()->latest('id')->value('ai_called')) {
                $aiLeft--;
            }
        }

        $this->info("Checked notice sources: {$sources->count()}, changed: {$changed}");

        return self::SUCCESS;
    }
}
