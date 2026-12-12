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
 * Ďalšia vlna doplnenia profilov kanálov a miest (12. 12. 2026) — 18 kanálov
 * a 19 miest bez kontaktov, adries, súradníc alebo obrázkov.
 *
 * Údaj sa dopĺňa len do prázdneho poľa (alebo pri zhode pôvodného placeholderu),
 * súradnice sa menia len zo stredovej šírky a nikdy nie ručne zadané.
 * Obrázky sú v assets/2027_01_14_images.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_14_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_14_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2018 => [
            'name' => 'CZ ECAV Mengusovce',
            'fill' => ['phone' => '+421 52 775 4017'],
        ],
        2003 => [
            'name' => 'Premonštrátska rehoľa',
            'fill' => [
                'street' => 'Podzámok 166/28',
                'postcode' => '044 23',
                'website' => 'https://www.opatstvojasov.sk',
                'email' => 'info@opatstvojasov.sk',
                'phone' => '+421 910 649 345',
            ],
            'fix' => ['municipality_id' => [4209, 1304]],
            'at' => [self::PLACEHOLDER, 48.6823377, 20.9671970, 'address'],
        ],
        1992 => [
            'name' => 'Synodálny tím Nitrianskej diecézy',
            'fill' => ['phone' => '+421 37 772 17 47'],
        ],
        1989 => [
            'name' => 'Alžbeta Eppingerová',
            'fill' => [
                'street' => 'Jakubovo námestie 5',
                'postcode' => '811 09',
                'website' => 'https://www.spasitelky.sk',
                'phone' => '+421 2 212 91 470',
            ],
            'fix' => [
                'municipality_id' => [4209, 242],
                'body' => [
                    '<p>Osobný kanál používateľa Alžbeta Eppingerová</p>',
                    '<p>Blahoslavená Alžbeta Eppingerová (Matka Alfonsa Mária) je zakladateľka Kongregácie sestier Najsvätejšieho Spasiteľa, ktorá na Slovensku pôsobí v duchovnej, sociálnej a zdravotnej službe.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.1437473, 17.1201598, 'address'],
        ],
        1949 => [
            'name' => 'Univerzitné pastoračné centrum sv. Stanislava Kostku',
            'fill' => ['email' => 'upece.tt@gmail.com'],
        ],
        1945 => [
            'name' => 'Rodina sv. Šarbela',
            'fill' => ['phone' => '+420 604 406 923'],
        ],
        1940 => [
            'name' => 'Nadácia Slovakia Christiana',
            'fill' => ['phone' => '+421 2 222 000 63'],
        ],
        1937 => [
            'name' => 'Záhorské osvetové stredisko',
            'fill' => [
                'website' => 'https://osveta-senica.sk',
                'email' => 'zos@zupa-tt.sk',
                'phone' => '+421 34 651 3740',
            ],
        ],
        1934 => [
            'name' => 'OZ LEVADA',
            'fill' => [
                'street' => 'Tulská 5275/47',
                'postcode' => '974 04',
            ],
            'at' => [self::PLACEHOLDER, 48.7290219, 19.1136166, 'address'],
        ],
        1933 => [
            'name' => 'Bratislava Mozart Festival',
            'fill' => [
                'street' => 'Gašparíkova 3',
                'postcode' => '831 01',
                'email' => 'bamozartfestival@gmail.com',
            ],
            'at' => [48.1435026, 48.1654702, 17.1633985, 'address'],
        ],
        1928 => [
            'name' => 'Filozofická fakulta Katolíckej univerzity v Ružomberku',
            'fill' => [
                'email' => 'studijne.ff@ku.sk',
                'phone' => '+421 918 722 025',
            ],
        ],
        1924 => [
            'name' => 'Holy Cross Family Ministries',
            'fill' => [
                'email' => 'missionadvancement@hcfm.org',
                'phone' => '+1 508 238 4095',
            ],
        ],
        1909 => [
            'name' => 'Centrum pastorácie Rómov Lačho pastiris',
            'fill' => [
                'street' => 'Slovenského raja 26',
                'postcode' => '053 13',
                'website' => 'https://cpr.kapitula.sk',
                'email' => 'cpr@kapitula.sk',
                'phone' => '+421 911 140 887',
            ],
            'fix' => ['municipality_id' => [3201, 1826]],
            'at' => [self::PLACEHOLDER, 48.9809298, 20.4683866, 'address'],
        ],
        1900 => [
            'name' => 'Inštitút Ladislava Hanusa',
            'fill' => [
                'street' => 'Škarniclova 750/2',
                'postcode' => '811 01',
                'email' => 'ilh@slh.sk',
                'phone' => '+421 944 044 822',
            ],
            'fix' => ['municipality_id' => [1565, 242]],
            'at' => [self::PLACEHOLDER, 48.1451536, 17.1003523, 'address'],
        ],
        1897 => [
            'name' => 'Diecézne sanktuárium v Obišovciach',
            'fill' => [
                'street' => 'Obišovce 159',
                'postcode' => '044 81',
                'website' => 'https://www.farnostobisovce.sk',
                'email' => 'ruzencova@farnostobisovce.sk',
                'phone' => '+421 910 827 838',
            ],
            'at' => [self::PLACEHOLDER, 48.8612293, 21.2418827, 'address'],
        ],
        1895 => [
            'name' => 'S klub',
            'fill' => [
                'website' => 'https://svoradov.abuba.sk',
                'phone' => '+421 910 842 917',
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1169 => [
            'name' => 'Evanjelický a. v. kostol',
            'fill' => [
                'website' => 'https://www.ecav.sk/vychodny-distrikt/tatransky-seniorat/mengusovce',
                'email' => 'mengusovce@ecav.sk',
                'phone' => '+421 52 775 4017',
            ],
        ],
        1167 => [
            'name' => 'Evanjelický a. v. kostol',
            'fill' => [
                'email' => 'revuca@ecav.sk',
                'phone' => '+421 58 442 18 62',
            ],
        ],
        1163 => [
            'name' => 'Mincovňa',
            'fill' => ['phone' => '+421 45 678 78 65'],
        ],
        1162 => [
            'name' => 'Evanjelický kostol',
            'fill' => ['phone' => '+421 47 562 18 67'],
        ],
        1161 => [
            'name' => 'Evanjelický kostol (Košice)',
            'fill' => [
                'email' => 'kosice@ecav.sk',
                'phone' => '+421 55 622 02 47',
            ],
        ],
        1159 => [
            'name' => 'Evanjelický kostol',
            'fill' => ['phone' => '+421 31 785 22 08'],
        ],
        1134 => [
            'name' => 'Evanjelický kostol (Pribylina)',
            'fill' => [
                'email' => 'pribylina@ecav.sk',
                'phone' => '+421 44 529 32 30',
            ],
        ],
        1126 => [
            'name' => 'Kostol Povýšenia Svätého Kríža (Podunajské Biskupice)',
            'fill' => [
                'website' => 'https://new.farapb.sk',
                'email' => 'biskupice@ba.ecclesia.sk',
                'phone' => '+421 2 4524 8671',
            ],
        ],
        1123 => [
            'name' => 'Kostol sv. Františka z Assisi (Detva)',
            'fill' => [
                'email' => 'detva@fara.sk',
                'phone' => '+421 45 545 52 43',
            ],
        ],
        1115 => [
            'name' => 'Kláštor sestier Božského Vykupiteľa (Spišská Nová Ves)',
            'fill' => [
                'website' => 'https://www.sdr.sk',
                'email' => 'sdr.provincia@rehole.sk',
                'phone' => '+421 53 441 19 34',
            ],
        ],
        1112 => [
            'name' => 'Evanjelický kostol (Veľký Krtíš)',
            'fill' => [
                'website' => 'https://www.velkykrtis.ecav.sk',
                'email' => 'velkykrtis@ecav.sk',
                'phone' => '+421 47 483 01 62',
            ],
        ],
        1111 => [
            'name' => 'Evanjelický kostol (Sučany)',
            'fill' => [
                'website' => 'https://www.ecavsu.sk',
                'email' => 'ecavsu@gmail.com',
                'phone' => '+421 43 429 31 36',
            ],
        ],
        1110 => [
            'name' => 'Evanjelický kostol (Senica)',
            'fill' => [
                'email' => 'senica@ecav.sk',
                'phone' => '+421 34 651 26 83',
            ],
        ],
        1109 => [
            'name' => 'Kultúrny dom (Istebné)',
            'fill' => ['street' => 'Istebné 142'],
        ],
        1103 => [
            'name' => 'Katedrála Panny Márie – Frauenkirche (Mníchov)',
            'fill' => [
                'website' => 'https://www.muenchner-dom.de',
                'email' => 'dompfarramt@muenchner-dom.de',
                'phone' => '+49 89 2900820',
            ],
        ],
        1102 => [
            'name' => 'Pastoračné centrum Marianum (Nové Zámky)',
            'fill' => [
                'website' => 'https://novezamky.fara.sk',
                'email' => 'fara.novezamky@gmail.com',
                'phone' => '+421 909 250 253',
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
