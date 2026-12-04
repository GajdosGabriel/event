<?php

use App\Enums\ModelStatus;
use App\Models\File;
use App\Models\Venue;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * #1150 Františkánsky kostol je ten istý bratislavský kostol ako #1026 Kostol
 * Zvestovania Pána na Františkánskom námestí. Cieľ preberie podujatia, e-mail
 * a presnejší web. Fotka zdroja je tá istá ako hlavná fotka cieľa (Wikimedia
 * Commons „Františkánsky kostol priečelie“), preto sa neprenáša dvakrát.
 */
return new class extends Migration
{
    private const OLD_WEBSITE = 'http://www.frantiskani.sk';

    public function up(): void
    {
        $source = Venue::query()->find(1150);
        $target = Venue::query()->find(1026);

        if (! $source || ! $target || $source->name !== 'Františkánsky kostol'
            || $target->name !== 'Kostol Zvestovania Pána (Bratislava)' || $target->status === ModelStatus::Archived) {
            return;
        }

        try {
            DB::transaction(function () use ($source, $target) {
                File::query()
                    ->where('fileable_type', $source->getMorphClass())
                    ->where('fileable_id', $source->getKey())
                    ->where('meta->source', 'migration:2026_12_14_image')
                    ->get()
                    ->each(fn (File $file) => $file->delete());

                app(ResourceMerger::class)->merge('venues', $source->getKey(), $target->getKey(), null);

                $changes = [];

                if (trim((string) $target->email) === '' && trim((string) $source->email) !== '') {
                    $changes['email'] = $source->email;
                }

                if ($target->website === self::OLD_WEBSITE && trim((string) $source->website) !== '') {
                    $changes['website'] = $source->website;
                }

                if ($changes !== []) {
                    $target->forceFill($changes)->save();
                }
            });
        } catch (Throwable $e) {
            Recorder::warning('admin', 'resource.merge_skipped', 'Zlúčenie miesta #1150 → #1026 preskočené',
                subject: $target, context: ['error' => mb_substr($e->getMessage(), 0, 250)]);
        }
    }

    public function down(): void
    {
        // Zlúčenie sa nevracia.
    }
};
