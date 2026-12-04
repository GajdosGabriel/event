<?php

namespace App\Services\Persons;

use App\Enums\PersonRole;
use Illuminate\Support\Str;

/**
 * Rozhoduje, či človek uvedený v pozvánke na podujatí naozaj pôsobí, a v akej
 * úlohe. Pozvánky menujú aj autora fotografie, informátora agentúry, kontakt
 * na prihlásenie, pápeža, ktorý niekoho vymenoval, či biskupa, ktorého výročie
 * sa pripomína — tí medzi osoby podujatia nepatria.
 *
 * Všetky vzory bežia nad textom bez diakritiky a malými písmenami.
 */
class RoleClassifier
{
    public const CREDIT = 'credit';

    public const CONTACT = 'contact';

    public const SUBJECT = 'subject';

    /** Vždy vylučuje, aj keby popis obsahoval aj inú rolu. */
    private const CREDIT_PATTERN = '~\b(autor(ka)? (fotk|fotografi|foto|snimk|clank)\w*|fotograf(ka)?\b|foto\b|informoval\w*|informator\w*|informuje|pridal\w*|redaktor(ka)? (tk|agentur)\w*|zdroj (informaci|spravy)|tk kbs|hovor(ca|kyna) (tk )?kbs)~';

    /** O osobe sa len hovorí — platí, aj keby popis spomínal nejakú rolu. */
    private const ONLY_MENTIONED = '~\b((dalsi\w*|suvisiac\w+) podujat\w*|(pri|medzi) dalsi\w+|spomenut\w*|citovan\w+|citatu|vyroku|pripominan\w+|skladatel\w*|autor(ka)? (diel\w*|hudby|piesne|prekladu)|svaty otec|bozi sluh\w*|pozostatk\w+|vtedajsi\w*|meno nesie|nesu jeho meno|jeho odkaz|postava v)~';

    /** Rola na podujatí — poradie určuje, ktorá vyhrá. */
    private const ROLES = [
        'celebrant' => '~\b(celebr\w+|koncelebr\w+|slavit\w* (svat\w+ )?(omsu|liturgi\w+)|bude (slavit|sluzit)|sluzi(t)? (svat\w+ )?(omsu|liturgi\w+)|vysvatitel|svatitel|konsekrator|predsed(a|at|ajuci) (slavnost|liturgi|bohosluzb|omsi)\w*|bude predsedat)~',
        'preacher' => '~\b(kazatel\w*|kazen\w*|kaze\b|homil\w+|prihovor\w*|slovom? (bozim|boze)|bozie slovo|slovom posluzi|posluzi (bozim )?slovom|zvest\w* slova|exercit\w+|duchovn(u|ej|a) obnov\w+ (vedie|povedie)|ved(ie|uci|uca) duchovn\w+ (obnov|cvicen)\w*)~',
        'speaker' => '~\b(prednas\w+|predn\b|rec(nik|nicka|nici)\w*|lektor\w*|referuj\w*|referent\w*|panelist\w*|diskutuj\w*|diskutant\w*|ucastni\w+ diskusie|svedectvo|svedcit|prezentuj\w*|predstavi (knihu|svoju)|uvedie (knihu|vystavu)|kurator\w*|autor(ka)? (knihy|vystavy|publikacie))~',
        'moderator' => '~\bmoder(ator|uje|ovat|atorka|atorom)\w*~',
        'leader' => '~\b(vedie\b|povedie|veduc(i|a) (chval|kurzu|duchovn|modlitb|workshop|seminar|tim|puti|stretnut|tabor)\w*|animator\w*|sprevadz\w+|sprievodc\w+|lider\w*|skolitel\w*|kou?c\b|terapeut\w*|facilitator\w*)~',
        'performer' => '~\b(ucinkuj\w+|vystupi\w*|vystupen\w+|spev\w*|speva(k|cka|ci)\w*|sopran\w*|tenor\w*|baryton\w*|bas\b|organist\w*|organ\b|husl\w+|viola|violoncel\w*|cello|flaut\w*|klavir\w*|gitar\w*|bicie|cembal\w*|trubk\w*|hudob\w+ (host|sprievod|skupin)\w*|hudobni(k|cka)\w*|interpret\w*|dirigent\w*|zbormajst\w*|here(c|cka)\w*|recit\w+|koncert\w*|umelecky (veduci|prednes)|chval(y|ami|ach)\b|zahra\w*|zaspiev\w*|dramaturg\w*)~',
        'guest' => '~\b(host(om|ka|ia|kou)?\b|pozvanie prijal\w*|specialny host|navstivi|hlavny rec\w+)~',
    ];

    private const CONTACT_PATTERN = '~\b(kontakt\w*|informacie\b|blizsie info\w*|prihlas(ky|ovanie|it)\w*|zodpoved(a|ny|na) za|koordinator\w*|registraci\w*|objednavk\w*)~';

    private const ORGANIZER_PATTERN = '~\b(organizator\w*|organizuj\w+|usporiadatel\w*|pozyva(juci)?\b|garant)~';

    private const SUBJECT_PATTERN = '~\b(svat(ec|ica|ci)\b|svaty otec|blahoslaven\w*|mucenik\w*|bozi sluzobnik|patron\w*|vyroc\w+|pamiatk\w+|umrt\w+|zosnul\w+|nebohy|narodil|zil v rokoch|odkaz\w* (osobnosti|zivota)|ktor(ej|eho) .*(pripomin|osobnost|zivot)\w*|spomin\w+|meno nesie|nesu jeho meno|pomenovan\w+|uveden(a|y) v nazve|postava\b|zakladatel\w*|vymenoval\w*|menoval\w*|doterajs\w+|predchodc\w+|byvaly\b|prorok\w*|ucenik\w*|evanjelista|papez(?! .*celebr)|relikvi\w+|ostatk\w+|hlavna postava|pribeh|odsudeny v roku)~';

