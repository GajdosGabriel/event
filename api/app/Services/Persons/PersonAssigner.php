<?php

namespace App\Services\Persons;

use App\Enums\PersonRole;
use App\Models\Event;
use App\Models\Person;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Ručné zásahy do osôb podujatia. Majú prednosť pred rozpoznávaním navždy. */
class PersonAssigner
{
    public function __construct(
        private readonly PersonRegistry $registry,
        private readonly NameInflector $inflector = new NameInflector,
    ) {}

    /** Existujúca osoba podľa mena (aj v páde), inak nová. */
    public function findOrCreate(string $raw): Person
    {
        $name = PersonName::parse($raw);
        if ($name === null || $name->isInitial()) {
            throw ValidationException::withMessages(['name' => __('persons.name_invalid')]);
        }

        $id = $this->registry->resolve($name, false);
        if ($id !== null) {
            return Person::findOrFail($id);
        }

        // Meno skopírované z vety („s Petrom Novákom") sa uloží v základnom tvare.
        $base = $this->inflector->nominative($name->first, $name->last);
        if ($base !== null) {
            $name = new PersonName($base[0], $base[1], $name->prefix, $name->suffix);
        }

        $person = Person::create([
            'first_name' => $name->first,
            'last_name' => $name->last,
            'prefix' => $name->prefix,
            'suffix' => $name->suffix,
        ]);
        $this->registry->forget();

        return $person;
    }

    public function assign(Event $event, Person $person, PersonRole $role, ?string $label = null): void
    {
        if ($person->ignored_at !== null) {
            throw ValidationException::withMessages(['name' => __('persons.ignored')]);
        }

        $this->write($event->id, $person->id, [
            'role' => $role->value,
            'role_label' => $label,
            'source' => 'manual',
            'confidence' => 100,
            'removed_at' => null,
        ]);
    }

    /** Väzba ostane ako záznam „sem nepatrí", aby ju rozpoznávanie nevrátilo. */
    public function remove(Event $event, Person $person): void
    {
        DB::table('event_person')->where('event_id', $event->id)->where('person_id', $person->id)
            ->update(['removed_at' => now(), 'updated_at' => now()]);
    }

    private function write(int $eventId, int $personId, array $values): void
    {
        $key = ['event_id' => $eventId, 'person_id' => $personId];
        if (DB::table('event_person')->where($key)->exists()) {
            DB::table('event_person')->where($key)->update($values + ['updated_at' => now()]);
        } else {
            DB::table('event_person')->insert($key + $values + ['created_at' => now(), 'updated_at' => now()]);
        }
    }
}
