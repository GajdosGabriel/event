<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — tretia dávka (30 miest zoradených podľa počtu eventov).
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
            123 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:54:45+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hlboká',
                        'distance_m' => 460,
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
                    1 => [
                        'name' => 'Zelený kríčok',
                        'distance_m' => 523,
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
                        ],
                        'lat' => 48.381405,
                        'lon' => 17.582867,
                    ],
                    2 => [
                        'name' => 'Trnava, Šrobárova',
                        'distance_m' => 534,
                        'walk_min' => 7,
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
                    'distance_m' => 1225,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 1148,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Zóna A',
                        'distance_m' => 95,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.380487,
                        'lon' => 17.589392,
                    ],
                    1 => [
                        'name' => 'Holiday Inn',
                        'distance_m' => 198,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.379263,
                        'lon' => 17.587294,
                    ],
                ],
            ],
            141 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:57:02+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Levoča, Košická brána',
                        'distance_m' => 59,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.027622,
                        'lon' => 20.594111,
                    ],
                    1 => [
                        'name' => 'Levoča,,Prešovská',
                        'distance_m' => 154,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.026924,
                        'lon' => 20.595607,
                    ],
                    2 => [
                        'name' => 'Košická',
                        'distance_m' => 168,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.02737,
                        'lon' => 20.592156,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 131,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 49.028105,
                        'lon' => 20.593515,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 191,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 49.027289,
                        'lon' => 20.596064,
                    ],
                ],
            ],
            143 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:49:07+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Čulenova',
                        'distance_m' => 255,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '37',
                            1 => '40',
                            2 => '50',
                            3 => '70',
                            4 => '78',
                            5 => '88',
                            6 => 'N33',
                        ],
                        'lat' => 48.143993,
                        'lon' => 17.122664,
                    ],
                    1 => [
                        'name' => 'Malá scéna',
                        'distance_m' => 286,
                        'walk_min' => 4,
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
                        'distance_m' => 348,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '40',
                            1 => '78',
                            2 => '90',
                        ],
                        'lat' => 48.142221,
                        'lon' => 17.123006,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'OD Bratislava',
                        'distance_m' => 470,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.145356,
                        'lon' => 17.115558,
                    ],
                    1 => [
                        'name' => 'Garáž Mamut',
                        'distance_m' => 493,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 48.147198,
                        'lon' => 17.120622,
                    ],
                ],
            ],
            721 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:59:25+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kollárova',
                        'distance_m' => 313,
                        'walk_min' => 4,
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
                        'distance_m' => 330,
                        'walk_min' => 5,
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
                        'distance_m' => 503,
                        'walk_min' => 7,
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
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Zóna A',
                        'distance_m' => 151,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.373945,
                        'lon' => 17.585733,
                    ],
                    1 => [
                        'name' => 'Zóna B',
                        'distance_m' => 331,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.373543,
                        'lon' => 17.583855,
                    ],
                ],
            ],
            751 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:00:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kasalova',
                        'distance_m' => 260,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '25',
                        ],
                        'lat' => 48.30007,
                        'lon' => 18.091929,
                    ],
                    1 => [
                        'name' => 'Záhradná',
                        'distance_m' => 273,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '25',
                        ],
                        'lat' => 48.297254,
                        'lon' => 18.094177,
                    ],
                    2 => [
                        'name' => '8. mája',
                        'distance_m' => 496,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '7',
                        ],
                        'lat' => 48.301155,
                        'lon' => 18.088564,
                    ],
                ],
                'train_station' => [
                    'name' => 'Nitra',
                    'distance_m' => 987,
                    'lat' => 48.301522,
                    'lon' => 18.07922,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 994,
                    'lat' => 48.303519,
                    'lon' => 18.08079,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Kalvária',
                        'distance_m' => 114,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.298988,
                        'lon' => 18.092033,
                    ],
                    1 => [
                        'name' => 'Hájovňa u Hoffera',
                        'distance_m' => 473,
                        'walk_min' => 6,
                        'fee' => 'free',
                        'lat' => 48.301195,
                        'lon' => 18.089142,
                    ],
                ],
            ],
            757 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:00:39+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nám. A. Hlinku',
                        'distance_m' => 155,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '6',
                        ],
                        'lat' => 49.079187,
                        'lon' => 19.299317,
                    ],
                    1 => [
                        'name' => 'Detský domov',
                        'distance_m' => 230,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '6',
                        ],
                        'lat' => 49.078113,
                        'lon' => 19.295603,
                    ],
                    2 => [
                        'name' => 'Galéria',
                        'distance_m' => 323,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '6',
                        ],
                        'lat' => 49.081432,
                        'lon' => 19.297538,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            763 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:02:23+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Lgt Tebaldi/Armata',
                        'distance_m' => 183,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '23',
                            1 => '280',
                            2 => 'n3d',
                        ],
                        'lat' => 41.894965,
                        'lon' => 12.468526,
                    ],
                    1 => [
                        'name' => 'C.so Vittorio Emanuele/Navona',
                        'distance_m' => 283,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '46',
                            1 => '62',
                            2 => '64',
                            3 => '916',
                            4 => '916F',
                            5 => 'n15',
                            6 => 'n46',
                            7 => 'n904',
                        ],
                        'lat' => 41.897037,
                        'lon' => 12.471746,
                    ],
                    2 => [
                        'name' => 'Chiesa Nuova',
                        'distance_m' => 309,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '40',
                            1 => '46',
                            2 => '62',
                            3 => '64',
                            4 => '190F',
                            5 => '916',
                            6 => '916F',
                            7 => 'n15',
                            8 => 'n46',
                            9 => 'n904',
                        ],
                        'lat' => 41.897522,
                        'lon' => 12.469538,
                    ],
                ],
                'train_station' => [
                    'name' => 'Roma San Pietro',
                    'distance_m' => 1306,
                    'lat' => 41.896049,
                    'lon' => 12.454452,
                ],
                'bus_station' => [
                    'name' => 'Paola',
                    'distance_m' => 649,
                    'lat' => 41.90003,
                    'lon' => 12.465507,
                ],
                'parking' => [
                ],
            ],
            787 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:48:19+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Liptovský Mikuláš, Okoličné, otočka',
                        'distance_m' => 74,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.073155,
                        'lon' => 19.65075,
                    ],
                    1 => [
                        'name' => 'Liptovský Mikuláš, Závažná Poruba, Luhy',
                        'distance_m' => 380,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.069914,
                        'lon' => 19.650228,
                    ],
                    2 => [
                        'name' => 'Liptovský Mikuláš, Okoličné, ZŠ',
                        'distance_m' => 423,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.075669,
                        'lon' => 19.65088,
                    ],
                ],
                'train_station' => [
                    'name' => 'Okoličné',
                    'distance_m' => 453,
                    'lat' => 49.07663,
                    'lon' => 19.651797,
                ],
                'bus_station' => [
                    'name' => 'Liptovský Mikuláš, AS',
                    'distance_m' => 3754,
                    'lat' => 49.0911,
                    'lon' => 19.60744,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 44,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.072919,
                        'lon' => 19.650809,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 131,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.072958,
                        'lon' => 19.651954,
                    ],
                ],
            ],
            806 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:50:58+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kasalova',
                        'distance_m' => 260,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '25',
                        ],
                        'lat' => 48.30007,
                        'lon' => 18.091929,
                    ],
                    1 => [
                        'name' => 'Záhradná',
                        'distance_m' => 273,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '25',
                        ],
                        'lat' => 48.297254,
                        'lon' => 18.094177,
                    ],
                    2 => [
                        'name' => '8. mája',
                        'distance_m' => 496,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '7',
                        ],
                        'lat' => 48.301155,
                        'lon' => 18.088564,
                    ],
                ],
                'train_station' => [
                    'name' => 'Nitra',
                    'distance_m' => 987,
                    'lat' => 48.301522,
                    'lon' => 18.07922,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 994,
                    'lat' => 48.303519,
                    'lon' => 18.08079,
                ],
                'parking' => [
                ],
            ],
            810 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:04:33+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nimnica, kúpele',
                        'distance_m' => 160,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.129005,
                        'lon' => 18.372168,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 149,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.129141,
                        'lon' => 18.372428,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 203,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 49.128835,
                        'lon' => 18.370785,
                    ],
                ],
            ],
            812 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:04:55+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nowa Biała Kościół',
                        'distance_m' => 118,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => 'A33',
                            1 => 'A61',
                            2 => 'A71',
                        ],
                        'lat' => 49.440012,
                        'lon' => 20.143765,
                    ],
                ],
                'train_station' => [
                    'name' => 'Szaflary',
                    'distance_m' => 9148,
                    'lat' => 49.440344,
                    'lon' => 20.017117,
                ],
                'bus_station' => [
                    'name' => 'Nowy Targ',
                    'distance_m' => 9654,
                    'lat' => 49.478108,
                    'lon' => 20.022985,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 50,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 49.440606,
                        'lon' => 20.144038,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 91,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.440359,
                        'lon' => 20.144288,
                    ],
                ],
            ],
            819 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:05:51+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zimný štadión',
                        'distance_m' => 286,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '43',
                        ],
                        'lat' => 48.987825,
                        'lon' => 21.2292,
                    ],
                    1 => [
                        'name' => 'Pod Kalváriou',
                        'distance_m' => 309,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '43',
                        ],
                        'lat' => 48.990976,
                        'lon' => 21.229726,
                    ],
                    2 => [
                        'name' => 'Ku Brezinám',
                        'distance_m' => 379,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '22',
                            1 => '27',
                        ],
                        'lat' => 48.987209,
                        'lon' => 21.224906,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            848 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:07:19+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Centrum',
                        'distance_m' => 285,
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
                        'name' => 'Poštová',
                        'distance_m' => 285,
                        'walk_min' => 4,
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
                        'name' => 'Kapucínska',
                        'distance_m' => 303,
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
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 50,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                    1 => [
                        'name' => 'Garáž Opera',
                        'distance_m' => 410,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.142206,
                        'lon' => 17.111313,
                    ],
                ],
            ],
            863 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:07:36+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hospodárska',
                        'distance_m' => 183,
                        'walk_min' => 3,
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
                    1 => [
                        'name' => 'Kollárova',
                        'distance_m' => 335,
                        'walk_min' => 5,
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
                    2 => [
                        'name' => 'Železničná stanica',
                        'distance_m' => 368,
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
                            5 => '6',
                            6 => '8',
                            7 => 'N1',
                        ],
                        'lat' => 48.370814,
                        'lon' => 17.584826,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Zóna D2',
                        'distance_m' => 204,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.371988,
                        'lon' => 17.585186,
                    ],
                    1 => [
                        'name' => 'Zóna B',
                        'distance_m' => 214,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.373543,
                        'lon' => 17.583855,
                    ],
                ],
            ],
            864 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:09:27+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Račianske mýto',
                        'distance_m' => 60,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                            2 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '21',
                            2 => '25',
                            3 => '32',
                            4 => '39',
                            5 => '40',
                            6 => '49',
                            7 => '59',
                            8 => '61',
                            9 => '63',
                            10 => '71',
                            11 => '163',
                            12 => '205',
                            13 => '209',
                            14 => '219',
                            15 => '245',
                            16 => '250',
                            17 => '251',
                            18 => '269',
                            19 => '299',
                            20 => 'N33',
                            21 => 'N55',
                            22 => 'N74',
                            23 => 'X3',
                        ],
                        'lat' => 48.156681,
                        'lon' => 17.122476,
                    ],
                    1 => [
                        'name' => 'Krížna',
                        'distance_m' => 261,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                            2 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                            2 => '21',
                            3 => '25',
                            4 => '37',
                            5 => '40',
                            6 => '68',
                            7 => '78',
                            8 => '205',
                            9 => '209',
                            10 => '219',
                            11 => '245',
                            12 => '250',
                            13 => '251',
                            14 => '269',
                            15 => '299',
                            16 => 'N33',
                            17 => 'N53',
                        ],
                        'lat' => 48.154927,
                        'lon' => 17.124,
                    ],
                    2 => [
                        'name' => 'Vazovova',
                        'distance_m' => 336,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.154417,
                        'lon' => 17.119886,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            874 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:10:24+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Rázusova',
                        'distance_m' => 158,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '27',
                        ],
                        'lat' => 49.223898,
                        'lon' => 18.731723,
                    ],
                    1 => [
                        'name' => 'Veľká okružná',
                        'distance_m' => 271,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.222754,
                        'lon' => 18.734689,
                    ],
                    2 => [
                        'name' => 'Hollého',
                        'distance_m' => 461,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '24',
                        ],
                        'lat' => 49.22778,
                        'lon' => 18.733043,
                    ],
                ],
                'train_station' => [
                    'name' => 'Žilina osobná stanica',
                    'distance_m' => 1053,
                    'lat' => 49.226848,
                    'lon' => 18.747267,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Žilina',
                    'distance_m' => 981,
                    'lat' => 49.224345,
                    'lon' => 18.746749,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 190,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 49.224806,
                        'lon' => 18.735267,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 310,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 49.223725,
                        'lon' => 18.736468,
                    ],
                ],
            ],
            890 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:11:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 58,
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
                        'distance_m' => 93,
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
                        'distance_m' => 274,
                        'walk_min' => 4,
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
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Garáž City',
                        'distance_m' => 188,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.145991,
                        'lon' => 17.103238,
                    ],
                    1 => [
                        'name' => 'Parkovisko CENTRUM - Veľký Kostol',
                        'distance_m' => 213,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.146926,
                        'lon' => 17.104729,
                    ],
                ],
            ],
            936 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:12:47+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Labicana',
                        'distance_m' => 104,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '8',
                            2 => '51',
                        ],
                        'lat' => 41.889846,
                        'lon' => 12.498035,
                    ],
                    1 => [
                        'name' => 'S. Giovanni in Laterano/S. Clemente',
                        'distance_m' => 116,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '85',
                            1 => '117',
                        ],
                        'lat' => 41.888758,
                        'lon' => 12.498494,
                    ],
                    2 => [
                        'name' => 'S. Giovanni in Laterano',
                        'distance_m' => 298,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '85',
                            1 => '117',
                        ],
                        'lat' => 41.888275,
                        'lon' => 12.500127,
                    ],
                ],
                'train_station' => [
                    'name' => 'Roma Termini',
                    'distance_m' => 1332,
                    'lat' => 41.900582,
                    'lon' => 12.502527,
                ],
                'bus_station' => [
                    'name' => 'Porta S. Giovanni (MA)',
                    'distance_m' => 911,
                    'lat' => 41.886721,
                    'lon' => 12.508027,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parking Labicana',
                        'distance_m' => 265,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 41.889232,
                        'lon' => 12.500097,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 329,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 41.887161,
                        'lon' => 12.495918,
                    ],
                ],
            ],
            963 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:14:02+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Riazanská',
                        'distance_m' => 120,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '151',
                            2 => 'N55',
                        ],
                        'lat' => 48.174388,
                        'lon' => 17.127483,
                    ],
                    1 => [
                        'name' => 'Sliačska',
                        'distance_m' => 193,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '151',
                        ],
                        'lat' => 48.172605,
                        'lon' => 17.126424,
                    ],
                    2 => [
                        'name' => 'Slovany',
                        'distance_m' => 308,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '50',
                            1 => '51',
                            2 => '98',
                            3 => '151',
                        ],
                        'lat' => 48.173047,
                        'lon' => 17.129349,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 2222,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 3017,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 36,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.174006,
                        'lon' => 17.126727,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 39,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.174054,
                        'lon' => 17.125936,
                    ],
                ],
            ],
            969 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:52:13+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Partizánske,Rímsko-katolícky kostol',
                        'distance_m' => 45,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.622962,
                        'lon' => 18.379843,
                    ],
                    1 => [
                        'name' => 'Partizánske,Rooseweltova ul. ZUČ',
                        'distance_m' => 261,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.62425,
                        'lon' => 18.381189,
                    ],
                    2 => [
                        'name' => 'Partizánske,Obuvnícka ul.',
                        'distance_m' => 501,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.625985,
                        'lon' => 18.381921,
                    ],
                ],
                'train_station' => [
                    'name' => 'Veľké Bielice',
                    'distance_m' => 2196,
                    'lat' => 48.624686,
                    'lon' => 18.349706,
                ],
                'bus_station' => [
                    'name' => 'Partizánske,AS',
                    'distance_m' => 938,
                    'lat' => 48.627539,
                    'lon' => 18.368923,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 69,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.622439,
                        'lon' => 18.380011,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 70,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.622263,
                        'lon' => 18.379419,
                    ],
                ],
            ],
            987 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:15:33+00:00',
                'stops' => [
                    0 => [
                        'name' => 'ZŠ Hradná',
                        'distance_m' => 525,
                        'walk_min' => 7,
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
                    'distance_m' => 1165,
                    'lat' => 49.139268,
                    'lon' => 20.423207,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1001 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:16:40+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Centrum',
                        'distance_m' => 156,
                        'walk_min' => 2,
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
                        'lat' => 48.14554,
                        'lon' => 17.113559,
                    ],
                    1 => [
                        'name' => 'Mariánska',
                        'distance_m' => 225,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '4',
                        ],
                        'lat' => 48.147399,
                        'lon' => 17.115527,
                    ],
                    2 => [
                        'name' => 'Vysoká',
                        'distance_m' => 269,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '9',
                        ],
                        'lat' => 48.148461,
                        'lon' => 17.112301,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'OD Bratislava',
                        'distance_m' => 273,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.145356,
                        'lon' => 17.115558,
                    ],
                    1 => [
                        'name' => 'TatraCentrum',
                        'distance_m' => 450,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.148698,
                        'lon' => 17.109605,
                    ],
                ],
            ],
            1017 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:52:45+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bernolákova brána',
                        'distance_m' => 296,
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
                        'distance_m' => 403,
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
                        'distance_m' => 476,
                        'walk_min' => 6,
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
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 942,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 833,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž u Kráľa Ľudovíta',
                        'distance_m' => 226,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.378748,
                        'lon' => 17.587169,
                    ],
                    1 => [
                        'name' => 'Holiday Inn',
                        'distance_m' => 269,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.379263,
                        'lon' => 17.587294,
                    ],
                ],
            ],
            1023 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:17:10+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Centrum Žitava',
                        'distance_m' => 148,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '101',
                        ],
                        'lat' => 48.387124,
                        'lon' => 18.384576,
                    ],
                    1 => [
                        'name' => 'Továrenská ul.',
                        'distance_m' => 339,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.387149,
                        'lon' => 18.38922,
                    ],
                    2 => [
                        'name' => 'Autobusová stanica',
                        'distance_m' => 475,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '101',
                        ],
                        'lat' => 48.385539,
                        'lon' => 18.390709,
                    ],
                ],
                'train_station' => [
                    'name' => 'Zlaté Moravce',
                    'distance_m' => 689,
                    'lat' => 48.385886,
                    'lon' => 18.376435,
                ],
                'bus_station' => [
                    'name' => 'Zlaté Moravce, Autobusová stanica',
                    'distance_m' => 467,
                    'lat' => 48.384107,
                    'lon' => 18.39104,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 161,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.386256,
                        'lon' => 18.38747,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 215,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.386133,
                        'lon' => 18.388023,
                    ],
                ],
            ],
            1031 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:17:52+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Slovenský rozhlas',
                        'distance_m' => 15,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.72171,
                        'lon' => 21.251948,
                    ],
                    1 => [
                        'name' => 'Múzeum obetí komunizmu',
                        'distance_m' => 165,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '17',
                            1 => '36',
                        ],
                        'lat' => 48.722856,
                        'lon' => 21.251673,
                    ],
                    2 => [
                        'name' => 'Hlavná pošta',
                        'distance_m' => 221,
                        'walk_min' => 3,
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
                        'lat' => 48.72196,
                        'lon' => 21.249724,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 1255,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 1136,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 49,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.721817,
                        'lon' => 21.25161,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 138,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.722274,
                        'lon' => 21.250886,
                    ],
                ],
            ],
            1053 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:53:24+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Rudolfa Mocka',
                        'distance_m' => 209,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '139',
                        ],
                        'lat' => 48.161493,
                        'lon' => 17.067309,
                    ],
                    1 => [
                        'name' => 'Cintorín Slávičie',
                        'distance_m' => 246,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '31',
                            1 => '39',
                            2 => '131',
                            3 => '139',
                            4 => 'N31',
                        ],
                        'lat' => 48.15838,
                        'lon' => 17.067835,
                    ],
                    2 => [
                        'name' => 'Nad vinicami',
                        'distance_m' => 435,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '139',
                        ],
                        'lat' => 48.159529,
                        'lon' => 17.062203,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 2942,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 4803,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 56,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.160333,
                        'lon' => 17.067224,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 56,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.15981,
                        'lon' => 17.066324,
                    ],
                ],
            ],
            1060 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:18:24+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hurbanova',
                        'distance_m' => 244,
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
                        'lat' => 49.225988,
                        'lon' => 18.740823,
                    ],
                    1 => [
                        'name' => 'Polícia',
                        'distance_m' => 418,
                        'walk_min' => 6,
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
                        'name' => 'Železničná stanica',
                        'distance_m' => 530,
                        'walk_min' => 7,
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
                            6 => '23',
                            7 => '24',
                            8 => '29',
                            9 => '30',
                            10 => '50',
                        ],
                        'lat' => 49.226906,
                        'lon' => 18.745052,
                    ],
                ],
                'train_station' => [
                    'name' => 'Žilina osobná stanica',
                    'distance_m' => 547,
                    'lat' => 49.226848,
                    'lon' => 18.747267,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Žilina',
                    'distance_m' => 427,
                    'lat' => 49.224345,
                    'lon' => 18.746749,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko OC Mirage',
                        'distance_m' => 150,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 49.225138,
                        'lon' => 18.739974,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 114,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 49.223839,
                        'lon' => 18.741973,
                    ],
                ],
            ],
            1077 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:19:18+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Trojica',
                        'distance_m' => 48,
                        'walk_min' => 1,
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
                        'distance_m' => 398,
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
                        'distance_m' => 421,
                        'walk_min' => 6,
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
                        'lat' => 49.000868,
                        'lon' => 21.236132,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Centrum Parking',
                        'distance_m' => 326,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.998184,
                        'lon' => 21.243015,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 133,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.999196,
                        'lon' => 21.23823,
                    ],
                ],
            ],
            1094 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:21:33+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Strieborné námestie',
                        'distance_m' => 375,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.737219,
                        'lon' => 19.142068,
                    ],
                    1 => [
                        'name' => 'Lazovná',
                        'distance_m' => 403,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.742072,
                        'lon' => 19.139707,
                    ],
                    2 => [
                        'name' => 'Jesenský vŕšok',
                        'distance_m' => 404,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.741459,
                        'lon' => 19.146305,
                    ],
                ],
                'train_station' => [
                    'name' => 'Banská Bystrica',
                    'distance_m' => 1654,
                    'lat' => 48.734955,
                    'lon' => 19.163876,
                ],
                'bus_station' => [
                    'name' => 'Banská Bystrica, Autobusová stanica',
                    'distance_m' => 1323,
                    'lat' => 48.734819,
                    'lon' => 19.158926,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 145,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.740936,
                        'lon' => 19.142505,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 311,
                        'walk_min' => 4,
                        'fee' => 'free',
                        'lat' => 48.741532,
                        'lon' => 19.140289,
                    ],
                ],
            ],
            1108 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T06:22:49+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Svätý Kríž, ZŠ',
                        'distance_m' => 293,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.051175,
                        'lon' => 19.534804,
                    ],
                    1 => [
                        'name' => 'Svätý Kríž, Matejka',
                        'distance_m' => 468,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.056117,
                        'lon' => 19.533362,
                    ],
                    2 => [
                        'name' => 'Svätý Kríž, Obecný úrad',
                        'distance_m' => 674,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.048413,
                        'lon' => 19.537207,
                    ],
                ],
                'train_station' => [
                    'name' => 'Výh. Paludza',
                    'distance_m' => 4339,
                    'lat' => 49.091014,
                    'lon' => 19.521289,
                ],
                'bus_station' => [
                    'name' => 'Liptovský Mikuláš, AS',
                    'distance_m' => 6708,
                    'lat' => 49.0911,
                    'lon' => 19.60744,
                ],
                'parking' => [
                ],
            ],
        ];
    }
};
