<?php

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Venue;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;

/**
 * Zlúčenie duplicitného miesta (1198 -> 1050) a doplnenie kontaktov,
 * opráv krajiny/e-mailu a presných GPS súradníc pre najnovšie kanály
 * (2034-2037), starší duplicitný kanál 1488 (iný vlastník — nedá sa zlúčiť
 * cez ResourceMerger) a ďalšie neúplné miesta (944, 945, 961).
 */
return new class extends Migration
{
    /** Šírka, ktorú má profil bez adresy (stred Slovenska). */
    private const PLACEHOLDER = 48.7411522;

    /** @var array<int, int> */
    private const MERGE_CANALS = [];

    /** @var array<int, int> */
    private const MERGE_VENUES = [
        1198 => 1050,
    ];

    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        2037 => [
            'name' => 'Rímskokatolícka farnosť sv. Egídia',
            'fix' => [
                'email' => ['ekc.slovensko@gmail.com', 'bardejov1@abuke.sk'],
            ],
            'at' => [self::PLACEHOLDER, 49.2937505, 21.2762103, 'address'],
        ],
        2036 => [
            'name' => 'Prefektúra pápežského domu',
            'fill' => [
                'street' => 'Palazzo Apostolico',
                'postcode' => '00120',
                'country' => 'Vatikán',
                'email' => 'ordinanze@pontificalisdomus.va',
                'phone' => '+39 06 6988 3114',
            ],
            'at' => [self::PLACEHOLDER, 41.9032459, 12.4551867, 'address'],
        ],
        2035 => [
            'name' => 'Katedrálny zbor Vox cantoris',
            'fill' => [
                'street' => 'Rudnayovo nám. 1',
                'postcode' => '811 01',
                'country' => 'Slovensko',
                'email' => 'dom.sakristia@gmail.com',
                'phone' => '+421 2 5443 1359',
                'website' => 'https://dom.fara.sk',
            ],
            'at' => [self::PLACEHOLDER, 48.1419772, 17.1048845, 'address'],
        ],
        2034 => [
            'name' => 'Akadémia pre dialóg a evanjelizáciu',
            'fix' => [
                'country' => ['Slovensko', 'Rakúsko'],
            ],
            'at' => [self::PLACEHOLDER, 48.2106673, 16.3638688, 'address'],
        ],
        1488 => [
            'name' => 'Rímskokatolícka farnosť sv. Egídia',
            'fill' => [
                'street' => 'Radničné námestie 3',
                'postcode' => '085 01',
                'country' => 'Slovensko',
                'email' => 'bardejov1@abuke.sk',
                'phone' => '+421 54 472 2595',
                'website' => 'https://rkfubardejov.sk',
            ],
            'at' => [self::PLACEHOLDER, 49.2937505, 21.2762103, 'address'],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        961 => [
            'name' => 'Kostol Všetkých svätých',
            'fill' => [
                'email' => 'klastorhc@frantiskani.sk',
                'phone' => '+421 33 733 01 91',
                'website' => 'https://frantiskani.sk/klastor/hlohovec/',
            ],
        ],
        945 => [
            'name' => 'Kostol svätého Jakuba (Trnava)',
            'fill' => [
                'email' => 'klastortt@frantiskani.sk',
                'phone' => '+421 33 551 12 11',
                'website' => 'https://frantiskani.sk',
            ],
        ],
        944 => [
            'name' => 'Pútnický kostol Panny Márie Snežnej (Bratislava)',
            'fill' => [
                'email' => 'kalvaria@kalvaria.sk',
                'phone' => '+421 908 090 799',
                'website' => 'https://www.kalvaria.sk',
            ],
        ],
    ];

    public function up(): void
    {
        $this->mergeDuplicates();

        foreach (self::CANALS as $id => $data) {
            $this->complete(Canal::query()->find($id), $data, 'canals', 'Kanál');
        }

        foreach (self::VENUES as $id => $data) {
            $this->complete(Venue::query()->find($id), $data, 'venues', 'Miesto');
        }
    }

    private function mergeDuplicates(): void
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

        foreach (self::MERGE_VENUES as $sourceId => $targetId) {
            $source = Venue::query()->find($sourceId);
            $target = Venue::query()->find($targetId);

            if (! $source || ! $target || $source->status === ModelStatus::Archived || $target->status === ModelStatus::Archived) {
                continue;
            }

            $merger->merge('venues', $source->id, $target->id, null);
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

    public function down(): void {}
};
