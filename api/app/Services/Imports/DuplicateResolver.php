<?php

namespace App\Services\Imports;

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\DuplicateDecision;
use App\Models\Municipality;
use App\Models\Venue;
use App\Services\OpenAI\ChatGPT;
use App\Services\SystemLog\Recorder;
use App\Support\NationwideCoordinates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Posúdi, či kanál/miesto, ktoré import práve chce založiť, nie je duplicitou
 * už existujúceho záznamu.
 *
 * Vrstvy (od lacnej po drahú):
 *  1. ImportedNameMatcher a presné zhody ostávajú v managerech — sem sa
 *     dostane až to, čo tam neprešlo.
 *  2. Deterministický výber kandidátov: podobné tokeny názvu, pri mieste
 *     v tej istej obci a/alebo na rovnakých súradniciach, pri kanáli rovnaký
 *     unikátny web.
 *  3. AI (len keď je zapnutá) rozhoduje medzi kandidátmi — nikdy nehľadá sama.
 *
 * Zlúčenie je ťažko vratné, preto sa zlúči len pri vysokej istote. Pri strednej
 * istote vznikne nový záznam a rozhodnutie ostane v `duplicate_decisions` ako
 * `uncertain` na kontrolu človekom. Každé rozhodnutie je zároveň cache — rovnaký
 * vstup sa AI nepýta dva razy.
 */
class DuplicateResolver
{
    /** Najviac toľko kandidátov sa posudzuje AI na jeden vstup. */
    private const MAX_CANDIDATES = 3;

    /** Do akej vzdialenosti (m) sa dve miesta s podobným názvom považujú za to isté. */
    private const SAME_PLACE_METERS = 120;

    /**
     * Do akej vzdialenosti (m) sú dve presne umiestnené miesta kandidátom aj bez
     * spoločného slova v názve — „Hlavná 5" a „Kultúrny dom" na tej istej budove.
     */
    private const SAME_POINT_METERS = 40;

    /** Podobnosť názvov (Jaccard), pri ktorej sú dve miesta na tom istom bode to isté. */
    private const SAME_POINT_NAME_JACCARD = 0.5;

    /** Zdroje súradníc, ktoré ukazujú na budovu/adresu, nie na odhad či stred obce. */
    private const PRECISE_COORDINATES = ['venue', 'address', 'manual'];

    /** Slová ulice, ktoré nenesú identitu adresy („Hlavná ulica 5" = „Hlavná 5"). */
    private const STREET_STOPWORDS = ['ulica', 'ul', 'trieda', 'tr', 'cesta'];

    /**
     * Slová, ktoré nenesú identitu — bez nich by "Rímskokatolícka farnosť X"
     * a "Farnosť X" mali nízku zhodu tokenov.
     */
    private const STOPWORDS = [
        'rimskokatolicka', 'rimskokatolicky', 'rimskokatolickej', 'obcianske',
        'zdruzenie', 'organizacia', 'spolocnost',
    ];

    /**
     * Sociálne siete a zberné portály nie sú unikátnym webom jedného organizátora.
     */
    private const GENERIC_HOSTS = [
        'facebook.com', 'fb.com', 'instagram.com', 'youtube.com', 'youtu.be',
        'twitter.com', 'x.com', 'tiktok.com', 'linkedin.com', 'linktr.ee',
        'fara.sk', 'kbs.sk', 'ecav.sk', 'tkkbs.sk', 'dokostola.sk',
        'wikipedia.org', 'sk.wikipedia.org',
    ];

    /** Synonymá chrámových budov pre porovnanie miest na rovnakej adrese/bode. */
    private const VENUE_CHURCH_SYNONYMS = ['katedrala', 'dom', 'bazilika', 'chram', 'kostol', 'farsky'];

    /** Skloňované tvary „svätý" pre porovnanie miest na rovnakej adrese/bode. */
    private const VENUE_SAINT_FORMS = ['svateho', 'svatej', 'svaty', 'svata', 'svate', 'svatych', 'sv'];

