<?php

use App\Models\Canal;
use App\Models\Municipality;
use App\Services\SystemLog\Recorder;
use Illuminate\Database\Migrations\Migration;

/**
 * České kanály viseli na slovenskej obci Praha pri Lučenci. Presúvajú sa do
 * obce „Praha (Česko)“, Pamätník Terezín do novej obce „Terezín (Česko)“;
 * s nimi krajina a poloha mesta.
 *
 * Mení sa len kanál, ktorý ešte sedí názvom aj pôvodnou obcou a nie je
 * prevzatý ani zlúčený. Ručne zadaná poloha ostáva.
 */
return new class extends Migration
{
    private const PRAGUE = [
        286 => 'Slovenská gréckokatolícka farnosť v Prahe',
        529 => 'Modlitby za najmenšie',
        548 => 'Pražské arcibiskupstvo',
        764 => 'Hnutím Pro život ČR',
        832 => 'Arcidiecézna charita Praha',
        834 => 'Metropolitná kapitula svätého Víta v Prahe',
        840 => 'Česká biskupská konferencia',
    ];

    private const TEREZIN = [173 => 'Pamätník Terezín'];

    public function up(): void
    {
        $slovak = Municipality::query()->where('slug', 'praha')->value('id');
        $prague = Municipality::query()->where('slug', 'praha-cesko')->first();

        // Bez číselníka z produkcie (čistá databáza) niet čo presúvať.
        if (! $slovak || ! $prague) {
            return;
        }

        $this->move(self::PRAGUE, (int) $slovak, $prague, 50.0874654, 14.4212535);

        // Model nemá `fillable`, preto forceFill namiesto firstOrCreate.
        $terezin = Municipality::query()->where('slug', 'terezin-cesko')->first();

        if (! $terezin) {
            $terezin = (new Municipality)->forceFill([
                'fullname' => 'Terezín (Česko)',
                'shortname' => 'Terezín (Česko)',
                'slug' => 'terezin-cesko',
                'zip' => '411 55',
                'district_id' => 0,
                'region_id' => 0,
                'use' => true,
            ]);
            $terezin->save();
        }

        $this->move(self::TEREZIN, (int) $slovak, $terezin, 50.5109, 14.1505);
    }

    /** @param  array<int, string>  $canals */
    private function move(array $canals, int $from, Municipality $to, float $latitude, float $longitude): void
    {
        foreach ($canals as $id => $name) {
            $canal = Canal::query()->find($id);

            if (! $canal || $canal->name !== $name || (int) $canal->municipality_id !== $from
                || $canal->claimed_at !== null || $canal->merged_into_id !== null) {
                continue;
            }

            $changes = ['municipality_id' => $to->id, 'country' => 'Česko'];

            if ($canal->coordinates_source !== 'manual') {
                $changes += ['latitude' => $latitude, 'longitude' => $longitude, 'coordinates_source' => 'municipality'];
            }

            $canal->forceFill($changes)->save();

            Recorder::info('canals', 'profile_described', "Kanál {$canal->name}: presunutý zo slovenskej obce Praha do obce {$to->fullname}",
                status: 'ok', subject: $canal, context: ['fields' => array_keys($changes)]);
        }
    }

    public function down(): void
    {
        // Oprava chybného zaradenia sa nevracia.
    }
};
