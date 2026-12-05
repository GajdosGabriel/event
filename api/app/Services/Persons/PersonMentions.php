<?php

namespace App\Services\Persons;

use App\Models\Person;
use Illuminate\Support\Collection;

/**
 * Ako sú osoby podujatia zapísané v jeho popise — presné úseky textu, ktoré
 * front pri zobrazení zmení na odkaz na profil. Popis sa neprepisuje.
 *
 * Hľadá sa len medzi osobami priradenými k podujatiu: celé meno v ľubovoľnom
 * páde, meno s iniciálou a samotné priezvisko, ak je medzi nimi jediné.
 */
class PersonMentions
{
    private const MIN_SURNAME = 3;

    public function __construct(private readonly NameInflector $inflector = new NameInflector) {}

    /**
     * @param  Collection<int, Person>  $persons  všetky osoby podujatia s načítanými `aliases`,
     *                                            aj neverejné — rozhodujú o jednoznačnosti priezviska
     * @return array<int, list<string>> id osoby => úseky tak, ako stoja v texte
     */
    public function find(?string $html, Collection $persons): array
    {
        $text = $this->plain((string) $html);
        $words = $this->words($text);
        if ($words === [] || $persons->isEmpty()) {
            return [];
        }

        $surnames = $persons->countBy(fn (Person $person) => PersonName::normalize($person->last_name));

        $found = [];
        foreach ($persons as $person) {
            $full = [];
            $bare = [];
            foreach ($this->names($person) as [$first, $last]) {
                $initial = mb_substr(PersonName::normalize($first), 0, 1);
                $firstWords = count($this->split(PersonName::normalize($first)));
                foreach ($this->inflector->forms($first, $last) as $form) {
                    $parts = $this->split($form);
                    $surname = array_slice($parts, $firstWords);
                    // „Steinerovci" sú rodina, nie jedna osoba.
                    if ($surname === [] || preg_match('~ov(ci|cov)$~', end($surname))) {
                        continue;
                    }
                    $full[implode(' ', $parts)] = true;
                    $full[implode(' ', [$initial, ...$surname])] = true;
                    $bare[implode(' ', $surname)] = true;
                }
            }

            $mentions = $this->match($text, $words, $full);

            $key = PersonName::normalize($person->last_name);
            if (mb_strlen($key) >= self::MIN_SURNAME && $surnames[$key] === 1 && ! $this->hasNamesake($text, $words, $full, $bare)) {
                $mentions = [...$mentions, ...$this->match($text, $words, $bare)];
            }

            if ($mentions !== []) {
                $found[$person->id] = array_values(array_unique($mentions));
            }
        }

        return $found;
    }

    /** @return list<array{0: string, 1: string}> meno osoby a jeho ďalšie zapísané podoby */
    private function names(Person $person): array
    {
        $names = [[$person->first_name, $person->last_name]];
        foreach ($person->aliases as $alias) {
            $parts = explode(' ', trim($alias->name), 2);
            if (count($parts) === 2) {
                $names[] = $parts;
            }
        }

        return $names;
    }

    /**
     * @param  list<array{raw: string, key: string, start: int, end: int}>  $words
     * @param  array<string, true>  $forms
     * @return list<string>
     */
    private function match(string $text, array $words, array $forms): array
    {
        $mentions = [];
        foreach ($this->positions($text, $words, $forms) as [$from, $to]) {
            $mentions[] = substr($text, $words[$from]['start'], $words[$to]['end'] - $words[$from]['start']);
        }

        return $mentions;
    }

    /**
     * @param  list<array{raw: string, key: string, start: int, end: int}>  $words
     * @param  array<string, true>  $forms
     * @return list<array{0: int, 1: int}> prvé a posledné slovo každého výskytu
     */
    private function positions(string $text, array $words, array $forms): array
    {
        $lengths = array_unique(array_map(fn (string $form) => substr_count($form, ' ') + 1, array_keys($forms)));
        $positions = [];
        foreach (array_keys($words) as $i) {
            foreach ($lengths as $length) {
                $slice = array_slice($words, $i, $length);
                if (count($slice) === $length && isset($forms[implode(' ', array_column($slice, 'key'))])
                    && $this->isName($text, $slice)) {
                    $positions[] = [$i, $i + $length - 1];
                }
            }
        }

        return $positions;
    }

    /** Mená sa píšu s veľkým písmenom a ich slová delí len medzera, spojovník či bodka iniciály. */
    private function isName(string $text, array $slice): bool
    {
        if (! preg_match('~^\p{Lu}~u', $slice[0]['raw']) || ! preg_match('~^\p{Lu}~u', end($slice)['raw'])) {
            return false;
        }
        for ($i = 1; $i < count($slice); $i++) {
            $previous = $slice[$i - 1];
            $gap = substr($text, $previous['end'], $slice[$i]['start'] - $previous['end']);
            $dot = mb_strlen($previous['raw']) === 1 ? '\.?' : '';
            if (! preg_match('~^'.$dot.'[ \x{00A0}\'’-]*$~u', $gap)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Stojí priezvisko v texte aj za iným krstným menom či iniciálou („Peter
     * Haľko" pri Jozefovi)? Potom samotné priezvisko nie je jednoznačné.
     */
    private function hasNamesake(string $text, array $words, array $full, array $bare): bool
    {
        $own = [];
        foreach ($this->positions($text, $words, $full) as [$from, $to]) {
            $own[$to] = true;
        }

        foreach ($this->positions($text, $words, $bare) as [$from, $to]) {
            if ($from === 0 || isset($own[$to])) {
                continue;
            }
            $before = $words[$from - 1];
            if (! preg_match('~^\p{Lu}~u', $before['raw']) || ! $this->isName($text, [$before, $words[$from]])) {
                continue;
            }
            if (mb_strlen($before['raw']) === 1 || isset($this->firstNameForms()[$before['key']])) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, int> známe krstné mená vo všetkých pádoch */
    private function firstNameForms(): array
    {
        static $forms = null;
        if ($forms === null) {
            $all = [];
            foreach ([...config('persons.male_names', []), ...config('persons.female_names', [])] as $name) {
                foreach ($this->inflector->forms($name, 'x') as $form) {
                    $all[] = explode(' ', $form)[0];
                }
            }
            $forms = array_flip($all);
        }

        return $forms;
    }

    /** @return list<array{raw: string, key: string, start: int, end: int}> */
    private function words(string $text): array
    {
        preg_match_all('~\p{L}[\p{L}\p{M}]*~u', $text, $matches, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $match) => [
            'raw' => $match[0],
            'key' => PersonName::normalize($match[0]),
            'start' => $match[1],
            'end' => $match[1] + strlen($match[0]),
        ], $matches[0]);
    }

    /** @return list<string> */
    private function split(string $normalized): array
    {
        return explode(' ', $normalized);
    }

    /** Popis ako text; blokové prvky sa delia, aby sa meno neskladalo cez dva odseky. */
    private function plain(string $html): string
    {
        $text = (string) preg_replace('~<\s*(br|/p|/div|/li|/h\d|/tr|/td)\b[^>]*>~i', " | \n", $html);

        return html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
