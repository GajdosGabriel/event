<?php

namespace App\Services\Persons;

use Illuminate\Support\Facades\DB;

/**
 * Pravdepodobné duplicity na ručné posúdenie: preklep v mene, domáca podoba,
 * dvojité priezvisko. Nezlučuje sa samo — dvaja ľudia sa môžu volať podobne.
 */
class PersonDuplicates
{
    private const LIMIT = 100;

    /** @return list<array{a: int, b: int, reason: string}> */
    public function find(): array
    {
        $persons = DB::table('persons')->whereNull('ignored_at')->get(['id', 'normalized_name']);
        $nicknames = config('persons.nicknames', []);

        // Porovnávajú sa len mená s rovnakým začiatkom priezviska alebo krstného mena.
        $buckets = [];
        foreach ($persons as $person) {
            $words = explode(' ', $person->normalized_name);
            $buckets['l:'.substr((string) end($words), 0, 4)][] = $person;
        }

        $pairs = [];
        foreach ($buckets as $bucket) {
            for ($i = 0; $i < count($bucket); $i++) {
                for ($j = $i + 1; $j < count($bucket); $j++) {
                    $reason = $this->compare($bucket[$i]->normalized_name, $bucket[$j]->normalized_name, $nicknames);
                    if ($reason !== null) {
                        $pairs[] = ['a' => $bucket[$i]->id, 'b' => $bucket[$j]->id, 'reason' => $reason];
                        if (count($pairs) >= self::LIMIT) {
                            return $pairs;
                        }
                    }
                }
            }
        }

        return $pairs;
    }

    private function compare(string $a, string $b, array $nicknames): ?string
    {
        $x = explode(' ', $a);
        $y = explode(' ', $b);
        $firstX = $nicknames[$x[0]] ?? $x[0];
        $firstY = $nicknames[$y[0]] ?? $y[0];
        $lastX = (string) end($x);
        $lastY = (string) end($y);

        if ($firstX === $firstY && $lastX === $lastY) {
            return 'name';
        }
        // „Ján" a „Jana", „Daniel" a „Daniela" nie sú preklep.
        if ($x[0] !== $y[0] && (str_starts_with($x[0], $y[0]) || str_starts_with($y[0], $x[0]))) {
            return null;
        }
        if ($firstX === $firstY && (str_starts_with($lastX, $lastY.' ') || levenshtein($lastX, $lastY) === 1)) {
            return 'typo';
        }

        return null;
    }
}
