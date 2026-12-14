# Návrhy na zlepšenie portálu Tixio (rast návštevnosti a registrácií)

Tento dokument zhŕňa návrhy na rozvoj neziskového portálu **Tixio**, zamerané na prilákanie nových návštevníkov, ich pravidelnú návratnosť a konverziu na registrovaných používateľov.

---

## Odporúčané priority (Top 4 návrhy na realizáciu)

| Poradie | Návrh | Hlavný prínos | Náročnosť |
|---|---|---|---|
| **1.** | **Sekcia „Živé vysielania a online“ (`/akcie/online`)** | Pravidelná návratnosť, nadväzuje na existujúce funkcie a obľúbený smer | Nízka – stredná |
| **2.** | **Automatická týždenná výveska (A4 s QR kódom)** | Organický offline → online prívod ľudí zo zborov, farností a obcí | Nízka – stredná |
| **3.** | **Týždenný regionálny/tematický e-mailový prehľad** | Stabilná návratnosť návštevníkov z vyhľadávačov | Stredná |
| **4.** | **Osobný prehľad „Pre mňa“ + Magic Link** | Jasný dôvod na založenie účtu a bezbolestné prihlásenie bez hesla | Stredná |

---

### 1. Sekcia „Živé vysielania a online“ (`/akcie/online`)

**Cieľ:** Prilákať pravidelných návštevníkov (aj seniorov, chorých, ľudí mimo mesta či v zahraničí) a zviditeľniť online prenosy, ktoré dnes zanikajú v bežnom výpise (a na mape sa nezobrazujú).

- **Rýchly filter a SEO stránka:** Nový čip **🔴 Online / Vysielania** na úvodnej stránke vedľa časových skratiek (*Dnes / Tento víkend / Tento týždeň*) + samostatná stránka `/akcie/online`.
- **Zvýraznenie práve bežiacich prenosov:** Podobne ako `OngoingEventsStrip`, s jasným označením živého vysielania.
- **Prehrávanie z detailu podujatia:** Ak je v popise alebo zdroji odkaz na YouTube / Facebook Live / Zoom, zobraziť na `EventPublicShowPage` výraznú kartu **„Sledovať vysielanie“** (pri YouTube aj priamy vložený prehrávač po kliknutí, aby nespomaľoval načítanie).
- **Včasná pripomienka:** Pri online podujatiach posielať `Pripomeň mi` **15–30 minút pred začiatkom** s priamym tlačidlom na vysielanie.
- **Technický základ:** `OnlineVenue` už rozpoznáva online podujatia a `bodyLinks.ts` rozpoznáva YouTube/Zoom/Teams odkazy.

---

### 2. Automatická týždenná výveska (A4 na tlač s QR kódom)

**Cieľ:** Bezplatná organická propagácia v kostoloch, zboroch, kultúrnych domoch a na obecných úradoch — každá fyzická výveska privádza nových ľudí na Tixio.

- **Tlač jedným klikom:** Na stránke kanála (v dashboarde aj pri programe zboru) tlačidlo **„Vytlačiť týždenný program (A4)“**.
- **Obsah vývesky:** Čistý, čitateľný A4 formát (tlač z prehliadača alebo PDF/PNG cez existujúci `SlideRenderer`) s názvom kanála, programom na najbližších 7–14 dní (oznamy + podujatia) a v pätičke s **QR kódom na profil kanála**: *„Aktuálny program, zmeny a prihlasovanie nájdete na tixio.eu“*.
- **Prínos pre organizátorov:** Šetrí čas s ručným formátovaním vo Worde a motivuje udržiavať program aktuálny priamo na Tixio.
- **Technický základ:** `CanalProgram`, generovanie QR kódov a `SlideRenderer` (`EventInviteController`).

---

### 3. Týždenný e-mailový prehľad pre mesto alebo tému („Tento víkend u vás“)

**Cieľ:** Premeniť jednorazových návštevníkov z Googlu na ľudí, ktorí sa na Tixio vracajú každý týždeň.

