<?php

namespace App\Services\Transit;

use App\Models\Venue;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Vyhľadá najbližšie zastávky MHD, linky a železničnú/autobusovú stanicu
 * z bezplatného OpenStreetMap Overpass API.
 *
 * Používa sa iba pre miesta s overenou/presnou polohou (`coordinates_source`
 * in `manual`, `venue`, `address`). Výsledok sa ukladá na `venues.transit_info`,
 * aby sa pri zobrazení podujatia nerobili žiadne externé požiadavky.
 */
class OsmTransitLookup
{
    /** @var list<string> */
    private const ENDPOINTS = [
        'https://maps.mail.ru/osm/tools/overpass/api/interpreter',
        'https://overpass.private.coffee/api/interpreter',
        'https://overpass.kumi.systems/api/interpreter',
        'https://overpass-api.de/api/interpreter',
    ];

    /** @var list<string> */
    public const RELIABLE_SOURCES = ['manual', 'venue', 'address'];

    private const STOP_RADIUS_M = 600;

    private const STATION_RADIUS_M = 12000;

    private const MAX_STOPS = 3;

    public function hasReliableCoordinates(Venue $venue): bool
    {
        return $venue->latitude !== null
            && $venue->longitude !== null
            && in_array($venue->coordinates_source, self::RELIABLE_SOURCES, true);
    }

    /**
     * @return array{
     *     source: string,
     *     fetched_at: string,
     *     stops: list<array{name: string, distance_m: int, walk_min: int, types: list<string>, lines: list<string>, lat: float, lon: float}>,
     *     train_station: array{name: string, distance_m: int, lat: float, lon: float}|null,
     *     bus_station: array{name: string, distance_m: int, lat: float, lon: float}|null,
     *     parking: list<array{name: string, distance_m: int, walk_min: int, fee: string|null, lat: float, lon: float}>
     * }|null
     */
    public function lookupForVenue(Venue $venue): ?array
    {
        if (! $this->hasReliableCoordinates($venue)) {
            return null;
        }

        return $this->lookup((float) $venue->latitude, (float) $venue->longitude);
    }

    /**
     * Vždy vráti štruktúrovaný výsledok (aj s prázdnym `stops: []`), pokiaľ
     * Overpass API odpovedalo bez chyby. Miesto bez MHD v okolí sa tak uloží
     * ako overené a automatika sa k nemu znova nevracia.
     *
     * @return array{
     *     source: string,
     *     fetched_at: string,
     *     stops: list<array{name: string, distance_m: int, walk_min: int, types: list<string>, lines: list<string>, lat: float, lon: float}>,
     *     train_station: array{name: string, distance_m: int, lat: float, lon: float}|null,
     *     bus_station: array{name: string, distance_m: int, lat: float, lon: float}|null,
     *     parking: list<array{name: string, distance_m: int, walk_min: int, fee: string|null, lat: float, lon: float}>
     * }
     */
    public function lookup(float $lat, float $lon): array
    {
        $stops = $this->fetchNearbyStops($lat, $lon);

        $stations = ['train_station' => null, 'bus_station' => null];
        if ($stops !== []) {
            try {
                $stations = $this->fetchNearestStations($lat, $lon);
            } catch (\Throwable) {
                $stations = ['train_station' => null, 'bus_station' => null];
            }
        }

        try {
            $parking = $this->fetchNearbyParking($lat, $lon);
        } catch (\Throwable) {
            $parking = [];
        }

        return [
            'source' => 'osm_overpass',
            'fetched_at' => now()->toIso8601String(),
            'stops' => $stops,
            'train_station' => $stations['train_station'],
            'bus_station' => $stations['bus_station'],
            'parking' => $parking,
        ];
    }

