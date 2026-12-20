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
 * Doplnenie najnovších kanálov (2026, 2029 – 2032) a miest (1183 – 1196)
 * z 16. – 19. 12. 2026: kontakty, adresy, opravy obcí, presné GPS súradnice,
 * popisy a obrázky z assets/2027_01_25_images.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_25_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_25_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2026 => [
            'name' => 'Viktória Lisáková',
            'fix' => [
                'body' => [
                    '<p>Osobný kanál používateľa Viktória Liásková</p>',
                    '<p>Osobný kanál používateľky Viktória Lisáková.</p>',
                ],
            ],
        ],
        2029 => [
            'name' => 'EKG Prešov',
            'fill' => [
                'street' => 'Námestie legionárov 3',
                'postcode' => '080 01',
                'country' => 'Slovensko',
                'email' => 'skola@esspo.sk',
                'phone' => '+421 51 7721 401',
                'website' => 'https://www.esspo.sk',
            ],
            'fix' => [
                'municipality_id' => [3545, 2822],
            ],
            'at' => [self::PLACEHOLDER, 48.9924177, 21.2434717, 'address'],
        ],
        2030 => [
            'name' => 'SED Kšinná',
            'fill' => [
                'country' => 'Slovensko',
                'phone' => '+421 919 455 377',
            ],
            'fix' => [
                'municipality_id' => [4204, 1711],
                'body' => [
                    '<p>SED Kšinná — organizátor podujatí. Podujatia sú preberané z verejných zdrojov.</p>',
                    '<p>Stredisko evanjelickej diakonie (SED) Kšinná je zariadenie pre seniorov a špecializované zariadenie sociálnych služieb. Okrem starostlivosti o klientov organizuje komunitné, duchovné a benefičné kultúrne podujatia.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.8086548, 18.3529599, 'address'],
        ],
        2031 => [
            'name' => 'CBS Slovensko',
            'fill' => [
                'country' => 'Slovensko',
            ],
            'fix' => [
                'municipality_id' => [3272, 4064],
                'body' => [
                    '<p>CBS Slovensko — organizátor podujatí. Podujatia sú preberané z verejných zdrojov.</p>',
                    '<p>CBS Slovensko, o.z. (Community Bible Study — Komunitné štúdium Biblie) je občianske združenie zamerané na spoločné štúdium Biblie v malých skupinách, vzdelávacie konferencie a duchovné stretnutia po celom Slovensku.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 49.1851084, 18.2425706, 'address'],
        ],
        2032 => [
            'name' => 'MMpodujatia',
            'fill' => [
                'country' => 'Slovensko',
                'phone' => '+421 911 322 891',
            ],
            'fix' => [
                'body' => [
                    '<p>MMpodujatia — organizátor podujatí. Podujatia sú preberané z verejných zdrojov.</p>',
                    '<p>MMpodujatia organizuje spoločenské stretnutia, tanečné zábavy a zoznamovacie podujatia pre nezadaných v Trnave a okolí.</p>',
                ],
            ],
            'at' => [self::PLACEHOLDER, 48.3767652, 17.5858175, 'municipality'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1184 => [
            'name' => 'Biskupské gymnázium',
            'fill' => [
                'email' => 'bigy@bigy.cz',
                'phone' => '+420 543 429 125',
                'website' => 'https://www.bigy.cz',
            ],
            'fix' => [
                'street' => ['Rezkova', 'Barvičova 666/85'],
                'postcode' => ['503 00', '602 00'],
            ],
        ],
        1185 => [
            'name' => 'Salónik na prvom nástupišti',
            'fill' => [
                'street' => 'Predstaničné námestie 1',
                'postcode' => '811 04',
                'email' => 'info@slovakrail.sk',
                'phone' => '+421 24 48 58 188',
                'website' => 'https://www.slovakrail.sk',
                'body' => '<p>Salónik na prvom nástupišti sa nachádza v budove bratislavskej Hlavnej železničnej stanice na Predstaničnom námestí 1. Priestor príležitostne slúži na komorné stretnutia, duchovné rozhovory a podujatia pre cestujúcich i verejnosť.</p>',
            ],
            'at' => [48.1435026, 48.1587988, 17.1060217, 'address'],
        ],
        1186 => [
            'name' => 'Komunitný dom',
            'fill' => [
                'street' => 'Včelárska paseka 278',
                'postcode' => '900 50',
                'email' => 'komunitacenacolo@gmail.com',
                'phone' => '+421 2 4590 1009',
                'website' => 'https://www.cenacolo.sk',
                'body' => '<p>Komunitný dom sv. Cyrila a Metoda spoločenstva Komunita Cenacolo sa nachádza v lokalite Včelárska paseka pri obci Kráľová pri Senci. Komunita tu vedie dom života pre mladých ľudí a pravidelne pozýva verejnosť na živé jasličky a duchovné stretnutia.</p>',
            ],
            'at' => [self::PLACEHOLDER, 48.1991761, 17.5115601, 'address'],
        ],
        1187 => [
            'name' => 'Hotel Klar',
            'fill' => [
                'phone' => '+421 903 640 471',
            ],
        ],
        1188 => [
            'name' => 'Kultúrny dom',
            'fill' => [
                'street' => 'Poľanovce 7',
                'postcode' => '053 05',
                'email' => 'obu@polanovce.sk',
                'phone' => '+421 53 459 62 29',
            ],
        ],
        1189 => [
            'name' => 'kultúrny dom',
            'fill' => [
                'email' => 'info@bijacovce.sk',
            ],
        ],
        1190 => [
            'name' => 'Kultúrny dom',
            'fill' => [
                'street' => 'Gašparovec 107/8',
            ],
        ],
        1191 => [
            'name' => 'Železničná stanica Košice',
            'fill' => [
                'email' => 'info@stanicakosice.sk',
                'phone' => '+421 24 48 58 188',
            ],
        ],
        1192 => [
            'name' => 'Stredná odborná škola Hnúšťa, elokované pracovisko',
            'at' => [48.6812756, 48.6776693, 19.9408377, 'address'],
        ],
        1193 => [
            'name' => 'Kultúrny dom',
            'at' => [48.7667926, 48.7670182, 18.3441205, 'address'],
        ],
        1195 => [
            'name' => 'Kostol sv. Kríža',
            'fill' => [
                'email' => 'devin@fara.sk',
            ],
            'fix' => [
                'street' => ['922', 'Štítová 2'],
                'village_id' => [242, 244],
            ],
        ],
        1196 => [
            'name' => 'Kostol svätého Františka z Assisi (Karlova Ves)',
            'fix' => [
                'street' => ['5862', 'Námestie sv. Františka 4'],
                'postcode' => ['841 07', '841 04'],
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
            ? $model->merged_into_id === null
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
        if (! Schema::hasTable('files')) {
            return;
        }

        File::query()
            ->where('meta->source', self::SOURCE)
            ->get()
            ->each(fn (File $file) => $file->delete());
    }
};
