<?php

namespace Tests\Feature;

use App\Models\Canal;
use App\Models\NoticeSource;
use App\Services\Notices\BulletinAnalyzer;
use App\Services\Notices\BulletinSource;
use App\Services\Notices\NoticeSourceChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class NoticeSourceCheckTest extends TestCase
{
    use RefreshDatabase;

    private function source(): NoticeSource
    {
        return NoticeSource::query()->create([
            'canal_id' => Canal::factory()->active()->create()->id,
            'url' => 'https://farnost.example/oznamy',
        ]);
    }

    private function web(string $text, int $aiCalls, array $documents = []): void
    {
        $this->app->instance(BulletinSource::class, Mockery::mock(BulletinSource::class, fn ($m) => $m->shouldReceive('snapshot')->andReturn(['text' => $text, 'main' => $text, 'documents' => $documents])));
        $this->app->instance(BulletinAnalyzer::class, Mockery::mock(BulletinAnalyzer::class, fn ($m) => $m
            ->shouldReceive('analyzeText')->times($aiCalls)->andReturn(['title' => 't', 'items' => []])));
    }

    public function test_first_check_only_stores_baseline_and_change_calls_ai(): void
    {
        $source = $this->source();

        $this->web('Oznamy A', 0);
        $this->artisan('app:notice-sources-check')->assertSuccessful();
        $source->refresh();
        $this->assertNotNull($source->content_hash);
        $this->assertNull($source->last_changed_at);

        // Rovnaký text: nič sa nemení, AI sa nevolá.
        NoticeSource::query()->update(['last_checked_at' => now()->subDay()]);
        $this->artisan('app:notice-sources-check')->assertSuccessful();
        $this->assertNull($source->fresh()->last_changed_at);

        $this->web('Oznamy B', 1);
        NoticeSource::query()->update(['last_checked_at' => now()->subDay()]);
        $this->artisan('app:notice-sources-check')->assertSuccessful();
        $this->assertNotNull($source->fresh()->last_changed_at);
        $this->assertSame(3, $source->checks()->count());
        $this->assertSame(1, $source->checks()->where('changed', true)->count());
    }

    public function test_new_document_is_noticed_without_calling_ai(): void
    {
        $source = $this->source();

        $this->web('Oznamy', 0, ['/oznamy-1.pdf']);
        $this->artisan('app:notice-sources-check')->assertSuccessful();
        $this->assertNull($source->fresh()->new_document_url);

        $this->web('Oznamy', 0, ['/oznamy-1.pdf', '/oznamy-2.pdf']);
        NoticeSource::query()->update(['last_checked_at' => now()->subDay()]);
        $this->artisan('app:notice-sources-check')->assertSuccessful();

        $this->assertSame('https://farnost.example/oznamy-2.pdf', $source->fresh()->new_document_url);
        $this->assertNotNull($source->fresh()->last_changed_at);
    }

    public function test_only_document_links_are_collected(): void
    {
        $html = '<a href="/b.pdf#s=2">B</a> <a class="x" href=\'a.docx?v=1\'>A</a> <a href="/kontakt">K</a> <a href="/foto.jpg">F</a>';

        $this->assertSame(['/b.pdf', 'a.docx?v=1'], app(BulletinSource::class)->documentLinks($html));
    }

    public function test_menu_and_footer_are_left_out_of_fingerprint(): void
    {
        $notice = str_repeat('Farský ples bude v sobotu. ', 10);
        $html = '<body class="has-sidebar"><header>Meniny má Ján</header><nav>Úvod</nav>'
            ."<article><header>Oznamy</header><p>{$notice}</p></article>"
            .'<div class="widget-area">Najnovšie</div><footer>Počítadlo 5</footer></body>';

        $main = app(BulletinSource::class)->mainText($html);

        $this->assertStringContainsString('Farský ples', $main);
        $this->assertStringContainsString('Oznamy', $main);

        foreach (['Meniny', 'Úvod', 'Najnovšie', 'Počítadlo'] as $noise) {
            $this->assertStringNotContainsString($noise, $main);
        }
    }

    public function test_daily_lines_do_not_change_fingerprint(): void
    {
        $notice = str_repeat('Farský ples bude v sobotu. ', 10);
        $page = fn (string $daily) => "<body><main><p>{$daily}</p><p>{$notice}</p><p>Dnes sa koná sv. omša o 18.00.</p></main></body>";

        $source = app(BulletinSource::class);
        $monday = $source->mainText($page('Dnes je pondelok, 7. december 2026'));
        $tuesday = $source->mainText($page('Dnes je utorok, 8. december 2026'));

        $this->assertSame($monday, $tuesday);
        $this->assertStringContainsString('Dnes sa koná sv. omša', $monday);
        $this->assertStringNotContainsString('Dnes je', $monday);
        $this->assertSame(
            $source->mainText($page('Meniny má Izabela, zajtra Radúz')),
            $source->mainText($page('Meniny má Radúz, zajtra Alina')),
        );
    }

    public function test_frequency_is_estimated_from_change_history(): void
    {
        $source = $this->source();

        foreach ([0, 7, 14, 21] as $day) {
            $source->checks()->create(['checked_at' => now()->subDays(30 - $day), 'changed' => true]);
        }

        $this->assertSame(7, app(NoticeSourceChecker::class)->estimate($source));
    }
}
