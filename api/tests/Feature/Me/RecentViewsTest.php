<?php

namespace Tests\Feature\Me;

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecentViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_recent_views(): void
    {
        $this->getJson('/api/me/recent-views')->assertUnauthorized();
    }

    public function test_viewing_upcoming_event_records_event_and_canal_and_allows_quick_follow(): void
    {
        $user = User::factory()->create();
        $canal = Canal::factory()->active()->create(['name' => 'Testovaci zbor']);
        $event = Event::factory()->create([
            'canal_id' => $canal->id,
            'name' => 'Koncert v nedelu',
            'status' => ModelStatus::Published->value,
            'published_at' => now()->subDay(),
            'start_at' => now()->addDays(3),
            'end_at' => now()->addDays(3)->addHours(2),
        ]);

        $this->actingAs($user)
            ->getJson("/api/events/{$event->id}", ['User-Agent' => 'Mozilla/5.0'])
            ->assertOk();

        $this->actingAs($user)
            ->getJson('/api/me/recent-views')
            ->assertOk()
            ->assertJsonCount(1, 'events')
            ->assertJsonPath('events.0.id', $event->id)
            ->assertJsonPath('events.0.canal.id', $canal->id)
            ->assertJsonPath('events.0.canal.following', false)
            ->assertJsonCount(1, 'canals')
            ->assertJsonPath('canals.0.id', $canal->id)
            ->assertJsonPath('canals.0.following', false);

        $this->actingAs($user)
            ->postJson("/api/me/canals/{$canal->id}/follow")
            ->assertOk()
            ->assertJsonPath('following', true);

        $this->actingAs($user)
            ->getJson('/api/me/recent-views')
            ->assertOk()
            ->assertJsonPath('events.0.canal.following', true)
            ->assertJsonPath('canals.0.following', true);

        $this->actingAs($user)
            ->deleteJson("/api/me/recent-views/event/{$event->id}")
            ->assertOk();

        $this->actingAs($user)
            ->getJson('/api/me/recent-views')
            ->assertOk()
            ->assertJsonCount(0, 'events')
            ->assertJsonCount(1, 'canals');
    }

    public function test_expired_events_are_not_recorded_or_returned_and_prune_cleans_them(): void
    {
        $user = User::factory()->create();
        $canal = Canal::factory()->active()->create();
        $expired = Event::factory()->create([
            'canal_id' => $canal->id,
            'status' => ModelStatus::Published->value,
            'published_at' => now()->subDays(10),
            'start_at' => now()->subDays(2),
            'end_at' => now()->subDays(2)->addHour(),
        ]);

        $this->actingAs($user)
            ->getJson("/api/events/{$expired->id}", ['User-Agent' => 'Mozilla/5.0'])
            ->assertOk();

        $this->actingAs($user)
            ->getJson('/api/me/recent-views')
            ->assertOk()
            ->assertJsonCount(0, 'events')
            ->assertJsonCount(1, 'canals');

        // Simulujeme akciu, ktorá v čase zobrazenia platila, no medzitým expirovala.
        DB::table('user_recent_views')->insert([
            'user_id' => $user->id,
            'viewable_type' => 'event',
            'viewable_id' => $expired->id,
            'viewed_at' => now()->subDays(3),
        ]);

        $this->actingAs($user)
            ->getJson('/api/me/recent-views')
            ->assertOk()
            ->assertJsonCount(0, 'events');

        $this->artisan('app:recent-views-prune')->assertSuccessful();

        $this->assertDatabaseMissing('user_recent_views', [
            'user_id' => $user->id,
            'viewable_type' => 'event',
            'viewable_id' => $expired->id,
        ]);
        $this->assertDatabaseHas('user_recent_views', [
            'user_id' => $user->id,
            'viewable_type' => 'canal',
            'viewable_id' => $canal->id,
        ]);
    }
}
