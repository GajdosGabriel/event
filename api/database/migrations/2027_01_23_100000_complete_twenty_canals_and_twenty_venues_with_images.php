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
 * opravy obcí/krajín, presné súradnice a obrázky z assets/2027_01_23_images.
 *
 * Údaj sa dopĺňa len do prázdneho poľa (alebo pri zhode pôvodnej hodnoty),
 * súradnice sa neprepíšu, ak boli zadané ručne.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_23_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_23_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1702 => [
            'name' => 'Nadácia POMOC Nitrianskeho samosprávneho kraja',
            'fill' => [
                'street' => 'Rázusova 2915/2A',
                'postcode' => '949 01',
                'country' => 'Slovensko',
                'phone' => '+421 37 692 51 11',
                'website' => 'https://www.unsk.sk',
            ],
            'fix' => ['municipality_id' => [4209, 2333]],
            'at' => [self::PLACEHOLDER, 48.2996657, 18.0809460, 'address'],
        ],
        1700 => [
            'name' => 'Rímskokatolícky farský úrad v Bratislave – Devíne',
            'fill' => [
                'street' => 'Štítová 2',
                'postcode' => '841 10',
                'country' => 'Slovensko',
                'email' => 'devin@fara.sk',
                'phone' => '+421 905 614 610',
            ],
            'fix' => ['municipality_id' => [242, 244]],
            'at' => [self::PLACEHOLDER, 48.1737359, 16.9878439, 'address'],
        ],
        1699 => [
            'name' => 'Pápežská akademia za život',
            'fill' => [
                'street' => 'Piazza San Calisto 16',
                'postcode' => '00153',
                'country' => 'Taliansko',
                'email' => 'pav@pav.va',
                'phone' => '+39 06 69895200',
                'website' => 'https://www.academyforlife.va',
            ],
            'at' => [self::PLACEHOLDER, 41.8888484, 12.4706104, 'address'],
        ],
        1698 => [
            'name' => 'Katedra náboženských štúdií',
            'fill' => [
                'street' => 'Hodžova 1',
                'postcode' => '949 74',
                'country' => 'Slovensko',
                'email' => 'dekanatff@ukf.sk',
                'phone' => '+421 37 6408 500',
                'website' => 'https://ff.ukf.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.3040415, 18.0856023, 'address'],
        ],
        1691 => [
            'name' => 'Farnosť Nevoľné',
            'fill' => [
                'street' => 'Nevoľné 71',
                'postcode' => '967 01',
                'country' => 'Slovensko',
                'email' => 'nevolne@fara.sk',
                'phone' => '+421 45 675 61 80',
            ],
            'at' => [self::PLACEHOLDER, 48.6699905, 18.9429483, 'address'],
        ],
        1688 => [
            'name' => 'cirkevný zbor Koceľovce',
            'fill' => [
                'street' => 'Koceľovce 31',
                'postcode' => '049 35',
                'country' => 'Slovensko',
                'email' => 'kocelovce@ecav.sk',
                'phone' => '+421 911 747 211',
                'website' => 'https://www.ecav.sk',
            ],
            'fix' => ['municipality_id' => [4209, 1471]],
            'at' => [self::PLACEHOLDER, 48.7094878, 20.3425294, 'municipality'],
        ],
        1686 => [
            'name' => 'Rehoľa kazateľov - dominikánov na Slovensku',
            'fill' => [
                'street' => 'Novozámocká 73',
                'postcode' => '960 01',
                'country' => 'Slovensko',
                'email' => 'provincialat@dominikani.sk',
                'website' => 'https://dominikani.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.5793379, 19.1098724, 'address'],
        ],
        1684 => [
            'name' => 'Svetová rodina Rádio Mária',
            'fill' => [
                'street' => 'Mlynské nivy 73',
                'postcode' => '821 05',
                'country' => 'Slovensko',
                'email' => 'info.slo@radiomaria.org',
                'phone' => '+421 919 233 529',
            ],
            'fix' => ['municipality_id' => [4209, 242]],
            'at' => [self::PLACEHOLDER, 48.1450603, 17.1550548, 'address'],
        ],
        1679 => [
            'name' => 'Prípravný tím KBS pre návštevu Svätého Otca Františka na Slovensku',
            'fill' => [
                'street' => 'Kapitulská 11',
                'postcode' => '814 99',
                'country' => 'Slovensko',
                'email' => 'kbs@kbs.sk',
                'phone' => '+421 2 59 20 65 01',
                'website' => 'https://www.kbs.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.1433120, 17.1052033, 'address'],
        ],
        1677 => [
            'name' => 'Farnosť sv.Jakuba',
            'fill' => [
                'street' => 'J. Vojtaššáka 1075',
                'postcode' => '029 56',
                'country' => 'Slovensko',
                'email' => 'zakamenne.fara@gmail.com',
                'phone' => '+421 43 559 23 13',
                'website' => 'https://rkczakamenne.sk',
            ],
            'at' => [self::PLACEHOLDER, 49.3880358, 19.2946054, 'municipality'],
        ],
        1676 => [
            'name' => 'Crescendo Slovensko',
            'fill' => [
                'street' => 'Ľudovíta Štúra 2045/9',
                'postcode' => '026 01',
                'country' => 'Slovensko',
            ],
            'at' => [self::PLACEHOLDER, 49.2149197, 19.3053142, 'address'],
        ],
        1672 => [
            'name' => 'AETÓS združenie gréckokatolíckej mládeže Košickej eparchie',
            'fill' => [
                'street' => 'Dominikánske námestie 2/A',
                'postcode' => '040 01',
                'country' => 'Slovensko',
                'email' => 'mladez@grkatke.sk',
                'website' => 'https://www.aetos.sk',
            ],
            'fix' => ['municipality_id' => [4209, 1565]],
            'at' => [self::PLACEHOLDER, 48.7205300, 21.2528161, 'address'],
        ],
        1670 => [
            'name' => 'Verejno-súkromné partnerstvo Stredný Gemer',
            'fill' => [
                'street' => 'Námestie republiky 52',
                'postcode' => '049 16',
                'country' => 'Slovensko',
                'email' => 'strednygemer@gmail.com',
                'phone' => '+421 910 910 477',
            ],
            'fix' => ['municipality_id' => [4209, 1324]],
            'at' => [self::PLACEHOLDER, 48.6312894, 20.2350251, 'address'],
        ],
        1668 => [
            'name' => 'školské sestry de Notre Dame',
            'fill' => [
                'street' => 'Beckov 53',
                'postcode' => '916 38',
                'country' => 'Slovensko',
                'email' => 'bckcharita2@stonline.sk',
                'phone' => '+421 32 7777 104',
                'website' => 'https://skolskesestrynd.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.7888217, 17.8971679, 'address'],
        ],
        1667 => [
            'name' => 'Fakulta humanitných vied Žilinskej univerzity',
            'fill' => [
                'street' => 'Univerzitná 8215/1',
                'postcode' => '010 26',
                'country' => 'Slovensko',
                'email' => 'kontakt@fhv.uniza.sk',
                'phone' => '+421 41 513 6101',
            ],
            'at' => [self::PLACEHOLDER, 49.2038443, 18.7557359, 'address'],
        ],
        1666 => [
            'name' => 'Duchovné centrum Majak',
            'fill' => [
                'street' => 'Špania Dolina 15',
                'postcode' => '974 01',
                'country' => 'Slovensko',
                'email' => 'kontakt.dcm@gmail.com',
                'phone' => '+421 905 746 805',
                'website' => 'https://dcmmajak.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.8082524, 19.1322623, 'address'],
        ],
        1663 => [
            'name' => 'Múzeum Spiša',
            'fill' => [
                'street' => 'Letná 50',
                'postcode' => '052 01',
                'country' => 'Slovensko',
                'email' => 'muzeumspisa@muzeumspisa.com',
                'phone' => '+421 53 442 37 57',
                'website' => 'https://www.muzeumspisa.com',
            ],
            'at' => [self::PLACEHOLDER, 48.9445899, 20.5683417, 'address'],
        ],
        1659 => [
            'name' => 'Dunajsko-nitriansky seniorát',
            'fill' => [
                'street' => 'Sládkovičova 12',
                'postcode' => '949 01',
                'country' => 'Slovensko',
                'email' => 'dns@ecav.sk',
                'phone' => '+421 918 828 150',
                'website' => 'https://www.ecav.sk',
            ],
            'fix' => ['municipality_id' => [4209, 2333]],
            'at' => [self::PLACEHOLDER, 48.3125670, 18.0912469, 'address'],
        ],
        1658 => [
            'name' => 'CZ ECAV Brezno',
            'fill' => [
                'street' => 'Námestie gen. M. R. Štefánika 26',
                'postcode' => '977 01',
                'country' => 'Slovensko',
                'email' => 'brezno@ecav.sk',
                'phone' => '+421 915 793 387',
                'website' => 'https://www.ecav.sk',
            ],
            'fix' => ['municipality_id' => [4209, 284]],
            'at' => [self::PLACEHOLDER, 48.8062646, 19.6433313, 'address'],
        ],
        1655 => [
            'name' => 'DKC Veritas',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        702 => [
            'name' => 'Biel',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        617 => [
            'name' => 'Tužina',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        365 => [
            'name' => 'Praha',
            'fill' => [
                'country' => 'Česko',
            ],
        ],
        226 => [
            'name' => 'Gorazdov',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        194 => [
            'name' => 'Vysoká nad Uhom',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        102 => [
            'name' => 'Univerzitný kostol Svätej Rodiny',
            'fill' => [
                'street' => 'Textilná',
                'postcode' => '034 01',
                'email' => 'fara.ruzomberok@gmail.com',
                'phone' => '+421 44 432 26 14',
                'website' => 'https://upac.sk',
            ],
        ],
        96 => [
            'name' => 'Hotel Hviezda (Dudince)',
            'fill' => [
                'street' => 'Okružná 123',
                'email' => 'recepcia@hviezda-dudince.sk',
                'phone' => '+421 45 558 32 31',
                'website' => 'https://www.hviezda-dudince.sk',
            ],
        ],
        95 => [
            'name' => 'Biskupský úrad Západného dištriktu ECAV (Zvolen)',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        90 => [
            'name' => 'HC MONACObet Banská Bystrica',
            'fill' => [
                'email' => 'sekretariat@hc05.sk',
            ],
        ],
        88 => [
            'name' => 'Duchovné centrum Lukov dvor (Nitra)',
            'fill' => [
                'country' => 'Slovensko',
            ],
        ],
        77 => [
            'name' => 'Domček, Hlavná 94',
            'fill' => [
                'email' => 'domcek@domcek.org',
                'phone' => '+421 911 912 598',
                'website' => 'https://www.domcek.org',
            ],
        ],
        76 => [
            'name' => 'Kostol Lasaletskej Panny Márie (Považská Bystrica)',
            'fill' => [
                'email' => 'rozkvet@dcza.sk',
                'phone' => '+421 42 432 68 71',
                'website' => 'https://saletinirozkvet.sk',
            ],
        ],
        60 => [
            'name' => 'Kláštor sv. Augustína (Košice)',
            'fill' => [
                'email' => 'augustiniani@gmail.com',
                'phone' => '+421 55 63 33 654',
                'website' => 'https://www.aug.sk',
            ],
        ],
        56 => [
            'name' => 'Európsky dom (Spišská Kapitula)',
            'fill' => [
                'postcode' => '053 04',
                'email' => 'feman@stonline.sk',
                'phone' => '+421 905 539 926',
                'website' => 'https://www.feman.sk',
            ],
        ],
        53 => [
            'name' => 'Bývalý kláštor redemptoristov (Kostolná-Záriečie)',
            'fill' => [
                'email' => 'cssrkostolna@gmail.com',
                'website' => 'https://eduhome.sk',
            ],
        ],
        18 => [
            'name' => 'Dom Xaver',
            'fill' => [
                'email' => 'info@xaver.sk',
                'phone' => '+421 903 256 532',
                'website' => 'https://www.xaver.sk',
            ],
        ],
        15 => [
            'name' => 'Športová hala (Rožňava)',
            'fill' => [
                'email' => 'tsmrv@roznava.sk',
                'phone' => '+421 58 7324 563',
                'website' => 'https://www.tsmroznava.sk',
            ],
        ],
        10 => [
            'name' => 'Prešov, Konštantínova 2',
            'fill' => [
                'email' => 'skola@gk2-po.sk',
                'phone' => '+421 51 772 57 37',
            ],
        ],
        8 => [
            'name' => 'Pútnické miesto Drieň (Vysoká)',
            'fill' => [
                'email' => 'vysoka@obecvysoka.sk',
                'phone' => '+421 45 699 31 37',
                'website' => 'https://www.obecvysoka.sk',
            ],
        ],
        2 => [
            'name' => 'Kaplnka Provinciálneho domu (Trnava-Tulipán)',
            'fill' => [
                'email' => 'sekretariat.zdenka@gmail.com',
                'phone' => '+421 33 553 6360',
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
