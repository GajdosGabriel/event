<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — ôsma dávka (25 miest zoradených podľa počtu eventov).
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
            820 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:27:43+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Mestský park',
                        'distance_m' => 183,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '35',
                        ],
                        'lat' => 48.319198,
                        'lon' => 18.085594,
                    ],
                    1 => [
                        'name' => 'Divadlo Andreja Bagara',
                        'distance_m' => 460,
                        'walk_min' => 6,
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
                    2 => [
                        'name' => 'Predmostie',
                        'distance_m' => 545,
                        'walk_min' => 7,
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
                        'lat' => 48.3166,
                        'lon' => 18.092178,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brána',
                    'distance_m' => 1736,
                    'lat' => 48.307968,
                    'lon' => 18.104562,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 1684,
                    'lat' => 48.303519,
                    'lon' => 18.08079,
                ],
                'parking' => [
                ],
            ],
            886 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:31:11+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Senato',
                        'distance_m' => 99,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '30',
                            1 => '70',
                            2 => '81',
                            3 => '87',
                            4 => '492',
                            5 => '628',
                            6 => 'n70',
                            7 => 'n913',
                        ],
                        'lat' => 41.900291,
                        'lon' => 12.473881,
                    ],
                    1 => [
                        'name' => 'Zanardelli',
                        'distance_m' => 156,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '30',
                            1 => '70',
                            2 => '81',
                            3 => '87',
                            4 => '492',
                            5 => '628',
                            6 => 'C3',
                            7 => 'n70',
                            8 => 'n201',
                            9 => 'n913',
                        ],
                        'lat' => 41.901114,
                        'lon' => 12.472184,
                    ],
                    2 => [
                        'name' => 'Lgt Marzio',
                        'distance_m' => 231,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '70',
                            1 => '81',
                            2 => '87',
                            3 => '280',
                            4 => '492',
                            5 => '628',
                            6 => '990',
                            7 => 'n70',
                            8 => 'n913',
                        ],
                        'lat' => 41.90248,
                        'lon' => 12.472721,
                    ],
                ],
                'train_station' => [
                    'name' => 'Flaminio',
                    'distance_m' => 1363,
                    'lat' => 41.913065,
                    'lon' => 12.476464,
                ],
                'bus_station' => [
                    'name' => 'Paola',
                    'distance_m' => 685,
                    'lat' => 41.90003,
                    'lon' => 12.465507,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parlamento Parking',
                        'distance_m' => 291,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 41.90248,
                        'lon' => 12.475645,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 196,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 41.90012,
                        'lon' => 12.475191,
                    ],
                ],
            ],
            889 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:31:39+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Žatevná',
                        'distance_m' => 379,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '26',
                            1 => '27',
                            2 => '83',
                            3 => 'N34',
                        ],
                        'lat' => 48.1887,
                        'lon' => 17.028625,
                    ],
                    1 => [
                        'name' => 'Tranovského',
                        'distance_m' => 389,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '27',
                        ],
                        'lat' => 48.192074,
                        'lon' => 17.024863,
                    ],
                    2 => [
                        'name' => 'Štepná',
                        'distance_m' => 398,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '26',
                            1 => '27',
                            2 => '83',
                            3 => 'N34',
                        ],
                        'lat' => 48.190907,
                        'lon' => 17.028156,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 6939,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 9032,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 203,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.187821,
                        'lon' => 17.024511,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 203,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.187858,
                        'lon' => 17.02413,
                    ],
                ],
            ],
            910 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:31:58+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Rákoš, č. d. 3',
                        'distance_m' => 209,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.642742,
                        'lon' => 21.430147,
                    ],
                ],
                'train_station' => [
                    'name' => 'Ruskov',
                    'distance_m' => 3348,
                    'lat' => 48.672272,
                    'lon' => 21.427765,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            912 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:33:01+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Botanická záhrada',
                        'distance_m' => 34,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                            2 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                            2 => '29',
                            3 => '32',
                            4 => '129',
                            5 => 'N29',
                            6 => 'N33',
                            7 => 'N34',
                        ],
                        'lat' => 48.148133,
                        'lon' => 17.071818,
                    ],
                    1 => [
                        'name' => 'Svrčia',
                        'distance_m' => 368,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.148371,
                        'lon' => 17.067506,
                    ],
                    2 => [
                        'name' => 'Panoráma',
                        'distance_m' => 604,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '139',
                        ],
                        'lat' => 48.150783,
                        'lon' => 17.066311,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko Družba',
                        'distance_m' => 230,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.14756,
                        'lon' => 17.06912,
                    ],
                    1 => [
                        'name' => 'P+R Lanfranconi-Sever',
                        'distance_m' => 444,
                        'walk_min' => 6,
                        'fee' => 'free',
                        'lat' => 48.147405,
                        'lon' => 17.076115,
                    ],
                ],
            ],
            952 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:34:58+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Námestie Štefana Moyzesa',
                        'distance_m' => 88,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.737006,
                        'lon' => 19.147032,
                    ],
                    1 => [
                        'name' => 'Skuteckého',
                        'distance_m' => 426,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.738801,
                        'lon' => 19.151075,
                    ],
                    2 => [
                        'name' => 'Strieborné námestie',
                        'distance_m' => 435,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.737219,
                        'lon' => 19.142068,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 114,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.736852,
                        'lon' => 19.147227,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 136,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.736878,
                        'lon' => 19.145808,
                    ],
                ],
            ],
            961 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:36:23+00:00',
                'stops' => [
                    0 => [
                        'name' => 'R. Dilonga č. 5',
                        'distance_m' => 299,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.431902,
                        'lon' => 17.797507,
                    ],
                    1 => [
                        'name' => 'Hlohovec,,Hlohová ul.',
                        'distance_m' => 363,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.429981,
                        'lon' => 17.798091,
                    ],
                    2 => [
                        'name' => 'Hlohovec, AS',
                        'distance_m' => 526,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                        ],
                        'lat' => 48.434262,
                        'lon' => 17.805208,
                    ],
                ],
                'train_station' => [
                    'name' => 'Hlohovec',
                    'distance_m' => 489,
                    'lat' => 48.433304,
                    'lon' => 17.807029,
                ],
                'bus_station' => [
                    'name' => 'Hlohovec, AS',
                    'distance_m' => 425,
                    'lat' => 48.433951,
                    'lon' => 17.805614,
                ],
                'parking' => [
                ],
            ],
            964 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:37:06+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Štúrova č.d.294',
                        'distance_m' => 436,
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
                        'distance_m' => 446,
                        'walk_min' => 6,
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
                        'distance_m' => 646,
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
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 39,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.054441,
                        'lon' => 20.210937,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 125,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.053868,
                        'lon' => 20.211795,
                    ],
                ],
            ],
            970 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:37:27+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kamenná cesta, cintorín',
                        'distance_m' => 0,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '8',
                        ],
                        'lat' => 48.374369,
                        'lon' => 17.562177,
                    ],
                    1 => [
                        'name' => 'Botanická',
                        'distance_m' => 640,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '6',
                        ],
                        'lat' => 48.375047,
                        'lon' => 17.569027,
                    ],
                    2 => [
                        'name' => 'Ovocná',
                        'distance_m' => 660,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '8',
                        ],
                        'lat' => 48.377292,
                        'lon' => 17.567804,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 1757,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Trnava, Autobusová stanica',
                    'distance_m' => 1561,
                    'lat' => 48.36965,
                    'lon' => 17.582085,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 50,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.374362,
                        'lon' => 17.562718,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 526,
                        'walk_min' => 7,
                        'fee' => null,
                        'lat' => 48.373338,
                        'lon' => 17.567666,
                    ],
                ],
            ],
            981 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:37:58+00:00',
                'stops' => [
                    0 => [
                        'name' => 'ZŠ Strážnícka',
                        'distance_m' => 304,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '100',
                        ],
                        'lat' => 48.847625,
                        'lon' => 17.232533,
                    ],
                    1 => [
                        'name' => 'Vally',
                        'distance_m' => 429,
                        'walk_min' => 6,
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
                    2 => [
                        'name' => 'Jednoradová',
                        'distance_m' => 485,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '100',
                            1 => '150',
                            2 => '200',
                        ],
                        'lat' => 48.845342,
                        'lon' => 17.234984,
                    ],
                ],
                'train_station' => [
                    'name' => 'Skalica na Slovensku',
                    'distance_m' => 936,
                    'lat' => 48.849968,
                    'lon' => 17.218369,
                ],
                'bus_station' => [
                    'name' => 'Skalica',
                    'distance_m' => 469,
                    'lat' => 48.845871,
                    'lon' => 17.223509,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 23,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.846191,
                        'lon' => 17.229711,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 45,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.846138,
                        'lon' => 17.229461,
                    ],
                ],
            ],
            984 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:39:11+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Sídlisko Juh, Petržalská',
                        'distance_m' => 26,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.126102,
                        'lon' => 20.429969,
                    ],
                    1 => [
                        'name' => 'Sídlisko Juh, Obrancov mieru',
                        'distance_m' => 353,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.125192,
                        'lon' => 20.4261,
                    ],
                    2 => [
                        'name' => 'Generála Štefánika',
                        'distance_m' => 381,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.128342,
                        'lon' => 20.42774,
                    ],
                ],
                'train_station' => [
                    'name' => 'Kežmarok',
                    'distance_m' => 1556,
                    'lat' => 49.139268,
                    'lon' => 20.423207,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            991 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:39:40+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Americké nám.',
                        'distance_m' => 104,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                            2 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '4',
                            2 => '47',
                            3 => 'N53',
                            4 => 'N70',
                            5 => 'N72',
                        ],
                        'lat' => 48.150054,
                        'lon' => 17.116001,
                    ],
                    1 => [
                        'name' => 'Mariánska',
                        'distance_m' => 140,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '4',
                        ],
                        'lat' => 48.148441,
                        'lon' => 17.11654,
                    ],
                    2 => [
                        'name' => 'Špitálska',
                        'distance_m' => 146,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '42',
                            1 => 'N61',
                            2 => 'N72',
                        ],
                        'lat' => 48.14929,
                        'lon' => 17.118212,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1306,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 925,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Mamut',
                        'distance_m' => 483,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 48.147198,
                        'lon' => 17.120622,
                    ],
                    1 => [
                        'name' => 'OD Bratislava',
                        'distance_m' => 578,
                        'walk_min' => 8,
                        'fee' => 'paid',
                        'lat' => 48.145356,
                        'lon' => 17.115558,
                    ],
                ],
            ],
            992 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:40:10+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Ovsište',
                        'distance_m' => 180,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '84',
                            1 => '87',
                            2 => '99',
                            3 => 'N80',
                            4 => 'N99',
                        ],
                        'lat' => 48.118405,
                        'lon' => 17.131936,
                    ],
                    1 => [
                        'name' => 'Ovsištské nám.',
                        'distance_m' => 468,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '84',
                            1 => '87',
                            2 => '98',
                            3 => '99',
                            4 => 'N80',
                            5 => 'N99',
                        ],
                        'lat' => 48.120259,
                        'lon' => 17.130539,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 5039,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 3306,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            993 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:40:29+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hodonínska',
                        'distance_m' => 238,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '17',
                            1 => '71',
                            2 => '72',
                        ],
                        'lat' => 48.713174,
                        'lon' => 21.227914,
                    ],
                    1 => [
                        'name' => 'Magistrát mesta Košice',
                        'distance_m' => 344,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '6',
                            1 => '9',
                            2 => '71',
                            3 => '72',
                        ],
                        'lat' => 48.71341,
                        'lon' => 21.23422,
                    ],
                    2 => [
                        'name' => 'Žilinská',
                        'distance_m' => 664,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '17',
                        ],
                        'lat' => 48.708804,
                        'lon' => 21.228658,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 2999,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, Autobusová stanica',
                    'distance_m' => 2863,
                    'lat' => 48.720456,
                    'lon' => 21.268011,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 29,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.713373,
                        'lon' => 21.230777,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 33,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.713612,
                        'lon' => 21.230673,
                    ],
                ],
            ],
            994 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:41:03+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vráble, AS',
                        'distance_m' => 363,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.240247,
                        'lon' => 18.306911,
                    ],
                    1 => [
                        'name' => 'Vráble, Jednota',
                        'distance_m' => 626,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.243852,
                        'lon' => 18.305354,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1002 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:43:02+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Rožňava, nemocnica',
                        'distance_m' => 271,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.664599,
                        'lon' => 20.534105,
                    ],
                    1 => [
                        'name' => 'Rožňava, AS',
                        'distance_m' => 566,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.659976,
                        'lon' => 20.534593,
                    ],
                    2 => [
                        'name' => 'Autobusová stanica',
                        'distance_m' => 571,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.660077,
                        'lon' => 20.534955,
                    ],
                ],
                'train_station' => [
                    'name' => 'Rožňava',
                    'distance_m' => 3401,
                    'lat' => 48.635222,
                    'lon' => 20.514134,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Rožňava',
                    'distance_m' => 476,
                    'lat' => 48.659902,
                    'lon' => 20.535019,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 120,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.664298,
                        'lon' => 20.530966,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 183,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.664858,
                        'lon' => 20.5317,
                    ],
                ],
            ],
            1004 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:43:40+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Výstaviště - hlavní vstup',
                        'distance_m' => 328,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                            2 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '25',
                            2 => '26',
                            3 => '37',
                            4 => '52',
                            5 => 'N97',
                        ],
                        'lat' => 49.18959,
                        'lon' => 16.584472,
                    ],
                    1 => [
                        'name' => 'Výstaviště - vstup G2',
                        'distance_m' => 380,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => 'N97',
                        ],
                        'lat' => 49.190207,
                        'lon' => 16.58049,
                    ],
                    2 => [
                        'name' => 'Výstaviště - 4. brána',
                        'distance_m' => 390,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '44',
                            1 => '84',
                            2 => 'N98',
                        ],
                        'lat' => 49.184968,
                        'lon' => 16.583033,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brno hlavní nádraží',
                    'distance_m' => 2276,
                    'lat' => 49.190666,
                    'lon' => 16.613257,
                ],
                'bus_station' => [
                    'name' => 'Autobusové nádraží Grand',
                    'distance_m' => 2423,
                    'lat' => 49.193423,
                    'lon' => 16.614443,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 210,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 49.188894,
                        'lon' => 16.583738,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 289,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 49.186109,
                        'lon' => 16.584262,
                    ],
                ],
            ],
            1010 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:44:50+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Most SNP',
                        'distance_m' => 480,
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
                        'lat' => 48.139626,
                        'lon' => 17.105489,
                    ],
                    1 => [
                        'name' => 'Pri sade',
                        'distance_m' => 493,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '80',
                            1 => '83',
                            2 => '84',
                            3 => '88',
                            4 => '91',
                            5 => '93',
                            6 => '94',
                            7 => '191',
                            8 => '901',
                            9 => 'N80',
                            10 => 'N93',
                            11 => 'N95',
                        ],
                        'lat' => 48.133254,
                        'lon' => 17.104544,
                    ],
                    2 => [
                        'name' => 'Vodná veža',
                        'distance_m' => 528,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                        ],
                        'lat' => 48.139932,
                        'lon' => 17.100132,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 2505,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 2216,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'P5.2',
                        'distance_m' => 600,
                        'walk_min' => 8,
                        'fee' => 'free',
                        'lat' => 48.132396,
                        'lon' => 17.104233,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 96,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.13643,
                        'lon' => 17.101929,
                    ],
                ],
            ],
            1011 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:45:35+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Spišské Bystré, ihrisko',
                        'distance_m' => 621,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.996987,
                        'lon' => 20.242052,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 98,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.992758,
                        'lon' => 20.243959,
                    ],
                ],
            ],
            1015 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:46:20+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Námestovo, Makyta',
                        'distance_m' => 223,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.407336,
                        'lon' => 19.480574,
                    ],
                    1 => [
                        'name' => 'Námestovo, MŠ 9',
                        'distance_m' => 360,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.408455,
                        'lon' => 19.477503,
                    ],
                    2 => [
                        'name' => 'Námestovo, Gymnázium',
                        'distance_m' => 509,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.407353,
                        'lon' => 19.484347,
                    ],
                ],
                'train_station' => [
                    'name' => 'Tvrdošín',
                    'distance_m' => 9789,
                    'lat' => 49.337111,
                    'lon' => 19.563115,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Námestovo',
                    'distance_m' => 286,
                    'lat' => 49.403509,
                    'lon' => 19.479425,
                ],
                'parking' => [
                ],
            ],
            1016 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:47:09+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Traspontina',
                        'distance_m' => 79,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '23',
                            1 => '280',
                            2 => '982',
                            3 => 'n3d',
                        ],
                        'lat' => 41.902792,
                        'lon' => 12.462937,
                    ],
                    1 => [
                        'name' => 'Lgt Sassia/S. Spirito (H)',
                        'distance_m' => 271,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '23',
                            1 => '34',
                            2 => '40',
                            3 => '46',
                            4 => '62',
                            5 => '64',
                            6 => '98',
                            7 => '115',
                            8 => '280',
                            9 => '870',
                            10 => '881',
                            11 => '916',
                            12 => '916F',
                            13 => '982',
                            14 => 'n3s',
                            15 => 'n15',
                            16 => 'n46',
                            17 => 'n904',
                        ],
                        'lat' => 41.900719,
                        'lon' => 12.462896,
                    ],
                    2 => [
                        'name' => 'Vitelleschi',
                        'distance_m' => 273,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '23',
                            1 => '280',
                            2 => '982',
                            3 => 'n3s',
                        ],
                        'lat' => 41.904354,
                        'lon' => 12.462519,
                    ],
                ],
                'train_station' => [
                    'name' => 'Roma San Pietro',
                    'distance_m' => 1052,
                    'lat' => 41.896049,
                    'lon' => 12.454452,
                ],
                'bus_station' => [
                    'name' => 'Paola',
                    'distance_m' => 323,
                    'lat' => 41.90003,
                    'lon' => 12.465507,
                ],
                'parking' => [
                ],
            ],
            1022 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:48:03+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dunajská Lužná, Košariská',
                        'distance_m' => 161,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '725',
                            1 => '727',
                            2 => '737',
                            3 => '799',
                        ],
                        'lat' => 48.086136,
                        'lon' => 17.256768,
                    ],
                    1 => [
                        'name' => 'Dunajská Lužná, Zdrav. centrum',
                        'distance_m' => 563,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '725',
                            1 => '727',
                            2 => '737',
                            3 => '799',
                        ],
                        'lat' => 48.08348,
                        'lon' => 17.262081,
                    ],
                    2 => [
                        'name' => 'Dunajská Lužná, Mariánska',
                        'distance_m' => 749,
                        'walk_min' => 10,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '737',
                        ],
                        'lat' => 48.079782,
                        'lon' => 17.258525,
                    ],
                ],
                'train_station' => [
                    'name' => 'Podunajské Biskupice',
                    'distance_m' => 5786,
                    'lat' => 48.131282,
                    'lon' => 17.220864,
                ],
                'bus_station' => [
                    'name' => 'Šamorín',
                    'distance_m' => 6833,
                    'lat' => 48.032418,
                    'lon' => 17.304049,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 145,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.085948,
                        'lon' => 17.257082,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 208,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.086035,
                        'lon' => 17.25805,
                    ],
                ],
            ],
            1024 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:49:31+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Orion',
                        'distance_m' => 238,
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
                    1 => [
                        'name' => 'Bernolákova brána',
                        'distance_m' => 253,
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
                    2 => [
                        'name' => 'Hospodárska',
                        'distance_m' => 571,
                        'walk_min' => 8,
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
                        'lat' => 48.372747,
                        'lon' => 17.584004,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Zóna A',
                        'distance_m' => 241,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.375162,
                        'lon' => 17.584595,
                    ],
                    1 => [
                        'name' => 'Zóna R4',
                        'distance_m' => 266,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.375745,
                        'lon' => 17.581634,
                    ],
                ],
            ],
            1027 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:50:20+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Lozorno, Obecný úrad',
                        'distance_m' => 199,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '209',
                            1 => '235',
                            2 => '239',
                            3 => '245',
                            4 => '269',
                            5 => '280',
                            6 => '299',
                        ],
                        'lat' => 48.331927,
                        'lon' => 17.040826,
                    ],
                    1 => [
                        'name' => 'Lozorno, Karpatská',
                        'distance_m' => 484,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '209',
                            1 => '235',
                            2 => '239',
                            3 => '269',
                        ],
                        'lat' => 48.33231,
                        'lon' => 17.048148,
                    ],
                    2 => [
                        'name' => 'Lozorno, Základná škola',
                        'distance_m' => 703,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '209',
                            1 => '235',
                            2 => '269',
                        ],
                        'lat' => 48.337325,
                        'lon' => 17.043688,
                    ],
                ],
                'train_station' => [
                    'name' => 'Zohor',
                    'distance_m' => 3879,
                    'lat' => 48.325753,
                    'lon' => 16.991373,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1030 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T10:51:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bernolákova brána',
                        'distance_m' => 136,
                        'walk_min' => 2,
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
                        'distance_m' => 174,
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
                        'lat' => 48.376363,
                        'lon' => 17.580722,
                    ],
                    2 => [
                        'name' => 'Zelený kríčok',
                        'distance_m' => 429,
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
                        'lat' => 48.380653,
                        'lon' => 17.579957,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 938,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 779,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Zóna R4',
                        'distance_m' => 113,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.376882,
                        'lon' => 17.580906,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 31,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.377568,
                        'lon' => 17.579944,
                    ],
                ],
            ],
        ];
    }
};
