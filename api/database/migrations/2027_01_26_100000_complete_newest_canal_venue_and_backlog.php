<?php

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\File;
use App\Models\Venue;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;

/**
 * Doplnenie najnovšieho kanála (2033) a miesta (1197), zlúčenie duplicitných
 * profilov (kanál 1929 -> 2032, miesto 934 -> 1195) a doplnenie kontaktov,
 * opráv obcí/adries, presných GPS súradníc a obrázkov pre ďalšie neúplné
 * kanály a miesta z assets/2027_01_26_images.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_26_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_26_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, int> */
    private const MERGE_CANALS = [
        1929 => 2032,
    ];

    /** @var array<int, int> */
    private const MERGE_VENUES = [
        934 => 1195,
    ];

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2033 => [
            'name' => 'Farnosť Šarišské Dravce',
            'at' => [self::PLACEHOLDER, 49.1751541, 20.8630875, 'address'],
        ],
        1959 => [
            'name' => 'modlitby 24-7',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        1924 => [
            'name' => 'Holy Cross Family Ministries',
            'fill' => [
                'country' => 'USA',
            ],
            'at' => [self::PLACEHOLDER, 42.0640133, -71.0870930, 'address'],
        ],
        1922 => [
            'name' => 'Miestny organizačný výbor Svetových dní mládeže v Soule 2027',
            'fill' => [
                'street' => '74, Myeongdong-gil, Jung-gu',
                'postcode' => '04537',
                'country' => 'Južná Kórea',
            ],
            'at' => [self::PLACEHOLDER, 37.5633619, 126.9860183, 'address'],
        ],
        1921 => [
            'name' => 'Konferencia sekulárnych inštitútov Slovenska',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        1887 => [
            'name' => 'farnosť Vrútky',
            'fill' => [
                'country' => 'Slovensko',
            ],
            'at' => [self::PLACEHOLDER, 49.1132739, 18.9196609, 'address'],
        ],
        1885 => [
            'name' => 'Saleziáni don Bosca a Farnosť Vajnory',
            'fill' => [
                'country' => 'Slovensko',
            ],
            'at' => [self::PLACEHOLDER, 48.2066283, 17.2078037, 'address'],
        ],
        1881 => [
            'name' => 'Občianske združenie Vykročiť',
            'at' => [self::PLACEHOLDER, 48.6206210, 17.7200291, 'address'],
        ],
        1872 => [
            'name' => 'CENTRUM ABRAHAM',
            'fill' => [
                'phone' => '+421 944 787 929',
            ],
        ],
        1867 => [
            'name' => 'Rímskokatolícky cirkevný hudobný spolok sv. Mikuláša',
            'at' => [self::PLACEHOLDER, 48.3787730, 17.5902026, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1197 => [
            'name' => 'Kostol sv. Kataríny Alexandrijskej',
            'fill' => [
                'email' => 'dravce@abuke.sk',
                'phone' => '+421 51 45 972 23',
            ],
            'fix' => [
                'street' => ['270', 'Šarišské Dravce 270'],
            ],
        ],
        1079 => [
            'name' => 'Evanjelický kostol (Pezinok)',
            'fill' => [
                'phone' => '+421 33 641 21 93',
            ],
        ],
        1002 => [
            'name' => 'Katedrála Nanebovzatia Panny Márie (Rožňava)',
            'fill' => [
                'email' => 'roznava@burv.sk',
                'phone' => '+421 907 486 396',
            ],
        ],
        986 => [
            'name' => 'Centrum pre rodinu Sigord',
            'fill' => [
                'phone' => '+421 903 983 316',
            ],
        ],
        976 => [
            'name' => 'Kostol svätých Cyrila a Metoda (Poprad)',
            'fill' => [
                'email' => 'rkcpopradjuh@gmail.com',
                'phone' => '+421 950 277 199',
            ],
        ],
        973 => [
            'name' => 'M-Aréna (Prešov)',
            'fill' => [
                'email' => 'info@marena.sk',
                'phone' => '+421 904 359 007',
                'website' => 'https://www.marena.sk',
            ],
        ],
        972 => [
            'name' => 'Univerzitné pastoračné centrum (UPC) Pavla Straussa',
            'fill' => [
                'phone' => '+421 905 240 853',
            ],
        ],
        969 => [
            'name' => 'Kostol Božského Srdca Ježišovho (Partizánske)',
            'fill' => [
                'email' => 'pe.mesto@fara.sk',
                'phone' => '+421 38 749 20 33',
                'website' => 'https://farnostpartizanske-mesto.sk',
            ],
        ],
        968 => [
            'name' => 'Kostol sv. Jána Krstiteľa (Vrútky)',
            'fill' => [
                'email' => 'vrutky@dcza.sk',
                'phone' => '+421 43 428 14 29',
                'website' => 'https://fara-vrutky.sk',
            ],
        ],
        967 => [
            'name' => 'Konkatedrála Sedembolestnej Panny Márie (Poprad)',
            'fill' => [
                'email' => 'kancelaria@rkcpoprad.sk',
                'phone' => '+421 52 77 80 664',
                'website' => 'https://www.rkcpoprad.sk',
            ],
        ],
    ];

    public function up(): void
    {
        $this->mergeDuplicates();

        foreach (self::CANALS as $id => $data) {
            $this->complete(Canal::query()->find($id), $data, 'canals', 'Kanál');
        }

        foreach (self::VENUES as $id => $data) {
            $this->complete(Venue::query()->find($id), $data, 'venues', 'Miesto');
        }

        $this->attachImages();
    }

    private function mergeDuplicates(): void
    {
        $merger = app(ResourceMerger::class);

        foreach (self::MERGE_CANALS as $sourceId => $targetId) {
            $source = Canal::query()->find($sourceId);
            $target = Canal::query()->find($targetId);

            if (! $source || ! $target || $source->merged_into_id !== null || $target->merged_into_id !== null) {
                continue;
            }

            if ($source->organization_id !== $target->organization_id || $source->identity_mode !== $target->identity_mode) {
                continue;
            }

            $merger->merge('canals', $source->id, $target->id, null);
        }

        foreach (self::MERGE_VENUES as $sourceId => $targetId) {
            $source = Venue::query()->find($sourceId);
            $target = Venue::query()->find($targetId);

            if (! $source || ! $target || $source->merged_into_id !== null || $target->merged_into_id !== null) {
                continue;
            }

            $merger->merge('venues', $source->id, $target->id, null);
        }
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
            ? $model->merged_into_id === null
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
        if (! Schema::hasTable('files')) {
            return;
        }

        File::query()
            ->where('meta->source', self::SOURCE)
            ->get()
            ->each(fn (File $file) => $file->delete());
    }
};
