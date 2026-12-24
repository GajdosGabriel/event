<?php

namespace App\Services\Imports;

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Municipality;
use App\Models\Venue;
use App\Services\Geocoding\MunicipalityGeocodeResolver;
use App\Services\OpenAI\Detector;
use App\Support\ImportedText;
use App\Support\NationwideCoordinates;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ImportedVenueManager
{
    public function __construct(
        private readonly Detector $detector = new Detector,
        private readonly ImportedProfileDescriber $describer = new ImportedProfileDescriber,
        private readonly MunicipalityGeocodeResolver $municipalityGeocoder = new MunicipalityGeocodeResolver,
        private readonly DuplicateResolver $duplicates = new DuplicateResolver,
    ) {}

    /**
     * Existujúce miesto, ktoré si človek vybral sám (napr. v sprievodcovi
     * plagátu) — len sa napojí na kanál, nič sa nehľadá ani nezakladá.
     */
    public function useExisting(Venue $venue, Canal $canal): Venue
    {
        return $this->adopt($venue, $canal, false, null, null);
    }

    public function resolveOrDetect(
        Canal $canal,
        ?string $venueName,
        ?string $venueCity,
        ?string $venueStreet = null,
        ?float $latitude = null,
        ?float $longitude = null,
    ): Venue {
        $hasCoordinates = $latitude !== null && $longitude !== null;
        $venueName = $this->trimmedOrNull($venueName);
        if ($venueName !== null) {
            $venueName = ImportedText::venueName($venueName);
        }
        $venueCity = $this->trimmedOrNull($venueCity);

        if ($venueName !== null) {
            // Obec z číselníka (bez siete) ešte pred kontrolou duplicity:
            // hľadanie podľa holého názvu musí byť ohraničené obcou, inak by
            // splynuli rovnomenné miesta z rôznych miest. S ňou sa naopak
            // podchytí „Sanktuárium Božieho Milosrdenstva“ vs to isté miesto
            // s pripísanou obcou („…, Ladce“), čo predtým založilo duplikát.
            $villageHint = $this->municipalityGeocoder->catalogOnly($venueCity);

            $existing = $this->findByName($venueName, $villageHint);
            if ($existing instanceof Venue) {
                return $this->adopt($existing, $canal, $hasCoordinates, $latitude, $longitude);
            }

            if ((bool) config('services.imports.detect_canal_with_ai', false) && $venueCity !== null) {
                try {
                    // Krajina zuzuje Nominatim dotazy na SR; bez nej sa "Skalka"
                    // alebo "Kalvaria" trafi kdekolvek na svete.
                    $detected = $this->detector->detectVenueDetails($venueName, $venueCity, 'Slovensko');
                    if ($detected['can_store_immediately'] ?? false) {
                        $payload = array_merge($detected['venue_store_payload'], [
                            'status' => ModelStatus::Draft->value,
                        ]);
                        if (is_string($payload['name'] ?? null)) {
                            $payload['name'] = ImportedText::venueName($payload['name']);
                        }
                        // Wikipedia popis je presnejší; keď ho enrichment nenašiel, dopíše ho AI.
                        if (blank($payload['body'] ?? null)) {
                            $payload['body'] = $this->describer->forVenue(
                                is_string($payload['name'] ?? null) && $payload['name'] !== '' ? $payload['name'] : $venueName,
                                $venueCity,
                            );
                        }
                        // Ulicu z článku detektor nevidí — bez nej by sa stratila.
                        if (blank($payload['street'] ?? null) && $venueStreet) {
                            $payload['street'] = Str::limit($venueStreet, 250, '');
                        }
                        // A map-pin from the source article beats the geocoder guess.
                        // Znacku do clanku dal clovek, takze je to rovnaka
                        // uroven istoty ako rucne urcena poloha -- a hlavne
                        // nesmie ostat oznacena zdrojom, z ktoreho uz nie je.
                        if ($hasCoordinates) {
                            $payload['latitude'] = $latitude;
                            $payload['longitude'] = $longitude;
                            $payload['coordinates_source'] = 'manual';
                        }
                        // Druhá kontrola duplicity — už na normalizovanom názve.
                        // Detektor prepíše "Evanjelickom kostole v Liptovskom
                        // Mikuláši" na "Evanjelický kostol (Liptovský Mikuláš)" a
                        // pod týmto názvom miesto aj uloží. findByName() vyššie sa
                        // však pýtala na surový názov z článku, takže existujúci
                        // záznam nikdy nenašla a každý beh importu založil ďalší
                        // duplikát. Pýtame sa preto ešte raz na to, čo ideme uložiť.
                        $normalizedName = is_string($payload['name'] ?? null) && $payload['name'] !== ''
                            ? (string) $payload['name']
                            : $venueName;

                        if ($normalizedName !== $venueName) {
                            $existing = $this->findByName(
                                $normalizedName,
                                is_numeric($payload['village_id'] ?? null) ? (int) $payload['village_id'] : null,
                            );
                            if ($existing instanceof Venue) {
                                return $this->adopt($existing, $canal, $hasCoordinates, $latitude, $longitude);
                            }
                        }

                        // Tretia kontrola — podobný (nie rovnaký) názov v tej istej
                        // obci alebo na tých istých súradniciach rozhodne AI.
                        $existing = $this->duplicates->findVenue(
                            $normalizedName,
                            is_numeric($payload['village_id'] ?? null) ? (int) $payload['village_id'] : null,
                            is_string($payload['street'] ?? null) ? $payload['street'] : $venueStreet,
                            isset($payload['latitude']) ? (float) $payload['latitude'] : null,
                            isset($payload['longitude']) ? (float) $payload['longitude'] : null,
                            null,
                            is_string($payload['coordinates_source'] ?? null) ? $payload['coordinates_source'] : null,
                        );
                        if ($existing instanceof Venue) {
                            return $this->adopt($existing, $canal, $hasCoordinates, $latitude, $longitude);
                        }

                        // Založenie a priradenie kanála spolu: keby zlyhalo až
                        // assignCanal, catch nižšie by pustil vetvu s obcou a tá
                        // by to isté miesto založila druhýkrát.
                        $venue = $this->createForCanal($payload, $canal);
                        $this->duplicates->markCreated($venue);

                        return $venue;
                    }
                } catch (\Throwable $e) {
                    // Detekcia zlyhala — pokračuje sa jednoduchým konceptom nižšie.
                    Log::warning('ImportedVenueManager: detekcia miesta zlyhala', [
                        'canal_id' => $canal->id,
                        'venue_name' => $venueName,
                        'venue_city' => $venueCity,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        // Dohľadanie obce beží aj bez názvu miesta: veľa článkov uvedie len
        // mesto ("Poprad", "Gaboltov") a taký event predtým spadol rovno do
        // zberného "Celé Slovensko", hoci obec bola známa. Resolver skúša
        // najprv číselník a až potom geokóder — pútnické miesto ako "Skalka
        // pri Trenčíne" nie je obec, ale OSM ho vie zaradiť pod Trenčín.
        $municipality = $this->municipalityGeocoder->resolve($venueCity, $venueName);

        if ($municipality !== null) {
            $name = $venueName ?? $municipality['city'];

            // Keď názov miesta z článku nevyšiel, venue sa volá po obci —
            // findByName() vyššie taký názov nikdy nehľadalo, takže duplicitu
            // treba overiť tu. Striktne na slugu: voľné "LIKE %Nitra%" by
            // mestský záznam zlúčilo s konkrétnou "Kalvária (Nitra)".
            if ($venueName === null) {
                $existing = $this->findByCityName($name, $municipality['village_id']);
                if ($existing instanceof Venue) {
                    return $this->adopt($existing, $canal, $hasCoordinates, $latitude, $longitude);
                }
            }

            if ($venueName !== null) {
                $existing = $this->duplicates->findVenue(
                    $name,
                    (int) $municipality['village_id'],
                    $venueStreet,
                    $hasCoordinates ? $latitude : null,
                    $hasCoordinates ? $longitude : null,
                    null,
                    $hasCoordinates ? 'manual' : null,
                );
                if ($existing instanceof Venue) {
                    return $this->adopt($existing, $canal, $hasCoordinates, $latitude, $longitude);
                }
            }

            $venue = $this->createForCanal([
                'village_id' => $municipality['village_id'],
                'name' => Str::limit($name, 250, ''),
                'street' => $venueStreet ? Str::limit($venueStreet, 250, '') : null,
                'postcode' => $municipality['postcode'],
                'body' => $this->describer->forVenue($name, $municipality['city']),
                'category' => null,
                'status' => ModelStatus::Draft->value,
                'country' => 'Slovensko',
                // Pin z článku má prednosť pred súradnicami z geokódera.
                'latitude' => $hasCoordinates ? $latitude : $municipality['latitude'],
                'longitude' => $hasCoordinates ? $longitude : $municipality['longitude'],
            ], $canal);
            $this->duplicates->markCreated($venue);

            return $venue;
        }

        return $this->resolveFallbackVenueForCanal($canal);
    }

    /**
     * Založí miesto a pripojí ho ku kanálu v jednej transakcii: keby zlyhalo
     * až pripojenie, vetva s detekciou by spadla do catch a vetva s obcou by
     * to isté miesto založila druhýkrát.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createForCanal(array $attributes, Canal $canal): Venue
    {
        return DB::transaction(function () use ($attributes, $canal): Venue {
            $venue = Venue::create($attributes);
            $venue->assignCanal($canal, isOwner: $this->isCanalsOwnVenue($canal, $venue));

            return $venue;
        });
    }

    /**
     * Vlastníkom importovaného miesta sa kanál stane, len keď je to zjavne
     * jeho miesto — rovnaký názov ako kanál („Dom kultúry Ladce“) alebo
     * rovnaká adresa v tej istej obci.
     *
     * Nestačí, že ho priniesol: dom kultúry či katedrála sú spoločné pre
     * mnoho organizátorov a po prevzatí kanála by ich nový vlastník mohol
     * upravovať. Miesto bez vlastníka upraví (VenuePolicy sa pýta výhradne
     * na `ownerCanals()`) len super-admin, ktorý mu vlastníka môže prideliť.
     */
    private function isCanalsOwnVenue(Canal $canal, Venue $venue): bool
    {
        $canalName = trim((string) $canal->name);
        $venueName = trim((string) $venue->name);

        if ($canalName !== '' && $venueName !== '' && ImportedNameMatcher::canalKeysMatch(
            ImportedNameMatcher::canalKey($canalName),
            ImportedNameMatcher::canalKey($venueName),
        )) {
            return true;
        }

        $canalStreet = Str::slug((string) $canal->street);
        $venueStreet = Str::slug((string) $venue->street);

        return $canalStreet !== ''
            && $canalStreet === $venueStreet
            && $canal->municipality_id !== null
            && (int) $canal->municipality_id === (int) $venue->village_id;
    }

    public function resolveFallbackVenueForCanal(Canal $canal): Venue
    {
        $venue = $this->resolveFallbackVenue();
        // Zberné „Celé Slovensko" vlastníka nemá a mať nesmie: je spoločné pre
        // všetky importy a prvý náhodný kanál by ho dostal do rúk.
        if (! $venue->activeCanals()->where('canals.id', $canal->id)->exists()) {
            $venue->assignCanal($canal, isOwner: false);
        }

        return $venue;
    }

    public function resolveFallbackVenue(): Venue
    {
        $venue = Venue::query()
            ->where('category', 'fallback')
            ->where('slug', 'cele-slovensko')
            ->first();

        if ($venue instanceof Venue) {
            return $venue;
        }

        // Obec podľa slugu, nie natvrdo zapísané id — viď Municipality::NATIONWIDE_SLUG.
        $villageId = Municipality::nationwideId()
            ?? throw new \RuntimeException('V číselníku obcí chýba „Celé Slovensko“ ('.Municipality::NATIONWIDE_SLUG.').');

        return Venue::query()->create([
            'village_id' => $villageId,
            'name' => 'Celé Slovensko',
            'street' => null,
            'postcode' => null,
            'body' => null,
            'website' => null,
            'country' => 'Slovensko',
            'latitude' => null,
            'longitude' => null,
            'capacity' => null,
            'opening_hours' => null,
            'category' => 'fallback',
            'status' => ModelStatus::Draft->value,
        ]);
    }

    /**
     * Striktné hľadanie miesta pomenovaného po obci: len presný slug v rámci
     * tej istej obce. findByName() sem nesedí — jeho voľné "LIKE %názov%"
     * by mestský záznam ("Nitra") zlúčilo s konkrétnym miestom v tom meste.
     */
    private function findByCityName(string $name, int $villageId): ?Venue
    {
        return Venue::query()
            ->where(fn ($q) => $q->whereNull('category')->orWhere('category', '!=', 'fallback'))
            ->where('village_id', $villageId)
            ->where('slug', Str::slug($name))
            ->first();
    }

    /**
     * Názov obce pre orezanie koncovky v ImportedNameMatcher. Import prejde
     * v jednom behu desiatky článkov z tej istej obce, tak nech to nie je
     * dotaz na každý z nich.
     */
    private function municipalityName(int $villageId): ?string
    {
        return Cache::remember(
            'imports:municipality_name:'.$villageId,
            now()->addDay(),
            fn (): ?string => Municipality::query()->find($villageId)?->fullname,
        );
    }

    private function trimmedOrNull(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Prevezme už existujúce miesto: pripojí ho ku kanálu a doplní súradnice.
     */
    private function adopt(
        Venue $existing,
        Canal $canal,
        bool $hasCoordinates,
        ?float $latitude,
        ?float $longitude,
    ): Venue {
        // Ensure the venue is linked to this canal so the repository validation passes
        if (! $existing->activeCanals()->where('canals.id', $canal->id)->exists()) {
            $existing->assignCanal($canal, isOwner: false);
        }
        // Backfill coordinates from an event's map pin only when the venue has none.
        // Stred Slovenska je len zástupná poloha (AlwaysHasCoordinates) — pin z článku je presnejší.
        if ($hasCoordinates && NationwideCoordinates::needsLookup($existing->latitude, $existing->longitude)) {
            $existing->update([
                'latitude' => $latitude,
                'longitude' => $longitude,
                'coordinates_source' => 'manual',
            ]);
        }

        return $existing;
    }

    /**
     * @param  int|null  $villageId  keď je známa obec, dovolí aj voľnejšiu zhodu
     *                               na holom slugu — bez nej by sa zlúčil
     *                               "Evanjelický kostol (Bratislava)" s
     *                               "Evanjelický kostol (Liptovský Mikuláš)".
     */
    private function findByName(string $name, ?int $villageId = null): ?Venue
    {
        $slug = Str::slug($name);
        // Pozor na NULL: importované miesta majú category = NULL a v SQL
        // sa `NULL != 'fallback'` vyhodnotí ako NULL, nie TRUE — taká
        // podmienka by ich všetky odfiltrovala a import by pri každom
        // behu zakladal nový duplikát namiesto nájdenia existujúceho.
        $notFallback = fn ($q) => $q->whereNull('category')->orWhere('category', '!=', 'fallback');

        $cityIds = $villageId !== null ? Municipality::cityWithDistrictIds($villageId) : null;

        $base = Venue::query()
            ->where($notFallback)
            ->when($cityIds !== null, fn ($q) => $q->where(
                fn ($inner) => $inner->whereNull('village_id')->orWhereIn('village_id', $cityIds)
            ));

        $venue = (clone $base)
            ->where(fn ($q) => $q->where('slug', $slug)->orWhere('name', $name))
            ->orderBy('id')
            ->first();

        if (! $venue instanceof Venue && mb_strlen(trim($name)) >= 6) {
            $escaped = addcslashes(Str::limit($name, 100, ''), '%_\\');
            $venue = (clone $base)
                ->where('name', 'like', "%{$escaped}%")
                ->orderBy('id')
                ->first();
        }

        if ($venue instanceof Venue) {
            return $venue;
        }

        if ($villageId === null) {
            return null;
        }

        // Zhoda na holom slugu v rámci tej istej obce (vrátane mestských častí)
        // podchytí prípad, keď sa upresňujúca zátvorka alebo koncovka s obcou
        // medzi behmi importu zmenila či pribudla („Sanktuárium Božieho Milosrdenstva“
        // vs „Sanktuárium Božieho Milosrdenstva, Ladce“).
        $locality = $this->municipalityName($villageId);
        $city = $locality !== null ? trim(Str::before($locality, ' - ')) : null;

        return ImportedNameMatcher::firstByBaseName(
            Venue::query()->where($notFallback)->whereIn('village_id', $cityIds),
            $name,
            $city ?: $locality,
        );
    }
}
