<?php

namespace App\Services\Persons;

use App\Models\Person;
use App\Models\PersonAlias;
use Illuminate\Support\Facades\DB;

/**
 * Register známych osôb v pamäti: všetky pádové podoby mien v jednej mape,
 * takže prejsť text znamená len pozrieť sa na jeho dvojice a trojice slov —
 * bez regulárneho výrazu pre každú z tisícov osôb.
 */
class PersonRegistry
{
    private const MAX_NAME_WORDS = 4;

    private const OWN_NAMES = ['maros', 'petr', 'pavel', 'karel', 'jiri', 'ben', 'sima', 'josef', 'marie', 'pawel', 'zdeno'];

    /** @var array<string, array<int, bool>>|null podoba mena → [id => je to základný tvar] */
    private ?array $forms = null;

    /** @var array<string, array<int, true>> podoba priezviska → id */
    private array $surnames = [];

    /** @var array<string, true> základné tvary známych priezvisk (nominatív) */
    private array $baseSurnames = [];

    /** @var array<int, string> id → krstné meno (normalizované) */
    private array $firsts = [];

    /** @var array<int, string> id → celé meno (normalizované) */
    private array $baseNames = [];

    public function __construct(private readonly NameInflector $inflector = new NameInflector) {}

    public function forget(): void
    {
        $this->forms = null;
        $this->surnames = [];
        $this->baseSurnames = [];
        $this->firsts = [];
        $this->baseNames = [];
    }

