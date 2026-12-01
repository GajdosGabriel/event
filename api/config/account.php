<?php

/*
|--------------------------------------------------------------------------
| Napojenie na Account
|--------------------------------------------------------------------------
|
| Account je centrálna evidencia firiem (IČO, DIČ, IČ DPH, sídlo, banka)
| spoločná pre viacero projektov. Event si drží iba väzbu — stĺpec
| `organizations.account_uuid`. Fakturačné údaje sa tu NEUKLADAJÚ,
| čítajú sa cez AccountClient a držia v cache.
|
| Bez `ACCOUNT_TOKEN` je celé napojenie ticho vypnuté a Event funguje
| ako doteraz — organizácia sa uloží len lokálne.
|
| Adresa je per prostredie: lokálne `http://account.local`, na produkcii
| `https://account.zastavy-vlajky.sk`. Token aj webhook secret patria vždy
| k tej inštancii, ktorú udáva `ACCOUNT_URL` — sú to samostatné databázy.
|
|   ACCOUNT_URL=https://account.zastavy-vlajky.sk
|   ACCOUNT_TOKEN=acc_xxxxxxxxxxxxxxxx
|   ACCOUNT_WEBHOOK_SECRET=whsec_xxxxxxxx
|
*/

return [
    'url' => rtrim((string) env('ACCOUNT_URL', 'http://account.local'), '/'),
    'token' => env('ACCOUNT_TOKEN'),
    'webhook_secret' => env('ACCOUNT_WEBHOOK_SECRET'),

    // Zápis do Accountu ide okamžite a natvrdo — žiadna fronta, žiadny retry.
    // Keď si niekto lokálne prehodí `ACCOUNT_URL` na produkciu (alebo si skopíruje
    // produkčný `.env`), vzniknú v živej evidencii firiem testovacie záznamy,
    // ktoré vidia všetky ostatné projekty. Mimo produkcie preto zápis do
    // vzdialenej inštancie treba potvrdiť. Čítanie zostáva voľné — pozrieť sa
    // do produkčného Accountu pri ladení je legitímne.
    'allow_remote_writes' => (bool) env('ACCOUNT_ALLOW_REMOTE_WRITES', false),

    // Timeout schválne krátky — Account nesmie brzdiť Event.
    'timeout' => (int) env('ACCOUNT_TIMEOUT', 4),

    // Zápisy do Emailingu idú z fronty a z konzoly, nikto na ne nečaká.
    // Prvé volanie po nečinnosti sa do 4 sekúnd nemusí zmestiť.
    'mailing_timeout' => (int) env('ACCOUNT_MAILING_TIMEOUT', 15),

    // Vyhľadanie IČO je iná disciplína: Account pri ňom čaká na štátny register
    // (RPO/ARES) a sám si dáva 10 sekúnd. So spoločným 4-sekundovým stropom by
    // Event spojenie utínal skôr, než register stihne odpovedať — a hlásil by
    // „register je nedostupný“, hoci údaje sa práve našli.
    'lookup_timeout' => (int) env('ACCOUNT_LOOKUP_TIMEOUT', 15),

    // Koľko pokusov dostane jedno vyhľadanie. Prvé volanie po dlhšej
    // nečinnosti Account iba prebúdza a vie sa doň nezmestiť; register
    // však medzitým odpovie a Account si výsledok uloží, takže druhý
    // pokus príde obratom. Bez neho používateľ vidí „register neodpovedal“
    // a IČO zadáva druhý raz ručne.
    'lookup_attempts' => (int) env('ACCOUNT_LOOKUP_ATTEMPTS', 2),

    /*
    | Komunikácia s klientmi cez Account
    |
    | Zapnuté: e-maily kanálom (oslovenie, overenie kontaktu, prevzatie,
    | pozvánka) odchádzajú cez schránku Eventu v Accounte. Odpovede
    | a nedoručené správy sa vracajú webhookom (`message.*`) a zapíšu sa
    | do `canal_emails` – ručné `app:canal-email` už netreba.
    |
    | Vypnuté (predvolené): posiela sa ako doteraz cez lokálne SMTP.
    | Zapnúť až keď má Event v Accounte schránku a token má `messages:write`.
    */
    'messaging' => (bool) env('ACCOUNT_MESSAGING', false),

    /*
    | Emailing (kampane a automatizácie) v Accounte
    |
    | Zapnuté: Event hlási udalosti registrácií (registrácia, zrušenie,
    | koniec podujatia) a ponuky prevzatia nespravovaných kanálov (pred
    | akciou, prah zobrazení, po akcii – app:canal-outreach) a kampane na ne
    | sa nastavujú v Accounte v menu Emailing. Zoznam udalostí pošle `php artisan emailing:register-triggers`
    | (pri nasadení). Token potrebuje `mailing:write`.
    */
    'mailing' => (bool) env('ACCOUNT_MAILING', false),

    'cache' => [
        // Firemné údaje sa menia zriedka; cache invaliduje webhook.
        'organization_ttl' => (int) env('ACCOUNT_ORGANIZATION_TTL', 3600),
        // Ako dlho smieme použiť poslednú známu hodnotu, keď Account nebeží.
        'stale_ttl' => (int) env('ACCOUNT_STALE_TTL', 7 * 24 * 3600),
    ],
];
