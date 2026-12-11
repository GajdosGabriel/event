<?php

namespace App\Services\Persons;

use App\Enums\PersonRole;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Kto na podujatí pôsobí. Zdroje, od najspoľahlivejšieho:
 *
 * 1. mená, ktoré z pozvánky či plagátu vybrala AI už pri importe
 *    (`meta…persons`) — rolu z ich popisu určí RoleClassifier,
 * 2. známe osoby v názve, texte a prepise plagátu, aj v páde,
 * 3. neznáme mená za slovom, ktoré rolu pomenúva („celebruje …", „hosť: …"),
 *    a priezvisko s oslovením („o. Kuffa").
 *
 * Všetko je bez platených volaní; AI nad plagátmi budúcich podujatí robí
 * zvlášť PersonAiExtractor. Ručné zásahy (pridanie, odobratie) sa neprepisujú.
 */
class PersonDetector
{
    /** Zdroje, ktoré prepočet nahrádza. `ai` a `manual` ostávajú. */
    private const RULE_SOURCES = ['meta', 'title', 'body', 'poster'];

    /** Slová, po ktorých v texte nasleduje meno účinkujúceho. */
    private const CUE = '(?:(?:hlavn(?:ý|ým) )?celebrant(?:om)?|celebruje|celebrovať bude|kazateľ(?:om|ka)?|slovom poslúži|božie slovo|prednáša|prednášajúc[ia]|prednáška|lektor(?:ka)?|rečník|hudobný hosť|špeciálny hosť|hosť(?:om)?|hostia|moderuje|moderátor(?:ka)?|účinkuj(?:e|ú|úci)|vystúpi|vystúpia|spieva|organ|diriguje|duchovnú obnovu (?:po)?vedie|povedie|exercitátor)';

    private const TITLES = '(?:(?:Mons|Msgr|prof|doc|Dr|PhDr|ThDr|PaedDr|Mgr|Ing|MUDr|JUDr|PhLic|ThLic|ICLic|Bc|P|o|br|sr|dp)\.\s*|(?:brat|sestra|farár|otec|pastor|biskup|arcibiskup|vladyka|don|kardinál|kňaz) )*';

    private const NAME = '\p{Lu}[\p{Ll}\'’]+(?:-\p{Lu}\p{Ll}+)? \p{Lu}[\p{Ll}\'’]+(?:-\p{Lu}\p{Ll}+)?';

    /** Riadok o autorovi piesne či technickom štábe — na podujatí nepôsobí. */
    private const CREDIT_LINE = '~^\W*(?:foto\w*|kamera|strih|grafika|pieseň|text a hudba|hudba a text|autor (?:textu|piesne|hudby)|technická (?:podpora|spolupráca))\b[^:]{0,30}:~iu';

    /** Nadpis, od ktorého prevzatá stránka už vypisuje cudzie podujatia. */
    private const OTHER_EVENTS = '~^(?:ďalšie podujatia|zobraziť všetky podujatia|podujatia\s+[—–-]\s+.{0,30}|súvisiace (?:podujatia|články|správy)|mohlo by vás (?:tiež )?zaujímať|odporúčané podujatia)\s*:?$~imu';

    private ?int $canalId = null;

    private readonly CoupleReader $couples;

    public function __construct(
        private readonly PersonRegistry $registry,
        private readonly RoleClassifier $classifier = new RoleClassifier,
        private readonly NameInflector $inflector = new NameInflector,
    ) {
        $this->couples = new CoupleReader($inflector, $registry);
    }

    /**
     * Rozpozná osoby podujatia a zosúladí väzby. Nezmenený text sa preskočí.
     *
     * @return array{changed: bool, linked: int}
     */
    public function detect(Event $event, bool $force = false): array
    {
        $sources = $this->sources($event);
        $hash = md5(json_encode($sources));

        if (! $force && $event->persons_hash === $hash) {
            $this->mark($event, []);

            return ['changed' => false, 'linked' => 0];
        }
        $textChanged = $event->persons_hash !== null && $event->persons_hash !== $hash;

        $this->canalId = $event->canal_id ? (int) $event->canal_id : null;
        $sources['body'] = $this->withoutBoilerplate($event, $sources['body']);

        $found = [];
        $excluded = [];
        $this->fromMeta($sources, $found, $excluded);
        $this->fromCouples($sources, $found);
        $this->fromKnownNames($sources, $found, $excluded);
        $this->fromCues($sources, $found, $excluded);

        $this->store($event, $found, $textChanged);

        $state = ['persons_hash' => $hash];
        if ($textChanged) {
            $state['persons_ai_at'] = null;
        }
        $this->mark($event, $state);

        return ['changed' => true, 'linked' => count($found)];
    }

    /**
     * Texty, z ktorých sa osoby čítajú.
     *
     * @return array{title: string, body: string, poster: string, meta: list<array{name: string, description: string}>}
     */
    public function sources(Event $event): array
    {
        $meta = (array) $event->meta;
        $detected = [
            ...(array) data_get($meta, 'ai_detector.event_payload.persons', []),
            ...(array) data_get($meta, 'poster_upload.detected.persons', []),
        ];

        $persons = [];
        foreach ($detected as $person) {
            $name = is_array($person) ? ($person['meno'] ?? $person['name'] ?? null) : null;
            if (is_string($name) && trim($name) !== '') {
                $persons[] = ['name' => trim($name), 'description' => trim((string) ($person['description'] ?? ''))];
            }
        }

        $poster = collect([
            data_get($meta, 'import.poster_text'),
            data_get($meta, 'poster_upload.detected.poster_text'),
        ])->filter(fn ($text) => is_string($text))->implode("\n");

        return [
            'title' => PersonName::fold(trim((string) $event->name)),
            'body' => $this->plain((string) $event->body),
            'poster' => $this->plain($poster),
            'meta' => $persons,
        ];
    }

    /**
     * Pätička, ktorú kanál opakuje pod rôznymi podujatiami (podpis farára,
     * poďakovanie), nehovorí nič o tomto podujatí. Opakované termíny toho
     * istého podujatia sa nerátajú.
     */
    private function withoutBoilerplate(Event $event, string $body): string
    {
        if ($body === '' || ! $this->canalId) {
            return $body;
        }
        $others = DB::table('events')->where('canal_id', $this->canalId)->where('id', '<>', $event->id)
            ->where('name', '<>', (string) $event->name)->whereNull('deleted_at')
            ->orderByDesc('id')->limit(30)->get(['name', 'body'])->unique('name');
        $repeated = [];
        foreach ($others as $other) {
            foreach (array_unique(explode("\n", $this->plain((string) $other->body))) as $line) {
                $repeated[$line] = ($repeated[$line] ?? 0) + 1;
            }
        }

        return implode("\n", array_filter(explode("\n", $body), fn (string $line) => ($repeated[$line] ?? 0) < 3));
    }

    private function plain(string $html): string
    {
        $text = preg_replace('~<\s*(br|/p|/div|/li|/h\d|/tr)\b[^>]*>~i', "\n", $html);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xC2\xA0", ' ', PersonName::fold($text));
        $text = preg_replace('~(?:https?://|www\.)\S+~u', ' ', $text);

        $text = trim((string) preg_replace(['~[ \t]+~u', '~\s*\n\s*~u'], [' ', "\n"], (string) $text));

        $text = preg_split(self::OTHER_EVENTS, $text, 2)[0];

        return trim(implode("\n", array_filter(explode("\n", $text), fn (string $line) => ! preg_match(self::CREDIT_LINE, $line))));
    }

    private function fromMeta(array $sources, array &$found, array &$excluded): void
    {
        if ($sources['meta'] === []) {
            return;
        }
        $raw = ' '.PersonName::normalize($sources['title'].' '.$sources['body'].' '.$sources['poster']).' ';

        foreach ($this->splitCouples($sources['meta']) as $person) {
            $name = PersonName::parse($person['name']);
            if ($name === null) {
                continue;
            }
            // Meno, ktoré v dnešnom texte nie je (upravený popis, výmysel AI).
            $surname = PersonName::normalize($name->last);
            if (trim($sources['body'].$sources['poster']) !== ''
                && ! str_contains($raw, ' '.substr($surname, 0, max(3, strlen($surname) - 2)))) {
                continue;
            }
            $verdict = $this->classifier->fromDescription($person['description']);
            $id = $this->registry->resolve($name, $verdict['role'] !== null, $this->canalId);
            if ($id === null) {
                continue;
            }
            if ($verdict['role'] === null) {
                $excluded[$id] = true;

                continue;
            }
            $this->add($found, $id, $verdict['role'], 'meta', $verdict['confidence'], $person['name'], $person['description']);
        }
    }

    /** „Peter a Jana Steinerovci" v mene od AI sú dve osoby s tým istým popisom. */
    private function splitCouples(array $persons): array
    {
        $split = [];
        foreach ($persons as $person) {
            $names = collect($this->couples->find($person['name']))->flatMap(fn (array $couple) => $couple['names']);
            if ($names->isEmpty()) {
                $split[] = $person;

                continue;
            }
            foreach ($names as $name) {
                $split[] = ['name' => $name, 'description' => $person['description']];
            }
        }

        return $split;
    }

    /**
     * Manželia a rodiny: „Peter a Jana Steinerovci" sa zapíše ako dve osoby.
     * Samotné „manželia Steinerovci" len vtedy, keď register pozná práve
     * jedného muža a jednu ženu s tým priezviskom.
     */
    private function fromCouples(array $sources, array &$found): void
    {
        foreach (['title' => 75, 'poster' => 65, 'body' => 45] as $source => $plain) {
            foreach (explode("\n", $sources[$source]) as $line) {
                foreach ($this->couples->find($line) as $couple) {
                    $verdict = $this->classifier->fromContext(
                        substr($line, 0, $couple['offset']),
                        substr($line, $couple['offset'] + $couple['length']),
                    );
                    if ($verdict['excluded'] !== null) {
                        continue;
                    }
                    $ids = $couple['names'] === []
                        ? $this->registry->couple($couple['surname'])
                        : array_map(fn (string $raw) => $this->resolveSpouse($raw), $couple['names']);
                    foreach (array_filter($ids) as $id) {
                        $this->add($found, $id, $verdict['role'] ?? PersonRole::Participant, $source,
                            $verdict['role'] !== null ? $verdict['confidence'] : $plain, $couple['text']);
                    }
                }
            }
        }
    }

    /** Žena z páru môže byť v registri aj s neprechýleným priezviskom. */
    private function resolveSpouse(string $raw): ?int
    {
        $name = PersonName::parse($raw);
        if ($name === null) {
            return null;
        }
        $bare = preg_replace('~ová$~u', '', $name->last);

        return $this->registry->resolve($name, false)
            ?? ($bare !== $name->last ? $this->registry->resolve(new PersonName($name->first, $bare), false) : null)
            ?? $this->registry->resolve($name, true, $this->canalId);
    }

    private function fromKnownNames(array $sources, array &$found, array &$excluded): void
    {
        // Zdroj → istota, keď pri mene nič nepomenúva rolu. Meno v holom texte
        // článku býva aj len zmienka — pod verejný prah.
        foreach (['title' => 75, 'poster' => 65, 'body' => 45] as $source => $plain) {
            foreach (explode("\n", $sources[$source]) as $line) {
                foreach ($this->registry->scan($line) as $hit) {
                    $verdict = $this->classifier->fromContext(
                        substr($line, 0, $hit['offset']),
                        substr($line, $hit['offset'] + $hit['length']),
                    );
                    $id = $hit['id'];
                    if ($verdict['excluded'] !== null) {
                        continue;
                    }
                    if ($verdict['role'] !== null) {
                        $this->add($found, $id, $verdict['role'], $source, $verdict['confidence'], $hit['text']);
                    } elseif (! isset($excluded[$id])) {
                        $this->add($found, $id, PersonRole::Participant, $source, $plain, $hit['text']);
                    }
                }
            }
        }
    }

    private function fromCues(array $sources, array &$found, array &$excluded): void
    {
        $after = '~(?<![\p{L}])(?i:('.self::CUE.'))(?![\p{L}])\s*[:\-–—]?\s*'.self::TITLES.'('.self::NAME.')~u';
        $before = '~('.self::NAME.')\s*[\-–—,]\s*(?i:('.self::CUE.'))(?![\p{L}])~u';

        foreach (['title', 'poster', 'body'] as $source) {
            foreach (explode("\n", $sources[$source]) as $line) {
                $candidates = [];
                if (preg_match_all($after, $line, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $m) {
                        $candidates[] = [$m[2], $m[1]];
                    }
                }
                if (preg_match_all($before, $line, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $m) {
                        $candidates[] = [$m[1], $m[2]];
                    }
                }
                foreach ($candidates as [$raw, $cue]) {
                    $name = PersonName::parse($raw);
                    // Krstné meno (v základnom tvare, alebo v páde, ktorý sa dá
                    // spoľahlivo vrátiť) potvrdí, že ide o meno.
                    if ($name === null || ! PersonName::isFirstName($name->first)
                        && $this->inflector->nominative($name->first, $name->last) === null) {
                        continue;
                    }
                    $verdict = $this->classifier->fromContext($cue.' ', '');
                    if ($verdict['role'] === null) {
                        continue;
                    }
                    // Dvojslovný úsek z trojslovného mena už nájdenej osoby
                    // („Cyril Jaroslav" z „Cyril Jaroslav Brázda") nezakladá novú osobu.
                    if ($this->registry->isSubNameOf($name->normalized(), array_keys($found))) {
                        continue;
                    }
                    $id = $this->registry->resolve($name, true, $this->canalId);
                    if ($id !== null && ! isset($found[$id])) {
                        $this->add($found, $id, $verdict['role'], $source, 70, $raw);
                    }
                }
            }
        }

        // Priezvisko s oslovením v názve či na plagáte: „o. Kuffa", „Mons. J. Haľko".
        $honorific = '~(?<![\p{L}])(?:Mons\.|o\.|P\.|(?i:otec|pastor|vladyka|biskup|arcibiskup|kardinál|farár))\s*(?:(\p{Lu})\.\s*)?(\p{Lu}[\p{Ll}\'’]{3,})(?![\p{L}])(?! \p{Lu})~u';
        foreach (['title', 'poster'] as $source) {
            foreach (explode("\n", $sources[$source]) as $line) {
                if (! preg_match_all($honorific, $line, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
                    continue;
                }
                foreach ($matches as $m) {
                    $id = $this->registry->bySurname($m[2][0], PersonName::normalize($m[1][0] ?? ''));
                    if ($id === null || isset($found[$id]) || isset($excluded[$id])) {
                        continue;
                    }
                    $verdict = $this->classifier->fromContext(substr($line, 0, $m[0][1]), '');
                    if ($verdict['excluded'] === null) {
                        $this->add($found, $id, $verdict['role'] ?? PersonRole::Participant, $source, 65, $m[0][0]);
                    }
                }
            }
        }
    }

    /**
     * Jedna väzba na osobu: konkrétnejšia rola vyhráva nad všeobecnou, z dvoch
     * rovnako všeobecných tá s vyššou istotou.
     */
    private function add(array &$found, int $id, PersonRole $role, string $source, int $confidence, string $matched, ?string $label = null): void
    {
        $new = [
            'role' => $role,
            'role_label' => $this->label($label),
            'source' => $source,
            'confidence' => $confidence,
            'matched_text' => Str::limit($matched, 147),
        ];
        $old = $found[$id] ?? null;
        if ($old === null) {
            $found[$id] = $new;

            return;
        }

        $generic = [PersonRole::Participant, PersonRole::Organizer];
        $better = in_array($old['role'], $generic, true) && ! in_array($role, $generic, true)
            || ! in_array($role, $generic, true) && $role->priority() < $old['role']->priority() && $confidence >= $old['confidence']
            || $role === $old['role'] && $confidence > $old['confidence'];

        if ($better) {
            $new['role_label'] ??= $old['role_label'];
            $new['confidence'] = max($confidence, $old['confidence']);
            $found[$id] = $new;
        } else {
            $found[$id]['role_label'] ??= $new['role_label'];
            $found[$id]['confidence'] = max($confidence, $old['confidence']);
        }
    }

    /** Popis roly bez kontaktov — telefón ani e-mail k osobe neukladáme. */
    private function label(?string $label): ?string
    {
        $label = trim((string) preg_replace('~\S*@\S+|\+?\d[\d /]{6,}\d~u', '', (string) $label), " \t,;:.-");

        return $label === '' ? null : Str::limit($label, 147);
    }

    private function store(Event $event, array $found, bool $textChanged): void
    {
        DB::transaction(function () use ($event, $found, $textChanged) {
            $ignored = DB::table('persons')->whereIn('id', array_keys($found))->whereNotNull('ignored_at')->pluck('id')->all();
            $found = array_diff_key($found, array_flip($ignored));

            // Pri zmenenom texte neplatia ani staré závery AI.
            $replaceable = $textChanged ? [...self::RULE_SOURCES, 'ai'] : self::RULE_SOURCES;
            DB::table('event_person')->where('event_id', $event->id)->whereNull('removed_at')
                ->whereIn('source', $replaceable)->whereNotIn('person_id', array_keys($found))->delete();

            $kept = DB::table('event_person')->where('event_id', $event->id)
                ->where(fn ($q) => $q->where('source', 'manual')->orWhereNotNull('removed_at'))
                ->pluck('person_id')->all();

            $now = now();
            $rows = [];
            foreach (array_diff_key($found, array_flip($kept)) as $personId => $link) {
                $rows[] = [
                    'event_id' => $event->id,
                    'person_id' => $personId,
                    'role' => $link['role']->value,
                    'role_label' => $link['role_label'],
                    'source' => $link['source'],
                    'confidence' => $link['confidence'],
                    'matched_text' => $link['matched_text'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($rows !== []) {
                DB::table('event_person')->upsert($rows, ['event_id', 'person_id'],
                    ['role', 'role_label', 'source', 'confidence', 'matched_text', 'updated_at']);
            }
        });
    }

    /** Cez query builder, aby kontrola neposunula `updated_at` podujatia. */
    private function mark(Event $event, array $state): void
    {
        $state['persons_checked_at'] = now();
        DB::table('events')->where('id', $event->id)->update($state);
        foreach ($state as $key => $value) {
            $event->setAttribute($key, $value);
            $event->syncOriginalAttribute($key);
        }
    }
}
