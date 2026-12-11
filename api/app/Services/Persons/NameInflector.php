<?php

namespace App\Services\Persons;

/**
 * Pádové podoby slovenského (a českého) mena, bez diakritiky.
 *
 * Krstné meno a priezvisko sa skloňujú spolu, v rovnakom páde a rode:
 * „Jana Nováka" patrí Jánovi Novákovi, „Jana Nováková" nie. Preto sa tu
 * generujú celé dvojice, nie koreň slova s ľubovoľnou koncovkou.
 */
final class NameInflector
{
    /** Mená, ktorým v páde vypadne samohláska. */
    private const SHORTENED = ['peter' => 'petr', 'pavol' => 'pavl', 'pavel' => 'pavl', 'karel' => 'karl', 'alexander' => 'alexandr', 'silvester' => 'silvestr'];

    /**
     * Všetky podoby „meno priezvisko" v poradí pádov: nominatív je prvý.
     *
     * @return list<string> normalizované, bez opakovania
     */
    public function forms(string $first, string $last): array
    {
        $f = PersonName::normalize($first);
        $l = PersonName::normalize($last);
        if ($f === '' || $l === '') {
            return [];
        }

        // Iniciálu a viacslovné priezvisko neskloňujeme po častiach — len posledné slovo.
        $head = '';
        if (str_contains($l, ' ')) {
            $parts = explode(' ', $l);
            $l = array_pop($parts);
            $head = implode(' ', $parts).' ';
        }

        $female = $this->isFemale($first, $last);
        $firsts = $female ? $this->femaleFirst($f) : $this->maleFirst($f);
        $lasts = $female ? $this->femaleLast($l, $last) : $this->maleLast($l, $last);

        $forms = [$f.' '.$head.$l];
        foreach ($firsts as $case => $firstForm) {
            foreach ((array) $lasts[$case] as $lastForm) {
                $forms[] = $firstForm.' '.$head.$lastForm;
            }
        }

        // Rodina a privlastňovanie: „Michal Steinerovci", „Michala Steinerovho".
        if (! $female && preg_match('~[^aeiouy]$~', $l) && ! str_ends_with($l, 'ov')) {
            foreach (['ovci', 'ovcov'] as $ending) {
                $forms[] = $firsts[0].' '.$head.$l.$ending;
            }
            $forms[] = $firsts[1].' '.$head.$l.'ovho';
            $forms[] = $firsts[2].' '.$head.$l.'ovmu';
        }

        return array_values(array_unique($forms));
    }

    /**
     * Základný tvar skloňovaného mena („Petrom Novákom" → „Peter Novák",
     * „Janou Kováčovou" → „Jana Kováčová"). Vráti null, keď sa pád nedá určiť
     * spoľahlivo — radšej neznáma osoba menej než skomolené meno.
     *
     * @return array{0: string, 1: string}|null
     */
    public function nominative(string $first, string $last): ?array
    {
        $f = PersonName::normalize($first);
        $l = PersonName::normalize($last);

        // Ženské pády: priezvisko na -ovej, -ovú, -ovou.
        if (preg_match('~ov(ej|ou|u)$~', $l, $m)) {
            $name = $this->firstFrom($first, config('persons.female_names', []), fn (string $n) => $this->femaleFirst($n));

            return $name === null ? null : [$name, mb_substr($last, 0, -mb_strlen($m[1])).'á'];
        }

        $male = $this->firstFrom($first, config('persons.male_names', []), fn (string $n) => $this->maleFirst($n));
        if ($male === null) {
            return null;
        }
        if (preg_match('~(sk|ck|dzk)(eho|emu|ym)$~', $l, $m)) {
            return [$male, mb_substr($last, 0, -mb_strlen($m[2])).'ý'];
        }
        $isNominative = PersonName::isFirstName($f);
        // „Petrom Novákom", „Michalovi Steinerovi" — obe slová v tom istom páde.
        foreach (['om', 'ovi'] as $ending) {
            if (str_ends_with($f, $ending) && str_ends_with($l, $ending)) {
                return $this->bare($male, mb_substr($last, 0, -strlen($ending)));
            }
        }
        // Ženské priezvisko v nominatíve na -á („Kúšiková", „Vyšná") sa nikdy
        // nesmie vrátiť ako mužský genitív („Kúšikov", „Vyšn").
        if (str_ends_with(mb_strtolower($last), 'á')) {
            return null;
        }

        // Genitív a akuzatív na -a. „Petra Nováka" je Peter; pri mene, ktoré je
        // aj ženské, to dovolí len typické mužské priezvisko.
        if (str_ends_with($f, 'a') && str_ends_with($l, 'a') && ! str_contains($l, ' ')
            && (! $isNominative || preg_match('~(ak|ik|ac|ic|er|ar|an|uk)a$~', $l))) {
            return $this->bare($male, mb_substr($last, 0, -1));
        }

        return null;
    }

