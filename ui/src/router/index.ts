import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { idFromRouteParam, PUBLIC_EVENTS } from '@/utils/publicUrl'
import { internalRedirect } from '@/utils/authRedirect'
import { endNavigation, startNavigation } from '@/composables/useNavigationProgress'
import { isChunkLoadError, reloadOnStaleChunk } from '@/utils/chunkReload'

const ResourceIndex = () => import('@/pages/ResourceIndexPage.vue')
const EventListPage = () => import('@/pages/events/EventListPage.vue')
const LegalPage = () => import('@/pages/legal/LegalPage.vue')
// Rovnaká obrazovka v dashboarde aj v admine — rozsah rozlišuje prop `scope`.
const NotFoundPage = () => import('@/pages/NotFoundPage.vue')
const FileListPage = () => import('@/pages/files/FileListPage.vue')

const router = createRouter({
  history: createWebHistory(),
  routes: [
    // Public
    {
      path: '/',
      component: () => import('@/layouts/PublicLayout.vue'),
      children: [
        { path: '', name: 'home', component: () => import('@/pages/home/HomePage.vue') },
        { path: 'login', name: 'login', component: () => import('@/pages/auth/LoginPage.vue'), meta: { guestOnly: true } },
        { path: 'register', name: 'register', component: () => import('@/pages/auth/RegisterPage.vue'), meta: { guestOnly: true } },
        // Obnova hesla. Slovenské cesty ako pri ostatných verejných stránkach —
        // `/obnova-hesla/{token}` chodí v e-maile, adresa je v query.
        { path: 'zabudnute-heslo', name: 'password-forgot', component: () => import('@/pages/auth/ForgotPasswordPage.vue') },
        { path: 'obnova-hesla/:token', name: 'password-reset', component: () => import('@/pages/auth/ResetPasswordPage.vue') },
        { path: 'prihlasenie-odkazom/:token', name: 'magic-link', component: () => import('@/pages/auth/MagicLinkPage.vue') },
        { path: 'verify-email', name: 'verify-email', component: () => import('@/pages/auth/VerifyEmailPage.vue') },
        { path: 'verify-email/:token', name: 'verify-email-link', component: () => import('@/pages/auth/VerifyEmailLinkPage.vue') },
        // „Prihlásiť sa" na akciu z hlascirkvi.sk — rezervácia jedným klikom.
        { path: 'prihlasenie/:id(\\d+)', name: 'event-signup', component: () => import('@/pages/events/EventSignupPage.vue') },
        // Verejný katalóg. Statické segmenty (`tento-vikend`, `mesto`, `tema`)
        // sú landing stránky s vlastným title a popisom — bez nich existoval
        // zoznam podujatí len ako homepage s query parametrami, ktorú nemá
        // vyhľadávač ako indexovať.
        { path: 'akcie', name: 'events-public-index', component: EventListPage },
        { path: 'akcie/tento-vikend', name: 'events-public-weekend', component: EventListPage, props: { variant: 'weekend' } },
        { path: 'akcie/online', name: 'events-public-online', component: EventListPage, props: { variant: 'tag', slug: 'online' } },
        { path: 'ulozene', name: 'saved-events', component: () => import('@/pages/events/SavedEventsPage.vue') },
        // Archív. Skončené podujatia zmiznú z výpisu, ale ich detaily žijú
        // ďalej — bez tejto stránky by na ne z portálu neviedol žiadny odkaz
        // a vyhľadávač by ich časom vyhodil z indexu ako nedostupné.
        { path: 'akcie/archiv', name: 'events-public-archive', component: EventListPage, props: { variant: 'archive' } },
        {
          path: 'akcie/mesto/:slug',
          name: 'events-public-municipality',
          component: EventListPage,
          props: (route) => ({ variant: 'municipality', slug: route.params.slug }),
        },
        {
          path: 'akcie/tema/:slug',
          name: 'events-public-tag',
          component: EventListPage,
          props: (route) => ({ variant: 'tag', slug: route.params.slug }),
        },
        // `akcie/{id}/{slug}`: routuje sa len id, slug je ozdoba pre človeka a
        // pre vyhľadávač. Je nepovinný, aby fungovalo aj holé `/akcie/42`.
        // Obmedzenie na číslice drží detail oddelený od landing segmentov
        // (`mesto`, `tema`), takže sa nemôžu prekryť.
        {
          path: 'akcie/:id(\\d+)/:slug?',
          name: 'event-public-show',
          component: () => import('@/pages/events/EventPublicShowPage.vue'),
        },
        { path: 'miesta', name: 'venues-public-index', component: () => import('@/pages/venues/VenuePublicIndexPage.vue') },
        { path: 'miesta/:slugId', name: 'venue-public-show', component: () => import('@/pages/venues/VenuePublicShowPage.vue') },
        { path: 'organizatori', name: 'canals-public-index', component: () => import('@/pages/canals/CanalPublicIndexPage.vue') },
        { path: 'organizatori/:slugId', name: 'canal-public-show', component: () => import('@/pages/canals/CanalPublicShowPage.vue') },
        // Ľudia, ktorí na podujatiach pôsobia — zrkadlo `PublicUrl::PERSONS`.
        { path: 'osoby', name: 'persons-public-index', component: () => import('@/pages/persons/PersonPublicIndexPage.vue') },
        { path: 'osoby/:slug', name: 'person-public-show', component: () => import('@/pages/persons/PersonPublicShowPage.vue') },

        // Pôvodný prefix podujatí `/podujatia/*`. Adresy sú zaindexované,
        // rozposlané v e-mailoch a zdieľané, takže musia ostať funkčné.
        // Detail mal tvar `{slug}-{id}`, preto sa z neho id vyberá rovnako
        // ako predtým — číslom za poslednou pomlčkou.
        { path: 'podujatia', redirect: PUBLIC_EVENTS },
        { path: 'podujatia/tento-vikend', redirect: `${PUBLIC_EVENTS}/tento-vikend` },
        { path: 'podujatia/archiv', redirect: `${PUBLIC_EVENTS}/archiv` },
        { path: 'podujatia/mesto/:slug', redirect: (to) => `${PUBLIC_EVENTS}/mesto/${to.params.slug}` },
        { path: 'podujatia/tema/:slug', redirect: (to) => `${PUBLIC_EVENTS}/tema/${to.params.slug}` },
        {
          path: 'podujatia/:slugId',
          redirect: (to) => `${PUBLIC_EVENTS}/${idFromRouteParam(to.params.slugId)}`,
        },

        // Pôvodné číselné adresy. Sú rozposlané v e-mailoch a zdieľané, takže
        // musia ostať funkčné; kanonickú podobu z nich urobí presmerovanie
        // (na produkcii navyše 301 v .htaccess — pozri deploy/htaccess.md).
        { path: 'events/:id', redirect: (to) => `${PUBLIC_EVENTS}/${to.params.id}` },
        { path: 'venues/:id', redirect: (to) => `/miesta/${to.params.id}` },
        { path: 'canals/:id', redirect: (to) => `/organizatori/${to.params.id}` },
        // „Nahrajte plagát, o všetko ostatné sa postaráme." Zámerne verejné —
        // analýza beží bez účtu, registráciu si sprievodca vypýta až na konci.
        { path: 'nahrat-plagat', name: 'poster-upload', component: () => import('@/pages/posters/PosterUploadPage.vue') },
        // Návrat k rozpracovanému plagátu z odkazu v e-maile (token je v query).
        { path: 'nahrat-plagat/:id', name: 'poster-upload-draft', component: () => import('@/pages/posters/PosterUploadPage.vue') },
        { path: 'tickets/:uuid', name: 'ticket-public-show', component: () => import('@/pages/tickets/TicketPublicShowPage.vue') },
        // Vlastné vstupenky sa presunuli do dashboardu. Pôvodná adresa chodí
        // v notifikáciách a e-mailoch, takže musí ostať funkčná.
        { path: 'moje-listky', redirect: '/dashboard/moje-listky' },
        { path: 'rsvp/:token', name: 'rsvp', component: () => import('@/pages/rsvp/RsvpPage.vue') },
        // Odhlásenie z „Pripomeň mi". Chodí v pätičke každého e-mailu z odberu,
        // takže sa adresa nesmie meniť; segment drží PublicUrl::UNSUBSCRIBE.
        { path: 'odhlasenie/:token', name: 'unsubscribe', component: () => import('@/pages/subscriptions/UnsubscribePage.vue') },
        // Otázky z publika. Jediná verejná cesta bez slovenského slova — adresa
        // sa premieta na plátno a ľudia v zadnom rade si ju prepisujú rukou,
        // takže každý znak navyše je cena. Segment drží PublicUrl.QUESTIONS
        // na backende a jeho dvojička v utils/publicUrl.ts.
        { path: 'q/:token', name: 'question-board', component: () => import('@/pages/questions/QuestionBoardPage.vue') },
        // Premietacia stena tej istej nástenky — pre projektor, nie pre telefón.
        { path: 'q/:token/stena', name: 'question-wall', component: () => import('@/pages/questions/QuestionWallPage.vue') },
        // Pozvánka do tímu kanála z e-mailu. Zámerne bez requiresAuth — detail
        // ukáže aj neprihlásenému, prijatie si prihlásenie vypýta samo.
        { path: 'pozvanka/:token', name: 'canal-invitation', component: () => import('@/pages/canals/CanalInvitationPage.vue') },
        // Prevzatie kanála z e-mailu: posúdenie žiadosti kontaktnou schránkou
        // a námietka proti prevzatiu. Bez prihlásenia — autorizuje token.
        // Po odhlásení nevyžiadaných e-mailov (EmailUnsubscribeController).
        { path: 'odhlasenie', name: 'unsubscribed', component: () => import('@/pages/UnsubscribedPage.vue') },
        { path: 'prevzatie/namietka/:token', name: 'canal-claim-contest', component: () => import('@/pages/canals/CanalClaimPage.vue'), props: { mode: 'contest' } },
        { path: 'prevzatie/:token', name: 'canal-claim-confirm', component: () => import('@/pages/canals/CanalClaimPage.vue'), props: { mode: 'confirm' } },
        // Čo portál ponúka organizátorom. Adresa chodí v e-mailoch a v textoch
        // kampaní ({odkaz_pre_organizatorov}), takže sa nesmie meniť.
        { path: 'pre-organizatorov', name: 'for-organizers', component: () => import('@/pages/organizers/ForOrganizersPage.vue') },
        // Právne dokumenty. Adresy sú súčasťou súhlasu pri registrácii a chodia
        // v pätičke e-mailov, takže sa nesmú meniť — pri zmene znenia sa mení
        // len obsah a verzia (ui/src/content/legal), nie URL.
        {
          path: 'obchodne-podmienky',
          name: 'legal-terms',
          component: LegalPage,
          props: { kind: 'terms' },
        },
        {
          path: 'ochrana-osobnych-udajov',
          name: 'legal-privacy',
          component: LegalPage,
          props: { kind: 'privacy' },
        },
        // Neplatné ID podujatia (`/akcie/abc`) a všetko ostatné, čo nemá trasu.
        // Statické `akcie/...` cesty vyššie majú prednosť.
        { path: 'akcie/:slug', name: 'event-public-not-found', component: NotFoundPage, props: { kind: 'event' } },
        { path: ':pathMatch(.*)*', name: 'not-found', component: NotFoundPage },
      ],
    },

    // Skener pre dobrovoľníkov pri vchode — bez účtu a bez navigácie portálu,
    // aby na mobile pri dverách nič nezavadzalo. Token odkazu je autorizácia.
    {
      path: '/vstup/:token',
      name: 'checkin-volunteer',
      component: () => import('@/pages/events/EventCheckinScannerPage.vue'),
      props: (to) => ({ linkToken: String(to.params.token) }),
    },

    // Embed — widget na cudzom webe. Vlastný layout bez hlavičky a pätičky;
    // stránky bežia nad tým istým verejným API ako portál.
    {
      path: '/embed',
      component: () => import('@/layouts/EmbedLayout.vue'),
      children: [
        {
          path: 'organizator/:slugId',
          name: 'embed-canal',
          component: () => import('@/pages/embed/EmbedCanalPage.vue'),
        },
        {
          path: 'podujatie/:slugId',
          name: 'embed-event',
          component: () => import('@/pages/embed/EmbedEventPage.vue'),
        },
      ],
    },

    // Dashboard
    {
      path: '/dashboard',
      component: () => import('@/layouts/DashboardLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'dashboard', component: () => import('@/pages/dashboard/DashboardPage.vue') },
        // Vlastné vstupenky a odbery. Dashboard je otvorený každému prihlásenému,
        // takže sem patrí aj návštevník, ktorý žiadny kanál nemá.
        { path: 'moje-listky', name: 'my-tickets', component: () => import('@/pages/tickets/MyTicketsPage.vue') },
        { path: 'events', name: 'dashboard-events', component: ResourceIndex, props: { resource: 'event' } },
        { path: 'events/create', name: 'dashboard-events-create', component: () => import('@/pages/events/EventEditPage.vue') },
        { path: 'events/:id', name: 'dashboard-events-show', component: () => import('@/pages/events/EventShowPage.vue') },
        { path: 'events/:id/edit', name: 'dashboard-events-edit', component: () => import('@/pages/events/EventEditPage.vue') },
        { path: 'events/:id/tickets', name: 'dashboard-events-tickets', component: () => import('@/pages/events/EventTicketsSettingsPage.vue') },
        { path: 'events/:id/tickets/create', name: 'dashboard-events-tickets-create', component: () => import('@/pages/events/EventTicketTypeEditPage.vue') },
        { path: 'events/:id/tickets/:typeId/edit', name: 'dashboard-events-tickets-edit', component: () => import('@/pages/events/EventTicketTypeEditPage.vue') },
        { path: 'events/:id/dotaznik', name: 'dashboard-events-questionnaire', component: () => import('@/pages/events/EventQuestionnairePage.vue') },
        { path: 'events/:id/attendees', name: 'dashboard-events-attendees', component: () => import('@/pages/events/EventAttendeesPage.vue') },
        { path: 'events/:id/checkin', name: 'dashboard-events-checkin', component: () => import('@/pages/events/EventCheckinScannerPage.vue') },
        { path: 'events/:id/otazky', name: 'dashboard-events-questions', component: () => import('@/pages/events/EventQuestionsPage.vue') },
        { path: 'canals', name: 'dashboard-canals', component: ResourceIndex, props: { resource: 'canal' } },
        { path: 'canals/create', name: 'dashboard-canals-create', component: () => import('@/pages/canals/CanalEditPage.vue') },
        { path: 'canals/:id', name: 'dashboard-canals-show', component: () => import('@/pages/canals/CanalShowPage.vue') },
        { path: 'canals/:id/bulletin', name: 'dashboard-canals-bulletin', component: () => import('@/pages/canals/CanalBulletinPage.vue') },
        { path: 'canals/:id/edit', name: 'dashboard-canals-edit', component: () => import('@/pages/canals/CanalEditPage.vue') },
        { path: 'venues', name: 'dashboard-venues', component: ResourceIndex, props: { resource: 'venue' } },
        { path: 'venues/create', name: 'dashboard-venues-create', component: () => import('@/pages/venues/VenueEditPage.vue') },
        { path: 'venues/:id', name: 'dashboard-venues-show', component: () => import('@/pages/venues/VenueShowPage.vue') },
        { path: 'venues/:id/edit', name: 'dashboard-venues-edit', component: () => import('@/pages/venues/VenueEditPage.vue') },
        { path: 'organizations', name: 'dashboard-organizations', component: () => import('@/pages/organizations/OrganizationListPage.vue') },
        { path: 'organizations/create', name: 'dashboard-organizations-create', component: () => import('@/pages/organizations/OrganizationEditPage.vue') },
        { path: 'organizations/:id/edit', name: 'dashboard-organizations-edit', component: () => import('@/pages/organizations/OrganizationEditPage.vue') },
        { path: 'municipalities', name: 'dashboard-municipalities', component: () => import('@/pages/dashboard/DashboardMunicipalitiesPage.vue') },
        { path: 'files', name: 'dashboard-files', component: FileListPage, props: { scope: 'dashboard' } },
        // Inbox prijatých správ. Slovenská cesta zámerne — odkazuje naň e-mail
        // s odpoveďou aj dlaždica „Neprečítané správy" v štatistikách.
        { path: 'spravy', name: 'dashboard-messages', component: () => import('@/pages/dashboard/DashboardMessagesPage.vue') },
        // Podpora — záložka Správ. Na `/:id` smeruje zvonček aj e-mail s odpoveďou.
        { path: 'spravy/podpora', name: 'dashboard-support', component: () => import('@/pages/dashboard/DashboardSupportPage.vue') },
        { path: 'spravy/podpora/:id(\\d+)', name: 'dashboard-support-ticket', component: () => import('@/pages/dashboard/DashboardSupportPage.vue') },
      ],
    },

    // Admin
    {
      path: '/admin',
      component: () => import('@/layouts/AdminLayout.vue'),
      meta: { requiresAuth: true, requiresSuperAdmin: true },
      children: [
        { path: '', name: 'admin', component: () => import('@/pages/admin/AdminIndexPage.vue') },
        { path: 'events', name: 'admin-events', component: ResourceIndex, props: { resource: 'event', scope: 'admin' } },
        { path: 'events/create', name: 'admin-events-create', component: () => import('@/pages/events/EventEditPage.vue'), props: { scope: 'admin' } },
        { path: 'events/:id', name: 'admin-events-show', component: () => import('@/pages/events/EventShowPage.vue'), props: { scope: 'admin' } },
        { path: 'events/:id/edit', name: 'admin-events-edit', component: () => import('@/pages/events/EventEditPage.vue'), props: { scope: 'admin' } },
        { path: 'canals', name: 'admin-canals', component: ResourceIndex, props: { resource: 'canal', scope: 'admin' } },
        { path: 'canals/create', name: 'admin-canals-create', component: () => import('@/pages/canals/CanalEditPage.vue'), props: { scope: 'admin' } },
        { path: 'canals/:id', name: 'admin-canals-show', component: () => import('@/pages/canals/CanalShowPage.vue'), props: { scope: 'admin' } },
        { path: 'canals/:id/bulletin', name: 'admin-canals-bulletin', component: () => import('@/pages/canals/CanalBulletinPage.vue'), props: { scope: 'admin' } },
        { path: 'canals/:id/edit', name: 'admin-canals-edit', component: () => import('@/pages/canals/CanalEditPage.vue'), props: { scope: 'admin' } },
        { path: 'venues', name: 'admin-venues', component: ResourceIndex, props: { resource: 'venue', scope: 'admin' } },
        { path: 'venues/create', name: 'admin-venues-create', component: () => import('@/pages/venues/VenueEditPage.vue'), props: { scope: 'admin' } },
        { path: 'venues/:id', name: 'admin-venues-show', component: () => import('@/pages/venues/VenueShowPage.vue'), props: { scope: 'admin' } },
        { path: 'venues/:id/edit', name: 'admin-venues-edit', component: () => import('@/pages/venues/VenueEditPage.vue'), props: { scope: 'admin' } },
        { path: 'organizations', name: 'admin-organizations', component: () => import('@/pages/organizations/OrganizationListPage.vue'), props: { scope: 'admin' } },
        { path: 'organizations/create', name: 'admin-organizations-create', component: () => import('@/pages/organizations/OrganizationEditPage.vue'), props: { scope: 'admin' } },
        { path: 'organizations/:id/edit', name: 'admin-organizations-edit', component: () => import('@/pages/organizations/OrganizationEditPage.vue'), props: { scope: 'admin' } },
        { path: 'municipalities', name: 'admin-municipalities', component: () => import('@/pages/admin/AdminMunicipalitiesPage.vue') },
        // Výrazy, ktoré AI chýbali v číselníku štítkov. Slovenská cesta
        // zámerne — rovnako ako `oznamy` nižšie.
        { path: 'navrhy-stitkov', name: 'admin-tag-suggestions', component: () => import('@/pages/admin/AdminTagSuggestionsPage.vue') },
        { path: 'osoby', name: 'admin-persons', component: () => import('@/pages/admin/AdminPersonsPage.vue') },
        { path: 'prevzatia', name: 'admin-canal-claims', component: () => import('@/pages/admin/AdminCanalClaimsPage.vue') },
        { path: 'podpora', name: 'admin-support', component: () => import('@/pages/admin/AdminSupportPage.vue') },
        { path: 'podpora/:id(\\d+)', name: 'admin-support-ticket', component: () => import('@/pages/admin/AdminSupportPage.vue') },
        // Spotreba OpenAI (len prehľad). Slovenská cesta ako `oznamy`.
        { path: 'ai-spotreba', name: 'admin-ai-usage', component: () => import('@/pages/admin/AdminAiUsagePage.vue') },
        // Weby organizácií, z ktorých sa na kliknutie načítajú oznamy.
        { path: 'zdroje-oznamov', name: 'admin-notice-sources', component: () => import('@/pages/admin/AdminNoticeSourcesPage.vue') },
        // Dohľad nad kontaktmi kanálov a žiadosti o výmaz.
        { path: 'kontakty', name: 'admin-contacts', component: () => import('@/pages/admin/AdminContactsPage.vue') },
        // Denník udalostí — maily, prihlásenia, importy, cron.
        { path: 'dennik', name: 'admin-system-logs', component: () => import('@/pages/admin/AdminSystemLogsPage.vue') },
        // Všetky vstupenky/rezervácie a otázky z publika naprieč podujatiami.
        { path: 'vstupenky', name: 'admin-tickets', component: () => import('@/pages/admin/AdminTicketsPage.vue') },
        { path: 'otazky', name: 'admin-questions', component: () => import('@/pages/admin/AdminQuestionsPage.vue') },
        // Oznamy a bannery verejného layoutu. Slovenská cesta zámerne — rovnako
        // ako `spravy` v dashboarde.
        { path: 'oznamy', name: 'admin-announcements', component: () => import('@/pages/admin/AdminAnnouncementsPage.vue') },
        { path: 'users', name: 'admin-users', component: () => import('@/pages/admin/AdminUsersPage.vue') },
        { path: 'users/:id', name: 'admin-users-show', component: () => import('@/pages/admin/AdminUserShowPage.vue') },
        { path: 'users/:id/edit', name: 'admin-users-edit', component: () => import('@/pages/admin/AdminUserEditPage.vue') },
        { path: 'settings', name: 'admin-settings', component: () => import('@/pages/admin/AdminSettingsPage.vue') },
        { path: 'files', name: 'admin-files', component: FileListPage, props: { scope: 'admin' } },
        { path: 'tools', name: 'admin-tools', component: () => import('@/pages/admin/AdminToolsPage.vue') },
      ],
    },
  ],

  /**
   * Bez `scrollBehavior` drží Vue Router pozíciu z predchádzajúcej stránky —
   * detail otvorený z polovice zoznamu tak začínal v strede textu a návrat
   * späť skončil hocikde.
   *
   * Pri „späť" sa vracia uložená pozícia, ale až po krátkej pauze: zoznamy
   * ťahajú dáta až po namountovaní a do prázdnej stránky sa scrollovať nedá —
   * prehliadač by posun orezal na aktuálnu (nulovú) výšku dokumentu.
   */
  scrollBehavior(to, _from, savedPosition) {
    if (savedPosition) {
      return new Promise((resolve) => setTimeout(() => resolve(savedPosition), 120))
    }
    if (to.hash) return { el: to.hash, behavior: 'smooth' }
    return { top: 0 }
  },
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  // Prihlásený nemá čo robiť na /login a /register. Rešpektuje sa `redirect`,
  // ale len vnútorná cesta — inak by to bolo otvorené presmerovanie.
  if (to.meta.guestOnly && auth.isAuthenticated) {
    return internalRedirect(to.query.redirect) ?? { name: 'dashboard' }
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.requiresAuth && auth.isAuthenticated && !auth.identity) {
    await auth.fetchIdentity()
    if (!auth.isAuthenticated) {
      return { name: 'login', query: { redirect: to.fullPath } }
    }
  }

  if (to.meta.requiresSuperAdmin && !auth.isSuperAdmin) {
    return { name: 'dashboard' }
  }
})

router.beforeEach(() => { startNavigation() })
router.afterEach(endNavigation)
router.onError((error, to) => {
  endNavigation()
  if (isChunkLoadError(error)) {
    reloadOnStaleChunk(to?.fullPath)
  }
})

export default router
