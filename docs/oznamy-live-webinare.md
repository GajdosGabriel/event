# Oznamy počas prebiehania (Live webináre a Q&A)

Tento dokument sumarizuje návrhy, ako rozšíriť **oznamy** (`Event::FORMAT_NOTICE`) v programe kanála o funkcie, ktoré sa aktivujú vtedy, keď podujatie / webinár práve prebieha — s dôrazom na znovupoužitie existujúcich modulov z `Event`.

---

## Kontext a východisko

- Oznamy (`Event::FORMAT_NOTICE`) sú v databáze rovnaký model `Event` ako bežné podujatia. Vedia preto priamo znovupoužiť existujúce eventové moduly:
  - `QuestionBoard` a `QuestionBoardPhase::Live` (nástenka otázok z publika, fáza ±2 hodiny okolo termínu),
  - `Person` (prednášajúci / účinkujúci),
  - `HasFile` (podklady, prezentácie, PDF materiály),
  - `EventQuestion` / `EventQuestionnairePage` (spätná väzba po skončení),
  - `EventPublicShowPage` (plnohodnotný detail, ktorý pre oznam už dnes funguje).
- Webový klient (`c:\www\event\ui`) aj mobilná PWA (`c:\www\pwa-event`) sú postavené na Vue 3 + TypeScript a konzumujú ten istý endpoint `GET /api/canals/{canalId}/notices` (`ui/src/api/notices.ts` a `pwa-event/src/api/notices.ts`).
- Oba projekty už majú vlastný komponent `CanalProgram.vue` aj stránku nástenky otázok `QuestionBoardPage.vue`.

---

## Navrhované funkcie pre prebiehajúci oznam / webinár

> Všetky body 1–5 sú **✅ Vybavené (2026-12-29)** v `event` (`api/` + `ui/`) aj v `pwa-event`.

### 1. Stav „Práve prebieha“ (Live režim) — ✅ Vybavené
- Automatická detekcia podľa `start_at` a `end_at` (ak `end_at` chýba, použiť predvolené okno, napr. +90 alebo +120 minút od `start_at`).
- Vizuálne zvýraznenie v programe kanála: pulzujúca bodka a štítok *Naživo / Práve prebieha* (znovupoužitie štýlu z `OngoingEventsStrip.vue`).
- Pripnutie prebiehajúcej položky (alebo kompaktnej „Live“ karty) na vrch programu kanála, aby návštevník nemusel scrollovať.

### 2. Nástenka otázok (`QuestionBoard`) počas programu — ✅ Vybavené
- Znovupoužitie existujúceho modelu `QuestionBoard` a triedy `QuestionBoardPhase::Live` (±2 h okolo termínu).
- Ak má oznam otvorenú nástenku otázok, priamo v riadku oznamu v `CanalProgram.vue` sa zobrazí tlačidlo **Položiť otázku**, ktoré otvorí existujúcu stránku `/q/{token}` (`QuestionBoardPage.vue`).
- Moderátor / prednášajúci použije existujúce rozhrania (`QuestionWallPage.vue` a `EventQuestionsPage.vue`) bez potreby písať nové.

### 3. Pripojenie na webinár / stream (online URL) — ✅ Vybavené
- Voliteľný odkaz na pripojenie alebo vysielanie (Zoom, Google Meet, YouTube Live a pod.) uložený v `events.website` alebo v `meta.notice.stream_url`.
- **Pred začiatkom:** informácia „Online“ + existujúce tlačidlo *Prídem* (RSVP) a pridanie do kalendára.
- **Od cca 15 min pred začiatkom do konca:** výrazné hlavné tlačidlo **Pripojiť sa na webinár / Sledovať naživo**.
- Voliteľný režim ochrany odkazu: zobrazenie odkazu až po potvrdení účasti (*Som tu* cez existujúci endpoint `attendNotice`).

### 4. Zmena akcie podľa času (Pred → Počas → Po) — ✅ Vybavené
- **Pred začiatkom:** `Prídem` / `Mám záujem` (súčasné správanie) + `Pridať do kalendára`.
- **Počas prebiehania:** `Pripojiť sa` (ak je online odkaz) alebo `Sledujem / Som tu` + `Položiť otázku` (ak je zapnutá nástenka).
- **Po skončení:** `Pozrieť záznam` / `Materiály` (ak existujú) alebo odkaz na dotazník spätnej väzby (`EventQuestionnairePage`).

### 5. Prednášajúci, podklady a detail programu — ✅ Vybavené
- V rozbalenom detaile oznamu v `CanalProgram.vue` zobraziť priradené osoby (`persons`) a súbory na stiahnutie (`files`, napr. PDF podklady alebo prezentácia).
- Pri obsahovo bohatšom ozname doplniť nenápadný odkaz **Detail programu →** na existujúcu `EventPublicShowPage.vue`.