    /**
     * Slovenský siedmy pád s diakritikou („Mário Tomašik" → „Máriom Tomašikom")
     * do textu na webe. Vráti null, keď sa tvar nedá určiť spoľahlivo — nadpis
     * potom použije základný tvar.
     */
    public function instrumental(string $first, string $last): ?string
    {
        $first = trim($first);
        $last = trim($last);
        // Iniciály, viacslovné a spojovníkové mená neskloňujeme; bez známeho
        // krstného mena nevieme rod.
        if (mb_strlen($first) < 3 || mb_strlen($last) < 3 || preg_match('~[\s.\-]~u', $first.$last)
            || ! PersonName::isFirstName($first)) {
            return null;
        }

        $female = $this->isFemale($first, $last);
        $firstForm = $female ? $this->femaleInstrumental($first) : $this->maleFirstInstrumental($first);
        $lastForm = $female ? $this->femaleInstrumental($last) : $this->maleLastInstrumental($last);

        return $firstForm === null ? null : ($lastForm === null ? null : $firstForm.' '.$lastForm);
    }

    /** Jana → Janou, Kováčová → Kováčovou; ostatné tvary sa nemenia. */
    private function femaleInstrumental(string $word): string
    {
        return preg_match('~[aá]$~u', $word) ? mb_substr($word, 0, -1).'ou' : $word;
    }

    private function maleFirstInstrumental(string $first): ?string
    {
        $plain = PersonName::normalize($first);
        // Peter → Petrom, Pavol → Pavlom: vypadne predposledná samohláska.
        if (isset(self::SHORTENED[$plain])) {
            return mb_substr($first, 0, -2).mb_substr($first, -1).'om';
        }
        if (preg_match('~[^aeiouy]ek$~', $plain)) {
            return mb_substr($first, 0, -2).'kom';
        }
        if (str_ends_with($plain, 'o')) {
            return mb_substr($first, 0, -1).'om';
        }

        return preg_match('~[aeiuy]$~', $plain) ? null : $first.'om';
    }

    private function maleLastInstrumental(string $last): ?string
    {
        // Prídavné mená: Zvolenský → Zvolenským, Krajčí → Krajčím.
        if (preg_match('~[ýí]$~u', $last)) {
            return $last.'m';
        }
        if (preg_match('~[oa]$~u', $last)) {
            return mb_substr($last, 0, -1).'om';
        }
        // Iná samohláska na konci, -ek/-ec/-ok, kde samohláska niekedy vypadne,
        // a nesklonné priezviská typu „Gavalových".
        if (preg_match('~([aeiouyáäéóôúě]|[eo][kc]|[ýí]ch)$~u', mb_strtolower($last))) {
            return null;
        }

        return $last.'om';
    }

    /** Základný tvar skloňovaného mužského krstného mena („Henrichom" → „Henrich"). */
    public function maleBase(string $word): ?string
    {
        return $this->firstFrom($word, config('persons.male_names', []), fn (string $n) => $this->maleFirst($n));
    }

    /** Priezvisko po odrezaní koncovky; pri vypadnutej samohláske („Hrčka") sa nehádže. */
    private function bare(string $first, string $last): ?array
    {
        return mb_strlen($last) < 3 || preg_match('~[^aeiouy][kc]$~', PersonName::normalize($last)) ? null : [$first, $last];
    }

