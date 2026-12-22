<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — šiesta dávka (27 miest zoradených podľa počtu eventov).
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
            159 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:44:18+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Braneckého',
                        'distance_m' => 335,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '8',
                            5 => '11',
                            6 => '13',
                            7 => '17',
                            8 => '22',
                            9 => '23',
                            10 => '28',
                        ],
                        'lat' => 48.89118,
                        'lon' => 18.037608,
                    ],
                    1 => [
                        'name' => 'Legionárska',
                        'distance_m' => 464,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '8',
                            5 => '11',
                            6 => '13',
                            7 => '17',
                            8 => '22',
                            9 => '23',
                            10 => '28',
                        ],
                        'lat' => 48.888066,
                        'lon' => 18.035458,
                    ],
                    2 => [
                        'name' => 'Gymnázium',
                        'distance_m' => 501,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '8',
                            5 => '11',
                            6 => '13',
                            7 => '22',
                            8 => '23',
                            9 => '28',
                        ],
                        'lat' => 48.892319,
                        'lon' => 18.036854,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trenčín',
                    'distance_m' => 1193,
                    'lat' => 48.896633,
                    'lon' => 18.052188,
                ],
                'bus_station' => [
                    'name' => 'Trenčín, aut. st.',
                    'distance_m' => 1118,
                    'lat' => 48.896068,
                    'lon' => 18.051576,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 138,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.890102,
                        'lon' => 18.04119,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 226,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.890679,
                        'lon' => 18.041669,
                    ],
                ],
            ],
            437 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:45:17+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hubeného',
                        'distance_m' => 74,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '75',
                            1 => '154',
                        ],
                        'lat' => 48.196375,
                        'lon' => 17.14012,
                    ],
                    1 => [
                        'name' => 'Kadnárova',
                        'distance_m' => 324,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '75',
                        ],
                        'lat' => 48.199131,
                        'lon' => 17.140934,
                    ],
                    2 => [
                        'name' => 'Pekná cesta',
                        'distance_m' => 385,
                        'walk_min' => 5,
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
                        'lat' => 48.195298,
                        'lon' => 17.143383,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 4889,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 5624,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 39,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.197086,
                        'lon' => 17.139684,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 89,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.196554,
                        'lon' => 17.140797,
                    ],
                ],
            ],
            724 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:47:15+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Alžbetina, Rektorát UPJŠ',
                        'distance_m' => 494,
                        'walk_min' => 7,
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
                        'distance_m' => 524,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.72171,
                        'lon' => 21.251948,
                    ],
                    2 => [
                        'name' => 'Jakabov palác',
                        'distance_m' => 534,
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
                        'lat' => 48.720773,
                        'lon' => 21.263387,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 856,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 733,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovací dom hotela DoubleTree',
                        'distance_m' => 545,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 48.717923,
                        'lon' => 21.260878,
                    ],
                    1 => [
                        'name' => 'Ambassador',
                        'distance_m' => 546,
                        'walk_min' => 7,
                        'fee' => null,
                        'lat' => 48.725106,
                        'lon' => 21.256954,
                    ],
                ],
            ],
            735 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:48:01+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dunajská',
                        'distance_m' => 236,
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
                        'distance_m' => 249,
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
                        'name' => 'Malá scéna',
                        'distance_m' => 308,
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
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'OD Bratislava',
                        'distance_m' => 299,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.145356,
                        'lon' => 17.115558,
                    ],
                    1 => [
                        'name' => 'Garáž Staré mesto',
                        'distance_m' => 340,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.142317,
                        'lon' => 17.113431,
                    ],
                ],
            ],
            744 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:49:02+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Jarovce',
                        'distance_m' => 271,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '90',
                            1 => '91',
                            2 => '191',
                            3 => 'N91',
                        ],
                        'lat' => 48.066239,
                        'lon' => 17.114365,
                    ],
                    1 => [
                        'name' => 'Ovocná',
                        'distance_m' => 539,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '90',
                            1 => '91',
                            2 => '191',
                            3 => 'N91',
                        ],
                        'lat' => 48.063984,
                        'lon' => 17.117323,
                    ],
                    2 => [
                        'name' => 'Píla',
                        'distance_m' => 745,
                        'walk_min' => 10,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '90',
                            1 => '91',
                            2 => '191',
                            3 => 'N91',
                        ],
                        'lat' => 48.069555,
                        'lon' => 17.116615,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 10436,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 9162,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 153,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.064809,
                        'lon' => 17.113345,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 488,
                        'walk_min' => 7,
                        'fee' => 'free',
                        'lat' => 48.063976,
                        'lon' => 17.116742,
                    ],
                ],
            ],
            779 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:50:29+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zákamenné,Mrzáčka',
                        'distance_m' => 309,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.390428,
                        'lon' => 19.271588,
                    ],
                    1 => [
                        'name' => 'Zákamenné,Michalica',
                        'distance_m' => 541,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.38567,
                        'lon' => 19.276685,
                    ],
                ],
                'train_station' => [
                    'name' => 'Tanečník',
                    'distance_m' => 8194,
                    'lat' => 49.385463,
                    'lon' => 19.161471,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 80,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.388896,
                        'lon' => 19.273897,
                    ],
                ],
            ],
            797 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:52:07+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Čadca, Palárikova',
                        'distance_m' => 260,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.438177,
                        'lon' => 18.783077,
                    ],
                    1 => [
                        'name' => 'Čadca, Gočárova',
                        'distance_m' => 419,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.43759,
                        'lon' => 18.780472,
                    ],
                    2 => [
                        'name' => 'Čadca, námestie',
                        'distance_m' => 436,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '203',
                            1 => '207',
                        ],
                        'lat' => 49.43689,
                        'lon' => 18.789745,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            800 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:53:08+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hlohovec,,Hlohová ul.',
                        'distance_m' => 211,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.428544,
                        'lon' => 17.796626,
                    ],
                    1 => [
                        'name' => 'Nábrežie A.Hlinku',
                        'distance_m' => 316,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                        ],
                        'lat' => 48.427717,
                        'lon' => 17.791099,
                    ],
                    2 => [
                        'name' => 'Podzámska ul.',
                        'distance_m' => 421,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                        ],
                        'lat' => 48.424969,
                        'lon' => 17.795142,
                    ],
                ],
                'train_station' => [
                    'name' => 'Hlohovec',
                    'distance_m' => 1098,
                    'lat' => 48.433304,
                    'lon' => 17.807029,
                ],
                'bus_station' => [
                    'name' => 'Hlohovec, AS',
                    'distance_m' => 1056,
                    'lat' => 48.433951,
                    'lon' => 17.805614,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 100,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.427346,
                        'lon' => 17.793972,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 125,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.427604,
                        'lon' => 17.793271,
                    ],
                ],
            ],
            807 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:55:38+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hasičská',
                        'distance_m' => 320,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                            3 => '8',
                            4 => '11',
                            5 => '22',
                            6 => '23',
                            7 => '28',
                        ],
                        'lat' => 48.896203,
                        'lon' => 18.040656,
                    ],
                    1 => [
                        'name' => 'Hasičská ul.',
                        'distance_m' => 360,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.896328,
                        'lon' => 18.039904,
                    ],
                    2 => [
                        'name' => 'Gymnázium',
                        'distance_m' => 489,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '5',
                            4 => '8',
                            5 => '11',
                            6 => '13',
                            7 => '22',
                            8 => '23',
                            9 => '28',
                        ],
                        'lat' => 48.892319,
                        'lon' => 18.036854,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trenčín',
                    'distance_m' => 831,
                    'lat' => 48.896633,
                    'lon' => 18.052188,
                ],
                'bus_station' => [
                    'name' => 'Trenčín, aut. st.',
                    'distance_m' => 768,
                    'lat' => 48.896068,
                    'lon' => 18.051576,
                ],
                'parking' => [
                ],
            ],
            813 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:56:34+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kremnica, autobusová stanica',
                        'distance_m' => 393,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.70376,
                        'lon' => 18.915561,
                    ],
                    1 => [
                        'name' => 'Kremnica, OSP',
                        'distance_m' => 445,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.70498,
                        'lon' => 18.922069,
                    ],
                    2 => [
                        'name' => 'Kremnica,Technické služby',
                        'distance_m' => 566,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.710267,
                        'lon' => 18.916697,
                    ],
                ],
                'train_station' => [
                    'name' => 'Kremnica',
                    'distance_m' => 1082,
                    'lat' => 48.697506,
                    'lon' => 18.924101,
                ],
                'bus_station' => [
                    'name' => 'Kremnica',
                    'distance_m' => 306,
                    'lat' => 48.70382,
                    'lon' => 18.91563,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Jeleň',
                        'distance_m' => 516,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 48.70253,
                        'lon' => 18.917789,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 208,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.704955,
                        'lon' => 18.916458,
                    ],
                ],
            ],
            814 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:57:42+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Sládkovičova',
                        'distance_m' => 110,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '4',
                        ],
                        'lat' => 49.064688,
                        'lon' => 19.304623,
                    ],
                    1 => [
                        'name' => 'Baničné',
                        'distance_m' => 284,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '4',
                        ],
                        'lat' => 49.065809,
                        'lon' => 19.302311,
                    ],
                    2 => [
                        'name' => 'Šoltésovej',
                        'distance_m' => 379,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '4',
                        ],
                        'lat' => 49.06174,
                        'lon' => 19.306092,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 40,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.064148,
                        'lon' => 19.304319,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 169,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 49.062839,
                        'lon' => 19.303995,
                    ],
                ],
            ],
            815 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:58:11+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Lipt. Mikuláš, AS, výstup',
                        'distance_m' => 10,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.091,
                        'lon' => 19.606306,
                    ],
                    1 => [
                        'name' => 'Liptovský Mikuláš, AS',
                        'distance_m' => 31,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '915',
                        ],
                        'lat' => 49.091116,
                        'lon' => 19.60646,
                    ],
                    2 => [
                        'name' => 'Liptovský Mikuláš, Komenského, MŠ',
                        'distance_m' => 430,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.088128,
                        'lon' => 19.604319,
                    ],
                ],
                'train_station' => [
                    'name' => 'Liptovský Mikuláš',
                    'distance_m' => 163,
                    'lat' => 49.092232,
                    'lon' => 19.605126,
                ],
                'bus_station' => [
                    'name' => 'Liptovský Mikuláš, AS',
                    'distance_m' => 90,
                    'lat' => 49.0911,
                    'lon' => 19.60744,
                ],
                'parking' => [
                ],
            ],
            822 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:00:18+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Janáčkovo divadlo',
                        'distance_m' => 139,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '67',
                        ],
                        'lat' => 49.197884,
                        'lon' => 16.610458,
                    ],
                    1 => [
                        'name' => 'Náměstí Svobody',
                        'distance_m' => 239,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                        ],
                        'lat' => 49.19586,
                        'lon' => 16.608,
                    ],
                    2 => [
                        'name' => 'Česká',
                        'distance_m' => 265,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                            2 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '4',
                            2 => '5',
                            3 => '6',
                            4 => '9',
                            5 => '10',
                            6 => '12',
                            7 => '29',
                            8 => '32',
                            9 => '34',
                            10 => '36',
                            11 => '80',
                        ],
                        'lat' => 49.197502,
                        'lon' => 16.607289,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brno hlavní nádraží',
                    'distance_m' => 733,
                    'lat' => 49.190666,
                    'lon' => 16.613257,
                ],
                'bus_station' => [
                    'name' => 'Autobusové nádraží Grand',
                    'distance_m' => 502,
                    'lat' => 49.193423,
                    'lon' => 16.614443,
                ],
                'parking' => [
                ],
            ],
            825 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:01:07+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Colosseo-Fori Imperiali (MB-MC)',
                        'distance_m' => 114,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '51',
                            1 => '75',
                            2 => '85',
                            3 => '87',
                            4 => '117',
                            5 => '118',
                        ],
                        'lat' => 41.891061,
                        'lon' => 12.492191,
                    ],
                    1 => [
                        'name' => 'Celio Vibenna',
                        'distance_m' => 139,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '75',
                            1 => '81',
                            2 => '85',
                            3 => '87',
                            4 => '118',
                            5 => 'C3',
                            6 => 'n3d',
                        ],
                        'lat' => 41.889308,
                        'lon' => 12.492804,
                    ],
                    2 => [
                        'name' => 'Colosseo/Salvi N.',
                        'distance_m' => 183,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '8',
                        ],
                        'lat' => 41.889807,
                        'lon' => 12.49404,
                    ],
                ],
                'train_station' => [
                    'name' => 'Roma Termini',
                    'distance_m' => 1422,
                    'lat' => 41.900582,
                    'lon' => 12.502527,
                ],
                'bus_station' => [
                    'name' => 'P.za Venezia',
                    'distance_m' => 1007,
                    'lat' => 41.894793,
                    'lon' => 12.481851,
                ],
                'parking' => [
                ],
            ],
            830 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:02:22+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Rajská',
                        'distance_m' => 56,
                        'walk_min' => 1,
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
                    1 => [
                        'name' => 'Mariánska',
                        'distance_m' => 123,
                        'walk_min' => 2,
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
                        'name' => 'Dunajská',
                        'distance_m' => 215,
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
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1555,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 931,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            838 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:04:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Piazza del Comune',
                        'distance_m' => 225,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 43.070834,
                        'lon' => 12.615462,
                    ],
                    1 => [
                        'name' => 'Piazza Santa Chiara',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 43.069463,
                        'lon' => 12.617003,
                    ],
                    2 => [
                        'name' => 'P.za S. Chiara',
                        'distance_m' => 343,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 43.069795,
                        'lon' => 12.617612,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Mojano',
                        'distance_m' => 191,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 43.068361,
                        'lon' => 12.615387,
                    ],
                    1 => [
                        'name' => 'Giacomo Matteotti',
                        'distance_m' => 515,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 43.069965,
                        'lon' => 12.619288,
                    ],
                ],
            ],
            839 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:05:32+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Egressy út / Stefánia út',
                        'distance_m' => 263,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '75',
                            1 => '77',
                            2 => '941',
                        ],
                        'lat' => 47.504544,
                        'lon' => 19.09987,
                    ],
                    1 => [
                        'name' => 'Gumigyár',
                        'distance_m' => 510,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '73',
                            1 => '80',
                            2 => '908',
                            3 => '908A',
                            4 => '931',
                            5 => '969',
                            6 => '980',
                            7 => '992',
                            8 => '997',
                        ],
                        'lat' => 47.499732,
                        'lon' => 19.09592,
                    ],
                    2 => [
                        'name' => 'Szobránc köz',
                        'distance_m' => 544,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '75',
                            1 => '77',
                        ],
                        'lat' => 47.503369,
                        'lon' => 19.103824,
                    ],
                ],
                'train_station' => [
                    'name' => 'Budapest-Keleti',
                    'distance_m' => 1099,
                    'lat' => 47.500412,
                    'lon' => 19.08398,
                ],
                'bus_station' => [
                    'name' => 'Stadion autóbusz-állomás',
                    'distance_m' => 714,
                    'lat' => 47.50141,
                    'lon' => 19.107219,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkolósáv buszoknak',
                        'distance_m' => 334,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 47.501153,
                        'lon' => 19.095986,
                    ],
                    1 => [
                        'name' => 'Autóbusz-parkoló',
                        'distance_m' => 540,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 47.502271,
                        'lon' => 19.103671,
                    ],
                ],
            ],
            840 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:06:38+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Červený Kláštor, múzeum',
                        'distance_m' => 175,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.397466,
                        'lon' => 20.417737,
                    ],
                    1 => [
                        'name' => 'Červený Kláštor, lávka',
                        'distance_m' => 571,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.3955,
                        'lon' => 20.413336,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            849 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:08:05+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 284,
                        'walk_min' => 4,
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
                        'distance_m' => 380,
                        'walk_min' => 5,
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
                        'distance_m' => 388,
                        'walk_min' => 5,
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
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 345,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                    1 => [
                        'name' => 'Garáž Opera',
                        'distance_m' => 480,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.142206,
                        'lon' => 17.111313,
                    ],
                ],
            ],
            855 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:08:55+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zákamenné,OcÚ',
                        'distance_m' => 138,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.387322,
                        'lon' => 19.296601,
                    ],
                    1 => [
                        'name' => 'Zákamenné,Podkamenné',
                        'distance_m' => 369,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.384825,
                        'lon' => 19.295458,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 100,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.386925,
                        'lon' => 19.295821,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 435,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 49.389892,
                        'lon' => 19.292065,
                    ],
                ],
            ],
            857 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:09:39+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Liptovský Mikuláš, Hollého, KD',
                        'distance_m' => 251,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.083927,
                        'lon' => 19.609955,
                    ],
                    1 => [
                        'name' => 'Liptovský Mikuláš, centrum',
                        'distance_m' => 363,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.082517,
                        'lon' => 19.61143,
                    ],
                    2 => [
                        'name' => 'Liptovský Mikuláš, Hodžova, gymnázium',
                        'distance_m' => 414,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.087766,
                        'lon' => 19.610116,
                    ],
                ],
                'train_station' => [
                    'name' => 'Liptovský Mikuláš',
                    'distance_m' => 942,
                    'lat' => 49.092232,
                    'lon' => 19.605126,
                ],
                'bus_station' => [
                    'name' => 'Liptovský Mikuláš, AS',
                    'distance_m' => 749,
                    'lat' => 49.0911,
                    'lon' => 19.60744,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 128,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.085338,
                        'lon' => 19.613421,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 138,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.086054,
                        'lon' => 19.612404,
                    ],
                ],
            ],
            867 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:10:19+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bardejovské Kúpele',
                        'distance_m' => 391,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '5',
                        ],
                        'lat' => 49.326914,
                        'lon' => 21.274193,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 561,
                        'walk_min' => 8,
                        'fee' => 'paid',
                        'lat' => 49.326344,
                        'lon' => 21.275888,
                    ],
                ],
            ],
            868 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:10:55+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Trenčín, Závažie Jednota',
                        'distance_m' => 349,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.901652,
                        'lon' => 18.037275,
                    ],
                    1 => [
                        'name' => 'Istebnícka',
                        'distance_m' => 599,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '13',
                        ],
                        'lat' => 48.903014,
                        'lon' => 18.031225,
                    ],
                    2 => [
                        'name' => 'Trenčín, Istebnícka, cint.',
                        'distance_m' => 671,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.908499,
                        'lon' => 18.03432,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trenčín-Zlatovce',
                    'distance_m' => 1150,
                    'lat' => 48.900645,
                    'lon' => 18.022745,
                ],
                'bus_station' => [
                    'name' => 'Trenčín, aut. st.',
                    'distance_m' => 1364,
                    'lat' => 48.896068,
                    'lon' => 18.051576,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 321,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.904642,
                        'lon' => 18.040977,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 469,
                        'walk_min' => 6,
                        'fee' => 'free',
                        'lat' => 48.905066,
                        'lon' => 18.042484,
                    ],
                ],
            ],
            878 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:11:56+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Grešova',
                        'distance_m' => 95,
                        'walk_min' => 2,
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
                    1 => [
                        'name' => 'Divadlo Jonáša Záborského',
                        'distance_m' => 146,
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
                    2 => [
                        'name' => 'Kapitána Nálepku',
                        'distance_m' => 205,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '13',
                            1 => '36',
                            2 => '42',
                            3 => '43',
                            4 => '44',
                            5 => '46',
                        ],
                        'lat' => 48.992672,
                        'lon' => 21.246875,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prešov',
                    'distance_m' => 1199,
                    'lat' => 48.983305,
                    'lon' => 21.248981,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 1114,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 65,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.993866,
                        'lon' => 21.246233,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 120,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.993963,
                        'lon' => 21.246834,
                    ],
                ],
            ],
            883 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:13:20+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dedinky, lanovka',
                        'distance_m' => 68,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.86323,
                        'lon' => 20.385676,
                    ],
                    1 => [
                        'name' => 'Dedinky, kostol',
                        'distance_m' => 684,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.86653,
                        'lon' => 20.380859,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            887 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:15:10+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Luník IX, sídlisko',
                        'distance_m' => 355,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.699193,
                        'lon' => 21.220438,
                    ],
                    1 => [
                        'name' => 'Luník IX, rázcestie',
                        'distance_m' => 381,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '34',
                        ],
                        'lat' => 48.699657,
                        'lon' => 21.223529,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 4416,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, Autobusová stanica',
                    'distance_m' => 4239,
                    'lat' => 48.720456,
                    'lon' => 21.268011,
                ],
                'parking' => [
                ],
            ],
            891 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T08:16:26+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Černová',
                        'distance_m' => 280,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                        ],
                        'lat' => 49.092968,
                        'lon' => 19.258935,
                    ],
                    1 => [
                        'name' => 'Pri Váhu',
                        'distance_m' => 609,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                        ],
                        'lat' => 49.091488,
                        'lon' => 19.26399,
                    ],
                    2 => [
                        'name' => 'Černová,štadión',
                        'distance_m' => 664,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                        ],
                        'lat' => 49.095877,
                        'lon' => 19.255477,
                    ],
                ],
                'train_station' => [
                    'name' => 'Ružomberok - Hlavná stanica',
                    'distance_m' => 3958,
                    'lat' => 49.082258,
                    'lon' => 19.309896,
                ],
                'bus_station' => [
                    'name' => 'Ružomberok, autobusová stanica',
                    'distance_m' => 3731,
                    'lat' => 49.083629,
                    'lon' => 19.307204,
                ],
                'parking' => [
                ],
            ],
        ];
    }
};
