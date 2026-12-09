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
 * Najnovšie profily (import z 9. 12. 2026) — doplnené podľa stavu produkcie.
 *
 * - kanály 2015–2018 mali polohu v strede Slovenska: poloha sa preberá
 *   z miesta ich akcie (adresa, resp. stred obce), ECAV zbory dostali odkaz
 *   na stránku zboru na ecav.sk,
 * - miesta 1164–1170: weby, kontakt Šarišskej stodoly, adresa Bábkového
 *   divadla Žilina a fotky z Wikimedia Commons (kostoly v Revúcej
 *   a Mengusovciach, EBF UK, Diakonický domov Elim).
 *
 * Údaj sa dopĺňa len do prázdneho poľa, súradnice sa menia len z uvedenej
 * pôvodnej šírky a nikdy nie ručne zadané. E-maily kanálov sa nedopĺňajú
 * (CanalObserver ponúka prevzatie). Obrázky sú v assets/2027_01_10_images.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_10_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_10_images';

    /** Šírka, ktorú má kanál bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2015 => [
            'name' => 'DD Elim',
            'fill' => ['street' => 'Baštová 3152/21', 'postcode' => '080 01'],
            'at' => [self::PLACEHOLDER, 48.9959281, 21.2383983, 'venue'],
        ],
        2016 => [
            'name' => 'CZ ECAV Revúca',
            'fill' => ['street' => 'Muránska 383/7', 'postcode' => '050 01', 'website' => 'https://www.ecav.sk/vychodny-distrikt/gemersky-seniorat/revuca'],
            'at' => [self::PLACEHOLDER, 48.6843001, 20.1106220, 'venue'],
        ],
        2017 => [
            'name' => 'OZ KRÉDO Diakovce a ECAV Diakovce',
            'fill' => ['postcode' => '925 81'],
            'at' => [self::PLACEHOLDER, 48.1337877, 17.8413564, 'municipality'],
        ],
        2018 => [
            'name' => 'CZ ECAV Mengusovce',
            'fill' => ['postcode' => '026 01', 'website' => 'https://www.ecav.sk/vychodny-distrikt/tatransky-seniorat/mengusovce'],
            'at' => [self::PLACEHOLDER, 49.0743386, 20.1398448, 'municipality'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1164 => [
            'name' => 'Bábkovom divadle',
            'fill' => ['website' => 'https://bdz.sk'],
            'fix' => ['street' => ['Kuzmányho', 'Kuzmányho 6']],
        ],
        1165 => [
            'name' => 'Poslucháreň P1, Evanjelická bohoslovecká fakulta UK',
            'fill' => ['website' => 'https://fevth.uniba.sk'],
        ],
        1170 => [
            'name' => 'Šarišská stodola',
            'fill' => ['website' => 'https://www.sarisskastodola.sk', 'email' => 'lelakarts@gmail.com', 'phone' => '+421 907 931 555'],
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
