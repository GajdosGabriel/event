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

    private function notice(Canal $canal, int $daysAgo = 2, ?string $reaction = 'Anna Tajná'): Event
    {
        $event = Event::factory()->create([
            'canal_id' => $canal->id,
            'user_id' => User::factory()->create()->id,
            'format' => Event::FORMAT_NOTICE,
            'status' => ModelStatus::Published->value,
            'published_at' => now()->subDays($daysAgo + 5),
            'start_at' => now()->subDays($daysAgo),
            'end_at' => now()->subDays($daysAgo)->addHour(),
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
        $upcoming = $this->notice($canal, daysAgo: -3);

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

        $this->travelTo($events->map(fn (Event $e) => $e->end_at ?? $e->start_at)->max()->copy()->addDays(2));
        $this->artisan('app:event-reaction-summary')->assertSuccessful();

        Notification::assertSentOnDemandTimes(EventReactionSummary::class, 1);
        Notification::assertSentOnDemand(EventReactionSummary::class, fn (EventReactionSummary $s) => $s->total() === 1
            && $s->rows[0]['event_id'] === $events[0]->id);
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