    /**
     * @return list<array{name: string, distance_m: int, walk_min: int, types: list<string>, lines: list<string>, lat: float, lon: float}>
     */
    private function fetchNearbyStops(float $lat, float $lon): array
    {
        $radius = self::STOP_RADIUS_M;
        $query = "[out:json][timeout:15];(node(around:{$radius},{$lat},{$lon})[\"highway\"=\"bus_stop\"];node(around:{$radius},{$lat},{$lon})[\"railway\"=\"tram_stop\"];);out body;rel(bn)[\"type\"=\"route\"];out body;";

        $data = $this->runQuery($query);
        $elements = $data['elements'] ?? [];

        /** @var array<int, array<string, mixed>> $stopNodes */
        $stopNodes = [];
        /** @var array<int, list<string>> $linesByNode */
        $linesByNode = [];
        /** @var array<int, list<string>> $typesByNode */
        $typesByNode = [];

        foreach ($elements as $el) {
            if (($el['type'] ?? null) === 'node' && isset($el['id'], $el['lat'], $el['lon'])) {
                $tags = $el['tags'] ?? [];
                $name = trim((string) ($tags['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $id = (int) $el['id'];
                $stopNodes[$id] = [
                    'id' => $id,
                    'name' => $name,
                    'lat' => (float) $el['lat'],
                    'lon' => (float) $el['lon'],
                    'tags' => $tags,
                ];

                if (($tags['railway'] ?? null) === 'tram_stop' || ($tags['tram'] ?? null) === 'yes') {
                    $typesByNode[$id][] = 'tram';
                }
                if (($tags['trolleybus'] ?? null) === 'yes') {
                    $typesByNode[$id][] = 'trolleybus';
                }
                if (($tags['highway'] ?? null) === 'bus_stop' || ($tags['bus'] ?? null) === 'yes') {
                    $typesByNode[$id][] = 'bus';
                }

                foreach (explode(';', (string) ($tags['route_ref'] ?? '')) as $ref) {
                    $ref = $this->normalizeLineRef($ref);
                    if ($ref !== null) {
                        $linesByNode[$id][] = $ref;
                    }
                }
            }
        }

        foreach ($elements as $el) {
            if (($el['type'] ?? null) !== 'relation') {
                continue;
            }
            $tags = $el['tags'] ?? [];
            $ref = trim((string) ($tags['ref'] ?? ''));
            $routeType = (string) ($tags['route'] ?? '');

            if (! in_array($routeType, ['bus', 'tram', 'trolleybus'], true)) {
                continue;
            }

            foreach ($el['members'] ?? [] as $member) {
                if (($member['type'] ?? null) !== 'node') {
                    continue;
                }
                $nodeId = (int) ($member['ref'] ?? 0);
                if (! isset($stopNodes[$nodeId])) {
                    continue;
                }
                if ($ref !== '' && ($normalizedRef = $this->normalizeLineRef($ref)) !== null) {
                    $linesByNode[$nodeId][] = $normalizedRef;
                }
                if (in_array($routeType, ['bus', 'tram', 'trolleybus'], true)) {
                    $typesByNode[$nodeId][] = $routeType;
                }
            }
        }

        // Zlúčiť nástupištia s rovnakým názvom zastávky (napr. smer tam / späť).
        /** @var array<string, array{name: string, distance_m: int, walk_min: int, types: list<string>, lines: list<string>, lat: float, lon: float}> $grouped */
        $grouped = [];

        foreach ($stopNodes as $id => $node) {
            $dist = $this->walkDistanceMeters($lat, $lon, $node['lat'], $node['lon']);
            $key = mb_strtolower($node['name']);
            $types = array_values(array_unique($typesByNode[$id] ?? ['bus']));
            $lines = array_values(array_unique($linesByNode[$id] ?? []));

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'name' => $node['name'],
                    'distance_m' => $dist,
                    'walk_min' => max(1, (int) ceil($dist / 80)),
                    'types' => $types,
                    'lines' => $lines,
                    'lat' => round($node['lat'], 6),
                    'lon' => round($node['lon'], 6),
                ];
            } else {
                if ($dist < $grouped[$key]['distance_m']) {
                    $grouped[$key]['distance_m'] = $dist;
                    $grouped[$key]['walk_min'] = max(1, (int) ceil($dist / 80));
                    $grouped[$key]['lat'] = round($node['lat'], 6);
                    $grouped[$key]['lon'] = round($node['lon'], 6);
                }
                $grouped[$key]['types'] = array_values(array_unique(array_merge($grouped[$key]['types'], $types)));
                $grouped[$key]['lines'] = array_values(array_unique(array_merge($grouped[$key]['lines'], $lines)));
            }
        }

        foreach ($grouped as &$stop) {
            usort($stop['lines'], fn (string $a, string $b) => strnatcasecmp($a, $b));
            sort($stop['types']);
        }
        unset($stop);

        usort($grouped, fn (array $a, array $b) => $a['distance_m'] <=> $b['distance_m']);

        return array_slice(array_values($grouped), 0, self::MAX_STOPS);
    }

    /**
     * @return array{
     *     train_station: array{name: string, distance_m: int, lat: float, lon: float}|null,
     *     bus_station: array{name: string, distance_m: int, lat: float, lon: float}|null
     * }
     */
    private function fetchNearestStations(float $lat, float $lon): array
    {
        $radius = self::STATION_RADIUS_M;
        $query = "[out:json][timeout:15];(node(around:{$radius},{$lat},{$lon})[\"railway\"=\"station\"][\"station\"!=\"subway\"];node(around:{$radius},{$lat},{$lon})[\"amenity\"=\"bus_station\"];way(around:{$radius},{$lat},{$lon})[\"amenity\"=\"bus_station\"];);out center tags;";

        $data = $this->runQuery($query);
        $train = null;
        $bus = null;

        foreach ($data['elements'] ?? [] as $el) {
            $tags = $el['tags'] ?? [];
            $name = trim((string) ($tags['name'] ?? ''));
            $elLat = $el['lat'] ?? $el['center']['lat'] ?? null;
            $elLon = $el['lon'] ?? $el['center']['lon'] ?? null;

            if ($name === '' || $elLat === null || $elLon === null) {
                continue;
            }

            $dist = $this->haversineMeters($lat, $lon, (float) $elLat, (float) $elLon);
            $candidate = [
                'name' => $name,
                'distance_m' => $dist,
                'lat' => round((float) $elLat, 6),
                'lon' => round((float) $elLon, 6),
            ];

            if (($tags['railway'] ?? null) === 'station') {
                $isMain = $this->isMainStationName($name);
                $trainIsMain = $train !== null && $this->isMainStationName($train['name']);

                if (
                    $train === null
                    || ($isMain && ! $trainIsMain)
                    || ($isMain === $trainIsMain && $dist < $train['distance_m'])
                ) {
                    $train = $candidate;
                }
            } elseif (($tags['amenity'] ?? null) === 'bus_station') {
                if ($bus === null || $dist < $bus['distance_m']) {
                    $bus = $candidate;
                }
            }
        }

        return [
            'train_station' => $train,
            'bus_station' => $bus,
        ];
    }

    /**
     * @return list<array{name: string, distance_m: int, walk_min: int, fee: string|null, lat: float, lon: float}>
     */
    private function fetchNearbyParking(float $lat, float $lon): array
    {
        $radius = 450;
        $query = "[out:json][timeout:15];(node(around:{$radius},{$lat},{$lon})[\"amenity\"=\"parking\"];way(around:{$radius},{$lat},{$lon})[\"amenity\"=\"parking\"];);out center tags;";

        $data = $this->runQuery($query);
        $grouped = [];

        foreach ($data['elements'] ?? [] as $el) {
            $tags = $el['tags'] ?? [];
            $access = (string) ($tags['access'] ?? '');
            if (in_array($access, ['private', 'customers', 'no', 'residents', 'permit'], true)) {
                continue;
            }

            $elLat = $el['lat'] ?? $el['center']['lat'] ?? null;
            $elLon = $el['lon'] ?? $el['center']['lon'] ?? null;
            if ($elLat === null || $elLon === null) {
                continue;
            }

            $name = trim((string) ($tags['name'] ?? ''));
            $fee = match ($tags['fee'] ?? null) {
                'no' => 'free',
                'yes' => 'paid',
                default => null,
            };

            $dist = $this->walkDistanceMeters($lat, $lon, (float) $elLat, (float) $elLon);
            $hasName = $name !== '';
            $label = $hasName ? $name : 'Verejné parkovisko';
            $key = $hasName ? mb_strtolower($label) : 'unnamed_'.round((float) $elLat, 3).'_'.round((float) $elLon, 3);

            if (! isset($grouped[$key]) || $dist < $grouped[$key]['distance_m']) {
                $grouped[$key] = [
                    'name' => $label,
                    'has_name' => $hasName,
                    'distance_m' => $dist,
                    'walk_min' => max(1, (int) ceil($dist / 80)),
                    'fee' => $fee,
                    'lat' => round((float) $elLat, 6),
                    'lon' => round((float) $elLon, 6),
                ];
            }
        }

        $items = array_values($grouped);
        usort($items, function (array $a, array $b) {
            if ($a['has_name'] !== $b['has_name']) {
                return $b['has_name'] <=> $a['has_name'];
            }

            return $a['distance_m'] <=> $b['distance_m'];
        });

        return array_map(
            fn (array $item) => [
                'name' => $item['name'],
                'distance_m' => $item['distance_m'],
                'walk_min' => $item['walk_min'],
                'fee' => $item['fee'],
                'lat' => $item['lat'],
                'lon' => $item['lon'],
            ],
            array_slice($items, 0, 2)
        );
    }

    private function isMainStationName(string $name): bool
    {
        $lower = mb_strtolower($name);

        return str_contains($lower, 'hlavná stanica')
            || str_contains($lower, 'hl. st')
            || str_contains($lower, 'osobná stanica')
            || str_contains($lower, 'hlavné nádražie')
            || str_contains($lower, 'hlavní nádraží');
    }

    /**
     * @return array<string, mixed>
     */
    private function runQuery(string $query): array
    {
        $lastError = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            foreach (self::ENDPOINTS as $endpoint) {
                try {
                    $response = Http::asForm()
                        ->withHeaders(['User-Agent' => 'TixioEventApp/1.0 (https://tixio.eu)'])
                        ->timeout(18)
                        ->post($endpoint, ['data' => $query]);

                    if ($response->successful()) {
                        $json = $response->json();
                        if (is_array($json) && isset($json['elements']) && $json['elements'] !== []) {
                            return $json;
                        }
                        if (is_array($json) && isset($json['elements'])) {
                            return $json;
                        }
                    }

                    $lastError = "{$endpoint} HTTP {$response->status()}";
                } catch (\Throwable $e) {
                    $lastError = "{$endpoint}: {$e->getMessage()}";
                }
            }
            sleep(2);
        }

        throw new RuntimeException('Overpass API zlyhalo: '.($lastError ?? 'neznáma chyba'));
    }

    private function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return (int) round(2 * $earthRadius * asin(min(1.0, sqrt($a))));
    }

    /** Približná pešia vzdialenosť (vzdušná × 1,25). */
    private function walkDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        return (int) round($this->haversineMeters($lat1, $lon1, $lat2, $lon2) * 1.25);
    }

    /** Odfiltruje dlhé/neštandardné popisy dopravcov (napr. „Flixbus ...“), nechá čisté čísla liniek. */
    private function normalizeLineRef(?string $raw): ?string
    {
        $ref = trim((string) $raw);
        if ($ref === '' || mb_strlen($ref) > 6) {
            return null;
        }

        return preg_match('/^[A-Za-z]?\d{1,4}[A-Za-z]?$/', $ref) === 1 ? $ref : null;
    }
}
