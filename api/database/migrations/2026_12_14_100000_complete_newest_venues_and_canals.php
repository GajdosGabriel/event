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
 * Najnovšie miesta (#1149 – #1154 a staršie s medzerami) a kanály (#1993 –
 * #2006 a staršie s medzerami): adresy, polohy, weby, kontakty, popisy a fotky.
 *
 * Údaje sú z vlastných webov organizácií a adresárov (ecav.sk, premonstratky.sk,
 * kvrps.sk, trojica.sk, ursulinky.sk), polohy z OpenStreetMap, historické
 * údaje o kostoloch zo slovenskej Wikipédie a webu zboru.
 * E-maily kanálov sa zámerne nedopĺňajú — spustili by ponuku prevzatia.
 *
 * Obrázky v assets/2026_12_14_images (manifest.json): fotky z Wikimedia
 * Commons (autor a licencia v meta) a logá a fotky z webov organizácií,
 * po vizuálnej kontrole.
 *
 * Údaj sa dopĺňa len do prázdneho poľa, `fix` mení len uvedenú chybnú hodnotu,
 * súradnice sa menia len z uvedenej pôvodnej šírky a nikdy nie ručne zadané.
 * Prevzatý, zlúčený či zmazaný kanál a archivované miesto sa nemenia.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2026_12_14_image';

    private const DIRECTORY = __DIR__.'/assets/2026_12_14_images';

    private const CLOSING = 'Podrobnosti nájdete vždy v detaile podujatia.';

    private const OTHERS = 'Aktuálny program nájdete v zozname podujatí tohto miesta. Čas a vstup si overte vždy v detaile podujatia.';

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1942 => [
            'name' => 'Worshipster',
            'at' => [48.7411522, 48.1435026, 17.1082867, 'municipality'],
        ],
        1944 => [
            'name' => 'Diecézna charita Rožňava',
            'fill' => [
                'phone' => '+421 58 732 64 15',
            ],
        ],
        1947 => [
            'name' => 'Chválové spoločenstvo',
            'at' => [48.7411522, 48.2345524, 17.3855778, 'municipality'],
        ],
        2000 => [
            'name' => 'Podľa Božej mapy',
            'fill' => [
                'phone' => '0905 75 76 72',
            ],
        ],
        2004 => [
            'name' => 'Menší bratia – františkáni v Bratislave',
            'at' => [48.7411522, 48.1446478, 17.1087592, 'address'],
        ],
        2005 => [
            'name' => 'Bratislavská komunita bratov františkánov',
            'at' => [48.7411522, 48.1446478, 17.1087592, 'address'],
        ],
        2006 => [
            'name' => 'Farnosť Bratislava – sv. Martina',
            'fill' => [
                'phone' => '+421 2 544 334 30',
            ],
            'at' => [48.7411522, 48.1435503, 17.1050772, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const CANAL_BODIES = [
        2004 => [
            'name' => 'Menší bratia – františkáni v Bratislave',
            'body' => [
                'Rehoľa menších bratov – františkánov je katolícka rehoľa, ktorá sa hlási k odkazu svätého Františka z Assisi. V Bratislave sídli jej provinciálat na Františkánskej ulici 2.',
                'Pri kláštore stojí františkánsky Kostol Zvestovania Pána, kde sa konajú bohoslužby a duchovné aj dobročinné iniciatívy, napríklad adventné darčeky pre ľudí v núdzi.',
                'Sledovaním kanála budete vedieť o ďalších podujatiach. '.self::CLOSING,
            ],
        ],
        2005 => [
            'name' => 'Bratislavská komunita bratov františkánov',
            'body' => [
                'Bratislavská komunita bratov františkánov žije vo františkánskom kláštore na Františkánskej ulici 2 v historickom centre Bratislavy.',
                'Bratia slúžia vo františkánskom kostole a pripravujú duchovné a dobročinné programy pre veriacich, napríklad adventnú iniciatívu na pomoc chudobným.',
                'Sledovaním kanála budete vedieť o ďalších podujatiach. '.self::CLOSING,
            ],
        ],
        2006 => [
            'name' => 'Farnosť Bratislava – sv. Martina',
            'body' => [
                'Farnosť svätého Martina je rímskokatolícka farnosť v bratislavskom Starom Meste. Farský úrad sídli na Kapitulskej ulici 9.',
                'Farským chrámom je Katedrála svätého Martina na Rudnayovom námestí, kde sa konajú bohoslužby aj slávnostné a spomienkové podujatia.',
                'Sledovaním kanála budete vedieť o ďalších podujatiach. '.self::CLOSING,
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1109 => [
            'name' => 'Kultúrny dom (Istebné)',
            'fill' => [
                'email' => 'info@istebne.sk',
                'phone' => '043/589 12 35',
            ],
        ],
        1122 => [
            'name' => 'Kultúrny dom (Stredné Plachtince)',
            'fill' => [
                'website' => 'https://www.stredneplachtince.sk',
                'email' => 'stredneplachtince.obec@gmail.com',
                'phone' => '+421 47 483 03 01',
            ],
            'at' => [48.224054, 48.2298706, 19.2888519, 'address'],
        ],
        1127 => [
            'name' => 'Kostol sv. Michala archanjela (Nitrica)',
            'fill' => [
                'email' => 'horne.vestenice@gmail.com',
                'phone' => '046/549 71 93',
            ],
        ],
        1130 => [
            'name' => 'Evanjelický kostol (Kladzany)',
            'fill' => [
                'email' => 'kladzany@ecav.sk',
                'phone' => '+421 57 449 31 12',
            ],
        ],
        1139 => [
            'name' => 'Duchovné centrum sv. Norberta',
            'fill' => [
                'website' => 'https://premonstratky.sk/index.php/sk/159-duchovne-centrum-sv-norberta-vrbove',
                'email' => 'dcnorbert@premonstratky.sk',
                'phone' => '0907 302 253',
            ],
        ],
        1141 => [
            'name' => 'Evanjelický spolok',
            'fill' => [
                'website' => 'https://www.ecav.sk/zapadny-distrikt/zvolensky-seniorat/banska-bystrica',
                'email' => 'banskabystrica@ecav.sk',
                'phone' => '+421 48 415 51 16',
            ],
            'body' => [
                'Evanjelický spolok sídli v historickom meštianskom dome na Hornej ulici v centre Banskej Bystrice, ktorý je zapísaný medzi národné kultúrne pamiatky.',
                'Priestory slúžia na stretnutia evanjelického cirkevného zboru, napríklad na vianočný večierok s hudbou a programom pre deti aj dospelých.',
                self::OTHERS,
            ],
        ],
        1149 => [
            'name' => 'Zborová miestnosť ECAV Petržalka',
            'fill' => [
                'street' => 'Strečnianska 15',
                'postcode' => '851 05',
                'website' => 'https://www.ecav-petrzalka.sk',
                'email' => 'petrzalka@ecav.sk',
                'phone' => '+421 2 638 275 59',
            ],
            'at' => [48.1435026, 48.1044132, 17.1056244, 'address'],
            'body' => [
                'Zborová miestnosť patrí cirkevnému zboru Evanjelickej cirkvi augsburského vyznania v Bratislave-Petržalke so sídlom na Strečnianskej ulici 15.',
                'Slúži na zborové stretnutia a diskusie otvorené aj širšej verejnosti. Najbližšia zastávka MHD je Veľký Draždiak.',
                self::OTHERS,
            ],
        ],
        1151 => [
            'name' => 'Evanjelický kostol',
            'fill' => [
                'website' => 'https://ecavturaluka.wixsite.com/turaluka',
                'email' => 'turaluka@ecav.sk',
                'phone' => '+421 907 527 333',
            ],
            'body' => [
                'Evanjelický kostol v Turej Lúke, miestnej časti Myjavy, postavili po obnovení cirkevného zboru a vysvätili 29. septembra 1793.',
                'K chrámu v roku 1874 pribudla samostatná zvonica. Kostol slúži bohoslužbám aj ďalším podujatiam evanjelického zboru.',
                self::OTHERS,
            ],
        ],
        1152 => [
            'name' => 'Kostol Loretánskej Panny Márie (Bratislava)',
            'fill' => [
                'email' => 'ursulinky.ba@gmail.com',
                'phone' => '02/5443 46 96',
            ],
            'fix' => [
                'website' => [
                    'http://www.muop.bratislava.sk/vismo/dokumenty2.asp?id_org=600176&id=1010',
                    'https://www.ursulinky.sk',
                ],
            ],
            'body' => [
                'Kostol Loretánskej Panny Márie, ľudovo Uršulínsky kostol, postavili v rokoch 1659 – 1663 bratislavskí protestanti. V roku 1672 ho dostali sestry uršulínky, ktoré ho zasvätili Loretánskej Panne Márii.',
                'Jednoloďovej renesančnej stavbe v Starom Meste dominuje hlavný oltár z 18. storočia so sochou čiernej Panny Márie. Kostol je národnou kultúrnou pamiatkou.',
                self::OTHERS,
            ],
        ],
        1153 => [
            'name' => 'Kostol svätého Jána z Mathy (Bratislava)',
            'fill' => [
                'email' => 'ba-trojica@ba.ecclesia.sk',
                'phone' => '02/5441 5106',
            ],
            'fix' => [
                'website' => ['http://abu-bratislava.sk/schematizmus/farnost-35-sk', 'https://www.trojica.sk'],
            ],
            'body' => [
                'Kostol svätého Jána z Mathy, známy aj ako Trinitársky kostol, je baroková stavba na Župnom námestí, ktorú v rokoch 1717 – 1725 vybudovala rehoľa trinitárov. Výnimočný je oválnym pôdorysom.',
                'V rokoch 2003 – 2009 bol katedrálou vojenského ordinariátu. Dnes patrí do bratislavskej Farnosti Najsvätejšej Trojice.',
                self::OTHERS,
            ],
        ],
        1154 => [
            'name' => 'Farskom kostole Sedembolestnej Panny Márie',
            'rename' => 'Farský kostol Sedembolestnej Panny Márie',
            'fill' => [
                'email' => 'zilina.vlcince@dcza.sk',
            ],
            'body' => [
                'Farský kostol Sedembolestnej Panny Márie stojí na Námestí Jána Pavla II. na žilinskom sídlisku Vlčince a jeho moderná veža je z diaľky viditeľnou dominantou.',
                'Je chrámom rímskokatolíckej farnosti Žilina-Vlčince, kde sa popri bohoslužbách konajú aj duchovné a spoločenské podujatia.',
                self::OTHERS,
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::CANALS as $id => $data) {
            $this->complete(Canal::query()->find($id), $data, 'canals', 'Kanál');
        }

        foreach (self::CANAL_BODIES as $id => $data) {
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

        // Preklep v názve (lokál z textu pozvánky).
        if (isset($data['rename'])) {
            $changes['name'] = $data['rename'];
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
