<?php

namespace Tests\Feature;

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\NoticeSource;
use App\Models\NoticeSourceAssessment;
use App\Models\ProfileEnrichment;
use App\Models\User;
use App\Notifications\NoticeSourcePendingApproval;
use App\Services\Canals\CanalWebsitePages;
use App\Services\Notices\NoticeSourceAssessor;
use App\Services\OpenAI\ChatGPT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NoticeSourceAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function canal(string $website = 'https://farnost.example'): Canal
    {
        config(['openai.api_key' => 'test']);

        return Canal::factory()->active()->create(['website' => $website, 'identity_mode' => 'organization']);
    }

    private function home(?string $body): void
    {
        $this->app->instance(CanalWebsitePages::class, Mockery::mock(CanalWebsitePages::class, fn ($m) => $m
            ->shouldReceive('fetchPage')->andReturn($body === null ? null : ['url' => 'https://farnost.example/', 'body' => $body])
            ->shouldReceive('absolute')->andReturnUsing(fn ($base, $href) => 'https://farnost.example'.$href)));
    }

    private function page(string $text): string
    {
        return '<html><head><title>Farnosť</title></head><body><main>'.str_repeat($text.' ', 8).'</main></body></html>';
    }

    public function test_unreachable_website_is_retried_later_and_costs_nothing(): void
    {
        $canal = $this->canal();
        $this->home(null);
        $this->app->instance(ChatGPT::class, Mockery::mock(ChatGPT::class)->shouldNotReceive('extractNoticeSourceVerdict')->getMock());

        $assessment = app(NoticeSourceAssessor::class)->assess($canal);

        $this->assertSame('unreachable', $assessment->verdict);
        $this->assertTrue($assessment->next_review_at->lt(now()->addDays(8)));
        $this->assertDatabaseHas('system_logs', ['event' => 'notices.source_assessed']);
    }

    public function test_dead_website_is_inactive_without_calling_ai(): void
    {
        $canal = $this->canal();
        $this->home($this->page('Pozvánka na púť 12. 5. 2019 a koncert 3. 6. 2020 pre všetkých farníkov a hostí.'));
        $this->app->instance(ChatGPT::class, Mockery::mock(ChatGPT::class)->shouldNotReceive('extractNoticeSourceVerdict')->getMock());

        $this->assertSame('inactive', app(NoticeSourceAssessor::class)->assess($canal)->verdict);
        $this->assertSame(0, NoticeSource::query()->count());
    }

    public function test_active_website_gets_source_and_url_change_repoints_it(): void
    {
        Role::findOrCreate('super-admin');
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super-admin');

        $canal = $this->canal();
        $date = now()->addDays(20)->format('j. n. Y');
        $this->home($this->page("Pozývame na farský ples dňa $date v kultúrnom dome, vstup voľný pre všetkých."));
        $this->app->instance(ChatGPT::class, Mockery::mock(ChatGPT::class, fn ($m) => $m
            ->shouldReceive('extractNoticeSourceVerdict')->once()->andReturn(['worthwhile' => true, 'url' => 'https://farnost.example/', 'interval_days' => 14, 'reason' => 'Web má program akcií.'])));

        $assessment = app(NoticeSourceAssessor::class)->assess($canal);

        $this->assertSame('worthwhile', $assessment->verdict);
        $source = NoticeSource::query()->where('canal_id', $canal->id)->firstOrFail();
        $this->assertTrue($source->auto);
        $this->assertNull($source->approved_at);
        $this->assertSame(14, $source->estimated_interval_days);
        $this->assertSame(1, $admin->notifications()->where('type', NoticeSourcePendingApproval::class)->count());

        // Nový web: automatický zdroj sa presmeruje a sleduje od začiatku.
        $this->home($this->page("Pozývame na farský ples dňa $date v kultúrnom dome, vstup voľný pre všetkých."));
        $this->app->instance(ChatGPT::class, Mockery::mock(ChatGPT::class, fn ($m) => $m
            ->shouldReceive('extractNoticeSourceVerdict')->once()->andReturn(['worthwhile' => true, 'url' => 'https://farnost.example/', 'interval_days' => 7, 'reason' => 'Nový web.'])));
        $source->update(['content_hash' => 'abc', 'url' => 'https://stary.example/oznamy']);

        app(NoticeSourceAssessor::class)->assess($canal->fresh());

        $this->assertSame(1, NoticeSource::query()->where('canal_id', $canal->id)->count());
        $this->assertSame('https://farnost.example/', $source->fresh()->url);
        $this->assertNull($source->fresh()->content_hash);
    }

    public function test_command_assesses_new_canals_and_reassesses_after_website_change(): void
    {
        $canal = $this->canal();
        $this->home(null);

        // Kým sa profil dopĺňa, čaká sa.
        $this->artisan('app:notice-sources-assess')->assertSuccessful();
        $this->assertSame(0, NoticeSourceAssessment::query()->count());

        ProfileEnrichment::query()->create(['subject_type' => $canal->getMorphClass(), 'subject_id' => $canal->id, 'completed_at' => now()]);
        $this->artisan('app:notice-sources-assess')->assertSuccessful();
        $this->assertSame('unreachable', NoticeSourceAssessment::query()->where('canal_id', $canal->id)->value('verdict'));

        // Rovnaká adresa a posúdenie ešte platí: nič sa nerobí.
        $before = NoticeSourceAssessment::query()->value('assessed_at');
        $this->travel(1)->hours();
        $this->artisan('app:notice-sources-assess')->assertSuccessful();
        $this->assertEquals($before, NoticeSourceAssessment::query()->value('assessed_at'));

        $canal->update(['website' => 'https://novy.example']);
        $this->artisan('app:notice-sources-assess')->assertSuccessful();
        $this->assertSame(NoticeSourceAssessment::hashFor('https://novy.example'), NoticeSourceAssessment::query()->value('website_hash'));
    }

    public function test_manual_source_is_not_duplicated_and_portal_subpage_stays_within_prefix(): void
    {
        $canal = $this->canal('https://portal.example/distrikt/seniorat/zbor');
        NoticeSource::query()->create(['canal_id' => $canal->id, 'url' => 'https://portal.example/distrikt/seniorat/zbor/oznamy', 'auto' => false]);

        $date = now()->addDays(15)->format('j. n. Y');
        $body = '<html><head><title>Zbor</title></head><body>'
            .'<a href="/aktuality/pozvanky">Pozvánky celého portálu</a>'
            .'<main>'.str_repeat("Pozvánka na koncert dňa $date v chráme pre všetkých. ", 8).'</main></body></html>';

        $this->app->instance(CanalWebsitePages::class, Mockery::mock(CanalWebsitePages::class, fn ($m) => $m
            ->shouldReceive('fetchPage')->andReturn(['url' => 'https://portal.example/distrikt/seniorat/zbor', 'body' => $body])
            ->shouldReceive('absolute')->andReturnUsing(fn ($base, $href) => 'https://portal.example'.$href)));

        $this->app->instance(ChatGPT::class, Mockery::mock(ChatGPT::class, fn ($m) => $m
            ->shouldReceive('extractNoticeSourceVerdict')->once()->withArgs(function (string $name, array $pages): bool {
                // Hľadanie nesmie utiecť do /aktuality/pozvanky nadradeného portálu.
                return count($pages) === 1 && $pages[0]['url'] === 'https://portal.example/distrikt/seniorat/zbor';
            })->andReturn(['worthwhile' => true, 'url' => 'https://portal.example/distrikt/seniorat/zbor', 'interval_days' => 7, 'reason' => 'OK'])));

        app(NoticeSourceAssessor::class)->assess($canal);

        // Existujúci ručný zdroj ostáva jediný, automatický duplikát nevznikol.
        $this->assertSame(1, NoticeSource::query()->where('canal_id', $canal->id)->count());
        $this->assertFalse((bool) NoticeSource::query()->where('canal_id', $canal->id)->value('auto'));
    }

    public function test_canal_with_published_notices_is_approved_automatically_without_notification(): void
    {
        Role::findOrCreate('super-admin');
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super-admin');

        $canal = $this->canal();
        Event::query()->create([
            'canal_id' => $canal->id,
            'user_id' => $admin->id,
            'format' => Event::FORMAT_NOTICE,
            'name' => 'Už zverejnený oznam',
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHour(),
            'status' => ModelStatus::Published,
            'published_at' => now(),
        ]);

        $date = now()->addDays(20)->format('j. n. Y');
        $this->home($this->page("Pozývame na farský ples dňa $date v kultúrnom dome, vstup voľný pre všetkých."));
        $this->app->instance(ChatGPT::class, Mockery::mock(ChatGPT::class, fn ($m) => $m
            ->shouldReceive('extractNoticeSourceVerdict')->once()->andReturn(['worthwhile' => true, 'url' => 'https://farnost.example/', 'interval_days' => 14, 'reason' => 'OK'])));

        app(NoticeSourceAssessor::class)->assess($canal);

        $source = NoticeSource::query()->where('canal_id', $canal->id)->firstOrFail();
        $this->assertNotNull($source->approved_at);
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_malformed_utf8_in_page_title_and_body_is_sanitized_for_json_encoding(): void
    {
        $canal = $this->canal();
        $date = now()->addDays(15)->format('j. n. Y');
        $invalidTitle = "Farnos\xE8 \x9Eilina"; // neplatné bajty z Windows-1250
        $html = "<html><head><title>{$invalidTitle}</title></head><body><main><p>Pozývame na slávnostný vianočný koncert dňa {$date} vo farskom kostole, vstup je voľný pre všetkých veriacich aj návštevníkov mesta. Program začína o 18:00 a potrvá približne dve hodiny, podujatie pripravuje farnosť v spolupráci s miestnym zborom a mládežou. Po koncerte nasleduje malé agapé a spoločné stretnutie na farskom dvore, tešíme sa na vašu účasť.</p></main></body></html>";

        $this->home($html);
        $this->app->instance(ChatGPT::class, Mockery::mock(ChatGPT::class, fn ($m) => $m
            ->shouldReceive('extractNoticeSourceVerdict')->once()->withArgs(function (string $name, array $pages): bool {
                $encoded = json_encode($pages);

                return is_string($encoded) && $encoded !== '';
            })->andReturn(['worthwhile' => true, 'url' => 'https://farnost.example/', 'interval_days' => 14, 'reason' => 'OK'])));

        $assessment = app(NoticeSourceAssessor::class)->assess($canal);

        $this->assertNotNull($assessment);
        $this->assertSame(NoticeSourceAssessment::WORTHWHILE, $assessment->verdict);
    }

    public function test_next_review_at_accepts_europe_bratislava_dst_gap_datetime(): void
    {
        $canal = $this->canal();

        $assessment = NoticeSourceAssessment::query()->create([
            'canal_id' => $canal->id,
            'website' => $canal->website,
            'website_hash' => NoticeSourceAssessment::hashFor($canal->website),
            'verdict' => NoticeSourceAssessment::UNREACHABLE,
            'reason' => 'DST gap check',
            'attempts' => 3,
            'assessed_at' => '2026-12-28 02:10:04',
            'next_review_at' => '2027-03-28 02:10:04',
        ]);

        $this->assertSame('2027-03-28 02:10:04', $assessment->fresh()->next_review_at?->format('Y-m-d H:i:s'));
    }
}
