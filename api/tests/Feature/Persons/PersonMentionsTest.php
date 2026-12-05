<?php

namespace Tests\Feature\Persons;

use App\Models\Person;
use App\Services\Persons\PersonMentions;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PersonMentionsTest extends TestCase
{
    /** @return array<int, list<string>> */
    private function find(string $body, string ...$names): array
    {
        $persons = new Collection;
        foreach ($names as $i => $name) {
            [$first, $last] = explode(' ', $name, 2);
            $person = new Person(['first_name' => $first, 'last_name' => $last]);
            $person->id = $i + 1;
            $persons->push($person->setRelation('aliases', new Collection));
        }

        return app(PersonMentions::class)->find($body, $persons);
    }

    #[Test]
    public function finds_full_name_initial_declension_and_lone_surname(): void
    {
        $found = $this->find(
            '<p><strong>Mons. Jozef Haľko</strong></p><p>S J. Haľkom sa dá hovoriť, biskupa Haľka poznáme.</p>',
            'Jozef Haľko',
        );

        $this->assertEqualsCanonicalizing(['Jozef Haľko', 'J. Haľkom', 'Haľko', 'Haľkom', 'Haľka'], $found[1]);
    }

    #[Test]
    public function lone_surname_is_skipped_when_it_is_ambiguous(): void
    {
        $this->assertSame([], $this->find('<p>Prišiel biskup Haľko.</p>', 'Jozef Haľko', 'Peter Haľko'));
        $this->assertSame(['Jozef Haľko'], $this->find('<p>Jozef Haľko a Peter Haľko.</p>', 'Jozef Haľko')[1]);
        $this->assertSame([], $this->find('<p>Hovorili sme s Petrom Haľkom.</p>', 'Jozef Haľko'));
    }

    #[Test]
    public function lowercase_words_and_names_split_across_paragraphs_do_not_match(): void
    {
        $this->assertSame([], $this->find('<p>Bol to veselý kráľ.</p>', 'Ján Kráľ'));
        $this->assertSame(['Kráľ'], $this->find('<p>Ján</p><p>Kráľ</p>', 'Ján Kráľ')[1]);
    }
}
