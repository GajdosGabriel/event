<?php

use App\Models\Person;
use App\Models\PersonAlias;
use App\Services\Persons\PersonMerger;
use App\Services\Persons\PersonName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Jeden človek založený viackrát (kontrola 5. 12. 2026): skloňované meno z
 * článku („Cyril Vašila", „Henrichom Grejták", „Peter Marettoví"), preklep
 * („Nicola Giracoli") alebo domáca a cudzia podoba („Katka Koščová"). Dvojice
 * sú overené podľa zmienok v podujatiach.
 *
 * Osoby vznikajú rozpoznávaním v každom prostredí zvlášť, preto sa hľadajú
 * podľa mena, nie ID. Nesprávna podoba ostane ako iná podoba mena aj tam, kde
 * ešte nevznikla, takže ju rozpoznávanie nezaloží.
 */
return new class extends Migration
{
    /** Správne meno => ostatné podoby. */
    private const PERSONS = [
        'Martin Kramara' => ['Martin Kramar'],
        'Henrich Grejták' => ['Henrichom Grejták'],
        'Marián Bér' => ['Marián Bérom'],
        'Peter Marett' => ['Peter Marettoví'],
        'Peter Palko' => ['Peter Palkoví'],
        'Juraj Gelenek' => ['Juraj Gelenekoví'],
        'Lukáš Zubaj' => ['Lukáš Zubajoví'],
        'Richard Kucharčík' => ['Richard Kucharčíkoví'],
        'Tadeáš Gaval' => ['Tadeáš Gavaloví'],
        'Gabriel Brezo' => ['Gabriel Brezovi'],
        'Ján Čop' => ['Ján Čopoví'],
        'Martin Husovský' => ['Martin Husovskí'],
        'Andrej Kmotorka' => ['Andrej Kmotorko'],
        'Jozef Kokoška' => ['Jozef Kokoško'],
        'Róbert Sarka' => ['Róbert Sarko'],
        'Jozef Bagin' => ['Jozef Bagina'],
        'Cyril Vasiľ' => ['Cyril Vašila'],
        'Anton Fabián' => ['Anton Fabiana'],
        'Pavol Danko' => ['Pavol Danka'],
        'Pavol Reisel' => ['Pavol Reisela'],
        'Ondrej Chrvala' => ['Ondrej Chrval'],
        'Marián Bublinec' => ['Marián Bublinc'],
        'Peter Fiabáne' => ['Peter Fiabáni'],
        'Dušan Pecko' => ['Dušan Pecka'],
        'Jozef Tomko' => ['Jozef Tomka'],
        'Nicola Girasoli' => ['Nicola Giracoli', 'Nicola Girasolli', 'Nicolo Girasoli', 'Nicol Girasoli'],
        'Gabriel Brendza' => ['Gabriel Brenza', 'Gabriela Brendza'],
        'Jozef Dronzek' => ['Jozef Drondzek'],
        'Miriam Lexmann' => ['Miriam Lexman'],
        'Michael Czerny' => ['Michael Czerney', 'Michael Czerný'],
        'Paul Richard Gallagher' => ['Paul Gallagher'],
        'František Xaver Olbert' => ['František Olbert'],
        'Lucián Bogucki' => ['Lucián Mária Bogucki'],
        'Cyril Jaroslav Brázda' => ['Cyril Brázda'],
        'Pavel Konzbul' => ['Pavol Konzbul'],
        'Boris Byčánek' => ['Boris Egidius Byčánek'],
        'Lucia Hidvéghyová' => ['Lucia Hidvégyová'],
        'Jozef Maretta' => ['Jozef Mareta'],
        'Letícia Dirbáková' => ['Letícia Anna Dirbáková'],
        'Gabriel Maria Tchonang' => ['Gabriel Marie Tchonang'],
        'Anthony Saji' => ['Anthony Sajim'],
        'Emil Hoffmann' => ['Emil Hoffman'],
        'Ladislav Német' => ['Ladislav Németh'],
        'Stanislav Přibyl' => ['Stanislav Přibil'],
        'Zdenko Pupík' => ['Zdenka Pupík'],
        'Mário Buraľ' => ['Mária Buraľ'],
        'Mário Račko' => ['Mária Račka'],
        'Marián Servátka' => ['Marián Servátku'],
        'Jozef Vydrnák' => ['Jozef Vydrák'],
        'Andrea Mewaldt' => ['Andrea Mewald'],
        'Zuzana Weisserová' => ['Zuzana Weiserová'],
        'Lawrence Lew' => ['Lawrenc Lew'],
        'Adam Szendrei' => ['Adam Szendei'],
        'Jean-Claude Hollerich' => ['Jean-Calude Hollerich'],
        'Robert de Hoxar' => ['Robert Hoxar'],
        'Ján Pečiva' => ['Ján Pečiv'],
        'Jana Bieščad' => ['Janka Biešad', 'Janka Bieščad Vindišová', 'Jana Vindišová'],
        'Katarína Koščová' => ['Katka Koščová'],
        'Zuzana Patrnčiaková' => ['Zuzka Patrnčiaková'],
        'Jana Kadlecová' => ['Janka Kadlecová'],
        'Jana Kilianová' => ['Janka Kilianová'],
        'Pavol Drapák' => ['Paľo Drapák'],
        'Pavel Helan' => ['Pavol Helan'],
        'Karel Skočovský' => ['Karol Skočovský'],
        'Marián Andrej Pacák' => ['Marián Pacák'],
        'Ján Bittšanský' => ['Ján Bitšanský'],
        'Marko Forgáč' => ['Mark Forgáč'],
        'Reginald Adrián Slavkovský' => ['Adrián Reginald Slavkovský'],
        'Tomáš Šelc' => ['Tomáš Šelca'],
        'Peter Mozol' => ['Peter Mozola'],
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
        $into = $this->person($name);
        $from = $this->person($variant);

        if ($into && $from) {
            // Ručne overenú nesprávnu podobu posúdi človek.
            if (! $from->verified_at) {
                app(PersonMerger::class)->merge($from, $into);
            }

            return;
        }

        // Je len nesprávna podoba: premenuje sa a pôvodný zápis ostane.
        if ($from && ! $from->verified_at) {
            [$first, $last] = $this->split($name);
            $from->update(['first_name' => $first, 'last_name' => $last]);
            $into = $from;
        }

        if ($into && PersonName::normalize($variant) !== $into->normalized_name) {
            PersonAlias::firstOrCreate(
                ['person_id' => $into->id, 'normalized_name' => PersonName::normalize($variant)],
                ['name' => $variant],
            );
        }
    }

    private function person(string $name): ?Person
    {
        // Presný zápis: „Michael Czerný" a „Michael Czerny" sa bez diakritiky nelíšia.
        return Person::query()->where('normalized_name', PersonName::normalize($name))->get()
            ->first(fn (Person $person) => $person->name === $name);
    }

    /** @return array{0: string, 1: string} */
    private function split(string $name): array
    {
        $words = explode(' ', $name);
        // Dvojslovné priezvisko („de Hoxar") ostáva v priezvisku, druhé krstné meno v krstnom.
        $first = $words[1] === 'de' || count($words) === 2 ? 1 : count($words) - 1;

        return [implode(' ', array_slice($words, 0, $first)), implode(' ', array_slice($words, $first))];
    }

    public function down(): void
    {
        // Zlúčenie osôb sa nevracia.
    }
};
