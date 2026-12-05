<?php

namespace Tests\Feature\Persons;

use App\Enums\ModelStatus;
use App\Models\Event;
use App\Models\Person;
use App\Models\User;
use App\Services\OpenAI\ChatGPT;
use App\Services\Persons\PersonAiExtractor;
use App\Services\Persons\PersonDetector;
use App\Services\Persons\PersonName;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestSupport\EventSetupTest;

class PersonDetectionTest extends EventSetupTest
{
    private function person(string $name, array $attributes = []): Person
    {
        [$first, $last] = explode(' ', $name, 2);

        return Person::create($attributes + ['first_name' => $first, 'last_name' => $last]);
    }

    private function event(array $attributes = []): Event
    {
        return Event::factory()->future()->create($attributes + [
            'canal_id' => $this->futureEvent->canal_id,
            'venue_id' => $this->futureEvent->venue_id,
            'status' => ModelStatus::Published->value,
            'name' => 'Stretnutie',
            'body' => '<p>Pozývame vás.</p>',
            'meta' => null,
        ]);
    }

    /** @param list<array{0: string, 1: string}> $persons meno a popis tak, ako ich ukladá import */
    private function meta(array $persons): array
    {
        return ['ai_detector' => ['event_payload' => ['persons' => array_map(
            fn (array $p) => ['meno' => $p[0], 'description' => $p[1]], $persons,
        )]]];
    }

    /** @return array<string, string> meno => rola */
    private function detect(Event $event): array
    {
        app(PersonDetector::class)->detect($event, true);

        return $event->persons()->get()->mapWithKeys(fn (Person $p) => [$p->name => $p->pivot->role])->sortKeys()->all();
    }

    #[Test]
    public function names_are_parsed_without_titles_and_non_persons_are_rejected(): void
    {
        $name = PersonName::parse('Mons. prof. ThDr. Jozef Haľko, PhD.');
        $this->assertSame('Jozef Haľko', $name->full());
        $this->assertNull(PersonName::parse('s Petrom Novákom')->prefix);
        $this->assertSame('o.', PersonName::parse('o. Marián Kuffa')->prefix);

        foreach (['sv. Ján Bosco', 'Ján Pavol II.', 'Lev XIV', 'Spoločenstvo Marana', 'Steinerovci', 'Peter', 'páter Zahoránsky SJ'] as $raw) {
            $this->assertNull(PersonName::parse($raw), $raw);
        }
    }

    #[Test]
    public function declined_name_is_stored_in_base_form(): void
    {
        $event = $this->event(['meta' => $this->meta([['Petrom Novákom', 'prednáša']]), 'body' => '<p>Večer s Petrom Novákom.</p>']);

        $this->assertSame(['Peter Novák' => 'speaker'], $this->detect($event));
    }

    #[Test]
    public function known_person_is_found_in_any_case_but_not_a_namesake(): void
    {
        $this->person('Peter Rusnák');
        $this->person('Pavol Hudák');

        $event = $this->event(['name' => 'Duchovná obnova s Petrom Rusnákom', 'body' => '<p>Prednáša aj brat Pavla Hudáka.</p>']);
        $this->assertSame(['Pavol Hudák', 'Peter Rusnák'], array_keys($this->detect($event)));

        // „Petra Rusnáková" je žena, nie genitív Petra Rusnáka; „Huda" nie je Hudák.
        $other = $this->event(['name' => 'Koncert: Petra Rusnáková a Pavol Huda']);
        $this->assertNotContains('Peter Rusnák', array_keys($this->detect($other)));
        $this->assertNotContains('Pavol Hudák', array_keys($this->detect($other)));
    }

