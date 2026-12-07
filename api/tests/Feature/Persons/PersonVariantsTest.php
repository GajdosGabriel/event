<?php

namespace Tests\Feature\Persons;

use App\Models\Person;
use App\Services\Persons\CoupleReader;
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
}
