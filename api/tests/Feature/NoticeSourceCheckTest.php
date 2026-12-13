<?php

namespace Tests\Feature;

use App\Models\Canal;
use App\Models\Event;
use App\Models\NoticeSource;
use App\Models\NoticeSourceAssessment;
use App\Models\User;
use App\Services\Notices\BulletinAnalyzer;
use App\Services\Notices\BulletinSource;
use App\Services\Notices\NoticeSourceChecker;
use App\Services\Posters\PosterExtractionException;
use App\Services\Posters\PosterTextExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NoticeSourceCheckTest extends TestCase
{
    use RefreshDatabase;

    private function source(): NoticeSource
    {
        return NoticeSource::query()->create([
            'canal_id' => Canal::factory()->active()->create()->id,
            'url' => 'https://farnost.example/oznamy',
            'approved_at' => now(),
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

    public function test_new_unreadable_document_is_noticed_without_calling_ai(): void
    {
        $source = $this->source();

        $this->web('Oznamy', 0, ['/oznamy-1.xlsx']);
        $this->artisan('app:notice-sources-check')->assertSuccessful();
        $this->assertNull($source->fresh()->new_document_url);

        $this->web('Oznamy', 0, ['/oznamy-1.xlsx', '/oznamy-2.xlsx']);
        NoticeSource::query()->update(['last_checked_at' => now()->subDay()]);
        $this->artisan('app:notice-sources-check')->assertSuccessful();

        $this->assertSame('https://farnost.example/oznamy-2.xlsx', $source->fresh()->new_document_url);
        $this->assertNotNull($source->fresh()->last_changed_at);
    }

    public function test_only_document_links_are_collected(): void
    {
        $html = '<main><a href="/b.pdf#s=2">B</a> <a class="x" href=\'a.docx?v=1\'>A</a> <a href="/kontakt">K</a> <a href="/foto.jpg">F</a></main>'
            .'<footer><a href="/footer/gdpr.pdf">GDPR</a></footer>';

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

        // Šum (AI volaná, ale nenašla žiadne akcie) sa do odhadu frekvencie nezapočíta.
        foreach ([22, 23, 24] as $day) {
            $source->checks()->create(['checked_at' => now()->subDays(30 - $day), 'changed' => true, 'ai_called' => true, 'found' => 0]);
        }

        $this->assertSame(7, app(NoticeSourceChecker::class)->estimate($source));
    }

    public function test_new_pdf_attachment_is_read_and_its_items_are_published(): void
    {
        User::factory()->create();
        $source = $this->source();
        $item = ['name' => 'Púť', 'date' => now()->addDays(10)->toDateString(), 'time' => '10:00', 'warnings' => [], 'existing_id' => null];

        $this->app->instance(BulletinSource::class, Mockery::mock(BulletinSource::class, fn ($m) => $m
            ->shouldReceive('snapshot')->andReturn(['text' => 'Oznamy', 'main' => 'Oznamy', 'documents' => ['/program.pdf']])));
        // Prvé načítanie prečíta existujúcu prílohu — môže niesť aktuálny program.
        $this->app->instance(BulletinAnalyzer::class, Mockery::mock(BulletinAnalyzer::class, fn ($m) => $m
            ->shouldReceive('analyzeText')->once()->andReturn(['title' => 'Starý', 'items' => []])));
        $this->artisan('app:notice-sources-check')->assertSuccessful();
        $this->assertNull($source->fresh()->new_document_url);

        $this->app->instance(BulletinSource::class, Mockery::mock(BulletinSource::class, fn ($m) => $m
            ->shouldReceive('snapshot')->andReturn(['text' => 'Oznamy', 'main' => 'Oznamy', 'documents' => ['/program.pdf', '/novy.pdf']])));
        $this->app->instance(BulletinAnalyzer::class, Mockery::mock(BulletinAnalyzer::class, fn ($m) => $m
            ->shouldReceive('analyzeText')->once()->andReturn(['title' => 'Program', 'items' => [$item]])));
        NoticeSource::query()->update(['last_checked_at' => now()->subDay()]);
        $this->artisan('app:notice-sources-check')->assertSuccessful();

        $source->refresh();
        $this->assertSame('https://farnost.example/novy.pdf', $source->new_document_url);
        $this->assertNull($source->draft);
        $this->assertNotNull($source->published_at);
        $this->assertTrue(Event::query()->notices()->where('canal_id', $source->canal_id)->where('name', 'Púť')->exists());
        $this->assertDatabaseHas('system_logs', ['event' => 'notices.source_changed']);
    }

    public function test_repeated_failures_mark_the_assessment_stale(): void
    {
        $source = $this->source();
        $assessment = NoticeSourceAssessment::query()->create([
            'canal_id' => $source->canal_id, 'website' => 'https://farnost.example', 'website_hash' => 'x', 'verdict' => 'worthwhile',
            'assessed_at' => now()->subMonth(), 'next_review_at' => now()->addMonths(5),
        ]);

        $this->app->instance(BulletinSource::class, Mockery::mock(BulletinSource::class, fn ($m) => $m
            ->shouldReceive('snapshot')->andThrow(new PosterExtractionException('Nedostupné'))));

        for ($i = 0; $i < 5; $i++) {
            NoticeSource::query()->update(['last_checked_at' => now()->subDays(10)]);
            $this->artisan('app:notice-sources-check')->assertSuccessful();
        }

        $this->assertTrue($assessment->fresh()->next_review_at->lte(now()));
    }

    public function test_odt_attachment_is_converted_to_text(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'odt').'.odt';
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString('content.xml', '<office:text><text:h>Program</text:h><text:p>Púť 12. 5. 2027 o 10:00</text:p></office:text>');
        $zip->close();

        $extraction = app(PosterTextExtractor::class)
            ->fromUploadedFile(new UploadedFile($path, 'program.odt', null, null, true));
        @unlink($path);

        $this->assertStringContainsString("Program\nPúť 12. 5. 2027 o 10:00", $extraction->text);
    }

    public function test_changed_page_auto_publishes_notices_without_duplicating(): void
    {
        Role::findOrCreate('super-admin');
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super-admin');

        $source = $this->source();
        $item = ['name' => 'Adventný koncert', 'date' => now()->addDays(5)->toDateString(), 'time' => '18:00', 'warnings' => [], 'existing_id' => null];

        // Východisko.
        $this->app->instance(BulletinSource::class, Mockery::mock(BulletinSource::class, fn ($m) => $m
            ->shouldReceive('snapshot')->andReturn(['text' => 'Oznamy 1', 'main' => 'Oznamy 1', 'documents' => []])));
        $this->app->instance(BulletinAnalyzer::class, Mockery::mock(BulletinAnalyzer::class));
        $this->artisan('app:notice-sources-check')->assertSuccessful();
        $this->assertSame(0, Event::query()->notices()->count());

        // Zmena → oznam sa automaticky zverejní bez čakania na schválenie.
        $this->app->instance(BulletinSource::class, Mockery::mock(BulletinSource::class, fn ($m) => $m
            ->shouldReceive('snapshot')->andReturn(['text' => 'Oznamy 2', 'main' => 'Oznamy 2', 'documents' => []])));
        $this->app->instance(BulletinAnalyzer::class, Mockery::mock(BulletinAnalyzer::class, fn ($m) => $m
            ->shouldReceive('analyzeText')->once()->andReturn(['title' => 'Oznamy', 'items' => [$item]])));
        NoticeSource::query()->update(['last_checked_at' => now()->subDay()]);
        $this->artisan('app:notice-sources-check')->assertSuccessful();

        $source->refresh();
        $this->assertNull($source->draft);
        $this->assertNotNull($source->published_at);
        $this->assertSame(1, Event::query()->notices()->where('canal_id', $source->canal_id)->count());
        $this->assertSame(0, $admin->notifications()->count());

        // Ďalšia zmena na stránke s tou istou položkou → oznam sa neduplikuje.
        $this->app->instance(BulletinSource::class, Mockery::mock(BulletinSource::class, fn ($m) => $m
            ->shouldReceive('snapshot')->andReturn(['text' => 'Oznamy 3', 'main' => 'Oznamy 3', 'documents' => []])));
        $this->app->instance(BulletinAnalyzer::class, Mockery::mock(BulletinAnalyzer::class, fn ($m) => $m
            ->shouldReceive('analyzeText')->once()->andReturn(['title' => 'Oznamy', 'items' => [$item]])));
        NoticeSource::query()->update(['last_checked_at' => now()->subDay()]);
        $this->artisan('app:notice-sources-check')->assertSuccessful();

        $this->assertSame(1, Event::query()->notices()->where('canal_id', $source->canal_id)->count());
    }

    public function test_quiet_website_backs_off_check_interval(): void
    {
        $source = $this->source();

        foreach (range(14, 1) as $daysAgo) {
            $source->checks()->create(['checked_at' => now()->subDays($daysAgo), 'changed' => false]);
        }

        $this->assertSame(14, app(NoticeSourceChecker::class)->estimate($source));
    }

    public function test_unapproved_source_is_skipped_until_approved(): void
    {
        $source = NoticeSource::query()->create([
            'canal_id' => Canal::factory()->active()->create()->id,
            'url' => 'https://farnost.example/oznamy',
            'auto' => true,
            'approved_at' => null,
        ]);

        $this->web('Oznamy', 0);
        $this->artisan('app:notice-sources-check')->assertSuccessful();
        $this->assertNull($source->fresh()->last_checked_at);

        $source->update(['approved_at' => now()]);
        $this->artisan('app:notice-sources-check')->assertSuccessful();
        $this->assertNotNull($source->fresh()->last_checked_at);
    }
}
