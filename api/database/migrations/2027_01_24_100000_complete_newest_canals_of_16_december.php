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
 * Doplnenie a oprava najnovších kanálov (14. – 16. 12. 2026) podľa položiek,
 * ktoré obsahujú — výmena nevhodných automaticky doplnených fotiek, oprava
 * stredových GPS súradníc, doplnenie kontaktov, webov a popisov.
 *
 * Obrázky sú v assets/2027_01_24_images.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_24_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_24_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2022 => [
            'name' => 'Štátna vedecká knižnica v Prešove',
            'at' => [self::PLACEHOLDER, 48.9988003, 21.2389340, 'address'],
        ],
        2023 => [
            'name' => 'Pierre Paul',
            'fill' => [
                'street' => 'Via del Cottolengo 4',
                'postcode' => '00165',
                'country' => 'Taliansko',
            ],
            'fix' => [
                'body' => [
                    '<p>Pierre Paul — organizátor podujatí. Podujatia sú preberané z verejných zdrojov.</p>',
                    '<p>Kňaz a dirigent Pierre Paul, OMV (bývalý hlavný dirigent zboru Cappella Giulia v Bazilike sv. Petra vo Vatikáne), pôsobí v Ríme a vedie zbor Voci per la Terra Santa. Pravidelne organizuje benefičné koncerty duchovnej hudby v Kostole sv. Gregora VII. na podporu detí a núdznych vo Svätej zemi.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 41.8979446, 12.4493593, 'address'],
        ],
        2024 => [
            'name' => 'Orthodoxia Christiana o. p. s',
            'fill' => [
                'street' => 'Jezdovice 38',
                'postcode' => '589 01',
                'country' => 'Česko',
                'phone' => '+420 775 944 229',
            ],
            'fix' => [
                'municipality_id' => [4209, 4213],
                'body' => [
                    '<p>Orthodoxia Christiana o. p. s — organizátor podujatí. Podujatia sú preberané z verejných zdrojov.</p>',
                    '<p>Orthodoxia Christiana o. p. s. je všeobecne prospešná spoločnosť, ktorá poskytuje organizačnú a technickú podporu misii pravoslávnej cirkvi v Českej republike a organizuje ikonopisecké semináre, kurzy byzantského ikonopisectva a duchovno-vzdelávacie podujatia.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 49.3182293, 15.4840129, 'address'],
        ],
        2027 => [
            'name' => 'Rytiersky rád sv. Juraja',
            'fill' => [
                'street' => 'Rennweg 10',
                'postcode' => '1030',
                'country' => 'Rakúsko',
                'email' => 'office@georgsorden.at',
                'phone' => '+43 664 181 3360',
                'website' => 'https://www.georgsorden.at',
            ],
            'fix' => [
                'municipality_id' => [242, 4219],
                'body' => [
                    '<p>Rytiersky rád sv. Juraja — organizátor podujatí. Podujatia sú preberané z verejných zdrojov.</p>',
                    '<p>Rytiersky rád sv. Juraja (St. Georgs-Orden) je európsky rád domu Habsburg-Lothringen nadväzujúci na historickú tradíciu stredoeurópskeho rytierstva. Venuje sa duchovným, charitatívnym, historickým a kultúrnym aktivitám vrátane spomienkových slávností na Slovensku a v strednej Európe.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.1958785, 16.3816708, 'address'],
        ],
        2028 => [
            'name' => 'ZVS ECAV',
            'fix' => [
                'municipality_id' => [47, 1666],
                'body' => [
                    '<p>ZVS ECAV — organizátor podujatí. Podujatia sú preberané z verejných zdrojov.</p>',
                    '<p>Zvolenský seniorát Evanjelickej cirkvi augsburského vyznania na Slovensku (ZVS ECAV) združuje evanjelické cirkevné zbory v regióne stredného Slovenska. Organizuje seniorálne stretnutia, bohoslužby, duchovné a kultúrne podujatia pre deti, mládež i širokú verejnosť.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.7037096, 18.9196571, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1183 => [
            'name' => 'Kostol sv. Gregora VII.',
            'at' => [self::PLACEHOLDER, 41.8979446, 12.4493593, 'address'],
        ],
    ];

    /** Kanály, ktorým treba odstrániť nevhodné automaticky stiahnuté fotky z webu. */
    private const REPLACE_WEBSITE_PHOTOS = [2022, 2024];

    public function up(): void
    {
        foreach (self::CANALS as $id => $data) {
            $this->complete(Canal::query()->find($id), $data, 'canals', 'Kanál');
        }

        foreach (self::VENUES as $id => $data) {
            $this->complete(Venue::query()->find($id), $data, 'venues', 'Miesto');
        }

        $this->removeWrongPhotos();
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
            ? $model->merged_into_id === null
            : $model->status !== ModelStatus::Archived;
    }

    private function removeWrongPhotos(): void
    {
        if (! Schema::hasTable('files')) {
            return;
        }

        File::query()
            ->where('fileable_type', (new Canal)->getMorphClass())
            ->whereIn('fileable_id', self::REPLACE_WEBSITE_PHOTOS)
            ->where('type', FileType::IMAGE->value)
            ->where('meta->origin', 'canal_website_photo')
            ->get()
            ->each(fn (File $file) => $file->delete());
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