    /** @var array<int, int> id rozhodnutí `uncertain` (a odmietnutí človekom) z posledného posúdenia, čakajúce na id nového záznamu */
    private array $pendingUncertain = [];

    public function __construct(
        private readonly ChatGPT $chatGPT = new ChatGPT,
    ) {}

    public function findCanal(string $name, ?string $website = null): ?Canal
    {
        $inputKey = ImportedNameMatcher::baseSlug($name);
        $this->pendingUncertain = [];

        if ($inputKey === '') {
            return null;
        }

        $sameOrganizer = $this->canalByKey($name);

        if ($sameOrganizer instanceof Canal) {
            $this->record(DuplicateDecision::ENTITY_CANAL, $inputKey, $name, $sameOrganizer, DuplicateDecision::SAME, 0.95, DuplicateDecision::SOURCE_RULE, 'Rovnaký názov organizácie po odstránení právnej formy, skratiek a zápisu.');

            return $sameOrganizer;
        }

        $newTokens = self::tokens($name);
        $newHost = self::host($website);
        $candidates = [];

        // Hrubý predvýber v SQL: kandidát musí mať s názvom spoločný token
        // alebo rovnaký web. Kolácia *_ci porovnáva bez diakritiky, takže
        // `LIKE %token%` nevynechá nič, čo by nižšie prešlo — len netreba
        // pri každom článku ťahať všetky kanály.
        if ($newTokens === [] && $newHost === null) {
            return null;
        }

        $prefiltered = Canal::query()
            ->select(['id', 'name', 'website', 'municipality_id'])
            ->where(function ($q) use ($newTokens, $newHost): void {
                foreach ($newTokens as $token) {
                    $q->orWhere('name', 'like', '%'.addcslashes($token, '\\%_').'%');
                }

                if ($newHost !== null) {
                    $q->orWhere('website', 'like', '%'.addcslashes($newHost, '\\%_').'%');
                }
            });

        foreach ($prefiltered->get() as $canal) {
            $tokens = self::tokens((string) $canal->name);
            $sharesName = self::similarTokens($newTokens, $tokens, 0.6);
            $sameHost = $newHost !== null && self::host($canal->website) === $newHost;

            if (! $sharesName && ! $sameHost) {
                continue;
            }

            // Pri rovnakom unikátnom webe stačí aj kmeňová zhoda názvu (skloňovanie:
            // „Ústredie Slovenského skautingu" vs „Slovenský skauting", „Prešovskej
            // archieparchie" vs „Prešovská archieparchia").
            $sharesStemmedName = $sharesName || ($sameHost && self::similarStemmedTokens($newTokens, $tokens));

            $candidates[] = [
                'model' => $canal,
                // Rovnaký web je dôkaz, len keď ho nemá viac kanálov — webom
                // zdroja (ecav.sk) sa kedysi označoval každý importovaný kanál.
                'sure' => $sameHost && $sharesStemmedName && $this->hostIsUnique($newHost),
                'score' => $sharesName ? self::jaccard($newTokens, $tokens) : ($sharesStemmedName ? 0.55 : 0.0),
            ];
        }

        return $this->decide(
            DuplicateDecision::ENTITY_CANAL,
            $inputKey,
            $name,
            $candidates,
            ['Názov' => $name, 'Web' => $website],
            fn (Canal $canal): array => [
                'Názov' => (string) $canal->name,
                'Web' => $canal->website,
                'Obec' => $this->municipalityName($canal->municipality_id),
            ],
        );
    }