    /** Krstné meno v základnom tvare, ak je `$word` jeho pádom; diakritiku preberá z textu. */
    private function firstFrom(string $word, array $names, callable $inflect): ?string
    {
        $form = PersonName::normalize($word);
        foreach ($names as $name) {
            $cases = $inflect($name);
            $case = array_search($form, $cases, true);
            if ($case === false || $case === 0) {
                continue;
            }
            for ($cut = 1; $cut <= 3; $cut++) {
                $stem = mb_substr($word, 0, -$cut);
                foreach ([$stem, $stem.'a', $stem.'o', mb_substr($stem, 0, -1).'ek'] as $candidate) {
                    if (PersonName::normalize($candidate) === $name) {
                        return $candidate;
                    }
                }
            }

            return ucfirst($name);
        }

        return null;
    }

    public function isFemale(string $first, string $last): bool
    {
        if (preg_match('~(ová|ova|ská|cká)$~u', mb_strtolower($last))) {
            return true;
        }
        $f = PersonName::normalize($first);
        if (in_array($f, config('persons.male_names', []), true)) {
            return false;
        }

        return in_array($f, config('persons.female_names', []), true);
    }

    /** @return array<int, string> nominatív, genitív, datív, akuzatív, inštrumentál */
    private function femaleFirst(string $f): array
    {
        if (str_ends_with($f, 'ia')) {
            $s = substr($f, 0, -2);

            return [$f, $s.'ie', $s.'ii', $s.'iu', $s.'iou'];
        }
        if (str_ends_with($f, 'a')) {
            $s = substr($f, 0, -1);

            return [$f, $s.'y', $s.'e', $s.'u', $s.'ou'];
        }

        return [$f, $f, $f, $f, $f];
    }

    /** @return array<int, string> */
    private function femaleLast(string $l, string $original): array
    {
        if (str_ends_with($l, 'ova') || str_ends_with(mb_strtolower($original), 'á')) {
            $s = substr($l, 0, -1);

            return [$l, $s.'ej', $s.'ej', $s.'u', $s.'ou'];
        }

        return [$l, $l, $l, $l, $l];
    }

    /** @return array<int, string> */
    private function maleFirst(string $f): array
    {
        if (strlen($f) < 3) {
            return [$f, $f, $f, $f, $f];
        }
        if (isset(self::SHORTENED[$f])) {
            $s = self::SHORTENED[$f];
        } elseif (preg_match('~[^aeiouy]ek$~', $f)) {
            $s = substr($f, 0, -2).'k';
        } elseif (str_ends_with($f, 'o')) {
            $s = substr($f, 0, -1);
        } elseif (preg_match('~[aeiuy]$~', $f)) {
            return [$f, $f, $f, $f, $f];
        } else {
            $s = $f;
        }

        return [$f, $s.'a', $s.'ovi', $s.'a', $s.'om'];
    }

    /** @return array<int, string|list<string>> */
    private function maleLast(string $l, string $original): array
    {
        $original = mb_strtolower($original);

        // Prídavné mená: Zvolenský, Tichý.
        if (str_ends_with($original, 'ý') || preg_match('~(sky|cky|dzky)$~', $l)) {
            $s = substr($l, 0, -1);

            return [$l, $s.'eho', $s.'emu', $s.'eho', $s.'ym'];
        }
        if (str_ends_with($l, 'o')) {
            $s = substr($l, 0, -1);

            return [$l, $s.'a', $s.'ovi', $s.'a', $s.'om'];
        }
        // Kuffa — Kuffu, Kuffovi.
        if (str_ends_with($l, 'a')) {
            $s = substr($l, 0, -1);

            return [$l, [$s.'u', $s.'y'], $s.'ovi', $s.'u', $s.'om'];
        }
        if (preg_match('~[eiuy]$~', $l)) {
            return [$l, [$l, $l.'ho'], [$l, $l.'mu'], [$l, $l.'ho'], [$l, $l.'m']];
        }

        $stems = [$l];
        // Hrček — Hrčka, Mravec — Mravca; nie vždy („Šulek — Šuleka").
        if (preg_match('~^(.{2,})[eo]([kc])$~', $l, $m)) {
            $stems[] = $m[1].$m[2];
        }

        $with = fn (string $ending) => array_map(fn ($stem) => $stem.$ending, $stems);

        return [$l, $with('a'), $with('ovi'), $with('a'), $with('om')];
    }
}
