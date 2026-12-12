<?php

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Venue;
use App\Services\Resources\ResourceMerger;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;

/**
 * Zjednotenie duplicitného kanála (Fórum života → Fórum života o.z) a doplnenie
 * ďalších 10 kanálov a 10 miest (12. 12. 2026).
 */
return new class extends Migration
{
    /** @var array<int, array<string, mixed>> */
    private const CANALS = [
        1942 => [
            'name' => 'Worshipster',
            'fill' => [
                'phone' => '+421 918 399 485',
                'street' => 'Laborecká 1845/1',
                'postcode' => '066 01',
            ],
        ],
        1924 => [
            'name' => 'Holy Cross Family Ministries',
            'fill' => [
                'street' => '518 Washington Street',
                'postcode' => '02356',
            ],
        ],
        1899 => [
            'name' => 'katedrálny zbor Kyrillomethodeon, o. z',
            'fill' => [
                'phone' => '+421 2 5293 2856',
                'street' => 'Ul. 29. augusta 7',
                'postcode' => '811 08',
            ],
        ],
        1890 => [
            'name' => 'Hrdí na rodinu',
            'fill' => [
                'street' => 'Chorvátska 199',
                'postcode' => '900 81',
            ],
        ],
        1881 => [
            'name' => 'Občianske združenie Vykročiť',
            'fill' => [
                'street' => 'Hviezdoslavova 885/14',
                'postcode' => '922 03',
            ],
        ],
        1874 => [
            'name' => 'Farnosť Belá',
            'fill' => [
                'email' => 'bela@dcza.sk',
            ],
        ],
        1870 => [
            'name' => 'Združenie obcí Termál',
            'fill' => [
                'website' => 'https://www.visitpodhajska.sk',
                'email' => 'maszdruzeniatermal@gmail.com',
                'street' => 'Zdravotnícka 322/2',
                'postcode' => '941 48',
            ],
        ],
        1865 => [
            'name' => 'CZ ECAV Zvolen',
            'fill' => [
                'website' => 'https://ecavzvolen.webnode.sk',
            ],
        ],
        1862 => [
            'name' => 'Nadácia Antona Srholca António',
            'fill' => [
                'email' => 'resoty.as@gmail.com',
                'phone' => '+421 907 916 936',
            ],
        ],
        1859 => [
            'name' => 'Misijné centrum Prameň',
            'fill' => [
                'website' => 'https://www.detskamisia.sk',
                'phone' => '+421 908 526 161',
                'street' => 'Píla 27',
                'postcode' => '900 89',
            ],
        ],
    ];

    /** @var array<int, array<string, mixed>> */
    private const VENUES = [
        1061 => [
            'name' => 'Aula Pázmaneum Trnavskej univerzity',
            'fill' => [
                'email' => 'rektor@truni.sk',
                'phone' => '+421 33 593 9111',
            ],
        ],
        1060 => [
            'name' => 'Katedrála Najsvätejšej Trojice (Žilina)',
            'fill' => [
                'email' => 'zilina.mesto@dcza.sk',
            ],
        ],
        1059 => [
            'name' => 'Knižnica Juraja Fándlyho v Trnave',
            'fill' => [
                'phone' => '+421 33 551 3896',
            ],
        ],
        1056 => [
            'name' => 'Dom charity sv. Vincenta de Paul (Kokava nad Rimavicou)',
            'fill' => [
                'website' => 'https://www.charitaroznava.sk',
                'email' => 'charitaroznava@caritas.sk',
                'phone' => '+421 58 732 6415',
            ],
        ],
        1055 => [
            'name' => 'Pútnický dom Zdenky Schelingovej',
            'fill' => [
                'website' => 'https://www.zdenka.sk',
                'email' => 'pdzdenka@gmail.com',
                'phone' => '+421 915 961 752',
            ],
        ],
        1053 => [
            'name' => 'Univerzitné pastoračné centrum sv. Jozefa Freinademetza',
            'fill' => [
                'email' => 'upc@upcba.sk',
            ],
        ],
        1049 => [
            'name' => 'Aula Teologickej fakulty Trnavskej univerzity',
            'fill' => [
                'email' => 'tf_o_stud@truni.sk',
            ],
        ],
        1047 => [
            'name' => 'Kongresová sála Mestského divadla v Levoči',
            'fill' => [
                'phone' => '+421 53 451 2522',
            ],
        ],
        1045 => [
            'name' => 'Katedrála svätého Jána Krstiteľa (Prešov)',
            'fill' => [
                'website' => 'https://katedrala.sk',
                'email' => 'presov@grkatpo.sk',
                'phone' => '+421 51 773 4625',
            ],
        ],
        1040 => [
            'name' => 'Evanjelický kostol (Liptovský Mikuláš)',
            'fill' => [
                'website' => 'https://www.ecavlm.sk',
                'email' => 'info@ecavlm.sk',
                'phone' => '+421 44 552 2146',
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
    }

    private function mergeDuplicateCanals(): void
    {
        $source = Canal::query()->find(2019);
        $target = Canal::query()->find(850);

        if (! $source || ! $target || $source->merged_into_id !== null || $target->merged_into_id !== null) {
            return;
        }

        if ($source->organization_id !== $target->organization_id || $source->identity_mode !== $target->identity_mode) {
            return;
        }

        app(ResourceMerger::class)->merge('canals', $source->id, $target->id, null);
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

    public function down(): void
    {
        // Doplnené údaje a zlúčenia sa nevracajú.
    }
};