- **Odber mesta alebo témy:** Na stránkach `/akcie/mesto/:slug` a `/akcie/tema/:slug` pridať jednoduchý odberový box v štýle `CanalFollow`: **„Dostávajte každý štvrtok prehľad podujatí v [meste / téme]“** (stačí e-mail, bez povinného účtu, s jednoklikovým odhlásením).
- **Automatický digest:** Raz týždenne (napr. štvrtok o 17:00) cron odošle jeden prehľadný e-mail s akciami na najbližší víkend a týždeň. Ak nič nové nepribudlo, e-mail sa neodošle.
- **Správa odberov:** Prihlásený používateľ uvidí a spravuje svoje odbery v `Moje lístky a odbery` (`MyTicketsPage`).
- **Technický základ:** Existujúci model `Subscription`, `SubmissionTicket` proti botom, `EmailSuppression` a plánovač v `api/routes/console.php`.

---

### 4. Osobný prehľad „Pre mňa“ + prihlásenie bez hesla (Magic Link)

**Cieľ:** Zvýšiť počet registrovaných používateľov tým, že registrácia bude bezbolestná a účet prinesie každodennú hodnotu navyše.

- **Prihlásenie jednorazovým odkazom (Magic Link):** Na prihlasovacej a registračnej stránke možnosť prihlásiť sa len zadaním e-mailu a kliknutím na odkaz v pošte (bez vymýšľania hesla — ideálne aj pre menej technických či starších používateľov). Po nastavení *Pripomeň mi* alebo *Sledovať kanál* jemne ponúknuť správu všetkých odberov na jednom mieste.
- **Záložka „Pre mňa“ na úvodnej stránke:** Pre prihlásených zjednotí na jednom mieste podujatia a zborové oznamy zo všetkých sledovaných kanálov, sledovaných osôb a nadchádzajúce vstupenky.
- **Ukladanie podujatí („Zaujíma ma / Uložiť“):** Ikona záložky na karte podujatia synchronizovaná cez účet medzi mobilom a počítačom.
- **Technický základ:** `useFollowedCanals`, `MyTicketsPage`, Laravel Sanctum session a e-mailová infraštruktúra.

---

## Ďalšie nápady do budúcna (backlog)

### Prilákanie návštevníkov a SEO
- **Verejný adresár organizátorov (`/organizatori`) a miest (`/miesta`):** Katalóg s filtrom podľa kraja a mesta (podobne ako existujúce `/osoby`) pre lepšie SEO a ľahšie objavovanie kanálov na sledovanie.
- **Odoberateľný kalendár (`webcal://`):** Živý iCal feed pre celý kanál, mesto alebo používateľov „Môj program“, ktorý sa automaticky aktualizuje v Google/Apple kalendári.

### Komunitný a virálny rast
- **Spolujazda pri väčších podujatiach („Ponúkam / hľadám odvoz“):** Jednoduchá nástenka na detaile podujatia len pre prihlásených používateľov — rieši dopravu na konferencie/koncerty a silno motivuje k registrácii.
- **Pozvanie priateľov a jemný sociálny dôkaz:** Po registrácii alebo kliknutí „Prídem“ ponúknuť zdieľanie pozvánky cez WhatsApp/Messenger; pri podujatiach a oznamoch zobrazovať anonymný počet záujemcov (napr. *„Chystá sa 18 ľudí“*).
- **Nábor dobrovoľníkov na podujatie:** Zoznam potrebných služieb (vchod, občerstvenie, zvuk, fotenie), na ktoré sa prihlásení používatelia môžu zapísať.

### Podpora neziskového fungovania a mobilný zážitok
- **Dobrovoľný príspevok cez PAY by square QR kód:** Možnosť pridať na podujatie/kanál slovenský bankový QR kód bez poplatkov platobných brán, plus nenápadná podpora prevádzky neziskového portálu Tixio.
- **Web Push notifikácie (PWA):** Využiť existujúce `manifest.webmanifest` a `sw.js` na voliteľné push upozornenia (15 min pred živým vysielaním, zmena termínu, nová akcia sledovaného kanála).
