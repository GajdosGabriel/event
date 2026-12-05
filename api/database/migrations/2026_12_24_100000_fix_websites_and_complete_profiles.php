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
 * Kontrola neúplných a chybných profilov (produkcia 5. 12. 2026).
 *
 * - presné súradnice kanálov, ktoré mali adresu, ale len polohu obce
 *   (OpenStreetMap),
 * - kontakty, adresy a popisy novších a aktívnych miest z vlastných webov,
 * - opravy webov: upcnitra.sk dnes patrí cudziemu erotickému webu, ďalšie
 *   domény už neexistujú; veta o stránke sa upraví aj v popise,
 * - EVS (Slovenské evanjelizačné stredisko) malo údaje belgickej firmy evs.com
 *   vrátane jej e-mailu.
 *
 * E-maily kanálov sa nedopĺňajú — spustili by ponuku prevzatia; cudzí e-mail
 * EVS sa len odstraňuje.
 *
 * Obrázky v assets/2026_12_24_images (manifest.json): fotky z Wikimedia
 * Commons (autor a licencia v meta) a logá z webov organizácií, po vizuálnej
 * kontrole.
 *
 * Údaj sa dopĺňa len do prázdneho poľa, `fix` mení len uvedenú chybnú hodnotu,
 * `text` len uvedenú vetu popisu, súradnice sa menia len z uvedenej pôvodnej
 * šírky a nikdy nie ručne zadané. Prevzatý, zlúčený či zmazaný kanál
 * a archivované miesto sa nemenia.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2026_12_24_image';

    private const DIRECTORY = __DIR__.'/assets/2026_12_24_images';

    private const OTHERS = 'Aktuálny program nájdete v zozname podujatí tohto miesta. Čas a vstup si overte vždy v detaile podujatia.';

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        40 => [
            'name' => 'Farnosť Bobrov',
            'fix' => [
                'website' => ['https://www.farabobrov.sk', null],
            ],
            'text' => [' Jej stránka je farabobrov.sk.', ''],
        ],
        41 => [
            'name' => 'Rada KBS pre Rómov a menšiny',
            'at' => [48.7172272, 49.3663104, 21.141068, 'address'],
        ],
        54 => [
            'name' => 'Misijná spoločnosť sv. Vincenta de Paul',
            'at' => [48.735429, 48.1529446, 17.165323, 'address'],
        ],
        66 => [
            'name' => 'Pútnické miesto Živčáková – laické spoločenstvo MSSCC',
            'at' => [49.4142681, 49.4135373, 18.5488804, 'address'],
        ],
        75 => [
            'name' => 'Duchovné centrum Lukov dvor',
            'at' => [48.31295, 48.2919424, 18.035749, 'venue'],
        ],
        153 => [
            'name' => 'Saleziáni don Bosca',
            'at' => [48.3767652, 48.1557119, 17.1344389, 'address'],
        ],
        158 => [
            'name' => 'Kongregácia bratov Tešiteľov z Gethseman',
            'at' => [48.2477922, 48.2482028, 17.0650863, 'address'],
        ],
        163 => [
            'name' => 'Farnosť Višňové',
            'at' => [49.1632839, 49.1629786, 18.7798889, 'address'],
        ],
        171 => [
            'name' => 'Kongregácia sestier Najsvätejšieho Spasiteľa - Centrum Salvator',
            'at' => [48.1516988, 48.1436831, 17.1199592, 'address'],
        ],
        183 => [
            'name' => 'Univerzitné pastoračné centrum Pavla Straussa',
            'fix' => [
                'website' => ['https://upcnitra.sk', 'https://upc.nrb.sk'],
            ],
            'text' => [' Jeho stránka je upcnitra.sk.', ' Jeho stránka je upc.nrb.sk.'],
        ],
        188 => [
            'name' => 'Komunita redemptoristov a laikov (Koral)',
            'at' => [48.877472, 48.8775527, 17.9732393, 'address'],
            'fix' => [
                'website' => ['https://spolocenstvo-rl.sk', null],
            ],
            'text' => [' Jeho stránka je spolocenstvo-rl.sk.', ''],
        ],
        208 => [
            'name' => 'Evanjelická cirkev augsburského vyznania na Slovensku (ECAV)',
            'at' => [48.7411522, 48.148712, 17.105441, 'address'],
        ],
        267 => [
            'name' => 'Maltézska pomoc Slovensko',
            'at' => [48.1516988, 48.1439366, 17.1205803, 'address'],
        ],
        272 => [
            'name' => 'Vatikánske observatórium',
            'at' => [48.7411522, 41.7313906, 12.6581272, 'address'],
        ],
        339 => [
            'name' => 'Gréckokatolícka teologická fakulta Prešovskej univerzity',
            'at' => [49.0000074, 48.9934318, 21.2435994, 'address'],
        ],
        388 => [
            'name' => 'Kňazský seminár biskupa Jána Vojtaššáka',
            'at' => [49.000035, 49.0002386, 20.7413642, 'address'],
        ],
        482 => [
            'name' => 'Štátna vedecká knižnica',
            'at' => [48.735429, 48.7372668, 19.1436545, 'address'],
        ],
        517 => [
            'name' => 'Bratia minoriti',
            'at' => [48.1516988, 48.1594631, 17.0519665, 'venue'],
        ],
        519 => [
            'name' => 'Združenie mladých Laura',
            'at' => [48.7411522, 48.1557119, 17.1344389, 'address'],
        ],
        546 => [
            'name' => 'Komunita Emanuel',
            'fix' => [
                'website' => ['https://www.emauel.sk', 'https://www.emanuel.sk'],
            ],
            'text' => [' Jej stránka je emauel.sk.', ' Jej stránka je emanuel.sk.'],
        ],
        564 => [
            'name' => 'Farnosť sv. Martina',
            'fix' => [
                'website' => ['https://www.kapitulska-ba.sk', null],
            ],
            'text' => [' Jej stránka je kapitulska-ba.sk.', ''],
        ],
        576 => [
            'name' => 'Kysucká knižnica',
            'at' => [49.4375146, 49.4367417, 18.7849224, 'address'],
        ],
        585 => [
            'name' => 'Farnosť Košice – Dóm',
            'at' => [48.7172272, 48.7195263, 21.257965, 'address'],
        ],
        594 => [
            'name' => 'Komisia pre mládež Trnavskej arcidiecézy',
            'at' => [48.3767652, 48.3789292, 17.5891326, 'address'],
        ],
        643 => [
            'name' => 'Farnosť Banská Bystrica-mesto',
            'at' => [48.735429, 48.7365359, 19.1475216, 'address'],
        ],
        663 => [
            'name' => 'OZ Za krajšiu Radavu',
            'at' => [48.0937152, 48.0936104, 18.3011797, 'address'],
        ],
        726 => [
            'name' => 'Farnosť Kežmarok',
            'fix' => [
                'website' => ['https://www.farakezmarok.sk', 'https://www.fara-kezmarok.sk'],
            ],
        ],
        798 => [
            'name' => 'Spolok Slovákov v Poľsku',
            'fix' => [
                'website' => ['https://propatria.sk', null],
            ],
        ],
        921 => [
            'name' => 'farský úrad Slovenská Ves',
            'at' => [49.2256446, 49.226428, 20.4220025, 'address'],
        ],
        925 => [
            'name' => 'Súkromná základná škola Citadela',
            'fix' => [
                'website' => ['https://www.skolkasvmichala.sk', null],
            ],
        ],
        1052 => [
            'name' => 'Vydavateľstvo Tranoscius, a. s.',
            'at' => [48.7411522, 49.0833751, 19.6155905, 'address'],
            'fill' => [
                'street' => 'Tranovského 1',
                'postcode' => '031 80',
                'phone' => '044/552 30 70',
            ],
        ],
        1056 => [
            'name' => 'Slovenský spevácky zbor ADOREMUS',
            'at' => [48.7411522, 48.2438599, 18.3032472, 'address'],
        ],
        1082 => [
            'name' => 'Opus Dei',
            'at' => [48.7411522, 48.1510226, 17.110408, 'address'],
        ],
        1172 => [
            'name' => 'Cirkev bratská Bratislava',
            'at' => [48.7411522, 48.1476392, 17.1183558, 'address'],
        ],
        1244 => [
            'name' => 'Škola sv. Michala',
            'fix' => [
                'website' => ['https://www.skolasvmichala.sk', null],
            ],
        ],
        1276 => [
            'name' => 'Farnosť Narodenia P. Márie',
            'fix' => [
                'website' => ['https://www.michalovce.rimkat.sk', 'https://michalovce.rimkat.sk'],
            ],
        ],
        1308 => [
            'name' => 'EVS',
            'at' => [48.7411522, 48.1563674, 17.1235509, 'address'],
            'fix' => [
                'website' => ['https://evs.com', 'https://evs.sk'],
                'street' => ['Rue Bois Saint-Jean 13', 'Legionárska 4'],
                'postcode' => ['4102', '814 99'],
                'country' => ['Belgicko', 'Slovensko'],
                'phone' => ['+32 4 361 70 00', '0911 798 800'],
                'email' => ['info@evs.com', null],
            ],
        ],
        1410 => [
            'name' => 'Timothy Worship Centrum School',
            'fix' => [
                'website' => ['https://www.twc-school.sk', null],
            ],
        ],
        1419 => [
            'name' => 'Rehoľa piaristov',
            'at' => [48.7411522, 48.310466, 18.0840069, 'address'],
        ],
        1486 => [
            'name' => 'Farnosti dekanátu Prešov – stred a farnosť Vyšná Šebastová',
            'fix' => [
                'website' => ['https://www.presovmisie.sk', null],
            ],
        ],
        1512 => [
            'name' => 'Sekcia pre rodinu Žilinskej diecézy',
            'fix' => [
                'website' => ['https://www.ssr2022.sk', null],
            ],
        ],
        1552 => [
            'name' => 'Farnosť Trnava – Tulipán',
            'fix' => [
                'website' => ['https://www.trnava-tulipan.sk', null],
            ],
        ],
        1625 => [
            'name' => 'Kolednícka akcia Dobrá novina',
            'at' => [48.1435026, 48.1557119, 17.1344389, 'address'],
            'fill' => [
                'website' => 'https://www.dobranovina.sk',
                'street' => 'Miletičova 7',
                'postcode' => '821 08',
                'phone' => '0908 183 410',
            ],
        ],
        1704 => [
            'name' => 'CZ ECAV v Sobotišti',
            'at' => [48.7411522, 48.7330436, 17.4070068, 'address'],
        ],
        1848 => [
            'name' => 'Nezisková organizácia Rádu premonštrátov – Opátstva Jasov',
            'at' => [48.7411522, 48.6823377, 20.967197, 'address'],
        ],
        1861 => [
            'name' => 'Českobratská cirkev evanjelická',
            'at' => [48.7411522, 50.0801771, 14.4221662, 'address'],
        ],
        1864 => [
            'name' => 'evanjelická, reformovaná a metodistická cirkev a rímskokatolícka diecéza v Graz-Seckau',
            'at' => [48.7411522, 47.0699872, 15.4421666, 'address'],
        ],
        1865 => [
            'name' => 'CZ ECAV Zvolen',
            'fix' => [
                'website' => ['https://www.ecavzvolen.sk', null],
            ],
        ],
        1880 => [
            'name' => 'Zariadenie pre seniorov a špecializované zariadenie VIVENTI',
            'at' => [48.7411522, 48.1255551, 17.2088792, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        4 => [
            'name' => 'kostol sv. Františka Minoriti',
            'fill' => [
                'website' => 'https://www.minoriti.sk',
                'email' => 'bratislava@minoriti.sk',
                'phone' => '02/6544 0150',
            ],
        ],
        39 => [
            'name' => 'Farský kostol sv. Klimenta (Močenok)',
            'fill' => [
                'postcode' => '951 31',
                'email' => 'mocenok@nrb.sk',
                'phone' => '037/778 11 06',
            ],
        ],
        46 => [
            'name' => 'Centrum Salvator na Jakubovom námestí',
            'fill' => [
                'website' => 'https://www.centrumsalvator.sk',
                'email' => 'info@centrumsalvator.sk',
                'phone' => '+421 950 507 258',
            ],
        ],
        88 => [
            'name' => 'Duchovné centrum Lukov dvor (Nitra)',
            'fill' => [
                'website' => 'https://misionari.sk',
                'email' => 'lukovdvornr@gmail.com',
                'phone' => '+421 951 935 005',
            ],
        ],
        790 => [
            'name' => 'Exercičný dom jezuitov (Piešťany)',
            'at' => [48.5918, 48.5905688, 17.8318858, 'venue'],
        ],
        969 => [
            'name' => 'Kostol Božského Srdca Ježišovho (Partizánske)',
            'fix' => [
                'website' => ['http://www.batfara.sk/index.php?id=FARvznik', null],
            ],
        ],
        972 => [
            'name' => 'Univerzitné pastoračné centrum (UPC) Pavla Straussa',
            'fill' => [
                'website' => 'https://upc.nrb.sk',
                'email' => 'upcnitrasocial@gmail.com',
            ],
        ],
        1022 => [
            'name' => 'Konvent bl. Imeldy (Dunajská Lužná)',
            'fill' => [
                'phone' => '02/4598 0501',
            ],
        ],
        1023 => [
            'name' => 'Kostol Božského Srdca Ježišovho (Zlaté Moravce)',
            'fill' => [
                'phone' => '0948 731 031',
            ],
        ],
        1043 => [
            'name' => 'Pápežský slovenský ústav svätých Cyrila a Metoda',
            'fix' => [
                'website' => ['http://kolegiumrim.kbs.sk', null],
            ],
        ],
        1074 => [
            'name' => 'Športová hala Dukla (Banská Bystrica)',
            'fill' => [
                'email' => 'info@dukla.sk',
                'phone' => '+421 48 413 0457',
            ],
        ],
        1090 => [
            'name' => 'Leškov kultúrny dom',
            'fill' => [
                'website' => 'https://www.vrbovce.sk',
                'email' => 'vrbovce.urad@vrbovce.sk',
                'phone' => '+421 34 628 32 29',
            ],
        ],
        1142 => [
            'name' => 'Farnosti Svätej rodiny',
            'body' => [
                'Farnosť Svätej rodiny je rímskokatolícka farnosť v Košiciach so sídlom na Ulici Svätej rodiny.',
                'Jej priestory slúžia na farský a duchovný život veriacich aj na kultúrne podujatia, napríklad predstavenie knižných noviniek.',
                self::OTHERS,
            ],
        ],
        1147 => [
            'name' => 'Adventné mestečko na Svätoplukovom námestí',
            'body' => [
                'Adventné mestečko vzniká počas adventu na Svätoplukovom námestí v centre Nitry.',
                'Pod holým nebom sa tu konajú vianočné trhy a sprievodný program, napríklad charitatívny vianočný punč v prospech hospicu.',
                self::OTHERS,
            ],
        ],
        1148 => [
            'name' => 'Piaristický kostol svätého Ladislava',
            'body' => [
                'Piaristický kostol svätého Ladislava stojí na Piaristickej ulici v Nitre. Je zasvätený uhorskému kráľovi svätému Ladislavovi a patrí k historickému komplexu rehole piaristov.',
                'V kostole sa konajú bohoslužby aj slávnosti, napríklad posviacka nového oltára. Nedeľnú liturgiu a významné slávenia sprístupňuje farnosť veriacim aj prostredníctvom svojich internetových kanálov.',
                self::OTHERS,
            ],
        ],
        1155 => [
            'name' => 'Kostol Najsvätejšej Trojice (Bánovce nad Bebravou)',
            'fill' => [
                'email' => 'banovce@nrb.sk',
                'phone' => '+421 910 842 742',
            ],
            'fix' => [
                'street' => ['11', 'Námestie Ľudovíta Štúra'],
            ],
            'body' => [
                'Rímskokatolícky Kostol Najsvätejšej Trojice na Námestí Ľudovíta Štúra v Bánovciach nad Bebravou je jednoloďová klasicistická stavba s vežou z rokov 1799 – 1804. Stojí na mieste staršieho kostola.',
                'V roku 1924 prešiel úpravami. V interiéri sa zachovala klasicistická kazateľnica z čias vzniku chrámu.',
                self::OTHERS,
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
