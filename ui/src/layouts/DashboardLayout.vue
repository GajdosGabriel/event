<template>
  <div class="layout-shell" :class="{ collapsed }">
    <aside class="aside">
      <RouterLink to="/dashboard" class="aside-brand">
        <!-- Rovnaké logo ako vo verejnej časti; do zbaleného panela sa nápis
             nezmestí, tam zostáva len znak. -->
        <BrandMark class="brand-mark" />
        <span class="brand-copy">
          <BrandLogo />
          <small>{{ auth.canalName || t('nav.dashboard') }}</small>
        </span>
      </RouterLink>

      <nav class="aside-nav">
        <RouterLink to="/dashboard/events" class="aside-link" :class="{ active: inSection('/dashboard/events') }" :title="collapsed ? t('nav.events') : undefined">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/></svg>
          <span class="nav-label">{{ t('nav.events') }}</span>
        </RouterLink>
        <RouterLink to="/dashboard/moje-listky" class="aside-link" :class="{ active: inSection('/dashboard/moje-listky') }" :title="collapsed ? t('nav.myTickets') : undefined">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 9V7a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 100 6v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2a2 2 0 100-6z"/><path stroke-linecap="round" d="M13 5v14"/></svg>
          <span class="nav-label">{{ t('nav.myTickets') }}</span>
        </RouterLink>
        <details class="management-nav" :open="managementActive">
          <summary class="aside-link cursor-pointer" :title="t('eventJourney.manage')">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            <span class="nav-label">{{ t('eventJourney.manage') }}</span>
          </summary>
          <div class="management-links">
        <RouterLink to="/dashboard/canals" class="aside-link" :class="{ active: inSection('/dashboard/canals') }" :title="collapsed ? t('nav.canals') : undefined">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
          <span class="nav-label">{{ t('nav.canals') }}</span>
        </RouterLink>
        <RouterLink to="/dashboard/venues" class="aside-link" :class="{ active: inSection('/dashboard/venues') }" :title="collapsed ? t('nav.venues') : undefined">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2C8.134 2 5 5.134 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.866-3.134-7-7-7zm0 9a2 2 0 110-4 2 2 0 010 4z"/></svg>
          <span class="nav-label">{{ t('nav.venues') }}</span>
        </RouterLink>
        <RouterLink to="/dashboard/organizations" class="aside-link" :class="{ active: inSection('/dashboard/organizations') }" :title="collapsed ? t('nav.organizations') : undefined">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4M9 10h.01M15 10h.01M9 14h.01M15 14h.01"/></svg>
          <span class="nav-label">{{ t('nav.organizations') }}</span>
        </RouterLink>
        <RouterLink to="/dashboard/files" class="aside-link" :class="{ active: inSection('/dashboard/files') }" :title="collapsed ? t('nav.files') : undefined">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
          <span class="nav-label">{{ t('nav.files') }}</span>
        </RouterLink>
          </div>
        </details>
        <RouterLink to="/dashboard/spravy" class="aside-link" :class="{ active: inSection('/dashboard/spravy') }" :title="collapsed ? t('nav.messages') : undefined">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
          <span class="nav-label">{{ t('nav.messages') }}</span>
          <span v-if="unread > 0" class="nav-badge">{{ unread > 99 ? '99+' : unread }}</span>
        </RouterLink>
      </nav>

      <button class="toggle-btn" @click="toggle" :title="collapsed ? t('nav.expand') : t('nav.collapse')">
        <svg class="toggle-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" :d="collapsed ? 'M9 5l7 7-7 7' : 'M15 19l-7-7 7-7'" />
        </svg>
        <span class="nav-label">{{ t('nav.collapse') }}</span>
      </button>
    </aside>

    <div class="content-shell">
      <header class="header">
        <RouterLink to="/dashboard" class="brand">{{ t('nav.dashboard') }}</RouterLink>
        <nav class="header-nav">
          <RouterLink :to="helpLink" class="help-link" :title="t('messages.helpCta')">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="hidden sm:inline">{{ t('nav.help') }}</span>
          </RouterLink>
          <LangSwitcher variant="teal" />
          <NotificationBell />
          <UserDropdown variant="teal" logout-to="login" />
        </nav>
      </header>

      <main class="body">
        <div class="body-inner">
          <div class="page-content">
            <!-- A different record needs fresh page state; query filters keep the current page. -->
            <RouterView :key="route.path" />
          </div>

          <aside v-if="munResource" class="right-aside">
            <MunicipalityAside scope="dashboard" :resource="munResource" />
          </aside>
        </div>
      </main>

      <footer class="footer flex flex-wrap items-center justify-between gap-3 text-sm">
        <span>© {{ new Date().getFullYear() }} Tixio</span>
        <nav class="flex flex-wrap gap-4">
          <RouterLink to="/obchodne-podmienky" class="text-slate-600 hover:text-slate-900">{{ t('legal.terms') }}</RouterLink>
          <RouterLink to="/ochrana-osobnych-udajov" class="text-slate-600 hover:text-slate-900">{{ t('legal.privacy') }}</RouterLink>
        </nav>
      </footer>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { unreadMessageCount } from '@/api/messages'
