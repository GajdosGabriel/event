<?php

namespace App\Services\Persons;

/**
 * Manželia a rodiny v texte pozvánky: „Peter a Jana Steinerovci",
 * „Steinerovci (Peter a Jana)", „Peter a Jana Steiner", „manželia
 * Steinerovci". Z páru sa čítajú dve samostatné mená v základnom tvare.
 */
class CoupleReader
{
    private const PLURAL = 'ovci|ovcov|ovcom|ovcami|ovcoch';

    /** Prídavné tvary pri dvojici mien: „Jana a Lukáš Zubajoví", „Zubajovými", „Gavalových". */
    private const PAIR_PLURAL = self::PLURAL.'|oví|ovi|ových|ovým|ovými';

    private const WORD = '\p{Lu}[\p{Ll}\'’]+';

    public function __construct(
        private readonly NameInflector $inflector = new NameInflector,
        private ?PersonRegistry $registry = null,
    ) {}

    /**
     * @return list<array{names: list<string>, surname: string, offset: int, length: int, text: string}>
     *                                                                                                   `names` je prázdne, keď text krstné mená neuvádza
     */
    public function find(string $line): array
    {
        $found = [];
        $pair = '('.self::WORD.') (?:a|&) ('.self::WORD.')';
        $plural = '('.self::WORD.'?)(?:'.self::PLURAL.')(?![\p{L}])';

        // „Peter a Jana Steinerovci" aj „Peter a Jana Steiner".
        if (preg_match_all('~(?<![\p{L}])'.$pair.' ('.self::WORD.')(?![\p{L}])~u', $line, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $m) {
                $last = $m[3][0];
                $isPlural = preg_match('~^(.{2,}?)(?:'.self::PAIR_PLURAL.')$~u', $last, $stem) === 1;
                $adjPlural = [];
                if (! $isPlural && preg_match('~^(.{2,}(?:sk|ck|dzk))(í|ých|ým|ými)$~u', $last, $adjPlural) === 1) {
                    $isPlural = true;
                    $isGenitive = $adjPlural[2] === 'ých';
                } else {
                    $isGenitive = preg_match('~(ovcov|ových|ých)$~u', $last) === 1;
                }
                // „Metoda a Moniky Kandráčovej“ — skloňované priezvisko v jednotnom
                // čísle patrí len druhému menu.
                if (! $isPlural && preg_match('~(ovej|ovou|ovú|ého|ému|ým)$~u', $last)) {
                    continue;
                }
                $firsts = $this->firsts($m[1][0], $m[2][0], $isGenitive);
                if ($firsts === null) {
                    continue;
                }
                // Bez množného čísla len muž a žena s neprechýleným priezviskom.
                if (! $isPlural && (preg_match('~(ová|á)$~u', $last) || $this->female($firsts[0]) === $this->female($firsts[1]))) {
                    continue;
                }
                $surname = $adjPlural !== []
                    ? $adjPlural[1].'ý'
                    : ($isPlural ? $this->surname($stem[1]) : $last);
                if ($surname === null) {
                    continue;
                }
                $found[] = $this->couple($this->names($firsts, $surname), $surname, $m[0]);
            }
        }

        // „Steinerovci (Peter a Jana)", „manželia Steinerovci".
        if (preg_match_all('~(?<![\p{L}])(?:((?i:manželia|manželov|manželmi|manželom|rodina)) )?'.$plural.'(?:\s*[\(\-–:,]\s*'.$pair.'\)?)?~u', $line, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $m) {
                foreach ($found as $earlier) {
                    if ($m[0][1] < $earlier['offset'] + $earlier['length'] && $earlier['offset'] < $m[0][1] + strlen($m[0][0])) {
                        continue 2;
                    }
                }
                $surname = $this->surname($m[2][0]);
                if ($surname === null) {
                    continue;
                }
                $isGenitive = str_contains(mb_strtolower($m[0][0]), 'ovcov');
                $firsts = isset($m[4]) && $m[3][0] !== '' ? $this->firsts($m[3][0], $m[4][0], $isGenitive) : null;
                if ($firsts !== null) {
                    $found[] = $this->couple($this->names($firsts, $surname), $surname, $m[0]);
                } elseif (($m[1][0] ?? '') !== '' && mb_strtolower($m[1][0]) !== 'rodina') {
                    $found[] = $this->couple([], $surname, $m[0]);
                }
            }
        }

        return $found;
    }

    public static function feminine(string $surname): string
    {
        if (preg_match('~(ová|á)$~u', $surname)) {
            return $surname;
        }
        if (str_ends_with($surname, 'ý')) {
            return mb_substr($surname, 0, -1).'á';
        }
        if (preg_match('~ček$~u', $surname)) {
            return mb_substr($surname, 0, -2).'ková';
        }

        return preg_replace('~[ao]$~u', '', $surname).'ová';
    }

    /** @return array{0: string, 1: string}|null obe krstné mená v základnom tvare */
    private function firsts(string $one, string $two, bool $isGenitive = false): ?array
    {
        $base = [];
        foreach ([$one, $two] as $word) {
            // V genitíve množného čísla („Kataríny a Petra Böhmovcov“) je meno
            // končiace na -a mužský genitív, nie ženské meno.
            if ($isGenitive && str_ends_with(PersonName::normalize($word), 'a')) {
                $maleNom = $this->inflector->nominative($word, 'Nováka');
                if ($maleNom !== null) {
                    $base[] = $maleNom[0];

                    continue;
                }
            }
            if (PersonName::isFirstName($word)) {
                $base[] = $word;

                continue;
            }
            // „s Petrom a Janou" — pád sa overí na pomocnom priezvisku.
            $nominative = $this->inflector->nominative($word, 'Novákom')
                ?? $this->inflector->nominative($word, 'Novákovou')
                ?? $this->inflector->nominative($word, 'Nováka');
            if ($nominative === null) {
                return null;
            }
            $base[] = $nominative[0];
        }

        return $base;
    }

    private function female(string $first): bool
    {
        return $this->inflector->isFemale($first, '');
    }

    /** @return list<string> */
    private function names(array $firsts, string $surname): array
    {
        return array_map(fn (string $first) => $first.' '.($this->female($first) ? self::feminine($surname) : $surname), $firsts);
    }

    private function surname(string $stem): ?string
    {
        $this->registry ??= app(PersonRegistry::class);

        return $this->registry->surnameFromPlural($stem);
    }

    private function couple(array $names, string $surname, array $match): array
    {
        return ['names' => $names, 'surname' => $surname, 'offset' => $match[1], 'length' => strlen($match[0]), 'text' => trim($match[0], ' -–:,(')];
    }
}
