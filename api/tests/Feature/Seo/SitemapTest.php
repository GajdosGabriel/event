<?php

namespace Tests\Feature\Seo;

use App\Enums\ModelStatus;
use App\Models\Event;
use App\Models\User;
use App\Support\PublicUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private Event $published;

    private Event $draft;

    private Event $past;

    protected function setUp(): void
    {
        parent::setUp();

        // Mapa je cachovaná na 6 hodín — bez vyčistenia by testy videli výsledok
        // predchádzajúceho behu.
        Cache::forget('sitemap.xml');
        Cache::forget('sitemap-main.xml');
        Cache::forget('sitemap-archive.xml');

        $user = User::factory()->create();

        $this->published = Event::factory()->future()->create([
            'status' => ModelStatus::Published->value,
            'published_at' => now()->subMonth(),
            'user_id' => $user->id,
        ]);

        $this->draft = Event::factory()->future()->create([
            'status' => ModelStatus::Draft->value,
            'published_at' => null,
            'user_id' => $user->id,
        ]);

        $this->past = Event::factory()->past()->create([
            'status' => ModelStatus::Published->value,
            'published_at' => now()->subMonths(6),
            'user_id' => $user->id,
        ]);
    }

    #[Test]
    public function sitemap_is_served_from_the_site_root_too(): void
    {
        // Search Console mapu na `/api/sitemap.xml` neprijme, musí byť na
        // koreni hostu. Apache tam prepisuje front controller, ale Laravel
        // smeruje podľa pôvodného REQUEST_URI, ktorý sa prepisom nemení —
        // bez tejto routy vracal koreň 404.
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8');
    }

    #[Test]
    public function sitemap_lists_the_for_organizers_page(): void
    {
        $this->get('/api/sitemap-main.xml')->assertOk()->assertSee('<loc>'.PublicUrl::forOrganizers().'</loc>', false);
    }

    #[Test]
    public function sitemap_is_valid_xml_index(): void
    {
        $response = $this->get('/api/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');

        $xml = simplexml_load_string($response->getContent());

        $this->assertNotFalse($xml, 'Sitemap index nie je validné XML.');
        $this->assertSame('sitemapindex', $xml->getName());
        $response->assertSee('/sitemap-main.xml</loc>', false);
        $response->assertSee('/sitemap-archive.xml</loc>', false);
    }

    #[Test]
    public function sitemap_main_and_archive_are_valid_urlsets(): void
    {
        foreach (['/sitemap-main.xml', '/sitemap-archive.xml'] as $path) {
            $response = $this->get($path);
            $response->assertOk();
            $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');

            $xml = simplexml_load_string($response->getContent());
            $this->assertNotFalse($xml, "$path nie je validné XML.");
            $this->assertSame('urlset', $xml->getName());
        }
    }

    #[Test]
    public function sitemap_contains_published_upcoming_event(): void
    {
        $this->get('/api/sitemap-main.xml')
            ->assertOk()
            ->assertSee(PublicUrl::event($this->published), false);
    }

    #[Test]
    public function sitemap_omits_drafts(): void
    {
        $this->get('/api/sitemap-main.xml')
            ->assertOk()
            ->assertDontSee(PublicUrl::event($this->draft), false);

        $this->get('/api/sitemap-archive.xml')
            ->assertOk()
            ->assertDontSee(PublicUrl::event($this->draft), false);
    }

    /**
     * Skončené podujatia v mape ostávajú zámerne: ich detail vracia 200 (viď
     * ModelStatus::publiclyReadableValues()) a vedú naň odkazy z e-mailov,
     * zo sociálnych sietí aj z cudzích webov. Sú v oddelenom súbore
     * `sitemap-archive.xml`, aby hlavná mapa ostala malá a rýchla.
     */
    #[Test]
    public function sitemap_contains_finished_events_with_low_priority(): void
    {
        $response = $this->get('/api/sitemap-archive.xml');

        $response->assertOk();
        $response->assertSee(PublicUrl::event($this->past), false);

        $this->assertMatchesRegularExpression(
            '#<loc>'.preg_quote(PublicUrl::event($this->past), '#').'</loc>.*?<priority>0\.3</priority>#s',
            (string) $response->getContent(),
        );
    }

    #[Test]
    public function sitemap_contains_archive_landing_page(): void
    {
        $this->get('/api/sitemap-main.xml')
            ->assertOk()
            ->assertSee(PublicUrl::archive(), false);
    }

    #[Test]
    public function sitemap_contains_landing_pages(): void
    {
        $this->get('/api/sitemap-main.xml')
            ->assertOk()
            ->assertSee('<loc>'.PublicUrl::home().'</loc>', false)
            ->assertSee(PublicUrl::events(), false)
            ->assertSee(PublicUrl::thisWeekend(), false);
    }
}
