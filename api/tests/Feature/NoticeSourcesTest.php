<?php

namespace Tests\Feature;

use App\Models\Canal;
use App\Models\Event;
use App\Models\NoticeSource;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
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
}
