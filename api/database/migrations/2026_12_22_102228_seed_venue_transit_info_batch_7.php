<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — siedma dávka (24 miest zoradených podľa počtu eventov).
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
            581 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:27:55+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Gymnázium',
                        'distance_m' => 258,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '40',
                        ],
                        'lat' => 48.771184,
                        'lon' => 18.625375,
                    ],
                    1 => [
                        'name' => 'Nábrežie sv. Cyrila',
                        'distance_m' => 314,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '8',
                            2 => '40',
                            3 => '90',
                        ],
                        'lat' => 48.769146,
                        'lon' => 18.628734,
                    ],
                    2 => [
                        'name' => 'Mariánska ulica',
                        'distance_m' => 389,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '40',
                            2 => '44',
                            3 => '50',
                            4 => '51',
                            5 => '83',
                        ],
                        'lat' => 48.774034,
                        'lon' => 18.62948,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prievidza',
                    'distance_m' => 923,
                    'lat' => 48.774745,
                    'lon' => 18.616673,
                ],
                'bus_station' => [
                    'name' => 'Prievidza, autobusová stanica',
                    'distance_m' => 855,
                    'lat' => 48.774122,
                    'lon' => 18.617278,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 96,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.770766,
                        'lon' => 18.628696,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 100,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.771035,
                        'lon' => 18.627203,
                    ],
                ],
            ],
            804 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:29:52+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hurbanova',
                        'distance_m' => 283,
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
                        'distance_m' => 335,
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
                        'lat' => 49.222243,
                        'lon' => 18.737437,
                    ],
                    2 => [
                        'name' => 'Veľká okružná',
                        'distance_m' => 533,
                        'walk_min' => 7,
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
                    'distance_m' => 611,
                    'lat' => 49.226848,
                    'lon' => 18.747267,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Žilina',
                    'distance_m' => 468,
                    'lat' => 49.224345,
                    'lon' => 18.746749,
                ],
                'parking' => [
                ],
            ],
            816 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:31:18+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Tatranské námestie',
                        'distance_m' => 264,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '7',
                            2 => '8',
                        ],
                        'lat' => 49.053518,
                        'lon' => 20.304012,
                    ],
                    1 => [
                        'name' => 'Štefánikova',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '3',
                            2 => '4',
                            3 => '6',
                        ],
                        'lat' => 49.057005,
                        'lon' => 20.302903,
                    ],
                    2 => [
                        'name' => 'Okresný úrad',
                        'distance_m' => 346,
                        'walk_min' => 5,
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
                        'lat' => 49.057216,
                        'lon' => 20.300429,
                    ],
                ],
                'train_station' => [
                    'name' => 'Poprad-Tatry',
                    'distance_m' => 776,
                    'lat' => 49.060091,
                    'lon' => 20.294941,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Poprad',
                    'distance_m' => 825,
                    'lat' => 49.059014,
                    'lon' => 20.29272,
                ],
                'parking' => [
                ],
            ],
            872 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:34:08+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vysoké Tatry,Tatranské Matliare,kúpele',
                        'distance_m' => 698,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => 'A15',
                            1 => 'A45',
                        ],
                        'lat' => 49.175263,
                        'lon' => 20.293839,
                    ],
                ],
                'train_station' => [
                    'name' => 'Tatranská Lomnica',
                    'distance_m' => 1450,
                    'lat' => 49.164637,
                    'lon' => 20.279467,
                ],
                'bus_station' => [
                    'name' => 'Vysoké Tatry, Starý Smokovec, stanica',
                    'distance_m' => 6001,
                    'lat' => 49.140551,
                    'lon' => 20.225439,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 528,
                        'walk_min' => 7,
                        'fee' => null,
                        'lat' => 49.177551,
                        'lon' => 20.292234,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 580,
                        'walk_min' => 8,
                        'fee' => 'paid',
                        'lat' => 49.177729,
                        'lon' => 20.292776,
                    ],
                ],
            ],
            880 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:34:47+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Modra, Dolná',
                        'distance_m' => 255,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '539',
                        ],
                        'lat' => 48.332344,
                        'lon' => 17.312087,
                    ],
                    1 => [
                        'name' => 'Modra, Štúrova',
                        'distance_m' => 509,
                        'walk_min' => 7,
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
                        'distance_m' => 674,
                        'walk_min' => 9,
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
                'train_station' => [
                    'name' => 'Šenkvice',
                    'distance_m' => 4262,
                    'lat' => 48.301749,
                    'lon' => 17.346169,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 36,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.333336,
                        'lon' => 17.314116,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 298,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.33275,
                        'lon' => 17.311149,
                    ],
                ],
            ],
            893 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:35:47+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 194,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                        ],
                        'lat' => 48.144945,
                        'lon' => 17.104972,
                    ],
                    1 => [
                        'name' => 'Zochova',
                        'distance_m' => 273,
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
                        'name' => 'Most SNP',
                        'distance_m' => 401,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '29',
                            2 => '30',
                            3 => '37',
                            4 => '50',
                            5 => '70',
                            6 => '88',
                            7 => '91',
                            8 => '129',
                            9 => '133',
                            10 => '191',
                            11 => '901',
                            12 => '917',
                            13 => 'N33',
                            14 => 'N36',
                            15 => 'N136',
                            16 => 'N468',
                            17 => 'X5',
                        ],
                        'lat' => 48.14075,
                        'lon' => 17.104079,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1724,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1778,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž City',
                        'distance_m' => 380,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.145991,
                        'lon' => 17.103238,
                    ],
                    1 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 396,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                ],
            ],
            896 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:36:22+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Miloslavov, Lipový park',
                        'distance_m' => 113,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '725',
                            1 => '799',
                        ],
                        'lat' => 48.103698,
                        'lon' => 17.2995,
                    ],
                ],
                'train_station' => [
                    'name' => 'Podunajské Biskupice',
                    'distance_m' => 6674,
                    'lat' => 48.131282,
                    'lon' => 17.220864,
                ],
                'bus_station' => [
                    'name' => 'Šamorín',
                    'distance_m' => 7857,
                    'lat' => 48.032418,
                    'lon' => 17.304049,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 99,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.103689,
                        'lon' => 17.299797,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 338,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.10434,
                        'lon' => 17.297123,
                    ],
                ],
            ],
            898 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:36:54+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Clementisova',
                        'distance_m' => 223,
                        'walk_min' => 3,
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
                        'lat' => 48.164799,
                        'lon' => 17.164878,
                    ],
                    1 => [
                        'name' => 'Slowackého',
                        'distance_m' => 344,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '61',
                            1 => '63',
                            2 => '163',
                        ],
                        'lat' => 48.165265,
                        'lon' => 17.170064,
                    ],
                    2 => [
                        'name' => 'Planét',
                        'distance_m' => 475,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '39',
                            1 => 'N74',
                        ],
                        'lat' => 48.164339,
                        'lon' => 17.171008,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 4520,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 3528,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 189,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.164659,
                        'lon' => 17.166047,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.164158,
                        'lon' => 17.165291,
                    ],
                ],
            ],
            899 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:37:32+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Miletičova',
                        'distance_m' => 170,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '42',
                            1 => '70',
                            2 => '71',
                            3 => '72',
                            4 => 'N72',
                        ],
                        'lat' => 48.147896,
                        'lon' => 17.141347,
                    ],
                    1 => [
                        'name' => 'Trenčianska',
                        'distance_m' => 303,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '71',
                        ],
                        'lat' => 48.150967,
                        'lon' => 17.139176,
                    ],
                    2 => [
                        'name' => 'Ružová dolina',
                        'distance_m' => 391,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '49',
                            1 => '66',
                            2 => 'N61',
                        ],
                        'lat' => 48.151656,
                        'lon' => 17.139182,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 2762,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 921,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovací dom Plynárenská',
                        'distance_m' => 366,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.146518,
                        'lon' => 17.141894,
                    ],
                    1 => [
                        'name' => 'Bratislava Business Center I Plus',
                        'distance_m' => 408,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 48.146711,
                        'lon' => 17.1433,
                    ],
                ],
            ],
            902 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:38:30+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Garbiarska, tri mosty',
                        'distance_m' => 301,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.13892,
                        'lon' => 20.427408,
                    ],
                    1 => [
                        'name' => 'Zlatý bažant',
                        'distance_m' => 389,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.135152,
                        'lon' => 20.427647,
                    ],
                    2 => [
                        'name' => 'ZŠ Hradná',
                        'distance_m' => 411,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.13927,
                        'lon' => 20.433571,
                    ],
                ],
                'train_station' => [
                    'name' => 'Kežmarok',
                    'distance_m' => 527,
                    'lat' => 49.139268,
                    'lon' => 20.423207,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 58,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 49.137841,
                        'lon' => 20.429545,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 134,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.137024,
                        'lon' => 20.428654,
                    ],
                ],
            ],
            909 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:39:36+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Ľutina, most',
                        'distance_m' => 296,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.166748,
                        'lon' => 21.049428,
                    ],
                    1 => [
                        'name' => 'Ľutina, ZŠ',
                        'distance_m' => 688,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.162604,
                        'lon' => 21.049448,
                    ],
                    2 => [
                        'name' => 'Ľutina, hor.koniec',
                        'distance_m' => 740,
                        'walk_min' => 10,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.171166,
                        'lon' => 21.051423,
                    ],
                ],
                'train_station' => [
                    'name' => 'Lipany',
                    'distance_m' => 6460,
                    'lat' => 49.151834,
                    'lon' => 20.960479,
                ],
                'bus_station' => [
                    'name' => 'Lipany, AS',
                    'distance_m' => 6473,
                    'lat' => 49.152561,
                    'lon' => 20.960007,
                ],
                'parking' => [
                ],
            ],
            911 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:40:54+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dohnányho',
                        'distance_m' => 299,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '4',
                            3 => '5',
                            4 => '8',
                            5 => '12',
                            6 => '14',
                            7 => '21',
                            8 => '22',
                            9 => '666',
                        ],
                        'lat' => 48.368181,
                        'lon' => 17.587203,
                    ],
                    1 => [
                        'name' => 'Tamaškovičova',
                        'distance_m' => 330,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '5',
                            2 => '8',
                        ],
                        'lat' => 48.366982,
                        'lon' => 17.591816,
                    ],
                    2 => [
                        'name' => 'Kollárova',
                        'distance_m' => 431,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '3',
                            2 => '4',
                            3 => '8',
                            4 => 'N1',
                        ],
                        'lat' => 48.37217,
                        'lon' => 17.590575,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 393,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 562,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Zóna B',
                        'distance_m' => 316,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.369492,
                        'lon' => 17.586772,
                    ],
                    1 => [
                        'name' => 'Zóna A',
                        'distance_m' => 564,
                        'walk_min' => 8,
                        'fee' => 'paid',
                        'lat' => 48.373111,
                        'lon' => 17.590833,
                    ],
                ],
            ],
            919 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:42:14+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Spišské Podhradie,námestie',
                        'distance_m' => 59,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.001354,
                        'lon' => 20.752063,
                    ],
                ],
                'train_station' => [
                    'name' => 'Spišské Podhradie',
                    'distance_m' => 642,
                    'lat' => 48.995799,
                    'lon' => 20.756064,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            931 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:43:34+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Alžbetina, Rektorát UPJŠ',
                        'distance_m' => 105,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.719785,
                        'lon' => 21.252664,
                    ],
                    1 => [
                        'name' => 'Slovenský rozhlas',
                        'distance_m' => 183,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.72171,
                        'lon' => 21.251948,
                    ],
                    2 => [
                        'name' => 'Hlavná pošta',
                        'distance_m' => 318,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '4',
                            2 => '7',
                            3 => '17',
                            4 => '36',
                        ],
                        'lat' => 48.721109,
                        'lon' => 21.249464,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 29,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.720385,
                        'lon' => 21.253043,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 65,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.720438,
                        'lon' => 21.253508,
                    ],
                ],
            ],
            933 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:44:33+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Snina, rázc. Vihorlat',
                        'distance_m' => 439,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.987853,
                        'lon' => 22.156331,
                    ],
                ],
                'train_station' => [
                    'name' => 'Snina',
                    'distance_m' => 1655,
                    'lat' => 48.983781,
                    'lon' => 22.173202,
                ],
                'bus_station' => [
                    'name' => 'Snina, nám.',
                    'distance_m' => 251,
                    'lat' => 48.986455,
                    'lon' => 22.149502,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 59,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.988585,
                        'lon' => 22.151149,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 94,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.987843,
                        'lon' => 22.150752,
                    ],
                ],
            ],
            935 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:45:13+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Centrum',
                        'distance_m' => 161,
                        'walk_min' => 3,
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
                        'name' => 'Poštová',
                        'distance_m' => 170,
                        'walk_min' => 3,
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
                    2 => [
                        'name' => 'Suché mýto',
                        'distance_m' => 326,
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
                    'distance_m' => 1473,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1343,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 216,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                    1 => [
                        'name' => 'TatraCentrum',
                        'distance_m' => 376,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.148698,
                        'lon' => 17.109605,
                    ],
                ],
            ],
            939 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:46:22+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Miestny úrad, KVP',
                        'distance_m' => 185,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '19',
                            1 => '34',
                            2 => '36',
                            3 => '54',
                            4 => '55',
                            5 => '71',
                        ],
                        'lat' => 48.716784,
                        'lon' => 21.214251,
                    ],
                    1 => [
                        'name' => 'Poliklinika KVP',
                        'distance_m' => 328,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '19',
                            1 => '34',
                            2 => '36',
                            3 => '54',
                            4 => '55',
                            5 => '71',
                        ],
                        'lat' => 48.713599,
                        'lon' => 21.215354,
                    ],
                    2 => [
                        'name' => 'Cottbuská',
                        'distance_m' => 511,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '71',
                            1 => '72',
                        ],
                        'lat' => 48.712385,
                        'lon' => 21.217268,
                    ],
                ],
                'train_station' => [
                    'name' => 'Čermeľ',
                    'distance_m' => 3879,
                    'lat' => 48.749862,
                    'lon' => 21.228108,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 3847,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 73,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.716058,
                        'lon' => 21.215031,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 103,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.715278,
                        'lon' => 21.216295,
                    ],
                ],
            ],
            944 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:47:14+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kalvária',
                        'distance_m' => 65,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '147',
                        ],
                        'lat' => 48.15762,
                        'lon' => 17.098043,
                    ],
                    1 => [
                        'name' => 'Lesná',
                        'distance_m' => 481,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '147',
                        ],
                        'lat' => 48.159762,
                        'lon' => 17.094461,
                    ],
                    2 => [
                        'name' => 'Havlíčkova',
                        'distance_m' => 544,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '147',
                        ],
                        'lat' => 48.15404,
                        'lon' => 17.100484,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 592,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 2520,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 78,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.157736,
                        'lon' => 17.097875,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 224,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.158184,
                        'lon' => 17.101047,
                    ],
                ],
            ],
            945 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:47:57+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bernolákova brána',
                        'distance_m' => 189,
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
                        'lat' => 48.377844,
                        'lon' => 17.581699,
                    ],
                    1 => [
                        'name' => 'Orion',
                        'distance_m' => 209,
                        'walk_min' => 3,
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
                        'distance_m' => 549,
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
                        'lat' => 48.380902,
                        'lon' => 17.581663,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 832,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 704,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Zóna R4',
                        'distance_m' => 236,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.376882,
                        'lon' => 17.580906,
                    ],
                    1 => [
                        'name' => 'Zóna A',
                        'distance_m' => 294,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.375162,
                        'lon' => 17.584595,
                    ],
                ],
            ],
            948 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:48:32+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Tajovského, park',
                        'distance_m' => 375,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.738457,
                        'lon' => 19.136882,
                    ],
                    1 => [
                        'name' => 'Strieborné námestie',
                        'distance_m' => 684,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.737274,
                        'lon' => 19.141452,
                    ],
                ],
                'train_station' => [
                    'name' => 'Banská Bystrica',
                    'distance_m' => 2191,
                    'lat' => 48.734955,
                    'lon' => 19.163876,
                ],
                'bus_station' => [
                    'name' => 'Banská Bystrica, Autobusová stanica',
                    'distance_m' => 1831,
                    'lat' => 48.734819,
                    'lon' => 19.158926,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 85,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.736393,
                        'lon' => 19.134997,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 314,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.73513,
                        'lon' => 19.136814,
                    ],
                ],
            ],
            953 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:49:32+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bytovky',
                        'distance_m' => 465,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.628774,
                        'lon' => 22.097143,
                    ],
                ],
                'train_station' => [
                    'name' => 'Maťovce ŠRT',
                    'distance_m' => 7948,
                    'lat' => 48.55915,
                    'lon' => 22.129297,
                ],
                'bus_station' => [
                    'name' => 'Veľké Kapušany',
                    'distance_m' => 8005,
                    'lat' => 48.555161,
                    'lon' => 22.079422,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 56,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.626867,
                        'lon' => 22.092957,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 514,
                        'walk_min' => 7,
                        'fee' => 'free',
                        'lat' => 48.625717,
                        'lon' => 22.087912,
                    ],
                ],
            ],
            954 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:50:13+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Železníky, križovatka',
                        'distance_m' => 211,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                        ],
                        'lat' => 48.700712,
                        'lon' => 21.25067,
                    ],
                    1 => [
                        'name' => 'Pri prachárni, obchodné centrá',
                        'distance_m' => 238,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '16',
                            2 => '34',
                        ],
                        'lat' => 48.698897,
                        'lon' => 21.249484,
                    ],
                    2 => [
                        'name' => 'Alejová, gymnázium',
                        'distance_m' => 338,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                            1 => '34',
                            2 => '54',
                        ],
                        'lat' => 48.702634,
                        'lon' => 21.2468,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 2843,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, Autobusová stanica',
                    'distance_m' => 2649,
                    'lat' => 48.720456,
                    'lon' => 21.268011,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 104,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.700352,
                        'lon' => 21.24952,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 110,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.699759,
                        'lon' => 21.248975,
                    ],
                ],
            ],
            968 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:52:15+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vrútky, ev. kostol',
                        'distance_m' => 171,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '24',
                            1 => '25',
                        ],
                        'lat' => 49.113669,
                        'lon' => 18.916296,
                    ],
                    1 => [
                        'name' => 'Vrútky, Čachovský rad',
                        'distance_m' => 181,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '23',
                            1 => '24',
                            2 => '25',
                        ],
                        'lat' => 49.112629,
                        'lon' => 18.919765,
                    ],
                    2 => [
                        'name' => 'Vrútky, MsÚ',
                        'distance_m' => 195,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '23',
                            1 => '24',
                            2 => '25',
                        ],
                        'lat' => 49.113566,
                        'lon' => 18.920254,
                    ],
                ],
                'train_station' => [
                    'name' => 'Vrútky',
                    'distance_m' => 545,
                    'lat' => 49.114721,
                    'lon' => 18.925324,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Vrútky',
                    'distance_m' => 410,
                    'lat' => 49.114179,
                    'lon' => 18.92362,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 216,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 49.112157,
                        'lon' => 18.919606,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 244,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 49.113751,
                        'lon' => 18.920738,
                    ],
                ],
            ],
            977 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:53:21+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Cífer, Pác, Centrum',
                        'distance_m' => 288,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.304385,
                        'lon' => 17.519999,
                    ],
                    1 => [
                        'name' => 'Cífer, Pác, kostol',
                        'distance_m' => 684,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.307385,
                        'lon' => 17.517085,
                    ],
                ],
                'train_station' => [
                    'name' => 'Cífer',
                    'distance_m' => 3275,
                    'lat' => 48.323046,
                    'lon' => 17.486712,
                ],
                'bus_station' => [
                    'name' => 'Trnava, Autobusová stanica',
                    'distance_m' => 8815,
                    'lat' => 48.36965,
                    'lon' => 17.582085,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 305,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.302354,
                        'lon' => 17.515256,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 454,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 48.303618,
                        'lon' => 17.513893,
                    ],
                ],
            ],
        ];
    }
};
