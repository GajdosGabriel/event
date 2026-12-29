<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — štrnásta dávka (Hora Butkov, Ladce — overená horská lokalita bez MHD
     * zastávok v pešej dostupnosti k 29. 12. 2026).
     */
    public function up(): void
    {
        foreach ($this->data() as $venueId => $info) {
            DB::table('venues')
                ->where('id', $venueId)
                ->whereNull('transit_info')
                ->update([
                    'transit_info' => json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
        }
    }

    public function down(): void
    {
        DB::table('venues')
            ->whereIn('id', array_keys($this->data()))
            ->update(['transit_info' => null]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function data(): array
    {
        return [
            951 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-29T06:05:38+00:00',
                'stops' => [],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [],
            ],
        ];
    }
};