    #[Test]
    public function couple_is_listed_as_two_persons(): void
    {
        $this->assertSame(
            ['Jana Steinerová' => 'participant', 'Peter Steiner' => 'participant'],
            $this->detect($this->event(['name' => 'Večer pre manželov: Peter a Jana Steinerovci'])),
        );
        $this->assertSame(
            ['Michal Kováč', 'Ľubica Kováčová'],
            collect(array_keys($this->detect($this->event(['name' => 'Svedectvo – Michal a Ľubica Kováč']))))->sort(SORT_STRING)->values()->all(),
        );
        // Známy pár sa nájde aj z „manželia Steinerovci".
        $this->assertCount(2, $this->detect($this->event(['name' => 'Hosťami budú manželia Steinerovci'])));
        // Neznámy pár bez krstných mien nevytvorí vymyslenú osobu.
        $this->assertSame([], $this->detect($this->event(['name' => 'Hosťami budú manželia Vrabcovci'])));
    }

    #[Test]
    public function photographers_contacts_saints_and_mentioned_people_are_excluded(): void
    {
        $event = $this->event([
            'body' => '<p>Anna Fotená, Karol Kontaktný, Ján Spomínaný, Mária Celebrujúca, Jozef Celebrant.</p>',
            'meta' => $this->meta([
                ['Anna Fotená', 'autorka fotografií'],
                ['Karol Kontaktný', 'kontakt na prihlásenie'],
                ['Ján Spomínaný', 'spomenutý v súvisiacom podujatí, celebrant'],
                ['Jozef Celebrant', 'hlavný celebrant'],
            ]),
        ]);

        $this->assertSame(['Jozef Celebrant' => 'celebrant'], $this->detect($event));
    }

    #[Test]
    public function list_of_other_events_in_imported_text_is_ignored(): void
    {
        $this->person('Jozef Haľko');

        $event = $this->event(['body' => '<p>Dnešný program.</p><h3>Ďalšie podujatia</h3><p>Celebruje Jozef Haľko</p>']);

        $this->assertSame([], $this->detect($event));
    }

    #[Test]
    public function manual_changes_and_hidden_persons_survive_detection(): void
    {
        $removed = $this->person('Jozef Haľko');
        $manual = $this->person('Anna Ručná');
        $this->person('Ivan Skrytý', ['ignored_at' => now()]);
        $event = $this->event(['name' => 'Celebruje Jozef Haľko, hosť Ivan Skrytý']);
        $this->detect($event);

        $this->postJson("/api/dashboard/events/{$event->id}/persons", ['person_id' => $manual->id, 'role' => 'guest'])->assertOk();
        $this->deleteJson("/api/dashboard/events/{$event->id}/persons/{$removed->id}")->assertOk();

        $this->assertSame(['Anna Ručná' => 'guest'], $this->detect($event->fresh()));
    }

    #[Test]
    public function manually_typed_declined_name_is_saved_in_base_form(): void
    {
        $this->postJson("/api/dashboard/events/{$this->futureEvent->id}/persons", ['name' => 's Petrom Novákom', 'role' => 'speaker'])
            ->assertOk()->assertJsonPath('data.0.display_name', 'Peter Novák');
    }

    #[Test]
    public function public_api_shows_only_acting_persons_with_enough_confidence(): void
    {
        $event = $this->event([
            'body' => '<p>Stretneme sa. Jozef Mrkvička. Oto Hruška.</p>',
            'meta' => $this->meta([['Jozef Mrkvička', 'celebrant'], ['Oto Hruška', 'organizátor']]),
        ]);
        $this->detect($event);

        $this->getJson("/api/events/{$event->id}")->assertOk()
            ->assertJsonCount(1, 'persons')
            ->assertJsonPath('persons.0.name', 'Jozef Mrkvička')
            ->assertJsonPath('persons.0.role', 'celebrant');

        $this->getJson('/api/persons/jozef-mrkvicka')->assertOk()
            ->assertJsonPath('data.upcoming.0.id', $event->id)
            ->assertJsonPath('data.indexable', false);
        $this->getJson('/api/persons')->assertOk()->assertJsonPath('total', 0);

        Person::where('slug', 'jozef-mrkvicka')->update(['verified_at' => now()]);
        $this->getJson('/api/persons')->assertOk()->assertJsonPath('total', 1);
        $this->getJson("/api/canals/{$event->canal_id}/persons")->assertStatus($event->canal->status === ModelStatus::Published ? 200 : 404);
        $this->get('/api/prerender?path=osoby/jozef-mrkvicka')->assertOk()->assertSee('Jozef Mrkvička');
    }

