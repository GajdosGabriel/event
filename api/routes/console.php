<?php

use App\Models\CanalRelayThread;
use App\Models\SystemLog;
use App\Services\SystemLog\Recorder;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Naplánuje artisan príkaz tak, aby bežal v tom istom procese ako schedule:run.
 *
 * Schedule::command() príkaz nespustí priamo — nechá shell naštartovať nové PHP
 * (`sh -c "'/usr/php84/bin/php' 'artisan' app:ai-detector > /dev/null 2>&1"`)
 * a čaká naň. Na tomto hostingu to 25. 8. 2026 skončilo návratovým kódom 126:
 * shell binárku nájde, ale nesmie ju spustiť, takže príkaz vôbec nezbehol.
 * Artisan::call() žiadny shell ani druhé PHP nepotrebuje — presne takto beží aj
 * ručné spustenie z /admin/tools (viď AdminToolsController).
 *
 * Beh sa tým nespomalí, skôr naopak: webcron volá schedule:run v HTTP requeste
 * a ten na každý podproces aj tak čakal, pričom si každý nanovo bootoval celý
 * framework.
 *
 * Cenou je spoločný proces — fatálna chyba v jednom príkaze ukončí celý beh
 * webcronu vrátane heartbeatu (viď App\Support\CronHeartbeat), takže výpadok
 * aspoň neostane ticho.
 *
 * Meno musí byť jednoznačné aj s parametrami: withoutOverlapping() z neho
 * odvodzuje zámok a bez parametrov by si tri importy delili jeden.
 */
$artisan = function (string $command, array $parameters = []): CallbackEvent {
    $name = collect($parameters)
        ->map(fn ($value, $key) => match (true) {
            is_int($key) => (string) $value,
            $value === true => $key,
            default => $key.'='.$value,
        })
        ->prepend($command)
        ->implode(' ');

    return Schedule::call(function () use ($command, $parameters) {
        $exitCode = Artisan::call($command, $parameters);

        if ($exitCode !== 0) {
            // Vlastný zápis do logu: pri closure scheduler meno príkazu nepozná
            // a zapísal by len „Scheduled command [] failed".
            Log::warning('Naplánovaný príkaz skončil s nenulovým návratovým kódom.', [
                'command' => $command,
                'parameters' => $parameters,
                'exit_code' => $exitCode,
            ]);

            Recorder::error('scheduler', 'failed', $command.' skončil s kódom '.$exitCode,
                status: 'failed',
                context: [
                    'command' => $command,
                    'parameters' => $parameters,
                    'exit_code' => $exitCode,
                    'output' => Str::limit(trim(Artisan::output()), 1500),
                ],
            );
        }
    })->name($name);
};

