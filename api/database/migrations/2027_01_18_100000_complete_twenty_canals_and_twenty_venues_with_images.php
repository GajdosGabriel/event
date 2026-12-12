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
 * Doplnenie ďalších 20 kanálov a 20 miest (12. 12. 2026) — kontakty, adresy,
 * presné súradnice, chýbajúce popisy a obrázky z assets/2027_01_18_images.
 *
 * Údaj sa dopĺňa len do prázdneho poľa (alebo pri zhode pôvodnej hodnoty),
 * súradnice sa neprepíšu, ak boli zadané ručne.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_18_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_18_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2017 => [
            'name' => 'OZ KRÉDO Diakovce a ECAV Diakovce',
            'at' => [48.1337877, 48.1318617, 17.8490360, 'address'],
        ],
        2010 => [
            'name' => 'CZ ECAV Soľ',
        ],
        1970 => [
            'name' => 'Myjavský seniorát ECAV',
        ],
        1950 => [
            'name' => 'Emanuel',
            'at' => [48.8143498, 48.8101162, 22.0275785, 'address'],
        ],
        1949 => [
            'name' => 'Univerzitné pastoračné centrum sv. Stanislava Kostku',
            'fill' => [
                'phone' => '+421 948 130 821',
            ],
        ],
        1920 => [
            'name' => 'Chrámový spevácky zbor Cantica Sacra Tyrnaviae',
            'at' => [self::PLACEHOLDER, 48.3781907, 17.5848642, 'address'],
        ],
        1919 => [
            'name' => 'Nadácia rodiny Ulmových SOAR',
            'at' => [self::PLACEHOLDER, 50.0223486, 22.3133266, 'address'],
        ],
        1900 => [
            'name' => 'Inštitút Ladislava Hanusa',
        ],
        1893 => [
            'name' => 'Diecézny synodálny tím Spišskej diecézy',
            'at' => [self::PLACEHOLDER, 49.0005819, 20.7412924, 'address'],
        ],
        1884 => [
            'name' => 'Donacia.sk',
            'fill' => [
                'phone' => '+421 952 352 966',
            ],
        ],
        1878 => [
            'name' => 'Združenie Chemin Neuf',
            'at' => [self::PLACEHOLDER, 49.0024986, 21.2738525, 'address'],
        ],
        1874 => [
            'name' => 'Farnosť Belá',
        ],
        1870 => [
            'name' => 'Združenie obcí Termál',
            'fix' => ['municipality_id' => [4209, 2687]],
            'at' => [self::PLACEHOLDER, 48.1045464, 18.3439459, 'address'],
        ],
        1864 => [
            'name' => 'evanjelická, reformovaná a metodistická cirkev a rímskokatolícka diecéza v Graz-Seckau',
        ],
        1862 => [
            'name' => 'Nadácia Antona Srholca António',
        ],
        1859 => [
            'name' => 'Misijné centrum Prameň',
            'fix' => ['municipality_id' => [3272, 2646]],
            'at' => [self::PLACEHOLDER, 48.3916931, 17.3305012, 'address'],
        ],
        1848 => [
            'name' => 'Nezisková organizácia Rádu premonštrátov – Opátstva Jasov',
            'fix' => ['municipality_id' => [4209, 1304]],
        ],
        1841 => [
            'name' => 'CZ ECAV Hanušovce nad Topľou',
            'fill' => [
                'street' => 'Kláštorná 64/16',
                'postcode' => '094 31',
                'website' => 'https://hanusovce.ecav.sk',
                'email' => 'hanusovce@ecav.sk',
                'phone' => '+421 57 445 22 44',
            ],
            'at' => [self::PLACEHOLDER, 49.0287364, 21.5008215, 'address'],
        ],
        1840 => [
            'name' => 'CZ ECAV Svätý Jur',
            'fill' => [
                'street' => 'Prostredná 88/37',
                'postcode' => '900 21',
                'website' => 'https://www.svatyjur.ecav.sk',
                'email' => 'svatyjur@ecav.sk',
                'phone' => '+421 918 828 160',
            ],
            'at' => [self::PLACEHOLDER, 48.2543968, 17.2114851, 'address'],
        ],
        1839 => [
            'name' => 'Gréckokatolícke mládežnícke pastoračné centrum',
            'fill' => [
                'street' => 'Hlavná 4A',
                'postcode' => '080 01',
                'website' => 'https://www.grkatpo.sk',
                'email' => 'gmpc@grkatpo.sk',
                'phone' => '+421 910 842 394',
            ],
            'at' => [self::PLACEHOLDER, 48.9941294, 21.2438099, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1179 => [
            'name' => 'Evanjelický zbor',
            'fill' => [
                'website' => 'https://www.rezbb.sk',
                'email' => 'fara@rezbb.sk',
                'phone' => '+421 48 423 20 70',
                'body' => '<p>Evanjelický a. v. zborový dom a kostol na Sládkovičovej ulici v banskobystrickej mestskej časti Radvaň slúžia na bohoslužby, zborové stretnutia, prednášky a kultúrne podujatia.</p>',
            ],
        ],
        1178 => [
            'name' => 'Zariadenie REKREA Škutovky pri Liptovskej Osade',
            'at' => [48.9517015, 48.9611649, 19.2615279, 'address'],
        ],
        1176 => [
            'name' => 'Centrum voľného času v Modre',
            'at' => [48.3542571, 48.3342337, 17.3111557, 'address'],
        ],
        1168 => [
            'name' => 'Diakovce 958',
            'fill' => [
                'website' => 'https://diakovce.ecav.sk',
                'email' => 'diakovce@ecav.sk',
                'phone' => '+421 31 771 20 29',
            ],
            'at' => [48.1337877, 48.1348185, 17.8361852, 'address'],
        ],
        1160 => [
            'name' => 'Sála kultúrneho domu',
        ],
        1139 => [
            'name' => 'Duchovné centrum sv. Norberta',
        ],
        1127 => [
            'name' => 'Kostol sv. Michala archanjela (Nitrica)',
        ],
        1122 => [
            'name' => 'Kultúrny dom (Stredné Plachtince)',
        ],
        1098 => [
            'name' => 'Dom blahoslavenej Emílie (Trebišov)',
        ],
        1089 => [
            'name' => 'Sála obecného úradu (Mníšek nad Hnilcom)',
        ],
        1088 => [
            'name' => 'Evanjelický kostol (Poltár)',
            'fill' => [
                'email' => 'poltar@ecav.sk',
                'phone' => '+421 911 786 411',
            ],
        ],
        1085 => [
            'name' => 'Evanjelický kostol (Rožňava)',
            'fill' => [
                'website' => 'https://www.ecav-rv.sk',
                'email' => 'roznava@ecav.sk',
                'phone' => '+421 58 732 50 66',
            ],
        ],
        1083 => [
            'name' => 'Evanjelický kostol (Košice)',
            'fill' => [
                'email' => 'kosice@ecav.sk',
                'phone' => '+421 55 622 02 47',
            ],
        ],
        1082 => [
            'name' => 'Bratislava – mestská časť Dúbravka',
            'fill' => [
                'email' => 'info@dubravka.sk',
                'phone' => '+421 2 6920 2501',
            ],
        ],
        1080 => [
            'name' => 'Evanjelický chrám Boží (Turá Lúka)',
            'fill' => [
                'website' => 'https://ecavturaluka.wixsite.com/turaluka',
                'email' => 'turaluka@ecav.sk',
                'phone' => '+421 907 527 333',
            ],
        ],
        1077 => [
            'name' => 'Dvorana Evanjelického kolégia',
            'fill' => [
                'website' => 'https://patmos.sk',
                'email' => 'ev.fara@patmos.sk',
                'phone' => '+421 51 772 59 25',
            ],
        ],
        1070 => [
            'name' => 'Salónik reštaurácie U Kormidla (Brno)',
            'fill' => [
                'website' => 'https://www.ukormidla.cz',
                'email' => 'info@ukormidla.cz',
                'phone' => '+420 541 245 812',
            ],
        ],
        1065 => [
            'name' => 'Farská záhrada (Bratislava-Prievoz)',
            'fill' => [
                'website' => 'https://fara-ba-prievoz.sk',
                'email' => 'rkfu@vdp.sk',
                'phone' => '+421 2 4341 5158',
            ],
        ],
        1044 => [
            'name' => 'Záhorské osvetové stredisko (Senica)',
            'fill' => [
                'website' => 'https://www.osveta-senica.sk',
                'email' => 'zos@zupa-tt.sk',
                'phone' => '+421 34 651 3740',
            ],
        ],
        1043 => [
            'name' => 'Pápežský slovenský ústav svätých Cyrila a Metoda',
            'fill' => [
                'website' => 'https://kolegiumrim.sk',
                'email' => 'info@kolegiumrim.sk',
                'phone' => '+39 06 3031 0778',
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
