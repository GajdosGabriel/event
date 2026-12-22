<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — piata dávka (31 miest zoradených podľa počtu eventov).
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
            31 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:06:21+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Liptovský Mikuláš, Nábrežie, Vrbická',
                        'distance_m' => 113,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.077684,
                        'lon' => 19.617954,
                    ],
                    1 => [
                        'name' => 'Liptovský Mikuláš, Vrlíkova, most',
                        'distance_m' => 233,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.076637,
                        'lon' => 19.615831,
                    ],
                    2 => [
                        'name' => 'Liptovský Mikuláš, Kollárova, geodézia',
                        'distance_m' => 283,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.080006,
                        'lon' => 19.618184,
                    ],
                ],
                'train_station' => [
                    'name' => 'Liptovský Mikuláš',
                    'distance_m' => 1787,
                    'lat' => 49.092232,
                    'lon' => 19.605126,
                ],
                'bus_station' => [
                    'name' => 'Liptovský Mikuláš, AS',
                    'distance_m' => 1598,
                    'lat' => 49.0911,
                    'lon' => 19.60744,
                ],
                'parking' => [
                ],
            ],
            56 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:06:52+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Spišské Podhradie,Kapitula',
                        'distance_m' => 331,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.00134,
                        'lon' => 20.739757,
                    ],
                ],
                'train_station' => [
                    'name' => 'Spišské Podhradie',
                    'distance_m' => 1090,
                    'lat' => 48.995799,
                    'lon' => 20.756064,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 79,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.001265,
                        'lon' => 20.744012,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 114,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.000431,
                        'lon' => 20.742328,
                    ],
                ],
            ],
            368 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:08:36+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Národné námestie',
                        'distance_m' => 49,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '16',
                            1 => '22',
                            2 => '25',
                            3 => '27',
                            4 => '29',
                            5 => '36',
                            6 => '71',
                            7 => '72',
                        ],
                        'lat' => 48.731308,
                        'lon' => 21.254174,
                    ],
                    1 => [
                        'name' => 'Bocatiova',
                        'distance_m' => 303,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                        ],
                        'lat' => 48.729754,
                        'lon' => 21.251744,
                    ],
                    2 => [
                        'name' => 'Poliklinika Sever',
                        'distance_m' => 379,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                        ],
                        'lat' => 48.73205,
                        'lon' => 21.249679,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            625 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:10:51+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Mišíkova',
                        'distance_m' => 306,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '147',
                        ],
                        'lat' => 48.151957,
                        'lon' => 17.10208,
                    ],
                    1 => [
                        'name' => 'Hodžovo nám.',
                        'distance_m' => 370,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '42',
                            1 => '44',
                            2 => '47',
                            3 => '83',
                            4 => '84',
                            5 => '93',
                            6 => '147',
                            7 => '184',
                            8 => '299',
                            9 => '598',
                            10 => '599',
                            11 => '699',
                            12 => '798',
                            13 => '799',
                            14 => 'N31',
                            15 => 'N34',
                            16 => 'N44',
                            17 => 'N47',
                            18 => 'N53',
                            19 => 'N55',
                            20 => 'N61',
                            21 => 'N70',
                            22 => 'N72',
                            23 => 'N80',
                            24 => 'N93',
                            25 => 'N95',
                        ],
                        'lat' => 48.148968,
                        'lon' => 17.107187,
                    ],
                    2 => [
                        'name' => 'Pod stanicou',
                        'distance_m' => 388,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                            2 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '21',
                            2 => '25',
                            3 => '32',
                            4 => '40',
                            5 => '41',
                            6 => '42',
                            7 => '44',
                            8 => '49',
                            9 => '61',
                            10 => '63',
                            11 => '71',
                            12 => '83',
                            13 => '84',
                            14 => '93',
                            15 => '141',
                            16 => '184',
                            17 => '205',
                            18 => '209',
                            19 => '219',
                            20 => '245',
                            21 => '250',
                            22 => '251',
                            23 => '269',
                            24 => '299',
                            25 => 'N21',
                            26 => 'N29',
                            27 => 'N31',
                            28 => 'N33',
                            29 => 'N34',
                            30 => 'N37',
                            31 => 'N53',
                            32 => 'N55',
                            33 => 'N61',
                            34 => 'N70',
                            35 => 'N74',
                            36 => 'N80',
                            37 => 'N93',
                            38 => 'N95',
                        ],
                        'lat' => 48.15402,
                        'lon' => 17.106097,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'TatraCentrum',
                        'distance_m' => 543,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 48.148698,
                        'lon' => 17.109605,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 274,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.151534,
                        'lon' => 17.108156,
                    ],
                ],
            ],
            712 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:11:42+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Sereď,Kasárne I.',
                        'distance_m' => 186,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '111',
                        ],
                        'lat' => 48.287747,
                        'lon' => 17.725249,
                    ],
                    1 => [
                        'name' => 'Sereď,žel.st.',
                        'distance_m' => 280,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '112',
                        ],
                        'lat' => 48.289605,
                        'lon' => 17.727603,
                    ],
                    2 => [
                        'name' => 'Sereď,Kasárne II.',
                        'distance_m' => 560,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '111',
                        ],
                        'lat' => 48.288239,
                        'lon' => 17.718771,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 154,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.288071,
                        'lon' => 17.723905,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 359,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.290254,
                        'lon' => 17.72812,
                    ],
                ],
            ],
            713 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:12:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Štefánikova',
                        'distance_m' => 115,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '8',
                            1 => '18',
                            2 => '20',
                        ],
                        'lat' => 48.601423,
                        'lon' => 17.831592,
                    ],
                    1 => [
                        'name' => 'Bodona',
                        'distance_m' => 350,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '8',
                            1 => '18',
                            2 => '20',
                        ],
                        'lat' => 48.604234,
                        'lon' => 17.833943,
                    ],
                    2 => [
                        'name' => 'A. Šindelára',
                        'distance_m' => 371,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '20',
                        ],
                        'lat' => 48.603331,
                        'lon' => 17.829285,
                    ],
                ],
                'train_station' => [
                    'name' => 'Piešťany',
                    'distance_m' => 1532,
                    'lat' => 48.59546,
                    'lon' => 17.814209,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Piešťany',
                    'distance_m' => 1331,
                    'lat' => 48.596787,
                    'lon' => 17.81627,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 79,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.601629,
                        'lon' => 17.833435,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 134,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.601702,
                        'lon' => 17.8341,
                    ],
                ],
            ],
            716 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:13:31+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Gymnázium',
                        'distance_m' => 69,
                        'walk_min' => 1,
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
                    1 => [
                        'name' => 'Trenčín, gymnázium',
                        'distance_m' => 75,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.892368,
                        'lon' => 18.036664,
                    ],
                    2 => [
                        'name' => 'Braneckého',
                        'distance_m' => 120,
                        'walk_min' => 2,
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
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 116,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.892645,
                        'lon' => 18.03706,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 175,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.890687,
                        'lon' => 18.035942,
                    ],
                ],
            ],
            719 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:04:10+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hrabovo,horáreň',
                        'distance_m' => 88,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.080246,
                        'lon' => 19.280064,
                    ],
                    1 => [
                        'name' => 'Hrabovská cesta',
                        'distance_m' => 311,
                        'walk_min' => 4,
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
                    2 => [
                        'name' => 'Áčko',
                        'distance_m' => 328,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.081362,
                        'lon' => 19.282211,
                    ],
                ],
                'train_station' => [
                    'name' => 'Ružomberok - Hlavná stanica',
                    'distance_m' => 2216,
                    'lat' => 49.082258,
                    'lon' => 19.309896,
                ],
                'bus_station' => [
                    'name' => 'Ružomberok, autobusová stanica',
                    'distance_m' => 2049,
                    'lat' => 49.083629,
                    'lon' => 19.307204,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 131,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.080561,
                        'lon' => 19.279342,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 151,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.080742,
                        'lon' => 19.279751,
                    ],
                ],
            ],
            722 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:15:36+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Stará Turá, ZŠ',
                        'distance_m' => 139,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.783671,
                        'lon' => 17.689617,
                    ],
                    1 => [
                        'name' => 'Stará Turá, Družstevná ZPS',
                        'distance_m' => 296,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.781099,
                        'lon' => 17.686919,
                    ],
                    2 => [
                        'name' => 'Stará Turá, obch.dom',
                        'distance_m' => 710,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.778711,
                        'lon' => 17.693415,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 206,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.781581,
                        'lon' => 17.687591,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 208,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.781406,
                        'lon' => 17.688114,
                    ],
                ],
            ],
            725 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:17:11+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Šenkvice, Chorvátska',
                        'distance_m' => 183,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '545',
                        ],
                        'lat' => 48.297753,
                        'lon' => 17.346894,
                    ],
                    1 => [
                        'name' => 'Šenkvice, Jánska',
                        'distance_m' => 451,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '539',
                        ],
                        'lat' => 48.2967,
                        'lon' => 17.34952,
                    ],
                    2 => [
                        'name' => 'Šenkvice, Žel. stanica',
                        'distance_m' => 605,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '539',
                            1 => '545',
                        ],
                        'lat' => 48.302054,
                        'lon' => 17.346103,
                    ],
                ],
                'train_station' => [
                    'name' => 'Šenkvice',
                    'distance_m' => 451,
                    'lat' => 48.301749,
                    'lon' => 17.346169,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Senec',
                    'distance_m' => 9327,
                    'lat' => 48.22124,
                    'lon' => 17.396487,
                ],
                'parking' => [
                ],
            ],
            731 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:18:11+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Avenida Montevideo',
                        'distance_m' => 198,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '5',
                        ],
                        'lat' => 19.486162,
                        'lon' => -99.118466,
                    ],
                    1 => [
                        'name' => 'La Villa',
                        'distance_m' => 208,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '6',
                        ],
                        'lat' => 19.485285,
                        'lon' => -99.119376,
                    ],
                    2 => [
                        'name' => 'Garrido',
                        'distance_m' => 258,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '5',
                            1 => 'L7',
                        ],
                        'lat' => 19.483473,
                        'lon' => -99.119165,
                    ],
                ],
                'train_station' => [
                    'name' => 'Talismán',
                    'distance_m' => 1556,
                    'lat' => 19.474377,
                    'lon' => -99.108026,
                ],
                'bus_station' => [
                    'name' => 'La Villa',
                    'distance_m' => 464,
                    'lat' => 19.489028,
                    'lon' => -99.117806,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 115,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 19.485661,
                        'lon' => -99.117656,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 173,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 19.484257,
                        'lon' => -99.116701,
                    ],
                ],
            ],
            743 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:19:05+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dubnica n/V, kaštieľ',
                        'distance_m' => 123,
                        'walk_min' => 2,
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
                        'distance_m' => 153,
                        'walk_min' => 2,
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
                        'distance_m' => 285,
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
                    'distance_m' => 268,
                    'lat' => 48.966446,
                    'lon' => 18.168072,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica',
                    'distance_m' => 5476,
                    'lat' => 48.993425,
                    'lon' => 18.229955,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 46,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.964015,
                        'lon' => 18.16915,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 163,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.964272,
                        'lon' => 18.167745,
                    ],
                ],
            ],
            745 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:20:23+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zlatý Potok, pod cintorínom',
                        'distance_m' => 221,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.581929,
                        'lon' => 19.144891,
                    ],
                    1 => [
                        'name' => 'Zlatý Potok, konečná',
                        'distance_m' => 346,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.583977,
                        'lon' => 19.145715,
                    ],
                    2 => [
                        'name' => 'Zlatý Potok ul. Andreja Hlinku',
                        'distance_m' => 391,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.578907,
                        'lon' => 19.147694,
                    ],
                ],
                'train_station' => [
                    'name' => 'Zvolen osobná stanica',
                    'distance_m' => 2377,
                    'lat' => 48.569499,
                    'lon' => 19.120749,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Zvolen',
                    'distance_m' => 2352,
                    'lat' => 48.570848,
                    'lon' => 19.119847,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 74,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.582233,
                        'lon' => 19.147154,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 160,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.582798,
                        'lon' => 19.147853,
                    ],
                ],
            ],
            747 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:21:24+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nižné lúky',
                        'distance_m' => 83,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '12',
                            1 => '36',
                        ],
                        'lat' => 48.99305,
                        'lon' => 21.25862,
                    ],
                    1 => [
                        'name' => 'Rusínska',
                        'distance_m' => 228,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '11',
                            1 => '13',
                            2 => '22',
                            3 => '32',
                            4 => '32A',
                            5 => '35',
                            6 => '36',
                            7 => '44',
                        ],
                        'lat' => 48.991336,
                        'lon' => 21.260705,
                    ],
                    2 => [
                        'name' => 'Hobby Park',
                        'distance_m' => 354,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '11',
                            1 => '13',
                            2 => '32',
                            3 => '32A',
                            4 => '35',
                            5 => '36',
                            6 => '44',
                        ],
                        'lat' => 48.991364,
                        'lon' => 21.256087,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prešov',
                    'distance_m' => 1293,
                    'lat' => 48.983305,
                    'lon' => 21.248981,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 1105,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                ],
            ],
            749 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:22:01+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nedožery-Brezany, Brezany, Jednota',
                        'distance_m' => 195,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.817115,
                        'lon' => 18.650563,
                    ],
                    1 => [
                        'name' => 'Nedožery-Brezany, žel. st.',
                        'distance_m' => 466,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.815029,
                        'lon' => 18.645005,
                    ],
                    2 => [
                        'name' => 'Nedožery-Brezany, Vŕbičky',
                        'distance_m' => 471,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.816557,
                        'lon' => 18.643531,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prievidza',
                    'distance_m' => 5292,
                    'lat' => 48.774745,
                    'lon' => 18.616673,
                ],
                'bus_station' => [
                    'name' => 'Prievidza, autobusová stanica',
                    'distance_m' => 5335,
                    'lat' => 48.774122,
                    'lon' => 18.617278,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 69,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.817087,
                        'lon' => 18.648026,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 69,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.81794,
                        'lon' => 18.648288,
                    ],
                ],
            ],
            752 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:22:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Petit Sablon - Kleine Zavel',
                        'distance_m' => 36,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '92',
                            1 => '93',
                            2 => '95',
                            3 => 'N04',
                            4 => 'N05',
                            5 => 'N06',
                            6 => 'N08',
                            7 => 'N09',
                            8 => 'N10',
                            9 => 'N11',
                            10 => 'N12',
                        ],
                        'lat' => 50.840103,
                        'lon' => 4.356398,
                    ],
                    1 => [
                        'name' => 'Royale - Koning',
                        'distance_m' => 206,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '38',
                            1 => '71',
                            2 => '92',
                            3 => '93',
                            4 => '95',
                            5 => 'N04',
                            6 => 'N05',
                            7 => 'N06',
                            8 => 'N08',
                            9 => 'N09',
                            10 => 'N10',
                            11 => 'N11',
                            12 => 'N12',
                        ],
                        'lat' => 50.841225,
                        'lon' => 4.358078,
                    ],
                    2 => [
                        'name' => 'Grand Sablon - Grote Zavel',
                        'distance_m' => 285,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '48',
                            1 => '95',
                            2 => 'N04',
                            3 => 'N05',
                            4 => 'N06',
                            5 => 'N08',
                            6 => 'N09',
                            7 => 'N10',
                            8 => 'N11',
                            9 => 'N12',
                        ],
                        'lat' => 50.841372,
                        'lon' => 4.353404,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Grote Zavel - Grand Sablon',
                        'distance_m' => 119,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 50.840839,
                        'lon' => 4.355105,
                    ],
                    1 => [
                        'name' => '2 Portes',
                        'distance_m' => 458,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 50.837904,
                        'lon' => 4.359717,
                    ],
                ],
            ],
            754 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:24:14+00:00',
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
            760 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:24:57+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Mestská hala',
                        'distance_m' => 106,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '22',
                            1 => '27',
                            2 => '43',
                        ],
                        'lat' => 48.984966,
                        'lon' => 21.237306,
                    ],
                    1 => [
                        'name' => 'Pod Kamennou baňou',
                        'distance_m' => 269,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '22',
                            1 => '27',
                            2 => '43',
                        ],
                        'lat' => 48.983462,
                        'lon' => 21.233938,
                    ],
                    2 => [
                        'name' => 'Škultétyho',
                        'distance_m' => 544,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '5',
                            1 => '5D',
                            2 => '27',
                            3 => '34',
                            4 => '38',
                            5 => '43',
                            6 => 'N1',
                        ],
                        'lat' => 48.986437,
                        'lon' => 21.241609,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prešov',
                    'distance_m' => 918,
                    'lat' => 48.983305,
                    'lon' => 21.248981,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 1051,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 70,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.984481,
                        'lon' => 21.237275,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 111,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.984436,
                        'lon' => 21.2353,
                    ],
                ],
            ],
            762 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:25:28+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Na hrebienku',
                        'distance_m' => 291,
                        'walk_min' => 4,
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
                        'distance_m' => 408,
                        'walk_min' => 6,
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
                        'distance_m' => 516,
                        'walk_min' => 7,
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
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1724,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 3227,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 75,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.152291,
                        'lon' => 17.086447,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 155,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.153165,
                        'lon' => 17.08577,
                    ],
                ],
            ],
            770 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:25:57+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bocatiova',
                        'distance_m' => 69,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                        ],
                        'lat' => 48.729368,
                        'lon' => 21.252044,
                    ],
                    1 => [
                        'name' => 'Námestie Maratónu mieru',
                        'distance_m' => 326,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '6',
                            3 => '9',
                            4 => '13',
                            5 => '17',
                            6 => '19',
                            7 => '22',
                            8 => '36',
                            9 => '57',
                        ],
                        'lat' => 48.726771,
                        'lon' => 21.253173,
                    ],
                    2 => [
                        'name' => 'Radnica Starého mesta',
                        'distance_m' => 400,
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
                        'lat' => 48.726473,
                        'lon' => 21.24941,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 1494,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 1433,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                ],
            ],
            771 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:26:48+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nitra, Dražovce, rázc. k žel. st.',
                        'distance_m' => 209,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.35802,
                        'lon' => 18.054207,
                    ],
                    1 => [
                        'name' => 'Dražovce',
                        'distance_m' => 665,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                        ],
                        'lat' => 48.352066,
                        'lon' => 18.056949,
                    ],
                    2 => [
                        'name' => 'Belopotockého',
                        'distance_m' => 729,
                        'walk_min' => 10,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                        ],
                        'lat' => 48.351511,
                        'lon' => 18.054989,
                    ],
                ],
                'train_station' => [
                    'name' => 'Čakajovce',
                    'distance_m' => 2262,
                    'lat' => 48.372566,
                    'lon' => 18.036161,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 6209,
                    'lat' => 48.303519,
                    'lon' => 18.08079,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 406,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 48.357334,
                        'lon' => 18.059712,
                    ],
                ],
            ],
            774 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:27:58+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Olšanské náměstí',
                        'distance_m' => 80,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                            1 => '15',
                            2 => '26',
                            3 => '35',
                            4 => '95',
                            5 => '98',
                            6 => '136',
                            7 => '175',
                            8 => '267',
                            9 => '913',
                            10 => '914',
                        ],
                        'lat' => 50.082479,
                        'lon' => 14.457509,
                    ],
                    1 => [
                        'name' => 'Lipanská',
                        'distance_m' => 318,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                            1 => '15',
                            2 => '26',
                            3 => '35',
                            4 => '95',
                            5 => '98',
                        ],
                        'lat' => 50.083855,
                        'lon' => 14.453705,
                    ],
                    2 => [
                        'name' => 'Rokycanova',
                        'distance_m' => 471,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '136',
                            1 => '175',
                            2 => '913',
                            3 => '914',
                        ],
                        'lat' => 50.086166,
                        'lon' => 14.455379,
                    ],
                ],
                'train_station' => [
                    'name' => 'Praha hlavní nádraží',
                    'distance_m' => 1489,
                    'lat' => 50.082963,
                    'lon' => 14.436094,
                ],
                'bus_station' => [
                    'name' => 'Ústřední autobusové nádraží Florenc',
                    'distance_m' => 1373,
                    'lat' => 50.089445,
                    'lon' => 14.440608,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 270,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 50.081198,
                        'lon' => 14.455576,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 276,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 50.081188,
                        'lon' => 14.455478,
                    ],
                ],
            ],
            775 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:28:29+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Ripetta',
                        'distance_m' => 179,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '70',
                            1 => '81',
                            2 => '87',
                            3 => '119',
                            4 => '492',
                            5 => '628',
                            6 => '990',
                            7 => 'C3',
                            8 => 'G03',
                            9 => 'n70',
                            10 => 'n201',
                        ],
                        'lat' => 41.907866,
                        'lon' => 12.47588,
                    ],
                    1 => [
                        'name' => 'Babuino/Fontanella',
                        'distance_m' => 211,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '119',
                        ],
                        'lat' => 41.909442,
                        'lon' => 12.477828,
                    ],
                    2 => [
                        'name' => 'Babuino',
                        'distance_m' => 213,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '119',
                        ],
                        'lat' => 41.907899,
                        'lon' => 12.479647,
                    ],
                ],
                'train_station' => [
                    'name' => 'Flaminio',
                    'distance_m' => 578,
                    'lat' => 41.913065,
                    'lon' => 12.476464,
                ],
                'bus_station' => [
                    'name' => 'Paola',
                    'distance_m' => 1332,
                    'lat' => 41.90003,
                    'lon' => 12.465507,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Autorimessa Belsiana',
                        'distance_m' => 258,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 41.906376,
                        'lon' => 12.478955,
                    ],
                    1 => [
                        'name' => 'Parcheggio Lungotevere Arnaldo da Brescia',
                        'distance_m' => 559,
                        'walk_min' => 7,
                        'fee' => null,
                        'lat' => 41.910129,
                        'lon' => 12.473069,
                    ],
                ],
            ],
            778 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:28:51+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Livov, pamätník',
                        'distance_m' => 161,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.250971,
                        'lon' => 21.087942,
                    ],
                    1 => [
                        'name' => 'Livov, most',
                        'distance_m' => 370,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.253629,
                        'lon' => 21.092058,
                    ],
                ],
                'train_station' => null,
                'bus_station' => [
                    'name' => 'Otočište autobusu - SAD',
                    'distance_m' => 7577,
                    'lat' => 49.278349,
                    'lon' => 21.185153,
                ],
                'parking' => [
                ],
            ],
            782 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:30:21+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Lubicz 02',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '10',
                            2 => '12',
                            3 => '14',
                            4 => '62',
                            5 => '74',
                            6 => '78',
                        ],
                        'lat' => 50.065049,
                        'lon' => 19.951104,
                    ],
                    1 => [
                        'name' => 'Lubicz 01',
                        'distance_m' => 333,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '10',
                            1 => '12',
                            2 => '14',
                            3 => '62',
                            4 => '74',
                            5 => '78',
                        ],
                        'lat' => 50.065183,
                        'lon' => 19.952247,
                    ],
                    2 => [
                        'name' => 'Lubicz 03',
                        'distance_m' => 361,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '2',
                        ],
                        'lat' => 50.065564,
                        'lon' => 19.951684,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Parking Wesoła',
                        'distance_m' => 530,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 50.059746,
                        'lon' => 19.953217,
                    ],
                    1 => [
                        'name' => 'Car Park Galeria Krakowska',
                        'distance_m' => 720,
                        'walk_min' => 9,
                        'fee' => 'paid',
                        'lat' => 50.067562,
                        'lon' => 19.946309,
                    ],
                ],
            ],
            783 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:31:06+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hodžovo nám.',
                        'distance_m' => 63,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '42',
                            1 => '44',
                            2 => '47',
                            3 => '83',
                            4 => '84',
                            5 => '93',
                            6 => '147',
                            7 => '184',
                            8 => '299',
                            9 => '598',
                            10 => '599',
                            11 => '699',
                            12 => '798',
                            13 => '799',
                            14 => 'N31',
                            15 => 'N34',
                            16 => 'N44',
                            17 => 'N47',
                            18 => 'N53',
                            19 => 'N55',
                            20 => 'N61',
                            21 => 'N70',
                            22 => 'N72',
                            23 => 'N80',
                            24 => 'N93',
                            25 => 'N95',
                        ],
                        'lat' => 48.148968,
                        'lon' => 17.107187,
                    ],
                    1 => [
                        'name' => 'Suché mýto',
                        'distance_m' => 233,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => 'N61',
                        ],
                        'lat' => 48.147085,
                        'lon' => 17.106866,
                    ],
                    2 => [
                        'name' => 'Poštová',
                        'distance_m' => 283,
                        'walk_min' => 4,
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
                    'distance_m' => 1156,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1559,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            784 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:31:44+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Karlova',
                        'distance_m' => 44,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '57',
                            1 => '75',
                            2 => 'N94',
                        ],
                        'lat' => 49.213468,
                        'lon' => 16.643909,
                    ],
                    1 => [
                        'name' => 'Maloměřický most',
                        'distance_m' => 263,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '57',
                            2 => 'N94',
                        ],
                        'lat' => 49.215191,
                        'lon' => 16.643875,
                    ],
                    2 => [
                        'name' => 'Kulkova',
                        'distance_m' => 489,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '64',
                        ],
                        'lat' => 49.211663,
                        'lon' => 16.648227,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brno hlavní nádraží',
                    'distance_m' => 3342,
                    'lat' => 49.190666,
                    'lon' => 16.613257,
                ],
                'bus_station' => [
                    'name' => 'Autobusové nádraží Grand',
                    'distance_m' => 3057,
                    'lat' => 49.193423,
                    'lon' => 16.614443,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 431,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 49.213589,
                        'lon' => 16.63875,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 524,
                        'walk_min' => 7,
                        'fee' => null,
                        'lat' => 49.211495,
                        'lon' => 16.648526,
                    ],
                ],
            ],
            785 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:32:27+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nám. Majstra Pavla',
                        'distance_m' => 196,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.025317,
                        'lon' => 20.587652,
                    ],
                    1 => [
                        'name' => 'Košická',
                        'distance_m' => 310,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.02737,
                        'lon' => 20.592156,
                    ],
                    2 => [
                        'name' => 'Levoča, Košická brána',
                        'distance_m' => 488,
                        'walk_min' => 7,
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
                    'distance_m' => 987,
                    'lat' => 49.017457,
                    'lon' => 20.588918,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Spišská Nová Ves',
                    'distance_m' => 8824,
                    'lat' => 48.949961,
                    'lon' => 20.556317,
                ],
                'parking' => [
                ],
            ],
            786 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:33:47+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Štúrova č.d.286',
                        'distance_m' => 288,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.057447,
                        'lon' => 20.209732,
                    ],
                    1 => [
                        'name' => 'Pošta',
                        'distance_m' => 306,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.057267,
                        'lon' => 20.203939,
                    ],
                    2 => [
                        'name' => 'Základná škola',
                        'distance_m' => 374,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.059073,
                        'lon' => 20.206935,
                    ],
                ],
                'train_station' => [
                    'name' => 'Svit',
                    'distance_m' => 827,
                    'lat' => 49.060899,
                    'lon' => 20.198,
                ],
                'bus_station' => [
                    'name' => 'Svit, aut.st.',
                    'distance_m' => 464,
                    'lat' => 49.056869,
                    'lon' => 20.200692,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 19,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.056321,
                        'lon' => 20.206842,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 73,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.056351,
                        'lon' => 20.206226,
                    ],
                ],
            ],
            788 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:35:01+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Plebiscito',
                        'distance_m' => 106,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '30',
                            1 => '40',
                            2 => '46',
                            3 => '51',
                            4 => '62',
                            5 => '63',
                            6 => '64',
                            7 => '70',
                            8 => '80',
                            9 => '81',
                            10 => '83',
                            11 => '85',
                            12 => '87',
                            13 => '119',
                            14 => '160',
                            15 => '190F',
                            16 => '492',
                            17 => '628',
                            18 => '916',
                            19 => '916F',
                            20 => 'n5',
                            21 => 'n11',
                            22 => 'n12',
                            23 => 'n15',
                            24 => 'n46',
                            25 => 'n70',
                            26 => 'n90',
                            27 => 'n904',
                            28 => 'n913',
                        ],
                        'lat' => 41.89638,
                        'lon' => 12.480609,
                    ],
                    1 => [
                        'name' => 'Venezia',
                        'distance_m' => 154,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '8',
                            1 => '119',
                        ],
                        'lat' => 41.895213,
                        'lon' => 12.480995,
                    ],
                    2 => [
                        'name' => 'P.za Venezia',
                        'distance_m' => 236,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '40',
                            1 => '46',
                            2 => '60',
                            3 => '64',
                            4 => '70',
                            5 => '80',
                            6 => '170',
                            7 => '190F',
                            8 => '781',
                            9 => '916',
                            10 => '916F',
                            11 => 'n5',
                            12 => 'n8',
                            13 => 'n11',
                            14 => 'n12',
                            15 => 'n15',
                            16 => 'n70',
                            17 => 'n90',
                            18 => 'n201',
                            19 => 'n543',
                            20 => 'n716',
                            21 => 'n904',
                            22 => 'n913',
                        ],
                        'lat' => 41.895048,
                        'lon' => 12.481806,
                    ],
                ],
                'train_station' => [
                    'name' => 'Flaminio',
                    'distance_m' => 1931,
                    'lat' => 41.913065,
                    'lon' => 12.476464,
                ],
                'bus_station' => [
                    'name' => 'P.za Venezia',
                    'distance_m' => 207,
                    'lat' => 41.894793,
                    'lon' => 12.481851,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parcheggio via della Pigna',
                        'distance_m' => 221,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 41.897084,
                        'lon' => 12.47841,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 176,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 41.897096,
                        'lon' => 12.480328,
                    ],
                ],
            ],
            799 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T07:36:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Turecký rad III.',
                        'distance_m' => 158,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '5',
                        ],
                        'lat' => 48.220377,
                        'lon' => 18.599135,
                    ],
                    1 => [
                        'name' => 'TESCO, hypermarket',
                        'distance_m' => 370,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '8',
                            1 => '9',
                            2 => '10',
                            3 => '11',
                            4 => '12',
                        ],
                        'lat' => 48.223196,
                        'lon' => 18.597871,
                    ],
                    2 => [
                        'name' => 'Turecký rad',
                        'distance_m' => 376,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '8',
                            1 => '9',
                            2 => '11',
                            3 => '12',
                        ],
                        'lat' => 48.218036,
                        'lon' => 18.598943,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko pred športovou halou',
                        'distance_m' => 60,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.220939,
                        'lon' => 18.597183,
                    ],
                    1 => [
                        'name' => 'Parkovisko-ELIT',
                        'distance_m' => 419,
                        'walk_min' => 6,
                        'fee' => 'free',
                        'lat' => 48.223091,
                        'lon' => 18.599878,
                    ],
                ],
            ],
        ];
    }
};
