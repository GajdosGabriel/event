<?php

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Venue;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Zjednotenie overených duplicít kanálov a miest z kontroly 26. 12. 2026:
 *
 * Miesta (rovnaká adresa a budova, obe zverejnené):
 * - #1161 „Evanjelický kostol (Košice)" → #1083 „Evanjelický kostol (Košice)"
 *   (obe Mlynská 23, 040 01, rovnaký e-mail a telefón).
 * - #1174 „Katedrála sv. Štefana" → #75 „Dóm sv. Štefana (Viedeň)"
 *   (obe Stephansplatz 3, 1010 Viedeň).
 *
 * Kanály (rovnaký organizátor a web, neprevzaté, vlastník user_id=1):
 * - #1601 „Kongregácia misionárov najsätejšieho srdca Ježišovho" → #133
 *   „Misionári Najsvätejšieho Srdca Ježišovho" (misionari.sk).
 * - #1686 „Rehoľa kazateľov - dominikánov na Slovensku" → #954
 *   „Rehoľa bratov kazateľov (bratia dominikáni)" (dominikani.sk).
 * - #1822 „Charita ČR" → #491 „Charita Česká republika" (charita.cz).
 *
 * ResourceMerger pri zlúčení miest zapíše alias cez rememberVenueMerge() a pri
 * kanáloch nastaví merged_into_id (používa ich DuplicateResolver::canalByKey()),
 * čím bráni opätovnému vytvoreniu rovnakých duplicít pri ďalších importoch.
 *
 * Duplicita kanála #2037 vs. #1488 („Rímskokatolícka farnosť sv. Egídia") má
 * odlišných vlastníkov (`user_id=17` vs. `user_id=1`), preto sa automaticky
 * nezlučuje a ostáva na ručné rozhodnutie.
 */
return new class extends Migration
{
    /** Zdroj => [cieľ, názov zdroja, názov cieľa]. */
    private const VENUE_MERGES = [
        1161 => [1083, 'Evanjelický kostol (Košice)', 'Evanjelický kostol (Košice)'],
        1174 => [75, 'Katedrála sv. Štefana', 'Dóm sv. Štefana (Viedeň)'],
    ];

    /** Zdroj => [cieľ, názov zdroja, názov cieľa]. */
    private const CANAL_MERGES = [
        1601 => [133, 'Kongregácia misionárov najsätejšieho srdca Ježišovho', 'Misionári Najsvätejšieho Srdca Ježišovho'],
        1686 => [954, 'Rehoľa kazateľov - dominikánov na Slovensku', 'Rehoľa bratov kazateľov (bratia dominikáni)'],
        1822 => [491, 'Charita ČR', 'Charita Česká republika'],
    ];

    public function up(): void
    {
        $this->merge('venues', self::VENUE_MERGES);
        $this->merge('canals', self::CANAL_MERGES);
    }

    /** @param  array<int, array{int, string, string}>  $merges */
    private function merge(string $kind, array $merges): void
    {
        $class = $kind === 'canals' ? Canal::class : Venue::class;

        foreach ($merges as $sourceId => [$targetId, $sourceName, $targetName]) {
            $source = $class::query()->find($sourceId);
            $target = $class::query()->find($targetId);

            if (! $source || ! $target || $source->name !== $sourceName || $target->name !== $targetName
                || $target->status === ModelStatus::Archived
                || ($source instanceof Canal && ($source->claimed_at !== null || $target->claimed_at !== null || $source->merged_into_id !== null))) {
                continue;
            }

            try {
                DB::transaction(function () use ($kind, $sourceId, $targetId) {
                    app(ResourceMerger::class)->merge($kind, $sourceId, $targetId, null);
                });
            } catch (Throwable $e) {
                Recorder::warning(
                    'admin',
                    'resource.merge_skipped',
                    "Zlúčenie {$kind} #{$sourceId} → #{$targetId} preskočené",
                    subject: $target,
                    context: ['error' => mb_substr($e->getMessage(), 0, 250)],
                );
            }
        }
    }

    public function down(): void
    {
        // Zlúčenia sa automaticky nevracajú.
    }
};