    /**
     * Kanál toho istého organizátora podľa kľúča názvu
     * (ImportedNameMatcher::canalKey). Zhoda kľúča je istá, preto sa rozhoduje
     * pred cache rozhodnutí — staršie „nerozhodnuté" ju nesmie prebiť.
     *
     * Hľadá sa aj medzi zlúčenými kanálmi: názov zlúčenej duplicity je alias
     * kanála, do ktorého sa zlúčila. Inak by AI pri ďalšom článku s tým istým
     * zápisom („TV LUX") kanál založila znova.
     */
    private function canalByKey(string $name): ?Canal
    {
        $key = ImportedNameMatcher::canalKey($name);

        if ($key === '') {
            return null;
        }

        // Presná zhoda kľúča má prednosť pred preklepom, najstarší pred novším.
        $best = static function ($canals) use ($key): ?Canal {
            $keyed = $canals->map(fn (Canal $canal) => [$canal, ImportedNameMatcher::canalKey((string) $canal->name)]);

            return ($keyed->first(fn (array $pair) => $pair[1] === $key && ImportedNameMatcher::canalKeysMatch($key, $pair[1]))
                ?? $keyed->first(fn (array $pair) => ImportedNameMatcher::canalKeysMatch($key, $pair[1])))[0] ?? null;
        };

        $live = $best(Canal::query()->select(['id', 'name'])->orderBy('id')->get());

        if ($live instanceof Canal) {
            return Canal::query()->find($live->id);
        }

        $alias = $best(Canal::onlyTrashed()->whereNotNull('merged_into_id')->select(['id', 'name', 'merged_into_id'])->orderBy('id')->get());

        return $alias instanceof Canal ? $this->mergeTarget($alias) : null;
    }

    /** Živý kanál na konci reťaze zlúčení (A → B → C), alebo null, keď už nie je. */
    private function mergeTarget(Canal $canal): ?Canal
    {
        $seen = [];

        while ($canal->merged_into_id !== null && ! in_array($canal->id, $seen, true)) {
            $seen[] = $canal->id;
            $next = Canal::withTrashed()->find($canal->merged_into_id);

            if (! $next instanceof Canal) {
                return null;
            }

            if (! $next->trashed()) {
                return $next;
            }

            $canal = $next;
        }

        return null;
    }

    /**
     * @param  array<int, int>|null  $visibleToCanalIds  ručné zadanie: brať len zverejnené miesta
     *                                                   a miesta týchto kanálov (koncept cudzieho
     *                                                   kanála sa nesmie potichu pripojiť); null =
     *                                                   import, bez obmedzenia
     * @param  string|null  $coordinatesSource  presnosť súradníc nového záznamu (venues.coordinates_source)
     */
    public function findVenue(string $name, ?int $villageId, ?string $street = null, ?float $latitude = null, ?float $longitude = null, ?array $visibleToCanalIds = null, ?string $coordinatesSource = null): ?Venue
    {
        $this->pendingUncertain = [];
        $baseSlug = $this->venueBaseSlug($name, $villageId);

        if ($baseSlug === '') {
            return null;
        }

        $village = $this->municipalityName($villageId);

        return $this->decide(
            DuplicateDecision::ENTITY_VENUE,
            $baseSlug.'@'.$villageId,
            $name,
            $this->venueCandidates($name, (int) $villageId, $baseSlug, $street, $latitude, $longitude, $visibleToCanalIds, $coordinatesSource),
            ['Názov' => $name, 'Obec' => $village, 'Ulica' => $street],
            fn (Venue $venue, array $candidate): array => [
                'Názov' => (string) $venue->name,
                'Obec' => $village,
                'Ulica' => $venue->street,
                'Vzdialenosť súradníc od nového záznamu' => isset($candidate['distance']) ? round($candidate['distance']).' m' : null,
            ],
        );
    }

    /**
     * Miesta, na ktoré sa treba človeka spýtať, kým založí nové — aj neisté
     * (rovnaká adresa, bod do 40 m, podobný názov). Na rozdiel od findVenue
     * sa nepýta AI, nič nezapisuje a vynechá len kandidátov, ktorých už
     * niekto (človek či AI) uznal za iné miesto.
     *
     * @return array<int, Venue> od najpravdepodobnejšieho
     */
    public function suspectVenues(string $name, int $villageId, ?string $street = null, ?float $latitude = null, ?float $longitude = null, ?string $coordinatesSource = null): array
    {
        $baseSlug = $this->venueBaseSlug($name, $villageId);

        if ($baseSlug === '') {
            return [];
        }

        $candidates = array_slice(self::rank($this->venueCandidates($name, $villageId, $baseSlug, $street, $latitude, $longitude, null, $coordinatesSource)), 0, self::MAX_CANDIDATES);
        $ids = array_map(fn (array $candidate) => $candidate['model']->getKey(), $candidates);

        // Platí posledné rozhodnutie o dvojici — `distinct` od človeka prebije staršie `same`.
        $latest = DuplicateDecision::query()
            ->where('entity', DuplicateDecision::ENTITY_VENUE)
            ->where('input_key', $baseSlug.'@'.$villageId)
            ->whereIn('candidate_id', $ids)
            ->orderBy('id')
            ->get()
            ->keyBy('candidate_id');

        return array_values(array_map(
            fn (array $candidate) => $candidate['model'],
            array_filter($candidates, fn (array $candidate) => $latest->get($candidate['model']->getKey())?->decision !== DuplicateDecision::DISTINCT),
        ));
    }

