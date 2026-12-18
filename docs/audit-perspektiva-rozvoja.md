# Komplexný audit kódu, UX a perspektíva rozvoja portálu Tixio

Dátum auditu: `2026-12-18`  
Rozsah: kompletný prechod backendu (`api/`), frontendu (`ui/`), produkčného routovania (`.htaccess`) a doterajšej dokumentácie (`docs/`, `ROADMAP.md`).

---

## 1. Hlavná diagnóza: Prečo je zatiaľ malá odozva od používateľov?

Po preštudovaní kódu je zrejmé, že **Tixio je technicky mimoriadne vyspelý projekt**. Má funkcie, ktoré nemá väčšina komerčných portálov na Slovensku: AI vytiahnutie podujatia z plagátu, PDF, Wordu či preposlaného e-mailu, automatické sledovanie farských a zborových oznamov, bezplatné lístky s dotazníkom, workshopmi, čakačkou a offline QR skenerom pre dobrovoľníkov, živú nástenku otázok (štýl Slido), katalóg osobností so skloňovaním, bot-prerender pre vyhľadávače aj štvorjazyčné rozhranie.

**Nízka odozva používateľov a organizátorov dnes NIE JE spôsobená nedostatkom veľkých funkcií.** V kóde sa ukázalo **5 konkrétnych úzkych hrdiel**, ktoré ticho brzdia organický príchod ľudí, ich prvú interakciu aj preberanie profilov organizátormi:

1. **Vyhľadávače a sociálne siete dostávajú posunuté časy alebo neplatné dáta:**
   - Všetky časy v databáze sú v **UTC**, ale bot-prerender (`JsonLd`, `PrerenderController`, Blade šablóny) aj generátor obrázkov (`og.png`, `invite.png`) ich vypisujú **bez konverzie na `Europe/Bratislava`**. Podujatie o `19:00` vidí Google, Facebook aj WhatsApp ako `17:00` (v zime `18:00`) a celodenné podujatia padajú na **predchádzajúci deň o 22:00/23:00**.
   - Štruktúrované dáta `JsonLd::event()` pri miestach bez ulice/obce vynechávajú povinné `location.address`, kvôli čomu ich **Google vyraďuje z boxu Google Events**.
   - Stránky `/akcie/mesto/bratislava` a `/akcie/mesto/kosice` neberú do úvahy mestské časti (`Staré Mesto`, `Ružinov`, `Košice - Sever`…), takže dve najväčšie mestá pôsobia umelo prázdno.
   - Zdieľanie cez **Viber** (na Slovensku kľúčový kanál pre farnosti, obce a seniorov) a moderné AI vyhľadávače (`ChatGPT`, `Perplexity`, `Claude`) nedostávajú serverový prerender.
2. **Cesta organizátora pri preberaní kanála sa v polovici rozpadne:**
   - Prepínače `CANAL_CLAIM_MAIL_SIMULATE` a `CANAL_OWNERSHIP_MAIL_SIMULATE` sú v `config/canals.php` predvolene `true` — ak nie sú v produkčnom `.env` explicitne prepnuté na `false`, overovacie e-maily k žiadostiam o prevzatie vôbec neodchádzajú.
   - Na stránke systémovej pozvánky `/pozvanka/:token` tlačidlo **„Registrovať sa"** zahadzuje parameter `redirect` — nový organizátor po registrácii skončí v prázdnom osobnom dashboarde a kanál sa neprevezme.
   - Prepínač **„Prepnúť kanál"** v hornom menu používateľa nikdy nezavolá `auth.setActiveCanal(id)` — organizátor ostane v dashboarde zaseknutý na svojom prázdnom osobnom kanáli.
   - V sprievodcovi **„Nahrať plagát"** chýba v kroku 4 prihlásenie cez Google a publikovanie vyžaduje dvojitý odchod do e-mailovej schránky.
3. **Prvonávštevník nemá nízko-prahovú akciu a naráža na funkčné chyby v UI:**
   - Kliknutie na kartu v *„Ďalšie podujatia v okolí"* alebo na iný termín v *„Ďalšie termíny"* na detaile podujatia zmení URL, odscrolluje hore, **ale nenačíta nové podujatie** (chýba `watch` na `route.params.id`).
   - Tlačidlo *„Pripomeň mi / Sledovať"* spadne pri kliknutí do 2 sekúnd (typické pre prihláseného používateľa s predvyplneným e-mailom) do chyby `too_fast` a kvôli chybe pri obnove ticketu zlyhá aj každý ďalší pokus v otvorenom okne.
   - Hľadanie (`?q=`) hľadá iba v názve a popise podujatia — zadanie názvu mesta, miesta konania (`Reduta`), organizátora alebo rečníka vráti **0 výsledkov**.
   - Na kartách na Homepage a `/akcie` je vypnuté `showTicketCta` — návštevník vo výpise vôbec nevidí, na ktoré akcie sa dá priamo prihlásiť, a na importovaných akciách bez lístkov chýba 1-klikové tlačidlo *„Zaujíma ma / Chystám sa"*.
4. **Farské a zborové oznamy (`format = 'notice'`) sú pre bežného človeka neobjaveniteľné:**
   - Do automatických zdrojov oznamov investujete veľa práce, no oznamy žijú výlučne na detaile kanála (`/organizatori/...`), pričom na portáli **neexistuje verejný adresár `/organizatori`**, oznamy sa nedajú nájsť cez svoje mesto (`/akcie/mesto/...`), odber kanála o nich neposiela upozornenia a pri novom schválenom zdroji oznamov sa prvý aktuálny HTML program ticho preskočí.
