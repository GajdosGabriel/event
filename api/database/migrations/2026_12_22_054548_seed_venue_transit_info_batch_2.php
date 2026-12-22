<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — druhá dávka (39 miest zoradených podľa počtu eventov).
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
            2 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:38:16+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dohnányho',
                        'distance_m' => 254,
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
                        'lat' => 48.367985,
                        'lon' => 17.586071,
                    ],
                    1 => [
                        'name' => 'Coburgova',
                        'distance_m' => 303,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '5',
                            1 => '12',
                            2 => '666',
                        ],
                        'lat' => 48.365336,
                        'lon' => 17.581606,
                    ],
                    2 => [
                        'name' => 'Zelenečská',
                        'distance_m' => 393,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '4',
                            3 => '5',
                            4 => '12',
                            5 => '22',
                            6 => '666',
                        ],
                        'lat' => 48.36541,
                        'lon' => 17.588109,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 349,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Trnava, Autobusová stanica',
                    'distance_m' => 374,
                    'lat' => 48.36965,
                    'lon' => 17.582085,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Zóna B',
                        'distance_m' => 463,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.369492,
                        'lon' => 17.586772,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 241,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.365691,
                        'lon' => 17.586476,
                    ],
                ],
            ],
            10 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:14:28+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vajanského',
                        'distance_m' => 245,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '12',
                            1 => '27',
                        ],
                        'lat' => 49.001642,
                        'lon' => 21.242798,
                    ],
                    1 => [
                        'name' => 'Trojica',
                        'distance_m' => 300,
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
                        'lat' => 48.999186,
                        'lon' => 21.23973,
                    ],
                    2 => [
                        'name' => 'Duklianska',
                        'distance_m' => 425,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '7',
                            2 => '12',
                            3 => '17',
                            4 => '21',
                            5 => '27',
                            6 => '28',
                            7 => '41',
                            8 => '43',
                        ],
                        'lat' => 49.002798,
                        'lon' => 21.241451,
                    ],
                ],
                'train_station' => [
                    'name' => 'Prešov',
                    'distance_m' => 1897,
                    'lat' => 48.983305,
                    'lon' => 21.248981,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 1812,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Centrum Parking',
                        'distance_m' => 236,
                        'walk_min' => 3,
                        'fee' => 'paid',
                        'lat' => 48.998184,
                        'lon' => 21.243015,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 85,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 49.000272,
                        'lon' => 21.242119,
                    ],
                ],
            ],
            46 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:12:36+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zochova',
                        'distance_m' => 114,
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
                        'lat' => 48.146463,
                        'lon' => 17.103184,
                    ],
                    1 => [
                        'name' => 'Suché mýto',
                        'distance_m' => 264,
                        'walk_min' => 4,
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
                        'name' => 'Hodžovo nám.',
                        'distance_m' => 299,
                        'walk_min' => 4,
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
                        'lat' => 48.148099,
                        'lon' => 17.106828,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1343,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1818,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garage Konventná',
                        'distance_m' => 30,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.146905,
                        'lon' => 17.104249,
                    ],
                    1 => [
                        'name' => 'Parkovisko CENTRUM - Veľký Kostol',
                        'distance_m' => 69,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.146926,
                        'lon' => 17.104729,
                    ],
                ],
            ],
            54 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:06:11+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Drienica, hotel Javorná',
                        'distance_m' => 234,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.143319,
                        'lon' => 21.114885,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 55,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 49.142341,
                        'lon' => 21.113496,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 64,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 49.14208,
                        'lon' => 21.113569,
                    ],
                ],
            ],
            60 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:39:37+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zelená stráň, obchodné centrá',
                        'distance_m' => 259,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.727297,
                        'lon' => 21.294137,
                    ],
                    1 => [
                        'name' => 'Darg. hrdinov, Miestny úrad',
                        'distance_m' => 321,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '15',
                            1 => '17',
                            2 => '20',
                            3 => '32',
                            4 => '54',
                            5 => '55',
                            6 => '71',
                            7 => '72',
                        ],
                        'lat' => 48.730191,
                        'lon' => 21.290649,
                    ],
                    2 => [
                        'name' => 'Zelená stráň',
                        'distance_m' => 334,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.726858,
                        'lon' => 21.294907,
                    ],
                ],
                'train_station' => [
                    'name' => 'Košice',
                    'distance_m' => 1968,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 2105,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                ],
            ],
            66 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:19:42+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Úrad vlády SR',
                        'distance_m' => 139,
                        'walk_min' => 2,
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
                        'lat' => 48.153591,
                        'lon' => 17.110643,
                    ],
                    1 => [
                        'name' => 'Prezident. záhrada',
                        'distance_m' => 201,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '44',
                            1 => 'N44',
                        ],
                        'lat' => 48.151218,
                        'lon' => 17.110482,
                    ],
                    2 => [
                        'name' => 'Nám. slobody',
                        'distance_m' => 296,
                        'walk_min' => 4,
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
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 760,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1506,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            74 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:12:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Alžbetina, Rektorát UPJŠ',
                        'distance_m' => 246,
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
                        'distance_m' => 288,
                        'walk_min' => 4,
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
                        'distance_m' => 400,
                        'walk_min' => 5,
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
                    'distance_m' => 1065,
                    'lat' => 48.72202,
                    'lon' => 21.269212,
                ],
                'bus_station' => [
                    'name' => 'Košice, AS',
                    'distance_m' => 940,
                    'lat' => 48.721401,
                    'lon' => 21.267589,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 71,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.721084,
                        'lon' => 21.255502,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 100,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.72151,
                        'lon' => 21.254374,
                    ],
                ],
            ],
            75 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:40:08+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Stephansplatz',
                        'distance_m' => 75,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1A',
                            1 => '2A',
                            2 => '3A',
                        ],
                        'lat' => 48.209031,
                        'lon' => 16.373048,
                    ],
                    1 => [
                        'name' => 'Rotenturmstraße',
                        'distance_m' => 285,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2A',
                        ],
                        'lat' => 48.210344,
                        'lon' => 16.374446,
                    ],
                    2 => [
                        'name' => 'Brandstätte',
                        'distance_m' => 308,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1A',
                            1 => '2A',
                            2 => '3A',
                        ],
                        'lat' => 48.210067,
                        'lon' => 16.370786,
                    ],
                ],
                'train_station' => [
                    'name' => 'Wien Mitte',
                    'distance_m' => 883,
                    'lat' => 48.205632,
                    'lon' => 16.384247,
                ],
                'bus_station' => [
                    'name' => 'Wien Hauptbahnhof (Regionalbusbahnhof)',
                    'distance_m' => 2593,
                    'lat' => 48.185195,
                    'lon' => 16.374539,
                ],
                'parking' => [
                    0 => [
                        'name' => 'City Stephansplatz',
                        'distance_m' => 89,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.208577,
                        'lon' => 16.374075,
                    ],
                    1 => [
                        'name' => 'Hoher Markt',
                        'distance_m' => 449,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.211725,
                        'lon' => 16.373113,
                    ],
                ],
            ],
            87 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:41:12+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kapucínska',
                        'distance_m' => 346,
                        'walk_min' => 5,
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
                        'name' => 'Most SNP',
                        'distance_m' => 363,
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
                    2 => [
                        'name' => 'Nám. Ľ. Štúra',
                        'distance_m' => 419,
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
                    'distance_m' => 1814,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1688,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                ],
            ],
            104 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:08:09+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Šaštín-Stráže, pošta',
                        'distance_m' => 223,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.63801,
                        'lon' => 17.144983,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            107 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:20:28+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vodná',
                        'distance_m' => 436,
                        'walk_min' => 6,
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
                        'name' => 'Múzeum obetí komunizmu',
                        'distance_m' => 438,
                        'walk_min' => 6,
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
                    2 => [
                        'name' => 'Slovenský rozhlas',
                        'distance_m' => 450,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.72171,
                        'lon' => 21.251948,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Ambassador',
                        'distance_m' => 329,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.725106,
                        'lon' => 21.256954,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 159,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.72237,
                        'lon' => 21.254969,
                    ],
                ],
            ],
            110 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:42:26+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Spišské Podhradie,Kapitula',
                        'distance_m' => 284,
                        'walk_min' => 4,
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
                    'distance_m' => 1115,
                    'lat' => 48.995799,
                    'lon' => 20.756064,
                ],
                'bus_station' => null,
                'parking' => [
                ],
            ],
            114 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:43:39+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Liptovský Mikuláš, Čs. brigády, ZŠ',
                        'distance_m' => 290,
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
                        'distance_m' => 326,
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
                        'distance_m' => 406,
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
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 94,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.083789,
                        'lon' => 19.615611,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 160,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 49.081976,
                        'lon' => 19.615665,
                    ],
                ],
            ],
            121 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:12:09+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Štefánikova',
                        'distance_m' => 125,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '3',
                            2 => '4',
                            3 => '6',
                        ],
                        'lat' => 49.05689,
                        'lon' => 20.303737,
                    ],
                    1 => [
                        'name' => 'Tatranské námestie',
                        'distance_m' => 345,
                        'walk_min' => 5,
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
                    2 => [
                        'name' => 'Okresný úrad',
                        'distance_m' => 355,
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
                    'distance_m' => 793,
                    'lat' => 49.060091,
                    'lon' => 20.294941,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Poprad',
                    'distance_m' => 878,
                    'lat' => 49.059014,
                    'lon' => 20.29272,
                ],
                'parking' => [
                ],
            ],
            124 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:21:27+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Štefánikovo námestie',
                        'distance_m' => 130,
                        'walk_min' => 2,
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
                            7 => '30',
                            8 => '50',
                        ],
                        'lat' => 49.222922,
                        'lon' => 18.746888,
                    ],
                    1 => [
                        'name' => 'Žilina, AS',
                        'distance_m' => 171,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '116',
                            1 => '915',
                        ],
                        'lat' => 49.224636,
                        'lon' => 18.746968,
                    ],
                    2 => [
                        'name' => 'Železničná stanica',
                        'distance_m' => 366,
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
                            4 => '14',
                            5 => '16',
                            6 => '23',
                            7 => '24',
                            8 => '29',
                            9 => '30',
                            10 => '50',
                        ],
                        'lat' => 49.22595,
                        'lon' => 18.74779,
                    ],
                ],
                'train_station' => [
                    'name' => 'Žilina osobná stanica',
                    'distance_m' => 373,
                    'lat' => 49.226848,
                    'lon' => 18.747267,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Žilina',
                    'distance_m' => 101,
                    'lat' => 49.224345,
                    'lon' => 18.746749,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 10,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 49.223606,
                        'lon' => 18.746029,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 45,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 49.223425,
                        'lon' => 18.746317,
                    ],
                ],
            ],
            126 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:44:26+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Štefánikovo námestie',
                        'distance_m' => 61,
                        'walk_min' => 1,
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
                            7 => '30',
                            8 => '50',
                        ],
                        'lat' => 49.223357,
                        'lon' => 18.747488,
                    ],
                    1 => [
                        'name' => 'Žilina, AS',
                        'distance_m' => 203,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '116',
                            1 => '915',
                        ],
                        'lat' => 49.224444,
                        'lon' => 18.747556,
                    ],
                    2 => [
                        'name' => 'Železničná stanica',
                        'distance_m' => 410,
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
                            4 => '14',
                            5 => '16',
                            6 => '23',
                            7 => '24',
                            8 => '29',
                            9 => '30',
                            10 => '50',
                        ],
                        'lat' => 49.22595,
                        'lon' => 18.74779,
                    ],
                ],
                'train_station' => [
                    'name' => 'Žilina osobná stanica',
                    'distance_m' => 430,
                    'lat' => 49.226848,
                    'lon' => 18.747267,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Žilina',
                    'distance_m' => 170,
                    'lat' => 49.224345,
                    'lon' => 18.746749,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 14,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 49.222905,
                        'lon' => 18.747849,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 85,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 49.222613,
                        'lon' => 18.74861,
                    ],
                ],
            ],
            144 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:22:13+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Krušovce, ZŠ',
                        'distance_m' => 436,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.594668,
                        'lon' => 18.209553,
                    ],
                    1 => [
                        'name' => 'Krušovce, nem.',
                        'distance_m' => 605,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.589207,
                        'lon' => 18.202489,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bošany',
                    'distance_m' => 2683,
                    'lat' => 48.592973,
                    'lon' => 18.241922,
                ],
                'bus_station' => [
                    'name' => 'AS Topoľčany',
                    'distance_m' => 4199,
                    'lat' => 48.562838,
                    'lon' => 18.171297,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 240,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.591383,
                        'lon' => 18.205138,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 244,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 48.593631,
                        'lon' => 18.207958,
                    ],
                ],
            ],
            711 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:22:43+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Jesenského',
                        'distance_m' => 14,
                        'walk_min' => 1,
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
                        'distance_m' => 269,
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
                        'lat' => 48.144967,
                        'lon' => 17.11208,
                    ],
                    2 => [
                        'name' => 'Šafárikovo nám.',
                        'distance_m' => 379,
                        'walk_min' => 5,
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
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1829,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1286,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Opera',
                        'distance_m' => 140,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.142206,
                        'lon' => 17.111313,
                    ],
                    1 => [
                        'name' => 'Garáž Staré mesto',
                        'distance_m' => 153,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.142317,
                        'lon' => 17.113431,
                    ],
                ],
            ],
            727 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:08:41+00:00',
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
            773 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:23:36+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Spišské Podhradie,Kapitula',
                        'distance_m' => 213,
                        'walk_min' => 3,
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
                    'distance_m' => 1181,
                    'lat' => 48.995799,
                    'lon' => 20.756064,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 91,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.000431,
                        'lon' => 20.742328,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 254,
                        'walk_min' => 4,
                        'fee' => 'free',
                        'lat' => 49.001916,
                        'lon' => 20.74026,
                    ],
                ],
            ],
            790 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:24:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kúpeľný ústav',
                        'distance_m' => 154,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '2',
                            2 => '3',
                            3 => '11',
                            4 => '12',
                            5 => '13',
                        ],
                        'lat' => 48.590425,
                        'lon' => 17.830225,
                    ],
                    1 => [
                        'name' => 'Rázusova ulica',
                        'distance_m' => 273,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.589153,
                        'lon' => 17.833936,
                    ],
                    2 => [
                        'name' => 'Kolonáda',
                        'distance_m' => 321,
                        'walk_min' => 5,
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
                        'lat' => 48.592259,
                        'lon' => 17.834277,
                    ],
                ],
                'train_station' => [
                    'name' => 'Piešťany',
                    'distance_m' => 1409,
                    'lat' => 48.59546,
                    'lon' => 17.814209,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Piešťany',
                    'distance_m' => 1341,
                    'lat' => 48.596787,
                    'lon' => 17.81627,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko Nálepkova ulica',
                        'distance_m' => 590,
                        'walk_min' => 8,
                        'fee' => 'paid',
                        'lat' => 48.586717,
                        'lon' => 17.83457,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 81,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.59026,
                        'lon' => 17.832632,
                    ],
                ],
            ],
            798 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:16:38+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Esquilino',
                        'distance_m' => 73,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '71',
                            1 => '75',
                            2 => '117',
                        ],
                        'lat' => 41.898053,
                        'lon' => 12.498873,
                    ],
                    1 => [
                        'name' => 'S. Maria Maggiore',
                        'distance_m' => 86,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '16',
                            1 => '70',
                            2 => '71',
                            3 => '75',
                            4 => '117',
                            5 => '360',
                            6 => '590',
                            7 => '649',
                            8 => '714',
                            9 => 'C3',
                        ],
                        'lat' => 41.897056,
                        'lon' => 12.498137,
                    ],
                    2 => [
                        'name' => 'Farini',
                        'distance_m' => 140,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                            1 => 'tram',
                        ],
                        'lines' => [
                            0 => '5',
                            1 => '14',
                        ],
                        'lat' => 41.898258,
                        'lon' => 12.499529,
                    ],
                ],
                'train_station' => [
                    'name' => 'Roma Termini',
                    'distance_m' => 470,
                    'lat' => 41.900582,
                    'lon' => 12.502527,
                ],
                'bus_station' => [
                    'name' => 'Termini',
                    'distance_m' => 472,
                    'lat' => 41.901744,
                    'lon' => 12.499843,
                ],
                'parking' => [
                ],
            ],
            828 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:25:19+00:00',
                'stops' => [
                    0 => [
                        'name' => 'MiÚ Vajnory',
                        'distance_m' => 294,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '53',
                            1 => '525',
                            2 => '527',
                            3 => '598',
                            4 => 'N53',
                        ],
                        'lat' => 48.204501,
                        'lon' => 17.207246,
                    ],
                    1 => [
                        'name' => 'Koniarkova',
                        'distance_m' => 330,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '65',
                        ],
                        'lat' => 48.206228,
                        'lon' => 17.202386,
                    ],
                    2 => [
                        'name' => 'Osloboditeľská',
                        'distance_m' => 335,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '65',
                        ],
                        'lat' => 48.204638,
                        'lon' => 17.203508,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 54,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.206107,
                        'lon' => 17.206262,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 164,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.205622,
                        'lon' => 17.207234,
                    ],
                ],
            ],
            860 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:26:24+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Gercenova',
                        'distance_m' => 180,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '88',
                            1 => '99',
                            2 => 'N95',
                        ],
                        'lat' => 48.124181,
                        'lon' => 17.100616,
                    ],
                    1 => [
                        'name' => 'Rusovská cesta',
                        'distance_m' => 266,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '93',
                            1 => '94',
                            2 => 'N93',
                        ],
                        'lat' => 48.123505,
                        'lon' => 17.102515,
                    ],
                    2 => [
                        'name' => 'Záporožská',
                        'distance_m' => 458,
                        'walk_min' => 6,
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
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'P+R Macharova',
                        'distance_m' => 458,
                        'walk_min' => 6,
                        'fee' => 'free',
                        'lat' => 48.126834,
                        'lon' => 17.105915,
                    ],
                    1 => [
                        'name' => 'Parkovisko Röntgenova',
                        'distance_m' => 478,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.128238,
                        'lon' => 17.104238,
                    ],
                ],
            ],
            922 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:26:55+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Mestský úrad',
                        'distance_m' => 125,
                        'walk_min' => 2,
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
                        'distance_m' => 281,
                        'walk_min' => 4,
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
                        'name' => 'Sihoť',
                        'distance_m' => 404,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                        ],
                        'lat' => 49.078708,
                        'lon' => 19.306064,
                    ],
                ],
                'train_station' => [
                    'name' => 'Ružomberok - Hlavná stanica',
                    'distance_m' => 440,
                    'lat' => 49.082258,
                    'lon' => 19.309896,
                ],
                'bus_station' => [
                    'name' => 'Ružomberok, autobusová stanica',
                    'distance_m' => 348,
                    'lat' => 49.083629,
                    'lon' => 19.307204,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Parkovisko hotela Kultúra',
                        'distance_m' => 259,
                        'walk_min' => 4,
                        'fee' => 'paid',
                        'lat' => 49.082468,
                        'lon' => 19.301838,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 45,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.081609,
                        'lon' => 19.304001,
                    ],
                ],
            ],
            957 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:27:25+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vrbové, Zigmundíkova ul.',
                        'distance_m' => 59,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.622103,
                        'lon' => 17.72614,
                    ],
                    1 => [
                        'name' => 'Vrbové, nám.',
                        'distance_m' => 168,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.620778,
                        'lon' => 17.72492,
                    ],
                    2 => [
                        'name' => 'Vrbové, pod vežou',
                        'distance_m' => 266,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.621401,
                        'lon' => 17.722776,
                    ],
                ],
                'train_station' => [
                    'name' => 'Piešťany',
                    'distance_m' => 7150,
                    'lat' => 48.59546,
                    'lon' => 17.814209,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Piešťany',
                    'distance_m' => 7230,
                    'lat' => 48.596787,
                    'lon' => 17.81627,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 30,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.6217,
                        'lon' => 17.725682,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 58,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.621588,
                        'lon' => 17.725163,
                    ],
                ],
            ],
            967 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:28:28+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dom kultúry',
                        'distance_m' => 200,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => '5',
                            4 => '6',
                            5 => '7',
                            6 => '8',
                        ],
                        'lat' => 49.054952,
                        'lon' => 20.296365,
                    ],
                    1 => [
                        'name' => 'Hviezdoslavova',
                        'distance_m' => 259,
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
                        'lat' => 49.057807,
                        'lon' => 20.296098,
                    ],
                    2 => [
                        'name' => 'Okresný úrad',
                        'distance_m' => 304,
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
                        'lat' => 49.057216,
                        'lon' => 20.300429,
                    ],
                ],
                'train_station' => [
                    'name' => 'Poprad-Tatry',
                    'distance_m' => 473,
                    'lat' => 49.060091,
                    'lon' => 20.294941,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Poprad',
                    'distance_m' => 469,
                    'lat' => 49.059014,
                    'lon' => 20.29272,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Dominika Tatarku',
                        'distance_m' => 129,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.05706,
                        'lon' => 20.297964,
                    ],
                    1 => [
                        'name' => 'Mnoheľova - Okresný súd',
                        'distance_m' => 166,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 49.055,
                        'lon' => 20.297773,
                    ],
                ],
            ],
            976 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:17:27+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Sv. Cyrila a Metoda',
                        'distance_m' => 74,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '4',
                            2 => '5',
                            3 => '6',
                            4 => '7',
                            5 => '8',
                        ],
                        'lat' => 49.045785,
                        'lon' => 20.296987,
                    ],
                    1 => [
                        'name' => 'Tajovského',
                        'distance_m' => 380,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '3',
                            1 => '4',
                            2 => '5',
                            3 => '6',
                            4 => '7',
                            5 => '8',
                        ],
                        'lat' => 49.044453,
                        'lon' => 20.301065,
                    ],
                    2 => [
                        'name' => 'Moyzesova',
                        'distance_m' => 471,
                        'walk_min' => 6,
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
                    'distance_m' => 1657,
                    'lat' => 49.060091,
                    'lon' => 20.294941,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Poprad',
                    'distance_m' => 1562,
                    'lat' => 49.059014,
                    'lon' => 20.29272,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 55,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 49.044888,
                        'lon' => 20.297303,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 99,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 49.044739,
                        'lon' => 20.296329,
                    ],
                ],
            ],
            982 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:29:59+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Cavalleggeri/Fornaci',
                        'distance_m' => 309,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '62',
                            1 => '64',
                        ],
                        'lat' => 41.90008,
                        'lon' => 12.456817,
                    ],
                    1 => [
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
                    2 => [
                        'name' => 'Terminal Gianicolo',
                        'distance_m' => 480,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 41.899423,
                        'lon' => 12.45991,
                    ],
                ],
                'train_station' => [
                    'name' => 'Città del Vaticano',
                    'distance_m' => 548,
                    'lat' => 41.90088,
                    'lon' => 12.45093,
                ],
                'bus_station' => [
                    'name' => 'Paola',
                    'distance_m' => 725,
                    'lat' => 41.90003,
                    'lon' => 12.465507,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Terminal Gianicolo, Parking Garage',
                        'distance_m' => 355,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 41.900215,
                        'lon' => 12.459324,
                    ],
                    1 => [
                        'name' => 'Terminal Gianicolo, Parcheggio Bus',
                        'distance_m' => 374,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 41.900215,
                        'lon' => 12.459606,
                    ],
                ],
            ],
            986 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:07:37+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zlatá Baňa, Sigord, Cent. pre rodinu',
                        'distance_m' => 70,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.955515,
                        'lon' => 21.391799,
                    ],
                ],
                'train_station' => [
                    'name' => 'Lipníky',
                    'distance_m' => 10402,
                    'lat' => 49.04902,
                    'lon' => 21.405657,
                ],
                'bus_station' => [
                    'name' => 'Prešov,,AS',
                    'distance_m' => 10733,
                    'lat' => 48.984477,
                    'lon' => 21.250916,
                ],
                'parking' => [
                ],
            ],
            990 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:31:23+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Stromová',
                        'distance_m' => 240,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '42',
                            2 => '49',
                            3 => '145',
                            4 => 'N29',
                        ],
                        'lat' => 48.162701,
                        'lon' => 17.099209,
                    ],
                    1 => [
                        'name' => 'Cesta na Kamzík',
                        'distance_m' => 260,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '145',
                        ],
                        'lat' => 48.161867,
                        'lon' => 17.102483,
                    ],
                    2 => [
                        'name' => 'Sokolská',
                        'distance_m' => 495,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '32',
                            1 => '42',
                            2 => '44',
                            3 => '49',
                            4 => '83',
                            5 => '84',
                            6 => '245',
                            7 => 'N21',
                            8 => 'N29',
                            9 => 'N37',
                        ],
                        'lat' => 48.159131,
                        'lon' => 17.104471,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 364,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.162787,
                        'lon' => 17.097027,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 410,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 48.158184,
                        'lon' => 17.101047,
                    ],
                ],
            ],
            998 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:11:23+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bošany, závod',
                        'distance_m' => 156,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.58073,
                        'lon' => 18.244209,
                    ],
                    1 => [
                        'name' => 'Bošany, most',
                        'distance_m' => 178,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.581839,
                        'lon' => 18.245609,
                    ],
                    2 => [
                        'name' => 'Bošany, nám.',
                        'distance_m' => 480,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.579401,
                        'lon' => 18.250797,
                    ],
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 139,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.58096,
                        'lon' => 18.247292,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 161,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 48.581671,
                        'lon' => 18.245319,
                    ],
                ],
            ],
            1019 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:32:42+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Gorazdova',
                        'distance_m' => 181,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '6',
                            1 => '8',
                            2 => '12',
                            3 => '14',
                            4 => '16',
                            5 => '19',
                            6 => '30',
                            7 => '32',
                        ],
                        'lat' => 48.307174,
                        'lon' => 18.11588,
                    ],
                    1 => [
                        'name' => 'Bohúňova',
                        'distance_m' => 340,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '6',
                            1 => '8',
                            2 => '12',
                            3 => '14',
                            4 => '16',
                            5 => '19',
                            6 => '30',
                            7 => '32',
                        ],
                        'lat' => 48.309843,
                        'lon' => 18.113697,
                    ],
                    2 => [
                        'name' => 'Mikov dvor',
                        'distance_m' => 558,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '19',
                        ],
                        'lat' => 48.304126,
                        'lon' => 18.117419,
                    ],
                ],
                'train_station' => [
                    'name' => 'Brána',
                    'distance_m' => 697,
                    'lat' => 48.307968,
                    'lon' => 18.104562,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Nitra',
                    'distance_m' => 2490,
                    'lat' => 48.303519,
                    'lon' => 18.08079,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 121,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.306611,
                        'lon' => 18.114493,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 151,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.306924,
                        'lon' => 18.115407,
                    ],
                ],
            ],
            1049 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:34:11+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Centrum',
                        'distance_m' => 275,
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
                        'distance_m' => 325,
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
                    2 => [
                        'name' => 'Poštová',
                        'distance_m' => 344,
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
                    'distance_m' => 1663,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1473,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Garáž Centrum',
                        'distance_m' => 108,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.144938,
                        'lon' => 17.108827,
                    ],
                    1 => [
                        'name' => 'Garáž Opera',
                        'distance_m' => 344,
                        'walk_min' => 5,
                        'fee' => 'paid',
                        'lat' => 48.142206,
                        'lon' => 17.111313,
                    ],
                ],
            ],
            1057 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:17:58+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Marianka, Námestie',
                        'distance_m' => 286,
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
                    'distance_m' => 10379,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => null,
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 40,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.247945,
                        'lon' => 17.065287,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 90,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 48.248631,
                        'lon' => 17.06582,
                    ],
                ],
            ],
            1061 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:35:16+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Zelený kríčok',
                        'distance_m' => 439,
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
                        'lat' => 48.381405,
                        'lon' => 17.582867,
                    ],
                    1 => [
                        'name' => 'Trnava, Šrobárova',
                        'distance_m' => 465,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.38177,
                        'lon' => 17.582902,
                    ],
                    2 => [
                        'name' => 'Šrobárova',
                        'distance_m' => 495,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '6',
                            2 => '7',
                            3 => '8',
                            4 => 'N1',
                        ],
                        'lat' => 48.38185,
                        'lon' => 17.582591,
                    ],
                ],
                'train_station' => [
                    'name' => 'Trnava',
                    'distance_m' => 1119,
                    'lat' => 48.36972,
                    'lon' => 17.584915,
                ],
                'bus_station' => [
                    'name' => 'Arriva',
                    'distance_m' => 1029,
                    'lat' => 48.370808,
                    'lon' => 17.582992,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Holiday Inn',
                        'distance_m' => 73,
                        'walk_min' => 1,
                        'fee' => 'paid',
                        'lat' => 48.379263,
                        'lon' => 17.587294,
                    ],
                    1 => [
                        'name' => 'Garáž u Kráľa Ľudovíta',
                        'distance_m' => 135,
                        'walk_min' => 2,
                        'fee' => 'paid',
                        'lat' => 48.378748,
                        'lon' => 17.587169,
                    ],
                ],
            ],
            1074 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:35:57+00:00',
                'stops' => [
                    0 => [
                        'name' => 'EUROPA SC',
                        'distance_m' => 521,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.730781,
                        'lon' => 19.137418,
                    ],
                    1 => [
                        'name' => 'Švermova, ESC',
                        'distance_m' => 561,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                        ],
                        'lat' => 48.728591,
                        'lon' => 19.134992,
                    ],
                    2 => [
                        'name' => 'Úsvit',
                        'distance_m' => 604,
                        'walk_min' => 8,
                        'types' => [
                            0 => 'bus',
                            1 => 'trolleybus',
                        ],
                        'lines' => [
                            0 => '1',
                        ],
                        'lat' => 48.728096,
                        'lon' => 19.129793,
                    ],
                ],
                'train_station' => [
                    'name' => 'Radvaň',
                    'distance_m' => 1849,
                    'lat' => 48.716548,
                    'lon' => 19.140796,
                ],
                'bus_station' => [
                    'name' => 'Banská Bystrica, Autobusová stanica',
                    'distance_m' => 1987,
                    'lat' => 48.734819,
                    'lon' => 19.158926,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 33,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.732296,
                        'lon' => 19.132421,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 100,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.732881,
                        'lon' => 19.132083,
                    ],
                ],
            ],
            1114 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:37:12+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Vazovova',
                        'distance_m' => 179,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'tram',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.154417,
                        'lon' => 17.119886,
                    ],
                    1 => [
                        'name' => 'Račianske mýto',
                        'distance_m' => 213,
                        'walk_min' => 3,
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
                        'lat' => 48.157187,
                        'lon' => 17.119136,
                    ],
                    2 => [
                        'name' => 'Povraznícka',
                        'distance_m' => 250,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '39',
                            1 => 'N55',
                            2 => 'X5',
                        ],
                        'lat' => 48.155423,
                        'lon' => 17.116914,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 1041,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 1182,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Podzemná garáž Krížna',
                        'distance_m' => 441,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.15317,
                        'lon' => 17.122472,
                    ],
                    1 => [
                        'name' => 'PREMIÉRE',
                        'distance_m' => 470,
                        'walk_min' => 6,
                        'fee' => 'paid',
                        'lat' => 48.157142,
                        'lon' => 17.115005,
                    ],
                ],
            ],
            1195 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-22T05:37:40+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Cyril a Metod',
                        'distance_m' => 89,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '29',
                            1 => '129',
                            2 => 'N29',
                        ],
                        'lat' => 48.173523,
                        'lon' => 16.986379,
                    ],
                    1 => [
                        'name' => 'Slovanské nábr.',
                        'distance_m' => 208,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '29',
                            1 => '129',
                            2 => 'N29',
                        ],
                        'lat' => 48.171983,
                        'lon' => 16.987175,
                    ],
                    2 => [
                        'name' => 'K Zlatému rohu',
                        'distance_m' => 438,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '29',
                            1 => '129',
                            2 => 'N29',
                        ],
                        'lat' => 48.17053,
                        'lon' => 16.989019,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bratislava hlavná stanica',
                    'distance_m' => 8980,
                    'lat' => 48.15903,
                    'lon' => 17.106468,
                ],
                'bus_station' => [
                    'name' => 'Bratislava, Autobusová stanica',
                    'distance_m' => 10881,
                    'lat' => 48.146892,
                    'lon' => 17.128519,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 35,
                        'walk_min' => 1,
                        'fee' => 'free',
                        'lat' => 48.173241,
                        'lon' => 16.987509,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 39,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 48.173735,
                        'lon' => 16.987447,
                    ],
                ],
            ],
        ];
    }
};