    #[Test]
    public function canal_lists_everyone_its_events_mention_even_once(): void
    {
        $this->futureEvent->canal->update(['status' => ModelStatus::Published->value]);
        $event = $this->event([
            'meta' => $this->meta([['Jozef Mrkvička', 'celebrant'], ['Oto Hruška', 'organizátor']]),
            'body' => '<p>Jozef Mrkvička. Oto Hruška.</p>',
        ]);
        $this->detect($event);

        $this->getJson("/api/canals/{$event->canal_id}/persons")->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Jozef Mrkvička')
            ->assertJsonPath('data.0.events_count', 1)
            ->assertJsonPath('data.0.upcoming_count', 1);

        Person::where('slug', 'jozef-mrkvicka')->update(['ignored_at' => now()]);
        $this->getJson("/api/canals/{$event->canal_id}/persons")->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function organizer_cannot_touch_persons_of_a_foreign_event(): void
    {
        $this->getJson("/api/dashboard/events/{$this->cudziEvent->id}/persons")->assertForbidden();
        $this->getJson('/api/admin/persons')->assertForbidden();
    }

    #[Test]
    public function admin_can_rename_and_merge_persons(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $this->actingAs($admin, 'sanctum');

        $main = $this->person('Pavol Konzbul');
        $duplicate = $this->person('Pavel Konzbul');
        $event = $this->event(['name' => 'Celebruje Pavel Konzbul']);
        $this->detect($event);

        $this->getJson('/api/admin/persons/duplicates')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/admin/persons/{$duplicate->id}/merge", ['target_id' => $main->id])->assertOk();

        // Zlúčené meno ostáva ako iná podoba, takže sa nezaloží znova.
        $this->assertSame(['Pavol Konzbul' => 'celebrant'], $this->detect($event->fresh()));
        $this->assertSame(1, Person::count());

        $this->putJson("/api/admin/persons/{$main->id}", ['bio' => 'Biskup.', 'verified' => true])
            ->assertOk()->assertJsonPath('data.verified', true);
    }

    #[Test]
    public function ai_reads_upcoming_event_without_persons_only_once(): void
    {
        config(['openai.api_key' => 'test', 'persons.ai.images' => 0]);
        $event = $this->event(['name' => 'Večer chvál']);
        $this->detect($event);

        $this->mock(ChatGPT::class)->shouldReceive('extractPersons')->once()->andReturn([
            ['name' => 'Mária Spevavá', 'role' => 'performer', 'role_label' => 'spev', 'certain' => true],
            ['name' => 'Ján Neistý', 'role' => 'guest', 'role_label' => null, 'certain' => false],
        ]);
        $ai = app(PersonAiExtractor::class);
        $this->assertTrue($ai->candidates()->whereKey($event->id)->exists());
        $this->assertSame(2, $ai->extract($event));
        $this->assertFalse($ai->candidates()->whereKey($event->id)->exists());

        $this->getJson("/api/events/{$event->id}")->assertJsonCount(1, 'persons')->assertJsonPath('persons.0.name', 'Mária Spevavá');
        // Prepočet pravidlami závery AI nezmaže.
        $this->assertCount(2, $this->detect($event->fresh()));
    }

    #[Test]
    public function command_checks_events_and_removes_persons_left_without_any(): void
    {
        $this->person('Nikto Nikde');
        $event = $this->event(['name' => 'Celebruje Jozef Haľko']);

        $this->artisan('app:persons-detect', ['--no-ai' => true, '--limit' => 0, '--time-budget' => 0])->assertSuccessful();

        $this->assertNotNull(DB::table('events')->where('id', $event->id)->value('persons_checked_at'));
        $this->assertSame(['Jozef Haľko'], Person::pluck('name')->all());
    }
}
