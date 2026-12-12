<?php

namespace Tests\Feature\Persons;

use App\Models\Person;
use App\Services\Persons\CoupleReader;
use App\Services\Persons\PersonDuplicates;
use App\Services\Persons\PersonName;
use App\Services\Persons\PersonRegistry;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestSupport\EventSetupTest;

/** Podoby mena, z ktorých kedysi vznikali duplicitné osoby. */
class PersonVariantsTest extends EventSetupTest
{
    private function person(string $name): Person
    {
        [$first, $last] = explode(' ', $name, 2);

        return Person::create(['first_name' => $first, 'last_name' => $last]);
    }

    private function resolve(string $raw): ?int
    {
        $registry = app(PersonRegistry::class);
        $registry->forget();

        return $registry->resolve(PersonName::parse($raw));
    }

    #[Test]
    public function half_declined_and_plural_names_find_the_known_person(): void
    {
        $grejtak = $this->person('Henrich Grejták');
        $ber = $this->person('Marián Bér');
        $marett = $this->person('Peter Marett');
        $brezo = $this->person('Gabriel Brezo');

        $this->assertSame($grejtak->id, $this->resolve('o. Henrichom Grejták'));
        $this->assertSame($ber->id, $this->resolve('Marián Bérom'));
        $this->assertSame($marett->id, $this->resolve('Peter Marettoví'));
        $this->assertSame($brezo->id, $this->resolve('Gabriel Brezovi'));
    }

    #[Test]
    public function unknown_plural_name_does_not_create_a_person(): void
    {
        $this->assertNull($this->resolve('Peter Vrabcoví'));
    }

    #[Test]
    public function full_name_adopts_the_person_created_under_a_nickname(): void
    {
        $katka = $this->person('Katka Koščová');

        $this->assertSame($katka->id, $this->resolve('Katarína Koščová'));
        $this->assertSame('Katarína Koščová', $katka->refresh()->name);
        $this->assertSame($katka->id, $this->resolve('Katka Koščová'));
    }

    #[Test]
    public function abbreviations_and_borrowed_surnames_are_not_people(): void
    {
        $this->assertNull(PersonName::parse('dekan TF KU'));
        $this->assertSame([], app(CoupleReader::class)->find('Zboru sv. Cyrila a Metoda a Moniky Kandráčovej'));
        $this->assertSame([], app(CoupleReader::class)->find('sv. Floriána a Jána Nepomuckého'));
    }

    #[Test]
    public function declined_names_from_import_end_up_in_nominative(): void
    {
        $id = $this->resolve('sr. Dárou Miezgovou');

        $this->assertSame('Dára Miezgová', Person::findOrFail($id)->name);
    }

    #[Test]
    public function independent_names_stay_apart(): void
    {
        $helan = $this->person('Pavel Helan');

        $this->assertNotSame($helan->id, $this->resolve('Pavol Helan'));
    }

    #[Test]
    public function migration_unifies_variants_and_remembers_the_wrong_spelling(): void
    {
        $right = $this->person('Martin Kramara');
        $wrong = $this->person('Martin Kramar');
        $only = $this->person('Anthony Sajim');

        (require database_path('migrations/2026_12_22_100000_merge_duplicate_persons.php'))->up();

        $this->assertModelMissing($wrong);
        $this->assertSame($right->id, $this->resolve('Martin Kramar'));
        $this->assertSame('Anthony Saji', $only->refresh()->name);
        $this->assertSame($only->id, $this->resolve('Anthony Sajim'));
    }

    #[Test]
    public function female_names_in_nominative_are_not_mangled_into_male_forms(): void
    {
        foreach ([
            'Mariana Mrázová',
            'Iva Kúšiková',
            'Sr. Rudolfa Balážecová' => 'Rudolfa Balážecová',
            'Daniela Nečesaná',
            'Maria Dolores Sanchez Galera',
        ] as $input => $expected) {
            $raw = is_int($input) ? $expected : $input;
            $id = $this->resolve($raw);

            $this->assertSame($expected, Person::findOrFail($id)->name);
        }
    }

    #[Test]
    public function couple_plural_adjective_forms_do_not_append_double_suffix(): void
    {
        $this->person('Gabriel Brezo');

        $this->assertSame(
            ['Jana Zubajová', 'Lukáš Zubaj'],
            app(CoupleReader::class)->find('Jana a Lukáš Zubajoví')[0]['names'] ?? null,
        );
        $this->assertSame(
            ['Jana Zubajová', 'Lukáš Zubaj'],
            app(CoupleReader::class)->find('s Janou a Lukášom Zubajovými')[0]['names'] ?? null,
        );
        $this->assertSame(
            ['Peter Marett', 'Terezka Marettová'],
            app(CoupleReader::class)->find('Peter a Terezka Marettoví')[0]['names'] ?? null,
        );
        $this->assertSame(
            'Anna Brezová',
            app(CoupleReader::class)->find('Gabriel a Anna Brezovi')[0]['names'][1] ?? null,
        );
    }

    #[Test]
    public function apostrophe_and_optional_female_ova_resolve_to_existing_person(): void
    {
        $halko = $this->person('Jozef Haľko');
        $marett = $this->person('Terezka Marettová');
        $balogh = $this->person('Eva Balogh');

        $this->assertSame($halko->id, $this->resolve("Jozef Hal'ko"));
        $this->assertSame($marett->id, $this->resolve('Terezka Marett'));
        $this->assertSame($balogh->id, $this->resolve('Eva Baloghová'));
        $this->assertNull(PersonName::parse('Miriam Kaiser Trio'));
    }

    #[Test]
    public function second_cleanup_migration_merges_and_fixes_mangled_females(): void
    {
        $right = $this->person('Jozef Haľko');
        $apostrophe = $this->person("Jozef Hal'ko");
        $mangled = $this->person('Marian Mrázov');
        $bogus = $this->person('Mário Pomocnic');

        (require database_path('migrations/2027_01_12_100000_merge_duplicate_and_mangled_persons.php'))->up();

        $this->assertModelMissing($apostrophe);
        $this->assertSame($right->id, $this->resolve("Jozef Hal'ko"));
        $this->assertSame('Mariana Mrázová', $mangled->refresh()->name);
        $this->assertDatabaseMissing('person_aliases', [
            'person_id' => $mangled->id,
            'name' => 'Marian Mrázov',
        ]);
        $this->assertNotNull($bogus->refresh()->ignored_at);
    }

    #[Test]
    public function duplicate_finder_catches_first_name_typos_and_double_surnames_without_false_positives(): void
    {
        $bernardo = $this->person('Bernardo Ibarra');
        $bernard = $this->person('Bernard Ibarra');
        $lenka = $this->person('Lenka Antalová');
        $lenkaDouble = $this->person('Lenka Antalová Plavuchová');
        $jan = $this->person('Ján Novák');
        $jana = $this->person('Jana Novák');
        $koren = $this->person('Ján Koreň');
        $korec = $this->person('Ján Chryzostom Korec');

        $pairs = app(PersonDuplicates::class)->find();
        $has = fn (int $a, int $b, string $reason): bool => collect($pairs)->contains(
            fn (array $p) => $p['reason'] === $reason
                && (($p['a'] === $a && $p['b'] === $b) || ($p['a'] === $b && $p['b'] === $a))
        );

        $this->assertTrue($has($bernardo->id, $bernard->id, 'typo'));
        $this->assertTrue($has($lenka->id, $lenkaDouble->id, 'name'));
        $this->assertFalse($has($jan->id, $jana->id, 'typo'));
        $this->assertFalse($has($koren->id, $korec->id, 'typo'));
    }
}