import UserDropdown from '@/components/UserDropdown.vue'
import NotificationBell from '@/components/NotificationBell.vue'
import MunicipalityAside from '@/components/MunicipalityAside.vue'
import LangSwitcher from '@/components/LangSwitcher.vue'
import BrandLogo from '@/components/BrandLogo.vue'
import BrandMark from '@/components/BrandMark.vue'
import { useI18n } from '@/i18n'
import { useAreaHead } from '@/composables/useAreaHead'

const auth = useAuthStore()
const route = useRoute()
const { t } = useI18n()
useAreaHead('dashboard')

// Odznak neprečítaných. Bez pollingu — obnoví sa pri prechode medzi stránkami
// dashboardu, čo na inbox stačí a nedrží otvorený request na pozadí.
const unread = ref(0)

async function refreshUnread() {
  try {
    unread.value = await unreadMessageCount()
  } catch {
    unread.value = 0
  }
}

onMounted(refreshUnread)
watch(() => route.path, refreshUnread)

// „Pomoc" otvorí nový dotaz podpore a pribalí stránku, z ktorej človek prišiel.
const helpLink = computed(() => ({
  path: '/dashboard/spravy/podpora',
  query: { new: '1', ...(inSection('/dashboard/spravy') ? {} : { from: route.fullPath }) },
}))

const STORAGE_KEY = 'dashboard-sidebar-collapsed'
const collapsed = ref(localStorage.getItem(STORAGE_KEY) === '1')

function toggle() {
  collapsed.value = !collapsed.value
  localStorage.setItem(STORAGE_KEY, collapsed.value ? '1' : '0')
}

// Položka menu ostáva zvýraznená aj na detailoch a podstránkach sekcie
// (napr. /dashboard/events/12/edit). RouterLink si to sám neodvodí, lebo
// detailné routy sú súrodenci indexu, nie jeho potomkovia.
function inSection(prefix: string): boolean {
  return route.path === prefix || route.path.startsWith(prefix + '/')
}

const managementActive = computed(() => ['canals', 'venues', 'organizations', 'files'].some(section => inSection(`/dashboard/${section}`)))

const MUN_RESOURCES = ['events', 'canals', 'venues']
const munResource = computed(() => {
  const segs = route.path.split('/').filter(Boolean)
  // only show on index pages: /dashboard/<resource>
  if (segs.length !== 2) return null
  return MUN_RESOURCES.includes(segs[1]) ? segs[1] : null
})
</script>

<style scoped>
@reference "tailwindcss";

.layout-shell {
  @apply grid min-h-screen bg-slate-100;
  transition: grid-template-columns 0.22s ease;
}
.content-shell {
  @apply grid min-h-screen min-w-0 grid-rows-[auto_1fr_auto];
}
.header {
  @apply relative z-30 flex items-center justify-between px-5 py-4 text-white;
  background: linear-gradient(135deg, rgb(30 64 70) 0%, rgb(17 94 89) 100%);
  @apply border-b border-teal-300/30 text-teal-50 shadow-sm;
}
.brand { @apply font-bold tracking-wide text-white no-underline; }
.header-nav { @apply ml-auto flex items-center gap-3; }
.help-link { @apply inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-sm font-medium text-teal-50/85 no-underline hover:bg-white/10 hover:text-white; }

