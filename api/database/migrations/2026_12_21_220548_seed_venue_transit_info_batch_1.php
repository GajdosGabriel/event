<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * pre prvých 37 miest (zoradených podľa počtu eventov).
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
            4 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:33:38+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nám. sv. Františka',
                        'distance_m' => 69,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                            2 => 'N34',
                        ],
                        'lat' => 48.159215,
                        'lon' => 17.051325,
                    ],
                    1 => [
                        'name' => 'Nad lúčkami',
                        'distance_m' => 374,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                            2 => 'N34',
                        ],
                        'lat' => 48.15682,
                        'lon' => 17.052713,
                    ],
                    2 => [
                        'name' => 'Borská',
                        'distance_m' => 491,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                            2 => '35',
                            3 => 'N34',
                        ],
                        'lat' => 48.16217,
                        'lon' => 17.048556,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 4043,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 5848,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 48,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.159801,
                        'lon' => 17.051933,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 106,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.160065,
                        'lon' => 17.05267,
                    ],
                ],
            ],
            6 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:47:58+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 118,
                        'walk_min' => 2,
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
                        'distance_m' => 186,
                        'walk_min' => 3,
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
                        'distance_m' => 439,
                        'walk_min' => 6,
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
                    'distance_m' => 1663,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1795,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž City',
                        'distance_m' => 293,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.145991,
                        'lon' => 17.103238,
                    ],
                    1 => [
                        'name' => 'Garage Konventná',
                        'distance_m' => 389,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.146905,
                        'lon' => 17.104249,
                    ],
                ],
            ],
            11 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:27:52+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Pezinok, Trhovisko',
                        'distance_m' => 140,
                        'walk_min' => 2,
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
                    1 => [
                        'name' => 'Pezinok, Radničné námestie',
                        'distance_m' => 475,
                        'walk_min' => 6,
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
                    2 => [
                        'name' => 'Pezinok, Trnavská',
                        'distance_m' => 499,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '22',
                            2 => '249',
                            3 => '540',
                            4 => '545',
                            5 => '550',
                            6 => '555',
                            7 => '565',
                            8 => '599',
                        ],
                        'lat' => 48.29148,
                        'lon' => 17.269805,
                    ],
                ],
                'train_station' => [
                    'name' => 'Pezinok',
                    'distance_m' => 775,
                    'lat' => 48.282462,
                    'lon' => 17.270383,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 143,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.289344,
                        'lon' => 17.267492,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 165,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.289426,
                        'lon' => 17.267705,
                    ],
                ],
            ],
            13 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:34:39+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Poliklinika Sever',
                        'distance_m' => 138,
                        'walk_min' => 2,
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
                    1 => [
                        'name' => 'Bocatiova',
                        'distance_m' => 235,
                        'walk_min' => 3,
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
                        'name' => 'Národné námestie',
                        'distance_m' => 353,
                        'walk_min' => 5,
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
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 25,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.731266,
                        'lon' => 21.250557,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 48,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.730882,
                        'lon' => 21.250024,
                    ],
                ],
            ],
            18 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:56:12+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Laurínska ul., dolná',
                        'distance_m' => 324,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.667959,
                        'lon' => 19.119251,
                    ],
                    1 => [
                        'name' => 'Badín, Banská ul.',
                        'distance_m' => 395,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.666225,
                        'lon' => 19.121325,
                    ],
                    2 => [
                        'name' => 'Badín, ZŠ',
                        'distance_m' => 686,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.665396,
                        'lon' => 19.127589,
                    ],
                ],
                'train_station' => [
                    'name' => 'Zvolen osobná stanica',
                    'distance_m' => 11062,
                    'lat' => 48.569499,
                    'lon' => 19.120749,
                ],
                'bus_station' => [
                    'name' => 'Banská Bystrica, Autobusová stanica',
                    'distance_m' => 7796,
                    'lat' => 48.734819,
                    'lon' => 19.158926,
                ],
                'parking' => [
                ],
            ],
            21 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:43:42+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Modra, Dolná',
                        'distance_m' => 43,
                        'walk_min' => 1,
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
                        'name' => 'Modra, Dukelská',
                        'distance_m' => 554,
                        'walk_min' => 7,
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
                    2 => [
                        'name' => 'Modra, Štúrova',
                        'distance_m' => 568,
                        'walk_min' => 8,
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
                ],
                'train_station' => [
                    'name' => 'Šenkvice',
                    'distance_m' => 4245,
                    'lat' => 48.301749,
                    'lon' => 17.346169,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 113,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.33275,
                        'lon' => 17.311149,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 194,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.333336,
                        'lon' => 17.314116,
                    ],
                ],
            ],
            23 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T20:54:23+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Banská Bystrica, AS',
                        'distance_m' => 311,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => 'K811',
                            1 => 'K815',
                        ],
                        'lat' => 48.734918,
                        'lon' => 19.158886,
                    ],
                    1 => [
                        'name' => 'Mičinská, Kazačok',
                        'distance_m' => 334,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.732577,
                        'lon' => 19.158918,
                    ],
                    2 => [
                        'name' => 'Autobusová stanica',
                        'distance_m' => 349,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.735191,
                        'lon' => 19.159129,
                    ],
                ],
                'train_station' => [
                    'name' => 'Banská Bystrica',
                    'distance_m' => 599,
                    'lat' => 48.734955,
                    'lon' => 19.163876,
                ],
                'bus_station' => [
                    'name' => 'Banská Bystrica, Autobusová stanica',
                    'distance_m' => 247,
                    'lat' => 48.734819,
                    'lon' => 19.158926,
                ],
            ],
            49 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:57:21+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Svoradova',
                        'distance_m' => 139,
                        'walk_min' => 2,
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
                        'distance_m' => 285,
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
                        'lat' => 48.146463,
                        'lon' => 17.103184,
                    ],
                    2 => [
                        'name' => 'Zámocká',
                        'distance_m' => 291,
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
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Garáž City',
                        'distance_m' => 261,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.145991,
                        'lon' => 17.103238,
                    ],
                    1 => [
                        'name' => 'Garáž Hrad',
                        'distance_m' => 353,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.142847,
                        'lon' => 17.100704,
                    ],
                ],
            ],
            53 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:31:26+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kostolná-Záriečie, rázc.',
                        'distance_m' => 171,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.876858,
                        'lon' => 17.974782,
                    ],
                    1 => [
                        'name' => 'Kostolná-Záriečie, Nová štvrť',
                        'distance_m' => 546,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.878801,
                        'lon' => 17.967576,
                    ],
                    2 => [
                        'name' => 'Kostolná-Záriečie',
                        'distance_m' => 634,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.876084,
                        'lon' => 17.966675,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trenčianska Turná',
                    'distance_m' => 3968,
                    'lat' => 48.858858,
                    'lon' => 18.019456,
                ],
                'bus_station' => [
                    'name' => 'Trenčín, aut. st.',
                    'distance_m' => 6086,
                    'lat' => 48.896068,
                    'lon' => 18.051576,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 225,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.877603,
                        'lon' => 17.975704,
                    ],
                ],
            ],
            59 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:32:36+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Depo Trnávka',
                        'distance_m' => 96,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '37',
                            1 => '53',
                            2 => '58',
                            3 => '63',
                            4 => '96',
                            5 => '598',
                            6 => '605',
                            7 => '609',
                            8 => '699',
                        ],
                        'lat' => 48.174683,
                        'lon' => 17.163789,
                    ],
                    1 => [
                        'name' => 'Rádiová',
                        'distance_m' => 331,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '58',
                            1 => '60',
                            2 => '65',
                        ],
                        'lat' => 48.174217,
                        'lon' => 17.166239,
                    ],
                    2 => [
                        'name' => 'Bojnická',
                        'distance_m' => 483,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '37',
                            1 => '53',
                            2 => '63',
                            3 => '65',
                            4 => '96',
                            5 => '598',
                            6 => '605',
                            7 => '609',
                            8 => '699',
                        ],
                        'lat' => 48.177173,
                        'lon' => 17.166573,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 25,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.174953,
                        'lon' => 17.162913,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 56,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.175132,
                        'lon' => 17.162416,
                    ],
                ],
            ],
            88 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:39:34+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hájnická',
                        'distance_m' => 653,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '11',
                        ],
                        'lat' => 48.295638,
                        'lon' => 18.031401,
                    ],
                    1 => [
                        'name' => 'Lukov dvor',
                        'distance_m' => 700,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '11',
                        ],
                        'lat' => 48.294775,
                        'lon' => 18.042008,
                    ],
                ],
                'train_station' => [
                    'name' => 'Nitra zastávka',
                    'distance_m' => 2696,
                    'lat' => 48.311707,
                    'lon' => 18.056871,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 3572,
                    'lat' => 48.303519,
                    'lon' => 18.08079,
                ],
                'parking' => [
                ],
            ],
            90 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:58:19+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Štefánikovo nábrežie',
                        'distance_m' => 339,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '4',
                        ],
                        'lat' => 48.73358,
                        'lon' => 19.151582,
                    ],
                    1 => [
                        'name' => 'Banská Bystrica, AS',
                        'distance_m' => 360,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => 'K811',
                            1 => 'K815',
                        ],
                        'lat' => 48.734908,
                        'lon' => 19.158887,
                    ],
                    2 => [
                        'name' => 'Bellušova',
                        'distance_m' => 366,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.732596,
                        'lon' => 19.15182,
                    ],
                ],
                'train_station' => [
                    'name' => 'Banská Bystrica',
                    'distance_m' => 643,
                    'lat' => 48.734955,
                    'lon' => 19.163876,
                ],
                'bus_station' => [
                    'name' => 'Banská Bystrica, Autobusová stanica',
                    'distance_m' => 287,
                    'lat' => 48.734819,
                    'lon' => 19.158926,
                ],
                'parking' => [
                ],
            ],
            109 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:31:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Námestie osloboditeľov',
                        'distance_m' => 434,
                        'walk_min' => 6,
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
                        'name' => 'Jakabov palác',
                        'distance_m' => 479,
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
                        'lat' => 48.720773,
                        'lon' => 21.263387,
                    ],
                    2 => [
                        'name' => 'Alžbetina, Rektorát UPJŠ',
                        'distance_m' => 514,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.719785,
                        'lon' => 21.252664,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Parkovací dom hotela DoubleTree',
                        'distance_m' => 408,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.717923,
                        'lon' => 21.260878,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 128,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.719437,
                        'lon' => 21.257638,
                    ],
                ],
            ],
            111 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:50:31+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Záporožská',
                        'distance_m' => 219,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '80',
                            1 => '88',
                            2 => 'N95',
                        ],
                        'lat' => 48.125362,
                        'lon' => 17.096614,
                    ],
                    1 => [
                        'name' => 'Kapitulský dvor',
                        'distance_m' => 275,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '80',
                            1 => 'N80',
                        ],
                        'lat' => 48.122893,
                        'lon' => 17.092795,
                    ],
                    2 => [
                        'name' => 'Gercenova',
                        'distance_m' => 474,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '88',
                            1 => '99',
                            2 => 'N95',
                        ],
                        'lat' => 48.12403,
                        'lon' => 17.099906,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 3953,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 3542,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            115 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:59:09+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Na Straník',
                        'distance_m' => 176,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '27',
                        ],
                        'lat' => 49.239103,
                        'lon' => 18.812742,
                    ],
                    1 => [
                        'name' => 'Na chotári',
                        'distance_m' => 591,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '27',
                        ],
                        'lat' => 49.239661,
                        'lon' => 18.808158,
                    ],
                    2 => [
                        'name' => 'Zástranie',
                        'distance_m' => 664,
                        'walk_min' => 9,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '27',
                        ],
                        'lat' => 49.242789,
                        'lon' => 18.817346,
                    ],
                ],
                'train_station' => [
                    'name' => 'Žilina osobná stanica',
                    'distance_m' => 5041,
                    'lat' => 49.226848,
                    'lon' => 18.747267,
                ],
                'bus_station' => [
                    'name' => 'Žilina',
                    'distance_m' => 5073,
                    'lat' => 49.224917,
                    'lon' => 18.747647,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 43,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.238624,
                        'lon' => 18.814744,
                    ],
                ],
            ],
            116 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T22:00:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hronský Beňadik, ZŠ',
                        'distance_m' => 155,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.346152,
                        'lon' => 18.556192,
                    ],
                    1 => [
                        'name' => 'Hronský Beňadik, námestie',
                        'distance_m' => 364,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.345803,
                        'lon' => 18.558379,
                    ],
                    2 => [
                        'name' => 'Hronský Beňadik, nám.',
                        'distance_m' => 418,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.345439,
                        'lon' => 18.558827,
                    ],
                ],
                'train_station' => [
                    'name' => 'Kozárovce',
                    'distance_m' => 4196,
                    'lat' => 48.310722,
                    'lon' => 18.536187,
                ],
                'bus_station' => [
                    'name' => 'Tlmače, aut. st. Tatravagónka',
                    'distance_m' => 6329,
                    'lat' => 48.290164,
                    'lon' => 18.541568,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 170,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.345947,
                        'lon' => 18.556256,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 360,
                        'walk_min' => 5,
                        'fee' => 'free',
                        'lat' => 48.344519,
                        'lon' => 18.557208,
                    ],
                ],
            ],
            133 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:28:28+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Suché mýto',
                        'distance_m' => 83,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => 'N61',
                        ],
                        'lat' => 48.146821,
                        'lon' => 17.107142,
                    ],
                    1 => [
                        'name' => 'Poštová',
                        'distance_m' => 178,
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
                        'name' => 'Kapucínska',
                        'distance_m' => 193,
                        'walk_min' => 3,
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
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1419,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1613,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko CENTRUM - Veľký Kostol',
                        'distance_m' => 213,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.146926,
                        'lon' => 17.104729,
                    ],
                    1 => [
                        'name' => 'Garage Konventná',
                        'distance_m' => 253,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.146905,
                        'lon' => 17.104249,
                    ],
                ],
            ],
            710 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T20:53:29+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hurbanova',
                        'distance_m' => 254,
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
                        'name' => 'Hollého',
                        'distance_m' => 341,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '24',
                        ],
                        'lat' => 49.227799,
                        'lon' => 18.733165,
                    ],
                    2 => [
                        'name' => 'Veľká okružná',
                        'distance_m' => 463,
                        'walk_min' => 6,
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
                    'name' => 'Žilina osobná stanica',
                    'distance_m' => 842,
                    'lat' => 49.226848,
                    'lon' => 18.747267,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Žilina',
                    'distance_m' => 820,
                    'lat' => 49.224345,
                    'lon' => 18.746749,
                ],
            ],
            715 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:36:06+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Centrum',
                        'distance_m' => 311,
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
                        'name' => 'Kapucínska',
                        'distance_m' => 333,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                        ],
                        'lat' => 48.145159,
                        'lon' => 17.105558,
                    ],
                    2 => [
                        'name' => 'Jesenského',
                        'distance_m' => 345,
                        'walk_min' => 5,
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
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1673,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1500,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            717 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:42:46+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vodná',
                        'distance_m' => 315,
                        'walk_min' => 4,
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
                        'name' => 'Námestie Maratónu mieru',
                        'distance_m' => 325,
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
                        'lat' => 48.726499,
                        'lon' => 21.255498,
                    ],
                    2 => [
                        'name' => 'Mlynská bašta',
                        'distance_m' => 369,
                        'walk_min' => 5,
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
                        'lat' => 48.727009,
                        'lon' => 21.257466,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 934,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 845,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Ambassador',
                        'distance_m' => 103,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.725106,
                        'lon' => 21.256954,
                    ],
                    1 => [
                        'name' => 'Jumbo Centrum',
                        'distance_m' => 585,
                        'walk_min' => 8,
                        'fee' => 'paid',
                        'lat' => 48.728538,
                        'lon' => 21.257863,
                    ],
                ],
            ],
            723 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T22:02:06+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Jesenského',
                        'distance_m' => 258,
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
                    1 => [
                        'name' => 'Centrum',
                        'distance_m' => 280,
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
                    2 => [
                        'name' => 'Poštová',
                        'distance_m' => 411,
                        'walk_min' => 6,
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
                    'distance_m' => 1716,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1450,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            733 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:33:09+00:00',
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
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 118,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.151932,
                        'lon' => 17.165565,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 119,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.151882,
                        'lon' => 17.164148,
                    ],
                ],
            ],
            789 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T22:02:53+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nemocnica Ružinov',
                        'distance_m' => 238,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                            1 => '50',
                            2 => '75',
                            3 => 'N70',
                        ],
                        'lat' => 48.156538,
                        'lon' => 17.15192,
                    ],
                    1 => [
                        'name' => 'Herlianska',
                        'distance_m' => 388,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                            1 => '50',
                            2 => '75',
                            3 => 'N70',
                        ],
                        'lat' => 48.156942,
                        'lon' => 17.154916,
                    ],
                    2 => [
                        'name' => 'Mliekarenská',
                        'distance_m' => 520,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '49',
                            1 => '66',
                            2 => '74',
                            3 => '98',
                            4 => 'N61',
                        ],
                        'lat' => 48.154286,
                        'lon' => 17.146625,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 3422,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1965,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Nemocnica Ružinov',
                        'distance_m' => 199,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.156266,
                        'lon' => 17.152291,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 169,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.154627,
                        'lon' => 17.150382,
                    ],
                ],
            ],
            795 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:29:15+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Most SNP',
                        'distance_m' => 186,
                        'walk_min' => 3,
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
                    1 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 413,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                            0 => '9',
                        ],
                        'lat' => 48.144945,
                        'lon' => 17.104972,
                    ],
                    2 => [
                        'name' => 'Nám. Ľ. Štúra',
                        'distance_m' => 438,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '4',
                            2 => '29',
                            3 => '37',
                            4 => '50',
                            5 => '70',
                            6 => '133',
                            7 => 'N33',
                        ],
                        'lat' => 48.139968,
                        'lon' => 17.108512,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1900,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1837,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Hrad',
                        'distance_m' => 406,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.142847,
                        'lon' => 17.100704,
                    ],
                    1 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 550,
                        'walk_min' => 7,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                ],
            ],
            803 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:44:33+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Námestie Štefana Moyzesa',
                        'distance_m' => 218,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.737006,
                        'lon' => 19.147032,
                    ],
                    1 => [
                        'name' => 'Národná',
                        'distance_m' => 441,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '4',
                        ],
                        'lat' => 48.73233,
                        'lon' => 19.146272,
                    ],
                    2 => [
                        'name' => 'Strieborné námestie',
                        'distance_m' => 460,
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
                'train_station' => [
                    'name' => 'Banská Bystrica',
                    'distance_m' => 1286,
                    'lat' => 48.734955,
                    'lon' => 19.163876,
                ],
                'bus_station' => [
                    'name' => 'Banská Bystrica, Autobusová stanica',
                    'distance_m' => 925,
                    'lat' => 48.734819,
                    'lon' => 19.158926,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 110,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.735008,
                        'lon' => 19.147287,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 141,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.736466,
                        'lon' => 19.146862,
                    ],
                ],
            ],
            823 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:45:50+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Hlboká',
                        'distance_m' => 141,
                        'walk_min' => 2,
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
                        'name' => 'Starohájska',
                        'distance_m' => 208,
                        'walk_min' => 3,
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
                    2 => [
                        'name' => 'Poliklinika',
                        'distance_m' => 625,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '4',
                            2 => '6',
                            3 => '7',
                            4 => '8',
                            5 => 'N1',
                        ],
                        'lat' => 48.380105,
                        'lon' => 17.598399,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 1160,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 1128,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Zóna C',
                        'distance_m' => 294,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.378887,
                        'lon' => 17.594969,
                    ],
                    1 => [
                        'name' => 'Zóna A',
                        'distance_m' => 296,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 48.380487,
                        'lon' => 17.589392,
                    ],
                ],
            ],
            842 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:40:44+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Spišské Podhradie,Kapitula',
                        'distance_m' => 151,
                        'walk_min' => 2,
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
                    'distance_m' => 1231,
                    'lat' => 48.995799,
                    'lon' => 20.756064,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 143,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.000431,
                        'lon' => 20.742328,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 205,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 49.001916,
                        'lon' => 20.74026,
                    ],
                ],
            ],
            850 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:46:47+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Smižany,pošta',
                        'distance_m' => 158,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '10',
                            2 => '11',
                        ],
                        'lat' => 48.955655,
                        'lon' => 20.515462,
                    ],
                    1 => [
                        'name' => 'Smižany,kaštieľ',
                        'distance_m' => 258,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '4',
                            2 => '10',
                        ],
                        'lat' => 48.956114,
                        'lon' => 20.514428,
                    ],
                    2 => [
                        'name' => 'Smižany,Maša rázc.',
                        'distance_m' => 380,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '10',
                            2 => '11',
                        ],
                        'lat' => 48.952833,
                        'lon' => 20.512852,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 379,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.957314,
                        'lon' => 20.515799,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 401,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 48.957444,
                        'lon' => 20.515407,
                    ],
                ],
            ],
            972 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:37:58+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Lanovka',
                        'distance_m' => 143,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '10',
                        ],
                        'lat' => 48.331151,
                        'lon' => 18.097561,
                    ],
                    1 => [
                        'name' => 'Orechová',
                        'distance_m' => 360,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '10',
                        ],
                        'lat' => 48.331674,
                        'lon' => 18.10082,
                    ],
                    2 => [
                        'name' => 'Chmeľová dolina',
                        'distance_m' => 398,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                        ],
                        'lat' => 48.330606,
                        'lon' => 18.093455,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 66,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.330348,
                        'lon' => 18.097052,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 106,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.330676,
                        'lon' => 18.09689,
                    ],
                ],
            ],
            973 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:51:17+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Lomnická',
                        'distance_m' => 121,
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
                        'lat' => 48.974358,
                        'lon' => 21.262424,
                    ],
                    1 => [
                        'name' => 'Suvorovova',
                        'distance_m' => 336,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '11',
                        ],
                        'lat' => 48.976268,
                        'lon' => 21.265736,
                    ],
                    2 => [
                        'name' => 'Solivarská',
                        'distance_m' => 400,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '46',
                            2 => 'N1',
                        ],
                        'lat' => 48.977433,
                        'lon' => 21.265225,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prešov',
                    'distance_m' => 1329,
                    'lat' => 48.983305,
                    'lon' => 21.248981,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 1326,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 40,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.97494,
                        'lon' => 21.26237,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 111,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.974731,
                        'lon' => 21.263347,
                    ],
                ],
            ],
            988 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:52:57+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 158,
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
                        'distance_m' => 290,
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
                        'distance_m' => 334,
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
                    'distance_m' => 1624,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1631,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            996 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:53:29+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 156,
                        'walk_min' => 2,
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
                        'distance_m' => 249,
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
                        'distance_m' => 439,
                        'walk_min' => 6,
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
                    'distance_m' => 1687,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1743,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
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
                        'name' => 'Garáž City',
                        'distance_m' => 360,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.145991,
                        'lon' => 17.103238,
                    ],
                ],
            ],
            1009 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T22:03:39+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Sídl.Západ,kostol',
                        'distance_m' => 123,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '8',
                            2 => '10',
                            3 => '11',
                        ],
                        'lat' => 48.954946,
                        'lon' => 20.531799,
                    ],
                    1 => [
                        'name' => 'ZŠ Hutnícka',
                        'distance_m' => 270,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '8',
                            2 => '10',
                            3 => '11',
                        ],
                        'lat' => 48.953282,
                        'lon' => 20.535286,
                    ],
                    2 => [
                        'name' => 'Smižany,Iliašovská č.d.414',
                        'distance_m' => 510,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '4',
                            2 => '10',
                        ],
                        'lat' => 48.957964,
                        'lon' => 20.531378,
                    ],
                ],
                'train_station' => [
                    'name' => 'Spišská Nová Ves',
                    'distance_m' => 2067,
                    'lat' => 48.950428,
                    'lon' => 20.560538,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Spišská Nová Ves',
                    'distance_m' => 1781,
                    'lat' => 48.949961,
                    'lon' => 20.556317,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 24,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.954456,
                        'lon' => 20.533154,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 64,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.954886,
                        'lon' => 20.532792,
                    ],
                ],
            ],
            1026 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:54:38+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Poštová',
                        'distance_m' => 245,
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
                    1 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 255,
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
                    2 => [
                        'name' => 'Suché mýto',
                        'distance_m' => 289,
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
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1578,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1518,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 51,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                    1 => [
                        'name' => 'Parkovisko CENTRUM - Veľký Kostol',
                        'distance_m' => 434,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.146926,
                        'lon' => 17.104729,
                    ],
                ],
            ],
            1050 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:41:51+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Cavalleggeri/S. Pietro',
                        'distance_m' => 318,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '34',
                            1 => '46',
                            2 => '62',
                            3 => '64',
                            4 => '98',
                            5 => '190F',
                            6 => '881',
                            7 => '916',
                            8 => '916F',
                            9 => '982',
                            10 => 'n15',
                            11 => 'n46',
                            12 => 'n904',
                        ],
                        'lat' => 41.900361,
                        'lon' => 12.455604,
                    ],
                    1 => [
                        'name' => 'Aurelia/Bonifacio VIII',
                        'distance_m' => 328,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '34',
                            1 => '46',
                            2 => 'n46',
                        ],
                        'lat' => 41.899853,
                        'lon' => 12.453057,
                    ],
                    2 => [
                        'name' => 'Cavalleggeri/Gregorio VII',
                        'distance_m' => 358,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '34',
                            1 => '98',
                            2 => '190F',
                            3 => '881',
                            4 => '916',
                            5 => '916F',
                            6 => '982',
                            7 => 'n15',
                            8 => 'n904',
                        ],
                        'lat' => 41.899589,
                        'lon' => 12.453517,
                    ],
                ],
                'train_station' => [
                    'name' => 'Città del Vaticano',
                    'distance_m' => 270,
                    'lat' => 41.90088,
                    'lon' => 12.45093,
                ],
                'bus_station' => [
                    'name' => 'Cipro',
                    'distance_m' => 708,
                    'lat' => 41.906972,
                    'lon' => 12.44811,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parcheggio della Stazione',
                        'distance_m' => 278,
                        'walk_min' => 4,
                        'fee' => 'free',
                        'lat' => 41.901168,
                        'lon' => 12.45138,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 106,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 41.901472,
                        'lon' => 12.454159,
                    ],
                ],
            ],
            1107 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T22:04:56+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Alžbetina, Rektorát UPJŠ',
                        'distance_m' => 309,
                        'walk_min' => 4,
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
                        'distance_m' => 369,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.72171,
                        'lon' => 21.251948,
                    ],
                    2 => [
                        'name' => 'Múzeum obetí komunizmu',
                        'distance_m' => 471,
                        'walk_min' => 6,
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
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 1001,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 875,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 16,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.720862,
                        'lon' => 21.255755,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 130,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.721653,
                        'lon' => 21.25533,
                    ],
                ],
            ],
            1196 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-21T21:25:26+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Nám. sv. Františka',
                        'distance_m' => 69,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                            2 => 'N34',
                        ],
                        'lat' => 48.159215,
                        'lon' => 17.051325,
                    ],
                    1 => [
                        'name' => 'Nad lúčkami',
                        'distance_m' => 374,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                            2 => 'N34',
                        ],
                        'lat' => 48.15682,
                        'lon' => 17.052713,
                    ],
                    2 => [
                        'name' => 'Borská',
                        'distance_m' => 491,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '9',
                            2 => '35',
                            3 => 'N34',
                        ],
                        'lat' => 48.16217,
                        'lon' => 17.048556,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 4043,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 5848,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 48,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.159801,
                        'lon' => 17.051933,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 106,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.160065,
                        'lon' => 17.05267,
                    ],
                ],
            ],
        ];
    }
};
