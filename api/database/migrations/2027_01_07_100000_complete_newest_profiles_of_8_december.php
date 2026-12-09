<?php

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\File;
use App\Models\Venue;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;

/**
 * Najnovšie profily (import z 8. 12. 2026).
 *
 * - miesta 1159–1163: fotky kostolov a Mincovne z Wikimedia Commons, e-maily,
 *   poloha podľa adresy; kostol v Košiciach (1161) bol omylom v obci Soľ
 *   (adresa, PSČ a poloha patrili Soli), Rimavská Sobota (1162) mala polohu
 *   iného kostola v Dúžave,
 * - kanály 2008–2013 (cirkevné zbory a obec): poloha podľa adresy, web zboru
 *   Legionárska a fotky kostolov.
 *
 * Obrázky sú v assets/2027_01_07_images (manifest.json). Údaj sa dopĺňa len do
 * prázdneho poľa, súradnice sa menia len z uvedenej pôvodnej šírky a nikdy nie
 * ručne zadané. E-maily kanálov sa nedopĺňajú (CanalObserver ponúka prevzatie).
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_07_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_07_images';

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2008 => [
            'name' => 'Horné Saliby',
            'at' => [48.7411522, 48.1244378, 17.7487104, 'address'],
        ],
        2009 => [
            'name' => 'CZ ECAV Batizovce',
            'at' => [48.7411522, 49.0755994, 20.1830531, 'address'],
        ],
        2010 => [
            'name' => 'CZ ECAV Soľ',
            'at' => [48.7411522, 48.9269575, 21.5949603, 'address'],
        ],
        2011 => [
            'name' => 'CZ ECAV Bratislava Legionárska a EBF UK',
            'fill' => ['website' => 'https://legionarska.sk'],
        ],
        2012 => [
            'name' => 'CZ ECAV Rimavská Sobota',
            'at' => [48.7411522, 48.3858732, 20.0136199, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1159 => [
            'name' => 'Evanjelický kostol',
            'fill' => ['email' => 'hornesaliby@hornesaliby.sk'],
        ],
        1160 => [
            'name' => 'Sála kultúrneho domu',
            'at' => [49.0743511, 49.073431, 20.185611, 'address'],
        ],
        1161 => [
            'name' => 'Evanjelický kostol (Košice)',
            'fix' => ['street' => ['59', 'Mlynská 23'], 'postcode' => ['094 35', '040 01'], 'village_id' => [3226, 1565]],
            'at' => [48.9270917, 48.7211205, 21.2607252, 'address'],
        ],
        1162 => [
            'name' => 'Evanjelický kostol',
            'fill' => ['email' => 'rim.sobota@ecav.sk'],
            'fix' => ['street' => ['21', 'Cukrovarská 141']],
            'at' => [48.3518187, 48.3858732, 20.0136199, 'address'],
        ],
        1163 => [
            'name' => 'Mincovňa',
            'fill' => ['email' => 'expozicia@mint.sk'],
        ],
    ];

    public function up(): void
    {
        foreach (self::CANALS as $id => $data) {
            $this->complete(Canal::query()->find($id), $data, 'canals', 'Kanál');
        }

        foreach (self::VENUES as $id => $data) {
            $this->complete(Venue::query()->find($id), $data, 'venues', 'Miesto');
        }

        $this->attachImages();
    }

    /** @param  array<string, mixed>  $data */
    private function complete(?Model $model, array $data, string $channel, string $label): void
    {
        if (! $model || $model->name !== $data['name'] || ! $this->mayChange($model)) {
            return;
        }

        $changes = [];

        foreach ($data['fill'] ?? [] as $field => $value) {
            if (trim((string) $model->{$field}) === '') {
                $changes[$field] = $value;
            }
        }

        foreach ($data['fix'] ?? [] as $field => [$wrong, $right]) {
            if ((string) $model->{$field} === (string) $wrong) {
                $changes[$field] = $right;
            }
        }

        if (isset($data['at'])) {
            [$from, $latitude, $longitude, $source] = $data['at'];

            if ($model->coordinates_source !== 'manual' && abs((float) $model->latitude - $from) < 0.00001) {
                $changes += ['latitude' => $latitude, 'longitude' => $longitude, 'coordinates_source' => $source];
            }
        }

        // Jednoodsekový popis je z generátora; viacodsekový ostáva.
        if (isset($data['body']) && substr_count((string) $model->body, '<p') < 2) {
            $changes['body'] = implode('', array_map(fn (string $p) => '<p>'.e($p).'</p>', $data['body']));
        }

        if (isset($data['text']) && str_contains((string) $model->body, $data['text'][0])) {
            $changes['body'] = str_replace($data['text'][0], $data['text'][1], (string) $model->body);
        }

        if ($changes === []) {
            return;
        }

        $model->forceFill($changes)->save();
        Recorder::info($channel, 'profile_described', "{$label} {$model->name}: doplnené ".implode(', ', array_keys($changes)),
            status: 'ok', subject: $model, context: ['fields' => array_keys($changes)]);
    }

    private function mayChange(Model $model): bool
    {
        return $model instanceof Canal
            ? $model->claimed_at === null && $model->merged_into_id === null
            : $model->status !== ModelStatus::Archived;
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
                || ! $this->mayChange($model)) {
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
        // Doplnené údaje sa nevracajú; odstránia sa len nahraté obrázky.
        if (! Schema::hasTable('files')) {
            return;
        }

        File::query()
            ->where('meta->source', self::SOURCE)
            ->get()
            ->each(fn (File $file) => $file->delete());
    }
};
