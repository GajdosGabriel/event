<?php

use App\Models\Event;
use App\Models\File;
use App\Models\Venue;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Chyby importu zo 7. 12. 2026:
 *
 * - #1156 „Kežmarku“ nie je miesto; prehľad prenosov (#11687) patrí pod
 *   „Celé Slovensko“ a dostal rok 2027 namiesto 2026,
 * - #1157 je ten istý dom ako #710 a #1158 je Jezuitský kostol #715.
 *
 * Zlúčenie si import zapamätá, takže tie isté názvy už nové miesto nezaložia.
 */
return new class extends Migration
{
    private const MERGES = [
        [1157, 'Kláštor Školských sestier sv. Františka (Katolícky dom)', 710],
        [1158, 'Hlavné námestie (Františkánske nám.), Bratislava', 715],
    ];

    public function up(): void
    {
        $this->fixBroadcastOverview();

        foreach (self::MERGES as [$sourceId, $name, $targetId]) {
            $source = Venue::query()->find($sourceId);
            $target = Venue::query()->find($targetId);

            if (! $source || ! $target || $source->name !== $name) {
                continue;
            }

            try {
                DB::transaction(function () use ($source, $target) {
                    // Fotka námestia nepatrí ku kostolu.
                    File::query()
                        ->where('fileable_type', $source->getMorphClass())
                        ->where('fileable_id', $source->getKey())
                        ->where('meta->source', 'migration:2027_01_03_image')
                        ->get()
                        ->each(fn (File $file) => $file->delete());

                    app(ResourceMerger::class)->merge('venues', $source->getKey(), $target->getKey(), null);

                    $target->refresh();

                    foreach (['website', 'email', 'phone'] as $field) {
                        if (blank($target->{$field}) && filled($source->{$field})) {
                            $target->{$field} = $source->{$field};
                        }
                    }

                    $target->save();
                });
            } catch (Throwable $e) {
                Recorder::warning('admin', 'resource.merge_skipped', "Zlúčenie miesta #{$source->id} → #{$target->id} preskočené",
                    subject: $target, context: ['error' => mb_substr($e->getMessage(), 0, 250)]);
            }
        }
    }

    private function fixBroadcastOverview(): void
    {
        $event = Event::query()->find(11687);
        $venue = Venue::query()->find(1156);
        $nationwide = Venue::query()->where('category', 'fallback')->where('slug', 'cele-slovensko')->first();

        if (! $event || ! $venue || ! $nationwide || $venue->name !== 'Kežmarku' || $event->venue_id !== $venue->id) {
            return;
        }

        if ($event->start_at?->year === 2027) {
            $event->start_at = $event->start_at->subYear();
            $event->end_at = $event->end_at?->subYear();
            $event->name = str_replace('decembra 2027', 'decembra 2026', $event->name);
            $event->body = str_replace('decembra 2027', 'decembra 2026', (string) $event->body);
        }

        $event->venue_id = $nationwide->id;
        // Bez observerov: oprava údajov nie je zmena termínu pre odberateľov.
        $event->saveQuietly();

        if (! Event::withTrashed()->where('venue_id', $venue->id)->exists()) {
            DB::table('canal_venue')->where('venue_id', $venue->id)->delete();
            $venue->delete();
        }
    }

    public function down(): void
    {
        // Opravy a zlúčenia sa nevracajú.
    }
};
