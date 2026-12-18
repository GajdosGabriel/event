<?php

namespace App\Models\Traits;

use App\Enums\ModelStatus;
use App\Models\Event;
use App\Models\Municipality;
use App\Services\Stats\OverviewStats;
use App\Support\NationwideCoordinates;
use App\Support\SchemaCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

trait HasCommonFilters
{
    /**
     * Slová kratšie než innodb_ft_min_token_size v FULLTEXT indexe vôbec nie sú,
     * takže by ich „+slovo*" nikdy nenašlo. 3 je default MySQL aj MariaDB.
     */
    protected const FULLTEXT_MIN_TOKEN_LENGTH = 3;

    protected array $commonPrimarySearchColumns = ['name', 'title', 'email'];

    protected array $commonSecondarySearchColumns = ['body'];

    /**
     * Zapína FULLTEXT vyhľadávanie. Model to smie prepnúť na `true` len vtedy,
     * keď má indexy z migrácie `add_fulltext_search_indexes` — inak trait ticho
     * spadne späť na LIKE. Malé administratívne tabuľky (users, files,
     * organizations) ostávajú zámerne na LIKE: hľadá sa v nich podreťazec (kus
     * e-mailu, kus názvu súboru), čo FULLTEXT nerobí, a na ich objeme to nič
     * nestojí.
     *
     * Metóda, nie vlastnosť — PHP nedovolí modelu prekryť typovanú vlastnosť
     * z traitu inou predvolenou hodnotou.
     */
    protected function usesFulltextSearch(): bool
    {
        return false;
    }

    public function scopeByStatus(Builder $query, ?string $status): Builder
    {
        if ($status === null || ! $this->hasCommonFilterColumn('status')) {
            return $query;
        }

        return $status ? $query->where($this->qualifyColumn('status'), $status) : $query;
    }

    public function scopeByPublished(Builder $query, ?bool $published): Builder
    {
        $hasPublishedAt = $this->hasCommonFilterColumn('published_at');
        $hasStatus = $this->hasCommonFilterColumn('status');

        if ($published === null || (! $hasPublishedAt && ! $hasStatus)) {
            return $query;
        }

        if ($published) {
            if ($hasPublishedAt) {
                $query->whereNotNull($this->qualifyColumn('published_at'));
            }

            if ($hasStatus) {
                $query->where($this->qualifyColumn('status'), ModelStatus::Published->value);
            }

            return $query;
        }

        return $query->where(function (Builder $filterQuery) use ($hasPublishedAt, $hasStatus) {
            if ($hasPublishedAt) {
                $filterQuery->whereNull($this->qualifyColumn('published_at'));
            }

            if ($hasStatus) {
                $method = $hasPublishedAt ? 'orWhere' : 'where';
                $filterQuery->{$method}($this->qualifyColumn('status'), '!=', ModelStatus::Published->value);
            }
        });
    }

    public function scopeByBlocked(Builder $query, ?bool $blocked): Builder
    {
        if ($blocked === null) {
            return $query;
        }

        if ($this->hasCommonFilterColumn('status')) {
            return $blocked
                ? $query->where($this->qualifyColumn('status'), ModelStatus::Blocked->value)
                : $query->where($this->qualifyColumn('status'), '!=', ModelStatus::Blocked->value);
        }

        return $query;
    }

    /**
     * Zmazané záznamy sú vo výpise len vtedy, keď si ich filter vyžiada.
     * Bez tohto by sa v zoznamoch miešali so živými (dashboard/admin dopyty
     * stavajú na `withTrashed()`, aby sa dali obnoviť) a nedalo by sa rozoznať,
     * čo je ešte platné.
     */
    public function scopeByDeleted(Builder $query, ?bool $deleted): Builder
    {
        if (! $this->usesSoftDeletes()) {
            return $query;
        }

        return $deleted ? $query->onlyTrashed() : $query->withoutTrashed();
    }

