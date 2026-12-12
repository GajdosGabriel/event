<?php

namespace App\Console\Commands;

use App\Services\Views\RecentViewRecorder;
use Illuminate\Console\Command;

/**
 * Zmaže expirované podujatia a nadbytočné záznamy z histórie pozerania
 * prihlásených používateľov.
 */
class PruneRecentViews extends Command
{
    protected $signature = 'app:recent-views-prune';

    protected $description = 'Prune expired events and excess rows from user recent views';

    public function handle(RecentViewRecorder $recorder): int
    {
        $deleted = $recorder->pruneAll();
        $this->info("Pruned {$deleted} recent view rows.");

        return self::SUCCESS;
    }
}
