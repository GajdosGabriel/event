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
 * opravy obcí/krajín, presné súradnice a obrázky z assets/2027_01_21_images.
 *
 * Údaj sa dopĺňa len do prázdneho poľa (alebo pri zhode pôvodnej hodnoty),
 * súradnice sa neprepíšu, ak boli zadané ručne.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_21_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_21_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1999 => [
            'name' => 'Jana Zibalová',
            'fill' => [
                'country' => 'Slovensko',
                'email' => 'zibalova.janka@gmail.com',
                'website' => 'https://www.instagram.com/jana_zibalova/',
            ],
        ],
        1837 => [
            'name' => 'Sestra farárka Anna Činčuráková',
            'fill' => [
                'street' => 'Hurbanova 1',
                'postcode' => '916 01',
                'country' => 'Slovensko',
                'email' => 'staratura@ecav.sk',
                'phone' => '+421 911 829 297',
                'website' => 'https://www.staratura.ecav.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.7760196, 17.6928616, 'address'],
        ],
        1820 => [
            'name' => 'Gréckokatolícky kňaz Peter Paľovčík',
            'fill' => [
                'street' => 'Dominikánske námestie 2/A',
                'postcode' => '040 01',
                'country' => 'Slovensko',
                'email' => 'palovcik.peter@grkatke.sk',
                'phone' => '+421 940 985 460',
                'website' => 'https://www.grkatke.sk',
            ],
            'fix' => ['municipality_id' => [4209, 1565]],
            'at' => [self::PLACEHOLDER, 48.7205300, 21.2528161, 'address'],
        ],
        1809 => [
            'name' => 'Jaroslav Slašťan',
            'fill' => [
                'country' => 'Slovensko',
                'email' => 'zasahovytim@sopsr.sk',
                'phone' => '+421 903 201 879',
                'website' => 'https://zasahovytim.sopsr.sk',
            ],
        ],
        1776 => [
            'name' => 'Karmelitánska rodina',
            'fill' => [
                'country' => 'Slovensko',
                'email' => 'bosikarmelitani@gmail.com',
            ],
        ],
        1774 => [
            'name' => 'Úrad pre kultúru a univerzity rímskeho vikariátu',
            'fill' => [
                'street' => 'Piazza San Giovanni in Laterano 6',
                'postcode' => '00184',
                'country' => 'Taliansko',
                'email' => 'pastoraleuniversitaria@diocesidiroma.it',
                'phone' => '+39 06 698 86584',
                'website' => 'https://www.diocesidiroma.it',
            ],
            'fix' => ['municipality_id' => [242, 4210]],
            'at' => [self::PLACEHOLDER, 41.8871960, 12.5039675, 'address'],
        ],
        1770 => [
            'name' => 'Farnosť Ružomberok',
            'fill' => [
                'street' => 'Veľký Závoz 1',
                'postcode' => '034 01',
                'country' => 'Slovensko',
                'email' => 'fara.ruzomberok@gmail.com',
                'phone' => '+421 44 432 26 14',
                'website' => 'https://www.fararuzomberok.sk',
            ],
            'at' => [self::PLACEHOLDER, 49.0819373, 19.3037979, 'address'],
        ],
        1769 => [
            'name' => 'Kongregácia bratov tešiteľov a sestier tešiteliek',
            'fill' => [
                'street' => 'Námestie 4. apríla 20',
                'postcode' => '900 33',
                'country' => 'Slovensko',
                'email' => 'generalattesitelov@gmail.com',
                'phone' => '+421 2 65 93 52 26',
                'website' => 'https://tesitelia.sk',
            ],
            'fix' => ['municipality_id' => [4209, 2114]],
            'at' => [self::PLACEHOLDER, 48.2482028, 17.0650863, 'address'],
        ],
        1763 => [
            'name' => 'Miništranti z Považskej Bystrice',
            'fill' => [
                'street' => 'Moyzesova 836/35',
                'postcode' => '017 01',
                'country' => 'Slovensko',
                'email' => 'pb@dcza.sk',
                'phone' => '+421 42 432 26 91',
                'website' => 'https://pb.fara.sk',
            ],
            'at' => [self::PLACEHOLDER, 49.1192904, 18.4567102, 'address'],
        ],
        1762 => [
            'name' => 'Organizátori 52. medzinárodného eucharistického kongresu',
            'fill' => [
                'country' => 'Maďarsko',
            ],
            'fix' => ['municipality_id' => [4209, 4229]],
            'at' => [self::PLACEHOLDER, 47.4818490, 19.1449053, 'municipality'],
        ],
        1760 => [
            'name' => 'LUX communication',
            'fill' => [
                'street' => 'Kapitulská 4',
                'postcode' => '811 01',
                'country' => 'Slovensko',
                'email' => 'info@lux.sk',
                'phone' => '+421 2 65 41 29 80',
                'website' => 'https://www.lux.sk',
            ],
            'fix' => ['municipality_id' => [4209, 242]],
            'at' => [self::PLACEHOLDER, 48.1439096, 17.1044358, 'address'],
        ],
        1757 => [
            'name' => 'Rada KBS Iustitia et Pax',
            'fill' => [
                'street' => 'Kapitulská 11',
                'postcode' => '811 01',
                'country' => 'Slovensko',
                'email' => 'pax@pax.kbs.sk',
                'phone' => '+421 908 705 111',
                'website' => 'https://iustitiaetpax.kbs.sk',
            ],
            'fix' => ['municipality_id' => [4209, 242]],
            'at' => [self::PLACEHOLDER, 48.1433120, 17.1052033, 'address'],
        ],
        1755 => [
            'name' => 'CZ ECAV Bratislava Legionárska',
            'fill' => [
                'street' => 'Legionárska 4',
                'postcode' => '811 07',
                'country' => 'Slovensko',
                'email' => 'legionarska.ba@gmail.com',
                'phone' => '+421 2 5557 1195',
                'website' => 'https://legionarska.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.1562387, 17.1223869, 'address'],
        ],
        1754 => [
            'name' => 'Pápežská rada na podporu jednoty kresťanov',
            'fill' => [
                'street' => 'Via della Conciliazione 5',
                'postcode' => '00193',
                'country' => 'Vatikán',
                'email' => 'office@christianunity.va',
                'phone' => '+39 06 698 83072',
                'website' => 'https://www.christianunity.va',
            ],
            'fix' => ['municipality_id' => [4209, 4210]],
            'at' => [self::PLACEHOLDER, 41.9021455, 12.4626129, 'address'],
        ],
        1753 => [
            'name' => 'Spoločenstvo Efata',
            'fill' => [
                'country' => 'Slovensko',
                'email' => 'spolocenstvoefata@gmail.com',
                'website' => 'https://efata.sk',
            ],
        ],
        1752 => [
            'name' => 'GPS tím',
            'fill' => [
                'country' => 'Slovensko',
                'website' => 'https://romskamisia.sk',
            ],
        ],
        1750 => [
            'name' => 'Neformálne združenie cirkví pôsobiacich v Žiline Ekuza',
            'fill' => [
                'country' => 'Slovensko',
            ],
            'at' => [self::PLACEHOLDER, 49.2234674, 18.7393139, 'municipality'],
        ],
        1749 => [
            'name' => 'Generalát Spoločnosti sociálnych sestier',
            'fill' => [
                'street' => 'Stará Spišská cesta 3',
                'postcode' => '040 01',
                'country' => 'Slovensko',
                'email' => 'socialnesestry@gmail.com',
                'phone' => '+421 904 940 317',
                'website' => 'https://socialnesestry.sk',
            ],
            'fix' => ['municipality_id' => [4209, 1565]],
            'at' => [self::PLACEHOLDER, 48.7292850, 21.2372612, 'address'],
        ],
        1748 => [
            'name' => 'Evanjelická spojená škola',
            'fill' => [
                'street' => 'M. R. Štefánika 19',
                'postcode' => '036 01',
                'country' => 'Slovensko',
                'email' => 'office@essmt.sk',
                'phone' => '+421 43 324 19 71',
                'website' => 'https://essmt.sk',
            ],
            'at' => [self::PLACEHOLDER, 49.0682436, 18.9233524, 'address'],
        ],
        1747 => [
            'name' => 'Evanjelická diakonia ECAV na Slovensku',
            'fill' => [
                'street' => 'Palisády 46',
                'postcode' => '811 06',
                'country' => 'Slovensko',
                'email' => 'diakonia@diakonia.sk',
                'phone' => '+421 915 732 761',
                'website' => 'https://www.diakonia.sk',
            ],
            'fix' => ['municipality_id' => [4209, 242]],
            'at' => [self::PLACEHOLDER, 48.1487120, 17.1054410, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        964 => [
            'name' => 'Kláštor sestier Služobníčok (Svit)',
            'fill' => [
                'phone' => '+421 52 77 55 737',
            ],
        ],
        957 => [
            'name' => 'Kultúrny dom Vrbové',
            'fill' => [
                'phone' => '+421 33 779 16 42',
            ],
            'fix' => ['street' => ['ul. P. Jantauscha', 'SNP 292/2']],
            'at' => [48.6195312, 48.6219062, 17.7255685, 'address'],
        ],
        954 => [
            'name' => 'Športovo-zábavný areál Alejová (Košice)',
            'fill' => [
                'website' => 'https://www.alejko.sk',
                'email' => 'szakosice@kosicejuh.sk',
                'phone' => '+421 918 340 128',
            ],
            'fix' => [
                'street' => ['Alejová', 'Alejová 2'],
                'postcode' => ['040 01', '040 11'],
            ],
        ],
        953 => [
            'name' => 'Kostol Sedembolestnej Panny Márie',
            'fill' => [
                'website' => 'https://annakolesarova.sk',
                'email' => 'pavlovce.farnost@gmail.com',
                'phone' => '+421 950 539 695',
            ],
        ],
        952 => [
            'name' => 'Kostol povýšenia Svätého kríža',
            'fill' => [
                'website' => 'https://www.farabb.sk',
                'email' => 'fara.bb.mesto@gmail.com',
                'phone' => '+421 48 412 45 31',
            ],
        ],
        949 => [
            'name' => 'Univerzitné pastoračné centrum (Košice)',
            'fill' => [],
        ],
        948 => [
            'name' => 'Katolícke gymnázium Štefana Moysesa (Banská Bystrica)',
            'fill' => [
                'email' => 'kgsm@kgsm.sk',
                'phone' => '+421 48 415 30 87',
            ],
        ],
        864 => [
            'name' => 'Nový evanjelický kostol (Bratislava)',
            'fill' => [],
            'fix' => ['street' => ['Legionárska', 'Legionárska 4']],
        ],
        860 => [
            'name' => 'Gymnázium Svätej Rodiny (Petržalka)',
            'fill' => [
                'phone' => '+421 2 38 111 178',
            ],
        ],
        850 => [
            'name' => 'Diecézna svätyňa Božieho milosrdenstva',
            'fill' => [
                'website' => 'https://www.centrummilosrdenstva.sk',
                'email' => 'pallotini@zoznam.sk',
                'phone' => '+421 53 44 343 44',
            ],
        ],
        808 => [
            'name' => 'Evanjelický kostol (Stará Turá)',
            'fill' => [],
        ],
        807 => [
            'name' => 'Centrum pre rodinu (Trenčín)',
            'fill' => [
                'website' => 'https://www.cprtrencin.sk',
                'email' => 'info@cprtrencin.sk',
                'phone' => '+421 903 440 132',
            ],
        ],
        806 => [
            'name' => 'Misijný dom Matky Božej na Kalvárii (Nitra)',
            'fill' => [
                'website' => 'https://www.verbisti.sk',
                'email' => 'omsovy.spolok@svd.sk',
                'phone' => '+421 37 77 69 411',
            ],
        ],
        790 => [
            'name' => 'Exercičný dom jezuitov (Piešťany)',
            'fill' => [],
            'fix' => ['country' => ['New Zealand / Aotearoa', 'Slovensko']],
        ],
        777 => [
            'name' => 'Organová sieň (Ružomberok)',
            'fill' => [
                'email' => 'info@ku.sk',
                'phone' => '+421 44 430 46 93',
            ],
            'at' => [49.0815718, 49.0815177, 19.3028011, 'address'],
        ],
        751 => [
            'name' => 'Exercičný dom Matky Božej',
            'fill' => [
                'street' => 'Kalvária 3',
                'postcode' => '949 01',
                'website' => 'https://www.verbisti.sk',
                'email' => 'kusnir@svd.sk',
                'phone' => '+421 37 77 69 440',
            ],
            'at' => [48.31295, 48.2982161, 18.0916092, 'address'],
        ],
        734 => [
            'name' => 'Chrám sv. Bazila Veľkého (Medzilaborce)',
            'fill' => [
                'street' => 'Dukelských hrdinov 1',
                'website' => 'https://www.grkatpo.sk',
                'email' => 'medzilaborce@grkatpo.sk',
                'phone' => '+421 911 332 411',
            ],
        ],
        731 => [
            'name' => 'Bazilika Panny Márie Guadalupskej (Mexiko)',
            'fill' => [
                'street' => 'Fray Juan de Zumárraga 2',
                'website' => 'https://virgendeguadalupe.org.mx',
                'email' => 'mcmejia@inbg.mx',
                'phone' => '+52 55 5118 0500',
            ],
        ],
        723 => [
            'name' => 'Zrkadlová sieň Primaciálneho paláca',
            'fill' => [
                'email' => 'primacialnypalac@bratislava.sk',
            ],
        ],
        720 => [
            'name' => 'Farský úrad Rad',
            'fill' => [
                'street' => 'Hlavná 78/93',
                'email' => 'rad@abuke.sk',
                'phone' => '+421 949 466 120',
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
