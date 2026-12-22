<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — jedenásta dávka (21 miest zoradených podľa počtu eventov).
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
            1034 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:56:17+00:00',
                'stops' => [
                    0 => [
                        'name' => 'UJ / AST 02',
                        'distance_m' => 155,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '0',
                            1 => '13',
                            2 => '14',
                        ],
                        'lat' => 50.06038,
                        'lon' => 19.931677,
                    ],
                    1 => [
                        'name' => 'Filharmonia 04',
                        'distance_m' => 163,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 50.05976,
                        'lon' => 19.932646,
                    ],
                    2 => [
                        'name' => 'Filharmonia 03',
                        'distance_m' => 235,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '0',
                            1 => '10',
                            2 => '13',
                            3 => '18',
                            4 => '69',
                            5 => '74',
                            6 => '78',
                        ],
                        'lat' => 50.059177,
                        'lon' => 19.933099,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Kiss & Ride',
                        'distance_m' => 259,
                        'walk_min' => 4,
                        'fee' => 'free',
                        'lat' => 50.061907,
                        'lon' => 19.930834,
                    ],
                    1 => [
                        'name' => 'Parking franciszkanów',
                        'distance_m' => 438,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 50.058334,
                        'lon' => 19.936148,
                    ],
                ],
            ],
            1043 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:57:49+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Torre Cornacchie/Cassia',
                        'distance_m' => 730,
                        'walk_min' => 10,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '031',
                            1 => '201',
                            2 => 'n201',
                        ],
                        'lat' => 41.992721,
                        'lon' => 12.393914,
                    ],
                    1 => [
                        'name' => 'Cassia/Barbantini',
                        'distance_m' => 746,
                        'walk_min' => 10,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '031',
                            1 => '201',
                            2 => 'n201',
                        ],
                        'lat' => 41.992711,
                        'lon' => 12.394374,
                    ],
                ],
                'train_station' => [
                    'name' => 'La Storta',
                    'distance_m' => 1892,
                    'lat' => 42.002853,
                    'lon' => 12.380691,
                ],
                'bus_station' => [
                    'name' => 'Staz.ne La Giustiniana (FL3)',
                    'distance_m' => 1101,
                    'lat' => 41.985,
                    'lon' => 12.404174,
                ],
                'parking' => [
                ],
            ],
            1088 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:58:33+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Poltár, ZŠ',
                        'distance_m' => 415,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.431939,
                        'lon' => 19.793026,
                    ],
                    1 => [
                        'name' => 'Poltár, Ondrejovič',
                        'distance_m' => 515,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.437358,
                        'lon' => 19.792613,
                    ],
                ],
                'train_station' => [
                    'name' => 'Poltár',
                    'distance_m' => 621,
                    'lat' => 48.428722,
                    'lon' => 19.7954,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 105,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.43411,
                        'lon' => 19.796861,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 348,
                        'walk_min' => 5,
                        'fee' => 'free',
                        'lat' => 48.436697,
                        'lon' => 19.796844,
                    ],
                ],
            ],
            1098 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:00:10+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Mlynská',
                        'distance_m' => 184,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                        ],
                        'lat' => 48.610216,
                        'lon' => 21.718297,
                    ],
                    1 => [
                        'name' => 'Repná',
                        'distance_m' => 324,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                        ],
                        'lat' => 48.610453,
                        'lon' => 21.71576,
                    ],
                    2 => [
                        'name' => 'Trebišov,SNP juh',
                        'distance_m' => 444,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                        ],
                        'lat' => 48.612072,
                        'lon' => 21.718922,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trebišov',
                    'distance_m' => 2692,
                    'lat' => 48.632619,
                    'lon' => 21.711088,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Trebišov',
                    'distance_m' => 2675,
                    'lat' => 48.632729,
                    'lon' => 21.713386,
                ],
                'parking' => [
                ],
            ],
            1110 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:01:47+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Senica, Štefániková ul.',
                        'distance_m' => 124,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.681279,
                        'lon' => 17.374329,
                    ],
                    1 => [
                        'name' => 'Mestský úrad',
                        'distance_m' => 375,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.681388,
                        'lon' => 17.370201,
                    ],
                    2 => [
                        'name' => 'Senica, Vajanského ul. cintorín',
                        'distance_m' => 684,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.67715,
                        'lon' => 17.368429,
                    ],
                ],
                'train_station' => [
                    'name' => 'Senica',
                    'distance_m' => 3335,
                    'lat' => 48.66597,
                    'lon' => 17.334205,
                ],
                'bus_station' => [
                    'name' => 'Senica',
                    'distance_m' => 681,
                    'lat' => 48.682872,
                    'lon' => 17.365512,
                ],
                'parking' => [
                ],
            ],
            1111 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:03:09+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Sučany,OcÚ',
                        'distance_m' => 68,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.10082,
                        'lon' => 18.99125,
                    ],
                    1 => [
                        'name' => 'Sučany, Dom potravín',
                        'distance_m' => 244,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.098652,
                        'lon' => 18.990804,
                    ],
                    2 => [
                        'name' => 'Sučany,ZŠ',
                        'distance_m' => 439,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.098979,
                        'lon' => 18.995777,
                    ],
                ],
                'train_station' => [
                    'name' => 'Vrútky nákladná stanica',
                    'distance_m' => 3387,
                    'lat' => 49.108961,
                    'lon' => 18.94681,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Vrútky',
                    'distance_m' => 5171,
                    'lat' => 49.114179,
                    'lon' => 18.92362,
                ],
                'parking' => [
                ],
            ],
            1115 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:03:46+00:00',
                'stops' => [
                    0 => [
                        'name' => 'MŠ Hanulová',
                        'distance_m' => 221,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                        ],
                        'lat' => 48.941585,
                        'lon' => 20.566693,
                    ],
                    1 => [
                        'name' => 'Radnica',
                        'distance_m' => 273,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '4',
                            4 => '5',
                            5 => '7',
                            6 => '8',
                            7 => '9',
                            8 => '10',
                            9 => '12',
                            10 => '13',
                            11 => '15',
                        ],
                        'lat' => 48.944555,
                        'lon' => 20.567081,
                    ],
                    2 => [
                        'name' => 'Galéria',
                        'distance_m' => 326,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '4',
                            4 => '5',
                            5 => '7',
                            6 => '8',
                            7 => '9',
                            8 => '10',
                            9 => '12',
                            10 => '13',
                            11 => '14',
                            12 => '15',
                            13 => '16',
                        ],
                        'lat' => 48.94421,
                        'lon' => 20.565496,
                    ],
                ],
                'train_station' => [
                    'name' => 'Spišská Nová Ves',
                    'distance_m' => 1024,
                    'lat' => 48.950428,
                    'lon' => 20.560538,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Spišská Nová Ves',
                    'distance_m' => 1186,
                    'lat' => 48.949961,
                    'lon' => 20.556317,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 64,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.942478,
                        'lon' => 20.567777,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 74,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.943115,
                        'lon' => 20.568926,
                    ],
                ],
            ],
            1124 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:05:05+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Arco S. Nicola',
                        'distance_m' => 119,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '540',
                        ],
                        'lat' => 41.130714,
                        'lon' => 16.871153,
                    ],
                    1 => [
                        'name' => 'Santa Chiara',
                        'distance_m' => 256,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '50',
                        ],
                        'lat' => 41.130571,
                        'lon' => 16.867776,
                    ],
                    2 => [
                        'name' => 'S.Chiara Fronte',
                        'distance_m' => 284,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '50',
                        ],
                        'lat' => 41.130989,
                        'lon' => 16.867647,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bari Centrale (FAL)',
                    'distance_m' => 1324,
                    'lat' => 41.118461,
                    'lon' => 16.868134,
                ],
                'bus_station' => [
                    'name' => 'Terminal Bus Bari',
                    'distance_m' => 1545,
                    'lat' => 41.117017,
                    'lon' => 16.864637,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Piazza San Pietro',
                        'distance_m' => 286,
                        'walk_min' => 4,
                        'fee' => 'free',
                        'lat' => 41.132323,
                        'lon' => 16.87043,
                    ],
                    1 => [
                        'name' => 'Chiostro San Sabino',
                        'distance_m' => 304,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 41.12826,
                        'lon' => 16.86905,
                    ],
                ],
            ],
            1134 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:06:24+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Pribylina, požiarna zbrojnica',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.097143,
                        'lon' => 19.796347,
                    ],
                    1 => [
                        'name' => 'Pribylina, ZŠ',
                        'distance_m' => 476,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.092537,
                        'lon' => 19.794175,
                    ],
                ],
                'train_station' => [
                    'name' => 'Kráľova Lehota',
                    'distance_m' => 7781,
                    'lat' => 49.025644,
                    'lon' => 19.786514,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 423,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 49.097689,
                        'lon' => 19.800144,
                    ],
                ],
            ],
            1135 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:06:48+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vrbové ev. a v. kostol',
                        'distance_m' => 248,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.626892,
                        'lon' => 17.719551,
                    ],
                ],
                'train_station' => [
                    'name' => 'Piešťany',
                    'distance_m' => 7934,
                    'lat' => 48.59546,
                    'lon' => 17.814209,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Piešťany',
                    'distance_m' => 8002,
                    'lat' => 48.596787,
                    'lon' => 17.81627,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 118,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.627755,
                        'lon' => 17.718977,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 485,
                        'walk_min' => 7,
                        'fee' => null,
                        'lat' => 48.626534,
                        'lon' => 17.722897,
                    ],
                ],
            ],
            1139 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:09:25+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vrbové, nám.',
                        'distance_m' => 290,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.620415,
                        'lon' => 17.725177,
                    ],
                    1 => [
                        'name' => 'Vrbové, pod vežou',
                        'distance_m' => 368,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.621401,
                        'lon' => 17.722776,
                    ],
                    2 => [
                        'name' => 'Vrbové, Zigmundíkova ul.',
                        'distance_m' => 535,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.622103,
                        'lon' => 17.72614,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 153,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.619824,
                        'lon' => 17.722725,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 224,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.61816,
                        'lon' => 17.725465,
                    ],
                ],
            ],
            1142 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:10:12+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Poliklinika Východ',
                        'distance_m' => 155,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '17',
                            2 => '54',
                            3 => '55',
                            4 => '71',
                            5 => '72',
                        ],
                        'lat' => 48.739003,
                        'lon' => 21.28323,
                    ],
                    1 => [
                        'name' => 'Exnárova',
                        'distance_m' => 260,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                        ],
                        'lat' => 48.740179,
                        'lon' => 21.283907,
                    ],
                    2 => [
                        'name' => 'Zupkova',
                        'distance_m' => 625,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '17',
                            2 => '54',
                            3 => '55',
                            4 => '71',
                            5 => '72',
                        ],
                        'lat' => 48.733883,
                        'lon' => 21.285136,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 2140,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 2262,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 28,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.738533,
                        'lon' => 21.284767,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 28,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.738362,
                        'lon' => 21.284911,
                    ],
                ],
            ],
            1144 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:10:43+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Lorinčík',
                        'distance_m' => 184,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '20',
                            1 => '31',
                        ],
                        'lat' => 48.689873,
                        'lon' => 21.1927,
                    ],
                    1 => [
                        'name' => 'Lorinčík, Miestny úrad',
                        'distance_m' => 303,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '20',
                            1 => '31',
                        ],
                        'lat' => 48.68769,
                        'lon' => 21.195101,
                    ],
                    2 => [
                        'name' => 'Hríbová',
                        'distance_m' => 625,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.689765,
                        'lon' => 21.198692,
                    ],
                ],
                'train_station' => [
                    'name' => 'Barca',
                    'distance_m' => 6270,
                    'lat' => 48.679261,
                    'lon' => 21.276338,
                ],
                'bus_station' => [
                    'name' => 'Košice, Autobusová stanica',
                    'distance_m' => 6600,
                    'lat' => 48.720456,
                    'lon' => 21.268011,
                ],
                'parking' => [
                ],
            ],
            1145 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:12:14+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 258,
                        'walk_min' => 4,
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
                        'name' => 'Poštová',
                        'distance_m' => 321,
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
                    2 => [
                        'name' => 'Centrum',
                        'distance_m' => 351,
                        'walk_min' => 5,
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
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 106,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                    1 => [
                        'name' => 'Garáž Opera',
                        'distance_m' => 425,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.142206,
                        'lon' => 17.111313,
                    ],
                ],
            ],
            1147 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:13:17+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Divadlo Andreja Bagara',
                        'distance_m' => 153,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '7',
                            1 => '17',
                            2 => '30',
                        ],
                        'lat' => 48.31478,
                        'lon' => 18.087657,
                    ],
                    1 => [
                        'name' => 'Fraňa Mojtu',
                        'distance_m' => 333,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '4',
                            2 => '6',
                            3 => '7',
                            4 => '9',
                            5 => '10',
                            6 => '26',
                            7 => '27',
                        ],
                        'lat' => 48.312984,
                        'lon' => 18.091835,
                    ],
                    2 => [
                        'name' => 'Ďurková',
                        'distance_m' => 468,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '7',
                            1 => '17',
                            2 => '30',
                        ],
                        'lat' => 48.313821,
                        'lon' => 18.083405,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brána',
                    'distance_m' => 1357,
                    'lat' => 48.307968,
                    'lon' => 18.104562,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 1279,
                    'lat' => 48.303519,
                    'lon' => 18.08079,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko Hotel Zobor',
                        'distance_m' => 164,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.312653,
                        'lon' => 18.088666,
                    ],
                    1 => [
                        'name' => 'Parkovisko Capital',
                        'distance_m' => 291,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.313532,
                        'lon' => 18.085353,
                    ],
                ],
            ],
            1148 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:13:43+00:00',
                'stops' => [
                    0 => [
                        'name' => 'CENTRUM, Mlyny',
                        'distance_m' => 189,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '4',
                            3 => '6',
                            4 => '7',
                            5 => '8',
                            6 => '9',
                            7 => '10',
                            8 => '11',
                            9 => '12',
                            10 => '13',
                            11 => '14',
                            12 => '15',
                            13 => '18',
                            14 => '19',
                            15 => '21',
                            16 => '23',
                            17 => '24',
                            18 => '25',
                            19 => '26',
                            20 => '27',
                            21 => '32',
                            22 => '33',
                            23 => '35',
                        ],
                        'lat' => 48.308397,
                        'lon' => 18.084969,
                    ],
                    1 => [
                        'name' => 'Palárikova',
                        'distance_m' => 288,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '4',
                            2 => '6',
                            3 => '7',
                            4 => '9',
                            5 => '10',
                            6 => '26',
                            7 => '27',
                        ],
                        'lat' => 48.310015,
                        'lon' => 18.087443,
                    ],
                    2 => [
                        'name' => 'Párovská',
                        'distance_m' => 359,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '7',
                            1 => '17',
                            2 => '30',
                        ],
                        'lat' => 48.311296,
                        'lon' => 18.081332,
                    ],
                ],
                'train_station' => [
                    'name' => 'Nitra',
                    'distance_m' => 985,
                    'lat' => 48.301522,
                    'lon' => 18.07922,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 736,
                    'lat' => 48.303519,
                    'lon' => 18.08079,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Mlyny Nitra',
                        'distance_m' => 435,
                        'walk_min' => 6,
                        'fee' => 'free',
                        'lat' => 48.307108,
                        'lon' => 18.087031,
                    ],
                    1 => [
                        'name' => 'Parkovisko Capital',
                        'distance_m' => 541,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 48.313532,
                        'lon' => 18.085353,
                    ],
                ],
            ],
            1151 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:15:17+00:00',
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
            1152 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:15:45+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Centrum',
                        'distance_m' => 209,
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
                        'distance_m' => 233,
                        'walk_min' => 3,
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
                    2 => [
                        'name' => 'Suché mýto',
                        'distance_m' => 324,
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
                    'distance_m' => 1570,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1433,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            1153 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:16:43+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 46,
                        'walk_min' => 1,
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
                        'distance_m' => 148,
                        'walk_min' => 2,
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
                        'distance_m' => 231,
                        'walk_min' => 3,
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
                    'distance_m' => 1507,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1703,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            1155 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:18:08+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bánovce n.B.,MsP',
                        'distance_m' => 218,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.719581,
                        'lon' => 18.259987,
                    ],
                    1 => [
                        'name' => 'Bánovce n.B.,ZŠ Duklianska',
                        'distance_m' => 328,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.719477,
                        'lon' => 18.261247,
                    ],
                    2 => [
                        'name' => 'Bánovce n.B.,pod Lipou',
                        'distance_m' => 520,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.717184,
                        'lon' => 18.262535,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bánovce nad Bebravou',
                    'distance_m' => 487,
                    'lat' => 48.720295,
                    'lon' => 18.251297,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Bánovce n. B.',
                    'distance_m' => 462,
                    'lat' => 48.72198,
                    'lon' => 18.253101,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 173,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.720363,
                        'lon' => 18.257376,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 179,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.720026,
                        'lon' => 18.25913,
                    ],
                ],
            ],
            1160 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T12:18:41+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Batizovce, rázc.Gerlachov',
                        'distance_m' => 179,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.072316,
                        'lon' => 20.186583,
                    ],
                ],
                'train_station' => [
                    'name' => 'Svit',
                    'distance_m' => 1660,
                    'lat' => 49.060899,
                    'lon' => 20.198,
                ],
                'bus_station' => [
                    'name' => 'Čakáreň',
                    'distance_m' => 2129,
                    'lat' => 49.056911,
                    'lon' => 20.200385,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 90,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.073145,
                        'lon' => 20.186506,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 384,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 49.075471,
                        'lon' => 20.182781,
                    ],
                ],
            ],
        ];
    }
};
