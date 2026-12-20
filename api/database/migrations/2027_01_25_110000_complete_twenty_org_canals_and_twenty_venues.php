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
 * Doplnenie ďalších 20 organizačných kanálov a 20 miest — kontakty, adresy,
 * opravy obcí/krajín, presné GPS súradnice a obrázky kanálov z assets/2027_01_25_batch2_images.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_25_batch2_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_25_batch2_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1988 => [
            'name' => 'sestry Najsv. Spasiteľa',
            'fill' => [
                'street' => 'Jakubovo námestie 5',
                'postcode' => '811 09',
                'country' => 'Slovensko',
                'phone' => '+421 2 212 91 470',
                'website' => 'https://www.spasitelky.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.1437473, 17.1201598, 'address'],
        ],
        1654 => [
            'name' => 'Katedra aplikovanej edukológie',
            'fill' => [
                'street' => 'Ulica biskupa Gojdiča 2',
                'postcode' => '080 01',
                'country' => 'Slovensko',
                'email' => 'gtfpu@unipo.sk',
                'phone' => '+421 51 772 51 66',
                'website' => 'https://www.unipo.sk/greckokatolicka-teologicka-fakulta',
            ],
            'at' => [self::PLACEHOLDER, 48.9932877, 21.2427890, 'address'],
        ],
        1653 => [
            'name' => 'Katedra žurnalistiky Filizofickej fakulty Katolíckej univerzity v Ružomberku',
            'fill' => [
                'street' => 'Hrabovská cesta 1B',
                'postcode' => '034 01',
                'country' => 'Slovensko',
                'email' => 'studijne.ff@ku.sk',
                'phone' => '+421 918 722 025',
                'website' => 'https://www.ff.ku.sk',
            ],
            'at' => [self::PLACEHOLDER, 49.0824185, 19.2795441, 'address'],
        ],
        1650 => [
            'name' => 'CZ ECAV Tornaľa',
            'fill' => [
                'street' => 'Kostolné námestie 1165/9',
                'postcode' => '982 01',
                'country' => 'Slovensko',
                'email' => 'tornala@ecav.sk',
                'phone' => '+421 949 710 233',
                'website' => 'https://tornala.ecav.sk',
            ],
            'fix' => [
                'municipality_id' => [4209, 3566],
            ],
            'at' => [self::PLACEHOLDER, 48.4197066, 20.3279244, 'address'],
        ],
        1647 => [
            'name' => 'Miesto prijatia pre rodiny Rodinkovo',
            'fill' => [
                'street' => 'Belušské Slatiny 1941',
                'postcode' => '018 61',
                'country' => 'Slovensko',
            ],
            'at' => [self::PLACEHOLDER, 49.0360873, 18.3420660, 'address'],
        ],
        1644 => [
            'name' => 'UPF Slovensko',
            'fill' => [
                'street' => '29. augusta 32A',
                'postcode' => '811 09',
                'country' => 'Slovensko',
                'email' => 'info@upf.sk',
                'phone' => '+421 903 468 086',
            ],
            'fix' => [
                'municipality_id' => [4209, 242],
            ],
            'at' => [self::PLACEHOLDER, 48.1492934, 17.1183693, 'address'],
        ],
        1641 => [
            'name' => 'Spoločenstvo evanjelickej mládeže',
            'fill' => [
                'street' => 'Zvonárska 23',
                'postcode' => '040 01',
                'country' => 'Slovensko',
                'phone' => '+421 55 622 00 96',
                'website' => 'https://sem.sk',
            ],
            'fix' => [
                'municipality_id' => [4209, 1565],
            ],
            'at' => [self::PLACEHOLDER, 48.7206594, 21.2608238, 'address'],
        ],
        1633 => [
            'name' => 'Komisia sociálnych vecí Komisia biskupských konferencií Európskej únie (COMECE)',
            'fill' => [
                'street' => 'Square de Meeûs 19/1',
                'postcode' => '1050',
                'country' => 'Belgicko',
                'email' => 'comece@comece.eu',
                'phone' => '+32 2 235 05 10',
                'website' => 'https://www.comece.eu',
            ],
            'fix' => [
                'municipality_id' => [4209, 4222],
            ],
            'at' => [self::PLACEHOLDER, 50.8390840, 4.3698311, 'address'],
        ],
        1632 => [
            'name' => 'Farnosť Trnavá Hora',
            'fill' => [
                'street' => 'Žiarska cesta 145/1',
                'postcode' => '966 11',
                'country' => 'Slovensko',
                'email' => 'trnava.hora@fara.sk',
                'phone' => '+421 905 908 171',
                'website' => 'https://farath.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.5877170, 18.9557580, 'address'],
        ],
        1631 => [
            'name' => 'Slovenské evanjelizačné stredisko',
            'fill' => [
                'street' => 'Legionárska 4',
                'postcode' => '811 07',
                'country' => 'Slovensko',
                'email' => 'evs@evs.sk',
                'phone' => '+421 911 798 800',
            ],
            'fix' => [
                'municipality_id' => [4194, 242],
            ],
            'at' => [self::PLACEHOLDER, 48.1562387, 17.1223869, 'address'],
        ],
        1623 => [
            'name' => 'Rooseveltova nemocnica',
            'fill' => [
                'street' => 'Nám. L. Svobodu 1',
                'postcode' => '975 17',
                'country' => 'Slovensko',
                'email' => 'podatelna@nspbb.sk',
                'phone' => '+421 48 441 1111',
                'website' => 'https://www.fnspfdr.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.7434497, 19.1173576, 'address'],
        ],
        1622 => [
            'name' => 'Združenie katolíckych vodkýň a skautov Európy na Slovensku',
            'fill' => [
                'street' => 'Langsfeldova 3363/14',
                'postcode' => '811 04',
                'country' => 'Slovensko',
                'email' => 'fse@fse.sk',
                'website' => 'https://skauti-europy.sk',
            ],
            'fix' => [
                'municipality_id' => [4209, 242],
            ],
            'at' => [self::PLACEHOLDER, 48.1616199, 17.0970539, 'address'],
        ],
        1621 => [
            'name' => 'Kúpele Nimnica, a.s',
            'fill' => [
                'street' => 'Nimnica 101',
                'postcode' => '020 71',
                'country' => 'Slovensko',
                'email' => 'rezervacie@kupelenimnica.sk',
                'phone' => '+421 42 4608 111',
                'website' => 'https://www.kupelenimnica.sk',
            ],
            'fix' => [
                'municipality_id' => [2790, 2332],
            ],
            'at' => [self::PLACEHOLDER, 49.1389873, 18.3546458, 'address'],
        ],
        1619 => [
            'name' => 'Spoločenstvo Klasy',
            'fill' => [
                'street' => 'Hurbanova 8',
                'postcode' => '974 01',
                'country' => 'Slovensko',
                'email' => 'klasy.bb@gmail.com',
                'website' => 'https://sites.google.com/view/klasyweb',
            ],
            'at' => [self::PLACEHOLDER, 48.7363232, 19.1351401, 'address'],
        ],
        1616 => [
            'name' => 'Dom modlitby Lorinčík',
            'fill' => [
                'street' => 'Karmelitánska 4',
                'postcode' => '040 11',
                'country' => 'Slovensko',
                'email' => 'dommodlitby.lorincik@gmail.com',
                'phone' => '+421 948 623 988',
                'website' => 'https://lorincik.bosikarmelitani.sk',
            ],
            'fix' => [
                'municipality_id' => [4209, 1573],
            ],
            'at' => [self::PLACEHOLDER, 48.6935747, 21.1930301, 'address'],
        ],
        1614 => [
            'name' => 'Františkáni z Trstenej',
            'fill' => [
                'street' => 'Nám. gen. M. R. Štefánika 28',
                'postcode' => '028 01',
                'country' => 'Slovensko',
                'email' => 'klastorts@frantiskani.sk',
                'phone' => '+421 43 532 1440',
                'website' => 'https://frantiskani.sk',
            ],
            'at' => [self::PLACEHOLDER, 49.3592089, 19.6086088, 'municipality'],
        ],
        1611 => [
            'name' => 'Arcidiecézny synodálny tím Bratislavskej arcidiecézy',
            'fill' => [
                'street' => 'Špitálska 7',
                'postcode' => '814 92',
                'country' => 'Slovensko',
                'email' => 'podatelna@abuba.sk',
                'phone' => '+421 2 572 006 11',
                'website' => 'https://www.abuba.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.1455898, 17.1132962, 'address'],
        ],
        1610 => [
            'name' => 'Cirkevné gymnázium Štefana Mišíka',
            'fill' => [
                'street' => 'Radničné námestie 271/8',
                'postcode' => '052 01',
                'country' => 'Slovensko',
                'email' => 'gym.misika@gmail.com',
                'phone' => '+421 915 930 494',
                'website' => 'https://www.gymmisika.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.9442959, 20.5663537, 'address'],
        ],
        1605 => [
            'name' => 'Arcidiecézne centrum mládeže',
            'fill' => [
                'street' => 'Alstrova 171',
                'postcode' => '831 06',
                'country' => 'Slovensko',
                'email' => 'acm@mladezba.sk',
                'phone' => '+421 903 982 638',
                'website' => 'https://www.mladezba.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.2128793, 17.1490479, 'address'],
        ],
        1597 => [
            'name' => 'Ústredie Slovenského skautingu',
            'fill' => [
                'street' => 'Mokrohájska cesta 6',
                'postcode' => '841 04',
                'country' => 'Slovensko',
                'email' => 'ustredie@skauting.sk',
                'phone' => '+421 2 446 40 154',
                'website' => 'https://www.skauting.sk',
            ],
            'fix' => [
                'municipality_id' => [4209, 242],
            ],
            'at' => [self::PLACEHOLDER, 48.1751285, 17.0694284, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1182 => [
            'name' => 'Galérii Bibliotéka Štátnej vedeckej knižnice',
            'fill' => [
                'postcode' => '081 89',
                'email' => 'sst@svkpo.sk',
                'phone' => '+421 51 2451 115',
                'website' => 'https://www.svkpo.sk',
            ],
            'at' => [48.9959425, 48.9988003, 21.2389340, 'address'],
        ],
        1147 => [
            'name' => 'Adventné mestečko na Svätoplukovom námestí',
            'fill' => [
                'email' => 'info@nitra.sk',
                'phone' => '+421 37 6502 111',
                'website' => 'https://www.nitra.sk',
            ],
        ],
        1145 => [
            'name' => 'Františkánske námestie (Bratislava)',
            'fill' => [
                'website' => 'https://www.visitbratislava.com',
            ],
        ],
        1125 => [
            'name' => 'Primaciálne námestie',
            'fill' => [
                'website' => 'https://www.visitbratislava.com',
            ],
        ],
        1086 => [
            'name' => 'Vrbovce',
            'fill' => [
                'email' => 'vrbovce.urad@vrbovce.sk',
                'phone' => '+421 34 62 83229',
            ],
            'fix' => [
                'street' => ['1180', 'Vrbovce 42'],
            ],
        ],
        1066 => [
            'name' => 'Kostol Svätej rodiny',
            'fill' => [
                'email' => 'dolny.ohaj@nrb.sk',
                'phone' => '+421 35 65 821 22',
            ],
        ],
        1054 => [
            'name' => 'Živčáková, Turzovka',
            'fill' => [
                'street' => 'Nižná Korňa 972',
                'email' => 'zivcakova@dcza.sk',
                'phone' => '+421 911 551 028',
            ],
        ],
        1050 => [
            'name' => 'Bazilika sv. Petra',
            'fill' => [
                'email' => 'booking@basilicasanpietro.va',
                'phone' => '+39 06 6982',
                'website' => 'https://www.basilicasanpietro.va',
            ],
        ],
        1037 => [
            'name' => 'Kostol Svätej rodiny (Petržalka)',
            'fill' => [
                'email' => 'svatarodina@gmail.com',
                'phone' => '+421 2 6381 16 95',
            ],
        ],
        1035 => [
            'name' => 'Kostol Všetkých svätých',
            'fill' => [
                'street' => 'Ludrová 2226',
                'email' => 'sekretariat@liptovskemuzeum.sk',
                'phone' => '+421 44 432 24 68',
                'website' => 'https://www.liptovskemuzeum.sk/expozicia/ludrova',
            ],
        ],
        1034 => [
            'name' => 'Právnická a administratívna fakulta Jagelovskej univerzity (Krakov)',
            'fill' => [
                'email' => 'wpia@uj.edu.pl',
                'phone' => '+48 12 663 11 65',
                'website' => 'https://www.wpia.uj.edu.pl',
            ],
        ],
        1033 => [
            'name' => 'Kultúrny dom Borovce',
            'fill' => [
                'street' => 'Borovce 168',
                'email' => 'info@borovce.sk',
                'phone' => '+421 33 77 961 81',
                'website' => 'https://www.borovce.sk',
            ],
            'at' => [48.5741822, 48.5764969, 17.7458404, 'address'],
        ],
        1030 => [
            'name' => 'Rotunda Spiegelsaal (Trnava)',
            'fill' => [
                'email' => 'spiegelsaaltt@gmail.com',
                'phone' => '+421 908 321 299',
                'website' => 'https://www.spiegelsaal.sk',
            ],
        ],
        1027 => [
            'name' => 'Kostol sv. Kataríny Alexandrijskej',
            'fill' => [
                'street' => 'Námestie sv. Kataríny 1A',
                'email' => 'faralozorno@gmail.com',
                'phone' => '+421 2 6596 8479',
                'website' => 'https://lozorno.fara.sk',
            ],
        ],
        1024 => [
            'name' => 'Spolok svätého Vojtecha',
            'fill' => [
                'email' => 'ssv@ssv.sk',
                'phone' => '+421 33 590 77 11',
            ],
        ],
        1020 => [
            'name' => 'Symbolický cintorín v Malej Fatre (Vrátna)',
            'fill' => [
                'website' => 'https://www.terchova.sk',
            ],
        ],
        1019 => [
            'name' => 'Aula Kňazského seminára sv. Gorazda',
            'fill' => [
                'email' => 'rektorat@ksnr.sk',
                'phone' => '+421 37 772 17 58',
            ],
            'fix' => [
                'street' => ['Dlhá', 'Samova 14'],
            ],
        ],
        1018 => [
            'name' => 'Kláštor sestier uršulínok',
            'fill' => [
                'postcode' => '040 01',
                'email' => 'ursulinky.ke@gmail.com',
                'phone' => '+421 55 622 36 32',
                'website' => 'https://www.ursulinky.sk',
            ],
            'fix' => [
                'street' => ['Mäsiarska', 'Mäsiarska 25'],
            ],
        ],
        1016 => [
            'name' => 'Auditorium Conciliazione',
            'fill' => [
                'email' => 'info@auditoriumconciliazione.it',
                'phone' => '+39 06 684391',
                'website' => 'https://auditoriumconciliazione.it',
            ],
            'fix' => [
                'street' => ['Via della Conciliazione', 'Via della Conciliazione 4'],
            ],
        ],
        1014 => [
            'name' => 'Aula 1 Gréckokatolíckej teologickej fakulty PU',
            'fill' => [
                'email' => 'gtfpu@unipo.sk',
                'phone' => '+421 51 772 51 66',
                'website' => 'https://www.unipo.sk/greckokatolicka-teologicka-fakulta',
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
