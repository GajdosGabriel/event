<?php

use App\Models\Person;
use App\Models\PersonAlias;
use App\Services\Persons\PersonMerger;
use App\Services\Persons\PersonName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Zlúčenie duplicít a oprava skomolených mien osôb zistených koncom decembra 2026:
 * - 2-slovné vs. 3-slovné meno so stredným krstným/rehoľným menom,
 * - neoseknuté tvary z množného čísla párov,
 * - mužský genitív zamenený za ženské meno („Petra Böhmová“, „Petra Kožuchová“, „Petra Iľka“),
 * - skloňovaný tvar s mužským oslovením („Gabriela Vecchioneho“) a zvyšok po svätcovi.
 *
 * Osoby sa hľadajú podľa mena, nie ID; overené osoby sa nemenia.
 */
return new class extends Migration
{
    /** Správne meno => duplicitné podoby (ostanú ako aliasy). */
    private const PERSONS = [
        'Ambróz Martin Štrbák' => ['Ambróz Štrbák'],
        'Jozef Halmo' => ['Jozef Halm', 'Jozef Halma'],
        'Ladislav Marschalko' => ['Ladislav Marschalk', 'Ladislav Marschalkovec'],
        'Július Marschalko' => ['Július Marschalk', 'Július Marschalkovec'],
    ];

    /** Správne meno => skomolené/chybné podoby (neostanú ako aliasy). */
    private const FIX_WITHOUT_ALIAS = [
        'Peter Böhm' => ['Petra Böhmová'],
        'Peter Kožuch' => ['Petra Kožuchová'],
        'Peter Iľko' => ['Petra Iľka'],
        'Patrik Juríček' => ['Patrik Juríčk'],
        'Veronika Husovská' => ['Veronika Husovskíová'],
        'Jozef Rijaško' => ['Jozef Rijašk'],
        'Roman Muška' => ['Roman Mušk'],
        'Marián Muška' => ['Marián Mušk'],
        'Gabriele Vecchione' => ['Gabriela Vecchioneho'],
    ];

    /** Nezmyselné záznamy, ktoré sa skryjú. */
    private const IGNORE = [
        'Jána Nepomuckéhová',
    ];

    public function up(): void
    {
        foreach (self::PERSONS as $name => $variants) {
            foreach ($variants as $variant) {
                DB::transaction(fn () => $this->unify($name, $variant, true));
            }
        }

        foreach (self::FIX_WITHOUT_ALIAS as $name => $variants) {
            foreach ($variants as $variant) {
                DB::transaction(fn () => $this->unify($name, $variant, false));
            }
        }

        foreach (self::IGNORE as $name) {
            $person = $this->person($name);
            if ($person && ! $person->verified_at && ! $person->ignored_at) {
                $person->update(['ignored_at' => now()]);
            }
        }
    }

    private function unify(string $name, string $variant, bool $keepAlias): void
    {
        $from = $this->person($variant);
        if (! $from || $from->verified_at) {
            return;
        }

        if ($into = $this->person($name)) {
            app(PersonMerger::class)->merge($from, $into);
            if (! $keepAlias) {
                PersonAlias::query()
                    ->where('person_id', $into->id)
                    ->where('normalized_name', PersonName::normalize($variant))
                    ->delete();
            }

            return;
        }

        [$first, $last] = explode(' ', $name, 2);
        $from->update(['first_name' => $first, 'last_name' => $last]);
        if ($keepAlias) {
            PersonAlias::firstOrCreate(
                ['person_id' => $from->id, 'normalized_name' => PersonName::normalize($variant)],
                ['name' => $variant],
            );
        }
    }

    private function person(string $name): ?Person
    {
        return Person::query()->where('name', $name)->first()
            ?? Person::query()->where('normalized_name', PersonName::normalize($name))->get()
                ->first(fn (Person $person) => $person->name === $name);
    }

    public function down(): void
    {
        // Zlúčenie a oprava mien osôb sa nevracia.
    }
};
