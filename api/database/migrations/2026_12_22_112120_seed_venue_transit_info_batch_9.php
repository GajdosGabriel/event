<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — deviata dávka (23 miest zoradených podľa počtu eventov).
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
            837 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:58:24+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Krivany, potraviny',
                        'distance_m' => 319,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.170907,
                        'lon' => 20.91053,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            930 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:00:15+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zlaté Klasy, Obecný úrad',
                        'distance_m' => 206,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '648',
                            1 => '649',
                            2 => '740',
                        ],
                        'lat' => 48.120277,
                        'lon' => 17.419878,
                    ],
                    1 => [
                        'name' => 'Zlaté Klasy, Centrum',
                        'distance_m' => 221,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '648',
                            1 => '649',
                            2 => '730',
                            3 => '740',
                        ],
                        'lat' => 48.117516,
                        'lon' => 17.421598,
                    ],
                ],
                'train_station' => [
                    'name' => 'Kvetoslavov',
                    'distance_m' => 8350,
                    'lat' => 48.055647,
                    'lon' => 17.359446,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Senec',
                    'distance_m' => 11525,
                    'lat' => 48.22124,
                    'lon' => 17.396487,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 245,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.119631,
                        'lon' => 17.422568,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 290,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.11695,
                        'lon' => 17.421625,
                    ],
                ],
            ],
            938 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:01:05+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Makuszyńskiego',
                        'distance_m' => 250,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '12',
                            1 => '18',
                        ],
                        'lat' => 49.286658,
                        'lon' => 19.957089,
                    ],
                    1 => [
                        'name' => 'Grunwaldzka Ornak',
                        'distance_m' => 394,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '12',
                            1 => '18',
                        ],
                        'lat' => 49.287701,
                        'lon' => 19.956061,
                    ],
                    2 => [
                        'name' => 'Grunwaldzka - Ornak',
                        'distance_m' => 414,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '18',
                        ],
                        'lat' => 49.287849,
                        'lon' => 19.956093,
                    ],
                ],
                'train_station' => [
                    'name' => 'Gubałówka - Stacja Dolna',
                    'distance_m' => 1714,
                    'lat' => 49.298454,
                    'lon' => 19.945348,
                ],
                'bus_station' => [
                    'name' => 'Dworzec autobusowy Zakopane',
                    'distance_m' => 1901,
                    'lat' => 49.301437,
                    'lon' => 19.96319,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parking Hotelu Belvedere',
                        'distance_m' => 95,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.285482,
                        'lon' => 19.956061,
                    ],
                    1 => [
                        'name' => 'Parking sklepu Biedronka',
                        'distance_m' => 575,
                        'walk_min' => 8,
                        'fee' => null,
                        'lat' => 49.288429,
                        'lon' => 19.959871,
                    ],
                ],
            ],
            999 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:02:01+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dunajská',
                        'distance_m' => 171,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => 'N61',
                        ],
                        'lat' => 48.145045,
                        'lon' => 17.11638,
                    ],
                    1 => [
                        'name' => 'Šafárikovo nám.',
                        'distance_m' => 298,
                        'walk_min' => 4,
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
                        'lat' => 48.141702,
                        'lon' => 17.115744,
                    ],
                    2 => [
                        'name' => 'Rajská',
                        'distance_m' => 331,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '60',
                            1 => '72',
                            2 => 'N61',
                        ],
                        'lat' => 48.146192,
                        'lon' => 17.116204,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1842,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 971,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'OD Bratislava',
                        'distance_m' => 225,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.145356,
                        'lon' => 17.115558,
                    ],
                    1 => [
                        'name' => 'Garáž Staré mesto',
                        'distance_m' => 336,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.142317,
                        'lon' => 17.113431,
                    ],
                ],
            ],
            1018 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:04:50+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Múzeum obetí komunizmu',
                        'distance_m' => 244,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '17',
                            1 => '36',
                        ],
                        'lat' => 48.723113,
                        'lon' => 21.251863,
                    ],
                    1 => [
                        'name' => 'Radnica Starého mesta',
                        'distance_m' => 329,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                            3 => '7',
                            4 => '9',
                            5 => '17',
                            6 => '19',
                            7 => '22',
                            8 => '36',
                        ],
                        'lat' => 48.725678,
                        'lon' => 21.252099,
                    ],
                    2 => [
                        'name' => 'Slovenský rozhlas',
                        'distance_m' => 364,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.72171,
                        'lon' => 21.251948,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 1112,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 1011,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                ],
            ],
            1037 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:07:03+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Pajštúnska',
                        'distance_m' => 258,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '92',
                            2 => '98',
                            3 => '99',
                            4 => 'N95',
                            5 => 'N99',
                        ],
                        'lat' => 48.110805,
                        'lon' => 17.107065,
                    ],
                    1 => [
                        'name' => 'Tupolevova',
                        'distance_m' => 349,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '98',
                            1 => 'N99',
                        ],
                        'lat' => 48.110872,
                        'lon' => 17.104561,
                    ],
                    2 => [
                        'name' => 'Kutlíkova',
                        'distance_m' => 476,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '83',
                            1 => '92',
                            2 => '98',
                            3 => '99',
                            4 => 'N95',
                        ],
                        'lat' => 48.110661,
                        'lon' => 17.111394,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 5157,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 4123,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 95,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.1129,
                        'lon' => 17.106261,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 183,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.112338,
                        'lon' => 17.105293,
                    ],
                ],
            ],
            1038 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:08:08+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bolešov, Mäsna',
                        'distance_m' => 60,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.986871,
                        'lon' => 18.158833,
                    ],
                ],
                'train_station' => [
                    'name' => 'Dubnica nad Váhom',
                    'distance_m' => 2374,
                    'lat' => 48.966446,
                    'lon' => 18.168072,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica',
                    'distance_m' => 5194,
                    'lat' => 48.993425,
                    'lon' => 18.229955,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 240,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.985965,
                        'lon' => 18.157376,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 351,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.985585,
                        'lon' => 18.156287,
                    ],
                ],
            ],
            1040 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:09:33+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Liptovský Mikuláš, Čs. brigády, ZŠ',
                        'distance_m' => 250,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.084073,
                        'lon' => 19.618629,
                    ],
                    1 => [
                        'name' => 'Liptovský Mikuláš, STOP SHOP',
                        'distance_m' => 385,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.081364,
                        'lon' => 19.618165,
                    ],
                    2 => [
                        'name' => 'Liptovský Mikuláš, centrum',
                        'distance_m' => 443,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.082517,
                        'lon' => 19.61143,
                    ],
                ],
                'train_station' => [
                    'name' => 'Liptovský Mikuláš',
                    'distance_m' => 1232,
                    'lat' => 49.092232,
                    'lon' => 19.605126,
                ],
                'bus_station' => [
                    'name' => 'Liptovský Mikuláš, AS',
                    'distance_m' => 1028,
                    'lat' => 49.0911,
                    'lon' => 19.60744,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 31,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.083787,
                        'lon' => 19.615611,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 71,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.083681,
                        'lon' => 19.616726,
                    ],
                ],
            ],
            1044 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:10:06+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dlhá ul. č.260',
                        'distance_m' => 36,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                        ],
                        'lat' => 48.676768,
                        'lon' => 17.3677,
                    ],
                    1 => [
                        'name' => 'Senica, Vajanského ul. cintorín',
                        'distance_m' => 50,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.67715,
                        'lon' => 17.368429,
                    ],
                    2 => [
                        'name' => 'Gymnázium',
                        'distance_m' => 500,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.676205,
                        'lon' => 17.36269,
                    ],
                ],
                'train_station' => [
                    'name' => 'Senica',
                    'distance_m' => 2765,
                    'lat' => 48.66597,
                    'lon' => 17.334205,
                ],
                'bus_station' => [
                    'name' => 'Senica',
                    'distance_m' => 688,
                    'lat' => 48.682872,
                    'lon' => 17.365512,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 246,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.678083,
                        'lon' => 17.366026,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 421,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 48.675725,
                        'lon' => 17.372247,
                    ],
                ],
            ],
            1045 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:10:25+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Divadlo Jonáša Záborského',
                        'distance_m' => 116,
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
                            12 => '22',
                            13 => '24',
                            14 => '27',
                            15 => '28',
                            16 => '29',
                            17 => '32',
                            18 => '36',
                            19 => '39',
                            20 => '41',
                            21 => '45',
                            22 => 'N2',
                        ],
                        'lat' => 48.993336,
                        'lon' => 21.244122,
                    ],
                    1 => [
                        'name' => 'Grešova',
                        'distance_m' => 238,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '10',
                            1 => '15',
                            2 => '19',
                            3 => '21',
                            4 => '29',
                        ],
                        'lat' => 48.993165,
                        'lon' => 21.24552,
                    ],
                    2 => [
                        'name' => 'Na Hlavnej',
                        'distance_m' => 268,
                        'walk_min' => 4,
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
                        'lat' => 48.995684,
                        'lon' => 21.242195,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 123,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.994384,
                        'lon' => 21.244222,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 181,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.994914,
                        'lon' => 21.24197,
                    ],
                ],
            ],
            1046 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:11:10+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Cintorín',
                        'distance_m' => 210,
                        'walk_min' => 3,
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
                        'lat' => 48.772848,
                        'lon' => 18.635152,
                    ],
                    1 => [
                        'name' => 'Pod skalou',
                        'distance_m' => 236,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '8',
                            2 => '40',
                            3 => '90',
                        ],
                        'lat' => 48.769896,
                        'lon' => 18.636804,
                    ],
                    2 => [
                        'name' => 'Vápenická II',
                        'distance_m' => 529,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                        ],
                        'lat' => 48.767679,
                        'lon' => 18.636999,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 189,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.772443,
                        'lon' => 18.634264,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 270,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.770257,
                        'lon' => 18.633049,
                    ],
                ],
            ],
            1052 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:12:00+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Štúrova č.d.294',
                        'distance_m' => 461,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.05695,
                        'lon' => 20.213133,
                    ],
                    1 => [
                        'name' => 'Štúrova č.d.286',
                        'distance_m' => 505,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.057447,
                        'lon' => 20.209732,
                    ],
                    2 => [
                        'name' => 'Ul. 9.mája',
                        'distance_m' => 675,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.058436,
                        'lon' => 20.213794,
                    ],
                ],
                'train_station' => [
                    'name' => 'Svit',
                    'distance_m' => 1228,
                    'lat' => 49.060899,
                    'lon' => 20.198,
                ],
                'bus_station' => [
                    'name' => 'Svit, aut.st.',
                    'distance_m' => 824,
                    'lat' => 49.056869,
                    'lon' => 20.200692,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 60,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.053695,
                        'lon' => 20.210515,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 66,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.053868,
                        'lon' => 20.211795,
                    ],
                ],
            ],
            1055 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:12:45+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nákupná',
                        'distance_m' => 241,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '67',
                            1 => 'N70',
                        ],
                        'lat' => 48.128724,
                        'lon' => 17.208193,
                    ],
                    1 => [
                        'name' => 'Šikmá',
                        'distance_m' => 321,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '70',
                        ],
                        'lat' => 48.127149,
                        'lon' => 17.203434,
                    ],
                    2 => [
                        'name' => 'Nem. P. Biskupice',
                        'distance_m' => 398,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '70',
                            1 => '725',
                            2 => '727',
                            3 => '737',
                            4 => '799',
                        ],
                        'lat' => 48.124357,
                        'lon' => 17.207202,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Korytnická',
                        'distance_m' => 478,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 48.130641,
                        'lon' => 17.207217,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 155,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.128011,
                        'lon' => 17.208064,
                    ],
                ],
            ],
            1056 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:13:12+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kokava nad Rimavicou, železničná stanica',
                        'distance_m' => 159,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.566942,
                        'lon' => 19.841929,
                    ],
                    1 => [
                        'name' => 'Kokava nad Rimavicou, námestie',
                        'distance_m' => 369,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.57032,
                        'lon' => 19.840925,
                    ],
                    2 => [
                        'name' => 'Kokava nad Rimavicou, Chorepa škola',
                        'distance_m' => 656,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.570701,
                        'lon' => 19.848524,
                    ],
                ],
                'train_station' => [
                    'name' => 'Kokava nad Rimavicou',
                    'distance_m' => 142,
                    'lat' => 48.566922,
                    'lon' => 19.841591,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1058 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:13:33+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Elektra',
                        'distance_m' => 183,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                            3 => '8',
                            4 => '14',
                            5 => '18',
                        ],
                        'lat' => 49.834824,
                        'lon' => 18.287646,
                    ],
                    1 => [
                        'name' => 'Stodolní',
                        'distance_m' => 294,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                            3 => '8',
                            4 => '14',
                            5 => '18',
                        ],
                        'lat' => 49.83657,
                        'lon' => 18.285933,
                    ],
                    2 => [
                        'name' => 'Výstaviště',
                        'distance_m' => 358,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '10',
                            2 => '12',
                            3 => '14',
                            4 => '99',
                        ],
                        'lat' => 49.83332,
                        'lon' => 18.29,
                    ],
                ],
                'train_station' => [
                    'name' => 'Ostrava hlavní nádraží',
                    'distance_m' => 2281,
                    'lat' => 49.850671,
                    'lon' => 18.267072,
                ],
                'bus_station' => [
                    'name' => 'Ostrava, ÚAN',
                    'distance_m' => 876,
                    'lat' => 49.83041,
                    'lon' => 18.280105,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 31,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 49.835906,
                        'lon' => 18.289311,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 100,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 49.835452,
                        'lon' => 18.289959,
                    ],
                ],
            ],
            1059 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:14:03+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kollárova',
                        'distance_m' => 186,
                        'walk_min' => 3,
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
                        'lat' => 48.372191,
                        'lon' => 17.589357,
                    ],
                    1 => [
                        'name' => 'Hospodárska',
                        'distance_m' => 318,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '6',
                            5 => '555',
                            6 => 'N1',
                        ],
                        'lat' => 48.372714,
                        'lon' => 17.584384,
                    ],
                    2 => [
                        'name' => 'Železničná stanica',
                        'distance_m' => 413,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '4',
                            4 => '5',
                            5 => '6',
                            6 => '8',
                            7 => 'N1',
                        ],
                        'lat' => 48.370814,
                        'lon' => 17.584826,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 425,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 432,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Zóna A',
                        'distance_m' => 228,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.373945,
                        'lon' => 17.585733,
                    ],
                    1 => [
                        'name' => 'Zóna D2',
                        'distance_m' => 281,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.371988,
                        'lon' => 17.585186,
                    ],
                ],
            ],
            1063 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:14:50+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Námestie Kráľovnej pokoja',
                        'distance_m' => 394,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '8',
                            2 => '12',
                            3 => '17',
                            4 => '29',
                            5 => '34',
                            6 => '38',
                            7 => '43',
                            8 => 'N1',
                            9 => 'N2',
                        ],
                        'lat' => 49.006726,
                        'lon' => 21.221519,
                    ],
                    1 => [
                        'name' => 'Volgogradská',
                        'distance_m' => 563,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '8',
                            2 => '12',
                            3 => '17',
                            4 => '29',
                            5 => '34',
                            6 => '38',
                            7 => '43',
                            8 => 'N1',
                            9 => 'N2',
                        ],
                        'lat' => 49.004207,
                        'lon' => 21.221023,
                    ],
                    2 => [
                        'name' => 'Mukačevská',
                        'distance_m' => 599,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '39',
                        ],
                        'lat' => 49.011028,
                        'lon' => 21.226281,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prešov',
                    'distance_m' => 3104,
                    'lat' => 48.983305,
                    'lon' => 21.248981,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 3077,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 250,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 49.006963,
                        'lon' => 21.223128,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 253,
                        'walk_min' => 4,
                        'fee' => 'free',
                        'lat' => 49.00855,
                        'lon' => 21.225792,
                    ],
                ],
            ],
            1064 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:15:44+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vodná',
                        'distance_m' => 400,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '13',
                            1 => '16',
                            2 => '25',
                            3 => '27',
                            4 => '29',
                            5 => '71',
                            6 => '72',
                        ],
                        'lat' => 48.724648,
                        'lon' => 21.260396,
                    ],
                    1 => [
                        'name' => 'Jakabov palác',
                        'distance_m' => 520,
                        'walk_min' => 7,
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
                        'name' => 'Slovenský rozhlas',
                        'distance_m' => 548,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.72171,
                        'lon' => 21.251948,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 835,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 722,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Ambassador',
                        'distance_m' => 396,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.725106,
                        'lon' => 21.256954,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 121,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.722259,
                        'lon' => 21.259165,
                    ],
                ],
            ],
            1065 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:16:17+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nevädzová',
                        'distance_m' => 63,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '66',
                            1 => '75',
                            2 => '96',
                            3 => 'N74',
                        ],
                        'lat' => 48.152225,
                        'lon' => 17.16447,
                    ],
                    1 => [
                        'name' => 'Gagarinova',
                        'distance_m' => 330,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '71',
                            1 => '72',
                            2 => '96',
                            3 => '196',
                            4 => '720',
                            5 => '725',
                            6 => '727',
                            7 => '737',
                            8 => '740',
                            9 => '798',
                            10 => '799',
                            11 => 'N72',
                        ],
                        'lat' => 48.150264,
                        'lon' => 17.16526,
                    ],
                    2 => [
                        'name' => 'DK Ružinov',
                        'distance_m' => 400,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '66',
                            1 => '96',
                            2 => 'N74',
                        ],
                        'lat' => 48.155278,
                        'lon' => 17.163187,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 4387,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 2767,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            1072 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:17:40+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hrabovská cesta',
                        'distance_m' => 179,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '5',
                        ],
                        'lat' => 49.081692,
                        'lon' => 19.281172,
                    ],
                    1 => [
                        'name' => 'Áčko',
                        'distance_m' => 284,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.081362,
                        'lon' => 19.282211,
                    ],
                    2 => [
                        'name' => 'Hrabovo,horáreň',
                        'distance_m' => 306,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.080246,
                        'lon' => 19.280064,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1080 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:19:10+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Turá Lúka, Jednota',
                        'distance_m' => 438,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.745059,
                        'lon' => 17.534968,
                    ],
                ],
                'train_station' => [
                    'name' => 'Myjava',
                    'distance_m' => 3264,
                    'lat' => 48.763767,
                    'lon' => 17.570901,
                ],
                'bus_station' => [
                    'name' => 'Myjava,,aut.st.',
                    'distance_m' => 2325,
                    'lat' => 48.752275,
                    'lon' => 17.567605,
                ],
                'parking' => [
                ],
            ],
            1084 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:20:05+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Sobotište, námestie',
                        'distance_m' => 374,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.731459,
                        'lon' => 17.405675,
                    ],
                    1 => [
                        'name' => 'Sobotište, transformátor',
                        'distance_m' => 533,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.736715,
                        'lon' => 17.40888,
                    ],
                ],
                'train_station' => [
                    'name' => 'Senica',
                    'distance_m' => 9252,
                    'lat' => 48.66597,
                    'lon' => 17.334205,
                ],
                'bus_station' => [
                    'name' => 'Senica',
                    'distance_m' => 6417,
                    'lat' => 48.682872,
                    'lon' => 17.365512,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 150,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.731855,
                        'lon' => 17.408652,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 221,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.731526,
                        'lon' => 17.407881,
                    ],
                ],
            ],
            1085 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:20:53+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Rožňava, AS',
                        'distance_m' => 160,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.659976,
                        'lon' => 20.534593,
                    ],
                    1 => [
                        'name' => 'Autobusová stanica',
                        'distance_m' => 188,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.660077,
                        'lon' => 20.534955,
                    ],
                    2 => [
                        'name' => '6',
                        'distance_m' => 240,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.660263,
                        'lon' => 20.535585,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 149,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.65932,
                        'lon' => 20.53315,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 161,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.660021,
                        'lon' => 20.531305,
                    ],
                ],
            ],
        ];
    }
};
