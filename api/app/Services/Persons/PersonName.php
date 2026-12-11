<?php

namespace App\Services\Persons;

use Illuminate\Support\Str;

/**
 * Rozbor mena z voľného textu: tituly a rehoľné skratky stoja mimo mena,
 * a to, čo ostane, musí vyzerať ako meno človeka — inak vráti null
 * (svätci, pápeži, kapely, združenia, samotné krstné mená).
 */
final class PersonName
{
    private const PREFIXES = [
        'mons', 'msgr', 'monsignor', 'prof', 'doc', 'dr', 'drhab', 'hab', 'mgr', 'magr', 'art', 'ing', 'arch', 'mudr',
        'mvdr', 'judr', 'phdr', 'paeddr', 'pharmdr', 'rndr', 'thdr', 'thlic', 'phlic', 'iclic', 'icdr', 'thmgr', 'sth',
        'stl', 'std', 'bc', 'dipl', 'akad', 'p', 'o', 'pater', 'otec', 'brat', 'br', 'sestra', 'sr', 's', 'don', 'dp',
        'vdp', 'vladyka', 'kardinal', 'kard', 'biskup', 'arcibiskup', 'metropolita', 'pomocny', 'diecezny', 'nuncius',
        'apostolsky', 'farar', 'farska', 'kaplan', 'knaz', 'jerej', 'protojerej', 'diakon', 'pastor', 'kazatel',
        'zborovy', 'generalny', 'dekan', 'senior', 'seniorka', 'presbyter', 'rev', 'fr', 'pan', 'pani', 'host', 'mjr',
        'plk', 'pplk', 'gen', 'kpt', 'por', 'novoknaz', 'rehoľnik', 'reholnik', 'rehoľna', 'reholna', 'icmgr',
        'bratislavsky', 'nitriansky', 'zilinsky', 'spissky', 'kosicky', 'presovsky', 'trnavsky', 'roznavsky',
        'banskobystricky',
    ];

    private const SUFFIXES = [
        'sj', 'svd', 'ofm', 'ofmconv', 'ofmcap', 'op', 'sdb', 'cssr', 'opraem', 'osbm', 'ocd', 'osa', 'scj', 'sm',
        'sscc', 'csma', 'mi', 'fma', 'dm', 'cm', 'csc', 'drsc', 'phd', 'thd', 'artd', 'mph', 'mba', 'llm', 'dis',
        'lsosf', 'osf', 'sds', 'mic', 'sp', 'ofs', 'th', 'ph', 'd', 'jr', 'ml', 'st', 'sen', 'dr', 'h', 'c', 'mim',
        'prof', 'ssps', 'csfn', 'fsp', 'mc', 'ofmcappuc',
    ];

    /** Pred menom svätec alebo pápež — o takých sa na podujatí hovorí, nepôsobia na ňom. */
    private const SAINTLY = [
        'sv', 'svaty', 'svata', 'svateho', 'svatej', 'bl', 'blahoslaveny', 'blahoslavena', 'blahoslaveneho', 'ctihodny',
        'bozi', 'boziehо', 'sluzobnik', 'sluzobnica', 'panna', 'panny', 'prorok', 'apostol', 'papez', 'papeza',
    ];

    private const NOT_A_PERSON = [
        'spolocenstvo', 'band', 'kapela', 'zbor', 'spevokol', 'farnost', 'zdruzenie', 'radio', 'televizia', 'tv',
        'travel', 'group', 'crew', 'music', 'nadacia', 'bratia', 'sestry', 'tim', 'team', 'cirkev', 'dieceza',
        'arcidieceza', 'eparchia', 'rehola', 'komunita', 'hnutie', 'kostol', 'chram', 'centrum', 'dom', 'mesto',
        'obec', 'univerzita', 'fakulta', 'skola', 'charita', 'quo', 'vadis', 'kristus', 'jezis', 'jezisko', 'boh',
        'duch', 'otca', 'syna', 'vsetci', 'rodina', 'manzelia', 'rodinka', 'orchester', 'subor', 'choir', 'worship',
        'ministries', 'church', 'slovensko', 'slovenska', 'konferencia', 'biskupov', 'redakcia', 'agentura',
        'duo', 'trio', 'kvarteto', 'kvinteto', 'ansambel',
    ];

    private const PARTICLES = ['van', 'von', 'de', 'del', 'da', 'di', 'der', 'le', 'la', 'z', 'ze', 'zo'];

    public function __construct(
        public readonly string $first,
        public readonly string $last,
        public readonly ?string $prefix = null,
        public readonly ?string $suffix = null,
    ) {}

    public function full(): string
    {
        return trim($this->first.' '.$this->last);
    }

    public function normalized(): string
    {
        return self::normalize($this->full());
    }

    /** Krstné meno je len iniciála („J. Haľko") — osoba sa z toho nezakladá. */
    public function isInitial(): bool
    {
        return mb_strlen(rtrim($this->first, '.')) === 1;
    }

    /** Malé písmená bez diakritiky a interpunkcie — podoba na porovnávanie. */
    public static function normalize(string $text): string
    {
        $ascii = Str::lower(Str::ascii(self::fold($text)));
        // Apostrof namiesto mäkčeňa („Hal'ko") nesmie roztrhnúť slovo medzerou.
        $ascii = (string) preg_replace("~(?<=[a-z])['’](?=[a-z])~", '', $ascii);

        return trim((string) preg_replace('~[^a-z0-9]+~', ' ', $ascii));
    }

    /** Ozdobné písmená z plagátov a rozložená diakritika na obyčajné znaky. */
    public static function fold(string $text): string
    {
        return class_exists(\Normalizer::class) ? (\Normalizer::normalize($text, \Normalizer::FORM_KC) ?: $text) : $text;
    }

