<?php

namespace Tests\Feature\Seo;

use App\Enums\ModelStatus;
use App\Models\Event;
use App\Models\User;
use App\Support\EventDateRange;
use App\Support\PublicUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Bot-render vrstva. Zmyslom testov je jediné tvrdenie: crawler musí dostať
 * názov, obrázok a JSON-LD **v HTML odpovedi**, nie až po spustení JS.
 */
class PrerenderTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();

        $this->event = Event::factory()->future()->create([
            'name' => 'Koncert v katedrále',
            'body' => '<p>Vianočný koncert s <script>alert(1)</script> orchestrom.</p>',
            'status' => ModelStatus::Published->value,
            'published_at' => now()->subMonth(),
            'user_id' => $user->id,
        ]);
    }

    private function prerender(string $path)
    {
        return $this->get('/api/prerender?path='.urlencode($path));
    }

    #[Test]
    public function event_detail_renders_open_graph_tags_in_html(): void
    {
        $response = $this->prerender(PublicUrl::eventPath($this->event));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $response->assertSee('<meta property="og:title" content="Koncert v katedrále">', false);
        $response->assertSee('<meta property="og:type" content="article">', false);
        $response->assertSee('<title>Koncert v katedrále | '.config('app.name').'</title>', false);
    }

    #[Test]
    public function event_without_photo_gets_generated_link_preview_image(): void
    {
        $response = $this->prerender(PublicUrl::eventPath($this->event));

        $response->assertOk();
        $response->assertSee('<meta property="og:image" content="'.PublicUrl::eventOgImage($this->event).'">', false);
    }

    #[Test]
    public function event_detail_renders_json_ld_event(): void
    {
        $response = $this->prerender(PublicUrl::eventPath($this->event));

        $response->assertOk();
        $response->assertSee('application/ld+json', false);

        $schema = $this->firstJsonLd($response->getContent());

        $this->assertSame('Event', $schema['@type']);
        $this->assertSame('Koncert v katedrále', $schema['name']);
        $this->assertSame(EventDateRange::toLocal($this->event->start_at)->toAtomString(), $schema['startDate']);
        $this->assertSame(PublicUrl::event($this->event), $schema['url']);
    }

    /**
     * Kanonická adresa je vždy slugová, aj keď crawler doraziť môže na starú
     * číselnú — inak by sa v indexe usadili dve adresy toho istého podujatia.
     */
    #[Test]
    public function legacy_numeric_path_renders_with_canonical_slug_url(): void
    {
        $response = $this->prerender('/events/'.$this->event->id);

        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="'.PublicUrl::event($this->event).'">', false);
    }

    #[Test]
    public function unpublished_event_is_not_rendered(): void
    {
        $this->event->update(['status' => ModelStatus::Draft->value]);

        $this->prerender(PublicUrl::eventPath($this->event))->assertNotFound();
    }

    #[Test]
    public function for_organizers_page_is_rendered_for_crawlers(): void
    {
        $this->prerender('/pre-organizatorov/')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.PublicUrl::forOrganizers().'">', false)
            ->assertSee(__('seo.organizers.heading'))
            ->assertSee(__('seo.organizers.features')[0]);
    }

    #[Test]
    public function unknown_path_returns_not_found(): void
    {
        $this->prerender('/nieco-co-neexistuje')->assertNotFound();
    }

    /**
     * Desať minút po skončení preklopí podujatie `app:events-archive-finished`
     * na `archived`. Verejný detail ho v SPA ukazuje ďalej — a crawler musí
     * dostať to isté, inak sa každý zdieľaný odkaz deň po akcii zmení na 404
     * a Google stránku vyhodí z indexu.
     */
    #[Test]
    public function finished_archived_event_is_still_rendered_for_crawlers(): void
    {
        $past = Event::factory()->past()->create([
            'name' => 'Minuloročný festival',
            'status' => ModelStatus::Archived->value,
            'published_at' => now()->subYear(),
        ]);

        $response = $this->prerender(PublicUrl::eventPath($past));

        $response->assertOk();
        $response->assertSee('Minuloročný festival', false);
        $response->assertSee('<link rel="canonical" href="'.PublicUrl::event($past).'">', false);
    }

    /** Návštevník z vyhľadávača musí hneď vidieť, že akcia už bola. */
    #[Test]
    public function finished_event_says_it_has_ended(): void
    {
        $past = Event::factory()->past()->create([
            'status' => ModelStatus::Archived->value,
            'published_at' => now()->subYear(),
        ]);

        $this->prerender(PublicUrl::eventPath($past))
            ->assertOk()
            ->assertSee(__('seo.page.ended'), false);
    }

    /**
     * Lístky na akciu, ktorá už bola, nie sú v predaji. `offers` po termíne
     * v markupe znamená nepravdivé štruktúrované dáta.
     */
    #[Test]
    public function finished_event_drops_offers_from_json_ld(): void
    {
        $past = Event::factory()->past()->create([
            'status' => ModelStatus::Archived->value,
            'published_at' => now()->subYear(),
        ]);

        $schema = $this->firstJsonLd($this->prerender(PublicUrl::eventPath($past))->getContent());

        $this->assertSame('Event', $schema['@type']);
        $this->assertArrayNotHasKey('offers', $schema);
    }

    #[Test]
    public function archive_landing_page_lists_finished_events(): void
    {
        $past = Event::factory()->past()->create([
            'name' => 'Archívne podujatie',
            'status' => ModelStatus::Archived->value,
            'published_at' => now()->subYear(),
        ]);

        $response = $this->prerender('/'.PublicUrl::archivePath());

        $response->assertOk();
        $response->assertSee('Archívne podujatie', false);
        $response->assertSee(PublicUrl::event($past), false);
        // Nadchádzajúce do archívu nepatria — inak by to bol len druhý výpis
        // toho istého a Google by riešil, ktorý z nich indexovať.
        $response->assertDontSee(PublicUrl::event($this->event), false);
    }

    /**
     * `body` sa ukladá bez sanitizácie, takže prerender ho musí prečistiť sám —
     * je to jediná verejná HTML odpoveď, ktorú aplikácia vracia.
     */
    #[Test]
    public function event_body_is_sanitised_before_rendering(): void
    {
        $response = $this->prerender(PublicUrl::eventPath($this->event));

        $response->assertOk();
        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee('orchestrom', false);
    }

    #[Test]
    public function event_list_renders_item_list_schema(): void
    {
        $response = $this->prerender('/'.PublicUrl::eventsPath());

        $response->assertOk();

        $schema = $this->firstJsonLd($response->getContent());

        $this->assertSame('ItemList', $schema['@type']);
        $this->assertGreaterThan(0, $schema['numberOfItems']);
    }

    /**
     * Koreň domény je kanonický sám na sebe a nesie `WebSite` — podľa neho
     * Google vyberá názov webu nad výsledkom.
     */
    #[Test]
    public function homepage_is_self_canonical_with_website_schema(): void
    {
        $response = $this->prerender('/');

        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="'.PublicUrl::home().'">', false);
        $response->assertSee('<title>Podujatia a vstupenky na Slovensku | '.config('app.name').'</title>', false);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $matches);
        $schemas = collect($matches[1])->map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR));

        $website = $schemas->firstWhere('@type', 'WebSite');
        $organization = $schemas->firstWhere('@type', 'Organization');

        $this->assertSame(config('app.name'), $website['name']);
        $this->assertSame(PublicUrl::home(), $website['url']);
        $this->assertSame($organization['@id'], $website['publisher']['@id']);
        $this->assertSame(PublicUrl::absolute('icon-512.png'), $organization['logo']);
        $this->assertNotNull($schemas->firstWhere('@type', 'ItemList'));
    }

    #[Test]
    public function weekend_landing_page_renders(): void
    {
        $response = $this->prerender('/'.PublicUrl::thisWeekendPath());

        $response->assertOk();
        $response->assertSee('Podujatia tento víkend', false);
    }

    #[Test]
    public function rendered_language_ignores_the_crawler_accept_language(): void
    {
        // Jedna adresa = jeden jazyk v indexe. Navyše je odpoveď cachovaná len
        // podľa cesty, takže by prvý crawler určil jazyk aj pre všetkých ďalších.
        $response = $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')
            ->prerender('/'.PublicUrl::thisWeekendPath());

        $response->assertOk();
        $response->assertSee('Podujatia tento víkend', false);
        $response->assertDontSee('Veranstaltungen an diesem Wochenende', false);
    }

    /**
     * @return array<string, mixed>
     */
    private function firstJsonLd(string $html): array
    {
        $this->assertSame(
            1,
            preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches),
            'Odpoveď neobsahuje JSON-LD.',
        );

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
