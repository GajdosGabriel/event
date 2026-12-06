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

    private function web(string $text, int $aiCalls): void
    {
        $this->app->instance(BulletinSource::class, Mockery::mock(BulletinSource::class, fn ($m) => $m->shouldReceive('fromUrl')->andReturn($text)));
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

    public function test_frequency_is_estimated_from_change_history(): void
    {
        $source = $this->source();

        foreach ([0, 7, 14, 21] as $day) {
            $source->checks()->create(['checked_at' => now()->subDays(30 - $day), 'changed' => true]);
        }

        $this->assertSame(7, app(NoticeSourceChecker::class)->estimate($source));
    }
}
