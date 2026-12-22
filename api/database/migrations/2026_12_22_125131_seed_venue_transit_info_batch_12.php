<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — dvanásta dávka (24 miest zoradených podľa počtu eventov).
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
            1035 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:25:44+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Štiavnička,sušička RD',
                        'distance_m' => 634,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.06288,
                        'lon' => 19.33639,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 50,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.063298,
                        'lon' => 19.329305,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 135,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.064422,
                        'lon' => 19.328672,
                    ],
                ],
            ],
            1091 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:27:05+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hronský Beňadik, nám.',
                        'distance_m' => 111,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.345439,
                        'lon' => 18.558827,
                    ],
                    1 => [
                        'name' => 'Hronský Beňadik, námestie',
                        'distance_m' => 130,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.345803,
                        'lon' => 18.558379,
                    ],
                    2 => [
                        'name' => 'Hronský Beňadik, ZŠ',
                        'distance_m' => 235,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.346152,
                        'lon' => 18.556192,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 74,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.344447,
                        'lon' => 18.557541,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 86,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.344519,
                        'lon' => 18.557208,
                    ],
                ],
            ],
            1118 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:28:39+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Šafárikovo nám.',
                        'distance_m' => 50,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => '29',
                            4 => '37',
                            5 => '50',
                            6 => '70',
                            7 => '129',
                            8 => 'N33',
                        ],
                        'lat' => 48.141361,
                        'lon' => 17.116202,
                    ],
                    1 => [
                        'name' => 'Malá scéna',
                        'distance_m' => 235,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '29',
                            1 => '37',
                            2 => '50',
                            3 => '70',
                            4 => '78',
                            5 => '129',
                            6 => '133',
                            7 => 'N33',
                        ],
                        'lat' => 48.14173,
                        'lon' => 17.11898,
                    ],
                    2 => [
                        'name' => 'Nové SND',
                        'distance_m' => 429,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '40',
                            1 => '78',
                            2 => '90',
                        ],
                        'lat' => 48.140784,
                        'lon' => 17.120865,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 2066,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1067,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko Gondová',
                        'distance_m' => 173,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.140451,
                        'lon' => 17.116698,
                    ],
                    1 => [
                        'name' => 'Garáž Staré mesto',
                        'distance_m' => 293,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.142317,
                        'lon' => 17.113431,
                    ],
                ],
            ],
            1136 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:29:34+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Veľká okružná, AUPARK',
                        'distance_m' => 104,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '5',
                            3 => '16',
                            4 => '22',
                        ],
                        'lat' => 49.219476,
                        'lon' => 18.740599,
                    ],
                    1 => [
                        'name' => 'Polícia',
                        'distance_m' => 345,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => '6',
                            4 => '7',
                            5 => '14',
                            6 => '16',
                            7 => '27',
                            8 => '50',
                        ],
                        'lat' => 49.221379,
                        'lon' => 18.738256,
                    ],
                    2 => [
                        'name' => 'Fakultná nemocnica',
                        'distance_m' => 361,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '5',
                            3 => '6',
                            4 => '20',
                            5 => '30',
                        ],
                        'lat' => 49.217866,
                        'lon' => 18.743688,
                    ],
                ],
                'train_station' => [
                    'name' => 'Žilina osobná stanica',
                    'distance_m' => 872,
                    'lat' => 49.226848,
                    'lon' => 18.747267,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Žilina',
                    'distance_m' => 619,
                    'lat' => 49.224345,
                    'lon' => 18.746749,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 89,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 49.220546,
                        'lon' => 18.7409,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 115,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.219781,
                        'lon' => 18.740194,
                    ],
                ],
            ],
            1146 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:30:33+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Turzovka, železničná stanica',
                        'distance_m' => 275,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '234',
                            1 => '235',
                            2 => '236',
                            3 => '237',
                            4 => '241',
                            5 => '242',
                        ],
                        'lat' => 49.404054,
                        'lon' => 18.628281,
                    ],
                    1 => [
                        'name' => 'Turzovka,,Beskydská',
                        'distance_m' => 504,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '234',
                            1 => '236',
                            2 => '237',
                            3 => '241',
                            4 => '242',
                        ],
                        'lat' => 49.40406,
                        'lon' => 18.621573,
                    ],
                ],
                'train_station' => [
                    'name' => 'Turzovka',
                    'distance_m' => 252,
                    'lat' => 49.40363,
                    'lon' => 18.628033,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 90,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.405442,
                        'lon' => 18.625638,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 110,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.404898,
                        'lon' => 18.626504,
                    ],
                ],
            ],
            1149 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:31:37+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Veľký Draždiak',
                        'distance_m' => 168,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '92',
                            2 => 'N95',
                        ],
                        'lat' => 48.104325,
                        'lon' => 17.107419,
                    ],
                    1 => [
                        'name' => 'Šintavská',
                        'distance_m' => 300,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '99',
                            1 => 'N99',
                        ],
                        'lat' => 48.106404,
                        'lon' => 17.106883,
                    ],
                    2 => [
                        'name' => 'Holíčska',
                        'distance_m' => 336,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '68',
                            1 => '94',
                            2 => '99',
                            3 => 'N99',
                        ],
                        'lat' => 48.106637,
                        'lon' => 17.104203,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 98,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.104135,
                        'lon' => 17.104661,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 104,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.104616,
                        'lon' => 17.104555,
                    ],
                ],
            ],
            1162 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:32:49+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Rimavská Sobota, Obchodná akadémia',
                        'distance_m' => 160,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.385183,
                        'lon' => 20.015015,
                    ],
                    1 => [
                        'name' => 'Rimavská Sobota, Lidl',
                        'distance_m' => 223,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.38481,
                        'lon' => 20.011819,
                    ],
                    2 => [
                        'name' => 'Rimavská Sobota, Hviezdoslavova ul.',
                        'distance_m' => 435,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.385655,
                        'lon' => 20.018321,
                    ],
                ],
                'train_station' => [
                    'name' => 'Rimavská Sobota',
                    'distance_m' => 1109,
                    'lat' => 48.385148,
                    'lon' => 20.028602,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Rimavská Sobota',
                    'distance_m' => 1146,
                    'lat' => 48.383778,
                    'lon' => 20.028814,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 120,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.385009,
                        'lon' => 20.013569,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 281,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.385488,
                        'lon' => 20.016614,
                    ],
                ],
            ],
            1164 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:34:03+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hurbanova',
                        'distance_m' => 140,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => '6',
                            4 => '14',
                            5 => '16',
                            6 => '24',
                            7 => '27',
                        ],
                        'lat' => 49.225162,
                        'lon' => 18.738227,
                    ],
                    1 => [
                        'name' => 'Polícia',
                        'distance_m' => 294,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => '6',
                            4 => '7',
                            5 => '14',
                            6 => '16',
                            7 => '27',
                            8 => '50',
                        ],
                        'lat' => 49.222243,
                        'lon' => 18.737437,
                    ],
                    2 => [
                        'name' => 'Veľká okružná',
                        'distance_m' => 326,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.222754,
                        'lon' => 18.734689,
                    ],
                ],
                'train_station' => [
                    'name' => 'Žilina',
                    'distance_m' => 775,
                    'lat' => 49.226848,
                    'lon' => 18.747267,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Žilina',
                    'distance_m' => 686,
                    'lat' => 49.224345,
                    'lon' => 18.746749,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko OC Mirage',
                        'distance_m' => 265,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 49.225138,
                        'lon' => 18.739974,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 14,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 49.224258,
                        'lon' => 18.737326,
                    ],
                ],
            ],
            1165 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:34:53+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Na hrebienku',
                        'distance_m' => 211,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '41',
                            1 => '44',
                        ],
                        'lat' => 48.153855,
                        'lon' => 17.087312,
                    ],
                    1 => [
                        'name' => 'Prvosienková',
                        'distance_m' => 348,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '41',
                            1 => '44',
                        ],
                        'lat' => 48.154918,
                        'lon' => 17.084779,
                    ],
                    2 => [
                        'name' => 'Búdková',
                        'distance_m' => 456,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '44',
                            1 => '47',
                            2 => '147',
                            3 => 'N47',
                        ],
                        'lat' => 48.153657,
                        'lon' => 17.090733,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 51,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.152291,
                        'lon' => 17.086447,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 88,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.153192,
                        'lon' => 17.085924,
                    ],
                ],
            ],
            1167 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:36:09+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Revúca, Francisciho 707',
                        'distance_m' => 50,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.684505,
                        'lon' => 20.110172,
                    ],
                    1 => [
                        'name' => 'Revúca, Kúpeľná ul. Maša',
                        'distance_m' => 276,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.683541,
                        'lon' => 20.107836,
                    ],
                    2 => [
                        'name' => 'Revúca, ul. 1. slovenského gymnázia',
                        'distance_m' => 358,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.686211,
                        'lon' => 20.11323,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1168 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:36:55+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Deáki, Mozi',
                        'distance_m' => 223,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.136048,
                        'lon' => 17.834645,
                    ],
                    1 => [
                        'name' => 'Deáki, Alapiskola',
                        'distance_m' => 629,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.134435,
                        'lon' => 17.842944,
                    ],
                    2 => [
                        'name' => 'Diakovce, ZŠ',
                        'distance_m' => 644,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.134422,
                        'lon' => 17.843105,
                    ],
                ],
                'train_station' => [
                    'name' => 'Šaľa',
                    'distance_m' => 2346,
                    'lat' => 48.147053,
                    'lon' => 17.861944,
                ],
                'bus_station' => [
                    'name' => 'Šaľa,,AS',
                    'distance_m' => 2379,
                    'lat' => 48.14773,
                    'lon' => 17.86175,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 354,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.1368,
                        'lon' => 17.838577,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 436,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 48.132521,
                        'lon' => 17.839386,
                    ],
                ],
            ],
            1171 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:37:55+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bučany, hostinec',
                        'distance_m' => 359,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.417541,
                        'lon' => 17.698378,
                    ],
                    1 => [
                        'name' => 'Bučany, mlyn I',
                        'distance_m' => 461,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.422369,
                        'lon' => 17.69743,
                    ],
                    2 => [
                        'name' => 'Bučany, mlyn',
                        'distance_m' => 514,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.422555,
                        'lon' => 17.696862,
                    ],
                ],
                'train_station' => [
                    'name' => 'Leopoldov',
                    'distance_m' => 4921,
                    'lat' => 48.441423,
                    'lon' => 17.758589,
                ],
                'bus_station' => [
                    'name' => 'Zavar, Logistický park',
                    'distance_m' => 7784,
                    'lat' => 48.36036,
                    'lon' => 17.644594,
                ],
                'parking' => [
                ],
            ],
            1173 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:39:26+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Cífer, Centrum',
                        'distance_m' => 255,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '565',
                            1 => '666',
                        ],
                        'lat' => 48.312917,
                        'lon' => 17.490943,
                    ],
                ],
                'train_station' => [
                    'name' => 'Cífer',
                    'distance_m' => 1311,
                    'lat' => 48.323046,
                    'lon' => 17.486712,
                ],
                'bus_station' => [
                    'name' => 'Trnava, Autobusová stanica',
                    'distance_m' => 9155,
                    'lat' => 48.36965,
                    'lon' => 17.582085,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 19,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.312216,
                        'lon' => 17.4936,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 110,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.312514,
                        'lon' => 17.492405,
                    ],
                ],
            ],
            1174 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:40:02+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Stephansplatz',
                        'distance_m' => 85,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1A',
                            1 => '2A',
                            2 => '3A',
                        ],
                        'lat' => 48.209031,
                        'lon' => 16.373048,
                    ],
                    1 => [
                        'name' => 'Rotenturmstraße',
                        'distance_m' => 271,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2A',
                        ],
                        'lat' => 48.210344,
                        'lon' => 16.374446,
                    ],
                    2 => [
                        'name' => 'Riemergasse',
                        'distance_m' => 289,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3A',
                        ],
                        'lat' => 48.207931,
                        'lon' => 16.376505,
                    ],
                ],
                'train_station' => [
                    'name' => 'Wien Mitte',
                    'distance_m' => 858,
                    'lat' => 48.205632,
                    'lon' => 16.384247,
                ],
                'bus_station' => [
                    'name' => 'Wien Hauptbahnhof (Regionalbusbahnhof)',
                    'distance_m' => 2593,
                    'lat' => 48.185195,
                    'lon' => 16.374539,
                ],
                'parking' => [
                    0 => [
                        'name' => 'City Stephansplatz',
                        'distance_m' => 54,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.208577,
                        'lon' => 16.374075,
                    ],
                    1 => [
                        'name' => 'Hoher Markt',
                        'distance_m' => 450,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.211725,
                        'lon' => 16.373113,
                    ],
                ],
            ],
            1176 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:40:43+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Modra, Dolná',
                        'distance_m' => 271,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '539',
                        ],
                        'lat' => 48.332352,
                        'lon' => 17.311951,
                    ],
                    1 => [
                        'name' => 'Modra, Štúrova',
                        'distance_m' => 324,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '506',
                            1 => '539',
                            2 => '540',
                            3 => '550',
                            4 => '555',
                            5 => '565',
                            6 => '599',
                        ],
                        'lat' => 48.336558,
                        'lon' => 17.310858,
                    ],
                    2 => [
                        'name' => 'Modra, Dukelská',
                        'distance_m' => 396,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '506',
                            1 => '540',
                            2 => '550',
                            3 => '555',
                            4 => '565',
                            5 => '599',
                        ],
                        'lat' => 48.334201,
                        'lon' => 17.306865,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 118,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.335081,
                        'lon' => 17.311227,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 128,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.334552,
                        'lon' => 17.309858,
                    ],
                ],
            ],
            1179 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:50:37+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Sládkovičova',
                        'distance_m' => 24,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '3',
                            2 => '4',
                        ],
                        'lat' => 48.720839,
                        'lon' => 19.133151,
                    ],
                    1 => [
                        'name' => 'Pršianska cesta, I.',
                        'distance_m' => 444,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.717916,
                        'lon' => 19.131651,
                    ],
                    2 => [
                        'name' => 'Pršianska cesta I.',
                        'distance_m' => 463,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.717782,
                        'lon' => 19.131612,
                    ],
                ],
                'train_station' => [
                    'name' => 'Radvaň',
                    'distance_m' => 728,
                    'lat' => 48.716548,
                    'lon' => 19.140796,
                ],
                'bus_station' => [
                    'name' => 'Banská Bystrica, Autobusová stanica',
                    'distance_m' => 2430,
                    'lat' => 48.734819,
                    'lon' => 19.158926,
                ],
                'parking' => [
                ],
            ],
            1180 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:42:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Pasteurova',
                        'distance_m' => 201,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '16',
                        ],
                        'lat' => 48.709511,
                        'lon' => 21.256782,
                    ],
                    1 => [
                        'name' => 'Kasárne, Kulturpark',
                        'distance_m' => 315,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '16',
                        ],
                        'lat' => 48.712334,
                        'lon' => 21.255563,
                    ],
                    2 => [
                        'name' => 'Stará nemocnica',
                        'distance_m' => 544,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '7',
                            3 => '15',
                            4 => '16',
                            5 => '54',
                        ],
                        'lat' => 48.706984,
                        'lon' => 21.258338,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 78,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.709587,
                        'lon' => 21.255002,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 103,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.709461,
                        'lon' => 21.254305,
                    ],
                ],
            ],
            1182 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:42:34+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Trojica',
                        'distance_m' => 90,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '4',
                            3 => '5',
                            4 => '5D',
                            5 => '7',
                            6 => '8',
                            7 => '11',
                            8 => '12',
                            9 => '14',
                            10 => '15',
                            11 => '18',
                            12 => '21',
                            13 => '22',
                            14 => '23',
                            15 => '24',
                            16 => '27',
                            17 => '28',
                            18 => '29',
                            19 => '32',
                            20 => '36',
                            21 => '39',
                            22 => '41',
                            23 => '45',
                            24 => 'N2',
                        ],
                        'lat' => 48.999186,
                        'lon' => 21.23973,
                    ],
                    1 => [
                        'name' => 'Floriánova',
                        'distance_m' => 345,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '23',
                            1 => '29',
                            2 => '32',
                            3 => '36',
                        ],
                        'lat' => 48.997207,
                        'lon' => 21.236026,
                    ],
                    2 => [
                        'name' => 'Poliklinika',
                        'distance_m' => 378,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '4',
                            2 => '8',
                            3 => '11',
                            4 => '15',
                            5 => '17',
                            6 => '18',
                            7 => '23',
                            8 => '24',
                            9 => '29',
                            10 => '32',
                            11 => 'N2',
                        ],
                        'lat' => 48.99985,
                        'lon' => 21.235118,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prešov',
                    'distance_m' => 1872,
                    'lat' => 48.983305,
                    'lon' => 21.248981,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 1817,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                ],
            ],
            1183 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:43:22+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Gregorio VII/Staz.ne S. Pietro (FS)',
                        'distance_m' => 136,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '98',
                            1 => '190F',
                            2 => '881',
                            3 => '916',
                            4 => '916F',
                            5 => '982',
                            6 => 'n15',
                            7 => 'n904',
                        ],
                        'lat' => 41.897981,
                        'lon' => 12.450678,
                    ],
                    1 => [
                        'name' => 'Gregorio VII/Ranucci',
                        'distance_m' => 200,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '98',
                            1 => '881',
                            2 => '916',
                            3 => '916F',
                            4 => '982',
                            5 => 'n15',
                            6 => 'n904',
                        ],
                        'lat' => 41.896553,
                        'lon' => 12.449839,
                    ],
                    2 => [
                        'name' => 'Monte del Gallo/Card. Cassetta',
                        'distance_m' => 213,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '34',
                        ],
                        'lat' => 41.897056,
                        'lon' => 12.451026,
                    ],
                ],
                'train_station' => [
                    'name' => 'Città del Vaticano',
                    'distance_m' => 351,
                    'lat' => 41.90088,
                    'lon' => 12.45093,
                ],
                'bus_station' => [
                    'name' => 'Valle Aurelia',
                    'distance_m' => 772,
                    'lat' => 41.903328,
                    'lon' => 12.443465,
                ],
                'parking' => [
                ],
            ],
            1184 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:44:49+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Barvičova',
                        'distance_m' => 310,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '35',
                            1 => '39',
                        ],
                        'lat' => 49.201202,
                        'lon' => 16.575754,
                    ],
                    1 => [
                        'name' => 'Preslova',
                        'distance_m' => 465,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '38',
                        ],
                        'lat' => 49.199509,
                        'lon' => 16.570457,
                    ],
                    2 => [
                        'name' => 'Marie Pujmanové',
                        'distance_m' => 588,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '38',
                        ],
                        'lat' => 49.198225,
                        'lon' => 16.573282,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brno hlavní nádraží',
                    'distance_m' => 3210,
                    'lat' => 49.190666,
                    'lon' => 16.613257,
                ],
                'bus_station' => [
                    'name' => 'Autobusové nádraží Grand',
                    'distance_m' => 3179,
                    'lat' => 49.193423,
                    'lon' => 16.614443,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 84,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.202619,
                        'lon' => 16.573803,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 340,
                        'walk_min' => 5,
                        'fee' => 'free',
                        'lat' => 49.200778,
                        'lon' => 16.570179,
                    ],
                ],
            ],
            1187 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:46:15+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Liptovský Mikuláš, MODOM',
                        'distance_m' => 84,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.078898,
                        'lon' => 19.632433,
                    ],
                    1 => [
                        'name' => 'Liptovský Mikuláš, Nová, Lidl',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.078392,
                        'lon' => 19.630405,
                    ],
                    2 => [
                        'name' => 'Liptovský Mikuláš, St. Nicolaus',
                        'distance_m' => 285,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.079406,
                        'lon' => 19.62999,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1191 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:47:13+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Staničné námestie',
                        'distance_m' => 86,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '3',
                            2 => '5',
                            3 => '6',
                            4 => '16',
                            5 => '17',
                            6 => '19',
                            7 => '23',
                            8 => '24',
                            9 => '27',
                            10 => '29',
                            11 => '57',
                        ],
                        'lat' => 48.722411,
                        'lon' => 21.266978,
                    ],
                    1 => [
                        'name' => 'Jakabov palác',
                        'distance_m' => 403,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '13',
                            1 => '16',
                            2 => '17',
                            3 => '19',
                            4 => '23',
                            5 => '24',
                            6 => '25',
                            7 => '27',
                            8 => '29',
                            9 => '71',
                            10 => '72',
                        ],
                        'lat' => 48.721934,
                        'lon' => 21.263487,
                    ],
                    2 => [
                        'name' => 'Pošta 2',
                        'distance_m' => 506,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '17',
                            1 => '19',
                        ],
                        'lat' => 48.725996,
                        'lon' => 21.264909,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 146,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 160,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 90,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.722192,
                        'lon' => 21.267589,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 101,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.722125,
                        'lon' => 21.267447,
                    ],
                ],
            ],
            1193 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:48:20+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Žitná-Radiša,Žitná,rázc.',
                        'distance_m' => 50,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.766658,
                        'lon' => 18.344111,
                    ],
                    1 => [
                        'name' => 'Radiša,Štátne lesy',
                        'distance_m' => 555,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.770991,
                        'lon' => 18.344769,
                    ],
                    2 => [
                        'name' => 'Žitná-Radiša,č.d.38',
                        'distance_m' => 738,
                        'walk_min' => 10,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.766218,
                        'lon' => 18.352085,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bánovce nad Bebravou',
                    'distance_m' => 8563,
                    'lat' => 48.720295,
                    'lon' => 18.251297,
                ],
                'bus_station' => [
                    'name' => 'Bánovce nad Bebravou',
                    'distance_m' => 8345,
                    'lat' => 48.721945,
                    'lon' => 18.253121,
                ],
                'parking' => [
                ],
            ],
            1194 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:48:45+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Špačinská',
                        'distance_m' => 284,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '4',
                            2 => '7',
                            3 => '8',
                            4 => '12',
                            5 => 'N1',
                        ],
                        'lat' => 48.384173,
                        'lon' => 17.591365,
                    ],
                    1 => [
                        'name' => 'Hlboká',
                        'distance_m' => 413,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '6',
                            1 => '12',
                            2 => '13',
                            3 => '14',
                        ],
                        'lat' => 48.379581,
                        'lon' => 17.593146,
                    ],
                    2 => [
                        'name' => 'Starohájska',
                        'distance_m' => 513,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '6',
                            1 => '13',
                            2 => '14',
                        ],
                        'lat' => 48.379108,
                        'lon' => 17.594058,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 1452,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 1391,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Zóna A',
                        'distance_m' => 193,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.381218,
                        'lon' => 17.589374,
                    ],
                    1 => [
                        'name' => 'Holiday Inn',
                        'distance_m' => 523,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 48.379263,
                        'lon' => 17.587294,
                    ],
                ],
            ],
        ];
    }
};