    /** Je `$normalized` predponou celého mena niektorej z už nájdených osôb? */
    public function isSubNameOf(string $normalized, array $personIds): bool
    {
        $this->load();
        $prefix = $normalized.' ';
        foreach ($personIds as $id) {
            if (isset($this->baseNames[$id]) && str_starts_with($this->baseNames[$id], $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Osoba k menu; neznámu založí (ak `$create`). Iniciálu priradí len k jedinej
     * osobe, ktorej sedí aj priezvisko, a nikdy z nej nezakladá.
     */
    public function resolve(PersonName $name, bool $create = true, ?int $canalId = null): ?int
    {
        $this->load();

        if ($name->isInitial()) {
            return $this->bySurname($name->last, PersonName::normalize($name->first));
        }

        $normalized = $name->normalized();
        $reversed = PersonName::normalize($name->last.' '.$name->first);
        $id = $this->pick($normalized) ?? $this->pick($reversed);
        if ($id !== null) {
            $this->preferDiacritics($id, $name);

            return $id;
        }

        $id = $this->adoptDeclined($name);
        if ($id !== null) {
            return $id;
        }

        $id = $this->variant($name, $canalId) ?? $this->halfDeclined($name) ?? $this->adoptNickname($name);
        if ($id !== null) {
            return $id;
        }

        // „Peter a Terezka Marettoví" je pár — z množného čísla sa osoba nezakladá.
        if (str_ends_with(mb_strtolower($name->last), 'oví')) {
            return null;
        }

        // Neznáme meno v páde sa zakladá v základnom tvare.
        $base = $this->inflector->nominative($name->first, $name->last);
        // Priezvisko, ktoré na -a končí už v základnom tvare („Martina Kramaru" je
        // v poriadku, ale „Martina Kramara" môže byť Martin Kramara, nie Kramar).
        if ($base !== null && $base[1] !== $name->last
            && ($id = $this->pick(PersonName::normalize($base[0].' '.$name->last))) !== null) {
            return $id;
        }
        if ($base !== null) {
            $name = new PersonName($base[0], $base[1], $name->prefix, $name->suffix);
            $id = $this->pick($name->normalized()) ?? $this->variant($name, $canalId);
            if ($id !== null) {
                return $id;
            }
        }

        // Neznáme dve slová zakladáme, len keď niečo hovorí, že je to človek.
        if (! $create || ! (PersonName::isFirstName($name->first) || $name->prefix !== null || $name->suffix !== null
            || preg_match('~(ová|ský|cký|ák|ík|ek)$~u', $name->last))) {
            return null;
        }

        // Mužské oslovenie pred skloňovaným mužským menom („o. Petra Iľka“,
        // „don Gabriela Vecchioneho“) nesmie založiť osobu v páde.
        if ($this->hasMalePrefix($name->prefix) && $this->inflector->maleBase($name->first) !== null) {
            return null;
        }

        $person = Person::create([
            'first_name' => $name->first,
            'last_name' => $name->last,
            'prefix' => $name->prefix,
            'suffix' => $name->suffix,
        ]);
        $this->add($person->id, $name->first, $name->last);

        return $person->id;
    }

    /**
     * Známe osoby, ktorých meno (v ľubovoľnom páde) v texte stojí.
     *
     * @return list<array{id: int, offset: int, length: int, text: string}> pozície v bajtoch
     */
    public function scan(string $text): array
    {
        $this->load();
        preg_match_all('~[\p{L}\p{M}]+(?:[\'’][\p{L}]+)?~u', $text, $matches, PREG_OFFSET_CAPTURE);
        $words = [];
        foreach ($matches[0] as [$word, $offset]) {
            $words[] = [
                'raw' => $word,
                'key' => str_replace(' ', '', PersonName::normalize($word)),
                'offset' => $offset,
                'end' => $offset + strlen($word),
                'capital' => preg_match('~^\p{Lu}~u', $word) === 1,
            ];
        }

        $hits = [];
        $count = count($words);
        for ($i = 0; $i < $count; $i++) {
            if (! $words[$i]['capital']) {
                continue;
            }
            for ($n = min(self::MAX_NAME_WORDS, $count - $i); $n >= 2; $n--) {
                $slice = array_slice($words, $i, $n);
                if (! $slice[$n - 1]['capital'] || ! $this->adjacent($text, $slice)) {
                    continue;
                }
                $id = $this->pick(implode(' ', array_column($slice, 'key')), true);
                if ($id === null) {
                    continue;
                }
                $offset = $slice[0]['offset'];
                $length = $slice[$n - 1]['end'] - $offset;
                $hits[] = ['id' => $id, 'offset' => $offset, 'length' => $length, 'text' => substr($text, $offset, $length)];
                $i += $n - 1;
                break;
            }
        }

        return $hits;
    }

    /** Jediná osoba s týmto priezviskom (v páde), prípadne zúžená iniciálou. */
    public function bySurname(string $surname, string $initial = ''): ?int
    {
        $this->load();
        $ids = array_keys($this->surnames[PersonName::normalize($surname)] ?? []);
        if ($initial !== '') {
            $ids = array_values(array_filter($ids, fn ($id) => str_starts_with($this->firsts[$id] ?? '', $initial[0])));
        }

        return count($ids) === 1 ? $ids[0] : null;
    }

    /**
     * Tá istá osoba pod inou podobou mena: domáce či české meno („Janka
     * Zibalová"), meno navyše uprostred („Roman Hawran Lacho"), alebo skrátené
     * meno osoby, ktorá už v tomto kanáli pôsobí.
     */
    private function variant(PersonName $name, ?int $canalId): ?int
    {
        $first = PersonName::normalize($name->first);
        $canonical = config('persons.nicknames', [])[$first] ?? null;
        if ($canonical !== null && ($id = $this->pick($canonical.' '.PersonName::normalize($name->last))) !== null) {
            return $id;
        }

        $words = explode(' ', $name->normalized());
        if (str_contains($name->last, ' ') && count($words) === 3
            && ($id = $this->pick($words[0].' '.$words[2])) !== null) {
            return $id;
        }

        // Opačný smer: 2-slovné meno („Ambróz Štrbák“) na existujúcu 3-slovnú osobu
        // so stredným krstným/rehoľným menom („Ambróz Martin Štrbák“), nie prezývkou.
        if (count($words) === 2) {
            $matches = [];
            foreach ($this->baseNames as $candidateId => $baseName) {
                $parts = explode(' ', $baseName);
                if (count($parts) === 3 && $parts[0] === $words[0] && $parts[2] === $words[1]
                    && PersonName::isFirstName($parts[1])) {
                    $matches[] = $candidateId;
                }
            }
            if (count($matches) === 1) {
                return $matches[0];
            }
        }

        // Ženské priezvisko raz s -ová a raz bez nej („Terezka Marett" / „Terezka Marettová").
        if ($this->inflector->isFemale($name->first, $name->last) && ! str_contains($name->last, ' ')) {
            $last = PersonName::normalize($name->last);
            $candidates = str_ends_with($last, 'ova')
                ? [substr($last, 0, -3), substr($last, 0, -3).'a', substr($last, 0, -3).'o']
                : [PersonName::normalize(CoupleReader::feminine($name->last))];
            foreach ($candidates as $candidate) {
                if ($candidate !== '' && ($id = $this->pick($first.' '.$candidate)) !== null) {
                    return $id;
                }
            }
        }

        if ($canalId !== null && count($words) === 2 && strlen($words[0]) >= 3) {
            $ids = DB::table('persons')
                ->join('event_person', 'event_person.person_id', '=', 'persons.id')
                ->join('events', 'events.id', '=', 'event_person.event_id')
                ->where('events.canal_id', $canalId)
                ->where('persons.normalized_name', 'like', $words[0].'% '.$words[1])
                ->distinct()
                ->pluck('persons.normalized_name', 'persons.id')
                // Aspoň tri písmená rozdielu, aby sa „Jan" nezamenil s „Jana".
                ->filter(fn (string $other) => strlen(explode(' ', $other)[0]) - strlen($words[0]) >= 3);

            return $ids->count() === 1 ? (int) $ids->keys()->first() : null;
        }

        return null;
    }

    /**
     * Známa osoba, keď je v páde len jedna časť mena („Henrichom Grejták",
     * „Marián Bérom") alebo priezvisko v množnom čísle („Peter Marettoví").
     * Nikdy nezakladá ani nepremenúva.
     */
    private function halfDeclined(PersonName $name): ?int
    {
        if (! PersonName::isFirstName($name->first)) {
            $first = $this->inflector->maleBase($name->first);

            return $first === null ? null : $this->pick(PersonName::normalize($first.' '.$name->last));
        }

        $last = PersonName::normalize($name->last);
        if (! preg_match('~^(.{3,}?)(om|ovi)$~', $last, $m)) {
            return null;
        }
        $first = PersonName::normalize($name->first);
        // „Brezovi" je rodina Brezo, „Kuffovi" rodina Kuffa.
        $stems = $m[2] === 'ovi' ? [$m[1], $m[1].'o', $m[1].'a'] : [$m[1]];
        foreach ($stems as $stem) {
            if (($id = $this->pick($first.' '.$stem)) !== null) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Opačné poradie než vo `variant()`: najprv vznikla domáca podoba („Katka
     * Koščová") a teraz prišlo základné meno. Neoverená osoba sa premenuje.
     */
    private function adoptNickname(PersonName $name): ?int
    {
        $first = PersonName::normalize($name->first);
        $ids = [];
        foreach (config('persons.nicknames', []) as $nickname => $canonical) {
            // Samostatné aj české mená („Maroš", „Pavel") ostávajú, ako sú.
            if ($canonical === $first && ! in_array($nickname, self::OWN_NAMES, true)
                && ($id = $this->pick($nickname.' '.PersonName::normalize($name->last))) !== null) {
                $ids[$id] = $nickname;
            }
        }
        if (count($ids) !== 1) {
            return null;
        }

        $id = array_key_first($ids);
        $person = Person::find($id);
        if ($person && ! $person->verified_at && PersonName::normalize($person->first_name) === $ids[$id]) {
            $old = $person->name;
            $person->update(['first_name' => $name->first, 'last_name' => $name->last]);
            PersonAlias::firstOrCreate(['person_id' => $id, 'normalized_name' => PersonName::normalize($old)], ['name' => $old]);
            $this->add($id, $name->first, $name->last);
        }

        return $id;
    }

    /**
     * Manželský pár podľa priezviska: len keď je známy práve jeden muž a práve
     * jedna žena.
     *
     * @return list<int>
     */
    public function couple(string $surname): array
    {
        $this->load();
        $men = array_keys($this->surnames[PersonName::normalize($surname)] ?? []);
        $women = array_keys($this->surnames[PersonName::normalize(CoupleReader::feminine($surname))] ?? []);

        return count($men) === 1 && count($women) === 1 && $men[0] !== $women[0] ? [$men[0], $women[0]] : [];
    }

    /** Priezvisko z množného čísla („Kuffovci" → „Kuffa"), prednostne známe. */
    public function surnameFromPlural(string $stem): ?string
    {
        $this->load();
        $candidates = [$stem, $stem.'a', $stem.'o', mb_substr($stem, 0, -1).'ek', mb_substr($stem, 0, -1).'ec'];
        foreach ($candidates as $candidate) {
            if (isset($this->baseSurnames[PersonName::normalize($candidate)])) {
                return $candidate;
            }
        }

        // Neznámy oseknutý kmeň (napr. „Juríčk“, „Rijašk“, „Mušk“, „Marschalk“)
        // nezakladá skomolenú osobu.
        if (preg_match('~[cszl]k$~', PersonName::normalize($stem)) === 1) {
            return null;
        }

        return $stem;
    }

    private function adjacent(string $text, array $slice): bool
    {
        for ($i = 1; $i < count($slice); $i++) {
            $gap = substr($text, $slice[$i - 1]['end'], $slice[$i]['offset'] - $slice[$i - 1]['end']);
            if (! preg_match('~^(?:[ \t-]|\xC2\xA0)+$~', $gap)) {
                return false;
            }
        }

        return true;
    }

    private function pick(string $form, bool $inText = false): ?int
    {
        $ids = $this->forms[$form] ?? [];
        if (count($ids) > 1) {
            // Základný tvar má prednosť pred pádom iného mena.
            $ids = array_filter($ids);
        }
        if ($ids === []) {
            return null;
        }
        // Pri zhode dvoch rovnako menovaných osôb text nič neurčí.
        if (count($ids) > 1 && $inText) {
            return null;
        }

        return array_key_first($ids);
    }

    /**
     * Už založená osoba má meno v páde („Petra Beňa") a teraz prišiel základný
     * tvar: neoverenú premenujeme a pôvodný zápis necháme ako inú podobu.
     */
    private function adoptDeclined(PersonName $name): ?int
    {
        if (! PersonName::isFirstName($name->first)) {
            return null;
        }
        foreach (array_slice($this->inflector->forms($name->first, $name->last), 1) as $form) {
            foreach ($this->forms[$form] ?? [] as $id => $base) {
                if (! $base) {
                    continue;
                }
                $person = Person::find($id);
                if (! $person || $person->verified_at || $person->normalized_name !== $form) {
                    continue;
                }
                if (PersonName::isFirstName($person->first_name)) {
                    $incomingFemale = $this->inflector->isFemale($name->first, $name->last);
                    $personFemale = $this->inflector->isFemale($person->first_name, $person->last_name);
                    if ($incomingFemale && ! $personFemale) {
                        continue;
                    }
                    if (! $incomingFemale && $personFemale
                        && preg_match('~(ová|ova|á)$~u', mb_strtolower($person->last_name)) === 1) {
                        continue;
                    }
                }
                $old = $person->name;
                $person->update(['first_name' => $name->first, 'last_name' => $name->last]);
                PersonAlias::firstOrCreate(['person_id' => $id, 'name' => $old]);
                $this->add($id, $name->first, $name->last);

                return $id;
            }
        }

        return null;
    }

    /** „Jurcakova" doplnené o diakritiku, keď ju neskorší zdroj uvádza. */
    private function preferDiacritics(int $id, PersonName $name): void
    {
        if (strlen($name->full()) === mb_strlen($name->full())) {
            return;
        }
        $person = Person::find($id);
        if ($person && ! $person->verified_at && $person->normalized_name === $name->normalized()
            && $this->accents($name->full()) > $this->accents($person->name)) {
            $person->update(['first_name' => $name->first, 'last_name' => $name->last]);
        }
    }

    private function hasMalePrefix(?string $prefix): bool
    {
        if ($prefix === null || $prefix === '') {
            return false;
        }
        $male = [
            'o', 'p', 'pater', 'otec', 'mons', 'msgr', 'monsignor', 'biskup', 'arcibiskup',
            'kardinal', 'kard', 'vladyka', 'farar', 'knaz', 'don', 'brat', 'br', 'kaplan',
            'dekan', 'jerej', 'protojerej', 'diakon', 'pastor', 'pan',
        ];
        foreach (explode(' ', PersonName::normalize($prefix)) as $token) {
            if (in_array($token, $male, true)) {
                return true;
            }
        }

        return false;
    }

    private function accents(string $text): int
    {
        return strlen($text) - mb_strlen($text);
    }

    private function load(): void
    {
        if ($this->forms !== null) {
            return;
        }
        $this->forms = [];
        $this->surnames = [];
        $this->baseSurnames = [];
        $this->firsts = [];
        $this->baseNames = [];

        foreach (DB::table('persons')->get(['id', 'first_name', 'last_name']) as $person) {
            $this->add($person->id, $person->first_name, $person->last_name);
        }
        foreach (DB::table('person_aliases')->get(['person_id', 'name']) as $alias) {
            $parts = explode(' ', $alias->name, 2);
            if (count($parts) === 2) {
                $this->addForms($alias->person_id, $parts[0], $parts[1]);
            }
        }
    }

    private function add(int $id, string $first, string $last): void
    {
        $this->addForms($id, $first, $last);
        $this->firsts[$id] = PersonName::normalize($first);
        $this->baseNames[$id] = PersonName::normalize($first.' '.$last);

        $surname = PersonName::normalize($last);
        if ($surname !== '') {
            $this->baseSurnames[$surname] = true;
        }
        if (strlen($surname) >= 4 && ! str_contains($surname, ' ') && ! PersonName::isFirstName($surname)
            && ! in_array($surname, config('persons.ambiguous_surnames', []), true)) {
            foreach ($this->inflector->forms($first, $last) as $form) {
                $this->surnames[substr($form, strrpos($form, ' ') + 1)][$id] = true;
            }
        }
    }

    private function addForms(int $id, string $first, string $last): void
    {
        $base = PersonName::normalize($first.' '.$last);
        $this->forms[$base][$id] = true;
        foreach ($this->inflector->forms($first, $last) as $form) {
            $this->forms[$form][$id] ??= false;
        }
    }
}
