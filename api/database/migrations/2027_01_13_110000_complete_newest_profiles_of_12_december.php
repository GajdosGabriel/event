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
 * Najnovšie profily kanálov a miest (kontrola 12. 12. 2026) — doplnené údaje
 * a obrázky pre 5 kanálov a 9 miest bez fotiek, popisov, kontaktov či súradníc.
 *
 * Údaj sa dopĺňa len do prázdneho poľa (alebo pri zhode pôvodného placeholderu),
 * súradnice sa menia len zo stredovej šírky a nikdy nie ručne zadané.
 * Obrázky sú v assets/2027_01_13_images.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_13_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_13_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2019 => [
            'name' => 'Fórum života',
            'fill' => [
                'street' => 'Estónska 14',
                'postcode' => '821 07',
                'website' => 'https://www.forumzivota.sk',
                'phone' => '+421 903 533 946',
            ],
            'fix' => [
                'municipality_id' => [4209, 242],
                'body' => [
                    '<p>Osobný kanál používateľa Fórum života</p>',
                    '<p>Fórum života je občianske združenie a platforma mimovládnych organizácií zameraná na ochranu ľudského života od počatia po prirodzenú smrť, podporu rodiny a pomoc ľuďom v krízových situáciách.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.1421750, 17.2016880, 'address'],
        ],
        2014 => [
            'name' => 'Chorus Comenianus',
            'fill' => [
                'phone' => '+421 55 681 56 11',
            ],
            'fix' => [
                'body' => [
                    '<p>Chorus Comenianus — organizátor podujatí. Podujatia sú preberané z verejných zdrojov.</p>',
                    '<p>Chorus Comenianus je miešaný spevácky zbor pôsobiaci pri Evanjelickom gymnáziu Jana Amosa Komenského v Košiciach, ktorý sa venuje koncertnej, duchovnej a zborovej tvorbe.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.7196050, 21.2484970, 'address'],
        ],
        2011 => [
            'name' => 'CZ ECAV Bratislava Legionárska a EBF UK',
            'fill' => [
                'street' => 'Legionárska 4',
                'postcode' => '811 07',
                'phone' => '+421 2 5557 1195',
            ],
            'at' => [self::PLACEHOLDER, 48.1564233, 17.1233738, 'address'],
        ],
        2007 => [
            'name' => 'Spoločnosť Ježišova',
            'fill' => [
                'street' => 'Panská 11',
                'postcode' => '814 99',
                'website' => 'https://jezuiti.sk',
                'phone' => '+421 2 59 200 400',
            ],
            'fix' => [
                'municipality_id' => [4209, 242],
                'body' => [
                    '<p>Osobný kanál používateľa Spoločnosť Ježišova</p>',
                    '<p>Spoločnosť Ježišova (jezuiti) je katolícka mužská rehoľná kongregácia pôsobiaca na Slovensku v oblasti pastorácie, duchovných cvičení, vzdelávania, vedy a sociálnej pomoci.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.1425126, 17.1081336, 'address'],
        ],
        1991 => [
            'name' => 'Miroslav Uhrič',
            'fill' => [
                'website' => 'https://www.goldorchestra.sk',
                'phone' => '+421 905 313 986',
            ],
            'fix' => [
                'municipality_id' => [4209, 542],
                'body' => [
                    '<p>Osobný kanál používateľa Miroslav Uhrič</p>',
                    '<p>Miroslav Uhrič je zakladateľ a umelecký vedúci hudobného zoskupenia GOLD Orchestra z Detvy, ktoré účinkuje na koncertoch, plesoch a spoločenských podujatiach.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.5595662, 19.4205586, 'municipality'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1180 => [
            'name' => 'Kostol Kráľovnej pokoja (Košice)',
            'fix' => ['street' => ['435', 'Milosrdenstva 15']],
        ],
        1178 => [
            'name' => 'Zariadenie REKREA Škutovky pri Liptovskej Osade',
            'fill' => [
                'postcode' => '034 01',
                'phone' => '+421 44 432 0376',
            ],
            'fix' => ['street' => ['ev. č. 7979', 'Škutovky 7979']],
        ],
        1177 => [
            'name' => 'Penzión Caritas** charitný dom',
            'fill' => [
                'phone' => '+421 52 442 26 30',
            ],
            'fix' => ['street' => ['16019', 'Dolný Smokovec 19']],
        ],
        1176 => [
            'name' => 'Centrum voľného času v Modre',
            'fill' => [
                'phone' => '+421 903 321 273',
            ],
        ],
        1174 => [
            'name' => 'Katedrála sv. Štefana',
            'fill' => [
                'website' => 'https://www.stephansdom.at',
                'phone' => '+43 1 51552 3054',
            ],
            'fix' => ['street' => ['Stephansplatz', 'Stephansplatz 3']],
            'at' => [self::PLACEHOLDER, 48.2085000, 16.3735000, 'address'],
        ],
        1173 => [
            'name' => 'Kostol sv. Michala Archanjela',
            'fill' => [
                'email' => 'farnost.cifer@abu.sk',
                'phone' => '+421 33 559 91 80',
            ],
        ],
        1168 => [
            'name' => 'Diakovce 958',
            'fill' => [
                'street' => 'Konopná 958',
                'body' => '<p>Modlitebňa a komunitný priestor v Diakovciach na ulici Konopná 958, využívaný na bohoslužobné, hudobné a kultúrne stretnutia miestneho zboru ECAV a OZ Krédo.</p>',
            ],
        ],
        1160 => [
            'name' => 'Sála kultúrneho domu',
            'fill' => [
                'email' => 'obec@obecbatizovce.sk',
                'phone' => '+421 52 775 63 12',
            ],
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