    public static function isFirstName(string $word): bool
    {
        static $names = null;
        $names ??= array_flip([...config('persons.male_names', []), ...config('persons.female_names', [])]);

        return isset($names[self::normalize($word)]);
    }

    public static function parse(?string $raw): ?self
    {
        $raw = trim((string) preg_replace('~\s+~u', ' ', self::fold((string) $raw)));
        // „(1885 – 1961)", „(SK)", „(husle)".
        $raw = trim((string) preg_replace('~\([^)]*\)?~u', ' ', $raw));
        if ($raw === '' || mb_strlen($raw) > 120 || preg_match('~[\d@/\\\\+&:;!?]| a | and ~u', $raw)) {
            return null;
        }

        // Tituly za čiarkou: „Ján Novák, PhD., SJ".
        $segments = array_map('trim', explode(',', $raw));
        $main = array_shift($segments);
        $suffix = [];
        foreach ($segments as $segment) {
            foreach (preg_split('~\s+~u', $segment, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
                if (! self::isSuffix($token)) {
                    return null;
                }
                $suffix[] = $token;
            }
        }

        // „Mons.Haľko", „doc.PhDr." — za bodkou skratky chýba medzera.
        $main = (string) preg_replace('~\.(?=\p{L}{2})~u', '. ', $main);
        $main = (string) preg_replace('~(?<=\b\p{Lu}\.)(?=\p{Lu})~u', ' ', $main);
        $tokens = preg_split('~\s+~u', $main, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // „s Petrom Novákom" — malé písmeno bez bodky je predložka, nie „sestra".
        while (count($tokens) > 2 && in_array($tokens[0], ['s', 'so', 'o', 'u', 'k', 'ku'], true)) {
            array_shift($tokens);
        }

        $prefix = [];
        while ($tokens !== []) {
            $key = str_replace(' ', '', self::normalize($tokens[0]));
            if (in_array($key, self::SAINTLY, true)) {
                return null;
            }
            // Jedno veľké písmeno s bodkou pred priezviskom je iniciála
            // („S. Zvolenský"), nie „sestra" či „otec".
            if (count($tokens) === 2 && preg_match('~^\p{Lu}\.$~u', $tokens[0]) && ! in_array($key, ['o', 'p'], true)) {
                break;
            }
            if (! in_array($key, self::PREFIXES, true) || (self::isFirstName($tokens[0]) && $key !== 'don')) {
                break;
            }
            $prefix[] = array_shift($tokens);
        }

        // Panovnícke číslo („Ján Pavol II.") — inak by prešlo ako rehoľná skratka.
        if (preg_grep('~^[IVXL]{2,}\.?$~', $tokens) !== []) {
            return null;
        }

        while (count($tokens) > 2 && self::isSuffix(end($tokens))) {
            array_unshift($suffix, array_pop($tokens));
        }

        // „páter Zahoránsky SJ" — po titule ostalo len priezvisko a rehoľná skratka.
        if (count($tokens) === 2 && preg_match('~^\p{Lu}+\.?$~u', $tokens[1])
            && in_array(self::normalize($tokens[1]), self::SUFFIXES, true)) {
            return null;
        }

        if (count($tokens) < 2 || count($tokens) > 4) {
            return null;
        }

        $allCaps = mb_strtoupper(implode(' ', $tokens)) === implode(' ', $tokens);
        // „TF KU“ je skratka fakulty, nie meno.
        if ($allCaps && max(array_map('mb_strlen', $tokens)) <= 2) {
            return null;
        }
        foreach ($tokens as $i => $token) {
            $key = self::normalize($token);
            if (in_array($key, self::NOT_A_PERSON, true) || in_array($key, self::SAINTLY, true)) {
                return null;
            }
            // Panovnícke číslo: „Lev XIV", „Pavol II".
            if (preg_match('~^[IVXL]{2,}\.?$~', $token)) {
                return null;
            }
            if ($i > 0 && $i < count($tokens) - 1 && in_array($token, self::PARTICLES, true)) {
                continue;
            }
            if (mb_strlen($token) > 1 && mb_strtoupper($token) === $token && preg_match('~\p{L}{2}~u', $token)
                && ($allCaps || $i === count($tokens) - 1)) {
                $token = mb_convert_case($token, MB_CASE_TITLE);
                $tokens[$i] = $token;
            }
            $initial = $i === 0 && preg_match('~^\p{Lu}\.$~u', $token);
            if (! $initial && ! preg_match('~^\p{Lu}[\p{Ll}\'’]+(?:-\p{Lu}[\p{Ll}\'’]+)*$|^(?:Mc|Mac|O\'|De|Di|La|Le)\p{Lu}\p{Ll}+$~u', $token)) {
                return null;
            }
        }

        // „Steinerovci" sú rodina, nie meno jednej osoby.
        if (preg_match('~ovci$~u', (string) end($tokens))) {
            return null;
        }

        $first = array_shift($tokens);
        $name = new self(
            $first,
            implode(' ', $tokens),
            $prefix === [] ? null : mb_substr(implode(' ', $prefix), 0, 80),
            $suffix === [] ? null : mb_substr(implode(' ', $suffix), 0, 80),
        );

        return in_array($name->normalized(), config('persons.never', []), true) ? null : $name;
    }

    private static function isSuffix(string $token): bool
    {
        $key = str_replace(' ', '', self::normalize($token));

        return in_array($key, self::SUFFIXES, true) || preg_match('~^[A-Z][A-Za-z]?[A-Z]{1,5}\.?$~', $token) === 1;
    }
}
