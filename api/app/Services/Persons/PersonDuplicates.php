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

        // Porovnávajú sa mená s rovnakým začiatkom priezviska alebo krstného mena,
        // aby sa zachytil preklep aj v krstnom mene či na začiatku priezviska.
        $buckets = [];
        foreach ($persons as $person) {
            $words = explode(' ', $person->normalized_name);
            $buckets['l:'.substr((string) end($words), 0, 3)][] = $person;
            $buckets['f:'.substr($words[0], 0, 3)][] = $person;
        }

        $pairs = [];
        $seen = [];
        foreach ($buckets as $bucket) {
            for ($i = 0; $i < count($bucket); $i++) {
                for ($j = $i + 1; $j < count($bucket); $j++) {
                    $a = $bucket[$i];
                    $b = $bucket[$j];
                    $key = min($a->id, $b->id).'-'.max($a->id, $b->id);
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $reason = $this->compare($a->normalized_name, $b->normalized_name, $nicknames);
                    if ($reason !== null) {
                        $seen[$key] = true;
                        $pairs[] = ['a' => $a->id, 'b' => $b->id, 'reason' => $reason];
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
        $restX = implode(' ', array_slice($x, 1));
        $restY = implode(' ', array_slice($y, 1));

        if ($firstX === $firstY && ($lastX === $lastY
            || ($restX !== '' && $restY !== '' && (str_starts_with($restX, $restY.' ') || str_starts_with($restY, $restX.' '))))) {
            return 'name';
        }
        // „Ján" a „Jana", „Daniel" a „Daniela" nie sú preklep.
        if ($x[0] !== $y[0] && ($y[0] === $x[0].'a' || $x[0] === $y[0].'a')) {
            return null;
        }
        if ($firstX === $firstY && count($x) === count($y) && levenshtein($lastX, $lastY) === 1) {
            return 'typo';
        }
        if ($restX === $restY && levenshtein($firstX, $firstY) === 1) {
            return 'typo';
        }

        return null;
    }
}
