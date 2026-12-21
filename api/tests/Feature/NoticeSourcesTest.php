<?php

namespace Tests\Feature;

use App\Models\Canal;
use App\Models\Event;
use App\Models\NoticeSource;
use App\Models\NoticeSourceAssessment;
use App\Models\User;
use App\Services\Notices\BulletinAnalyzer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class NoticeSourcesTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsSuperAdmin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super-admin');
        Sanctum::actingAs($user);

        return $user;
    }

    private function item(array $attributes = []): array
    {
        return array_merge([
            'name' => 'Ples farnosti', 'date' => now()->addDays(10)->toDateString(), 'time' => '19:00', 'end_date' => null,
            'note' => null, 'place' => null, 'category' => 'other', 'rsvp' => 'attend',
        ], $attributes);
    }

    public function test_only_super_admin_manages_sources(): void
    {
        $this->getJson('/api/admin/notice-sources')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/admin/notice-sources')->assertForbidden();
    }

    public function test_source_can_be_added_changed_and_removed(): void
    {
        $this->actingAsSuperAdmin();
        $canal = Canal::factory()->active()->create();

        $id = $this->postJson('/api/admin/notice-sources', ['canal_id' => $canal->id, 'url' => 'https://farnost.example/oznamy'])
            ->assertCreated()->json('data.id');
        $this->postJson('/api/admin/notice-sources', ['canal_id' => $canal->id, 'url' => 'https://farnost.example/oznamy'])
            ->assertUnprocessable();

        $this->putJson("/api/admin/notice-sources/{$id}", ['url' => 'https://farnost.example/program', 'note' => 'nový'])
            ->assertNoContent();
        $this->getJson('/api/admin/notice-sources')->assertOk()
            ->assertJsonPath('data.0.canal.id', $canal->id)
            ->assertJsonPath('data.0.url', 'https://farnost.example/program')
            ->assertJsonPath('data.0.pending', 0);

        $this->deleteJson("/api/admin/notice-sources/{$id}")->assertNoContent();
        $this->assertDatabaseCount('notice_sources', 0);
        $this->assertNotNull($canal->fresh());
    }

    public function test_draft_is_published_only_after_approval(): void
    {
        Notification::fake();
        $this->actingAsSuperAdmin();
        $canal = Canal::factory()->active()->create();
        $source = NoticeSource::query()->create([
            'canal_id' => $canal->id,
            'url' => 'https://farnost.example/oznamy',
            'draft' => ['title' => 'farnost.example', 'items' => [$this->item(), $this->item([
                'name' => 'Včerajšia akcia', 'date' => now()->subDays(2)->toDateString(),
            ])]],
        ]);

        $this->getJson("/api/admin/notice-sources/{$source->id}")->assertOk()
            ->assertJsonPath('items.0.warnings.0', 'past')
            ->assertJsonPath('items.1.name', 'Ples farnosti');
        $this->assertSame(0, Event::query()->notices()->count());

        $this->postJson("/api/admin/canals/{$canal->id}/bulletin/publish", [
            'notice_source_id' => $source->id,
            'source_url' => $source->url,
            'items' => [$this->item()],
        ])->assertOk()->assertJsonPath('created', 1);

        $this->assertNull($source->fresh()->draft);
        $this->assertNotNull($source->fresh()->published_at);
        $this->getJson('/api/admin/notice-sources')->assertJsonPath('data.0.upcomingNotices', 1);
    }

    public function test_manual_load_publishes_future_items_automatically(): void
    {
        $this->actingAsSuperAdmin();
        $canal = Canal::factory()->active()->create();
        $source = NoticeSource::query()->create([
            'canal_id' => $canal->id,
            'url' => 'https://farnost.example/oznamy',
        ]);

        $this->app->instance(BulletinAnalyzer::class, Mockery::mock(BulletinAnalyzer::class, fn ($m) => $m
            ->shouldReceive('analyzeUrl')->once()->andReturn([
                'title' => 'Farské oznamy',
                'items' => [
                    array_merge($this->item(), ['warnings' => [], 'existing_id' => null]),
                    array_merge($this->item(['name' => 'Minulá akcia']), ['warnings' => ['past'], 'existing_id' => null]),
                ],
            ])));

        $this->postJson("/api/admin/notice-sources/{$source->id}/load")
            ->assertOk()
            ->assertJsonPath('found', 1);

        $this->assertNull($source->fresh()->draft);
        $this->assertNotNull($source->fresh()->published_at);
        $this->assertSame(1, Event::query()->notices()->where('canal_id', $canal->id)->count());
    }

    public function test_manual_source_is_approved_immediately_and_auto_source_can_be_approved_or_rejected(): void
    {
        $this->actingAsSuperAdmin();
        $canal = Canal::factory()->active()->create();

        $manualId = $this->postJson('/api/admin/notice-sources', ['canal_id' => $canal->id, 'url' => 'https://farnost.example/oznamy'])
            ->assertCreated()->json('data.id');
        $this->assertNotNull(NoticeSource::query()->findOrFail($manualId)->approved_at);

        $pendingCanal = Canal::factory()->active()->create();
        $pending = NoticeSource::query()->create([
            'canal_id' => $pendingCanal->id,
            'url' => 'https://novy.example/oznamy',
            'auto' => true,
            'approved_at' => null,
        ]);

        $this->postJson("/api/admin/notice-sources/{$pending->id}/approve")->assertNoContent();
        $this->assertNotNull($pending->fresh()->approved_at);

        $rejectedCanal = Canal::factory()->active()->create(['website' => 'https://nechceny.example']);
        $assessment = NoticeSourceAssessment::query()->create([
            'canal_id' => $rejectedCanal->id,
            'website' => 'https://nechceny.example',
            'website_hash' => NoticeSourceAssessment::hashFor('https://nechceny.example'),
            'verdict' => NoticeSourceAssessment::WORTHWHILE,
            'source_url' => 'https://nechceny.example/oznamy',
            'reason' => 'OK',
            'assessed_at' => now(),
            'next_review_at' => now()->addDays(180),
        ]);
        $rejected = NoticeSource::query()->create([
            'canal_id' => $rejectedCanal->id,
            'url' => 'https://nechceny.example/oznamy',
            'auto' => true,
            'approved_at' => null,
        ]);

        $this->deleteJson("/api/admin/notice-sources/{$rejected->id}")->assertNoContent();
        $this->assertSame(NoticeSourceAssessment::NOT_WORTHWHILE, $assessment->fresh()->verdict);
        $this->assertTrue($assessment->fresh()->next_review_at->gt(now()->addYear()));
    }

    public function test_source_can_be_paused_and_assessments_and_notices_can_be_listed(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $canal = Canal::factory()->active()->create(['name' => 'Farnosť Test', 'website' => 'https://farnost-test.example']);

        $source = NoticeSource::query()->create([
            'canal_id' => $canal->id,
            'url' => 'https://farnost-test.example/oznamy',
            'auto' => true,
            'approved_at' => null,
        ]);

        $this->postJson("/api/admin/notice-sources/{$source->id}/pause")->assertNoContent();
        $this->assertNotNull($source->fresh()->paused_at);
        $this->assertNull($source->fresh()->approved_at);

        $this->getJson('/api/admin/notice-sources')->assertOk()
            ->assertJsonPath('data.0.id', $source->id)
            ->assertJsonPath('data.0.approvedAt', null);
        $this->assertNotNull($this->getJson('/api/admin/notice-sources')->json('data.0.pausedAt'));

        $this->postJson("/api/admin/notice-sources/{$source->id}/approve")->assertNoContent();
        $this->assertNotNull($source->fresh()->approved_at);
        $this->assertNull($source->fresh()->paused_at);

        NoticeSourceAssessment::query()->create([
            'canal_id' => $canal->id,
            'website' => 'https://farnost-test.example',
            'website_hash' => NoticeSourceAssessment::hashFor('https://farnost-test.example'),
            'verdict' => NoticeSourceAssessment::NOT_WORTHWHILE,
            'reason' => 'Iba kontakty.',
            'assessed_at' => now(),
            'next_review_at' => now()->addDays(90),
        ]);

        $this->getJson('/api/admin/notice-sources/assessments?verdict=not_worthwhile')
            ->assertOk()
            ->assertJsonPath('counts.not_worthwhile', 1)
            ->assertJsonPath('data.0.canal.id', $canal->id)
            ->assertJsonPath('data.0.hasSource', true);
    }

    public function test_sources_are_ordered_newest_first(): void
    {
        $this->actingAsSuperAdmin();
        $alpha = Canal::factory()->active()->create(['name' => 'Alfa Organizácia']);
        $zeta = Canal::factory()->active()->create(['name' => 'Zeta Organizácia']);

        $older = NoticeSource::query()->create([
            'canal_id' => $alpha->id,
            'url' => 'https://alfa.example/oznamy',
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);
        $newer = NoticeSource::query()->create([
            'canal_id' => $zeta->id,
            'url' => 'https://zeta.example/oznamy',
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);

        $this->getJson('/api/admin/notice-sources')
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }
}
