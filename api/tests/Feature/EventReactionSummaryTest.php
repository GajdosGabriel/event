<?php

namespace Tests\Feature;

use App\Enums\CanalRole;
use App\Enums\ModelStatus;
use App\Enums\RegistrationSource;
use App\Models\Canal;
use App\Models\Event;
use App\Models\EventInterest;
use App\Models\SystemLog;
use App\Models\User;
use App\Notifications\EventReactionSummary;
use App\Services\Canals\CanalMembership;
use App\Services\Tickets\EventSignup;
use App\Support\EventTimeframe;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EventReactionSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function canal(string $source, string $email = 'farnost@example.test'): Canal
    {
        return Canal::factory()->active()->create([
            'registration_source' => $source,
            'email' => $email,
        ]);
    }

    private function notice(Canal $canal, int $minutesAgo = 5, ?string $reaction = 'Anna Tajná'): Event
    {
        $event = Event::factory()->create([
            'canal_id' => $canal->id,
            'user_id' => User::factory()->create()->id,
            'format' => Event::FORMAT_NOTICE,
            'status' => ModelStatus::Published->value,
            'published_at' => now()->subDays(5),
            'start_at' => now()->subMinutes($minutesAgo),
            'end_at' => now()->subMinutes($minutesAgo)->addHour(),
            'registration_deadline_at' => null,
            'meta' => ['notice' => ['rsvp' => 'attend']],
        ]);

        if ($reaction !== null) {
            EventInterest::query()->create(['event_id' => $event->id, 'name' => $reaction]);
        }

        return $event;
    }

    public function test_nothing_is_sent_or_marked_while_disabled(): void
    {
        Notification::fake();
        config(['canals.reaction_summary' => false]);
        $event = $this->notice($this->canal(RegistrationSource::IMPORT->value));

        $this->artisan('app:event-reaction-summary')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertNull($event->fresh()->reaction_summary_at);
    }

    public function test_unmanaged_canal_gets_one_summary_with_counts_and_the_log_has_names(): void
    {
        Notification::fake();
        config(['canals.reaction_summary' => true]);
        $canal = $this->canal(RegistrationSource::IMPORT->value);
        $event = $this->notice($canal);
        $silent = $this->notice($canal, reaction: null);
        $upcoming = $this->notice($canal, minutesAgo: -60);
        $old = $this->notice($canal, minutesAgo: 60 * 24 * 3);

        $this->artisan('app:event-reaction-summary')->assertSuccessful();
        $this->artisan('app:event-reaction-summary')->assertSuccessful();

        Notification::assertSentOnDemandTimes(EventReactionSummary::class, 1);
        Notification::assertSentOnDemand(EventReactionSummary::class, function (EventReactionSummary $summary, array $channels, object $notifiable) {
            $html = (string) $summary->toMail($notifiable)->render();

            return count($summary->rows) === 1 && $summary->total() === 1
                && str_contains($html, '/pozvanka/') && ! str_contains($html, 'Anna Tajná');
        });
        $this->assertNotNull($event->fresh()->reaction_summary_at);
        $this->assertNull($silent->fresh()->reaction_summary_at);
        $this->assertNull($upcoming->fresh()->reaction_summary_at);
        // Staré akcie sa nedoháňajú.
        $this->assertNull($old->fresh()->reaction_summary_at);
        $this->assertDatabaseHas('event_interests', ['event_id' => $upcoming->id, 'organizer_notified_at' => null]);
        $this->assertDatabaseMissing('event_interests', ['event_id' => $event->id, 'organizer_notified_at' => null]);

        $log = SystemLog::query()->where('event', 'canals.reaction_summary')->sole();
        $this->assertSame('farnost@example.test', $log->recipient);
        $this->assertStringContainsString('Anna Tajná', implode(' ', $log->context));
    }

    public function test_regular_event_with_a_registration_is_summarised_only_where_there_is_a_contact(): void
    {
        Notification::fake();
        config(['canals.reaction_summary' => true]);
        $this->seed(RolesAndPermissionsSeeder::class);

        $events = collect(['farnost@example.test', null])->map(function (?string $contact) {
            $canal = Canal::factory()->create(['registration_source' => RegistrationSource::IMPORT->value, 'email' => null]);
            $event = Event::factory()->future()->create([
                'canal_id' => $canal->id,
                'user_id' => User::factory()->create()->id,
                'status' => ModelStatus::Published->value,
                'published_at' => now()->subDay(),
                'registration_deadline_at' => null,
                'start_at' => now()->addDays(3),
                'end_at' => now()->addDays(3)->addHour(),
                'price_amount' => null,
                'email' => $contact,
            ]);
            app(EventSignup::class)->signup($event, User::factory()->create());

            return $event->fresh();
        });

        $this->travelTo($events->last()->start_at->copy()->addMinutes(5));
        $this->artisan('app:event-reaction-summary')->assertSuccessful();

        Notification::assertSentOnDemandTimes(EventReactionSummary::class, 1);
        Notification::assertSentOnDemand(EventReactionSummary::class, fn (EventReactionSummary $s) => $s->total() === 1
            && $s->rows[0]['event_id'] === $events[0]->id);
    }

    public function test_registration_closes_at_the_deadline_or_start_and_all_day_in_the_morning(): void
    {
        $at = fn (array $attributes) => EventTimeframe::registrationClosesAt(new Event($attributes))->toDateTimeString();

        $this->assertSame('2026-12-11 17:00:00', $at(['start_at' => '2026-12-11 17:00:00', 'end_at' => '2026-12-11 19:00:00']));
        $this->assertSame('2026-12-09 12:00:00', $at(['start_at' => '2026-12-11 17:00:00', 'registration_deadline_at' => '2026-12-09 12:00:00']));
        // Celý deň v Bratislave (UTC+1): sumár o 9:00 miestneho času.
        $this->assertSame('2026-12-11 08:00:00', $at(['start_at' => '2026-12-10 23:00:00', 'end_at' => '2026-12-11 22:59:00']));
    }

    public function test_team_of_a_managed_canal_gets_the_summary_with_names(): void
    {
        Notification::fake();
        config(['canals.reaction_summary' => true]);
        $owner = User::factory()->create();
        $canal = $this->canal(RegistrationSource::SELF->value);
        app(CanalMembership::class)->attach($canal, $owner, CanalRole::Owner);
        $this->notice($canal);
        $this->notice($canal, reaction: null);

        $this->artisan('app:event-reaction-summary')->assertSuccessful();
        $this->artisan('app:event-reaction-summary')->assertSuccessful();

        Notification::assertSentToTimes($owner, EventReactionSummary::class, 1);
        Notification::assertSentTo($owner, EventReactionSummary::class, function (EventReactionSummary $summary) use ($owner) {
            $html = (string) $summary->toMail($owner)->render();

            return count($summary->rows) === 1 && str_contains($html, 'Anna Tajná')
                && str_contains($html, '/attendees') && ! str_contains($html, '/pozvanka/');
        });
    }
}
