<?php

use App\Models\Person;
use App\Models\PersonAlias;
use App\Services\Persons\PersonMerger;
use App\Services\Persons\PersonName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Zlúčenie zostávajúcich duplicít osôb zistených po kontrole 12. 12. 2026
 * (preklep v krstnom mene, domáce podoby a skrátené meno).
 * Osoby sa hľadajú podľa mena, nie ID.
 */
return new class extends Migration
{
    /** Správne meno => duplicitné podoby (ostanú ako aliasy). */
    private const PERSONS = [
        'Bernardo Ibarra' => ['Bernard Ibarra'],
        'Jaroslava Pytelová' => ['Jarka Pytelová'],
        'Martina Lovasová' => ['Maťka Lovasová'],
        'Marián Čaučík' => ['Maroš Čaučík'],
        'Ján Chryzostom Korec' => ['Chrysostom Korec'],
    ];

    public function up(): void
    {
        foreach (self::PERSONS as $name => $variants) {
            foreach ($variants as $variant) {
                DB::transaction(fn () => $this->unify($name, $variant));
            }
        }
    }

    private function unify(string $name, string $variant): void
    {
        $from = $this->person($variant);
        if (! $from || $from->verified_at) {
            return;
        }

        if ($into = $this->person($name)) {
            app(PersonMerger::class)->merge($from, $into);

            return;
        }

        [$first, $last] = explode(' ', $name, 2);
        $from->update(['first_name' => $first, 'last_name' => $last]);
        PersonAlias::firstOrCreate(
            ['person_id' => $from->id, 'normalized_name' => PersonName::normalize($variant)],
            ['name' => $variant],
        );
    }

    private function person(string $name): ?Person
    {
        return Person::query()->where('name', $name)->first()
            ?? Person::query()->where('normalized_name', PersonName::normalize($name))->get()
                ->first(fn (Person $person) => $person->name === $name);
    }

    public function down(): void
    {
        // Zlúčenie osôb sa nevracia.
    }
};
