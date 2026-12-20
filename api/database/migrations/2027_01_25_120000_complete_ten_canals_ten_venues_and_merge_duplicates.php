<?php

use App\Enums\FileType;
use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\File;
use App\Models\Venue;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;

/**
 * Zlúčenie dvoch zistených duplicitných kanálov (1596 -> 203, 1587 -> 962)
 * a doplnenie ďalších 10 organizačných kanálov a 10 miest — kontakty, adresy,
 * opravy obcí/krajín, presné GPS súradnice a obrázky z assets/2027_01_25_batch3_images.
 */
return new class extends Migration
{
    private const SOURCE = 'migration:2027_01_25_batch3_image';

    private const DIRECTORY = __DIR__.'/assets/2027_01_25_batch3_images';

    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, int> */
    private const MERGE_CANALS = [
        1596 => 203,
        1587 => 962,
    ];

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1607 => [
            'name' => 'Kongregácia pre inštitúty zasväteného života a spoločnosti apoštolského života',
            'fill' => [
                'street' => 'Piazza Pio XII, 3',
                'postcode' => '00193',
                'country' => 'Taliansko',
                'email' => 'segretario@vitaconsacrata.va',
                'phone' => '+39 06 69892511',
                'website' => 'https://www.vitaconsacrata.va',
            ],
            'fix' => [
                'municipality_id' => [4209, 4210],
            ],
            'at' => [self::PLACEHOLDER, 41.9026445, 12.4588204, 'address'],
        ],
        1601 => [
            'name' => 'Kongregácia misionárov najsätejšieho srdca Ježišovho',
            'fill' => [
                'street' => 'Lukov dvor 2',
                'postcode' => '949 01',
                'country' => 'Slovensko',
                'email' => 'superior@misionari.sk',
                'phone' => '+421 951 935 005',
                'website' => 'https://www.misionari.sk',
            ],
            'fix' => [
                'municipality_id' => [4209, 2333],
            ],
            'at' => [self::PLACEHOLDER, 48.2919424, 18.0357490, 'address'],
        ],
        1599 => [
            'name' => 'Dekanát Teologickej fakulty',
            'fill' => [
                'street' => 'Hlavná 89',
                'postcode' => '041 21',
                'country' => 'Slovensko',
                'email' => 'sekretariat.tf@ku.sk',
                'phone' => '+421 55 6836 111',
                'website' => 'https://www.tf.ku.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.7243096, 21.2570178, 'address'],
        ],
        1598 => [
            'name' => 'Rímskokatolícka farosť Ladice',
            'fill' => [
                'street' => 'Ladice 204',
                'postcode' => '951 77',
                'country' => 'Slovensko',
                'email' => 'ladice@nrb.sk',
                'phone' => '+421 37 631 71 29',
                'website' => 'https://www.biskupstvo-nitra.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.3977230, 18.2619029, 'address'],
        ],
        1590 => [
            'name' => 'Spoločenstvo sv. Zdislavy',
            'fill' => [
                'street' => 'Novozámocká 73',
                'postcode' => '960 01',
                'country' => 'Slovensko',
                'email' => 'zvolen-zapad@fara.sk',
                'phone' => '+421 903 982 348',
                'website' => 'https://farnostzvolenzapad.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.5793379, 19.1098724, 'address'],
        ],
        1589 => [
            'name' => 'Farnosť Povýšenia Svätého Kríža',
            'fill' => [
                'street' => 'Daliborovo nám. 1',
                'postcode' => '851 01',
                'country' => 'Slovensko',
                'email' => 'daliborovo@svd.sk',
                'phone' => '+421 910 490 335',
                'website' => 'https://daliborko.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.1280072, 17.0981803, 'address'],
        ],
        1588 => [
            'name' => 'Bratislavskí roveri',
            'fill' => [
                'country' => 'Slovensko',
                'email' => 'bratislava.fse.sk@gmail.com',
                'website' => 'https://skaut.sk/program/roveri',
            ],
            'at' => [self::PLACEHOLDER, 48.1435026, 17.1082867, 'municipality'],
        ],
        1580 => [
            'name' => 'Godzone Academy',
            'fill' => [
                'street' => 'Jarná 13',
                'postcode' => '962 31',
                'country' => 'Slovensko',
                'email' => 'info@godzoneacademy.sk',
                'phone' => '+421 944 537 274',
                'website' => 'https://www.godzoneacademy.sk',
            ],
            'fix' => [
                'municipality_id' => [4209, 3178],
            ],
            'at' => [self::PLACEHOLDER, 48.6094108, 19.1511422, 'address'],
        ],
        1579 => [
            'name' => 'ECAV Nitra',
            'fill' => [
                'street' => 'Sládkovičova 12',
                'postcode' => '949 01',
                'country' => 'Slovensko',
                'email' => 'farskyurad@ecavnr.sk',
                'phone' => '+421 911 133 373',
                'website' => 'https://www.ecavnr.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.3125670, 18.0912469, 'address'],
        ],
        1578 => [
            'name' => 'Ekumenická rada cirkví v Slovenskej republike',
            'fill' => [
                'street' => 'Palisády 48',
                'postcode' => '811 06',
                'country' => 'Slovensko',
                'email' => 'ekumena@ekumena.sk',
                'phone' => '+421 2 5443 3238',
                'website' => 'https://www.ekumena.sk',
            ],
            'fix' => [
                'municipality_id' => [4209, 242],
            ],
            'at' => [self::PLACEHOLDER, 48.1486843, 17.1056785, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1010 => [
            'name' => 'S-klub; Teologická kaviareň Quo Vadis',
            'fill' => [
                'email' => 'info@domquovadis.sk',
                'website' => 'https://www.domquovadis.sk',
            ],
        ],
        1008 => [
            'name' => 'Penzión Augustineum (Bardejovské Kúpele)',
            'fill' => [
                'email' => 'info@augustineum.sk',
                'phone' => '+421 948 681 682',
                'website' => 'https://www.augustineum.sk',
            ],
        ],
        1006 => [
            'name' => 'Pálffyho palác (Zámocká 47)',
            'fill' => [
                'email' => 'palffyhopalac@gmail.com',
                'phone' => '+421 948 045 896',
                'website' => 'https://www.palffyhopalac.sk',
            ],
        ],
        1005 => [
            'name' => 'Rodinkovo, Beluša',
            'fill' => [
                'street' => 'Belušské Slatiny 1941',
                'email' => 'info@rodinkovo.sk',
                'phone' => '+421 911 911 780',
            ],
            'at' => [self::PLACEHOLDER, 49.0360873, 18.3420660, 'address'],
        ],
        995 => [
            'name' => 'Svätyňa vo Fatime (Portugalsko)',
            'fill' => [
                'street' => 'Rua de Santa Isabel 360',
                'email' => 'info@fatima.pt',
                'phone' => '+351 249 539 600',
                'website' => 'https://www.fatima.pt',
            ],
        ],
        994 => [
            'name' => 'Kostol Preblahoslavenej Panny Márie',
            'fill' => [
                'email' => 'vrable@nrb.sk',
                'phone' => '+421 37 783 20 88',
                'website' => 'https://www.biskupstvo-nitra.sk',
            ],
        ],
        990 => [
            'name' => 'Kalvársky vrch',
            'fill' => [
                'street' => 'Na Kalvárii 10',
                'email' => 'info@bratislavskakalvaria.sk',
                'phone' => '+421 908 417 905',
            ],
        ],
        988 => [
            'name' => 'Kaplnka sv. Kataríny (Bratislava)',
            'fill' => [
                'email' => 'dom.sakristia@gmail.com',
                'phone' => '+421 2 544 334 30',
                'website' => 'https://katedralabratislava.sk',
            ],
        ],
        982 => [
            'name' => 'Námestie sv. Petra',
            'fill' => [
                'street' => 'Piazza San Pietro',
                'email' => 'booking@basilicasanpietro.va',
                'phone' => '+39 06 6982',
                'website' => 'https://www.basilicasanpietro.va',
            ],
        ],
        981 => [
            'name' => 'Záhorské múzeum (Skalica)',
            'fill' => [
                'email' => 'zahorskemuzeum@zahorskemuzeum.sk',
                'phone' => '+421 34 664 42 30',
                'website' => 'https://www.zahorskemuzeum.sk',
            ],
        ],
    ];

    public function up(): void
    {
        $this->mergeDuplicateCanals();

        foreach (self::CANALS as $id => $data) {
            $this->complete(Canal::query()->find($id), $data, 'canals', 'Kanál');
        }

        foreach (self::VENUES as $id => $data) {
            $this->complete(Venue::query()->find($id), $data, 'venues', 'Miesto');
        }

        $this->attachImages();
    }

    private function mergeDuplicateCanals(): void
    {
        $merger = app(ResourceMerger::class);

        foreach (self::MERGE_CANALS as $sourceId => $targetId) {
            $source = Canal::query()->find($sourceId);
            $target = Canal::query()->find($targetId);

            if (! $source || ! $target || $source->merged_into_id !== null || $target->merged_into_id !== null) {
                continue;
            }

            if ($source->organization_id !== $target->organization_id || $source->identity_mode !== $target->identity_mode) {
                continue;
            }

            $merger->merge('canals', $source->id, $target->id, null);
        }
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