    /**
     * Kľúč vstupu miesta bez obce, alebo '' keď sa nemá s čím porovnávať —
     * bez obce nie (názvy miest sa opakujú po celom Slovensku: „Kostol
     * Nanebovzatia Panny Márie").
     */
    private function venueBaseSlug(string $name, ?int $villageId): string
    {
        if ($villageId === null) {
            return '';
        }

        $village = $this->municipalityName($villageId);
        $city = $village !== null ? trim(Str::before($village, ' - ')) : null;

        return ImportedNameMatcher::baseSlug($name, $city ?: $village);
    }

    /**
     * @param  array<int, int>|null  $visibleToCanalIds  viď findVenue
     * @return array<int, array{model: Venue, sure: bool, reason: string, score: float, distance: float|null, hidden: bool}>
     */
    private function venueCandidates(string $name, int $villageId, string $baseSlug, ?string $street, ?float $latitude, ?float $longitude, ?array $visibleToCanalIds, ?string $coordinatesSource): array
    {
        $village = $this->municipalityName($villageId);
        $city = $village !== null ? trim(Str::before($village, ' - ')) : null;
        $cityIds = Municipality::cityWithDistrictIds($villageId);
        $newTokens = self::tokens($name);
        $newVenueTokens = self::venueComparisonTokens($name, $city ?? $village);
        $hasPoint = $latitude !== null && $longitude !== null && ! NationwideCoordinates::needsLookup($latitude, $longitude);
        $precisePoint = $hasPoint && in_array($coordinatesSource, self::PRECISE_COORDINATES, true);
        // Kto miesto nepozná po mene, napíše často len adresu — aj do názvu.
        $newAddresses = self::addressKeys($village, $street, $name);
        $candidates = [];

        $venues = Venue::query()
            ->where(fn ($q) => $q->whereNull('category')->orWhere('category', '!=', 'fallback'))
            ->where(fn ($q) => $q->whereNull('village_id')->orWhereIn('village_id', $cityIds))
            ->select(['id', 'name', 'street', 'latitude', 'longitude', 'coordinates_source', 'village_id', 'status'])
            ->when($visibleToCanalIds !== null, fn ($q) => $q->withExists([
                'canals as linked_to_requester' => fn ($canals) => $canals->whereIn('canals.id', $visibleToCanalIds),
            ]))
            ->get();

        foreach ($venues as $venue) {
            // Koncept cudzieho kanála sa nesmie potichu pripojiť, no zamlčať ho
            // tiež nie — duplicita by sa nikdy neobjavila. Ide len na kontrolu.
            $hidden = $visibleToCanalIds !== null
                && $venue->status !== ModelStatus::Published
                && ! $venue->linked_to_requester;

            $inSameCity = in_array((int) $venue->village_id, $cityIds, true);
            $tokens = self::tokens((string) $venue->name);
            $venueTokens = self::venueComparisonTokens((string) $venue->name, $city ?? $village);
            $distance = $hasPoint && $venue->latitude !== null && $venue->longitude !== null
                && ! NationwideCoordinates::needsLookup($venue->latitude, $venue->longitude)
                ? self::distanceMeters($latitude, $longitude, (float) $venue->latitude, (float) $venue->longitude)
                : null;

            $sharesName = self::similarTokens($newTokens, $tokens, 0.5);
            $samePlace = $distance !== null && $distance <= self::SAME_PLACE_METERS && array_intersect($newTokens, $tokens) !== [];
            // Rovnaká adresa ani rovnaký bod nie sú dôkaz — v jednom dome býva
            // viac podnikov. Len kandidát pre AI / kontrolu človekom, nikdy „istý".
            $sameAddress = $inSameCity
                && array_intersect($newAddresses, self::addressKeys($village, $venue->street, (string) $venue->name)) !== [];
            $samePoint = $precisePoint && $distance !== null && $distance <= self::SAME_POINT_METERS
                && ! in_array($venue->coordinates_source, ['municipality', 'ai'], true);

            if (! $sharesName && ! $samePlace && ! $sameAddress && ! $samePoint) {
                continue;
            }

            // Rovnaký holý názov v tej istej obci (vrátane mestských častí) je to isté miesto.
            $sameName = $inSameCity
                && ImportedNameMatcher::baseSlug((string) $venue->name, $city ?? $village) === $baseSlug;
            // Ten istý bod (oba presne umiestnené, do 40 m) alebo rovnaká ulica s číslom domu
            // a skoro rovnaký názov (aj cez synonymá Dóm/Katedrála, Chrám/Kostol):
            // „Zrkadlová sála" vs „Zrkadlová sieň Primaciálneho paláca", „Dóm sv. Štefana" vs „Katedrála sv. Štefana".
            $venueSimilarity = max(self::jaccard($newTokens, $tokens), self::jaccard($newVenueTokens, $venueTokens));
            $samePointName = $samePoint && $inSameCity
                && in_array($venue->coordinates_source, self::PRECISE_COORDINATES, true)
                && $venueSimilarity >= self::SAME_POINT_NAME_JACCARD;
            $sameAddressName = $sameAddress && $venueSimilarity >= self::SAME_POINT_NAME_JACCARD;

            $candidates[] = [
                'model' => $venue,
                'sure' => $sameName || $samePointName || $sameAddressName,
                'reason' => match (true) {
                    $sameName => 'Rovnaký názov v tej istej obci.',
                    $samePointName => 'Ten istý bod a takmer rovnaký názov.',
                    default => 'Rovnaká adresa a takmer rovnaký názov.',
                },
                'score' => $venueSimilarity,
                'distance' => $distance,
                'hidden' => $hidden,
            ];
        }

        return $candidates;
    }

