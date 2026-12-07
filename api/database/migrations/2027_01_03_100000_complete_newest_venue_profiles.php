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
 * Najnovšie profily (produkcia 7. 12. 2026).
 *
 * - kláštor v Žiline (1157): adresa a kontakty zo skolskesestry.sk, poloha
 *   podľa staršieho záznamu toho istého domu (710),
 * - Hlavné námestie (1158): adresa, poloha z OpenStreetMap a fotka,
 * - fotky knižnice KU a Evanjelického kolégia, web UPC v Trnave.
 *
 * Obrázky sú v assets/2027_01_03_images (manifest.json). Údaj sa dopĺňa len do
 * prázdneho poľa, súradnice sa menia len z uvedenej pôvodnej šírky a nikdy nie
 * ručne zadané. E-maily kanálov sa nedopĺňajú.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_03_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_03_images';

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1949 => [
            'name' => 'Univerzitné pastoračné centrum sv. Stanislava Kostku',
            'fill' => ['website' => 'https://upece.sk'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1157 => [
            'name' => 'Kláštor Školských sestier sv. Františka (Katolícky dom)',
            'fill' => [
                'street' => 'J. M. Hurbana 44',
                'postcode' => '010 01',
                'website' => 'https://skolskesestry.sk',
                'email' => 'provincialat@skolskesestry.sk',
                'phone' => '0911 53 51 53',
            ],
            'at' => [49.2053831, 49.2260062, 18.7357412, 'address'],
        ],
        1158 => [
            'name' => 'Hlavné námestie (Františkánske nám.), Bratislava',
            'fill' => ['street' => 'Hlavné námestie', 'postcode' => '811 01'],
            'at' => [48.1435026, 48.1434654, 17.1082418, 'address'],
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
            if ($model->{$field} === $wrong) {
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