    public function scopeBySearch(Builder $query, ?string $search): Builder
    {
        $search = $this->normalizeSearchTerm($search);

        if ($search === null) {
            return $query;
        }

        $primaryColumns = $this->resolveCommonSearchColumns($this->commonPrimarySearchColumns);
        $secondaryColumns = $this->resolveCommonSearchColumns($this->commonSecondarySearchColumns);
        $allColumns = array_values(array_unique(array_merge($primaryColumns, $secondaryColumns)));

        if ($allColumns === []) {
            return $query;
        }

        $tokens = $this->fulltextTokens($search);

        if ($tokens !== [] && $this->supportsFulltextSearch()) {
            return $this->applyFulltextSearch($query, $primaryColumns, $allColumns, $tokens, $search);
        }

        $escapedSearch = $this->escapeLike($search);
        $likeTerm = "%{$escapedSearch}%";

        $query->where(function (Builder $searchQuery) use ($allColumns, $likeTerm) {
            foreach ($allColumns as $index => $column) {
                $method = $index === 0 ? 'where' : 'orWhere';
                $searchQuery->{$method}($this->qualifyColumn($column), 'like', $likeTerm);
            }

            $this->appendRelatedSearchConditions($searchQuery, $likeTerm);
        });

        return $this->applySearchRelevanceOrdering($query, $primaryColumns, $secondaryColumns, $likeTerm);
    }

    public function scopeByMunicipality(Builder $query, ?int $municipality): Builder
    {
        if ($municipality === null) {
            return $query;
        }

        $ids = Municipality::cityWithDistrictIds($municipality);

        if ($this->hasCommonFilterColumn('village_id')) {
            return $query->whereIn($this->qualifyColumn('village_id'), $ids);
        }

        // Kanál nesie obec priamo na sebe (`municipality_id`) — a práve podľa
        // nej ho počíta bočný prehľad obcí. Bez tejto vetvy by spadol až na
        // vetvu s miestami a filter by ukazoval iné záznamy, než na koľko sa
        // kliklo.
        if ($this->hasCommonFilterColumn('municipality_id')) {
            return $query->whereIn($this->qualifyColumn('municipality_id'), $ids);
        }

        if (method_exists($this, 'venue')) {
            return $query->whereHas('venue', fn (Builder $q) => $q->whereIn('village_id', $ids));
        }

        return $query;
    }

    /**
     * Filtrovanie podľa obsahových štítkov.
     *
     * Slugy, nie id — URL zostáva čitateľná (?tags=koncert,folklor) a prežije
     * preseedovanie číselníka. Viac štítkov znamená AND: „koncert AND folklór"
     * je zúženie, tak to od filtra čaká používateľ.
     *
     * @param  array<int, string>|null  $slugs
     */
    public function scopeByTags(Builder $query, ?array $slugs): Builder
    {
        if ($slugs === null || ! method_exists($this, 'tags')) {
            return $query;
        }

        $slugs = array_values(array_filter(array_unique(array_map(
            static fn ($slug) => trim((string) $slug),
            $slugs,
        ))));

        if ($slugs === []) {
            return $query;
        }

        foreach ($slugs as $slug) {
            $query->whereHas('tags', fn (Builder $q) => $q->where('tags.slug', $slug));
        }

        return $query;
    }

    public function scopeByCanal(Builder $query, ?int $canalId): Builder
    {
        if ($canalId === null || ! $this->hasCommonFilterColumn('canal_id')) {
            return $query;
        }

        return $query->where($this->qualifyColumn('canal_id'), $canalId);
    }

    public function scopeByDateRange(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from === null && $to === null) {
            return $query;
        }

        $column = $this->hasCommonFilterColumn('start_at') ? 'start_at' : 'created_at';
        $qualified = $this->qualifyColumn($column);

        if ($from !== null) {
            if (strlen($from) === 10) {
                $query->whereDate($qualified, '>=', $from);
            } else {
                $query->where($qualified, '>=', $from);
            }
        }

