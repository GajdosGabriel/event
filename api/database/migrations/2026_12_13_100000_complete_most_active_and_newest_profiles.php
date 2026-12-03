<?php

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\File;
use App\Models\Venue;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Najnovšie záznamy (kanály #1999 – #2003, miesta #1142 – #1149) a kanály
 * a miesta s najväčším počtom podujatí, ktorým chýbala adresa, poloha alebo
 * obrázok.
 *
 * Adresy sú z vlastných webov organizácií (arcidiecéza: abuba.sk), polohy
 * z OpenStreetMap: bod adresy, inak stred obce namiesto stredu Slovenska.
 * E-maily kanálov sa zámerne nedopĺňajú — spustili by ponuku prevzatia.
 *
 * Obrázky v assets/2026_12_13_images (manifest.json): logá a fotky z webov
 * organizácií a fotky z Wikimedia Commons (autor a licencia v meta), po
 * vizuálnej kontrole.
 *
 * Duplicity: prázdny koncept #1143 je košický Dóm sv. Alžbety (#109), kanál
 * #2002 eRko je #156.
 *
 * Údaj sa dopĺňa len do prázdneho poľa, súradnice sa menia len z uvedenej
 * pôvodnej šírky a nikdy nie ručne zadané. Prevzatý, zlúčený či zmazaný kanál
 * a archivované miesto sa nemenia.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2026_12_13_image';

    private const DIRECTORY = __DIR__.'/assets/2026_12_13_images';

    private const CLOSING = 'Podrobnosti nájdete vždy v detaile podujatia.';

    private const OTHERS = 'Aktuálny program nájdete v zozname podujatí tohto miesta. Čas a vstup si overte vždy v detaile podujatia.';

    /**
     * name = očakávaný názov, fill = doplniť do prázdneho,
     * at = [pôvodná šírka, šírka, dĺžka, zdroj súradníc], body = nový popis
     * namiesto jednoodsekového.
     *
     * @var array<int, array<string, mixed>>
     */
    private const CANALS = [
        9 => ['name' => 'Rada pre mládež a univerzity KBS', 'fill' => ['street' => 'Kapitulská 11', 'postcode' => '814 99'], 'at' => [49.0541521, 48.143312, 17.1052033, 'address']],
        29 => ['name' => 'Bratislavská eparchia', 'fill' => ['street' => 'Ulica 29. augusta 7', 'postcode' => '811 08'], 'at' => [48.1516988, 48.1476946, 17.1213971, 'address']],
        30 => ['name' => 'Žilinská diecéza', 'fill' => ['street' => 'Jána Kalinčiaka 1', 'postcode' => '010 01'], 'at' => [49.2234674, 49.2231213, 18.7364317, 'address']],
        36 => ['name' => 'Spišská diecéza', 'fill' => ['street' => 'Spišská Kapitula 661/9', 'postcode' => '053 04'], 'at' => [49.000035, 49.0009254, 20.7404511, 'address']],
        48 => ['name' => 'Prešovská archieparchia', 'fill' => ['street' => 'Hlavná 1', 'postcode' => '081 35'], 'at' => [49.3705934, 48.993863, 21.2431405, 'address']],
        73 => ['name' => 'Občianske združenie Katarínka', 'fill' => ['street' => 'Šándorova 8', 'postcode' => '821 03'], 'at' => [48.2990838, 48.1550338, 17.1741492, 'address']],
        75 => ['name' => 'Duchovné centrum Lukov dvor', 'fill' => ['street' => 'Jarocká cesta', 'postcode' => '949 01']],
        86 => ['name' => 'Spoločenstvo Martindom', 'fill' => ['street' => 'Rožňavská 17', 'postcode' => '831 04'], 'at' => [49.0724921, 48.174801, 17.1627716, 'address']],
        90 => ['name' => 'Konferencia biskupov Slovenska', 'fill' => ['street' => 'Kapitulská 11', 'postcode' => '814 99'], 'at' => [48.6376732, 48.143312, 17.1052033, 'address']],
        98 => ['name' => 'Bratislavská arcidiecéza', 'fill' => ['street' => 'Špitálska 7', 'postcode' => '814 92'], 'at' => [48.1516988, 48.1455898, 17.1132962, 'address']],
        111 => ['name' => 'Rodinkovo', 'at' => [49.2162796, 49.0359241, 18.343021, 'address']],
        124 => ['name' => 'Spoločenstvo pri Dóme sv. Martina', 'fill' => ['street' => 'Rožňavská 17', 'postcode' => '831 04'], 'at' => [49.0724921, 48.174801, 17.1627716, 'address']],
        133 => ['name' => 'Misionári Najsvätejšieho Srdca Ježišovho', 'fill' => ['street' => 'Partizánska 56', 'postcode' => '949 01'], 'at' => [48.31295, 48.3052788, 18.0583663, 'address']],
        156 => ['name' => 'eRko – Hnutie kresťanských spoločenstiev detí', 'fill' => ['street' => 'Miletičova 7', 'postcode' => '821 08'], 'at' => [48.7411522, 48.1557119, 17.1344389, 'address']],
        159 => ['name' => 'Ústav pamäti národa', 'fill' => ['street' => 'Miletičova 21', 'postcode' => '820 18'], 'at' => [48.1516988, 48.152229, 17.1382643, 'address']],
        171 => ['name' => 'Kongregácia sestier Najsvätejšieho Spasiteľa - Centrum Salvator', 'fill' => ['street' => 'Jakubovo námestie 4-5', 'postcode' => '811 09']],
        174 => ['name' => 'Hnutie Modlitby za kňazov', 'at' => [48.1516988, 48.5913965, 17.0069989, 'address']],
        188 => ['name' => 'Komunita redemptoristov a laikov (Koral)', 'at' => [48.7411522, 48.877472, 17.9694367, 'municipality']],
        232 => ['name' => 'Milosrdné sestry Svätého kríža', 'at' => [48.7411522, 48.130042, 17.2074215, 'municipality']],
        485 => ['name' => 'Rada KBS pre rodinu', 'at' => [48.7411522, 48.7172272, 21.2496774, 'municipality']],
        546 => ['name' => 'Komunita Emanuel', 'at' => [48.7411522, 48.7633248, 17.8303857, 'municipality']],
        602 => ['name' => 'Pastoračné centrum Anny Kolesárovej – Domček', 'fill' => ['street' => 'Hlavná 94', 'postcode' => '072 14']],
        726 => ['name' => 'Farnosť Kežmarok', 'at' => [49.1362088, 49.1376909, 20.4303198, 'address']],
        775 => ['name' => 'Univerzitné pastoračné centrum (UPeCe) sv. Jozefa Freinademetza', 'at' => [48.1516988, 48.1599875, 17.0657926, 'address']],
        902 => ['name' => 'Edukačno-misijné centrum ECAV', 'at' => [48.7411522, 49.1946899, 19.1968319, 'municipality']],
        926 => ['name' => 'Konferencia biskupov Slovenska – Rada pre vedu, vzdelanie a kultúru', 'fill' => ['street' => 'Kapitulská 11', 'postcode' => '814 99'], 'at' => [48.1516988, 48.143312, 17.1052033, 'address']],
        1012 => ['name' => 'Sestry Congregatio Jesu', 'at' => [49.0815718, 49.0843065, 19.26475, 'address']],
        1090 => ['name' => 'CK Cestovná kancelária NOE TRAVEL', 'at' => [48.7411522, 48.5895247, 17.8213848, 'municipality']],
        1249 => ['name' => 'Komisia pre mládež v Spišskej diecéze', 'at' => [48.7411522, 48.9435344, 20.562964, 'municipality']],
        1271 => ['name' => 'rímskokatolícka farnosť v Šaštíne', 'at' => [48.7411522, 48.6376732, 17.1463323, 'municipality']],
        1359 => ['name' => 'katRande.org', 'at' => [48.7411522, 49.1362088, 20.4308701, 'municipality']],
        1387 => ['name' => 'Katolícke biblické dielo na Slovensku', 'at' => [48.7411522, 48.1435026, 17.1082867, 'municipality']],
        1389 => ['name' => 'Národný týždeň manželstva, o.z', 'at' => [48.7411522, 49.0815718, 19.3034168, 'municipality']],
        1427 => ['name' => 'Hospitálska rehoľa sv. Jána z Boha – Milosrdní bratia', 'at' => [48.7411522, 48.1435026, 17.1082867, 'municipality']],
        1562 => ['name' => 'Bratia Dominikáni – farnosť Bratislava Kalvária', 'at' => [48.7411522, 48.1435026, 17.1082867, 'municipality']],
        1625 => ['name' => 'Kolednícka akcia Dobrá novina', 'at' => [48.7411522, 48.1435026, 17.1082867, 'municipality']],
        1999 => ['name' => 'Jana Zibalová', 'at' => [48.7411522, 48.1435026, 17.1082867, 'municipality']],
        2000 => ['name' => 'Podľa Božej mapy', 'at' => [48.7411522, 48.6650207, 19.1269549, 'municipality']],
    ];

    /** @var array<int, array<string, mixed>> */
    private const CANAL_BODIES = [
        1999 => [
            'name' => 'Jana Zibalová',
            'body' => [
                'Jana Zibalová je autorka a interpretka piesní, ktorá pozýva na vlastné koncerty s duchovným obsahom.',
                'V advente 2026 uvádza koncert „zastav sa“, na ktorom jej piesne zaznejú v sprievode komorného orchestra Cirkevného konzervatória, napríklad v Bratislave a v Poprade.',
                'Sledovaním kanála budete vedieť o ďalších koncertoch. '.self::CLOSING,
            ],
        ],
        2000 => [
            'name' => 'Podľa Božej mapy',
            'body' => [
                'Podľa Božej mapy je hudobný projekt Romana Dovalu z Badína s piesňami pre deti aj dospelých.',
                'Vydáva albumy a spevník a koncertuje v zboroch, farnostiach a na kresťanských podujatiach po Slovensku. Tretí album Podľa Božej mapy III predstavuje adventným koncertom.',
                'Sledovaním kanála budete vedieť o ďalších koncertoch. '.self::CLOSING,
            ],
        ],
        2003 => [
            'name' => 'Premonštrátska rehoľa',
            'body' => [
                'Premonštrátska rehoľa, známa aj ako norbertíni, je katolícka rehoľa regulárnych kanonikov. Jej počiatky siahajú do 12. storočia a spájajú sa so svätým Norbertom a miestom Prémontré vo Francúzsku.',
                'Jej členovia žijú v komunitách a venujú sa liturgickej a pastoračnej službe. Na roky 2026 a 2027 sa viaže Jubilejný rok svätého Norberta.',
                'Sledovaním kanála budete vedieť o podujatiach spojených s rehoľou. '.self::CLOSING,
            ],
        ],
    ];

    /**
     * fix = [pole => [chybná hodnota, správna]].
     *
     * @var array<int, array<string, mixed>>
     */
    private const VENUES = [
        1142 => [
            'name' => 'Farnosti Svätej rodiny',
            'at' => [48.7172272, 48.7383641, 21.2846179, 'address'],
        ],
        1144 => [
            'name' => 'Košice – mestská časť Lorinčík',
            'body' => [
                'Lorinčík je mestská časť Košíc v okrese Košice II na západnom okraji mesta. Jeho dominantou je kostol svätého Vavrinca.',
                'Konajú sa tu aj duchovné podujatia, napríklad obnovy v kláštore bosých karmelitánov.',
                self::OTHERS,
            ],
        ],
        1145 => [
            'name' => 'Františkánske námestie (Bratislava)',
            'at' => [48.1435026, 48.1443598, 17.1080695, 'venue'],
            'fix' => ['website' => ['http://books.google.sk/books?id=9fL08g8ZrFkC&pg=PA630&dq=%22630%22', null]],
            'body' => [
                'Františkánske námestie leží v bratislavskom Starom Meste hneď vedľa Hlavného námestia. Do apríla 1991 sa volalo Dibrovovo námestie.',
                'Stojí na ňom františkánsky Kostol Zvestovania Pána, kde sa konajú aj koncerty.',
                self::OTHERS,
            ],
        ],
        1146 => [
            'name' => 'Kostol Nanebovzatia Panny Márie',
            'body' => [
                'Kostol Nanebovzatia Panny Márie je rímskokatolícky farský kostol v Turzovke na Kysuciach a výrazná dominanta mesta.',
                'Okrem bohoslužieb sa v ňom konajú hudobné a duchovné podujatia, napríklad prehliadka chrámových zborov Magnifikát.',
                self::OTHERS,
            ],
        ],
        1147 => [
            'name' => 'Adventné mestečko na Svätoplukovom námestí',
            'fill' => ['postcode' => '949 01'],
        ],
    ];

    /** Zdroj => [cieľ, názov zdroja, názov cieľa]. */
    private const VENUE_MERGES = [
        1143 => [109, 'Dóme sv. Alžbety', 'Dóm svätej Alžbety'],
    ];

    private const CANAL_MERGES = [
        2002 => [156, 'eRko', 'eRko – Hnutie kresťanských spoločenstiev detí'],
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

        $this->merge('venues', self::VENUE_MERGES);
        $this->merge('canals', self::CANAL_MERGES);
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

    /** @param  array<int, array{int, string, string}>  $merges */
    private function merge(string $kind, array $merges): void
    {
        $class = $kind === 'canals' ? Canal::class : Venue::class;

        foreach ($merges as $sourceId => [$targetId, $sourceName, $targetName]) {
            $source = $class::query()->find($sourceId);
            $target = $class::query()->find($targetId);

            if (! $source || ! $target || $source->name !== $sourceName || $target->name !== $targetName
                || $target->status === ModelStatus::Archived
                || ($source instanceof Canal && ($source->claimed_at !== null || $target->claimed_at !== null))) {
                continue;
            }

            try {
                DB::transaction(function () use ($kind, $source, $sourceId, $targetId) {
                    // Rozpracované miesto bez podujatí zlúčenie do zverejneného pustí len archivované.
                    if ($source instanceof Venue && $source->status === ModelStatus::Draft
                        && ! Event::withTrashed()->where('venue_id', $sourceId)->exists()) {
                        $source->forceFill(['status' => ModelStatus::Archived])->save();
                    }

                    app(ResourceMerger::class)->merge($kind, $sourceId, $targetId, null);
                });
            } catch (Throwable $e) {
                Recorder::warning('admin', 'resource.merge_skipped', "Zlúčenie {$kind} #{$sourceId} → #{$targetId} preskočené",
                    subject: $target, context: ['error' => mb_substr($e->getMessage(), 0, 250)]);
            }
        }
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
        // Doplnené údaje a zlúčenia sa nevracajú; odstránia sa len nahraté obrázky.
        if (! Schema::hasTable('files')) {
            return;
        }

        File::query()
            ->where('meta->source', self::SOURCE)
            ->get()
            ->each(fn (File $file) => $file->delete());
    }
};