/* Aside */
.aside {
  @apply sticky top-0 z-40 flex flex-col border-r border-slate-800 p-3 text-white;
  overflow-x: hidden;
  background: linear-gradient(180deg, rgb(30 64 70) 0%, rgb(19 78 74) 100%);
  transition: width 0.22s ease;
}
.aside-brand {
  @apply flex shrink-0 items-center gap-3 rounded-lg px-2 py-2 text-white no-underline hover:bg-teal-200/12 overflow-hidden;
}
.brand-mark { @apply hidden size-9 shrink-0 rounded-lg shadow-sm ring-1 ring-white/20; }
.brand-copy { @apply min-w-0 overflow-hidden transition-all duration-200; }
.brand-copy small { @apply mt-1 block truncate text-xs text-teal-100/70; }

.management-links { padding-left: 0.5rem; }
.management-nav summary { list-style: none; }
.management-nav summary::-webkit-details-marker { display: none; }
.aside-nav { @apply mt-3 flex flex-col gap-0.5; }
.nav-icon { @apply h-5 w-5 shrink-0; }
.nav-label { @apply overflow-hidden whitespace-nowrap transition-all duration-200; }
.aside-link {
  @apply flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-semibold text-teal-50/80 no-underline hover:bg-teal-200/12 hover:text-white overflow-hidden;
}
.aside-link.active { @apply bg-teal-300 text-teal-950; }
.nav-badge {
  @apply ml-auto shrink-0 rounded-full bg-teal-300 px-1.5 py-0.5 text-[0.65rem] font-bold leading-none text-teal-950;
}
.aside-link.active .nav-badge { @apply bg-teal-900 text-teal-50; }
/* V zbalenom paneli nie je miesto na číslo — ostane len bodka pri ikone. */
.collapsed .nav-badge { @apply ml-0 size-2 p-0 text-transparent; }

/* Toggle button */
.toggle-btn {
  @apply mt-auto flex items-center justify-center rounded-lg p-2 text-teal-100/60 hover:bg-teal-200/12 hover:text-white cursor-pointer border-0 bg-transparent;
}
.toggle-icon { @apply h-4 w-4 transition-transform duration-200; }

/* Collapsed state */
.collapsed .aside-brand { @apply justify-center px-0; }
.collapsed .brand-mark { @apply block; }
.collapsed .brand-copy { @apply hidden; }
.collapsed .nav-label { @apply w-0 opacity-0; }
.collapsed .aside-link { @apply justify-center px-2; }
.collapsed .toggle-btn { @apply justify-center; }

/* clip, nie auto: overflow-auto robil z <main> scroll kontajner, ktorý nikdy
   nescrolloval (výška rastie s obsahom, scrolluje okno) — a sticky vnútri
   administrácie (panel formulára, lišta Uložiť) sa preto nikdy neprilepil.
   Široké tabuľky majú vlastný overflow-x-auto. */
.body { @apply min-w-0 overflow-x-clip p-4; }
.body-inner { @apply mx-auto flex min-h-full w-full max-w-[1300px] gap-4; }
.page-content { @apply min-w-0 flex-1; }
.right-aside { @apply hidden xl:block w-72 shrink-0 self-stretch border-l border-slate-200; }
.footer { @apply border-t border-slate-200 bg-white px-5 py-4 text-slate-600; }

@media (min-width: 768px) {
  .layout-shell { grid-template-columns: 210px minmax(0, 1fr); }
  .layout-shell.collapsed { grid-template-columns: 60px minmax(0, 1fr); }
  .aside {
    height: 100vh;
    overflow-y: auto;
  }
}

/* Mobile: aside becomes a compact bottom tab bar instead of a tall block */
@media (max-width: 767px) {
  .aside {
    @apply fixed inset-x-0 bottom-0 top-auto z-50 h-auto flex-row items-stretch justify-around gap-1 border-r-0 border-t border-teal-300/30 p-1;
  }
  .aside-brand,
  .toggle-btn { @apply hidden; }
  .aside-nav { @apply mt-0 flex-1 flex-row justify-around gap-0.5; }
  .aside { overflow: visible; }
  .management-nav { @apply relative flex-1; }
  .management-links { @apply absolute bottom-full right-0 mb-2 w-52 rounded-xl bg-teal-950 p-2 shadow-xl; }
  .management-links .aside-link { @apply flex-row justify-start px-3 py-3 text-sm; }
  .management-links .nav-label { @apply w-auto text-sm opacity-100; }
  .aside-link { @apply flex-1 flex-col items-center gap-1 rounded-md px-1 py-1.5 text-[0.62rem] font-medium; }
  .nav-label { @apply w-auto text-[0.62rem] leading-none opacity-100; }
  /* Keep footer/content clear of the fixed bar */
  .content-shell { @apply pb-16; }
}
</style>