        if ($to !== null) {
            if (strlen($to) === 10) {
                $query->whereDate($qualified, '<=', $to);
            } else {
                $query->where($qualified, '<=', $to);
            }
        }

        return $query;
    }

    /**
     * Časové okno podujatia.
     *
     * Definície sú zámerne rovnaké ako dlaždice v prehľade
     * ({@see OverviewStats}) — po kliknutí na číslo má
     * výpis ukázať presne tie záznamy, ktoré sa doň rátali. Filter je čisto
     * časový; stav („zverejnené“) si pridáva volajúci cez `status`, inak by sa
     * nedal nájsť napríklad koncept s dnešným termínom.
     */
    public function scopeByPhase(Builder $query, ?string $phase): Builder
    {
        if ($phase === null || $phase === '' || ! $this->hasCommonFilterColumn('start_at')) {
            return $query;
        }

        $start = $this->qualifyColumn('start_at');
        $end = $this->hasCommonFilterColumn('end_at') ? $this->qualifyColumn('end_at') : null;
        $now = now();
        $today = $now->copy()->startOfDay();

        return match ($phase) {
            // „Ešte neskončilo“: koniec je v budúcnosti, alebo koniec vyplnený
            // nie je a začiatok padá najskôr na dnešok.
            'active' => $end === null
                ? $query->where($start, '>=', $today)
                : $query->where(fn (Builder $window) => $window
                    ->where($end, '>=', $now)
                    ->orWhere(fn (Builder $openEnded) => $openEnded
                        ->whereNull($end)
                        ->where($start, '>=', $today))),
            'running' => $end === null
                ? $query->where($start, '<=', $now)
                : $query
                    ->where($start, '<=', $now)
                    ->where(fn (Builder $window) => $window->whereNull($end)->orWhere($end, '>=', $now)),
            'today' => $query
                ->where($start, '>=', $today)
                ->where($start, '<', $today->copy()->addDay()),
            'next7d' => $query
                ->where($start, '>=', $now)
                ->where($start, '<', $now->copy()->addDays(7)),
            'past' => $end === null
                ? $query->where($start, '<', $now)
                : $query->where(fn (Builder $window) => $window
                    ->where($end, '<', $now)
                    ->orWhere(fn (Builder $openEnded) => $openEnded
                        ->whereNull($end)
                        ->where($start, '<', $today))),
            default => $query,
        };
    }

    public function scopeBySort(Builder $query, ?string $sort): Builder
    {
        if ($sort === null || $sort === '' || $sort === 'newest') {
            return $query;
        }

        return match ($sort) {
            'oldest' => $query->reorder()
                ->orderBy($this->qualifyColumn('created_at'))
                ->orderBy($this->qualifyColumn('id')),
            'name' => $this->hasCommonFilterColumn('name')
                ? $query->reorder()->orderBy($this->qualifyColumn('name'))
                : $query,
            'upcoming' => $this->hasCommonFilterColumn('start_at')
                ? $this->applyUpcomingSort($query->reorder())
                : $query,
            // Podľa veľkosti — dáva zmysel len tam, kde sa niečo ukladá (súbory);
            // ostatným modelom stĺpec chýba a poradie ostane nezmenené.
            'largest' => $this->hasCommonFilterColumn('size')
                ? $query->reorder()->orderByDesc($this->qualifyColumn('size'))
                : $query,
            'smallest' => $this->hasCommonFilterColumn('size')
                ? $query->reorder()->orderBy($this->qualifyColumn('size'))
                : $query,
            default => $query,
        };
    }

    /**
     * "Najbližší termín": upcoming events first (soonest start_at on top), then
     * past events (most recently finished first), and finally events with no date.
     */
    protected function applyUpcomingSort(Builder $query): Builder
    {
        $column = $this->qualifyColumn('start_at');
        $now = now();

        return $query
            ->orderByRaw("{$column} IS NULL")
            ->orderByRaw("({$column} < ?)", [$now])
            ->orderByRaw("CASE WHEN {$column} >= ? THEN {$column} END ASC", [$now])
            ->orderByRaw("{$column} DESC");
    }

    /**
     * „Čo je dnes pri mne" — okruh okolo bodu, ktorý poslal prehliadač.
     *
     * Súradnice nie sú na podujatí, ale na **mieste** (`venues`) — `events`
     * stĺpce `latitude`/`longitude` nemá. Filter preto ide cez reláciu; kto
     * miesto nemá alebo ho má bez súradníc, do okruhu nespadne. Je to správne
     * správanie: o podujatí bez adresy sa nedá povedať, že je blízko.
     *
     * Vzdialenosť sa počíta haversinom priamo v SQL. Presnejšie postupy
     * (PostGIS, `ST_Distance_Sphere`) by na tomto objeme nič nepriniesli a
     * viazali by nás na konkrétnu databázu.
     *
     * Pred haversine beží hrubé obdĺžnikové sito na `latitude`/`longitude`.
     * Bez neho by musela databáza spočítať funkciu pre každý riadok tabuľky;
     * s ním jej stačí index na súradniciach a zvyšok doráta na hŕstke miest.
     */
    public function scopeByDistance(Builder $query, ?float $latitude, ?float $longitude, ?float $radiusKm): Builder
    {
        if ($latitude === null || $longitude === null || $radiusKm === null || $radiusKm <= 0) {
            return $query;
        }

        if (! method_exists($this, 'venue')) {
            return $query;
        }

        // Jeden stupeň zemepisnej šírky je vždy ~111 km; pri dĺžke sa smerom
        // k pólom skracuje, preto delenie kosínusom šírky.
        $latDelta = $radiusKm / 111.045;
        $lngDelta = $radiusKm / max(0.01, 111.045 * cos(deg2rad($latitude)));

        return $query->whereHas('venue', function (Builder $venue) use ($latitude, $longitude, $radiusKm, $latDelta, $lngDelta) {
            $venue->whereNotNull('latitude')
                ->whereNotNull('longitude')
                // Stred Slovenska nie je poloha, len zástupca neznámej
                // (AlwaysHasCoordinates) — inak by celoslovenské podujatia
                // „boli blízko" každému v okolí Banskej Bystrice.
                ->whereNot(fn (Builder $placeholder) => $placeholder
                    ->where('latitude', NationwideCoordinates::LATITUDE)
                    ->where('longitude', NationwideCoordinates::LONGITUDE))
                ->whereBetween('latitude', [$latitude - $latDelta, $latitude + $latDelta])
                ->whereBetween('longitude', [$longitude - $lngDelta, $longitude + $lngDelta])
                ->whereRaw(
                    '(6371 * ACOS(LEAST(1, COS(RADIANS(?)) * COS(RADIANS(latitude)) * COS(RADIANS(longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(latitude))))) <= ?',
                    [$latitude, $longitude, $latitude, $radiusKm],
                );
        });
    }

    public function scopeByFormat(Builder $query, ?string $format): Builder
    {
        if ($format === null || $format === '' || ! $this->hasCommonFilterColumn('format')) {
            return $query;
        }

        return $query->where($this->qualifyColumn('format'), $format);
    }

    public function scopeApplyCommonFilters(Builder $query, array $filters): Builder
    {
        // bySort must run before bySearch: search relevance ordering keeps
        // pre-existing orders as secondary sort keys.
        return $query
            ->when(! empty($filters['attention']) && method_exists($this, 'scopeNeedsAttention'), fn ($q) => $q->needsAttention($filters['attention']))
            ->byFormat($filters['format'] ?? null)
            ->byStatus($filters['status'] ?? null)
            ->byDateRange($filters['date_from'] ?? null, $filters['date_to'] ?? null)
            ->byPhase($filters['phase'] ?? null)
            ->bySort($filters['sort'] ?? null)
            ->bySearch($filters['search'] ?? null)
            ->byPublished($filters['published'] ?? null)
            ->byBlocked($filters['blocked'] ?? null)
            ->byDeleted($filters['deleted'] ?? null)
            ->byMunicipality($filters['municipality'] ?? null)
            ->byTags($filters['tags'] ?? null)
            ->byDistance($filters['latitude'] ?? null, $filters['longitude'] ?? null, $filters['radius_km'] ?? null)
            ->byCanal($filters['canal_id'] ?? null);
    }

    protected function resolveCommonSearchColumns(array $columns): array
    {
        return array_values(array_filter($columns, fn (string $column) => $this->hasCommonFilterColumn($column)));
    }

    protected function normalizeSearchTerm(?string $search): ?string
    {
        if ($search === null) {
            return null;
        }

        $normalized = trim($search);

        return $normalized !== '' ? $normalized : null;
    }

    protected function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    protected function applySearchRelevanceOrdering(Builder $query, array $primaryColumns, array $secondaryColumns, string $likeTerm): Builder
    {
        $existingOrders = $query->getQuery()->orders ?? [];
        $caseSegments = [];
        $bindings = [];

        if ($primaryColumns !== []) {
            $caseSegments[] = 'WHEN '.$this->buildLikeConditionSql($primaryColumns).' THEN 0';
            array_push($bindings, ...array_fill(0, count($primaryColumns), $likeTerm));
        }

        if ($secondaryColumns !== []) {
            $caseSegments[] = 'WHEN '.$this->buildLikeConditionSql($secondaryColumns).' THEN 1';
            array_push($bindings, ...array_fill(0, count($secondaryColumns), $likeTerm));
        }

        if ($caseSegments === []) {
            return $query;
        }

        $existingOrderBindings = $query->getQuery()->getRawBindings()['order'] ?? [];

        $query->reorder()->orderByRaw(
            'CASE '.implode(' ', $caseSegments).' ELSE 2 END',
            $bindings
        );

        return $this->restoreExistingOrders($query, $existingOrders, $existingOrderBindings);
    }

    /**
     * Zoradenie podľa relevancie prepisuje poradie z `bySort()`, ktoré beží skôr —
     * pôvodné kľúče sa preto vracajú späť ako sekundárne vrátane ich SQL bindingov.
     *
     * @param  array<int, mixed>  $existingOrderBindings
     */
    protected function restoreExistingOrders(Builder $query, array $existingOrders, array $existingOrderBindings = []): Builder
    {
        foreach ($existingOrders as $order) {
            if (isset($order['column'], $order['direction'])) {
                $query->orderBy($order['column'], $order['direction']);
            } elseif (($order['type'] ?? null) === 'Raw' && isset($order['sql'])) {
                $query->getQuery()->orders[] = $order;
            }
        }

        if ($existingOrderBindings !== []) {
            $query->getQuery()->addBinding($existingOrderBindings, 'order');
        }

        return $query;
    }

    /**
     * Rozpad hľadaného výrazu na tokeny tak, ako ho tokenizuje samotný index:
     * všetko okrem písmen a číslic je oddeľovač. Zároveň tým z výrazu vypadnú
     * operátory boolean módu (+ - * " ~ < > ( )), takže sa doň nedá nič prepašovať.
     *
     * Príliš krátke slová sa zahodia, nie odmietnu — „koncert v Košiciach"
     * má hľadať koncert + Košiciach, nie skončiť s prázdnym výsledkom.
     *
     * @return array<int, string>
     */
    protected function fulltextTokens(string $search): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(
            $parts,
            fn (string $token) => mb_strlen($token) >= self::FULLTEXT_MIN_TOKEN_LENGTH
        ));
    }

    protected function supportsFulltextSearch(): bool
    {
        if (! $this->usesFulltextSearch()) {
            return false;
        }

        if (! in_array($this->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return false;
        }

        // InnoDB dopĺňa FULLTEXT index až pri commite, takže v otvorenej
        // transakcii by MATCH nevidel riadky zapísané v tej istej transakcii
        // a vyhľadávanie by ticho vracalo menej výsledkov. LIKE takú dieru
        // nemá, tak sa v transakcii použije on. Verejné výpisy v transakcii
        // nebežia — reálne sa to týka testov a kódu, ktorý zapíše a hneď hľadá.
        if ($this->getConnection()->transactionLevel() > 0) {
            return false;
        }

        return $this->hasCommonFulltextIndex($this->getTable().'_search_primary_fulltext')
            && $this->hasCommonFulltextIndex($this->getTable().'_search_fulltext');
    }

    /**
     * @param  array<int, string>  $primaryColumns
     * @param  array<int, string>  $allColumns
     * @param  array<int, string>  $tokens
     */
    protected function applyFulltextSearch(Builder $query, array $primaryColumns, array $allColumns, array $tokens, string $rawSearch = ''): Builder
    {
        // Každý token je povinný (`+`) a hľadá sa aj ako predpona (`*`), takže
        // „konc" nájde „koncert" a viacslovný dopyt funguje ako AND.
        $expression = implode(' ', array_map(fn (string $token) => '+'.$token.'*', $tokens));
        $likeTerm = '%'.$this->escapeLike($rawSearch !== '' ? $rawSearch : implode(' ', $tokens)).'%';

        $query->where(function (Builder $searchQuery) use ($allColumns, $expression, $likeTerm) {
            $searchQuery->whereRaw($this->matchSql($allColumns).' AGAINST (? IN BOOLEAN MODE)', [$expression]);
            $this->appendRelatedSearchConditions($searchQuery, $likeTerm);
        });

        $existingOrders = $query->getQuery()->orders ?? [];
        $existingOrderBindings = $query->getQuery()->getRawBindings()['order'] ?? [];

        $query->reorder()->orderByRaw(
            'CASE WHEN '.$this->matchSql($primaryColumns).' AGAINST (? IN BOOLEAN MODE) THEN 0 ELSE 1 END',
            [$expression]
        );

        return $this->restoreExistingOrders($query, $existingOrders, $existingOrderBindings);
    }

    /**
     * Pri podujatiach umožní nájsť akciu aj podľa mesta, miesta konania alebo organizátora.
     */
    protected function appendRelatedSearchConditions(Builder $searchQuery, string $likeTerm): void
    {
        if (! ($this instanceof Event)) {
            return;
        }

        $searchQuery
            ->orWhereHas('venue', function (Builder $venueQuery) use ($likeTerm) {
                $venueQuery->where('name', 'like', $likeTerm)
                    ->orWhereHas('municipality', fn (Builder $m) => $m
                        ->where('shortname', 'like', $likeTerm)
                        ->orWhere('fullname', 'like', $likeTerm));
            })
            ->orWhereHas('canal', fn (Builder $canalQuery) => $canalQuery->where('name', 'like', $likeTerm));
    }

    /**
     * @param  array<int, string>  $columns
     */
    protected function matchSql(array $columns): string
    {
        return 'MATCH ('.implode(', ', array_map(
            fn (string $column) => $this->qualifyColumn($column),
            $columns
        )).')';
    }

    protected function hasCommonFulltextIndex(string $index): bool
    {
        return SchemaCache::hasIndex($this->getTable(), $index);
    }

    protected function buildLikeConditionSql(array $columns): string
    {
        return implode(' OR ', array_map(
            fn (string $column) => $this->qualifyColumn($column).' LIKE ?',
            $columns
        ));
    }

    protected function hasCommonFilterColumn(string $column): bool
    {
        return SchemaCache::hasColumn($this->getTable(), $column);
    }

    protected function usesSoftDeletes(): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive(static::class), true);
    }
}
