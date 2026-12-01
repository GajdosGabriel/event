<?php

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\File;
use App\Models\Venue;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Obrázky kanálov a miest bez obrázka k 1. 12. 2026 a najnovšie záznamy
 * z importu (kanály #1997, #1998, miesta #1137 – #1141).
 *
 * Obrázky sú v assets/2026_12_10_images spolu s manifest.json (ID, očakávaný
 * názov, súbor, meta): logá a fotky z vlastných webov organizácií (výber
 * z app:canals-find-logos a app:canals-find-photos) a fotky kostolov či miest
 * z Wikimedia Commons (autor a licencia v meta), všetko po vizuálnej kontrole.
 * Obrázok dostane len kanál či miesto bez obrázka so zhodným názvom; prevzatý,
 * zlúčený či zmazaný kanál a archivované miesto sa nemenia.
 *
 * Duplicity: #1137 je košický Dóm sv. Alžbety (#109), #1138 Klariská ulica je
 * Koncertná sieň Klarisky (#996), #1140 Za Sokolovňou je Kalvársky vrch (#990)
 * a kanál #1998 je tá istá organizátorka ako #1997. Miesto #1139 dostane adresu
 * so súradnicami (vyveska.sk, OpenStreetMap) a popis, #1997 popis a polohu
 * z kbkouc.sk.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2026_12_10_image';

    private const DIRECTORY = __DIR__.'/assets/2026_12_10_images';

    /** Zdroj => [cieľ, názov zdroja, názov cieľa]. */
    private const VENUE_MERGES = [
        1137 => [109, 'Dóme sv. Alžbety', 'Dóm svätej Alžbety'],
        1138 => [996, 'Klariská ulica', 'Koncertná sieň Klarisky'],
        1140 => [990, 'Za Sokolovňou, Bratislava', 'Kalvársky vrch'],
    ];

    private const CANAL_MERGES = [
        1998 => [1997, 'Mgr. Katarína Bujnová', 'KB kouč - Mgr. Katarína Bujnová'],
    ];

    public function up(): void
    {
        $this->completeVenue();
        $this->completeCanal();
        $this->merge('venues', self::VENUE_MERGES);
        $this->merge('canals', self::CANAL_MERGES);
        $this->attachImages();
    }

    private function completeVenue(): void
    {
        $venue = Venue::query()->find(1139);

        if (! $venue || $venue->status === ModelStatus::Archived || $venue->name !== 'Duchovné centrum sv. Norberta') {
            return;
        }

        $changes = [];

        if (trim((string) $venue->street) === '') {
            $changes['street'] = 'P. Jantauscha 668/9';
        }

        // Poloha stredu obce sa spresní na budovu; ručne zadaná ostáva.
        if ($venue->coordinates_source !== 'manual' && abs((float) $venue->latitude - 48.6195312) < 0.0001) {
            $changes += ['latitude' => 48.6187769, 'longitude' => 17.7232174, 'coordinates_source' => 'address'];
        }

        if (trim((string) $venue->body) === '') {
            $changes['body'] = $this->paragraphs([
                'Duchovné centrum sv. Norberta sa nachádza vo Vrbovom v okrese Piešťany na ulici P. Jantauscha 668/9.',
                'Konajú sa tu duchovné obnovy, napríklad viacdňové stretnutia pre ženy.',
                'Presné miesto, čas a vstup si overte vždy v detaile podujatia.',
            ]);
        }

        $this->save($venue, $changes, 'venues', 'Miesto');
    }

    private function completeCanal(): void
    {
        $canal = Canal::query()->find(1997);

        if (! $canal || $canal->claimed_at !== null || $canal->merged_into_id !== null
            || $canal->name !== 'KB kouč - Mgr. Katarína Bujnová') {
            return;
        }

        $changes = [];

        if ($canal->coordinates_source !== 'manual' && abs((float) $canal->latitude - 48.7411522) < 0.0001) {
            $changes = ['latitude' => 48.5918, 'longitude' => 17.8273, 'coordinates_source' => 'address'];
        }

        // Popis z generátora má jeden odsek.
        if (substr_count((string) $canal->body, '<p') < 2) {
            $changes['body'] = $this->paragraphs([
                'KB kouč je súkromná poradňa Mgr. Kataríny Bujnovej, kresťanskej koučky z Piešťan. Ponúka individuálne, predmanželské a manželské poradenstvo, koučing a prácu s emóciami.',
                'Katarína Bujnová je členkou Asociácie kresťanských koučov. Predtým viac ako päť rokov pracovala ako poradkyňa v Centre pomoci pre rodinu.',
                'Kanál prináša pozvánky na jej duchovné obnovy a vzťahové programy pre ženy a manželov. Podrobnosti nájdete vždy v detaile podujatia.',
            ]);
        }

        $this->save($canal, $changes, 'canals', 'Kanál');
    }

    /** @param  array<int, string>  $paragraphs */
    private function paragraphs(array $paragraphs): string
    {
        return implode('', array_map(fn (string $p) => '<p>'.e($p).'</p>', $paragraphs));
    }

    /** @param  array<string, mixed>  $changes */
    private function save(Model $model, array $changes, string $channel, string $label): void
    {
        if ($changes === []) {
            return;
        }

        $model->forceFill($changes)->save();
        Recorder::info($channel, 'profile_described', "{$label} {$model->name}: doplnené ".implode(', ', array_keys($changes)),
            status: 'ok', subject: $model, context: ['fields' => array_keys($changes)]);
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
                || ($source instanceof Canal && ($source->claimed_at !== null || $target->claimed_at !== null))) {
                continue;
            }

            try {
                DB::transaction(function () use ($kind, $source, $sourceId, $targetId) {
                    // Rozpracované miesto bez podujatí zlúčenie do zverejneného pustí len archivované.
                    if ($source instanceof Venue && $source->status === ModelStatus::Draft
                        && ! Event::withTrashed()->where('venue_id', $sourceId)->exists()) {
                        $source->forceFill(['status' => ModelStatus::Archived])->save();
                    }

                    app(ResourceMerger::class)->merge($kind, $sourceId, $targetId, null);
                });
            } catch (Throwable $e) {
                Recorder::warning('admin', 'resource.merge_skipped', "Zlúčenie {$kind} #{$sourceId} → #{$targetId} preskočené",
                    subject: $target, context: ['error' => mb_substr($e->getMessage(), 0, 250)]);
            }
        }
    }

    private function attachImages(): void
    {
        $manifest = self::DIRECTORY.'/manifest.json';

        if (! Schema::hasTable('files') || ! is_file($manifest)) {
            return;
        }

        foreach (json_decode((string) file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR) as $item) {
            $class = $item['type'] === 'canal' ? Canal::class : Venue::class;
            $model = $class::query()->find($item['id']);
            $path = self::DIRECTORY.'/'.$item['file'];

            if (! $model || $model->name !== $item['name'] || ! is_file($path) || $this->hasImage($model)
                || ($model instanceof Canal && ($model->claimed_at !== null || $model->merged_into_id !== null))
                || ($model instanceof Venue && $model->status === ModelStatus::Archived)) {
                continue;
            }

            try {
                $model->addFiles(
                    files: new UploadedFile($path, $item['file'], null, null, true),
                    type: FileType::IMAGE,
                    makePrimary: true,
                    meta: ['source' => self::SOURCE] + $item['meta'],
                );
            } catch (Throwable $e) {
                Recorder::warning('files', 'photo_skipped', "Obrázok {$item['file']} sa nenahral",
                    subject: $model, context: ['error' => mb_substr($e->getMessage(), 0, 250)]);
            }
        }
    }

    private function hasImage(Model $model): bool
    {
        return File::query()
            ->where('fileable_type', $model->getMorphClass())
            ->where('fileable_id', $model->getKey())
            ->where('type', FileType::IMAGE->value)
            ->exists();
    }

    public function down(): void
    {
        // Doplnené údaje a zlúčenia sa nevracajú; odstránia sa len nahraté obrázky.
        if (! Schema::hasTable('files')) {
            return;
        }

        File::query()
            ->where('meta->source', self::SOURCE)
            ->get()
            ->each(fn (File $file) => $file->delete());
    }
};
