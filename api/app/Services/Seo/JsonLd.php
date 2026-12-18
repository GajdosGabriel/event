<?php

namespace App\Services\Seo;

use App\Enums\TicketTypeKind;
use App\Models\Canal;
use App\Models\Event;
use App\Models\Municipality;
use App\Models\Person;
use App\Models\Question as QuestionModel;
use App\Models\TicketType;
use App\Models\Venue;
use App\Services\Persons\EventPersons;
use App\Support\EventDateRange;
use App\Support\EventTimeframe;
use App\Support\NationwideCoordinates;
use App\Support\OnlineVenue;
use App\Support\PublicUrl;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Skladá schema.org štruktúrované dáta pre bot-render vrstvu.
 *
 * Zámerne vracia polia, nie hotový JSON — Blade si ich zakóduje sám a testy
 * vedia tvrdenia písať nad štruktúrou namiesto nad reťazcom.
 *
 * Prečo na tom záleží: bez `Event` s `startDate`, `location` a `offers`
 * podujatie nemá ako padnúť do Google Events ani do „čo robiť v okolí".
 */
class JsonLd
{
    /**
     * @return array<string, mixed>
     */
    public function event(Event $event): array
    {
        // Po termíne sa markup mení: `offers` by inak vyhľadávaču tvrdili, že
        // lístky sú stále v predaji, a boli by to nepravdivé štruktúrované dáta
        // — presne to, za čo Google berie rich results preč. `EventScheduled`
        // ostáva, tá vypovedá o tom, že sa akcia nezrušila ani nepresunula;
        // z indexu ju po `endDate` vyradí vyhľadávač sám.
        $hasEnded = EventTimeframe::hasEnded($event);
        $isOnline = $this->isOnline($event);

        $data = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->name,
            'url' => PublicUrl::event($event),
            'description' => $this->plainText($event->body, 500),
            'startDate' => $this->iso($event->start_at),
            'endDate' => $this->iso($event->end_at),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => $isOnline
                ? 'https://schema.org/OnlineEventAttendanceMode'
                : 'https://schema.org/OfflineEventAttendanceMode',
            'image' => $this->eventImages($event),
            'location' => $isOnline ? $this->virtualLocation($event) : $this->location($event),
            'organizer' => $this->organizer($event),
            'performer' => $this->performers($event),
            'offers' => $hasEnded ? null : $this->offers($event),
        ], fn ($value) => $value !== null && $value !== []);

        return $data;
    }

    /**
     * `WebSite` pre homepage. Google podľa neho vyberá názov webu, ktorý
     * zobrazí nad výsledkom — musí byť na koreni domény a ten musí byť
     * kanonický. `SearchAction` zrkadlí to isté, čo posiela SPA.
     *
     * @return array<string, mixed>
     */
    public function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => config('app.name'),
            'url' => PublicUrl::home(),
            'inLanguage' => config('app.default_locale'),
            'publisher' => ['@id' => $this->organizationId()],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => PublicUrl::events().'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * Prevádzkovateľ portálu (nie organizátor podujatia — ten je `canal()`).
     * `logo` je zdroj pre logo pri výsledkoch a v knowledge paneli.
     *
     * @return array<string, mixed>
     */
    public function organization(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $this->organizationId(),
            'name' => config('app.name'),
            'url' => PublicUrl::home(),
            'logo' => PublicUrl::absolute('icon-512.png'),
        ];
    }

    private function organizationId(): string
    {
        return PublicUrl::home().'#organization';
    }

    /**
     * Zodpovedané otázky publika ako `FAQPage`.
     *
     * Toto je dôvod, prečo sa Q&A oplatí vystaviť na verejnom detaile a nenechať
     * ju len za QR kódom v sále. „Je vstup naozaj zadarmo?", „Môžem prísť
     * s deťmi?", „Je tam parkovanie?" — presne toto ľudia píšu do vyhľadávača
     * a Google `FAQPage` zobrazuje rozbaliteľne priamo vo výsledku. Odpovede
     * píše organizátor sám, takže obsah rastie bez našej práce.
     *
     * Nezodpovedané otázky sem nepatria: `Question` v schéme vyžaduje
     * `acceptedAnswer` a otvorená otázka bez odpovede by bola neplatný záznam.
     * Vracia null, keď zodpovedaná nie je ani jedna — prázdny `FAQPage` je
     * horší než žiadny.
     *
     * @param  Collection<int, QuestionModel>  $questions
     * @return array<string, mixed>|null
     */
    public function faqPage(Collection $questions, string $url): ?array
    {
        $entries = $questions
            ->filter(fn (QuestionModel $question) => filled($question->answer_body))
            ->values()
            ->map(fn (QuestionModel $question) => [
                '@type' => 'Question',
                'name' => $this->plainText($question->body, 300),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $this->plainText($question->answer_body, 1000),
                ],
            ])
            ->all();

        if ($entries === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'url' => $url,
            'mainEntity' => $entries,
        ];
    }

    /**
     * Výpis podujatí ako `ItemList`. Vyhľadávač z neho vyčíta, že landing
     * stránka je zoznam konkrétnych podujatí, nie ďalšia podstránka portálu.
     *
     * @param  Collection<int, Event>  $events
     * @return array<string, mixed>
     */
    public function eventList(Collection $events, string $url, string $name): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $name,
            'url' => $url,
            'numberOfItems' => $events->count(),
            'itemListElement' => $events->values()
                ->map(fn (Event $event, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'url' => PublicUrl::event($event),
                    'name' => $event->name,
                ])
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function venue(Venue $venue): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Place',
            'name' => $venue->name,
            'url' => PublicUrl::venue($venue),
            'description' => $this->plainText($venue->body, 500),
            'image' => $this->images($venue),
            'telephone' => $venue->phone ?: null,
            'address' => $this->postalAddress($venue),
            'geo' => $this->geo($venue->latitude, $venue->longitude),
            'sameAs' => $venue->website ? [$venue->website] : null,
        ], fn ($value) => $value !== null && $value !== []);
    }

    /**
     * @return array<string, mixed>
     */
    public function canal(Canal $canal): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $canal->name,
            'url' => PublicUrl::canal($canal),
            'description' => $this->plainText($canal->body, 500),
            'image' => $this->images($canal),
            'sameAs' => $canal->website ? [$canal->website] : null,
        ], fn ($value) => $value !== null && $value !== []);
    }

    /**
     * @return array<string, mixed>
     */
    public function person(Person $person, string $name): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => $name,
            'givenName' => $person->first_name,
            'familyName' => $person->last_name,
            'url' => PublicUrl::person($person),
            'description' => $person->bio ?: null,
        ], fn ($value) => $value !== null);
    }

    /**
     * Omrvinky dvíhajú CTR vo výsledkoch a dávajú crawlerovi cestu späť na
     * nadradený výpis.
     *
     * @param  array<int, array{name: string, url: string}>  $crumbs
     * @return array<string, mixed>
     */
    public function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                fn (array $crumb, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ],
                $crumbs,
                array_keys($crumbs),
            ),
        ];
    }

    /**
     * Cena je v `offers`, lebo bez nej Google Events ponuku nezobrazí. Zdroj je
     * typ lístka; keď ticketing nie je zapnutý, spadne sa na `price_amount`
     * na podujatí (importované a bezplatné podujatia).
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function offers(Event $event): ?array
    {
        $types = $event->relationLoaded('ticketTypes')
            ? $event->getRelation('ticketTypes')
            : collect();

        $offers = $types
            // Workshop je doplnok k hlavnej vstupenke, nie samostatná ponuka —
            // v `offers` by predstieral druhú cenu za to isté podujatie.
            ->filter(fn (TicketType $type) => $type->is_active && $type->kind !== TicketTypeKind::Workshop)
            ->map(fn (TicketType $type) => array_filter([
                '@type' => 'Offer',
                'name' => $type->name,
                'url' => PublicUrl::event($event),
                'price' => $this->price($type->price_amount),
                'priceCurrency' => $type->price_currency ?: $event->price_currency ?: 'EUR',
                'availability' => $this->availability($type),
                'validFrom' => $this->iso($type->sale_starts_at),
                'validThrough' => $this->iso($type->sale_ends_at),
            ], fn ($value) => $value !== null))
            ->values();

        if ($offers->isNotEmpty()) {
            return $offers->all();
        }

        if ($event->price_amount === null) {
            $isFree = $event->isReservable()
                || ($event->relationLoaded('tags') && $event->getRelation('tags')->contains('slug', 'vstup-volny'));

            if (! $isFree) {
                return null;
            }

            return [[
                '@type' => 'Offer',
                'url' => PublicUrl::event($event),
                'price' => '0.00',
                'priceCurrency' => $event->price_currency ?: 'EUR',
                'availability' => 'https://schema.org/InStock',
            ]];
        }

        return [array_filter([
            '@type' => 'Offer',
            'url' => PublicUrl::event($event),
            'price' => $this->price($event->price_amount),
            'priceCurrency' => $event->price_currency ?: 'EUR',
            'availability' => 'https://schema.org/InStock',
        ], fn ($value) => $value !== null)];
    }

    private function availability(TicketType $type): string
    {
        if (! $type->on_sale) {
            return 'https://schema.org/OutOfStock';
        }

        $remaining = $type->remaining_capacity;

        if ($remaining === null) {
            return 'https://schema.org/InStock';
        }

        return $remaining > 0
            ? 'https://schema.org/InStock'
            : 'https://schema.org/SoldOut';
    }

    /**
     * Ceny sú v DB v centoch (integer), schema.org ich chce v jednotkách meny.
     */
    private function price(?int $amount): ?string
    {
        return $amount === null ? null : number_format($amount / 100, 2, '.', '');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function location(Event $event): ?array
    {
        $venue = $event->venue;

        if ($venue) {
            $place = $this->venue($venue);
            unset($place['@context'], $place['description'], $place['image']);

            // Google Events vyžaduje `location.address` na `Place` — bez nej
            // označí celé podujatie ako neplatné.
            if (! isset($place['address'])) {
                $place['address'] = [
                    '@type' => 'PostalAddress',
                    'addressCountry' => 'SK',
                ];
            }

            return $place;
        }

        // Podujatie vlastnú adresu nemá — miesto konania drží výhradne `venue`
        // (stĺpce street/latitude na `events` neexistujú). Bez miesta ostáva
        // `location` nevyplnené; Google taký Event nezaradí do „v okolí", ale
        // vymýšľať mu súradnice by bolo horšie.
        $municipality = $event->municipality;

        if (! $municipality || (int) $municipality->id === Municipality::nationwideId()) {
            return null;
        }

        return [
            '@type' => 'Place',
            'name' => $municipality->shortname,
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $municipality->shortname,
                'addressCountry' => 'SK',
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function organizer(Event $event): ?array
    {
        $canal = $event->canal;

        if (! $canal) {
            return null;
        }

        return array_filter([
            '@type' => 'Organization',
            'name' => $canal->name,
            'url' => PublicUrl::canal($canal),
        ], fn ($value) => $value !== null);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function postalAddress(object $model): ?array
    {
        $municipality = $model->municipality ?? null;
        $locality = ($municipality && (int) $municipality->id !== Municipality::nationwideId())
            ? ($municipality->shortname ?: null)
            : null;

        $address = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $model->street ?: null,
            'postalCode' => $model->postcode ?: null,
            'addressLocality' => $locality,
            'addressCountry' => 'SK',
        ], fn ($value) => $value !== null);

        return count($address) > 2 ? $address : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function geo(mixed $latitude, mixed $longitude): ?array
    {
        // Zástupný stred Slovenska (AlwaysHasCoordinates) by vyhľadávačom
        // tvrdil polohu, ktorú nepoznáme — radšej žiadna.
        if (NationwideCoordinates::needsLookup($latitude, $longitude)
            || ! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        return [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ];
    }

    /**
     * @return array<int, string>|null
     */
    private function images(object $model): ?array
    {
        if (! $model->has_primary_image) {
            return null;
        }

        $image = $model->primary_image;

        return array_values(array_unique(array_filter([
            $image['large'] ?? null,
            $image['original'] ?? null,
        ])));
    }

    /**
     * @return array<int, string>
     */
    private function eventImages(Event $event): array
    {
        $own = $this->images($event);

        if ($own !== null && $own !== []) {
            return $own;
        }

        return [PublicUrl::eventOgImage($event)];
    }

    private function isOnline(Event $event): bool
    {
        if (OnlineVenue::matches($event->venue?->name)) {
            return true;
        }

        return $event->relationLoaded('tags')
            && $event->getRelation('tags')->contains('slug', 'online');
    }

    /**
     * @return array<string, mixed>
     */
    private function virtualLocation(Event $event): array
    {
        return [
            '@type' => 'VirtualLocation',
            'url' => $event->website ?: PublicUrl::event($event),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function performers(Event $event): ?array
    {
        $people = app(EventPersons::class)->forPublic($event);

        if ($people === []) {
            return null;
        }

        return array_map(fn (array $person) => array_filter([
            '@type' => 'Person',
            'name' => $person['display_name'] ?? $person['name'] ?? null,
            'url' => isset($person['slug']) ? PublicUrl::absolute(PublicUrl::PERSONS.'/'.$person['slug']) : null,
        ], fn ($v) => $v !== null), $people);
    }

    /**
     * ISO 8601 v lokálnej zóne podujatia (`Europe/Bratislava`) s časovým
     * posunom (`+01:00` / `+02:00`). V DB sú termíny v UTC — bez konverzie by
     * Google Events ukazoval podujatia o 1–2 hodiny skôr a celodenné akcie na
     * predchádzajúci deň.
     */
    private function iso(mixed $date): ?string
    {
        return $date instanceof CarbonInterface
            ? EventDateRange::toLocal($date)?->toAtomString()
            : null;
    }

    private function plainText(?string $html, int $limit): ?string
    {
        if ($html === null) {
            return null;
        }

        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($html)) ?? '');

        if ($text === '') {
            return null;
        }

        return mb_strimwidth($text, 0, $limit, '…');
    }
}
