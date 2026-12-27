<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Dáta o MHD, železničnej/autobusovej stanici a parkovaní z OpenStreetMap
     * — trinásta dávka (12 miest bez transit_info k 27. 12. 2026).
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
            26 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T16:57:04+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Liptovský Ján, zotavovňa Ďumbier',
                        'distance_m' => 506,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.033754,
                        'lon' => 19.673617,
                    ],
                ],
                'train_station' => [
                    'name' => 'Liptovský Hrádok',
                    'distance_m' => 3656,
                    'lat' => 49.038002,
                    'lon' => 19.721399,
                ],
                'bus_station' => [
                    'name' => 'Liptovský Mikuláš, AS',
                    'distance_m' => 7603,
                    'lat' => 49.091112,
                    'lon' => 19.607363,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 69,
                        'walk_min' => 1,
                        'fee' => null,
                        'lat' => 49.037535,
                        'lon' => 19.671425,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 129,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.037874,
                        'lon' => 19.67194,
                    ],
                ],
                'note' => 'Najbližšia zastávka je Liptovský Ján, zotavovňa Ďumbier, asi 7 minút pešo; čísla liniek nie sú v údajoch uvedené. Železničná stanica Liptovský Hrádok je vzdialená približne 3,7 km a autobusová stanica Liptovský Mikuláš, AS, približne 7,6 km; presný spoj si overte cez plánovač.',
                'parking_note' => 'Najbližšie verejné parkovisko je asi 1 minútu pešo; údaj o spoplatnení nie je uvedený.',
            ],
            58 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T16:57:28+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Dlhý rad - okr. úrad',
                        'distance_m' => 151,
                        'walk_min' => 2,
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
                        ],
                        'lat' => 49.294119,
                        'lon' => 21.274103,
                    ],
                    1 => [
                        'name' => 'Bardejov, Krátky rad',
                        'distance_m' => 335,
                        'walk_min' => 5,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.292609,
                        'lon' => 21.278912,
                    ],
                    2 => [
                        'name' => 'Ul. Jiráskova -ZŠ',
                        'distance_m' => 360,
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
                        ],
                        'lat' => 49.292112,
                        'lon' => 21.272097,
                    ],
                ],
                'train_station' => [
                    'name' => 'Bardejov',
                    'distance_m' => 659,
                    'lat' => 49.296673,
                    'lon' => 21.283139,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica',
                    'distance_m' => 683,
                    'lat' => 49.297865,
                    'lon' => 21.282074,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 164,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 49.294332,
                        'lon' => 21.274202,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 171,
                        'walk_min' => 3,
                        'fee' => null,
                        'lat' => 49.293005,
                        'lon' => 21.273726,
                    ],
                ],
                'note' => 'Vystúpte na zastávke Dlhý rad – okr. úrad, približne 2 minúty pešo od baziliky; premávajú tam denné linky 1, 2, 3, 4, 5 a 6. Železničná stanica Bardejov je vzdialená asi 659 m a autobusová stanica asi 683 m; presné spojenie si overte v plánovači.',
                'parking_note' => 'Najbližšie verejné parkovisko je asi 3 minúty pešo; informácia o poplatku nie je uvedená.',
            ],
            71 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T16:57:53+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Masarykova ul.',
                        'distance_m' => 206,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '8',
                        ],
                        'lat' => 48.755834,
                        'lon' => 21.907269,
                    ],
                    1 => [
                        'name' => 'Masarykova, T-com',
                        'distance_m' => 401,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '4',
                            1 => '8',
                        ],
                        'lat' => 48.753094,
                        'lon' => 21.902186,
                    ],
                    2 => [
                        'name' => 'Výšková budova',
                        'distance_m' => 514,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                            2 => '4',
                            3 => '5',
                            4 => '6',
                            5 => '11',
                            6 => '111',
                        ],
                        'lat' => 48.754306,
                        'lon' => 21.910741,
                    ],
                ],
                'train_station' => [
                    'name' => 'Michalovce',
                    'distance_m' => 688,
                    'lat' => 48.750845,
                    'lon' => 21.898503,
                ],
                'bus_station' => [
                    'name' => 'Autobusová stanica Michalovce',
                    'distance_m' => 603,
                    'lat' => 48.751717,
                    'lon' => 21.898885,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 109,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 48.755675,
                        'lon' => 21.906137,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 169,
                        'walk_min' => 3,
                        'fee' => 'free',
                        'lat' => 48.754405,
                        'lon' => 21.906754,
                    ],
                ],
                'note' => 'Vystúpte na zastávke Masarykova ul., odkiaľ je to približne 3 minúty pešo; stoja tam denné linky 4 a 8. Železničná stanica Michalovce je vzdialená 688 m a autobusová stanica 603 m; presné spojenie si overte v plánovači.',
                'parking_note' => 'Najbližšie verejné parkovisko je približne 2 minúty pešo; údaj o spoplatnení nie je uvedený.',
            ],
            72 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T16:58:17+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Kovarce, nám.',
                        'distance_m' => 143,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.498847,
                        'lon' => 18.154375,
                    ],
                    1 => [
                        'name' => 'Kovarce, Jednota',
                        'distance_m' => 526,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.496524,
                        'lon' => 18.159846,
                    ],
                ],
                'train_station' => [
                    'name' => 'Ludanice',
                    'distance_m' => 2724,
                    'lat' => 48.504312,
                    'lon' => 18.118829,
                ],
                'bus_station' => [
                    'name' => 'AS Topoľčany',
                    'distance_m' => 7334,
                    'lat' => 48.562838,
                    'lon' => 18.171297,
                ],
                'parking' => [
                ],
                'note' => 'Vystúpte na zastávke Kovarce, nám., odkiaľ je ku kostolu približne 2 minúty pešo; údaje o linkách nie sú uvedené. Železničná stanica Ludanice je vzdialená približne 2,7 km a autobusová stanica Topoľčany približne 7,3 km; presný spoj si overte cez plánovač.',
            ],
            113 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T16:58:53+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Barrandovská',
                        'distance_m' => 84,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '105',
                        ],
                        'lat' => 50.031759,
                        'lon' => 14.396231,
                    ],
                    1 => [
                        'name' => 'Horní cesta',
                        'distance_m' => 168,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '105',
                        ],
                        'lat' => 50.033281,
                        'lon' => 14.396429,
                    ],
                    2 => [
                        'name' => 'Filmové ateliéry Barrandov',
                        'distance_m' => 318,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '105',
                            1 => '130',
                        ],
                        'lat' => 50.031251,
                        'lon' => 14.392371,
                    ],
                ],
                'train_station' => [
                    'name' => 'Praha hlavní nádraží',
                    'distance_m' => 6342,
                    'lat' => 50.082963,
                    'lon' => 14.436094,
                ],
                'bus_station' => [
                    'name' => 'Nádraží Modřany',
                    'distance_m' => 3199,
                    'lat' => 50.003939,
                    'lon' => 14.403988,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 500,
                        'walk_min' => 7,
                        'fee' => null,
                        'lat' => 50.029581,
                        'lon' => 14.391766,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 573,
                        'walk_min' => 8,
                        'fee' => null,
                        'lat' => 50.028903,
                        'lon' => 14.391753,
                    ],
                ],
                'note' => 'Vystúpte na zastávke Barrandovská, odkiaľ je to ku kostolu približne 2 minúty pešo; premáva tu denná linka 105. Železničná stanica Praha hlavní nádraží je vzdialená približne 6,3 km a autobusová stanica Nádraží Modřany 3,2 km; presné spojenie si overte v plánovači.',
                'parking_note' => 'Najbližšie verejné parkovisko je približne 7 minút pešo; vstup neuvádza, či je bezplatné alebo platené.',
            ],
            729 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T16:59:14+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bocskaiho ulica - Bocskai utca',
                        'distance_m' => 111,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '3',
                        ],
                        'lat' => 47.798854,
                        'lon' => 18.717175,
                    ],
                    1 => [
                        'name' => 'Hlavná, pošta - Fő utca, posta',
                        'distance_m' => 121,
                        'walk_min' => 2,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '1',
                            1 => '3',
                        ],
                        'lat' => 47.799054,
                        'lon' => 18.717184,
                    ],
                    2 => [
                        'name' => 'Autobusové stanovište - Autóbuszmegálló',
                        'distance_m' => 315,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                            0 => '2',
                            1 => '3',
                            2 => '223',
                        ],
                        'lat' => 47.800043,
                        'lon' => 18.7209,
                    ],
                ],
                'train_station' => [
                    'name' => 'Štúrovo',
                    'distance_m' => 2931,
                    'lat' => 47.799903,
                    'lon' => 18.67911,
                ],
                'bus_station' => [
                    'name' => 'Autobusové stanovište',
                    'distance_m' => 248,
                    'lat' => 47.800088,
                    'lon' => 18.720776,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 105,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 47.799096,
                        'lon' => 18.719146,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 150,
                        'walk_min' => 2,
                        'fee' => 'free',
                        'lat' => 47.798846,
                        'lon' => 18.716733,
                    ],
                ],
                'note' => 'Vystúpte na zastávke Bocskaiho ulica – Bocskai utca, odkiaľ je to približne 2 minúty pešo; premávajú tam denné linky 2 a 3. Autobusové stanovište je vzdialené približne 248 m a železničná stanica Štúrovo 2,9 km; presný spoj si overte v plánovači.',
                'parking_note' => 'Najbližšie verejné parkovisko je približne 2 minúty pešo; vstup neuvádza, či je spoplatnené.',
            ],
            1109 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T16:59:45+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Istebné, kolónia',
                        'distance_m' => 274,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.210372,
                        'lon' => 19.222048,
                    ],
                    1 => [
                        'name' => 'Istebné,,konečná',
                        'distance_m' => 559,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.216185,
                        'lon' => 19.220535,
                    ],
                ],
                'train_station' => [
                    'name' => 'Párnica',
                    'distance_m' => 2836,
                    'lat' => 49.192947,
                    'lon' => 19.19695,
                ],
                'bus_station' => [
                    'name' => 'Dolný Kubín',
                    'distance_m' => 5365,
                    'lat' => 49.217286,
                    'lon' => 19.295785,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 84,
                        'walk_min' => 2,
                        'fee' => null,
                        'lat' => 49.211838,
                        'lon' => 19.22179,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 293,
                        'walk_min' => 4,
                        'fee' => null,
                        'lat' => 49.21033,
                        'lon' => 19.223275,
                    ],
                ],
                'note' => 'Vystúpte na zastávke Istebné, kolónia, približne 4 minúty pešo od kultúrneho domu; linky nie sú v údajoch uvedené. Železničná stanica Párnica je vzdialená približne 2,8 km a autobusová stanica Dolný Kubín 5,4 km; presné spojenie si overte v plánovači.',
                'parking_note' => 'Najbližšie verejné parkovisko je približne 2 minúty pešo.',
            ],
            1159 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T17:00:05+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Horné Saliby, č.d.396',
                        'distance_m' => 315,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.120845,
                        'lon' => 17.754135,
                    ],
                    1 => [
                        'name' => 'Horné Saliby, kult. dom.',
                        'distance_m' => 401,
                        'walk_min' => 6,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.122271,
                        'lon' => 17.74779,
                    ],
                    2 => [
                        'name' => 'Horné Saliby, nám.',
                        'distance_m' => 490,
                        'walk_min' => 7,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.126072,
                        'lon' => 17.75083,
                    ],
                ],
                'train_station' => [
                    'name' => 'Galanta',
                    'distance_m' => 7296,
                    'lat' => 48.185083,
                    'lon' => 17.721845,
                ],
                'bus_station' => [
                    'name' => 'Galanta',
                    'distance_m' => 7305,
                    'lat' => 48.185654,
                    'lon' => 17.724202,
                ],
                'parking' => [
                    0 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 351,
                        'walk_min' => 5,
                        'fee' => null,
                        'lat' => 48.124575,
                        'lon' => 17.74963,
                    ],
                    1 => [
                        'name' => 'Verejné parkovisko',
                        'distance_m' => 435,
                        'walk_min' => 6,
                        'fee' => null,
                        'lat' => 48.122931,
                        'lon' => 17.747408,
                    ],
                ],
                'note' => 'Vystúpte na zastávke Horné Saliby, č.d.396, odkiaľ je to približne 4 minúty pešo; údaje o linkách nie sú uvedené. Železničná aj autobusová stanica Galanta sú vzdialené približne 7,3 km, presný spoj si overte v plánovači.',
                'parking_note' => 'Najbližšie verejné parkovisko je približne 5 minút pešo od miesta.',
            ],
            1169 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T17:00:26+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Mengusovce, Váha',
                        'distance_m' => 225,
                        'walk_min' => 3,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.074001,
                        'lon' => 20.142263,
                    ],
                    1 => [
                        'name' => 'Mengusovce, cintorín',
                        'distance_m' => 320,
                        'walk_min' => 4,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.072076,
                        'lon' => 20.140494,
                    ],
                ],
                'train_station' => [
                    'name' => 'Svit',
                    'distance_m' => 4493,
                    'lat' => 49.060899,
                    'lon' => 20.198,
                ],
                'bus_station' => [
                    'name' => 'Čakáreň',
                    'distance_m' => 4818,
                    'lat' => 49.056911,
                    'lon' => 20.200385,
                ],
                'parking' => [
                ],
                'note' => 'Vystúpte na zastávke Mengusovce, Váha, odkiaľ je to približne 3 minúty pešo; čísla liniek nie sú v dostupných údajoch uvedené. Železničná stanica Svit je vzdialená približne 4,5 km a autobusová stanica Čakáreň približne 4,8 km; presné spojenie si overte v plánovači.',
            ],
            1188 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T17:00:50+00:00',
                'stops' => [
                ],
                'train_station' => null,
                'bus_station' => null,
                'parking' => [
                ],
            ],
            1189 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T17:01:21+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Bijacovce',
                        'distance_m' => 29,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 49.022686,
                        'lon' => 20.797323,
                    ],
                ],
                'train_station' => [
                    'name' => 'Spišské Podhradie',
                    'distance_m' => 4228,
                    'lat' => 48.995799,
                    'lon' => 20.756064,
                ],
                'bus_station' => null,
                'parking' => [
                ],
                'note' => 'Vystúpte na zastávke Bijacovce, približne 1 minútu pešo od kultúrneho domu; čísla liniek nie sú uvedené. Železničná stanica Spišské Podhradie je vzdialená približne 4,2 km; presný spoj si overte cez plánovač.',
            ],
            1190 => [
                'source' => 'osm_overpass',
                'fetched_at' => '2026-12-27T17:02:03+00:00',
                'stops' => [
                    0 => [
                        'name' => 'Granč-Petrovce, stred',
                        'distance_m' => 51,
                        'walk_min' => 1,
                        'types' => [
                            0 => 'bus',
                        ],
                        'lines' => [
                        ],
                        'lat' => 48.996868,
                        'lon' => 20.803891,
                    ],
                ],
                'train_station' => [
                    'name' => 'Spišské Podhradie',
                    'distance_m' => 3454,
                    'lat' => 48.995799,
                    'lon' => 20.756064,
                ],
                'bus_station' => null,
                'parking' => [
                ],
                'note' => 'Vystúpte na zastávke Granč-Petrovce, stred; kultúrny dom je približne 1 minútu pešo. Železničná stanica Spišské Podhradie je vzdialená asi 3,5 km; presné spojenie si overte v plánovači.',
            ],
        ];
    }
};
