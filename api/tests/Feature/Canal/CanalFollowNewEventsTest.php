<?php

namespace Tests\Feature\Canal;

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\User;
use App\Services\Canals\CanalFollowing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanalFollowNewEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_follower_sees_the_number_of_new_events_until_opening_the_canal(): void
    {
        $canal = Canal::factory()->active()->create();
        $user = User::factory()->create();
        app(CanalFollowing::class)->followSilently($canal, $user->email);

        $publish = fn (array $attributes = []) => Event::factory()->create($attributes + [
            'canal_id' => $canal->id,
            'status' => ModelStatus::Published->value,
            'published_at' => now(),
            'start_at' => now()->addWeek(),
            'end_at' => now()->addWeek()->addHour(),
        ]);

        $publish(['published_at' => now()->subDay()]);
        $this->travel(1)->minutes();
        $publish();
        $publish();
        $publish(['status' => ModelStatus::Draft->value]);
        $publish(['start_at' => now()->subWeek(), 'end_at' => now()->subWeek()->addHour()]);

        $this->actingAs($user)->getJson('/api/me/subscriptions')
            ->assertOk()
            ->assertJsonPath('data.0.new_events', 2);

        $this->travel(1)->minutes();
        $this->postJson("/api/me/canals/{$canal->id}/seen")->assertOk();
        $this->getJson('/api/me/subscriptions')->assertJsonPath('data.0.new_events', 0);
    }
}
