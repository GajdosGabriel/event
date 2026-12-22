<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — štvrtá dávka (40 miest zoradených podľa počtu eventov).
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
            15 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:41:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Rožňava, športový areál',
                        'distance_m' => 28,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.659404,
                        'lon' => 20.522873,
                    ],
                    1 => [
                        'name' => 'Rožňava, ZŠ Zlatá',
                        'distance_m' => 335,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.658777,
                        'lon' => 20.5265,
                    ],
                    2 => [
                        'name' => 'Rožňava, Štítnická',
                        'distance_m' => 496,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.659231,
                        'lon' => 20.52831,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 521,
                        'walk_min' => 7,
                        'fee' => null,
                        'lat' => 48.6616,
                        'lon' => 20.52727,
                    ],
                ],
            ],
            34 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:41:55+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Ondrejský cintorín',
                        'distance_m' => 65,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '42',
                            1 => '60',
                            2 => '72',
                            3 => 'N61',
                            4 => 'N72',
                        ],
                        'lat' => 48.14824,
                        'lon' => 17.120849,
                    ],
                    1 => [
                        'name' => '29. augusta',
                        'distance_m' => 215,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '42',
                            1 => '60',
                            2 => '72',
                            3 => 'N61',
                            4 => 'N72',
                        ],
                        'lat' => 48.146575,
                        'lon' => 17.122531,
                    ],
                    2 => [
                        'name' => 'Malý trh',
                        'distance_m' => 268,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '37',
                            1 => '40',
                            2 => '78',
                            3 => 'N33',
                        ],
                        'lat' => 48.147322,
                        'lon' => 17.124078,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1658,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 545,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Mamut',
                        'distance_m' => 118,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.147198,
                        'lon' => 17.120622,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 88,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.14729,
                        'lon' => 17.121592,
                    ],
                ],
            ],
            35 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:43:02+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Rožňavská cesta',
                        'distance_m' => 165,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '5',
                        ],
                        'lat' => 49.047498,
                        'lon' => 20.292146,
                    ],
                    1 => [
                        'name' => 'Cirkevná škola',
                        'distance_m' => 264,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => '5',
                            4 => '6',
                            5 => '8',
                        ],
                        'lat' => 49.047764,
                        'lon' => 20.288603,
                    ],
                    2 => [
                        'name' => 'Moyzesova',
                        'distance_m' => 378,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '5',
                            1 => '7',
                            2 => '8',
                        ],
                        'lat' => 49.044056,
                        'lon' => 20.292236,
                    ],
                ],
                'train_station' => [
                    'name' => 'Poprad-Tatry',
                    'distance_m' => 1525,
                    'lat' => 49.060091,
                    'lon' => 20.294941,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Poprad',
                    'distance_m' => 1383,
                    'lat' => 49.059014,
                    'lon' => 20.29272,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 51,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.046979,
                        'lon' => 20.291101,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 111,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.046145,
                        'lon' => 20.289954,
                    ],
                ],
            ],
            44 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:43:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Lomnická',
                        'distance_m' => 90,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '10',
                            1 => '19',
                            2 => '28',
                            3 => '33',
                            4 => '34',
                            5 => '35',
                            6 => '37',
                            7 => '39',
                            8 => '45',
                            9 => 'N1',
                            10 => 'N2',
                        ],
                        'lat' => 48.974073,
                        'lon' => 21.261713,
                    ],
                    1 => [
                        'name' => 'Švábska',
                        'distance_m' => 400,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '10',
                            1 => '19',
                            2 => '28',
                            3 => '33',
                            4 => '34',
                            5 => '35',
                            6 => '37',
                            7 => '39',
                            8 => '45',
                            9 => 'N1',
                            10 => 'N2',
                        ],
                        'lat' => 48.971365,
                        'lon' => 21.259239,
                    ],
                    2 => [
                        'name' => 'Suvorovova',
                        'distance_m' => 504,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '11',
                        ],
                        'lat' => 48.976268,
                        'lon' => 21.265736,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prešov',
                    'distance_m' => 1455,
                    'lat' => 48.983305,
                    'lon' => 21.248981,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 1471,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 39,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.97359,
                        'lon' => 21.261779,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 45,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.973201,
                        'lon' => 21.262382,
                    ],
                ],
            ],
            45 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:44:26+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Námestie 1. mája',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '8',
                            1 => '18',
                        ],
                        'lat' => 48.59553,
                        'lon' => 17.832378,
                    ],
                    1 => [
                        'name' => 'Hotelová akadémia',
                        'distance_m' => 323,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '8',
                            1 => '20',
                        ],
                        'lat' => 48.597841,
                        'lon' => 17.833388,
                    ],
                    2 => [
                        'name' => 'Kolonáda',
                        'distance_m' => 449,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '8',
                            2 => '14',
                            3 => '18',
                            4 => '20',
                        ],
                        'lat' => 48.592731,
                        'lon' => 17.834475,
                    ],
                ],
                'train_station' => [
                    'name' => 'Piešťany',
                    'distance_m' => 1555,
                    'lat' => 48.59546,
                    'lon' => 17.814209,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Piešťany',
                    'distance_m' => 1406,
                    'lat' => 48.596787,
                    'lon' => 17.81627,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 83,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.596036,
                        'lon' => 17.834461,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 130,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.596012,
                        'lon' => 17.83674,
                    ],
                ],
            ],
            47 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:45:06+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hviezdoslavova',
                        'distance_m' => 86,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '7',
                            5 => '8',
                        ],
                        'lat' => 49.058056,
                        'lon' => 20.297069,
                    ],
                    1 => [
                        'name' => 'Okresný úrad',
                        'distance_m' => 265,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '7',
                            5 => '8',
                        ],
                        'lat' => 49.057455,
                        'lon' => 20.300419,
                    ],
                    2 => [
                        'name' => 'Poprad AS',
                        'distance_m' => 423,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '7',
                            5 => '8',
                        ],
                        'lat' => 49.058852,
                        'lon' => 20.293294,
                    ],
                ],
                'train_station' => [
                    'name' => 'Poprad-Tatry',
                    'distance_m' => 286,
                    'lat' => 49.060091,
                    'lon' => 20.294941,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Poprad',
                    'distance_m' => 382,
                    'lat' => 49.059014,
                    'lon' => 20.29272,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Halatova',
                        'distance_m' => 44,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 49.058626,
                        'lon' => 20.297582,
                    ],
                    1 => [
                        'name' => 'Dominika Tatarku',
                        'distance_m' => 100,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.057689,
                        'lon' => 20.297571,
                    ],
                ],
            ],
            55 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:46:11+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Centrum',
                        'distance_m' => 20,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => 'N61',
                        ],
                        'lat' => 48.144967,
                        'lon' => 17.11208,
                    ],
                    1 => [
                        'name' => 'Jesenského',
                        'distance_m' => 306,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '4',
                        ],
                        'lat' => 48.142915,
                        'lon' => 17.111962,
                    ],
                    2 => [
                        'name' => 'Poštová',
                        'distance_m' => 360,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '9',
                        ],
                        'lat' => 48.147184,
                        'lon' => 17.109777,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1603,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1234,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 305,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                    1 => [
                        'name' => 'OD Bratislava',
                        'distance_m' => 323,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.145356,
                        'lon' => 17.115558,
                    ],
                ],
            ],
            76 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:47:44+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Ul.Helenská II (N)',
                        'distance_m' => 188,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '11',
                            1 => '52',
                            2 => '99',
                            3 => '100',
                            4 => 'n3',
                        ],
                        'lat' => 49.105808,
                        'lon' => 18.441915,
                    ],
                    1 => [
                        'name' => 'Ul.Helenská I (M)',
                        'distance_m' => 200,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '11',
                            1 => '52',
                            2 => '99',
                            3 => '100',
                            4 => 'n3',
                        ],
                        'lat' => 49.108422,
                        'lon' => 18.442456,
                    ],
                    2 => [
                        'name' => 'Ul.M.Benku I (K)',
                        'distance_m' => 303,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '11',
                            1 => '52',
                            2 => '99',
                            3 => '100',
                            4 => 'n3',
                        ],
                        'lat' => 49.106825,
                        'lon' => 18.43955,
                    ],
                ],
                'train_station' => [
                    'name' => 'Považská Bystrica',
                    'distance_m' => 2030,
                    'lat' => 49.123284,
                    'lon' => 18.430238,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Považská Bystrica',
                    'distance_m' => 1879,
                    'lat' => 49.119057,
                    'lon' => 18.42476,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 44,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.106713,
                        'lon' => 18.442683,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 84,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.106416,
                        'lon' => 18.442675,
                    ],
                ],
            ],
            81 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:48:14+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zimný štadión',
                        'distance_m' => 108,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '37',
                            1 => '39',
                            2 => '47',
                            3 => '53',
                            4 => '60',
                            5 => '61',
                            6 => '63',
                            7 => '74',
                            8 => '78',
                            9 => '163',
                            10 => 'N74',
                        ],
                        'lat' => 48.159472,
                        'lon' => 17.136538,
                    ],
                    1 => [
                        'name' => 'Bajkalská',
                        'distance_m' => 341,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '37',
                            1 => '39',
                            2 => '53',
                            3 => '60',
                            4 => '61',
                            5 => '63',
                            6 => '74',
                            7 => '75',
                            8 => '78',
                            9 => '98',
                            10 => '163',
                            11 => '280',
                            12 => '506',
                            13 => '520',
                            14 => '540',
                            15 => '598',
                            16 => '599',
                            17 => '605',
                            18 => '609',
                            19 => '610',
                            20 => '620',
                            21 => '632',
                            22 => '699',
                            23 => 'N74',
                        ],
                        'lat' => 48.161079,
                        'lon' => 17.139675,
                    ],
                    2 => [
                        'name' => 'Česká',
                        'distance_m' => 468,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => 'N53',
                            2 => 'X2',
                        ],
                        'lat' => 48.161783,
                        'lon' => 17.13177,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 2211,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1588,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'BRICK PARKING',
                        'distance_m' => 306,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.161162,
                        'lon' => 17.13921,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 161,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.160385,
                        'lon' => 17.137944,
                    ],
                ],
            ],
            95 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:49:05+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Poľana',
                        'distance_m' => 148,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.574001,
                        'lon' => 19.127626,
                    ],
                    1 => [
                        'name' => 'ul. Štefánika ŽSR',
                        'distance_m' => 230,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '5',
                            2 => '6',
                            3 => '8',
                            4 => '9',
                            5 => '11',
                        ],
                        'lat' => 48.574022,
                        'lon' => 19.123636,
                    ],
                    2 => [
                        'name' => 'Námestie SNP',
                        'distance_m' => 346,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.576685,
                        'lon' => 19.124864,
                    ],
                ],
                'train_station' => [
                    'name' => 'Zvolen osobná stanica',
                    'distance_m' => 666,
                    'lat' => 48.569499,
                    'lon' => 19.120749,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Zvolen',
                    'distance_m' => 601,
                    'lat' => 48.570848,
                    'lon' => 19.119847,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko pod Baštou',
                        'distance_m' => 249,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.57584,
                        'lon' => 19.124664,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 26,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.574269,
                        'lon' => 19.126369,
                    ],
                ],
            ],
            96 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:50:00+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dudince, železničná stanica',
                        'distance_m' => 300,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.167155,
                        'lon' => 18.887984,
                    ],
                    1 => [
                        'name' => 'Dudince, hotel Minerál',
                        'distance_m' => 323,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.169607,
                        'lon' => 18.882424,
                    ],
                    2 => [
                        'name' => 'Dudince, ZŠ',
                        'distance_m' => 444,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.171596,
                        'lon' => 18.887134,
                    ],
                ],
                'train_station' => [
                    'name' => 'Hontianske Tesáre',
                    'distance_m' => 5647,
                    'lat' => 48.208305,
                    'lon' => 18.933009,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            97 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:50:46+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dudince, hotel Minerál',
                        'distance_m' => 571,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.169607,
                        'lon' => 18.882424,
                    ],
                    1 => [
                        'name' => 'Dudince, železničná stanica',
                        'distance_m' => 578,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.167155,
                        'lon' => 18.887984,
                    ],
                    2 => [
                        'name' => 'Dudince, kúpele',
                        'distance_m' => 719,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.169543,
                        'lon' => 18.877442,
                    ],
                ],
                'train_station' => [
                    'name' => 'Hontianske Tesáre',
                    'distance_m' => 6067,
                    'lat' => 48.208305,
                    'lon' => 18.933009,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            102 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:51:13+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Katolícka univerzita',
                        'distance_m' => 179,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '6',
                        ],
                        'lat' => 49.083942,
                        'lon' => 19.282643,
                    ],
                    1 => [
                        'name' => 'Malé Tatry',
                        'distance_m' => 185,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '5',
                        ],
                        'lat' => 49.085854,
                        'lon' => 19.284245,
                    ],
                    2 => [
                        'name' => 'ŽST Rybárpole',
                        'distance_m' => 185,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '5',
                            1 => '6',
                        ],
                        'lat' => 49.086319,
                        'lon' => 19.281303,
                    ],
                ],
                'train_station' => [
                    'name' => 'Ružomberok - Hlavná stanica',
                    'distance_m' => 2026,
                    'lat' => 49.082258,
                    'lon' => 19.309896,
                ],
                'bus_station' => [
                    'name' => 'Ružomberok, autobusová stanica',
                    'distance_m' => 1811,
                    'lat' => 49.083629,
                    'lon' => 19.307204,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 64,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.085034,
                        'lon' => 19.281818,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 71,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.085691,
                        'lon' => 19.282136,
                    ],
                ],
            ],
            105 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:52:00+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Amfiteáter',
                        'distance_m' => 125,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '4',
                            3 => '9',
                            4 => '25',
                            5 => '99',
                        ],
                        'lat' => 48.323052,
                        'lon' => 18.095673,
                    ],
                    1 => [
                        'name' => 'Vinárske závody',
                        'distance_m' => 198,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '4',
                            3 => '9',
                        ],
                        'lat' => 48.323057,
                        'lon' => 18.098009,
                    ],
                    2 => [
                        'name' => 'Rázcestie Panská dolina',
                        'distance_m' => 370,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '10',
                            1 => '25',
                            2 => '26',
                            3 => '27',
                        ],
                        'lat' => 48.323814,
                        'lon' => 18.10026,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brána',
                    'distance_m' => 1871,
                    'lat' => 48.307968,
                    'lon' => 18.104562,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 2534,
                    'lat' => 48.303519,
                    'lon' => 18.08079,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 123,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.32342,
                        'lon' => 18.095097,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 273,
                        'walk_min' => 4,
                        'fee' => 'free',
                        'lat' => 48.322399,
                        'lon' => 18.094291,
                    ],
                ],
            ],
            112 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:53:10+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Barónka',
                        'distance_m' => 244,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '56',
                        ],
                        'lat' => 48.211614,
                        'lon' => 17.147226,
                    ],
                    1 => [
                        'name' => 'Nám. A. Hlinku',
                        'distance_m' => 318,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '56',
                            1 => '531',
                        ],
                        'lat' => 48.213186,
                        'lon' => 17.152449,
                    ],
                    2 => [
                        'name' => 'Drozdová',
                        'distance_m' => 465,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '52',
                        ],
                        'lat' => 48.216039,
                        'lon' => 17.150719,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 6769,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 7494,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            118 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:55:08+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Teplička nad Váhom, obecný úrad',
                        'distance_m' => 346,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.22346,
                        'lon' => 18.79927,
                    ],
                    1 => [
                        'name' => 'Teplička nad Váhom, Mrázik',
                        'distance_m' => 393,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.224535,
                        'lon' => 18.792866,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 54,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 49.225319,
                        'lon' => 18.796393,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 216,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 49.224668,
                        'lon' => 18.79902,
                    ],
                ],
            ],
            127 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:25:54+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bernolákova brána',
                        'distance_m' => 208,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                            3 => '8',
                            4 => '555',
                            5 => 'N1',
                        ],
                        'lat' => 48.37853,
                        'lon' => 17.581209,
                    ],
                    1 => [
                        'name' => 'Zelený kríčok',
                        'distance_m' => 231,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                            3 => '7',
                            4 => '8',
                            5 => '555',
                            6 => 'N1',
                        ],
                        'lat' => 48.380902,
                        'lon' => 17.581663,
                    ],
                    2 => [
                        'name' => 'Trnava, Šrobárova',
                        'distance_m' => 320,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.38177,
                        'lon' => 17.582902,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 1094,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 963,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Zóna B',
                        'distance_m' => 355,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.381936,
                        'lon' => 17.581925,
                    ],
                    1 => [
                        'name' => 'Holiday Inn',
                        'distance_m' => 403,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.379263,
                        'lon' => 17.587294,
                    ],
                ],
            ],
            128 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:55:51+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bernolákova brána',
                        'distance_m' => 311,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                            3 => '8',
                            4 => '555',
                            5 => 'N1',
                        ],
                        'lat' => 48.377844,
                        'lon' => 17.581699,
                    ],
                    1 => [
                        'name' => 'Orion',
                        'distance_m' => 411,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '5',
                            2 => '6',
                            3 => '8',
                            4 => '16',
                            5 => '21',
                            6 => '22',
                            7 => '23',
                        ],
                        'lat' => 48.376296,
                        'lon' => 17.581559,
                    ],
                    2 => [
                        'name' => 'Zelený kríčok',
                        'distance_m' => 493,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                            3 => '7',
                            4 => '8',
                            5 => '555',
                            6 => 'N1',
                        ],
                        'lat' => 48.381072,
                        'lon' => 17.582063,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Garáž u Kráľa Ľudovíta',
                        'distance_m' => 214,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.378748,
                        'lon' => 17.587169,
                    ],
                    1 => [
                        'name' => 'Holiday Inn',
                        'distance_m' => 260,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.379263,
                        'lon' => 17.587294,
                    ],
                ],
            ],
            131 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:26:56+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 143,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                        ],
                        'lat' => 48.145159,
                        'lon' => 17.105558,
                    ],
                    1 => [
                        'name' => 'Zochova',
                        'distance_m' => 275,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '31',
                            1 => '39',
                            2 => '80',
                            3 => '83',
                            4 => '84',
                            5 => '93',
                            6 => '94',
                            7 => '147',
                            8 => '184',
                            9 => 'N31',
                            10 => 'N34',
                            11 => 'N80',
                            12 => 'N93',
                            13 => 'N95',
                        ],
                        'lat' => 48.145398,
                        'lon' => 17.104076,
                    ],
                    2 => [
                        'name' => 'Suché mýto',
                        'distance_m' => 330,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => 'N61',
                        ],
                        'lat' => 48.146821,
                        'lon' => 17.107142,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1620,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1642,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 209,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                    1 => [
                        'name' => 'Garáž City',
                        'distance_m' => 385,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.145991,
                        'lon' => 17.103238,
                    ],
                ],
            ],
            132 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:27:19+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Marianka, Námestie',
                        'distance_m' => 275,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '215',
                            1 => '216',
                        ],
                        'lat' => 48.249233,
                        'lon' => 17.062401,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 10372,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 48,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.247945,
                        'lon' => 17.065287,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 120,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.248631,
                        'lon' => 17.06582,
                    ],
                ],
            ],
            134 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:56:40+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vally',
                        'distance_m' => 323,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '100',
                            1 => '150',
                        ],
                        'lat' => 48.849329,
                        'lon' => 17.229001,
                    ],
                    1 => [
                        'name' => 'ZŠ Strážnícka',
                        'distance_m' => 404,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '100',
                        ],
                        'lat' => 48.847625,
                        'lon' => 17.232533,
                    ],
                    2 => [
                        'name' => 'Rázcestie',
                        'distance_m' => 428,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '100',
                            1 => '200',
                        ],
                        'lat' => 48.845367,
                        'lon' => 17.224293,
                    ],
                ],
                'train_station' => [
                    'name' => 'Skalica na Slovensku',
                    'distance_m' => 788,
                    'lat' => 48.849968,
                    'lon' => 17.218369,
                ],
                'bus_station' => [
                    'name' => 'Skalica',
                    'distance_m' => 368,
                    'lat' => 48.845871,
                    'lon' => 17.223509,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 145,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.846256,
                        'lon' => 17.22919,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 185,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.846191,
                        'lon' => 17.229711,
                    ],
                ],
            ],
            139 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:57:45+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Clementisova',
                        'distance_m' => 241,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '39',
                            1 => '61',
                            2 => '63',
                            3 => '163',
                            4 => 'N74',
                        ],
                        'lat' => 48.164952,
                        'lon' => 17.164532,
                    ],
                    1 => [
                        'name' => 'Hanácka',
                        'distance_m' => 396,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '60',
                            1 => '61',
                            2 => 'N61',
                        ],
                        'lat' => 48.168631,
                        'lon' => 17.161594,
                    ],
                    2 => [
                        'name' => 'Martinský cintorín',
                        'distance_m' => 448,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '39',
                            1 => '61',
                            2 => '63',
                            3 => '163',
                            4 => 'N74',
                        ],
                        'lat' => 48.164913,
                        'lon' => 17.160693,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 4403,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 3472,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            140 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:27:48+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dubnica n/V, kaštieľ',
                        'distance_m' => 175,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.963352,
                        'lon' => 18.169619,
                    ],
                    1 => [
                        'name' => 'Dubnica nad Váhom, kaštieľ',
                        'distance_m' => 236,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.963829,
                        'lon' => 18.167979,
                    ],
                    2 => [
                        'name' => 'Dubnica nad Váhom, žel. st.',
                        'distance_m' => 315,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.965802,
                        'lon' => 18.167505,
                    ],
                ],
                'train_station' => [
                    'name' => 'Dubnica nad Váhom',
                    'distance_m' => 272,
                    'lat' => 48.966446,
                    'lon' => 18.168072,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica',
                    'distance_m' => 5409,
                    'lat' => 48.993425,
                    'lon' => 18.229955,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 129,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.964015,
                        'lon' => 18.16915,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 143,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.965517,
                        'lon' => 18.170646,
                    ],
                ],
            ],
            142 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:58:30+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Luník VIII',
                        'distance_m' => 140,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '17',
                            1 => '32',
                            2 => '34',
                            3 => '54',
                        ],
                        'lat' => 48.697318,
                        'lon' => 21.231227,
                    ],
                    1 => [
                        'name' => 'Stodolova',
                        'distance_m' => 400,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '17',
                            1 => '32',
                            2 => '34',
                            3 => '54',
                        ],
                        'lat' => 48.700732,
                        'lon' => 21.233918,
                    ],
                    2 => [
                        'name' => 'Obchodné centrum Optima',
                        'distance_m' => 414,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '5',
                            1 => '20',
                            2 => '23',
                            3 => '31',
                            4 => '34',
                            5 => '52',
                            6 => '56',
                        ],
                        'lat' => 48.696793,
                        'lon' => 21.235511,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 3818,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, Autobusová stanica',
                    'distance_m' => 3634,
                    'lat' => 48.720456,
                    'lon' => 21.268011,
                ],
                'parking' => [
                ],
            ],
            145 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:59:32+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Šporkova',
                        'distance_m' => 345,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '194',
                        ],
                        'lat' => 50.087371,
                        'lon' => 14.397971,
                    ],
                    1 => [
                        'name' => 'Nemocnice pod Petřínem',
                        'distance_m' => 419,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '194',
                        ],
                        'lat' => 50.086931,
                        'lon' => 14.396323,
                    ],
                    2 => [
                        'name' => 'Pražský hrad',
                        'distance_m' => 484,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '22',
                            1 => '23',
                        ],
                        'lat' => 50.093312,
                        'lon' => 14.397983,
                    ],
                ],
                'train_station' => [
                    'name' => 'Praha hlavní nádraží',
                    'distance_m' => 2854,
                    'lat' => 50.082963,
                    'lon' => 14.436094,
                ],
                'bus_station' => [
                    'name' => 'Praha, Hlavní nádraží',
                    'distance_m' => 2743,
                    'lat' => 50.083516,
                    'lon' => 14.43471,
                ],
                'parking' => [
                ],
            ],
            148 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:00:02+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Staré Hory, OcÚ',
                        'distance_m' => 61,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.834418,
                        'lon' => 19.113036,
                    ],
                    1 => [
                        'name' => 'Staré Hory, kaplnka',
                        'distance_m' => 653,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.838464,
                        'lon' => 19.115018,
                    ],
                ],
                'train_station' => [
                    'name' => 'Uľanka',
                    'distance_m' => 3733,
                    'lat' => 48.801583,
                    'lon' => 19.099575,
                ],
                'bus_station' => [
                    'name' => 'Banská Bystrica, Autobusová stanica',
                    'distance_m' => 11534,
                    'lat' => 48.734819,
                    'lon' => 19.158926,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 51,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.83434,
                        'lon' => 19.113046,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 356,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.833144,
                        'lon' => 19.109164,
                    ],
                ],
            ],
            151 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:28:22+00:00',
                'stops' => [
                    0 => [
                        'name' => 'ZŠ Majerníkova',
                        'distance_m' => 230,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '33',
                            2 => 'N33',
                        ],
                        'lat' => 48.154836,
                        'lon' => 17.046151,
                    ],
                    1 => [
                        'name' => 'Dlhé diely',
                        'distance_m' => 410,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '33',
                            2 => '35',
                            3 => 'N33',
                        ],
                        'lat' => 48.156815,
                        'lon' => 17.045114,
                    ],
                    2 => [
                        'name' => 'Matejkova',
                        'distance_m' => 426,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '33',
                            2 => 'N33',
                        ],
                        'lat' => 48.152029,
                        'lon' => 17.047603,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 4314,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 5996,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 49,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.154716,
                        'lon' => 17.048897,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 75,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.155551,
                        'lon' => 17.048506,
                    ],
                ],
            ],
            153 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:01:07+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Ivanka pri Dunaji, Kaštieľ',
                        'distance_m' => 43,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '620',
                            1 => '630',
                        ],
                        'lat' => 48.190343,
                        'lon' => 17.258911,
                    ],
                    1 => [
                        'name' => 'Ivanka pri Dunaji, Námestie',
                        'distance_m' => 206,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '528',
                            1 => '610',
                            2 => '622',
                            3 => '630',
                            4 => '699',
                            5 => '711',
                        ],
                        'lat' => 48.189199,
                        'lon' => 17.259354,
                    ],
                    2 => [
                        'name' => 'Ivanka pri Dunaji, Štefánikova',
                        'distance_m' => 579,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '610',
                            1 => '622',
                            2 => '699',
                            3 => '711',
                        ],
                        'lat' => 48.187149,
                        'lon' => 17.255328,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 60,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.190702,
                        'lon' => 17.258114,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 148,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.19005,
                        'lon' => 17.257426,
                    ],
                ],
            ],
            155 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:01:27+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Cirene',
                        'distance_m' => 213,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '62',
                            2 => '90',
                        ],
                        'lat' => 45.095936,
                        'lon' => 7.633533,
                    ],
                    1 => [
                        'name' => 'Cirene Ovest',
                        'distance_m' => 429,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '59',
                        ],
                        'lat' => 45.097498,
                        'lon' => 7.632681,
                    ],
                    2 => [
                        'name' => 'Cincinnato',
                        'distance_m' => 539,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '59',
                        ],
                        'lat' => 45.0969,
                        'lon' => 7.63739,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 96,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 45.09402,
                        'lon' => 7.633957,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 165,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 45.095497,
                        'lon' => 7.632424,
                    ],
                ],
            ],
            772 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:30:08+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Szent István tér (Bazilika)',
                        'distance_m' => 373,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '805',
                            1 => '837',
                            2 => '845',
                            3 => '847',
                            4 => '863',
                        ],
                        'lat' => 47.800068,
                        'lon' => 18.740259,
                    ],
                    1 => [
                        'name' => 'Városnéző gumikerekes kisvonat vá.',
                        'distance_m' => 380,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 47.800105,
                        'lon' => 18.74033,
                    ],
                    2 => [
                        'name' => 'Esztergom, Béke tér (Bazilika)',
                        'distance_m' => 470,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '803',
                            1 => '804',
                            2 => '805',
                            3 => '808',
                            4 => '809',
                            5 => '812',
                            6 => '814',
                            7 => '817',
                            8 => '819',
                            9 => '823',
                            10 => '824',
                            11 => '825',
                            12 => '837',
                            13 => '845',
                            14 => '847',
                            15 => '853',
                            16 => '854',
                            17 => '863',
                            18 => '880',
                        ],
                        'lat' => 47.800244,
                        'lon' => 18.741286,
                    ],
                ],
                'train_station' => [
                    'name' => 'Esztergom',
                    'distance_m' => 2381,
                    'lat' => 47.778176,
                    'lon' => 18.74327,
                ],
                'bus_station' => [
                    'name' => 'Autobusové stanovište',
                    'distance_m' => 1182,
                    'lat' => 47.800088,
                    'lon' => 18.720776,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Bazilika parkoló',
                        'distance_m' => 274,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 47.800037,
                        'lon' => 18.739126,
                    ],
                    1 => [
                        'name' => 'Bazilika, bal oldali parkoló',
                        'distance_m' => 283,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 47.799498,
                        'lon' => 18.739509,
                    ],
                ],
            ],
            777 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:30:40+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Mestský úrad',
                        'distance_m' => 48,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '6',
                        ],
                        'lat' => 49.08119,
                        'lon' => 19.302673,
                    ],
                    1 => [
                        'name' => 'Riadok',
                        'distance_m' => 350,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                        ],
                        'lat' => 49.079301,
                        'lon' => 19.304638,
                    ],
                    2 => [
                        'name' => 'Dončova',
                        'distance_m' => 388,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                        ],
                        'lat' => 49.083871,
                        'lon' => 19.300514,
                    ],
                ],
                'train_station' => [
                    'name' => 'Ružomberok - Hlavná stanica',
                    'distance_m' => 523,
                    'lat' => 49.082258,
                    'lon' => 19.309896,
                ],
                'bus_station' => [
                    'name' => 'Ružomberok, autobusová stanica',
                    'distance_m' => 397,
                    'lat' => 49.083629,
                    'lon' => 19.307204,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko hotela Kultúra',
                        'distance_m' => 159,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 49.082468,
                        'lon' => 19.301838,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 14,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.081513,
                        'lon' => 19.30295,
                    ],
                ],
            ],
            808 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:31:11+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Stará Turá, obch.dom',
                        'distance_m' => 430,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.778711,
                        'lon' => 17.693415,
                    ],
                    1 => [
                        'name' => 'Stará Turá, Chirana',
                        'distance_m' => 596,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.773843,
                        'lon' => 17.698282,
                    ],
                ],
                'train_station' => [
                    'name' => 'Stará Turá',
                    'distance_m' => 650,
                    'lat' => 48.773165,
                    'lon' => 17.700409,
                ],
                'bus_station' => [
                    'name' => 'Krajné,,aut.st.',
                    'distance_m' => 8320,
                    'lat' => 48.70098,
                    'lon' => 17.68633,
                ],
                'parking' => [
                ],
            ],
            866 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:32:43+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Pekná cesta',
                        'distance_m' => 68,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '59',
                            2 => '506',
                            3 => '520',
                            4 => '540',
                            5 => '599',
                            6 => 'N55',
                        ],
                        'lat' => 48.195736,
                        'lon' => 17.143841,
                    ],
                    1 => [
                        'name' => 'Hubeného',
                        'distance_m' => 135,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '75',
                            1 => '154',
                        ],
                        'lat' => 48.195901,
                        'lon' => 17.141663,
                    ],
                    2 => [
                        'name' => 'Kadnárova',
                        'distance_m' => 511,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '75',
                        ],
                        'lat' => 48.199131,
                        'lon' => 17.140934,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 4904,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 5539,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 26,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.195875,
                        'lon' => 17.143323,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 90,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.195992,
                        'lon' => 17.142207,
                    ],
                ],
            ],
            901 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:34:40+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Divadlo Andreja Bagara',
                        'distance_m' => 145,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '7',
                            1 => '17',
                            2 => '30',
                        ],
                        'lat' => 48.314976,
                        'lon' => 18.088239,
                    ],
                    1 => [
                        'name' => 'Predmostie',
                        'distance_m' => 363,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '4',
                            2 => '6',
                            3 => '9',
                            4 => '10',
                            5 => '17',
                            6 => '26',
                            7 => '27',
                            8 => '30',
                            9 => '35',
                        ],
                        'lat' => 48.316362,
                        'lon' => 18.092147,
                    ],
                    2 => [
                        'name' => 'Mestský park',
                        'distance_m' => 505,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '35',
                        ],
                        'lat' => 48.319198,
                        'lon' => 18.085594,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brána',
                    'distance_m' => 1502,
                    'lat' => 48.307968,
                    'lon' => 18.104562,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 1495,
                    'lat' => 48.303519,
                    'lon' => 18.08081,
                ],
                'parking' => [
                ],
            ],
            908 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:35:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nám. slobody',
                        'distance_m' => 226,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '31',
                            1 => '39',
                            2 => '94',
                            3 => 'N55',
                        ],
                        'lat' => 48.152494,
                        'lon' => 17.113323,
                    ],
                    1 => [
                        'name' => 'Úrad vlády SR',
                        'distance_m' => 283,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                            2 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '44',
                            2 => 'N44',
                        ],
                        'lat' => 48.154305,
                        'lon' => 17.110808,
                    ],
                    2 => [
                        'name' => 'STU',
                        'distance_m' => 304,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '9',
                        ],
                        'lat' => 48.15232,
                        'lon' => 17.115757,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 775,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1352,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'PREMIÉRE',
                        'distance_m' => 438,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.157142,
                        'lon' => 17.115005,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 103,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.153737,
                        'lon' => 17.114809,
                    ],
                ],
            ],
            949 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:35:28+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Námestie osloboditeľov',
                        'distance_m' => 64,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '6',
                            5 => '7',
                            6 => '11',
                            7 => '15',
                            8 => '16',
                            9 => '20',
                            10 => '23',
                            11 => '24',
                            12 => '25',
                            13 => '31',
                            14 => '32',
                            15 => '51',
                            16 => '52',
                            17 => '56',
                            18 => '71',
                            19 => '72',
                        ],
                        'lat' => 48.718571,
                        'lon' => 21.262188,
                    ],
                    1 => [
                        'name' => 'Senný trh',
                        'distance_m' => 224,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '3',
                            2 => '5',
                            3 => '6',
                            4 => '13',
                            5 => '16',
                            6 => '17',
                            7 => '23',
                            8 => '24',
                            9 => '25',
                            10 => '52',
                        ],
                        'lat' => 48.718672,
                        'lon' => 21.264035,
                    ],
                    2 => [
                        'name' => 'Jakabov palác',
                        'distance_m' => 319,
                        'walk_min' => 4,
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
                        'lat' => 48.720773,
                        'lon' => 21.263387,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 663,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, Autobusová stanica',
                    'distance_m' => 505,
                    'lat' => 48.720456,
                    'lon' => 21.268011,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovací dom hotela DoubleTree',
                        'distance_m' => 140,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.717923,
                        'lon' => 21.260878,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 58,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.718767,
                        'lon' => 21.262223,
                    ],
                ],
            ],
            1066 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:36:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dolný Ohaj, Fara',
                        'distance_m' => 451,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.077644,
                        'lon' => 18.250977,
                    ],
                    1 => [
                        'name' => 'Dolný Ohaj, Vrštek',
                        'distance_m' => 566,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.073973,
                        'lon' => 18.255479,
                    ],
                ],
                'train_station' => [
                    'name' => 'Hul',
                    'distance_m' => 2329,
                    'lat' => 48.097933,
                    'lon' => 18.265609,
                ],
                'bus_station' => [
                    'name' => 'Šurany, aut. st.',
                    'distance_m' => 5921,
                    'lat' => 48.088663,
                    'lon' => 18.177691,
                ],
                'parking' => [
                ],
            ],
            1079 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:37:31+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Pezinok, Radničné námestie',
                        'distance_m' => 158,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '4',
                            4 => '11',
                            5 => '22',
                            6 => '33',
                            7 => '44',
                            8 => '249',
                            9 => '520',
                            10 => '540',
                            11 => '545',
                            12 => '550',
                            13 => '555',
                            14 => '565',
                            15 => '599',
                        ],
                        'lat' => 48.286104,
                        'lon' => 17.26923,
                    ],
                    1 => [
                        'name' => 'Pezinok, Trhovisko',
                        'distance_m' => 480,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => '11',
                            4 => '33',
                            5 => '44',
                            6 => '520',
                        ],
                        'lat' => 48.289798,
                        'lon' => 17.265665,
                    ],
                    2 => [
                        'name' => 'Pezinok, Jesenského',
                        'distance_m' => 496,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '44',
                            2 => '521',
                            3 => '527',
                            4 => '528',
                            5 => '599',
                        ],
                        'lat' => 48.283742,
                        'lon' => 17.268051,
                    ],
                ],
                'train_station' => [
                    'name' => 'Pezinok',
                    'distance_m' => 539,
                    'lat' => 48.282462,
                    'lon' => 17.270383,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Senec',
                    'distance_m' => 11948,
                    'lat' => 48.22124,
                    'lon' => 17.396487,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 55,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.287594,
                        'lon' => 17.268889,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 98,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.286591,
                        'lon' => 17.268717,
                    ],
                ],
            ],
            1083 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:38:26+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Jakabov palác',
                        'distance_m' => 249,
                        'walk_min' => 4,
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
                        'lat' => 48.720773,
                        'lon' => 21.263387,
                    ],
                    1 => [
                        'name' => 'Námestie osloboditeľov',
                        'distance_m' => 379,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '6',
                            5 => '7',
                            6 => '11',
                            7 => '15',
                            8 => '16',
                            9 => '20',
                            10 => '23',
                            11 => '24',
                            12 => '25',
                            13 => '31',
                            14 => '32',
                            15 => '51',
                            16 => '52',
                            17 => '56',
                            18 => '71',
                            19 => '72',
                        ],
                        'lat' => 48.718571,
                        'lon' => 21.262188,
                    ],
                    2 => [
                        'name' => 'Senný trh',
                        'distance_m' => 456,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '3',
                            2 => '5',
                            3 => '6',
                            4 => '13',
                            5 => '16',
                            6 => '17',
                            7 => '23',
                            8 => '24',
                            9 => '25',
                            10 => '52',
                        ],
                        'lat' => 48.718672,
                        'lon' => 21.264035,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 631,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 504,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovací dom hotela DoubleTree',
                        'distance_m' => 445,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.717923,
                        'lon' => 21.260878,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 101,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.721051,
                        'lon' => 21.26183,
                    ],
                ],
            ],
            1125 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:38:52+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Centrum',
                        'distance_m' => 246,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => 'N61',
                        ],
                        'lat' => 48.145199,
                        'lon' => 17.111637,
                    ],
                    1 => [
                        'name' => 'Jesenského',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '4',
                        ],
                        'lat' => 48.142967,
                        'lon' => 17.112081,
                    ],
                    2 => [
                        'name' => 'Poštová',
                        'distance_m' => 368,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '9',
                        ],
                        'lat' => 48.146637,
                        'lon' => 17.10863,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1679,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1439,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 140,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                    1 => [
                        'name' => 'Garáž Opera',
                        'distance_m' => 305,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.142206,
                        'lon' => 17.111313,
                    ],
                ],
            ],
        ];
    }
};
