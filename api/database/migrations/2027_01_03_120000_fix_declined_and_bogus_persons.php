<?php

use App\Models\Person;
use App\Models\PersonAlias;
use App\Services\Persons\PersonMerger;
use App\Services\Persons\PersonName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kontrola osôb 7. 12. 2026: mená uložené v páde z importu a „osoby“, ktoré
 * vznikli zo skratky alebo z mien svätcov. Overené podľa zmienok v podujatiach.
 * Osoby sa hľadajú podľa mena, nie ID.
 */
return new class extends Migration
{
    /** Správne meno => nesprávne podoby. */
    private const PERSONS = [
        'Jaroslav Grochola' => ['Jaroslava Grocholu', 'Jaroslava Grochola'],
        'Pavol Grach' => ['Pavol Gracha', 'Pavol Gracho'],
        'Dára Miezgová' => ['Dárou Miezgovou'],
        'Marco Frisina' => ['Marco Frisinu'],
    ];

    /** Nie sú to ľudia — skryjú sa a rozpoznávanie ich nezaloží znova. */
    private const BOGUS = ['Tf Ku', 'Florián Nepomuckého', 'Metod Kandráčovej'];

    public function up(): void
    {
        foreach (self::PERSONS as $name => $variants) {
            foreach ($variants as $variant) {
                DB::transaction(fn () => $this->unify($name, $variant));
            }
        }

        foreach (self::BOGUS as $name) {
            $person = $this->person($name);
            if ($person && ! $person->verified_at) {
                $person->forceFill(['ignored_at' => now()])->save();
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
        return Person::query()->where('normalized_name', PersonName::normalize($name))->get()
            ->first(fn (Person $person) => $person->name === $name);
    }

    public function down(): void
    {
        // Zlúčenie osôb sa nevracia.
    }
};