5. **Profily organizátorov, miest a externý embed widget miešajú minulosť s budúcnosťou:**
   - Zoznam akcií na profile organizátora, miesta aj vo vloženom widgete na cudzom webe (`/embed/organizator/...`) je zoradený `orderByDesc('start_at')` vrátane archivovaných akcií — najprv ukáže akciu o pol roka, potom zajtrajšiu a hneď pod ňou desiatky starých skončených akcií bez vizuálneho oddelenia. Navyše pri importovanej farnosti či o. z. svieti nedôveryhodné *„Organizátor od: 14. 12. 2026"*.

---

## 2. Časť A — Konkrétne chyby v kóde na opravu (Priorita P0 a P1)

### A1. SEO, časy, Google Events a zdieľanie na sociálnych sieťach

| # | Závažnosť | Problém a presné miesto v kóde | Návrh opravy |
|---|---|---|---|
| **1** | **P0 Kritická** | **UTC časy vypisované ako lokálny čas v SEO, OG náhľadoch a generovaných pozvánkach.** V DB sú `start_at` a `end_at` uložené v UTC (pozri `api/app/Support/EventDateRange.php:19-20`). Bez `.setTimezone('Europe/Bratislava')` ich vypisujú:<br>• `api/app/Services/Seo/JsonLd.php:434-447` (`iso()`)<br>• `api/app/Http/Controllers/Public/PrerenderController.php:177`<br>• `api/resources/views/prerender/event.blade.php:19-26` a `_events.blade.php:11-12`<br>• `api/app/Services/Questions/SlideComposer.php:91-108` (`whenLabel()` pre `og.png`, `invite.png`, `slide.png`)<br>• `api/app/Http/Resources/EventResource.php:218-237` (`dateRangeDays()` počíta deň v týždni v UTC, takže sobotná celodenná akcia `00:00–23:59` sa zobrazí ako **„Piatok – Sobota"**). | Všade previesť čas cez `->copy()->setTimezone('Europe/Bratislava')`. V `JsonLd::iso()` vracať `toAtomString()` s offsetom `+01:00`/`+02:00` (pri celodenných podujatiach `EventDateRange::isAllDay()` formát `Y-m-d`). V `EventResource::dateRangeDays()` zohľadniť aj `isAllDay` rovnako ako v `EventDateRange::label()`. |
| **2** | **P0 Vysoká** | **Vyradenie podujatí z Google Events kvôli neúplnému `JsonLd::event()` (`api/app/Services/Seo/JsonLd.php:32-58, 263-396, 419-432`):**<br>• `postalAddress()` vráti `null`, keď miesto nemá ulicu ani obec → `Place` nemá povinné `address` (kritická chyba v Google Rich Results Test).<br>• `eventAttendanceMode` je natvrdo `OfflineEventAttendanceMode` aj pre online podujatia (`OnlineVenue::matches()` / štítok `online`).<br>• `images()` vráti `null`, keď akcia nemá vlastnú fotku (hoci existuje fotka kanála alebo `PublicUrl::eventOgImage($event)`).<br>• `offers()` vráti `null` pre bezplatné rezervovateľné akcie (`usesDefaultReservation()`), kým si lístok niekto prvýkrát nerezervuje.<br>• `performer` sa vôbec nevypisuje, hoci systém pozná účinkujúcich (`EventPersons::forPublic($event)`). | • Pri chýbajúcej adrese vrátiť aspoň `{'@type': 'PostalAddress', 'addressCountry': 'SK'}` (a pri `cele-slovensko` neposielať `addressLocality: "Celé Slovensko"`).<br>• Pre online akcie posielať `OnlineEventAttendanceMode` + `VirtualLocation`.<br>• Doplniť fallback `image` na `PublicUrl::eventOgImage($event)`, `offers` (`price: 0, priceCurrency: 'EUR'`) pri `isReservable()` alebo `vstup-volny` a pole `performer`. |
| **3** | **P1 Vysoká** | **Bratislava a Košice na `/akcie/mesto/:slug` a vo filtri obce vynechávajú všetky mestské časti:**<br>• `api/app/Models/Traits/HasCommonFilters.php:153-167` (`scopeByMunicipality`) filtruje `village_id = $municipality` namiesto `whereIn('village_id', Municipality::cityWithDistrictIds($municipality))`.<br>• Rovnaká chyba je v `api/app/Http/Controllers/Public/PrerenderController.php:487` a v `api/app/Http/Controllers/Public/SitemapController.php:123-139`. | Použiť `Municipality::cityWithDistrictIds($id)` v `HasCommonFilters::scopeByMunicipality`, `PrerenderController::municipalityList` a v `SitemapController` doplniť nadradené mestá. |
| **4** | **P1 Stredná** | **Na žiadnom generovanom `og.png`, `invite.png` ani Q&A snímke sa nikdy nezobrazí názov mesta (`api/app/Services/Questions/SlideComposer.php:65-66, 118`):**<br>Kód číta `$event->municipality?->name` a `$event->location_name` (rovnako `api/app/Mail/CanalNewEvents.php:69`), ale model `Municipality` má stĺpce `shortname` a `fullname` (nie `name`) a `events` nemá `location_name`. | Použiť `$event->municipality?->shortname` (príp. pridať getter `getNameAttribute()` na `Municipality`) a odstrániť neexistujúce `$event->location_name`. |
| **5** | **P1 Stredná** | **Chýbajúci prerender pre Viber, Instagram/Threads a AI vyhľadávače (`c:\www\event\.htaccess:52`):**<br>Zoznam `HTTP_USER_AGENT` neobsahuje `Viber`, `meta-externalagent`, `OAI-SearchBot`, `ChatGPT-User`, `GPTBot`, `PerplexityBot`, `ClaudeBot`. | Rozšíriť `RewriteCond %{HTTP_USER_AGENT}` v koreňovom `.htaccess`. |

---

### A2. Kritické frontendové bugy (SPA navigácia, odbery, preberanie kanálov)

| # | Závažnosť | Problém a presné miesto v kóde | Návrh opravy |
|---|---|---|---|
| **6** | **P0 Kritická** | **Preklik na súvisiace podujatie alebo iný termín série na detaile podujatia nenačíta novú akciu (`ui/src/pages/events/EventPublicShowPage.vue:1317`):**<br>`load()` sa volá iba v `onMounted(load)`. Pri kliknutí na kartu v *„Ďalšie podujatia v okolí"* (`:664`) alebo v *„Ďalšie termíny"* (`:465`) Vue Router zrecykluje komponent, zmení URL, ale na stránke ostane staré podujatie (a staré otázky v `EventQuestions.vue:317`). Rovnaký problém je na `CanalPublicShowPage.vue:241` a `VenuePublicShowPage.vue:225`. | Pridať `watch(() => route.params.id, () => load())` (resp. `slugId` na kanáli a mieste) a `watch(() => props.eventId, ...)` v `EventQuestions.vue`, prípadne `:key="route.path"` na `<RouterView />` v `PublicLayout.vue:102`. |
| **7** | **P0 Kritická** | **Tlačidlo „Prepnúť kanál" v menu používateľa v skutočnosti neprepne aktívny kanál (`ui/src/components/UserDropdown.vue:209-212`, `ui/src/stores/auth.ts:118`):**<br>`onCanalClick(id)` len zapíše poradie do `localStorage`, ale nikdy nezavolá `auth.setActiveCanal(id)` (táto metóda sa nevolá nikde v celej aplikácii!). Organizátor po prevzatí kanála farnosti/zboru ostáva v dashboarde aj pri vytváraní akcií zaseknutý na svojom prázdnom osobnom kanáli. | V `UserDropdown.vue:onCanalClick(id)` zavolať `await auth.setActiveCanal(id)` (a pri prevzatí kanála automaticky prepnúť aktívny kanál na novoprevzatý kanál). |
| **8** | **P0 Kritická** | **Pozvánka na prevzatie kanála `/pozvanka/:token` stratí organizátora pri registrácii (`ui/src/pages/canals/CanalInvitationPage.vue:64`):**<br>Tlačidlo *„Prihlásiť sa"* posiela `query: { redirect: route.fullPath }`, ale tlačidlo *„Registrovať sa"* o 4 riadky nižšie posiela iba `query: { email: invitation.email }` bez `redirect`! Rovnako chýba `redirect` v `ui/src/components/ContactButton.vue:42`, a `CanalPublicShowPage.vue:256` pri presmerovaní na slug zahadzuje `?prevziat=1`. | Doplniť `redirect: route.fullPath` do `CanalInvitationPage.vue:64` a `ContactButton.vue:42`; v `CanalPublicShowPage.vue:256` zachovať `query: route.query`. |
| **9** | **P0 Vysoká** | **Nekonečná slučka chyby `too_fast` v `RemindMeButton.vue` (`ui/src/components/RemindMeButton.vue:179-196, 222-249`):**<br>Backend vyžaduje vek `SubmissionTicket` aspoň 2 sekundy (`SubscriptionStoreRequest.php:14`). Prihlásený používateľ má e-mail predvyplnený a klikne na *„Sledovať / Pripomeň mi"* pod 2 s → dostane chybu a riadok `248` vymaže `ticket.value = ''`. Pri druhom kliku `submit()` na riadku `224` stiahne nový ticket a **okamžite v tej istej milisekunde** ho odošle (vek 0 s), takže každý ďalší pokus zlyhá!<br>Navyše pre prihláseného používateľa pri sledovaní kanála `CanalFollow.vue` zbytočne otvára e-mailový modál namiesto 1-klikového `followCanal(canalId)` z `ui/src/api/me.ts:140` a po uložení neaktualizuje stav na *„✓ Sledujete"*. | • Pre prihláseného používateľa s overeným e-mailom robiť *Sledovať kanál / osobu / Pripomeň mi* **jedným klikom bez modálu a bez 2s ticketu**.<br>• Pre neprihláseného pri chybe v `catch` hneď načítať nový ticket na pozadí (`fetchTicket()`), nie až v `submit()`. |
| **10** | **P1 Vysoká** | **Profily organizátorov, miest a externý embed widget ukazujú staré skončené akcie a opačné poradie budúcich akcií:**<br>`api/app/Http/Controllers/Public/CanalController.php:185` a `VenueController.php:69` vracajú všetky akcie (vrátane `archived`) zoradené `orderByDesc('start_at')`.<br>• Na cudzom webe vo widgete `EmbedCanalPage.vue` sa tak zobrazí najprv akcia o pol roka, potom zajtrajšia, a ak organizátor nemá budúcu akciu, widget zobrazí 5 starých akcií z minulosti!<br>• V `VenueController.php:63` navyše chýba `->regular()`, takže na profil miesta presakujú zborové oznamy (`format = 'notice'`). | • Rozdeliť výpis na **Nadchádzajúce** (`start_at >= now()`, zoradené `ASC` — najbližšia prvá!) a **Uplynulé** (zbalené alebo v druhej sekcii `DESC`, s rokom v dátume).<br>• V `EmbedCanalPage` zobrazovať len nadchádzajúce (`ASC`).<br>• Do `VenueController::events()` pridať `->regular()`. |
| **11** | **P1 Stredná** | **Rozbitý mobilný layout na `/pre-organizatorov` (`ui/src/pages/organizers/ForOrganizersPage.vue:2`) a zlyhanie Google registrácie na `RegisterPage.vue:189-196`:**<br>• `ForOrganizersPage.vue:2` nemá horizontálny padding `px-4 pt-4 sm:pt-6` (ani `<main>` v `PublicLayout.vue:101`), takže na mobile sú všetky texty prilepené na 0 px okraj obrazovky.<br>• Kliknutie na Google tlačidlo na `/register` bez vopred zaškrtnutého súhlasu v e-mailovom formulári zahodí Google token (na rozdiel od `LoginPage.vue:105-143`, kde sa zobrazí inline potvrdenie). | • Pridať `px-4 pt-4 sm:pt-6` na koreň `ForOrganizersPage.vue`.<br>• Zjednotiť Google registráciu na `RegisterPage.vue` s `pendingCredential` flowom z `LoginPage.vue`. |

---

### A3. Backendové chyby vo vyhľadávaní, automatizácii, e-mailoch a bezpečnosti

| # | Závažnosť | Problém a presné miesto v kóde | Návrh opravy |
|---|---|---|---|
| **12** | **P0 Vysoká** | **HTTP 500 `SQLSTATE[HY093]` pri kombinácii `sort=upcoming` a `search=...` (`api/app/Models/Traits/HasCommonFilters.php:331-332, 456-479, 539-544`):**<br>`applyUpcomingSort` pridá `orderByRaw` s dvoma `?` bindingami. Následne `bySearch` zavolá `$query->reorder()` (čím vymaže `bindings['order']`), no `restoreExistingOrders()` vráti späť surové SQL `$order['sql']` s `?` **bez bindingov**. | Pred `reorder()` si uložiť aj `$query->getQuery()->getRawBindings()['order']` (alebo po uložení relevancie znovu zavolať `bySort()` namiesto ručného kopírovania `orders`). |
| **13** | **P1 Vysoká** | **Vyhľadávanie podujatí nenájde mesto, miesto konania, organizátora ani účinkujúceho + zlyháva na slovenskom skloňovaní (`HasCommonFilters.php:20, 529-545`):**<br>• Fulltext na `events` prehľadáva len `events.name`, `events.email`, `events.body`. Dopyt `Trnava`, `Reduta`, `Farnosť` alebo meno hosťa vráti 0 výsledkov, ak slovo nie je zopakované v texte.<br>• Boolean fulltext `+koncert* +Košice*` nenájde *„Koncert v Košiciach"*.<br>• Stĺpec `email` v `$commonPrimarySearchColumns` dovoľuje cez verejné `?search=` sondovať skryté e-maily kanálov a miest. | • Vyňať `email` z verejného vyhľadávania.<br>• Do `Event` vyhľadávania pridať `orWhereHas` na `venue` (názov + `municipality.shortname`), `canal` (názov) a `persons` (meno).<br>• Pri viacslovných slovenských tokenoch > 5 znakov skracovať kmeň o koncovku alebo doplniť fallback. |
| **14** | **P1 Vysoká** | **Novoschválený zdroj oznamov (`NoticeSource`) pri prvej kontrole ignoruje všetky aktuálne HTML oznamy (`api/app/Services/Notices/NoticeSourceChecker.php:56-57, 78, 133`):**<br>Pri `content_hash === null` je `$baseline = true` a `$textChanged = false`, takže sa preskočí `analyze($source, $text)`, ale uloží sa `content_hash = $hash`. Kým farnosť o týždeň nezmení stránku, z webu sa nenačíta nič (pokiaľ nemá PDF prílohu). | Pri `$baseline === true` a `$source->loaded_at === null` spustiť prvotnú analýzu HTML textu rovnako ako pri zmene (`$shouldReadText = $textChanged \|\| ($baseline && $source->loaded_at === null)`). |
| **15** | **P1 Vysoká** | **Zlučovanie duplicitných kanálov (`ResourceMerger::merge`) padá na 422 Conflict (`api/app/Services/Resources/ResourceMerger.php:51-82`):**<br>Novšie tabuľky `notice_source_assessments` (plní sa automaticky každých 10 min pre každý kanál s webom!), `notice_sources`, `subscriptions` (sledovatelia kanála) a `user_recent_views` (`viewable_type = 'canal'`) nie sú v `$supported`, takže `ResourceMerger` odmietne zlúčiť takmer každý kanál s webom alebo sledovateľom. | Doplniť presun/zjednotenie záznamov pre `notice_sources`, `notice_source_assessments`, `subscriptions` (so zachovaním unikátnosti `(subscribable_type, subscribable_id, email)`) a `user_recent_views`. |
| **16** | **P1 Vysoká** | **Ticho vypnuté produkčné e-maily o prevzatí kanála (`api/config/canals.php:6, 11, 26`):**<br>`CANAL_CLAIM_MAIL_SIMULATE`, `CANAL_OWNERSHIP_MAIL_SIMULATE` a `CANAL_TEAM_NOTIFICATIONS_SIMULATE` majú default `true` (iba logujú `mail.simulated`). | Overiť hodnoty v produkčnom `api/.env` a v kóde zmeniť default na `false` (simuláciu zapínať len explicitne v `.env.example` / stagingu). |
| **17** | **P1 Bezpečnosť** | **2 nedoriešené body z `docs/audit-import-ai-prevzatie.md` (#1, #2, čiastočne #5) + chýbajúce clickjacking hlavičky v `.htaccess`:**<br>• **Audit #1 & #2:** E-mail vytiahnutý AI z textu cudzieho podujatia alebo hostingová adresa (`support@webnode.sk` na `farnost.webnode.sk`) stále umožňuje okamžité prevzatie kanála bez `AdminReview` (`CanalEmailFinder.php:334, 495, 518`, `CanalTakeover.php:56`, `CanalInviter.php:160`).<br>• **Audit #5 zvyšok:** `ImportedVenueManager::findByName` (`:378-397`) stále spája `slug`, `name` a neescapovaný `LIKE` v jednom `OR`.<br>• **`.htaccess:67`:** Nastavuje `E=EVENT_EMBED:1`, ale blok `<IfModule mod_headers.c>` s `X-Frame-Options: SAMEORIGIN` a `CSP: frame-ancestors 'self'` ostal len v nepoužívanom `ui/public/.htaccess:79-87`.<br>• **`MessageController.php:94-103`:** Povoľuje poslať správu aj na nepublikované (`draft`/`blocked`) záznamy. | • Dokončiť silu kontaktu (`strong`/`weak`) a zoznam freehostingov (`webnode.sk`, `wordpress.com`, `estranky.sk`, `fara.sk`…).<br>• Preniesť `X-Frame-Options` / `frame-ancestors` (s výnimkou pre `REDIRECT_EVENT_EMBED`) do koreňového `.htaccess`.<br>• V `MessageController::resolveTarget` filtrovať `ModelStatus::publiclyReadableValues()`. |
| **18** | **P2 E-maily & Plagáty** | **Drobné chyby v pripomienkach a plagátoch:**<br>• Kliknutie na *„Pripomeň mi"* menej než 24 h pred akciou pošle 2 e-maily po sebe (`SubscriptionConfirmed` a o pár minút `EventReminder` bez nastaveného `locale` — `SendEventReminders.php:94-125`).<br>• `Subscription::scopeActive()` nefiltruje `EmailSuppression::bounced()`, takže nedoručiteľné adresy dostávajú maily opakovane.<br>• `PosterDraftMaterializer.php:85-107, 440` má natvrdo `4209` namiesto `Municipality::nationwideId()` a nevolá `EventAttributeDeriver::sync($event)` (plagátovým akciám chýbajú štítky `vstup-volny`, `viacdnove`, `online`, `vonku`).<br>• `PosterEmailIntake.php:365` po spracovaní nemaže dočasné súbory `poster-mail-*` v `/tmp`. | • Pri prihlásení na odber vnútri 24h okna rovno nastaviť `notified_at = now()`, doplniť `->locale($subscription->locale)` a kontrolu `bounced`.<br>• Zavolať `EventAttributeDeriver::sync()` v `PosterDraftMaterializer` a `unlink()` v `finally` bloku `PosterEmailIntake`. |

---

## 3. Časť B — Rýchle UX vylepšenia („Quick Wins" s okamžitým efektom)

Tieto úpravy nevyžadujú novú infraštruktúru, dajú sa nasadiť za 1–2 dni a výrazne zlepšia prvý dojem:

1. **Zapnúť `showTicketCta` na kartách na Homepage a `/akcie` (`HomePage.vue:15`, `PublicEventList.vue:291`):**
   - Backend už príznaky počíta (`withTicketCtaFlags()`). Keď návštevník vo výpise uvidí jasný odznak *„Vstup voľný / Rezervovať miesto / Kúpiť lístok"*, okamžite pochopí, že Tixio nie je len statický katalóg, ale aktívny portál.
2. **Skryť prázdny pruh „Koho hľadáte" pre prvonávštevníka (`RecentlyViewed.vue`):**
   - Pre nového návštevníka bez histórie a sledovaní dnes svieti nad výpisom prázdna sivá lišta s nápisom *„Koho hľadáte"* a malou lupou. Namiesto toho ju pre prázdny stav skryť a vyhľadávanie organizátorov/miest/osôb spojiť priamo s hlavným vyhľadávacím poľom.
3. **Rozbaliť vyhľadávacie pole a vytiahnuť výber mesta/témy nad zoznam na mobile (`PublicEventList.vue`):**
   - Na telefónoch a menších notebookoch (`< 1280 px`) sú dnes kraje, mestá aj témy utopené až úplne pod zoznamom akcií a stránkovaním. Vytiahnuť aspoň rýchly výber mesta/kraja a top 6–8 tém do horizontálne posuvného pásu priamo pod časové skratky (*Dnes / Tento víkend / V okolí*).
4. **Nahradiť „Organizátor od: [dátum importu]" na neprevzatých kanáloch (`CanalPublicShowPage.vue:150-153`):**
   - Zobrazovať *„Organizátor od"* len pri spravovaných kanáloch (`isManaged`), alebo ho nahradiť užitočnejším údajom (*„Počet uverejnených podujatí"*, prípadne *„Automaticky spracovaný profil z verejných zdrojov — Spravujete túto organizáciu?"*).
5. **Pridať `GoogleSignInButton` do Kroku 4 pri nahrávaní plagátu (`PosterUploadWizard.vue:268-364`) a pri overení e-mailu používateľa rovno prihlásiť (`VerifyEmailLinkPage.vue`):**
   - Odstráni najväčšiu stenu pred prvým zverejneným plagátom — po 1 kliku na Google je e-mail už overený, takže podujatie sa môže zverejniť okamžite bez odchodu do e-mailovej schránky.
6. **Odstrániť zbytočné `target="_blank"` a nekanonické URL bez slugu na interných odkazoch:**
   - Na `EventPublicShowPage.vue:536, 599` neotvárať profil miesta a organizátora v novej karte prehliadača a posielať do `publicCanalPath` / `publicVenuePath` aj `slug` (rovnako opraviť `/venues/${v.id}` na `CanalPublicShowPage.vue:104` a `/podujatia` v `manifest.webmanifest:27`).
7. **Lazy-loading jazykových slovníkov (`ui/src/i18n/index.ts:2-5`) a zlúčenie duplicitného `/api/events` volania na Homepage (`HomeHero.vue:190`):**
   - Statický import všetkých 4 jazykov (`sk`, `cs`, `de`, `en` — spolu ~640 KB zdrojového textu) zbytočne spomaľuje prvé načítanie na mobilných dátach. Načítať synchrónne iba aktívny jazyk (zväčša `sk`) a ostatné cez dynamický `import()`, plus nechať `HomeHero` prevziať plagáty a celkový počet z `PublicEventList` namiesto druhého paralelného dotazu `per_page=24`.

---

## 4. Časť C — Produktová perspektíva: Funkcionality, ktoré používateľ a organizátor reálne ocenia

Aby portál získal **organický rast a pravidelnú návratnosť**, potrebuje prepojiť svoju unikátnu výhodu (komunitné, farské/zborové, kultúrne a rodinné dianie na celom Slovensku spracované cez AI) s jednoduchými návykovými slučkami.

### Pilier 1: Odomknúť komunitný obsah a prepojiť offline → online svet

#### 1. Verejný adresár organizátorov (`/organizatori`) a miest (`/miesta`) + lokálne oznamy v meste
- **Prečo to chýba:** Dnes máte stovky starostlivo doplnených kanálov a miest s fotkami, kontaktmi, GPS súradnicami a automatickými zborovými oznamami, ale na `/organizatori` a `/miesta` je **404**. Návštevník si nevie vyhľadať svoju farnosť, zbor, kultúrny dom ani občianske združenie podľa mesta.
- **Ako to spraviť:**
  - Vytvoriť katalóg `/organizatori` (s filtrami: *Mesto/Kraj*, *Má týždenný program / oznamy*, *Hľadanie*) a `/miesta` (podobne ako existujúce `/osoby`), pridať ich do navigácie a `sitemap.xml`.
  - Na stránke mesta `/akcie/mesto/:slug` pridať pod (alebo vedľa) hlavné podujatia kompaktný box **„Pravidelný program farností, zborov a centier v meste [Mesto]"** s odkazmi na kanály, ktoré majú aktívne `notices`. Hlavný výpis akcií tým nezaplavíte bohoslužbami, ale miestni obyvatelia konečne objavia týždenný program svojho mesta!

#### 2. Tlač týždennej A4 vývesky s QR kódom jedným klikom (`Offline → Online` motor)
- **Prečo to bude fungovať:** Každá farnosť, zbor, knižnica, škola či obecný úrad dnes vo Worde ručne vyrába papierový program na vitrínu alebo nástenku.
- **Ako to spraviť:**
  - Pri `Program zboru` (`CanalProgram.vue` aj v dashboarde kanála) pridať tlačidlo **„Stiahnuť / vytlačiť vývesku A4"**.
  - Vygeneruje čistú, dobre čitateľnú A4 stranu s programom na najbližších 7–14 dní (oznamy + podujatia) a dole s veľkým QR kódom: *„Aktuálny program, zmeny a prihlasovanie sledujte v mobile na tixio.eu/organizatori/..."*.
  - Každá vyvesená A4 na dverách kostola alebo kultúrneho domu privádza na Tixio desiatky miestnych ľudí týždenne úplne zadarmo.

#### 3. „Chýba tu akcia alebo web vašej farnosti/obce? Pošlite nám tip" (bez registrácie)
- **Prečo to zvýši odozvu:** Bežný návštevník (člen zboru, účastník koncertu) rád pomôže doplniť podujatie alebo web svojho zboru, ale **nebude si zakladať organizátorský účet s heslom** v 4. kroku `Nahrať plagát`.
- **Ako to spraviť:**
  - Pridať jednoduché 1-políčkové okno **„Poslať tip na podujatie alebo zdroj oznamov"** (vloží URL webu/FB udalosti alebo nahrá fotku plagátu z mobilu + voliteľne svoj e-mail, chránené cez `BotGuard`).
  - Tip na web s oznamami padne rovno do existujúcej fronty `/admin/zdroje-oznamov` (`NoticeSourceAssessor` už na to máte hotový!) a tip na plagát vytvorí koncept na 1-klikové schválenie adminom alebo automatické oslovenie organizátora.

---

### Pilier 2: Zmeniť pasívneho čitateľa na vracajúceho sa používateľa

#### 4. 1-klikové „Zaujíma ma / Chystám sa" + uložené akcie + jemný sociálny dôkaz
- **Prečo je dnes ticho:** Pri 90 % akcií (importovaných bez lístkov) nemá návštevník na karte ani na detaile žiadnu nenútenú interakciu. *„Pripomeň mi"* pýta e-mail, takže ho klikne len zlomok ľudí.
- **Ako to spraviť:**
  - Na každú kartu (`EventCard`, `EventAgenda`) a detail podujatia pridať nenápadné tlačidlo **„☆ Zaujíma ma"** (záložka / srdiečko).
  - Funguje **okamžite na 1 klik aj bez účtu** (uloží sa do `localStorage` + anonymizovaný ping na existujúci model `EventInterest`, ktorý už v `api/` používate pri oznamoch!).
  - V hlavičke pribudne odznak **„Uložené (3)"**; po 2.–3. uložení sa jemne ponúkne: *„Chcete dostávať pripomienku pred akciou a mať výber aj v mobile? Zadajte e-mail"*.
  - Keď počet záujemcov + prihlásených prekročí napr. 5 ľudí, zobraziť na karte a detaile jemný sociálny dôkaz: **„Chystá sa 14 ľudí"** (ľudia oveľa radšej idú tam, kde vidia živý záujem).
  - Po dokončení rezervácie lístka v `TicketRequestForm.vue` hneď zobraziť priateľskú výzvu: **„Ide s vami niekto? Pošlite mu pozvánku cez WhatsApp / Messenger"**.

#### 5. Týždenný e-mail „Tento víkend vo vašom meste" + živý kalendár `webcal://`
- **Prečo to rieši návratnosť:** Návštevník z Googlu príde na jedno konkrétne podujatie, prečíta si ho a o Tixio zabudne.
- **Ako to spraviť:**
  - Na `/akcie/mesto/:slug` a `/akcie/tema/:slug` pridať jednoradový box: **„Každý štvrtok vám pošleme prehľad podujatí v meste [Mesto] na víkend"** (len e-mail, 1-klik odhlásenie; ak v meste nič nové nie je, nič sa nepošle).
  - Vedľa tlačidla *„Pridať do kalendára"* ponúknuť aj **„Odoberať celý kalendár organizátora / mesta (`webcal://`)"** — program farnosti či mesta sa používateľovi sám aktualizuje priamo v Google/Apple kalendári v mobile.

#### 6. Sekcia „🔴 Živé vysielania a online" (`/akcie/online`)
- **Prečo má veľký potenciál v cieľovej skupine:** Online prenosy bohoslužieb, prednášok, diskusií a modlitieb sledujú tisíce seniorov, chorých, rodičov s malými deťmi a Slovákov v zahraničí. V kóde už máte `OnlineVenue` aj detekciu YouTube/Zoom odkazov v `bodyLinks.ts`.
- **Ako to spraviť:** Pridať čip **🔴 Online** na úvodnú stránku, SEO stránku `/akcie/online`, priamy vložený YouTube prehrávač po kliknutí na detaile podujatia a pripomienku **15 minút pred vysielaním** s priamym tlačidlom na prenos.

#### 7. Bezheslové prihlásenie (Magic Link / 6-miestny kód) a oddelenie návštevníka od dashboardu organizátora
- **Prečo sa bežní ľudia neregistrujú:** Vymýšľať nové 8-znakové heslo kvôli sledovaniu farnosti je pre bežného človeka (najmä staršieho) zbytočná bariéra. Navyše po prihlásení dnes bežný návštevník padne do komplexného organizátorského `/dashboard` s bočným menu *Kanály, Miesta, Organizácie, Súbory*.
- **Ako to spraviť:**
  - Pridať **prihlásenie e-mailovým kódom / Magic Linkom** (zadá e-mail → klikne v pošte alebo opíše 6 číslic → je prihlásený a zároveň má overený e-mail!).
  - Na úvodnej stránke pridať záložku **„Pre mňa"**, ktorá na jednom mieste spojí **podujatia + zborové oznamy** zo všetkých sledovaných kanálov, sledovaných osobností a uložené akcie/lístky.
  - Používateľovi, ktorý nespravuje žiadny kanál s podujatiami, zobrazovať čisté návštevnícke prostredie (*Pre mňa / Moje lístky a uložené / Sledované*), s nenápadným tlačidlom *„Organizujem podujatie"*.

---

### Pilier 3: Funkcie, kvôli ktorým si organizátori kanál sami prevezmú

#### 8. Slovenský bankový QR kód `PAY by square` (pre lístky aj dobrovoľné príspevky)
- **Obrovská praktická hodnota na Slovensku:** Dnes `PaymentInstructions.vue` ukazuje iba textový IBAN, variabilný symbol a sumu na ručné kopírovanie. V neziskovom, kultúrnom a cirkevnom sektore pritom väčšina akcií funguje buď na prevod na účet, alebo na **dobrovoľný príspevok / milodar**.
- **Ako to spraviť:**
  - Pri platených vstupenkách automaticky generovať slovenský **`PAY by square` QR kód** z IBANu, sumy a VS — účastník ho v mobile naskenuje/otvorí v Tatra banke, SLSP, VÚB, ČSOB či Fio za 3 sekundy bez preklepov.
  - Umožniť správcovi kanála zapnúť pri bezplatnom podujatí alebo na profile zboru/o. z. **„Podporiť podujatie / organizátora dobrovoľným príspevkom (QR platba)"** — peniaze idú 100 % priamo na IBAN organizátora bez poplatkov platobných brán. Pre farnosti a neziskovky je toto samo osebe silný dôvod prevziať si profil a zadávať IBAN.

#### 9. Samoobslužný generátor Embed widgetu v dashboarde + náhľad pre neprevzatý kanál
- **Už to v kóde máte, len o tom organizátori nevedia:** `ui/public/embed.js` a `/embed/organizator/:slugId` sú hotové, ale sú zdokumentované len v `api/docs/embed-widget.md`!
- **Ako to spraviť:** Po oprave radenia v `EmbedCanalPage` (bod #10 v Časti A) pridať do dashboardu kanála aj na `/pre-organizatorov` jednoduchý box **„Vložte si kalendár podujatí na vlastný web (1 riadok kódu)"** so živým náhľadom a tlačidlom *Kopírovať kód*. Pre farského alebo obecného webmastra to znamená: *„Zadám akciu raz na Tixio (alebo len nahrám plagát) a automaticky ju mám aj na našom webe aj v celoslovenskom katalógu."*

#### 10. Komunitné funkcie pre druhú fázu (keď stúpne návštevnosť)
- **Spolujazda pri väčších akciách („Ponúkam / hľadám odvoz z mesta…"):** Ideálne pre celoslovenské stretnutia, konferencie, púte, festivaly a tábory mimo veľkých miest; prirodzene motivuje ľudí prihlásiť sa účtom.
- **Zápis dobrovoľníkov na služby:** Jednoduchý zoznam úloh na akcii (*Registrácia pri vstupe – 2 miesta*, *Občerstvenie – 3 miesta*, *Zvuk/Foto*), kde sa členovia zboru zapíšu jedným klikom (a rovno dostanú check-in link `/vstup/:token`).

---

## 5. Prehľad stavu starších interných dokumentov

Aby ste mali kompletný prehľad na jednom mieste, tu je aktuálny stav bodov z existujúcich súborov v repozitári:

- **`docs/audit-import-ai-prevzatie.md` (13 úloh):**
  - **10 úloh je už kompletne vyriešených v kóde** (#3 zhoda druhového slova miest, #4 organizácia vs. meno osoby, #6 duplicitné kanály pri hľadaní e-mailu, #7 Cloudflare `data-cfemail`, #8 Wikidata cache pri chybe, #9 sťahovanie mimo DB transakcie, #10 SSRF a MIME kontrola príloh, #11 TLS v `WebPageFetcher`, #12 dvojitý Nominatim, väčšina #13).
  - **Ostáva doriešiť:** kritická úloha **#1** (sila kontaktu — e-mail z textu podujatia nesmie automaticky prevziať kanál), **#2** (freehostingy typu `webnode.sk`), zvyšok **#5** v `ImportedVenueManager::findByName` a natvrdo `4209` v `PosterDraftMaterializer.php:440`.
- **`ROADMAP.md` (5 bodov technického UX dlhu — všetky zatiaľ otvorené):**
  - Upozornenie na neuložené zmeny pri odchode z editorov (`beforeunload` / `onBeforeRouteLeave`).
  - Nahradenie natívneho `window.confirm()` (aktuálne 36 výskytov v 24 súboroch) vlastným dialógom a toastom *„Späť"* pri soft-delete.
  - Skeletony pri načítaní editačných stránok (`CanalEditPage`, `VenueEditPage`, `OrganizationEditPage` dnes počas načítania ukazujú prázdny formulár a následne prepíšu polia; `PosterUploadWizard` pri návrate na `/nahrat-plagat/:id` 1–3 s ukazuje prázdny krok 1).
  - Nepoužívané komponenty `ui/src/components/TagPicker.vue` a `ui/src/components/poster/PosterFlowIllustration.vue` možno odstrániť.
- **`docs/navrhy-zlepseni.md`:**
  - Všetky 4 hlavné návrhy (`/akcie/online`, týždenná A4 výveska kanála, mestský/tematický digest, Magic Link + „Pre mňa") sú zatiaľ **neimplementované** a plne zapadajú do Pilierov 1 a 2 vyššie — odporúčam ich však nasadzovať **až hneď po oprave kritických P0/P1 chýb z Časti A**, aby nová návštevnosť nenarážala na posunuté časy či rozbitý preklik.

---

## 6. Odporúčaný postup realizácie (Kde začať hneď)

### Fáza 1 — Odstránenie bŕzd a oprava dôvery (1. týždeň, najvyšší dopad)
1. **Opraviť UTC → `Europe/Bratislava` a `JsonLd` pre Google Events** (body A1 #1, #2, #4) + mestské časti Bratislavy a Košíc (#3) + Viber/AI botov a clickjacking hlavičky v `.htaccess` (#5, #17).
2. **Opraviť P0 bugy v UI:** `watch` pri prekliku medzi podujatiami/kanálmi/miestami (#6), `auth.setActiveCanal(id)` v `UserDropdown` (#7), chýbajúci `redirect` na `/pozvanka/:token` (#8), `too_fast` slučku v `RemindMeButton` + 1-klikové sledovanie pre prihlásených (#9).
3. **Opraviť radenie akcií na profiloch a v embed widgete** (nadchádzajúce `ASC` oddelené od uplynulých — #10), SQL 500 pri `sort=upcoming` + `search` (#12), prvotné načítanie HTML pri `NoticeSourceChecker` (#14), `ResourceMerger` (#15) a vypnúť `CANAL_*_SIMULATE` (#16).
4. **Quick Wins na verejnom webe:** zapnúť `showTicketCta` na kartách, opraviť mobilný padding `/pre-organizatorov`, skryť prázdne *„Koho hľadáte"*, pridať Google Sign-In do 4. kroku `Nahrať plagát` a upraviť *„Organizátor od"*.

### Fáza 2 — Objaviteľnosť, mikro-interakcie a virálny prívod ľudí (2. – 4. týždeň)
1. **Rozšíriť vyhľadávanie** o mestá, miesta, organizátorov a rečníkov (bod A3 #13).
2. **1-klikové „☆ Zaujíma ma / Uložiť"** bez nutnosti účtu + počítadlo *„Chystá sa X ľudí"* + WhatsApp zdieľanie po rezervácii.
3. **Verejný adresár `/organizatori` a `/miesta`** + prepojenie zborových oznamov so stránkou mesta `/akcie/mesto/:slug`.
4. **Tlač týždennej A4 vývesky s QR kódom** pre kanály/zbory + jednoduché tlačidlo *„Poslať tip na akciu alebo web farnosti"* bez registrácie.

### Fáza 3 — Dlhodobá retencia a hodnota pre organizátorov (2. mesiac+)
1. **Týždenný mestský/tematický digest** (*„Tento víkend u vás"*) + živý odoberateľný kalendár `webcal://`.
2. **Sekcia „🔴 Živé vysielania a online" (`/akcie/online`)**.
3. **Magic Link prihlásenie** + osobný prehľad **„Pre mňa"** (podujatia + oznamy sledovaných kanálov).
4. **`PAY by square` QR platby** pri vstupenkách a dobrovoľných príspevkoch + samoobslužný generátor embed widgetu v dashboarde.