$artisan('app:ai-detector')->everyMinute();
$artisan('app:events-archive-finished')->everyTenMinutes();
// Naplánované publikovanie. Päť minút je kompromis: organizátor plánuje na
// celé hodiny, takže presnosť na minútu nikto nepotrebuje, a beh je lacný
// (indexovaný dopyt nad status + publish_at, väčšinou prázdny).
$artisan('app:events-publish-scheduled')->everyFiveMinutes();
$artisan('app:tickets-expire-unconfirmed')->everyTenMinutes();
// Sumár organizátorom pri uzavretí prihlasovania. Pred denným súhrnom, aby ten
// o práve uzavretej akcii nepísal druhýkrát.
$artisan('app:event-reaction-summary')->everyTenMinutes();
// Denný súhrn nových „Prídem" pri oznamoch organizátorom.
$artisan('app:notice-attendance-digest')->dailyAt('18:00')->timezone('Europe/Bratislava');
// Web Push pripomienky 1–20 min pred začiatkom live oznamov / webinárov.
$artisan('app:notices-notify-starting')->everyFiveMinutes()->withoutOverlapping(4);
// Pripomienky účastníkom. Presnosť na desať minút stačí — organizátor si volí
// hodiny pred akciou, nie minúty.
$artisan('app:events-send-reminders')->everyTenMinutes();
// Súhrn nových akcií pre sledovateľov kanála. Štvrťhodina stačí a zbiera
// hromadné zverejnenia (import, séria) do jedného e-mailu.
$artisan('app:canal-followers-notify')->everyFifteenMinutes()->withoutOverlapping(10);
// Nahrané kontakty bez registrácie sa po roku mažú (CanalContacts::prune).
$artisan('app:canal-contacts-prune')->dailyAt('03:40')->withoutOverlapping(10);
// To isté pre sledovateľov osôb.
$artisan('app:person-followers-notify')->everyFifteenMinutes()->withoutOverlapping(10);
$artisan('app:registrations-expire-pending')->everyTenMinutes();
// Obsahové štítky podujatí. Malá dávka a vlastný časový strop — všetky príkazy
// bežia sekvenčne v jednom webcron requeste spolu s app:ai-detector.
$artisan('app:events-ai-tag')->everyTwoMinutes()->withoutOverlapping();
// Osoby pôsobiace na podujatiach (pozvánky, názvy, plagáty). Pravidlá sú
// zadarmo a majú vlastný časový strop; AI len po pár podujatí, v dennom limite.
$artisan('app:persons-detect')->everyFiveMinutes()->withoutOverlapping(10);
// Overovanie uložených hodnôt, ktoré môžu prestať fungovať (webové adresy).
// Krátke dávky každých päť minút namiesto jednej veľkej v noci: každý beh
// obsahuje cudzie HTTP dotazy a musí sa zmestiť do webcron requestu spolu
// s ostatnými príkazmi. Zároveň sa tým rýchlo vybaví podnet od návštevníka,
// ktorý klikol na odkaz (viď BrokenLinkReportController).
$artisan('app:attribute-checks-run')->everyFiveMinutes()->withoutOverlapping(10);
// Kontrola zverejnených popisov. Desať minút a malá dávka: každý záznam je
// jedno volanie OpenAI, takže beh je drahší než sondy odkazov, a nikam
// nespěchá — samotné plánovanie už má po zverejnení odklad (viď
// config/content_review.php), aby e-mail neodišiel skôr, než človek dopíše.
$artisan('app:content-reviews-run')->everyTenMinutes()->withoutOverlapping(15);
// Kontakty a presná poloha po dvojhodinovom odstupe, v krátkej dávke pre webcron.
$artisan('app:profiles-enrich')->everyFifteenMinutes()->withoutOverlapping(5);
// MHD a parkovanie pre miesta s overenou polohou (OSM Overpass + krátky AI popis).
// Krátka dávka pre webcron; miesta bez MHD sa označia prázdnym výsledkom, aby sa
// k nim príkaz už nevracal.
$artisan('venues:fetch-transit', ['--missing' => true, '--limit' => 3])->everyFifteenMinutes()->withoutOverlapping(10);
// Náhradná adresa kanálov bez kontaktu (po vrátenom e-maile prednostne).
// Malá dávka: každý kanál sú až tri cudzie HTTP dotazy, po vrátení aj OpenAI.
$artisan('app:canal-emails-find')->everyFifteenMinutes()->withoutOverlapping(10);
// Oslovenie organizátorov kanálov — dopoludnia, aby e-mail neprišiel v noci.
// Hlási sa do Account Emailingu; bez ACCOUNT_MAILING sa neoslovuje.
$artisan('app:canal-outreach')->dailyAt('10:15')->withoutOverlapping(30);
// Zdroje oznamov: lacná kontrola zmeny webu, AI len pri zmene a v malej dávke
// (cudzie HTTP dotazy aj OpenAI v jednom webcron requeste).
$artisan('app:notice-sources-check')->everyTenMinutes()->withoutOverlapping(15);
// Pečiatka webu nových kanálov: má zmysel sledovať na ňom akcie? Po dopísaní profilu
// a po zmene adresy webu; najviac pár kanálov na beh (sťahuje stránky a volá AI).
$artisan('app:notice-sources-assess')->everyTenMinutes()->withoutOverlapping(15);
// Riadky zobrazení slúžia len na dedup a časové štatistiky; trvalý počet je
// v stĺpci views_count, takže mazanie starých riadkov oň nepripraví.
$artisan('app:views-prune')->dailyAt('03:20');
// História pozerania prihlásených používateľov: maže expirované podujatia a drží limit.
$artisan('app:recent-views-prune')->dailyAt('03:22');
// Plagáty nahraté bez účtu, ktoré si nikto neprivlastnil — aj so súbormi.
$artisan('app:poster-drafts-prune')->dailyAt('03:40');
// Denník udalostí (admin → Denník) je krátka pamäť: info po mesiaci, chyby
// po troch (config/logging.php → system_log). Maže po dávkach.
// Reťazec, nie pole — $artisan() z parametrov skladá meno úlohy.
$artisan('model:prune', ['--model' => SystemLog::class])->dailyAt('03:25');
$artisan('model:prune', ['--model' => CanalRelayThread::class])->dailyAt('03:27');
// Upratovanie po vypršaní. Bez neho tabuľky len rastú — nikto iný ich nemaže.
// Sanctum: tokeny s expires_at (prihlásenie do cudzieho účtu) deň po vypršaní.
// Bežné prihlasovacie tokeny expiráciu nemajú (config/sanctum.php), tie ostávajú.
$artisan('sanctum:prune-expired', ['--hours' => 24])->dailyAt('03:30');
// Odkazy na obnovu hesla po platnosti (config/auth.php → passwords.users.expire).
$artisan('auth:clear-resets')->dailyAt('03:32');
// Zlyhané joby po mesiaci, dokončené dávky po dvoch dňoch.
$artisan('queue:prune-failed', ['--hours' => 24 * 30])->dailyAt('03:34');
$artisan('queue:prune-batches', ['--hours' => 48])->dailyAt('03:36');
// Vypršané záznamy databázovej aj súborovej cache (story ich mažú len pri
// čítaní). Každú hodinu: súborov pribúdajú tisíce denne a jeden beh má strop.
$artisan('app:cache-prune-expired')->hourlyAt(38);
// Každý zdroj má vlastný beh s vlastným časom. Kým išli všetky v jednom
// príkaze za sebou, posledný z nich hladoval: 27. 7. 2026 zjedli ecav.sk a
// tkkbs.sk 13 minút a na vyveska.sk sa už nedostalo — hosting nemá shell,
// schedule:run volá webcron, a taký dlhý HTTP request sa nedobehne. Takto je
// každý beh krátky a žiadny zdroj nezávisí od toho predošlého.
//
// Timezone je explicitný, lebo app beží v UTC — bez neho by import šiel o 18:00
// slovenského času v lete a o 17:00 v zime.
foreach (array_values((array) config('services.imports.sources.urls', [])) as $index => $sourceUrl) {
    $startsAt = Carbon::createFromTime(16, 0)->addMinutes(20 * $index)->format('H:i');

    $artisan('app:import-event-sources', ['--url' => $sourceUrl])
        ->dailyAt($startsAt)
        ->timezone('Europe/Bratislava')
        // Strop je kratší než rozostup medzi zdrojmi, aby zaseknutý zámok
        // nezablokoval zajtrajší beh toho istého zdroja.
        ->withoutOverlapping(15);
}

