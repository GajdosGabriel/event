<?php

namespace Tests\Feature\Persons;

use App\Enums\ModelStatus;
use App\Models\Event;
use App\Models\Person;
use App\Models\Subscription;
use App\Notifications\PersonFollowStarted;
use App\Notifications\PersonNewEvents;
use App\Services\Persons\PersonMerger;
use App\Support\SubmissionTicket;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestSupport\EventSetupTest;

/** Sledovanie osoby: tlačidlo, súhrn nových podujatí, zlúčenie a zmazanie osoby. */
class PersonFollowTest extends EventSetupTest
{
    private Person $person;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->person = Person::create(['first_name' => 'Jozef', 'last_name' => 'Testovací']);
        $this->link($this->publishedEvent(), now()->subMonth());
    }

    private function publishedEvent(array $attributes = []): Event
    {
        return Event::factory()->future()->create(array_merge([
            'canal_id' => $this->canalPrimary->id,
            'user_id' => $this->user->id,
            'status' => ModelStatus::Published->value,
            'published_at' => now()->subMonth(),
        ], $attributes));
    }

    private function link(Event $event, ?\DateTimeInterface $at = null, ?Person $person = null): void
    {
        DB::table('event_person')->insert([
            'event_id' => $event->id,
            'person_id' => ($person ?? $this->person)->id,
            'role' => 'speaker',
            'source' => 'manual',
            'confidence' => 100,
            'created_at' => $at ?? now()->subHour(),
            'updated_at' => $at ?? now()->subHour(),
        ]);
    }

    private function follower(string $email = 'fan@example.com', ?Person $person = null): Subscription
    {
        return Subscription::query()->forceCreate([
            'subscribable_type' => Person::class,
            'subscribable_id' => ($person ?? $this->person)->id,
            'email' => $email,
            'token' => Subscription::freshToken(),
            'locale' => 'sk',
            'confirmed_at' => now()->subDay(),
        ]);
    }

    private function follow(string $scope): TestResponse
    {
        $ticket = $this->travelTo(now()->subSeconds(5), fn () => SubmissionTicket::issue($scope));

        return $this->postJson("/api/persons/{$this->person->id}/subscription", [
            'email' => 'Fan@example.com',
            'ticket' => $ticket,
            'locale' => 'sk',
        ]);
    }

    #[Test]
    public function follows_a_person_once_and_sends_one_welcome_mail(): void
    {
        $this->follow('subscription:person:'.$this->person->id)->assertCreated();
        $this->follow('subscription:person:'.$this->person->id)->assertCreated();

        $this->assertSame(1, Subscription::query()->where('subscribable_type', Person::class)->count());
        Notification::assertSentOnDemandTimes(PersonFollowStarted::class, 1);
    }

    #[Test]
    public function ticket_of_a_canal_does_not_open_a_person_and_hidden_person_cannot_be_followed(): void
    {
        $this->follow('subscription:canal:'.$this->person->id)->assertUnprocessable();

        $this->person->update(['ignored_at' => now()]);

        $this->getJson("/api/persons/{$this->person->id}/subscription")->assertNotFound();
    }

    #[Test]
    public function digest_lists_only_events_that_appeared_after_following_and_only_once(): void
    {
        $this->follower();
        // Staré zverejnenie, osoba priradená až teraz — pre sledovateľa novinka.
        $late = $this->publishedEvent();
        $this->link($late);
        // Čerstvé priradenie sa ešte „neusadilo".
        $this->link($this->publishedEvent(), now());
        $this->link($this->publishedEvent(['status' => ModelStatus::Draft->value]));

        $this->artisan('app:person-followers-notify')->assertSuccessful();
        $this->artisan('app:person-followers-notify')->assertSuccessful();

        Notification::assertSentOnDemandTimes(PersonNewEvents::class, 1);
        Notification::assertSentOnDemand(PersonNewEvents::class, function (PersonNewEvents $notification, array $channels, AnonymousNotifiable $notifiable) use ($late) {
            $html = (string) $notification->toMail($notifiable)->render();

            return str_contains($html, '/'.$late->id.'/');
        });
        $this->assertSame(1, DB::table('event_person')->whereNotNull('followers_notified_at')->where('event_id', $late->id)->count());
    }

    #[Test]
    public function merge_moves_followers_and_delete_forgets_their_addresses(): void
    {
        $into = Person::create(['first_name' => 'Jozef', 'last_name' => 'Cieľový']);
        $moved = $this->follower();

        app(PersonMerger::class)->merge($this->person, $into);

        $this->assertSame($into->id, (int) $moved->refresh()->subscribable_id);
        $this->assertTrue($moved->isActive());

        $into->delete();

        $this->assertFalse($moved->refresh()->isActive());
    }
}
