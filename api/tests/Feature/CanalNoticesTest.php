<?php

namespace Tests\Feature;

use App\Enums\CanalRole;
use App\Enums\ModelStatus;
use App\Enums\RegistrationSource;
use App\Models\Canal;
use App\Models\Event;
use App\Models\SystemLog;
use App\Models\User;
use App\Notifications\NoticeAttendanceDigest;
use App\Services\Canals\CanalMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CanalNoticesTest extends TestCase
{
    use RefreshDatabase;

    private function notice(Canal $canal, array $notice = ['rsvp' => 'attend'], array $attributes = []): Event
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
        $notice = $this->notice($canal, ['category' => 'women']);
        $this->notice($canal, attributes: ['start_at' => now()->subDays(3), 'end_at' => now()->subDays(3)]);

        $response = $this->getJson("/api/canals/{$canal->id}/notices")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $notice->id)
            ->assertJsonPath('0.category', 'women')
            ->assertJsonPath('0.rsvp', 'attend');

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

    public function test_attendance_is_refused_without_button_and_on_regular_events(): void
    {
        $canal = Canal::factory()->active()->create();
        $closed = $this->notice($canal, ['rsvp' => 'none']);
        $regular = $this->notice($canal, attributes: ['format' => Event::FORMAT_EVENT]);

        $this->postJson("/api/events/{$closed->id}/attendance", ['name' => 'Anna'])->assertUnprocessable();
        $this->postJson("/api/events/{$regular->id}/attendance", ['name' => 'Anna'])->assertNotFound();
        $this->assertDatabaseCount('event_interests', 0);
    }

    public function test_attendance_is_cancelled_only_with_its_own_token(): void
    {
        $notice = $this->notice(Canal::factory()->active()->create(), ['rsvp' => 'interest']);
        $url = "/api/events/{$notice->id}/attendance";

        $first = $this->postJson($url, ['name' => 'Anna', 'email' => 'anna@example.test'])->assertCreated();
        // Kto len pozná cudziu adresu, token nedostane.
        $this->postJson($url, ['name' => 'Iný', 'email' => 'anna@example.test'])
            ->assertCreated()->assertJsonPath('token', null)->assertJsonPath('id', null);

        $this->deleteJson("{$url}/{$first->json('id')}", ['token' => 'zly'])->assertForbidden();
        $this->deleteJson("{$url}/{$first->json('id')}")->assertForbidden();
        $this->assertDatabaseCount('event_interests', 1);

        $this->deleteJson("{$url}/{$first->json('id')}", ['token' => $first->json('token')])->assertNoContent();
        $this->assertDatabaseCount('event_interests', 0);
    }

    public function test_digest_tells_the_team_of_a_managed_canal_only_once(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $canal = Canal::factory()->active()->create(['registration_source' => RegistrationSource::SELF->value]);
        app(CanalMembership::class)->attach($canal, $owner, CanalRole::Owner);
        $notice = $this->notice($canal);

        $this->postJson("/api/events/{$notice->id}/attendance", ['name' => 'Anna'])->assertCreated();
        $this->artisan('app:notice-attendance-digest')->assertSuccessful();
        $this->artisan('app:notice-attendance-digest')->assertSuccessful();

        Notification::assertSentToTimes($owner, NoticeAttendanceDigest::class, 1);
        $mail = Notification::sent($owner, NoticeAttendanceDigest::class)->first()->toMail($owner);
        $this->assertStringContainsString('Anna', (string) $mail->render());
    }

    public function test_digest_offers_an_unmanaged_canal_takeover_only_when_enabled(): void
    {
        Notification::fake();
        $canal = Canal::factory()->active()->create([
            'registration_source' => RegistrationSource::IMPORT->value,
            'email' => 'farnost@example.test',
        ]);
        $notice = $this->notice($canal);
        $this->postJson("/api/events/{$notice->id}/attendance", ['name' => 'Anna Tajná'])->assertCreated();

        config(['canals.notice_attendance_offer' => false]);
        $this->artisan('app:notice-attendance-digest')->assertSuccessful();
        Notification::assertNothingSent();
        $this->assertDatabaseHas('event_interests', ['organizer_notified_at' => null]);

        config(['canals.notice_attendance_offer' => true]);
        $this->artisan('app:notice-attendance-digest')->assertSuccessful();

        Notification::assertSentOnDemand(NoticeAttendanceDigest::class, function (NoticeAttendanceDigest $digest, array $channels, object $notifiable) {
            $html = (string) $digest->toMail($notifiable)->render();

            return $digest->invitation !== null && $digest->total() === 1
                && str_contains($html, '/pozvanka/') && ! str_contains($html, 'Anna Tajná');
        });

        // Denník povie komu a kto — mená vidí administrátor, nie adresát.
        $log = SystemLog::query()->where('event', 'canals.attendance_digest')->sole();
        $this->assertSame('farnost@example.test', $log->recipient);
        $this->assertStringContainsString('Anna Tajná', implode(' ', $log->context));

        // Ďalší zápis v tom istom týždni už druhý e-mail nespustí.
        $this->postJson("/api/events/{$notice->id}/attendance", ['name' => 'Peter'])->assertCreated();
        $this->artisan('app:notice-attendance-digest')->assertSuccessful();
        Notification::assertSentOnDemandTimes(NoticeAttendanceDigest::class, 1);
    }
}
