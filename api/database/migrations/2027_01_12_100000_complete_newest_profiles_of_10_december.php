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
 * Najnovšie profily (import z 10. 12. 2026) — doplnené podľa stavu produkcie.
 *
 * - kanál 2020 (Slovenská evanjelická aliancia): telefón z eask.sk, oprava obce
 *   na Bratislavu (242), GPS súradnice pre Pri Šajbách 7559/1 a logo z eask.sk,
 * - kanál 2021 (Il Cuore Barocco o.z): oprava obce z Prešova na Bratislavu (242),
 *   GPS súradnice pre Kmeťovo nám. 3, nahradenie všeobecného popisu a fotka
 *   súboru z ilcuorebarocco.com,
 * - miesto 1171 (Nyáryovská kúria): fotka z Wikimedia Commons,
 * - miesto 1172 (Heydukova ul. 10 (blok C)): PSČ, web, e-mail, telefón OÚSA
 *   a doplnenie čísla ulice.
 *
 * Údaj sa dopĺňa len do prázdneho poľa (alebo pri zhode pôvodného placeholderu),
 * súradnice sa menia len zo stredovej šírky a nikdy nie ručne zadané.
 * Obrázky sú v assets/2027_01_12_images.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_12_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_12_images';

    /** Šírka, ktorú má kanál bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2020 => [
            'name' => 'Slovenská evanjelická aliancia',
            'fill' => ['phone' => '+421 902 536 535'],
            'fix' => ['municipality_id' => [4209, 242]],
            'at' => [self::PLACEHOLDER, 48.2042381, 17.1605553, 'address'],
        ],
        2021 => [
            'name' => 'Il Cuore Barocco o.z',
            'fix' => [
                'municipality_id' => [2822, 242],
                'body' => [
                    '<p>Il Cuore Barocco o.z — organizátor podujatí. Podujatia sú preberané z verejných zdrojov.</p>',
                    '<p>Il Cuore Barocco je slovenský hudobný súbor založený v roku 2010, ktorý sa špecializuje na historicky poučenú interpretáciu hudby obdobia baroka a klasicizmu na dobových nástrojoch.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.1554910, 17.1206267, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1172 => [
            'name' => 'Heydukova ul. 10 (blok C)',
            'fill' => [
                'postcode' => '812 50',
                'website' => 'https://www.ousa.sk',
                'email' => 'ousa@ousa.sk',
                'phone' => '+421 2 3224 9111',
            ],
            'fix' => ['street' => ['Heydukova', 'Heydukova 10']],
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
