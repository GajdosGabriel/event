<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
    ],

    // Web Push (VAPID) pripomienky pred začiatkom live oznamov / webinárov.
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', env('APP_URL', 'https://tixio.eu')),
    ],

    // Cloudflare Turnstile pred registráciou a zabudnutým heslom
    // (App\Services\Security\Turnstile). Prázdny kľúč = vypnuté.
    'turnstile' => [
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'facebook' => [
        'app_id' => env('FACEBOOK_APP_ID'),
        'app_secret' => env('FACEBOOK_APP_SECRET'),
    ],

    'nominatim' => [
        'base_url' => env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('NOMINATIM_USER_AGENT', env('APP_NAME', 'Event API').' geocoder'),
        'cache_ttl' => env('NOMINATIM_CACHE_TTL', 86400),
        // Verejna instancia povoluje ~1 dotaz za sekundu; bez odstupu vracia 429
        // a detekcia ostane bez suradnic. V testoch sa nastavuje na 0.
        'min_interval' => env('NOMINATIM_MIN_INTERVAL', 1),
        // Strop pre jedno hladanie budovy. Pri sekundovom odstupe by 30 nazvovych
        // variantov drzalo detekciu takmer minutu; po vyprsani preberie rebrik.
        'max_seconds' => env('NOMINATIM_MAX_SECONDS', 15),
    ],

    // Externý watchdog, ktorý zaalarmuje, keď mu ping neprišiel — teda keď
    // webcron prestal volať /cron/schedule-run. Prázdna URL = heartbeat vypnutý.
    'cron_heartbeat' => [
        'url' => env('CRON_HEARTBEAT_URL', ''),
        'timeout' => (int) env('CRON_HEARTBEAT_TIMEOUT', 5),
    ],

    'municipality_resolver' => [
        'cache_ttl' => env('MUNICIPALITY_RESOLVER_CACHE_TTL', 86400),
    ],

    'wikipedia' => [
        'user_agent' => env('WIKIPEDIA_USER_AGENT', env('APP_NAME', 'Event API').' wikipedia-enricher'),
        'cache_ttl' => env('WIKIPEDIA_CACHE_TTL', 86400),
    ],

    'venue_detection' => [
        'attach' => [
            'max_bytes' => env('VENUE_DETECTION_ATTACH_MAX_BYTES', 10485760),
            'allowed_mime_types' => env('VENUE_DETECTION_ATTACH_ALLOWED_MIME_TYPES', 'image/jpeg,image/png,image/webp,image/gif'),
        ],
    ],

    // Prílohy sťahované z cudzích webov (FileType::FILE). Obrázky majú
    // vlastný limit vyššie (venue_detection.attach).
    'remote_attachments' => [
        'max_bytes' => env('REMOTE_ATTACHMENT_MAX_BYTES', 20971520),
        'allowed_extensions' => env('REMOTE_ATTACHMENT_ALLOWED_EXTENSIONS', 'pdf,doc,docx,xls,xlsx,odt,txt'),
    ],

    'pdf_converter' => [
        'url' => env('PDF_CONVERTER_URL', 'http://78.47.38.184'),
        'token' => env('PDF_CONVERTER_TOKEN', ''),
        // Strop uploadu na strane konvertora (nginx `client_max_body_size`).
        // Keď je nastavený, väčšie PDF odmietneme hneď so zrozumiteľnou hláškou
        // namiesto toho, aby sme čakali na 413 po zbytočnom prenose súboru.
        // 0 = nekontrolovať a spoľahnúť sa na odpoveď konvertora.
        'max_upload_bytes' => (int) env('PDF_CONVERTER_MAX_UPLOAD_BYTES', 0),
    ],

    'imports' => [
        'user_agent' => env('IMPORTS_USER_AGENT', env('APP_NAME', 'Event API').' importer'),
        'detect_canal_with_ai' => (bool) env('IMPORTS_DETECT_CANAL_WITH_AI', false),
        // Obrázkový plagát pri článku s krátkym textom prečíta vision
        // (ImportPosterReader) — prepis ide do detekcie aj do popisu.
        'read_posters' => (bool) env('IMPORTS_READ_POSTERS', env('IMPORTS_DETECT_CANAL_WITH_AI', false)),
        // Popisy nových kanálov/miest z importu píše AI; pri vypnutí sa použije
        // neutrálny vetný fallback (kanál) alebo prázdny popis (miesto).
        'describe_with_ai' => (bool) env('IMPORTS_DESCRIBE_WITH_AI', env('IMPORTS_DETECT_CANAL_WITH_AI', false)),
        // Kontrola duplicít kanálov a miest pri importe: AI rozhoduje medzi
        // kandidátmi s podobným názvom. Pri vysokej istote import použije
        // existujúci záznam, pri strednej založí nový a nechá ho na kontrolu
        // (`php artisan imports:duplicates`). Bez AI sa len zapíše podozrenie.
        'dedupe_with_ai' => (bool) env('IMPORTS_DEDUPE_WITH_AI', false),
        'dedupe_auto_threshold' => (float) env('IMPORTS_DEDUPE_AUTO_THRESHOLD', 0.85),
        'dedupe_review_threshold' => (float) env('IMPORTS_DEDUPE_REVIEW_THRESHOLD', 0.5),
        // Web organizátora, ktorý nie je v článku, sa dohľadá vo Wikidata (P856).
        // Bez neho organizátor dostane len web z odkazov článku alebo žiadny.
        'organizer_website_lookup' => (bool) env('IMPORTS_ORGANIZER_WEBSITE_LOOKUP', true),
        'sources' => [
            'urls' => array_values(array_filter(array_map(
                static fn (string $url) => trim($url),
                explode(',', (string) env('IMPORT_SOURCE_URLS', 'https://www.ecav.sk/aktuality/pozvanky,https://www.tkkbs.sk/search.php?rstext=pozvanka&rskde=tsl,https://www.vyveska.sk/zoznam-podujati/najnovsie/,https://www.ecav.sk/public/events'))
            ))),
            'max_pages' => max(1, (int) env('IMPORT_SOURCE_MAX_PAGES', 1)),
        ],
        // Stiahnutie článku pre AI detektor (WebPageFetcher). TLS sa overuje;
        // host s rozbitým certifikátom sem patrí len výslovne, s dôvodom v komentári.
        // Všetky zdroje (ecav.sk – pozvánky aj kalendár podujatí, tkkbs.sk,
        // vyveska.sk, hlascirkvi.sk)
        // prejdú s overením, zoznam je preto prázdny.
        'page_fetch' => [
            'insecure_tls_hosts' => array_values(array_filter(array_map(
                static fn (string $host) => strtolower(trim($host)),
                explode(',', (string) env('IMPORT_INSECURE_TLS_HOSTS', ''))
            ))),
            'max_redirects' => (int) env('IMPORT_PAGE_MAX_REDIRECTS', 5),
            'max_bytes' => (int) env('IMPORT_PAGE_MAX_BYTES', 5 * 1024 * 1024),
        ],
    ],

    // Podujatie poslané e-mailom na kontaktnú adresu (PosterEmailIntake).
    // Nový e-mail mimo konverzácie (`message.unassigned` z Accountu), v ktorom
    // AI rozpozná pozvánku, dostane koncept ako nahratý plagát a odpoveď
    // s tým, čo chýba. Ostatná pošta ostáva v inboxe Accountu operátorovi.
    // Treba ACCOUNT_MESSAGING a odber `message.unassigned` vo webhooku.
    'poster_email' => [
        'enabled' => (bool) env('POSTER_EMAIL_INTAKE', false),
        // Adresa, ktorú ukážeme na webe („alebo pošlite e-mail na…"). Spracúva
        // sa len pošta doručená do tejto schránky.
        'inbox' => env('POSTER_EMAIL_INBOX'),
        // Koľko konceptov z e-mailu za deň: na odosielateľa a spolu (AI stojí peniaze).
        'per_sender_daily' => (int) env('POSTER_EMAIL_PER_SENDER_DAILY', 3),
        'daily' => (int) env('POSTER_EMAIL_DAILY', 30),
        // Koľkokrát sa pýtame na chýbajúce údaje, potom to prevezme operátor.
        'max_rounds' => (int) env('POSTER_EMAIL_MAX_ROUNDS', 3),
    ],

];