    /**
     * Človek potvrdil, že nové miesto nie je $candidate. Zapíše sa `distinct`,
     * ktoré prebije staršie `same` z cache — inak by ďalší import či dashboard
     * s tým istým názvom pripojil podujatia ku kandidátovi napriek odmietnutiu.
     */
    public function rejectVenue(string $name, int $villageId, Venue $candidate): void
    {
        $baseSlug = $this->venueBaseSlug($name, $villageId);

        if ($baseSlug === '') {
            return;
        }

        $this->record(DuplicateDecision::ENTITY_VENUE, $baseSlug.'@'.$villageId, $name, $candidate, DuplicateDecision::DISTINCT, null, DuplicateDecision::SOURCE_HUMAN, 'Admin vedome založil nové miesto.');
    }

    /**
     * Človek zlúčil miesto $source do $target: názov zdroja v jeho obci odteraz
     * vedie na cieľ. Bez toho import s vypnutou AI kontrolou zhodu vyhodnotí
     * len ako neistú a založí rovnakú duplicitu znova („Centrum Božieho
     * milosrdenstva" v Smižanoch vzniklo štyrikrát).
     */
    public function rememberVenueMerge(Venue $source, Venue $target): void
    {
        $villageId = $source->village_id !== null ? (int) $source->village_id : null;
        $baseSlug = $this->venueBaseSlug((string) $source->name, $villageId);

        if ($baseSlug === '') {
            return;
        }

        DuplicateDecision::query()->create([
            'entity' => DuplicateDecision::ENTITY_VENUE,
            'input_key' => Str::limit($baseSlug.'@'.$villageId, 250, ''),
            'input_name' => Str::limit((string) $source->name, 250, ''),
            'candidate_id' => $target->getKey(),
            'candidate_name' => Str::limit((string) $target->name, 250, ''),
            'created_id' => $source->getKey(),
            'decision' => DuplicateDecision::SAME,
            'source' => DuplicateDecision::SOURCE_HUMAN,
            'reason' => 'Miesto bolo zlúčené do tohto záznamu.',
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Doplní id nového záznamu k rozhodnutiam `uncertain`, ktoré vznikli pri
     * jeho posúdení — kontrolujúci človek tak vie, ktorý záznam je podozrivý.
     */
    public function markCreated(Model $created): void
    {
        if ($this->pendingUncertain !== []) {
            DuplicateDecision::query()->whereIn('id', $this->pendingUncertain)->update(['created_id' => $created->getKey()]);
        }

        $this->pendingUncertain = [];
    }

    /**
     * @param  array<int, array{model: Model, sure: bool, score: float, distance?: float|null, reason?: string, hidden?: bool}>  $candidates
     * @param  array<string, string|null>  $newFields
     * @param  \Closure(Model, array): array<string, string|null>  $existingFields
     */
    private function decide(string $entity, string $inputKey, string $name, array $candidates, array $newFields, \Closure $existingFields): ?Model
    {
        if ($candidates === []) {
            return null;
        }

        foreach (array_slice(self::rank($candidates), 0, self::MAX_CANDIDATES) as $candidate) {
            /** @var Model $model */
            $model = $candidate['model'];

            $known = DuplicateDecision::query()
                ->where('entity', $entity)
                ->where('input_key', $inputKey)
                ->where('candidate_id', $model->getKey())
                ->latest('id')
                ->first();

            // Skrytý kandidát sa nikdy nepoužije (ani podľa staršieho rozhodnutia)
            // a AI sa naň nepýta — len raz čaká na kontrolu človekom.
            if ($candidate['hidden'] ?? false) {
                if (! $known instanceof DuplicateDecision) {
                    $this->record($entity, $inputKey, $name, $model, DuplicateDecision::UNCERTAIN, null, DuplicateDecision::SOURCE_RULE, 'Podobné miesto je nezverejnený koncept iného kanála.');
                }

                continue;
            }

            if ($known instanceof DuplicateDecision) {
                if ($known->decision === DuplicateDecision::SAME) {
                    return $model;
                }

                continue;
            }

            if ($candidate['sure']) {
                $this->record($entity, $inputKey, $name, $model, DuplicateDecision::SAME, 0.95, DuplicateDecision::SOURCE_RULE, $candidate['reason'] ?? 'Rovnaký unikátny web a podobný názov.');

                return $model;
            }

            if (! (bool) config('services.imports.dedupe_with_ai', false)) {
                $this->record($entity, $inputKey, $name, $model, DuplicateDecision::UNCERTAIN, null, DuplicateDecision::SOURCE_RULE, 'Podobný názov; AI kontrola je vypnutá.');

                continue;
            }

            try {
                $verdict = $this->chatGPT->judgeDuplicate(
                    $entity,
                    $newFields,
                    $existingFields($model, $candidate),
                );
            } catch (\Throwable $e) {
                // Výpadok AI nesmie zablokovať import — záznam sa založí a pri
                // ďalšom behu sa posúdi znova (rozhodnutie sa nezapísalo).
                Log::warning('Posúdenie duplicity zlyhalo.', ['entity' => $entity, 'name' => $name, 'error' => $e->getMessage()]);
                Recorder::warning('import', 'duplicate_check', "Kontrola duplicity „{$name}“ zlyhala",
                    status: 'failed', subject: $model, context: ['error' => mb_substr($e->getMessage(), 0, 250)]);

                continue;
            }

            $auto = (float) config('services.imports.dedupe_auto_threshold', 0.85);
            $review = (float) config('services.imports.dedupe_review_threshold', 0.5);

            if ($verdict['same'] && $verdict['confidence'] >= $auto) {
                $this->record($entity, $inputKey, $name, $model, DuplicateDecision::SAME, $verdict['confidence'], DuplicateDecision::SOURCE_AI, $verdict['reason']);

                return $model;
            }

            $this->record(
                $entity,
                $inputKey,
                $name,
                $model,
                $verdict['same'] && $verdict['confidence'] >= $review ? DuplicateDecision::UNCERTAIN : DuplicateDecision::DISTINCT,
                $verdict['confidence'],
                DuplicateDecision::SOURCE_AI,
                $verdict['reason'],
            );
        }

        return null;
    }

    /**
     * Poradie kandidátov: istí a s väčšou zhodou názvu skôr. Skryté kandidáty
     * idú až za viditeľné — nesmú im zabrať miesto v limite.
     *
     * @template T of array{sure: bool, score: float, hidden?: bool}
     *
     * @param  array<int, T>  $candidates
     * @return array<int, T>
     */
    private static function rank(array $candidates): array
    {
        usort($candidates, fn (array $a, array $b): int => [(int) ! ($b['hidden'] ?? false), (int) $b['sure'], $b['score']] <=> [(int) ! ($a['hidden'] ?? false), (int) $a['sure'], $a['score']]);

        return $candidates;
    }

    private function record(string $entity, string $inputKey, string $name, Model $candidate, string $decision, ?float $confidence, string $source, ?string $reason): void
    {
        $row = DuplicateDecision::query()->create([
            'entity' => $entity,
            'input_key' => Str::limit($inputKey, 250, ''),
            'input_name' => Str::limit($name, 250, ''),
            'candidate_id' => $candidate->getKey(),
            'candidate_name' => Str::limit((string) $candidate->getAttribute('name'), 250, ''),
            'decision' => $decision,
            'confidence' => $confidence,
            'source' => $source,
            'reason' => $reason !== null && $reason !== '' ? $reason : null,
        ]);

        // Do denníka len verdikty AI — rozhodnutia pravidiel by ho zahltili.
        if ($source === DuplicateDecision::SOURCE_AI) {
            $verdict = match ($decision) {
                DuplicateDecision::SAME => 'to isté',
                DuplicateDecision::UNCERTAIN => 'neisté, na kontrolu',
                default => 'rôzne',
            };
            $kind = $entity === DuplicateDecision::ENTITY_CANAL ? 'Kanál' : 'Miesto';

            Recorder::info('import', 'duplicate_check', "{$kind} „{$name}“ vs. #{$candidate->getKey()} {$candidate->getAttribute('name')}: {$verdict}",
                status: $decision, subject: $candidate, context: ['confidence' => $confidence, 'reason' => $reason]);
        }

        // Aj odmietnutie človekom — z rozhodnutia má byť vidieť, čo vzniklo namiesto kandidáta.
        if ($decision === DuplicateDecision::UNCERTAIN || $source === DuplicateDecision::SOURCE_HUMAN) {
            $this->pendingUncertain[] = $row->id;
        }
    }

    private function hostIsUnique(string $host): bool
    {
        if (in_array($host, self::GENERIC_HOSTS, true)) {
            return false;
        }

        return Canal::query()->where('website', 'like', '%'.$host.'%')->count() <= 1;
    }

    private function municipalityName(?int $id): ?string
    {
        return $id === null ? null : Municipality::query()->find($id)?->fullname;
    }

    /**
     * Významové tokeny názvu: bez diakritiky, bez krátkych slov a spojok.
     *
     * @return array<int, string>
     */
    public static function tokens(string $value): array
    {
        $slug = Str::slug(ImportedNameMatcher::normalize($value));

        return array_values(array_unique(array_filter(
            explode('-', $slug),
            static fn (string $token): bool => strlen($token) >= 3 && ! in_array($token, self::STOPWORDS, true),
        )));
    }

    /**
     * Kľúče adresy (ulica + číslo) z ulice a z názvu: „Hlavná ulica 5" aj
     * „hlavna 5" dajú `hlavna-5`. Bez čísla domu sa adresa neráta — celá ulica
     * nie je jedno miesto. Obec bez ulíc má v adrese len súpisné číslo („1552"),
     * to sa číta ako „Obec 1552".
     *
     * @param  string|null  $town  obec, v ktorej adresy ležia
     * @return array<int, string>
     */
    public static function addressKeys(?string $town, ?string ...$values): array
    {
        $keys = [];

        foreach ($values as $value) {
            if ($value === null || ! preg_match('/\d/', $value)) {
                continue;
            }

            if ($town !== null && preg_match('/^\s*\d[\d\/\s]*$/', $value)) {
                $value = $town.' '.$value;
            }

            $words = [];

            // Po prvé číslo — chvost „, Košice" či „/12" adresu nemení.
            foreach (explode('-', Str::slug(ImportedNameMatcher::normalize($value))) as $token) {
                if ($token === '' || in_array($token, self::STREET_STOPWORDS, true)) {
                    continue;
                }

                if (ctype_digit($token)) {
                    if ($words !== []) {
                        $keys[] = implode('-', [...$words, $token]);
                    }

                    break;
                }

                $words[] = $token;
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * Normalizované tokeny miesta pre porovnanie na rovnakej adrese / bode:
     * zjednocuje synonymá chrámov (Dóm / Katedrála / Bazilika / Chrám / Kostol),
     * skloňovanie „sv." a zahadzuje prívlastok „boží" a upresňujúcu zátvorku.
     *
     * @return array<int, string>
     */
    private static function venueComparisonTokens(string $value, ?string $locality = null): array
    {
        $slug = ImportedNameMatcher::baseSlug($value, $locality);

        if ($slug === '') {
            return [];
        }

        $mapped = [];

        foreach (explode('-', $slug) as $token) {
            if (strlen($token) < 2 || in_array($token, self::STOPWORDS, true) || $token === 'bozi') {
                continue;
            }

            if (in_array($token, self::VENUE_SAINT_FORMS, true)) {
                continue;
            }

            if (in_array($token, self::VENUE_CHURCH_SYNONYMS, true)) {
                $mapped[] = 'kostol';

                continue;
            }

            if (strlen($token) >= 3) {
                $mapped[] = $token;
            }
        }

        return array_values(array_unique($mapped));
    }

    /**
     * Kmeňová zhoda pre kanály s rovnakým unikátnym webom: slová dĺžky >= 5
     * stačí porovnať po prvých 5 písmenách (slovenské skloňovanie: „skauting" /
     * „skautingu", „archieparchia" / „archieparchie").
     *
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     */
    private static function similarStemmedTokens(array $a, array $b): bool
    {
        if ($a === [] || $b === []) {
            return false;
        }

        $stem = static fn (array $words): array => array_values(array_unique(array_map(
            static fn (string $w): string => strlen($w) >= 5 ? substr($w, 0, 5) : $w,
            $words,
        )));

        $sa = $stem($a);
        $sb = $stem($b);
        $common = count(array_intersect($sa, $sb));

        return $common >= 2 || self::jaccard($sa, $sb) >= 0.4;
    }

    /**
     * Podobné, keď sa tokeny prekrývajú aspoň na $minJaccard, alebo keď je
     * kratší názov (aspoň dvojslovný) celý obsiahnutý v dlhšom.
     *
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     */
    private static function similarTokens(array $a, array $b, float $minJaccard): bool
    {
        if ($a === [] || $b === []) {
            return false;
        }

        $common = count(array_intersect($a, $b));

        if ($common === 0) {
            return false;
        }

        return self::jaccard($a, $b) >= $minJaccard || ($common === min(count($a), count($b)) && min(count($a), count($b)) >= 2);
    }

    /**
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     */
    private static function jaccard(array $a, array $b): float
    {
        $union = count(array_unique([...$a, ...$b]));

        return $union === 0 ? 0.0 : count(array_intersect($a, $b)) / $union;
    }

    private static function host(mixed $website): ?string
    {
        if (! is_string($website) || trim($website) === '') {
            return null;
        }

        $url = str_contains($website, '://') ? $website : 'https://'.$website;
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        return preg_replace('/^www\./i', '', mb_strtolower($host));
    }

    private static function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $radius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $radius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
