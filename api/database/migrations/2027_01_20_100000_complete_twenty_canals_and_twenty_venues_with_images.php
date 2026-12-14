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
 * opravy obcí, presné súradnice a obrázky z assets/2027_01_20_images.
 *
 * Údaj sa dopĺňa len do prázdneho poľa (alebo pri zhode pôvodnej hodnoty),
 * súradnice sa neprepíšu, ak boli zadané ručne.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_20_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_20_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1929 => [
            'name' => 'M & M',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        1872 => [
            'name' => 'CENTRUM ABRAHAM',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        1838 => [
            'name' => 'spoločenstvo mladých vysokoškolákov zo saleziánskeho strediska Bratislava - Trnávka',
            'fill' => [
                'street' => 'Okružná 13',
                'postcode' => '821 04',
                'country' => 'Slovensko',
                'website' => 'https://www.trnavka.sk',
                'email' => 'oratko@trnavka.sk',
                'phone' => '+421 911 780 095',
            ],
            'at' => [self::PLACEHOLDER, 48.1666836, 17.1647176, 'address'],
        ],
        1835 => [
            'name' => 'Cirkev Pána Ježiša',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        1828 => [
            'name' => 'Pápežská rada pre medzináboženský dialóg',
            'fill' => [
                'street' => 'Via della Conciliazione 5',
                'postcode' => '00193',
                'country' => 'Vatikán',
                'website' => 'https://www.dicasteryinterreligious.va',
            ],
            'at' => [self::PLACEHOLDER, 41.9021455, 12.4626129, 'address'],
        ],
        1826 => [
            'name' => 'Českí pallotíni',
            'fill' => [
                'street' => 'Jámy 71',
                'postcode' => '592 32',
                'country' => 'Česko',
                'website' => 'https://www.pallotini.cz',
                'email' => 'predstaveny@pallotini.cz',
                'phone' => '+420 799 110 427',
            ],
            'at' => [self::PLACEHOLDER, 49.5294388, 16.0054213, 'address'],
        ],
        1825 => [
            'name' => 'OF Záchráňme kultúru',
            'fill' => [
                'country' => 'Slovensko',
                'website' => 'https://zachranmekulturu.sk',
                'email' => 'info@zachranmekulturu.sk',
            ],
        ],
        1822 => [
            'name' => 'Charita ČR',
            'fill' => [
                'street' => 'Vladislavova 1460/12',
                'postcode' => '110 00',
                'country' => 'Česko',
                'website' => 'https://www.charita.cz',
                'email' => 'sekretariat@charita.cz',
                'phone' => '+420 296 243 330',
            ],
            'fix' => ['municipality_id' => [4209, 2801]],
            'at' => [self::PLACEHOLDER, 50.0803033, 14.4212441, 'address'],
        ],
        1821 => [
            'name' => 'Kláštor sestier redemptoristiek',
            'fill' => [
                'street' => 'Kláštorná 1503',
                'postcode' => '093 03',
                'country' => 'Slovensko',
                'website' => 'https://redemptoristky.eu',
                'email' => 'vranov@redemptoristky.eu',
                'phone' => '+421 902 072 128',
            ],
            'at' => [self::PLACEHOLDER, 48.8446424, 21.6750678, 'address'],
        ],
        1815 => [
            'name' => 'Medzinárodná únia generálnych predstavených',
            'fill' => [
                'street' => 'Piazza di Ponte Sant\'Angelo 28',
                'postcode' => '00186',
                'country' => 'Taliansko',
                'website' => 'https://www.uisg.org',
                'email' => 'comunicazione@uisg.org',
            ],
            'fix' => ['municipality_id' => [4209, 4210]],
            'at' => [self::PLACEHOLDER, 41.9012326, 12.4665164, 'address'],
        ],
        1814 => [
            'name' => 'Združenie zázračnej medaily',
            'fill' => [
                'street' => 'Oravská 10',
                'postcode' => '949 01',
                'country' => 'Slovensko',
                'website' => 'https://www.zzm.sk',
                'email' => 'zzm.slovensko@gmail.com',
                'phone' => '+421 910 842 255',
            ],
            'fix' => ['municipality_id' => [4209, 2333]],
            'at' => [self::PLACEHOLDER, 48.3302200, 18.0857817, 'address'],
        ],
        1799 => [
            'name' => 'Obec Oravská Polhora',
            'fill' => [
                'street' => 'Hlavná 454/400',
                'postcode' => '029 47',
                'country' => 'Slovensko',
                'website' => 'https://www.oravskapolhora.sk',
                'email' => 'starosta@oravskapolhora.sk',
                'phone' => '+421 43 552 17 81',
            ],
            'at' => [self::PLACEHOLDER, 49.5206180, 19.4475616, 'address'],
        ],
        1797 => [
            'name' => 'Informačné stredisko Prešovskej archieparchie',
            'fill' => [
                'street' => 'Hlavná 1',
                'postcode' => '081 35',
                'country' => 'Slovensko',
                'website' => 'https://www.grkatpo.sk',
                'email' => 'abu@grkatpo.sk',
                'phone' => '+421 51 756 26 01',
            ],
            'fix' => ['municipality_id' => [4209, 2822]],
            'at' => [self::PLACEHOLDER, 48.9938630, 21.2431405, 'address'],
        ],
        1796 => [
            'name' => 'združenie Gotická cesta',
            'fill' => [
                'street' => 'Pionierov 631/2',
                'postcode' => '048 01',
                'country' => 'Slovensko',
                'email' => 'info@gotickacesta.sk',
                'phone' => '+421 949 174 574',
            ],
            'fix' => ['municipality_id' => [4209, 3014]],
            'at' => [self::PLACEHOLDER, 48.6581717, 20.5345965, 'address'],
        ],
        1794 => [
            'name' => 'Rada pre mládež Košickej eparchie',
            'fill' => [
                'street' => 'Dominikánske námestie 2/A',
                'postcode' => '040 01',
                'country' => 'Slovensko',
                'email' => 'mladez@grkatke.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.7205300, 21.2528161, 'address'],
        ],
        1788 => [
            'name' => 'SP (Silné posolstvo)',
            'fill' => [
                'street' => 'Továrenská 473/29',
                'postcode' => '962 31',
                'country' => 'Slovensko',
                'website' => 'https://spolocenstvosp.sk',
                'email' => 'kontakt@spolocenstvosp.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.6135276, 19.1396282, 'address'],
        ],
        1787 => [
            'name' => 'Rimavský seniorát ECAV na Slovensku',
            'fill' => [
                'street' => 'Cukrovarská 43',
                'postcode' => '979 01',
                'country' => 'Slovensko',
                'website' => 'https://www.ecavrs.sk',
                'email' => 'ris@ecav.sk',
                'phone' => '+421 47 562 18 67',
            ],
            'fix' => ['municipality_id' => [4209, 2980]],
            'at' => [self::PLACEHOLDER, 48.3858732, 20.0136199, 'address'],
        ],
        1784 => [
            'name' => 'Oravské kultúrne stredisko',
            'fill' => [
                'street' => 'Bysterecká 1263/55',
                'postcode' => '026 01',
                'country' => 'Slovensko',
                'website' => 'https://www.okstredisko.sk',
                'email' => 'info@okstredisko.sk',
                'phone' => '+421 43 586 49 78',
            ],
            'at' => [self::PLACEHOLDER, 49.2124425, 19.2888774, 'address'],
        ],
        1782 => [
            'name' => 'OC Kresťanskodemokratického hnutia',
            'fill' => [
                'country' => 'Slovensko',
                'website' => 'https://kdh.sk',
                'email' => 'tt@okres.kdh.sk',
            ],
        ],
        1778 => [
            'name' => 'Evanjelická materská škola',
            'fill' => [
                'street' => 'Švábovce 86',
                'postcode' => '059 12',
                'country' => 'Slovensko',
                'website' => 'https://obecsvabovce.sk',
                'email' => 'ems.svabovce@gmail.com',
                'phone' => '+421 52 381 08 29',
            ],
            'at' => [self::PLACEHOLDER, 49.0263575, 20.3589232, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1036 => [
            'name' => 'Pastoračné centrum pri fare',
            'fill' => [
                'website' => 'https://spisskebystre.fara.sk',
                'email' => 'rkfu.spisskebystre@gmail.com',
                'phone' => '+421 52 779 21 66',
            ],
        ],
        1031 => [
            'name' => 'Kultúrne centrum kresťanov FUGA',
            'fill' => [
                'email' => 'fuga.kck@gmail.com',
            ],
        ],
        1023 => [
            'name' => 'Kostol Božského Srdca Ježišovho (Zlaté Moravce)',
            'fill' => [
                'email' => 'tesiteliazm@gmail.com',
            ],
        ],
        1022 => [
            'name' => 'Konvent bl. Imeldy (Dunajská Lužná)',
        ],
        1015 => [
            'name' => 'Dom kultúry Námestovo',
            'fill' => [
                'website' => 'https://www.dkno.sk',
                'email' => 'office@dkno.sk',
                'phone' => '+421 43 552 22 47',
            ],
        ],
        1011 => [
            'name' => 'Kostol sv. Michala, archanjela',
            'fill' => [
                'website' => 'https://spisskebystre.fara.sk',
                'email' => 'rkfu.spisskebystre@gmail.com',
                'phone' => '+421 52 779 21 66',
            ],
        ],
        1010 => [
            'name' => 'S-klub; Teologická kaviareň Quo Vadis',
        ],
        1009 => [
            'name' => 'Dom pútnika pallotínov (Spišská Nová Ves)',
            'fill' => [
                'email' => 'sac@pallotini.sk',
                'phone' => '+421 53 443 43 44',
            ],
        ],
        1004 => [
            'name' => 'Výstavisko Brno, pavilón G1',
            'fill' => [
                'website' => 'https://www.bvv.cz',
                'email' => 'info@bvv.cz',
                'phone' => '+420 541 151 111',
            ],
        ],
        1001 => [
            'name' => 'Onkologický ústav sv. Alžbety',
        ],
        999 => [
            'name' => 'Kolégium Antona Neuwirtha',
            'fill' => [
                'email' => 'info@kolegium.org',
                'phone' => '+421 2 4025 9228',
            ],
        ],
        997 => [
            'name' => 'Symbolický cintorín na Kláštorisku',
            'fill' => [
                'website' => 'https://www.letanovce.sk',
                'email' => 'info@letanovce.sk',
                'phone' => '+421 53 429 95 17',
            ],
            'at' => [48.9756056, 48.9447228, 20.4216190, 'venue'],
        ],
        993 => [
            'name' => 'Evanjelický boží chrám Košice-Terasa',
            'fill' => [
                'website' => 'https://www.terasa.sk',
                'email' => 'kosice-terasa@ecav.sk',
                'phone' => '+421 55 309 21 58',
            ],
        ],
        992 => [
            'name' => 'Saleziánske mládežnícke stredisko Mamateyova',
            'fill' => [
                'website' => 'https://mamateyka.sk',
                'email' => 'direktor@mamateyka.sk',
                'phone' => '+421 902 446 688',
            ],
        ],
        991 => [
            'name' => 'Gréckokatolícky eparchiálny úrad (Bratislava)',
            'fill' => [
                'website' => 'https://www.grkatba.sk',
                'email' => 'eparchia@grkatba.sk',
                'phone' => '+421 2 5262 2081',
            ],
        ],
        987 => [
            'name' => 'Kláštor sestier redemptoristiek (Kežmarok)',
            'fill' => [
                'email' => 'redemptoristky@redemptoristky.sk',
                'phone' => '+421 52 452 21 81',
            ],
        ],
        984 => [
            'name' => 'ZŠ s MŠ sv. Kríža (Kežmarok)',
            'fill' => [
                'website' => 'https://zspetkk.edupage.org',
                'email' => 'info@skola-sv-kriza.sk',
                'phone' => '+421 52 456 50 02',
            ],
        ],
        979 => [
            'name' => 'Diecézne sanktuárium Ružencovej Panny Márie (Obišovce)',
            'fill' => [
                'email' => 'ruzencova@farnostobisovce.sk',
                'phone' => '+421 910 827 838',
            ],
        ],
        977 => [
            'name' => 'Dom kultúry Cífer',
            'fill' => [
                'email' => 'sekretariat@cifer.sk',
                'phone' => '+421 33 559 91 32',
            ],
        ],
        970 => [
            'name' => 'Cintorín na Kamennej ceste (Trnava)',
            'fill' => [
                'website' => 'https://www.trnava.sk',
                'email' => 'cintoriny@msmt.trnava.sk',
                'phone' => '+421 915 972 311',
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
