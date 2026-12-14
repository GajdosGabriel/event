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
 * Doplnenie ďalších 20 kanálov a 20 miest (14. 12. 2026) — kontakty, adresy,
 * opravy obcí/krajín, presné súradnice a obrázky z assets/2027_01_22_images.
 *
 * Údaj sa dopĺňa len do prázdneho poľa (alebo pri zhode pôvodnej hodnoty),
 * súradnice sa neprepíšu, ak boli zadané ručne.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_22_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_22_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1746 => [
            'name' => 'Milosrdenstvo',
            'fill' => [
                'country' => 'Slovensko',
                'email' => 'hrusov@milosrdenstvo.sk',
            ],
            'fix' => ['municipality_id' => [4209, 2378]],
            'at' => [self::PLACEHOLDER, 48.8078794, 21.7746197, 'municipality'],
        ],
        1745 => [
            'name' => 'Organizačný tím Púte zaľúbených',
            'fill' => [
                'street' => 'Kláštorné námestie 1280',
                'postcode' => '908 41',
                'country' => 'Slovensko',
                'email' => 'pute@bazilika.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.6394234, 17.1415949, 'address'],
        ],
        1744 => [
            'name' => 'Univerzitné pastoračné centrum v Trnave (UPeCe TeTe)',
            'fill' => [
                'street' => 'Františkánska 34',
                'postcode' => '917 01',
                'country' => 'Slovensko',
                'email' => 'upece.tt@gmail.com',
                'website' => 'https://www.upece.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.3778641, 17.5837820, 'address'],
        ],
        1741 => [
            'name' => 'Univerzita Komenského',
            'fill' => [
                'street' => 'Šafárikovo námestie 6',
                'postcode' => '814 99',
                'country' => 'Slovensko',
                'email' => 'infocentrum@uniba.sk',
                'phone' => '+421 2 9010 9986',
            ],
            'at' => [self::PLACEHOLDER, 48.1410860, 17.1152459, 'address'],
        ],
        1739 => [
            'name' => 'Iniciatíva Oplatí.sa',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        1738 => [
            'name' => 'ZED',
            'fill' => [
                'country' => 'Slovensko',
                'email' => 'zed@zed-ecav.sk',
                'website' => 'https://zed-ecav.sk',
            ],
        ],
        1737 => [
            'name' => 'Združenie apoštolov Božieho milosrdenstva Faustínum',
            'fill' => [
                'street' => 'Táborská 1656/7',
                'postcode' => '040 01',
                'country' => 'Slovensko',
                'email' => 'faustinum@faustinum.sk',
            ],
            'fix' => ['municipality_id' => [4209, 1565]],
            'at' => [self::PLACEHOLDER, 48.7101277, 21.2479472, 'address'],
        ],
        1730 => [
            'name' => 'Východný dištrikt Evanjelickej cirkvi augsburského vyznania na Slovensku',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        1729 => [
            'name' => 'Inštitút dcér Márie Pomocnice kresťanov',
            'fill' => [
                'street' => 'Kremnická 3534/17',
                'postcode' => '851 01',
                'country' => 'Slovensko',
                'email' => 'sekretariat@salezianky.sk',
                'phone' => '+421 2 6381 4955',
                'website' => 'https://www.salezianky.sk',
            ],
            'fix' => ['municipality_id' => [4209, 242]],
            'at' => [self::PLACEHOLDER, 48.1263240, 17.0924856, 'address'],
        ],
        1724 => [
            'name' => 'Foxx Media Group, s. r. o',
            'fill' => [
                'street' => 'Astrová 27',
                'postcode' => '974 01',
                'country' => 'Slovensko',
                'email' => 'foxx@foxx-media.com',
                'phone' => '+421 904 700 177',
                'website' => 'https://www.foxx-media.com',
            ],
            'fix' => ['municipality_id' => [4209, 73]],
            'at' => [self::PLACEHOLDER, 48.7434534, 19.1247786, 'address'],
        ],
        1722 => [
            'name' => 'cirkevný zbor Liptovský Mikuláš-Palúdzka',
            'fill' => [
                'street' => 'Palúčanská 100/36',
                'postcode' => '031 01',
                'country' => 'Slovensko',
                'email' => 'paludzka.ecav@gmail.com',
                'phone' => '+421 948 447 745',
                'website' => 'https://www.ecav.sk',
            ],
            'fix' => ['municipality_id' => [4209, 1892]],
            'at' => [self::PLACEHOLDER, 49.0842304, 19.5925886, 'address'],
        ],
        1720 => [
            'name' => 'Maltézsky rád',
            'fill' => [
                'street' => 'Jakubovo námestie 7',
                'postcode' => '811 09',
                'country' => 'Slovensko',
                'email' => 'sekretariat@maltezskyrad.sk',
                'phone' => '+421 2 4319 3019',
                'website' => 'https://www.maltezskapomoc.sk',
            ],
            'fix' => ['municipality_id' => [2333, 242]],
            'at' => [self::PLACEHOLDER, 48.1439366, 17.1205804, 'address'],
        ],
        1719 => [
            'name' => 'Nitriansky komorný orchester ZOE',
            'fill' => [
                'street' => 'Nábrežie mládeže 553/19',
                'postcode' => '949 01',
                'country' => 'Slovensko',
                'email' => 'orchester@orchesternitra.sk',
                'phone' => '+421 948 534 161',
                'website' => 'https://orchesternitra.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.3153923, 18.0978412, 'address'],
        ],
        1718 => [
            'name' => 'Saleziánky z projektu GPS',
            'fill' => [
                'street' => 'Kremnická 3534/17',
                'postcode' => '851 01',
                'country' => 'Slovensko',
                'email' => 'gps.fma@gmail.com',
                'website' => 'https://www.salezianky.sk',
            ],
            'fix' => ['municipality_id' => [4209, 242]],
            'at' => [self::PLACEHOLDER, 48.1263240, 17.0924856, 'address'],
        ],
        1715 => [
            'name' => 'CZ ECAV Košice-Terasa',
            'fill' => [
                'street' => 'Toryská 1/G',
                'postcode' => '040 11',
                'country' => 'Slovensko',
                'email' => 'kosice-terasa@ecav.sk',
                'phone' => '+421 55 309 21 58',
                'website' => 'https://www.terasa.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.7136030, 21.2311001, 'address'],
        ],
        1712 => [
            'name' => 'Farnosť Báč',
            'fill' => [
                'street' => 'Báč 150',
                'postcode' => '930 30',
                'country' => 'Slovensko',
                'email' => 'bac@ba.ecclesia.sk',
                'phone' => '+421 650 400 140',
                'website' => 'https://bac.fara.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.0045275, 17.3777110, 'municipality'],
        ],
        1709 => [
            'name' => 'Združenie Amazi',
            'fill' => [
                'street' => 'Sološnická 20',
                'postcode' => '841 04',
                'country' => 'Slovensko',
                'phone' => '+421 915 641 387',
            ],
            'fix' => ['municipality_id' => [4209, 242]],
            'at' => [self::PLACEHOLDER, 48.1642639, 17.0418029, 'address'],
        ],
        1708 => [
            'name' => 'OZ Cortona',
            'fill' => [
                'street' => 'Brezová 799',
                'postcode' => '925 85',
                'country' => 'Slovensko',
            ],
            'fix' => ['municipality_id' => [4209, 2304]],
        ],
        1706 => [
            'name' => 'OZ Chápať srdcom',
            'fill' => [
                'street' => 'Slovenská Ves 415',
                'postcode' => '059 02',
                'country' => 'Slovensko',
                'email' => 'info@november89.eu',
            ],
            'at' => [self::PLACEHOLDER, 49.2256446, 20.4257705, 'municipality'],
        ],
        1705 => [
            'name' => 'štátny archív v Trnave pracoviska Archív Skalica',
            'fill' => [
                'street' => 'Kráľovská 16',
                'postcode' => '909 01',
                'country' => 'Slovensko',
                'email' => 'archiv.tt.si@minv.sk',
                'phone' => '+421 961 571 596',
                'website' => 'https://www.minv.sk/?pobocka-skalica',
            ],
            'at' => [self::PLACEHOLDER, 48.8467601, 17.2318901, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        719 => [
            'name' => 'Aula sv. Jána Pavla II.',
            'fill' => [
                'email' => 'info@ku.sk',
                'phone' => '+421 44 430 46 93',
            ],
        ],
        713 => [
            'name' => 'Kostol sv. Štefana Uhorského (Piešťany)',
            'fill' => [
                'email' => 'piestany.stefan@fara.sk',
                'phone' => '+421 33 772 60 66',
                'website' => 'https://piestany.fara.sk',
            ],
        ],
        709 => [
            'name' => 'Základná škola Sečovská Polianka',
            'fill' => [
                'email' => 'zsspolianka@gmail.com',
                'phone' => '+421 57 449 71 67',
                'website' => 'https://zsspolianka.edupage.org',
            ],
        ],
        156 => [
            'name' => 'cintorín v Dubovciach',
            'fill' => [
                'email' => 'info@dubovce.sk',
                'phone' => '+421 911 795 967',
                'website' => 'https://www.dubovce.sk',
            ],
        ],
        155 => [
            'name' => 'Kostol sv. Pier Giorgia Frassatiho (Turín)',
            'fill' => [
                'email' => 'parr.frassati@diocesi.to.it',
                'phone' => '+39 011 3201652',
                'website' => 'https://www.diocesi.torino.it',
            ],
        ],
        153 => [
            'name' => 'Park za kaštieľom (Ivanka pri Dunaji)',
            'fill' => [
                'email' => 'sekretariat@ivankapridunaji.sk',
                'phone' => '+421 2 4594 3301',
                'website' => 'https://www.ivankapridunaji.sk',
            ],
        ],
        145 => [
            'name' => 'Sála kardinála Berana (Praha)',
            'fill' => [
                'street' => 'Hradčanské náměstí 56/16',
                'postcode' => '119 02',
                'email' => 'apha@apha.cz',
                'phone' => '+420 220 392 111',
                'website' => 'https://www.apha.cz',
            ],
            'at' => [50.0875000, 50.0898419, 14.3975488, 'address'],
        ],
        143 => [
            'name' => 'Centrum Salvator (Bratislava)',
        ],
        142 => [
            'name' => 'Kultúrno-spoločenské centrum TUKE (Košice)',
            'fill' => [
                'email' => 'jana.janovova@tuke.sk',
                'phone' => '+421 55 602 5847',
                'website' => 'https://sdaj.tuke.sk',
            ],
        ],
        139 => [
            'name' => 'Kostol sv. Jána Bosca (Bratislava-Trnávka)',
            'fill' => [
                'street' => 'Okružná 13',
                'postcode' => '821 04',
                'email' => 'farnost@trnavka.sk',
                'phone' => '+421 911 173 710',
                'website' => 'https://www.trnavka.sk',
            ],
            'at' => [48.1516988, 48.1666836, 17.1647176, 'address'],
        ],
        138 => [
            'name' => 'Turistická útulňa sv. Františka (Zobor)',
            'fill' => [
                'email' => 'info@nocr.eu',
                'phone' => '+421 911 392 860',
                'website' => 'https://www.nitra.eu',
            ],
            'at' => [48.3129500, 48.3563950, 18.1281842, 'municipality'],
        ],
        134 => [
            'name' => 'Kostol milosrdných bratov (Skalica)',
            'fill' => [
                'email' => 'skalica@fara.sk',
                'phone' => '+421 34 664 42 63',
                'website' => 'https://skalica.fara.sk',
            ],
        ],
        128 => [
            'name' => 'Centrum pomoci pre rodinu (Trnava)',
        ],
        126 => [
            'name' => 'Galéria IKONY (Žilina)',
            'at' => [49.2234674, 49.2230027, 18.7478826, 'address'],
        ],
        124 => [
            'name' => 'budova HOUR',
            'fill' => [
                'postcode' => '010 01',
                'email' => 'obchod@hour.sk',
                'phone' => '+421 41 285 01 11',
                'website' => 'https://www.hour.sk',
            ],
        ],
        114 => [
            'name' => 'Evanjelický cirkevný dom (Liptovský Mikuláš)',
            'fill' => [
                'email' => 'info@ecavlm.sk',
                'phone' => '+421 44 552 21 46',
                'website' => 'https://www.ecavlm.sk',
            ],
        ],
        111 => [
            'name' => 'Kostol sv. Arnolda Janssena (Petržalka)',
        ],
        110 => [
            'name' => 'Spišské diecézne múzeum',
            'fill' => [
                'email' => 'infocentrum@kapitula.sk',
                'phone' => '+421 944 311 154',
                'website' => 'https://www.kapitula.sk',
            ],
        ],
        107 => [
            'name' => 'Seminárny kostol na Hlavnej 89',
            'fill' => [
                'email' => 'rektor@kske.sk',
                'phone' => '+421 55 6836 151',
            ],
        ],
        105 => [
            'name' => 'amfiteáter Národného výstaviska Agrokomplex',
            'fill' => [
                'email' => 'agrokomplex@agrokomplex.sk',
                'phone' => '+421 37 6572 111',
                'website' => 'https://agrokomplex.sk',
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
        Recorder::info(
            $channel,
            'profile_described',
            "{$label} {$model->name}: doplnené ".implode(', ', array_keys($changes)),
            status: 'ok',
            subject: $model,
            context: ['fields' => array_keys($changes)],
        );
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
                Recorder::warning(
                    'files',
                    'photo_skipped',
                    "Obrázok {$item['file']} sa nenahral",
                    subject: $model,
                    context: ['error' => mb_substr($e->getMessage(), 0, 250)],
                );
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