---

## Fáza 1 (MVP) — ako riešiť `event` a `pwa-event` spolu (API-first) — ✅ Vybavené (2026-12-29)

Oba projekty sa dajú riešiť naraz a čisto bez vytvárania monorepa alebo zdieľaného npm balíka. Spoločným „lepidlom“ je **spätne kompatibilný API kontrakt** v `c:\www\event\api`. Komponenty `CanalProgram.vue` v oboch projektoch sú malé (~300 riadkov), takže zdieľaný balík by pridal viac réžie než úžitku.

### 1. Spoločný backend kontrakt (`c:\www\event\api`)
- Spätne kompatibilne rozšíriť odpoveď `GET /api/canals/{canal}/notices` o voliteľné polia:
  - `is_live: boolean` (prípadne `phase: 'before' | 'live' | 'after'`),
  - `stream_url: string | null` (prípadne `join_url`),
  - `question_board: { token: string; is_open: boolean; questions_count: number } | null`.
- V dashboarde doplniť možnosť zadať odkaz na pripojenie a zapnúť nástenku otázok pre oznam (`DashboardBulletinController`, `NoticePublisher`, prípadne `EventEditPage.vue` / `EventShowPage.vue`).

### 2. Web klient (`c:\www\event\ui`)
- Doplniť nové polia do `ui/src/api/notices.ts`.
- V `ui/src/components/CanalProgram.vue` pridať „Naživo“ pás/štítok, tlačidlo **Pripojiť sa** a tlačidlo **Položiť otázku** (`/q/{token}`).
- V `ui/src/pages/canals/CanalBulletinPage.vue` pridať vstup pre stream URL a prepínač nástenky otázok.

### 3. PWA klient (`c:\www\pwa-event`)
- Doplniť rovnaké polia do `pwa-event/src/api/notices.ts` a `pwa-event/src/types/index.ts`.
- V `pwa-event/src/components/CanalProgram.vue` pridať mobilnú „Naživo“ kartu, tlačidlo **Pripojiť sa** a priame otvorenie existujúcej `pwa-event/src/pages/QuestionBoardPage.vue` (`/q/{token}`).
- **Bonus pre ďalšiu fázu v PWA:** `pwa-event` už obsahuje `src/stores/push.ts`, takže neskôr sa dá nad rovnakým backendom pridať aj push notifikácia typu *„Webinár začína o 15 minút“*.

### Odporúčané poradie nasadenia
1. Nasadiť spätne kompatibilné rozšírenie API v `event/api` (staré verzie klientov ostanú funkčné).
2. Aktualizovať `event/ui` (web + dashboard pre organizátorov).
3. Aktualizovať `pwa-event` (mobilná PWA).

---

## Doplnkové funkcie — ✅ Vybavené (2026-12-29)

- [x] **Úprava `stream_url`, `recording_url` a ochrany odkazu na existujúcom ozname:** sekcia *Webinár a záznam* v `EventEditPage.vue` (`PUT /api/dashboard/events/{id}` + `EventResource`).
- [x] **Voliteľná ochrana odkazu na webinár („Som tu — získať odkaz“):** pri `require_attendance = true` vráti `GET /api/canals/{canal}/notices` `stream_url: null`, `has_stream: true` a odkaz sa odomkne až v odpovedi `POST /api/events/{event}/attendance`.
- [x] **Verejná spätná väzba po skončení oznamu:** tabuľka `notice_feedback`, `POST /api/events/{event}/feedback` a 5-hviezdičkový formulár v `CanalProgram.vue` (web aj PWA).
- [x] **Push notifikácie pred začiatkom webinára:** tabuľka `push_subscriptions`, `POST/DELETE /api/push-subscriptions`, `WebPushSender`, cron `app:notices-notify-starting` (každých 5 min), service worker `public/sw-push.js` a lokálne live upozornenie v `pwa-event/src/stores/push.ts`. *(Pre server-side Web Push stačí doplniť `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` do produkčného `.env` a `VITE_VAPID_PUBLIC_KEY` do `pwa-event/.env.production`.)*

---

## Otvorené rozhodnutia pred implementáciou

- [x] **Viditeľnosť odkazu na webinár:** verejný hneď pre každého počas live okna (15 min pred začiatkom až do konca).
- [x] **Rozsah aktivácie:** zobrazovať „Naživo“ režim a nástenku otázok pre všetky oznamy (celodenné bez streamu a otvorenej nástenky nesvietia ako live).
- [x] **Predvolená dĺžka trvania bez `end_at`:** 90 minút od začiatku.
- [x] **Dostupnosť nástenky mimo live fázy:** viditeľná priamo v live režime a po rozbalení oznamu aj mimo live fázy (režim FAQ).
