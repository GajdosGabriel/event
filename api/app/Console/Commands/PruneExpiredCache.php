<?php

namespace App\Console\Commands;

use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Maže vypršané záznamy z databázovej cache (`cache`, `cache_locks`) aj zo
 * súborovej (`storage/framework/cache/data`).
 *
 * Oba story zmažú vypršaný kľúč len vtedy, keď ho niekto znova prečíta. Kľúče,
 * ktoré sa už nikdy neprečítajú (throttle podľa IP, počty štítkov pre jednu
 * kombináciu filtrov, jednorazové zámky), by ostali navždy. Laravel na to
 * vlastný príkaz nemá.
 *
 * Súbory sa čistia bez ohľadu na CACHE_STORE: rate limiter ich používa aj pri
 * databázovej cache (config/cache.php → limiter).
 */
class PruneExpiredCache extends Command
{
    protected $signature = 'app:cache-prune-expired
        {--time-budget=20 : Strop behu v sekundách (0 = bez stropu)}';

    protected $description = 'Delete expired entries from the database and file cache';

    /** Po dávkach, aby jeden DELETE nedržal zámok na celej tabuľke. */
    private const CHUNK = 5000;

    /**
     * Priečinok sa maže až po hodine bez zmeny. FileStore ho najprv založí a až
     * potom doň zapíše — čerstvý prázdny priečinok môže práve čakať na súbor.
     */
    private const EMPTY_DIRECTORY_AGE = 3600;

    private float $startedAt;

    private int $timeBudget;

    public function handle(): int
    {
        $this->startedAt = microtime(true);
        $this->timeBudget = max(0, (int) $this->option('time-budget'));

        $deleted = $this->pruneDatabase() + $this->pruneFiles();

        $this->info('PruneExpiredCache: zmazané '.collect($deleted)
            ->map(fn ($count, $source) => "{$source}={$count}")
            ->implode(', '));

        return self::SUCCESS;
    }

    /**
     * @return array<string, int> počet zmazaných riadkov podľa tabuľky
     */
    private function pruneDatabase(): array
    {
        $connection = config('cache.stores.database.connection');
        $tables = array_unique(array_filter([
            config('cache.stores.database.table', 'cache'),
            config('cache.stores.database.lock_table') ?: 'cache_locks',
        ]));

        $now = now()->getTimestamp();
        $deleted = [];

        foreach ($tables as $table) {
            $deleted[$table] = 0;

            if (! DB::connection($connection)->getSchemaBuilder()->hasTable($table)) {
                continue;
            }

            do {
                $batch = DB::connection($connection)->table($table)
                    ->where('expiration', '<=', $now)
                    ->limit(self::CHUNK)
                    ->delete();

                $deleted[$table] += $batch;

                if ($this->outOfTime()) {
                    break 2;
                }
            } while ($batch > 0);
        }

        return $deleted;
    }

    /**
     * Prerušený beh nič nepamätá: ďalší prejde priečinok odznova a keďže
     * vypršané súbory už zmizli, dostane sa ďalej.
     *
     * @return array{files: int, directories: int}
     */
    private function pruneFiles(): array
    {
        $deleted = ['files' => 0, 'directories' => 0];
        $path = (string) config('cache.stores.file.path');

        if ($path === '' || ! is_dir($path)) {
            return $deleted;
        }

        $now = now()->getTimestamp();
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        /** @var SplFileInfo $entry */
        foreach ($entries as $entry) {
            if ($this->outOfTime()) {
                break;
            }

            if ($entry->isDir()) {
                // rmdir neprázdny priečinok odmietne, preto netreba kontrolu.
                clearstatcache(true, $entry->getPathname());

                if (@filemtime($entry->getPathname()) <= $now - self::EMPTY_DIRECTORY_AGE
                    && @rmdir($entry->getPathname())) {
                    $deleted['directories']++;
                }

                continue;
            }

            // Len súbory, ktoré založil FileStore (sha1 kľúča) — nie .gitignore.
            if (! preg_match('/^[0-9a-f]{40}$/', $entry->getFilename())) {
                continue;
            }

            // Súbor začína desaťciferným časom vypršania. Kratší obsah znamená,
            // že ho práve niekto zapisuje. Súbor mohol medzitým aj zmiznúť.
            $expiresAt = (string) @file_get_contents($entry->getPathname(), false, null, 0, 10);

            if (strlen($expiresAt) === 10 && ctype_digit($expiresAt)
                && (int) $expiresAt <= $now
                && @unlink($entry->getPathname())) {
                $deleted['files']++;
            }
        }

        return $deleted;
    }

    private function outOfTime(): bool
    {
        return $this->timeBudget > 0 && microtime(true) - $this->startedAt > $this->timeBudget;
    }
}