    /**
     * Rola z popisu, ktorý k menu priradila AI pri importe („Hlavný celebrant",
     * „Autor fotografie"). Neznámy popis (len funkcia či titul) znamená účastníka.
     *
     * @return array{role: PersonRole|null, excluded: string|null, confidence: int}
     */
    public function fromDescription(?string $description): array
    {
        $text = $this->prepare((string) $description);

        if ($text !== '' && preg_match(self::CREDIT_PATTERN, $text)) {
            return $this->excluded(self::CREDIT);
        }
        if (preg_match(self::ONLY_MENTIONED, $text)) {
            return $this->excluded(self::SUBJECT);
        }
        if (preg_match('~\b(manzel(ka)?|syn|dcera|matka|otec rodiny|dieta) (\w+ )?(ktor|mucenik)~', $text)) {
            return $this->excluded(self::SUBJECT);
        }

        $role = $this->firstRole($text);
        // „Jeho meno nesie katedrála", „výročie úmrtia" — nežijúci predmet
        // spomienky; rola v tej istej vete („celebrant pri výročí") má prednosť.
        if ($role !== null) {
            return $this->found($role, 90);
        }
        if (preg_match(self::SUBJECT_PATTERN, $text)) {
            return $this->excluded(self::SUBJECT);
        }
        if (preg_match(self::CONTACT_PATTERN, $text)) {
            return $this->excluded(self::CONTACT);
        }
        if (preg_match(self::ORGANIZER_PATTERN, $text)) {
            return $this->found(PersonRole::Organizer, 80);
        }

        return $this->found(PersonRole::Participant, $text === '' ? 60 : 65);
    }

    /**
     * Rola z okolia mena v texte. `$left` je text pred menom, `$right` za ním
     * (oboje len z toho istého riadku). Bez náznaku vráti rolu null.
     *
     * @return array{role: PersonRole|null, excluded: string|null, confidence: int}
     */
    public function fromContext(string $left, string $right): array
    {
        $left = $this->prepare($left);
        $right = $this->prepare($right);

        // Podpis pod fotkou či správou stojí tesne pred menom (alebo za ním).
        if (preg_match('~\b(foto\w*|snimk\w*|autor(ka)? (fot\w*|snim\w*|clank\w*|textu)|informoval\w*|spracoval\w*|zdroj|redakcia|tk kbs|pridal\w*( akciu)?)\s*[:\-]?\s*(\w+ ){0,2}$~', $left)
            || preg_match('~^\s*[,\-]?\s*(\(?foto|informoval\w*)~', $right)) {
            return $this->excluded(self::CREDIT);
        }
        // Svätec tesne pred menom, výročie či pamiatka krátko pred ním.
        if (preg_match('~\b(sv|svat(y|a|eho|ej|emu)|bl|blahoslaven\w+|papez\w*)\.?\s*(otec |otca )?$~', $left)
            || preg_match('~\b(vyroci\w+|pamiatk\w+|spomienk\w+ na|umrti\w+|ostatk\w+|relikvi\w+|meno|odkaz\w*)\b[^.]{0,45}$~', $left)
            && $this->firstRole(substr($left, -45)) === null) {
            return $this->excluded(self::SUBJECT);
        }
        if (preg_match('~\b(kontakt\w*|info\w*|prihlas\w+|tel|mobil|mail)\b[^.]{0,30}$~', $left)
            || preg_match('~^[^.]{0,20}(\+421|\b09\d\d|@|\btel\b|\bmobil\b)~', $right)) {
            return $this->excluded(self::CONTACT);
        }

        // Najbližšie slovo pred menom; ak niet, tesne za ním („X – prednáša").
        $role = $this->nearestRole($left) ?? $this->firstRole(mb_substr($right, 0, 50));
        if ($role !== null) {
            return $this->found($role, 80);
        }
        if (preg_match('~\b(vymenoval\w*|doterajs\w+|predchodc\w+|zakladatel\w*|kniha od|podla)\b[^.]{0,30}$~', $left)) {
            return $this->excluded(self::SUBJECT);
        }

        return ['role' => null, 'excluded' => null, 'confidence' => 0];
    }

    private function firstRole(string $text): ?PersonRole
    {
        foreach (self::ROLES as $role => $pattern) {
            if (preg_match($pattern, $text)) {
                return PersonRole::from($role);
            }
        }

        return null;
    }

    /** Pri viacerých rolách pred menom platí tá, ktorá stojí k nemu najbližšie. */
    private function nearestRole(string $text): ?PersonRole
    {
        $text = mb_substr($text, -70);
        $best = null;
        $position = -1;
        foreach (self::ROLES as $role => $pattern) {
            if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
                $last = end($matches[0])[1];
                if ($last > $position) {
                    [$best, $position] = [PersonRole::from($role), $last];
                }
            }
        }

        return $best;
    }

    private function prepare(string $text): string
    {
        $ascii = strtolower(Str::ascii(PersonName::fold($text)));

        return trim((string) preg_replace('~\s+~', ' ', $ascii));
    }

    /** @return array{role: PersonRole, excluded: null, confidence: int} */
    private function found(PersonRole $role, int $confidence): array
    {
        return ['role' => $role, 'excluded' => null, 'confidence' => $confidence];
    }

    /** @return array{role: null, excluded: string, confidence: int} */
    private function excluded(string $why): array
    {
        return ['role' => null, 'excluded' => $why, 'confidence' => 0];
    }
}
