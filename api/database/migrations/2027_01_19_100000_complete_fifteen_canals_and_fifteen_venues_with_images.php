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
 * Doplnenie ďalších 15 kanálov a 15 miest (14. 12. 2026) — kontakty, adresy,
 * opravy obcí, presné súradnice a obrázky z assets/2027_01_19_images.
 *
 * Údaj sa dopĺňa len do prázdneho poľa (alebo pri zhode pôvodnej hodnoty),
 * súradnice sa neprepíšu, ak boli zadané ručne.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_19_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_19_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1958 => [
            'name' => 'SCENE OZ Bratislava',
        ],
        1954 => [
            'name' => 'Iniciatíva na podporu cností vo verejnom živote',
        ],
        1947 => [
            'name' => 'Chválové spoločenstvo',
            'fill' => [
                'street' => 'Farské námestie 4',
                'postcode' => '903 01',
                'website' => 'https://www.farasenec.sk',
                'email' => 'senec@ba.ecclesia.sk',
                'phone' => '+421 2 4592 3377',
            ],
            'at' => [48.2345524, 48.2205551, 17.3935821, 'address'],
        ],
        1921 => [
            'name' => 'Konferencia sekulárnych inštitútov Slovenska',
        ],
        1909 => [
            'name' => 'Centrum pastorácie Rómov Lačho pastiris',
        ],
        1895 => [
            'name' => 'S klub',
        ],
        1886 => [
            'name' => 'Katolícke spoločenstvá Zlatomoraveckého dekanátu',
        ],
        1879 => [
            'name' => 'Farnosť Butkov a cementáreň Ladce',
            'fill' => [
                'phone' => '+421 910 911 002',
            ],
            'fix' => ['municipality_id' => [4209, 1769]],
            'at' => [self::PLACEHOLDER, 49.0359979, 18.2879527, 'address'],
        ],
        1854 => [
            'name' => 'Ekumenické kresťanské spoločenstvo mesta Prešov',
        ],
        1850 => [
            'name' => 'Linka Valentín',
            'at' => [self::PLACEHOLDER, 48.7228715, 21.2518296, 'address'],
        ],
        1843 => [
            'name' => 'ECAV Turany',
            'fill' => [
                'website' => 'https://www.ecav.sk',
            ],
        ],
        1833 => [
            'name' => 'Farnosť Dobrého pastiera Žilina - Solinky',
            'fill' => [
                'street' => 'Smreková 8097/39',
                'postcode' => '010 07',
                'website' => 'https://solinky.farnost.org',
                'email' => 'zilina.solinky@dcza.sk',
                'phone' => '+421 903 982 777',
            ],
            'at' => [self::PLACEHOLDER, 49.1990117, 18.7378497, 'address'],
        ],
        1830 => [
            'name' => 'CZ ECAV Stará Turá',
            'at' => [self::PLACEHOLDER, 48.7760196, 17.6928616, 'address'],
        ],
        1819 => [
            'name' => 'Františkánsky kláštor',
            'fill' => [
                'street' => 'Františkánska 1',
                'postcode' => '917 01',
                'email' => 'klastortt@frantiskani.sk',
                'phone' => '+421 911 293 502',
            ],
            'at' => [self::PLACEHOLDER, 48.3771347, 17.5834414, 'address'],
        ],
        1800 => [
            'name' => 'Kancelária Biskupského úradu v Banskej Bystrici',
            'fill' => [
                'street' => 'Námestie SNP 19',
                'postcode' => '975 90',
                'website' => 'https://www.bbdieceza.sk',
                'email' => 'sekretariat.bb@rcc.sk',
                'phone' => '+421 48 472 08 00',
            ],
            'at' => [self::PLACEHOLDER, 48.7359372, 19.1447913, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1181 => [
            'name' => 'Katedrála sv. Alžbety',
            'fill' => [
                'website' => 'https://domsvalzbety.sk',
                'email' => 'domsvalzbety@gmail.com',
                'phone' => '+421 55 622 15 55',
            ],
        ],
        1172 => [
            'name' => 'Heydukova ul. 10 (blok C)',
        ],
        1090 => [
            'name' => 'Leškov kultúrny dom',
        ],
        1087 => [
            'name' => 'Rímskokatolícka fara (Poltár)',
        ],
        1074 => [
            'name' => 'Športová hala Dukla (Banská Bystrica)',
        ],
        1063 => [
            'name' => 'Chrám Kráľovnej pokoja (Prešov)',
        ],
        1061 => [
            'name' => 'Aula Pázmaneum Trnavskej univerzity',
        ],
        1059 => [
            'name' => 'Knižnica Juraja Fándlyho v Trnave',
        ],
        1056 => [
            'name' => 'Dom charity sv. Vincenta de Paul (Kokava nad Rimavicou)',
        ],
        1055 => [
            'name' => 'Pútnický dom Zdenky Schelingovej',
            'at' => [48.1290319, 48.1272137, 17.2068982, 'address'],
        ],
        1053 => [
            'name' => 'Univerzitné pastoračné centrum sv. Jozefa Freinademetza',
        ],
        1047 => [
            'name' => 'Kongresová sála Mestského divadla v Levoči',
        ],
        1046 => [
            'name' => 'Gréckokatolícka farnosť',
            'fill' => [
                'website' => 'https://www.grkatpd.sk',
                'email' => 'prievidza@grkatba.sk',
                'phone' => '+421 903 305 298',
            ],
        ],
        1039 => [
            'name' => 'Knižnica slovenskej štátnosti Matice slovenskej',
            'fill' => [
                'email' => 'badatelna@matica.sk',
                'phone' => '+421 918 904 967',
            ],
        ],
        1038 => [
            'name' => 'Kostol sv. Ondreja apoštola (Bolešov)',
            'fill' => [
                'email' => 'farskyurad@farnostbolesov.sk',
                'phone' => '+421 915 305 547',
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