// Spracovanie fronty. Hosting nemá shell, takže klasický `queue:work` daemon
// tu bežať nemôže — webcron ale volá schedule:run každú minútu, čo stačí na
// krátky beh, ktorý po vyprázdnení fronty sám skončí.
//
// Connection je uvedená explicitne: pri QUEUE_CONNECTION=sync by `queue:work`
// bez nej spadol, takto len nájde prázdnu tabuľku a hneď skončí. Vďaka tomu je
// prepnutie na QUEUE_CONNECTION=database čisto vec .env, bez zásahu do kódu.
//
// max-time drží beh pod minútou, aby sa jednotlivé behy neprekrývali. Kontroluje
// sa medzi jobmi: bez rozšírenia pcntl (vo webovom SAPI nebýva) worker neustráži
// `--timeout` jedného jobu, takže zaseknutý job drží webcron request až do
// max_execution_time. Preto majú joby vlastné stropy na HTTP dotazoch.
//
// Fronty sú vymenované explicitne: bez `--queue` berie worker len `default`,
// takže ručný import z /admin/tools (job ide na frontu `imports`) by v tabuľke
// visel donekonečna a UI by navždy hlásilo „čaká v poradí". Poradie určuje
// prioritu — krátke joby z `default` idú prvé, dlhý import až po nich.
$artisan('queue:work', [
    'connection' => 'database',
    '--queue' => 'default,imports',
    '--stop-when-empty' => true,
    '--max-time' => 50,
    '--tries' => 3,
])->everyMinute()->withoutOverlapping();

// Týždenný e-mailový prehľad podujatí pre odoberané mestá — každý štvrtok o 17:00.
$artisan('app:weekly-digest')->weeklyOn(4, '17:00')->withoutOverlapping();
