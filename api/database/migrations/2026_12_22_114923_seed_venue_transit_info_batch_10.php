<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — desiata dávka (18 miest zoradených podľa počtu eventov).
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
            1006 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:27:54+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Svoradova',
                        'distance_m' => 198,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '44',
                            1 => '47',
                            2 => 'N47',
                        ],
                        'lat' => 48.145597,
                        'lon' => 17.099115,
                    ],
                    1 => [
                        'name' => 'Zochova',
                        'distance_m' => 271,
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
                        'lat' => 48.14563,
                        'lon' => 17.103789,
                    ],
                    2 => [
                        'name' => 'Zámocká',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '44',
                            1 => '47',
                            2 => 'N47',
                        ],
                        'lat' => 48.143659,
                        'lon' => 17.098781,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1614,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 2051,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž City',
                        'distance_m' => 249,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.145991,
                        'lon' => 17.103238,
                    ],
                    1 => [
                        'name' => 'Garáž Hrad',
                        'distance_m' => 298,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.142847,
                        'lon' => 17.100704,
                    ],
                ],
            ],
            1014 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:28:46+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Divadlo Jonáša Záborského',
                        'distance_m' => 121,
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
                        'name' => 'Okružná',
                        'distance_m' => 239,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '23',
                            1 => '29',
                            2 => '32',
                            3 => '32A',
                        ],
                        'lat' => 48.993155,
                        'lon' => 21.240177,
                    ],
                    2 => [
                        'name' => 'Grešova',
                        'distance_m' => 250,
                        'walk_min' => 4,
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
                ],
                'train_station' => [
                    'name' => 'Prešov',
                    'distance_m' => 1212,
                    'lat' => 48.983176,
                    'lon' => 21.248984,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 1145,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 133,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.993183,
                        'lon' => 21.241344,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 176,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.992202,
                        'lon' => 21.241785,
                    ],
                ],
            ],
            1036 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:30:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Spišské Bystré, ihrisko',
                        'distance_m' => 693,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.996987,
                        'lon' => 20.242052,
                    ],
                ],
                'train_station' => [
                    'name' => 'Svit',
                    'distance_m' => 8334,
                    'lat' => 49.060899,
                    'lon' => 20.198,
                ],
                'bus_station' => [
                    'name' => 'Svit,,aut.st.',
                    'distance_m' => 7845,
                    'lat' => 49.056869,
                    'lon' => 20.200692,
                ],
                'parking' => [
                ],
            ],
            1047 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:33:47+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Košická',
                        'distance_m' => 284,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.02737,
                        'lon' => 20.592156,
                    ],
                    1 => [
                        'name' => 'Nám. Majstra Pavla',
                        'distance_m' => 285,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.025317,
                        'lon' => 20.587652,
                    ],
                    2 => [
                        'name' => 'Levoča, Košická brána',
                        'distance_m' => 465,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.027622,
                        'lon' => 20.594111,
                    ],
                ],
                'train_station' => [
                    'name' => 'Levoča',
                    'distance_m' => 1077,
                    'lat' => 49.017457,
                    'lon' => 20.588918,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Spišská Nová Ves',
                    'distance_m' => 8909,
                    'lat' => 48.949961,
                    'lon' => 20.556317,
                ],
                'parking' => [
                ],
            ],
            1070 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:34:22+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Smetanova',
                        'distance_m' => 54,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '34',
                            2 => '36',
                        ],
                        'lat' => 49.201719,
                        'lon' => 16.601926,
                    ],
                    1 => [
                        'name' => 'Grohova',
                        'distance_m' => 181,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '10',
                            2 => '12',
                        ],
                        'lat' => 49.201137,
                        'lon' => 16.599751,
                    ],
                    2 => [
                        'name' => 'Sušilova',
                        'distance_m' => 415,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '34',
                            2 => '36',
                        ],
                        'lat' => 49.204358,
                        'lon' => 16.598833,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brno hlavní nádraží',
                    'distance_m' => 1516,
                    'lat' => 49.190666,
                    'lon' => 16.613257,
                ],
                'bus_station' => [
                    'name' => 'Autobusové nádraží Grand',
                    'distance_m' => 1336,
                    'lat' => 49.193423,
                    'lon' => 16.614443,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Continental',
                        'distance_m' => 371,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 49.200565,
                        'lon' => 16.604948,
                    ],
                    1 => [
                        'name' => 'Slovan',
                        'distance_m' => 459,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 49.202127,
                        'lon' => 16.606423,
                    ],
                ],
            ],
            1078 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:34:47+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kežmarok, Pri štadióne',
                        'distance_m' => 153,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.13338,
                        'lon' => 20.429765,
                    ],
                    1 => [
                        'name' => 'Mučeníkov, ZŠ',
                        'distance_m' => 164,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.132118,
                        'lon' => 20.42691,
                    ],
                    2 => [
                        'name' => 'Zlatý bažant',
                        'distance_m' => 309,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.135075,
                        'lon' => 20.427534,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 30,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.132812,
                        'lon' => 20.427962,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 75,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 49.132616,
                        'lon' => 20.428953,
                    ],
                ],
            ],
            1087 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:35:19+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Poltár, Slaná Lehota',
                        'distance_m' => 158,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.456585,
                        'lon' => 19.802149,
                    ],
                ],
                'train_station' => [
                    'name' => 'Poltár',
                    'distance_m' => 3159,
                    'lat' => 48.428722,
                    'lon' => 19.7954,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1089 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:36:20+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Mníšek nad Hnilcom, OcÚ',
                        'distance_m' => 61,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.80662,
                        'lon' => 20.806497,
                    ],
                ],
                'train_station' => [
                    'name' => 'Mníšek nad Hnilcom',
                    'distance_m' => 864,
                    'lat' => 48.811627,
                    'lon' => 20.814975,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 56,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.806548,
                        'lon' => 20.80682,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 321,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.80406,
                        'lon' => 20.80516,
                    ],
                ],
            ],
            1090 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:36:43+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vrbovce, kino',
                        'distance_m' => 43,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.798377,
                        'lon' => 17.464737,
                    ],
                    1 => [
                        'name' => 'Vrbovce, námestie',
                        'distance_m' => 375,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.799448,
                        'lon' => 17.468718,
                    ],
                ],
                'train_station' => [
                    'name' => 'Vrbovce',
                    'distance_m' => 4748,
                    'lat' => 48.824387,
                    'lon' => 17.516296,
                ],
                'bus_station' => [
                    'name' => 'Myjava,,aut.st.',
                    'distance_m' => 9082,
                    'lat' => 48.752275,
                    'lon' => 17.567605,
                ],
                'parking' => [
                ],
            ],
            1102 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:39:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Námestie - Főtér',
                        'distance_m' => 66,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 47.985975,
                        'lon' => 18.162791,
                    ],
                    1 => [
                        'name' => 'Poliklinika - Poliklinika',
                        'distance_m' => 371,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 47.986894,
                        'lon' => 18.15961,
                    ],
                    2 => [
                        'name' => 'Nové Zámky,,Andovská ZŠ',
                        'distance_m' => 441,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 47.986353,
                        'lon' => 18.158465,
                    ],
                ],
                'train_station' => [
                    'name' => 'Nové Zámky',
                    'distance_m' => 1355,
                    'lat' => 47.99555,
                    'lon' => 18.173424,
                ],
                'bus_station' => [
                    'name' => 'Nové Zámky, aut. st.',
                    'distance_m' => 933,
                    'lat' => 47.992308,
                    'lon' => 18.170445,
                ],
                'parking' => [
                ],
            ],
            1112 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:41:32+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Veľký Krtíš, AS',
                        'distance_m' => 658,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.205346,
                        'lon' => 19.351236,
                    ],
                    1 => [
                        'name' => 'Veľký Krtíš, LIAZ',
                        'distance_m' => 695,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.200904,
                        'lon' => 19.347274,
                    ],
                ],
                'train_station' => [
                    'name' => 'Malé Straciny',
                    'distance_m' => 4037,
                    'lat' => 48.206585,
                    'lon' => 19.398586,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Veľký Krtíš',
                    'distance_m' => 526,
                    'lat' => 48.205387,
                    'lon' => 19.351228,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 76,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.205288,
                        'lon' => 19.34492,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 121,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.205368,
                        'lon' => 19.342833,
                    ],
                ],
            ],
            1119 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:43:17+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hybe, námestie',
                        'distance_m' => 56,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.045278,
                        'lon' => 19.83161,
                    ],
                ],
                'train_station' => [
                    'name' => 'Kráľova Lehota',
                    'distance_m' => 3984,
                    'lat' => 49.025644,
                    'lon' => 19.786514,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 25,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.045383,
                        'lon' => 19.832008,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 89,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.045902,
                        'lon' => 19.832404,
                    ],
                ],
            ],
            1120 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:44:10+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Divadlo Andreja Bagara',
                        'distance_m' => 45,
                        'walk_min' => 1,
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
                        'name' => 'Ďurková',
                        'distance_m' => 391,
                        'walk_min' => 5,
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
                    2 => [
                        'name' => 'Fraňa Mojtu',
                        'distance_m' => 449,
                        'walk_min' => 6,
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
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1122 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:44:58+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Stredné Plachtince, horáreň',
                        'distance_m' => 394,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.231581,
                        'lon' => 19.285469,
                    ],
                    1 => [
                        'name' => 'Stredné Plachtince',
                        'distance_m' => 576,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.226385,
                        'lon' => 19.292225,
                    ],
                ],
                'train_station' => [
                    'name' => 'Malé Straciny',
                    'distance_m' => 8532,
                    'lat' => 48.206585,
                    'lon' => 19.398586,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Veľký Krtíš',
                    'distance_m' => 5364,
                    'lat' => 48.205387,
                    'lon' => 19.351228,
                ],
                'parking' => [
                ],
            ],
            1123 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:45:30+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Detva, Vagačov dom',
                        'distance_m' => 174,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.560973,
                        'lon' => 19.419987,
                    ],
                    1 => [
                        'name' => 'Detva, Zelenina',
                        'distance_m' => 284,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.558149,
                        'lon' => 19.418103,
                    ],
                    2 => [
                        'name' => 'Detva, LDCH',
                        'distance_m' => 316,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.559485,
                        'lon' => 19.421815,
                    ],
                ],
                'train_station' => [
                    'name' => 'Kriváň',
                    'distance_m' => 4048,
                    'lat' => 48.528483,
                    'lon' => 19.44563,
                ],
                'bus_station' => [
                    'name' => 'Detva',
                    'distance_m' => 2409,
                    'lat' => 48.541737,
                    'lon' => 19.401334,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 65,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.560552,
                        'lon' => 19.418143,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 80,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.560033,
                        'lon' => 19.417693,
                    ],
                ],
            ],
            1126 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:46:35+00:00',
                'stops' => [
                    0 => [
                        'name' => 'MiÚ P. Biskupice',
                        'distance_m' => 261,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '67',
                            1 => '70',
                            2 => '79',
                        ],
                        'lat' => 48.125005,
                        'lon' => 17.210906,
                    ],
                    1 => [
                        'name' => 'Nem. P. Biskupice',
                        'distance_m' => 265,
                        'walk_min' => 4,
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
                    2 => [
                        'name' => 'Nákupná',
                        'distance_m' => 365,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '67',
                            1 => 'N70',
                        ],
                        'lat' => 48.128656,
                        'lon' => 17.208671,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 8416,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 6375,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 191,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.124931,
                        'lon' => 17.209781,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 279,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.128011,
                        'lon' => 17.208064,
                    ],
                ],
            ],
            1127 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:47:35+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Horný koniec',
                        'distance_m' => 253,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.705427,
                        'lon' => 18.451544,
                    ],
                    1 => [
                        'name' => 'ZŠ',
                        'distance_m' => 299,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.70922,
                        'lon' => 18.449903,
                    ],
                    2 => [
                        'name' => 'Obuva',
                        'distance_m' => 703,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.703593,
                        'lon' => 18.445765,
                    ],
                ],
                'train_station' => [
                    'name' => 'Zemianske Kostoľany',
                    'distance_m' => 5605,
                    'lat' => 48.684532,
                    'lon' => 18.519292,
                ],
                'bus_station' => [
                    'name' => 'Nováky, žel.st.',
                    'distance_m' => 6350,
                    'lat' => 48.717449,
                    'lon' => 18.536253,
                ],
                'parking' => [
                ],
            ],
            1133 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T11:48:42+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Skalka n.Váhom,pútnicky kostol',
                        'distance_m' => 73,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.90652,
                        'lon' => 18.073739,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trenčín',
                    'distance_m' => 1901,
                    'lat' => 48.896633,
                    'lon' => 18.052188,
                ],
                'bus_station' => [
                    'name' => 'Trenčín, aut. st.',
                    'distance_m' => 1973,
                    'lat' => 48.896068,
                    'lon' => 18.051576,
                ],
                'parking' => [
                ],
            ],
        ];
    }
};
