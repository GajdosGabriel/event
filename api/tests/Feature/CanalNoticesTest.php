<?php

namespace Tests\Feature;

use App\Enums\ModelStatus;
use App\Models\Canal;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CanalNoticesTest extends TestCase
{
    use RefreshDatabase;

    private function notice(Canal $canal, array $notice = ['signup' => true], array $attributes = []): Event
    {
        return Event::factory()->create(array_merge([
            'canal_id' => $canal->id,
            'user_id' => User::factory()->create()->id,
            'format' => Event::FORMAT_NOTICE,
            'status' => ModelStatus::Published->value,
            'published_at' => now(),
            'start_at' => now()->addDays(3),
            'end_at' => now()->addDays(3)->addHour(),
            'meta' => ['notice' => $notice, 'raw_text' => 'tajné'],
        ], $attributes));
    }

    public function test_notices_are_listed_only_in_the_canal_programme(): void
    {
        Notification::fake();
        $canal = Canal::factory()->active()->create();
        $notice = $this->notice($canal, ['signup' => true, 'category' => 'women']);
        $this->notice($canal, attributes: ['start_at' => now()->subDays(3), 'end_at' => now()->subDays(3)]);

        $response = $this->getJson("/api/canals/{$canal->id}/notices")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $notice->id)
            ->assertJsonPath('0.category', 'women')
            ->assertJsonPath('0.signup', true);

        $this->assertStringNotContainsString('tajné', $response->getContent());
        $this->getJson("/api/canals/{$canal->id}/events")->assertOk()->assertJsonCount(0);
        $this->getJson('/api/events')->assertOk()->assertJsonCount(0, 'data');
        $this->assertFalse($notice->fresh()->isReservable());
        Notification::assertNothingSent();
    }

    public function test_attendance_needs_only_a_name_and_is_not_duplicated(): void
    {
        Notification::fake();
        $notice = $this->notice(Canal::factory()->active()->create());

        $this->postJson("/api/events/{$notice->id}/attendance", [])->assertUnprocessable();
        $this->postJson("/api/events/{$notice->id}/attendance", ['name' => 'Anna'])->assertCreated();
        $this->postJson("/api/events/{$notice->id}/attendance", ['name' => 'Anna'])->assertCreated();

        $this->assertDatabaseCount('event_interests', 1);
        $this->assertDatabaseHas('event_interests', ['event_id' => $notice->id, 'name' => 'Anna', 'email' => null]);
        Notification::assertNothingSent();
    }

    public function test_attendance_is_refused_without_signup_and_on_regular_events(): void
    {
        $canal = Canal::factory()->active()->create();
        $closed = $this->notice($canal, ['signup' => false]);
        $regular = $this->notice($canal, attributes: ['format' => Event::FORMAT_EVENT]);

        $this->postJson("/api/events/{$closed->id}/attendance", ['name' => 'Anna'])->assertUnprocessable();
        $this->postJson("/api/events/{$regular->id}/attendance", ['name' => 'Anna'])->assertNotFound();
        $this->assertDatabaseCount('event_interests', 0);
    }
}
