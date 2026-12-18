<template>
  <!-- Verejný výpis podujatí. Používa ho homepage aj každá landing stránka
       (`/akcie`, `/akcie/mesto/...`, `/akcie/tema/...`), aby sa
       filtrovanie, stránkovanie a fasety nemuseli udržiavať dvakrát. -->
  <div>
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
      <div class="min-w-0">
        <component :is="headingLevel" class="mb-1 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ heading }}</component>
        <p class="text-base text-slate-500">{{ subheading }}</p>
      </div>

      <div class="flex w-full flex-wrap items-center justify-end gap-2 sm:w-auto">
        <!-- Zbalené hľadanie je len ikona, aby sa na telefóne zmestilo do
             jedného riadku s prepínačom pohľadu; po kliknutí sa roztiahne na
             plnú šírku. Stav zostáva v adrese (`?q=`) — výsledok sa dá poslať
             aj založiť a tlačidlo „späť" ho nezahodí. -->
        <SearchField
          v-model="search"
          :placeholder="t('filters.events.search')"
          :label="t('filters.events.searchLabel')"
          size="sm"
          history-key="public-events"
          @search="loadPage(1)"
        />

        <!-- Pod `xl` je bočný panel s krajmi a štítkami až za zoznamom aj
             stránkovaním — bez skratky by sa naň na telefóne nikto nedostal. -->
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 xl:hidden"
          @click="filtersPanel?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
        >
          <AppIcon name="filter" class="h-4 w-4 text-slate-500" />
          <!-- Na telefóne len ikona, nech sa panel zmestí do jedného riadku. -->
          <span class="sr-only sm:not-sr-only">{{ t('public.list.filtersJump') }}</span>
        </button>

        <!-- Prepínač zobrazenia je ten istý prvok ako karty v dashboarde,
             takže aj rovnako vyzerá — `.nav-tab.active` v styles.css. -->
        <div class="nav-tabs" role="group" :aria-label="t('public.list.viewLabel')">
          <button
            type="button"
            class="nav-tab"
            :class="{ active: view === 'agenda' }"
            :aria-pressed="view === 'agenda'"
            @click="setView('agenda')"
          >{{ t('public.list.agenda') }}</button>
          <button
            type="button"
            class="nav-tab"
            :class="{ active: view === 'grid' }"
            :aria-pressed="view === 'grid'"
            @click="setView('grid')"
          >{{ t('public.list.grid') }}</button>
          <button
            type="button"
            class="nav-tab"
            :class="{ active: view === 'map' }"
            :aria-pressed="view === 'map'"
            @click="setView('map')"
          >{{ t('public.list.map') }}</button>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,1fr)_320px]">
      <div ref="listTop" class="min-w-0 scroll-mt-4 space-y-4">
        <OngoingEventsStrip v-if="!search.trim() && !range && !list" :municipality="municipalityFilter" />

        <!-- Časové okná mali vlastné adresy, ale zo zoznamu na ne nič neviedlo —
             „tento víkend" sa dalo nájsť len tak, že o ňom človek už vedel. -->
        <!-- Homepage si filtre berie do úvodnej scény (`filtersTo`). Teleport,
             nie druhá kópia: stav filtrov aj načítanie ostávajú tu a v scéne
             sa len kreslia. `defer` počká, kým cieľ naozaj existuje; bez
             cieľa netreba čakať na nič a filtre sa kreslia hneď na mieste. -->
        <Teleport :to="filtersTo ?? 'body'" :disabled="!filtersTo" :defer="Boolean(filtersTo)">
        <nav :aria-label="t('filters.events.quick')" class="flex flex-wrap gap-1.5">
          <!-- Poradie ide časovo: všetky → dnes → víkend → týždeň → archív.
               „Dnes" a „týždeň" nemajú vlastnú adresu — sú len filtrom nad
               aktuálnym výpisom (zoznam aj mapa). -->
          <template v-for="shortcut in shortcuts" :key="shortcut.key">
            <button
              v-if="shortcut.key === 'all' && route.path === allPath"
              type="button"
              class="chip"
              :class="{ active: shortcut.active }"
              :aria-pressed="shortcut.active"
              @click="resetFilters"
            ><span aria-hidden="true">{{ shortcut.emoji }}</span> {{ shortcut.label }}</button>
            <button
              v-else-if="shortcut.window"
              type="button"
              class="chip"
              :class="{ active: quickWindow === shortcut.window }"
              :aria-pressed="quickWindow === shortcut.window"
              :disabled="Boolean(range) || list === 'past'"
              @click="quickWindow = quickWindow === shortcut.window ? null : shortcut.window"
            >
              <span aria-hidden="true">{{ shortcut.emoji }}</span>
              {{ shortcut.label }}
            </button>
            <RouterLink
              v-else
              :to="shortcut.to!"
              class="chip"
              :class="{ active: shortcut.active }"
              :aria-current="shortcut.active ? 'page' : undefined"
            >
              <span aria-hidden="true">{{ shortcut.emoji }}</span>
              {{ shortcut.label }}
            </RouterLink>
          </template>

          <!-- Zahraničné miesta má zmysel prepínať len na mape — v zozname sú
               rovnaké podujatia ako inak. -->
          <button
            v-if="view === 'map' && foreignCount"
            type="button"
            class="chip"
            :class="{ active: showForeign }"
            :aria-pressed="showForeign"
            @click="showForeign = !showForeign"
          >{{ t('public.list.mapForeign', { n: foreignCount }) }}</button>

          <!-- „V mojom okolí". V tom istom riadku ako časové skratky, lebo je
               to tá istá otázka, len v druhej osi: kedy verzus kde. -->
          <NearbyFilter :key="nearbyReset" @change="onNearbyChange" />
        </nav>
        </Teleport>

        <div>
          <!-- Kostra v tvare výsledku: text „Načítavam…" nechal plochu prázdnu
               a po dobehnutí obsah skočil o celú výšku zoznamu. -->
          <div v-if="loading" class="animate-pulse space-y-2" aria-hidden="true">
            <div v-if="view === 'grid'" class="grid grid-cols-1 gap-5 sm:grid-cols-2 md:grid-cols-3">
              <div v-for="n in 6" :key="n" class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-900/5">
                <div class="aspect-[4/3] w-full bg-slate-200" />
                <div class="space-y-2 p-4">
                  <div class="h-4 w-4/5 rounded bg-slate-200" />
                  <div class="h-3 w-1/2 rounded bg-slate-100" />
                </div>
              </div>
            </div>
            <div v-else class="space-y-3">
              <div v-for="n in 5" :key="n" class="flex gap-4 rounded-2xl bg-white p-3 ring-1 ring-slate-900/5">
                <div class="h-24 w-24 shrink-0 rounded-lg bg-slate-200 sm:h-28 sm:w-28" />
                <div class="min-w-0 flex-1 space-y-2 py-1">
                  <div class="h-4 w-3/5 rounded bg-slate-200" />
                  <div class="h-3 w-2/5 rounded bg-slate-100" />
                  <div class="h-3 w-4/5 rounded bg-slate-100" />
                </div>
              </div>
            </div>
          </div>

          <div v-else-if="error" class="rounded-xl border border-red-200 bg-red-50 p-4">
            <p class="mb-2 text-sm font-medium text-red-700">{{ error }}</p>
            <button
              type="button"
              class="rounded-lg bg-red-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-700"
              @click="loadPage(page)"
            >{{ t('common.retry') }}</button>
          </div>

          <!-- Prázdny stav bez východiska bol slepá ulička; teraz vždy ponúka
               krok späť k širšiemu výberu. -->
          <div v-else-if="(view === 'map' ? mapPoints.length : events.length) === 0" class="rounded-2xl bg-white p-10 text-center ring-1 ring-slate-900/5">
            <svg class="mx-auto mb-3 h-10 w-10 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
              <rect x="3" y="4" width="18" height="18" rx="2" />
              <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18M9 15h6" />
            </svg>
            <p class="mb-1 font-medium text-slate-700">
              {{ search.trim() ? t('public.list.emptySearch', { query: search.trim() }) : t('public.list.empty') }}
            </p>
            <p class="mb-4 text-sm text-slate-500">
              {{ hasActiveFilters ? t('public.list.emptyFiltered') : t('public.list.emptyHint') }}
            </p>
            <div class="flex flex-wrap justify-center gap-2">
              <button
                v-if="search.trim()"
                type="button"
                class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                @click="clearSearch"
              >{{ t('public.list.clearSearch') }}</button>
              <button
                v-if="quickWindow || nearby"
                type="button"
                class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                @click="resetFilters"
              >{{ t('public.list.allEvents') }}</button>
              <RouterLink
                v-if="hasRouteFilters"
                :to="PUBLIC_EVENTS"
                class="rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-semibold text-white no-underline hover:bg-blue-700"
              >{{ t('public.list.allEvents') }}</RouterLink>
            </div>
          </div>

          <template v-else>
            <EventsMap v-if="view === 'map'" :events="mapPoints" :show-foreign="showForeign" :truncated="Math.max(0, total - mapPoints.length)" />
            <EventAgenda v-else-if="view === 'agenda'" :events="events" :show-ticket-cta="showTicketCta" />
            <!-- Mriežka je o obrázkoch — obsahové štítky („Svätá omša“ a spol.)
                 sa tu neukazujú, na karte z nich boli dva riadky farby navyše.
                 Filtrovať sa cez ne dá naďalej v TagChips nad výpisom. -->
            <div v-else class="grid grid-cols-1 gap-5 sm:grid-cols-2 md:grid-cols-3">
              <EventCard
                v-for="event in events"
                :key="event.id"
                :id="event.id"
                :slug="event.slug"
                :name="event.name"
                :image-url="event.imageUrl"
                :image-url-large="event.imageUrlLarge"
                :date-label="event.dateRangeLabel"
                :start-at="event.startAt"
                :canal-name="event.canalName"
                :venue-name="event.venue?.name ?? null"
                :series-upcoming-count="event.seriesUpcomingCount"
                :distance-label="distanceLabel(event)"
                :ticket-cta="showTicketCta ? event.ticketCta : null"
              />
            </div>
          </template>

          <AppPaginator v-if="view !== 'map' && !loading && !error" :current-page="page" :last-page="lastPage" @change="goToPage" />
        </div>
      </div>

      <aside ref="filtersPanel" class="scroll-mt-4 space-y-4">
        <slot name="aside-top" />
        <MunicipalityAside scope="public" resource="events" :params="facetParams" />
        <TagChips :count="loading ? null : resultLabel" :params="facetParams" />
      </aside>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, defineAsyncComponent, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useHead } from '@unhead/vue'
import { indexEventMapPoints, indexEvents, type EventMapPoint } from '@/api/events'
import type { EventItem } from '@/types'
import EventCard from '@/components/EventCard.vue'
import EventAgenda from '@/components/EventAgenda.vue'
import OngoingEventsStrip from '@/components/OngoingEventsStrip.vue'
import AppPaginator from '@/components/AppPaginator.vue'
import MunicipalityAside from '@/components/MunicipalityAside.vue'
import TagChips from '@/components/TagChips.vue'
import NearbyFilter, { type NearbySelection } from '@/components/NearbyFilter.vue'
import SearchField from '@/components/SearchField.vue'
import AppIcon from '@/components/AppIcon.vue'
// Mapa ťahá Leaflet aj jeho CSS — načíta sa až keď si ju niekto zapne, inak
// by vyrástol balík každej verejnej stránky vrátane homepage.
const EventsMap = defineAsyncComponent(() => import('@/components/EventsMap.vue'))
import { useSettings, type PublicEventsView } from '@/composables/useSettings'
import { usePageQuery } from '@/composables/usePageQuery'
import { absoluteUrl, publicArchivePath, publicEventPath, publicWeekendPath, PUBLIC_EVENTS } from '@/utils/publicUrl'
import { useI18n, localeTag } from '@/i18n'
import { distanceKm, formatDistance, isDomestic, pointOf } from '@/utils/geo'

const props = withDefaults(defineProps<{
  heading: string
  subheading: string
  showTicketCta?: boolean
  /** Obec z cesty (`/akcie/mesto/{slug}`) — má prednosť pred `?municipality=`. */
  municipality?: string | number | null
  /** Štítok z cesty (`/akcie/tema/{slug}`) — má prednosť pred `?tags=`. */
  tags?: string | null
  /** Pomenované časové okno; dnes jediné `weekend`. */
  range?: string | null
  /**
   * Ktoré okno zoznam pýta od API. Dnes len `past` pre archív — ostatné
   * výpisy nechávajú predvolené `upcoming`.
   */
  list?: string | null
  /**
   * Úroveň nadpisu. Homepage má vlastné `h1` nad hero sekciou, tam je zoznam
   * až druhou úrovňou — dve `h1` na stránke by rozbili osnovu dokumentu.
   */
  headingLevel?: 'h1' | 'h2'
  /** CSS selektor prvku, do ktorého sa majú vykresliť rýchle filtre. */
  filtersTo?: string | null
}>(), {
  filtersTo: null,
  municipality: null,
  tags: null,
  range: null,
  list: null,
  headingLevel: 'h1',
  showTicketCta: true,
})

const route = useRoute()
const router = useRouter()
const { settings, save } = useSettings()
const { t, plural } = useI18n()

const view = computed(() => settings.value.publicEventsView)

/**
 * Filtre z cesty prebíjajú query — na landing stránke je obec/štítok súčasťou
 * adresy a nemá ju prepísať parameter, ktorý tam ostal z predchádzajúcej
 * navigácie.
 */
const municipalityParam = computed(() => props.municipality ?? route.query.municipality ?? null)
const tagsParam = computed(() => props.tags ?? route.query.tags ?? null)

/** OngoingEventsStrip berie id, nie slug — na landing obce ho preto nemá. */
const municipalityFilter = computed(() => {
  const value = municipalityParam.value
  return value !== null && /^\d+$/.test(String(value)) ? Number(value) : null
})

function setView(next: PublicEventsView) {
  settings.value.publicEventsView = next
  save()
}

/**
 * Poloha z „V mojom okolí". Žije len v pamäti komponentu — pozri komentár
 * v NearbyFilter, prečo sa neukladá ani do adresy.
 */
const nearby = ref<NearbySelection | null>(null)
const nearbyReset = ref(0)

function onNearbyChange(value: NearbySelection | null) {
  nearby.value = value
  loadPage(1)
}

/**
 * Vzdialenosť sa počíta na fronte zo súradníc miesta, ktoré v odpovedi už sú —
 * API by ju inak muselo posielať pre každý riadok len preto, že si niekto zapol
 * filter. Bez zapnutej polohy sa neukazuje nič.
 */
function distanceLabel(event: EventItem): string | null {
  const origin = nearby.value
  if (!origin) return null

  const point = pointOf(event.venue)
  if (!point) return null

  return formatDistance(distanceKm(origin, point), localeTag())
}

const events = ref<EventItem[]>([])
/** Body pre mapu — celý výsledok filtra, nie strana zoznamu. */
const mapPoints = ref<EventMapPoint[]>([])
const showForeign = ref(false)
/** Zahraničné miesta so súradnicami — tie, ktoré mapa vie ukázať. */
const foreignCount = computed(() =>
  mapPoints.value.filter((event) => pointOf(event.venue) && !isDomestic(event.venue?.country)).length)
const loading = ref(false)
const error = ref<string | null>(null)
const page = ref(1)
const lastPage = ref(1)
const total = ref(0)
const listTop = ref<HTMLElement | null>(null)
const filtersPanel = ref<HTMLElement | null>(null)

/**
 * Filtre poslednej požiadavky na výpis — bočné panely z nich rátajú počty.
 * `null` = výpis sa ešte nenačítal, panely počkajú, nech nesvietia zlé čísla.
 */
const facetParams = ref<Record<string, unknown> | null>(null)

/** Hľadaný výraz žije v adrese (`?q=`), aby sa dal zdieľať a prežil „späť". */
const search = ref(typeof route.query.q === 'string' ? route.query.q : '')

/** Stránkovanie drží v adrese `?page=` — bez neho „späť" vracalo na prvú stranu. */
const { pageFromQuery, load: loadPage, goToPage: pushPage, replaceQuery } = usePageQuery(fetchPage)

/**
 * „Všetky" vedie späť na homepage, ak človek prišiel z nej (alebo na nej je) —
 * inak by po „tento víkend" z `/` skončil na `/akcie`.
 */
const allPath = computed(() => {
  const cameFromHome = route.fullPath !== '/' && window.history.state?.back === '/'
  return route.path === '/' || cameFromHome ? '/' : PUBLIC_EVENTS
})

type QuickWindow = 'today' | 'week'
const quickWindow = computed<QuickWindow | null>({
  get: () => {
    if (props.range || props.list === 'past') return null
    const value = route.query.when
    return value === 'today' || value === 'week' ? value : null
  },
  set: (value) => {
    const query = { ...route.query }
    if (value) query.when = value
    else delete query.when
    delete query.page
    void router.replace({ path: route.path, query })
  },
})

interface Shortcut {
  key: string
  label: string
  emoji: string
  /** Odkaz na vlastnú adresu; chýba pri rýchlom okne, ktoré je len filtrom. */
  to?: string
  window?: QuickWindow
  active?: boolean
}

const shortcuts = computed<Shortcut[]>(() => [
  {
    key: 'all',
    label: t('filters.events.all'),
    emoji: '📅',
    to: allPath.value,
    active: !props.range && !props.list && !hasActiveFilters.value,
  },
  { key: 'today', label: t('public.list.mapWhen.today'), emoji: '☀️', window: 'today' },
  {
    key: 'weekend',
    label: t('filters.events.weekend'),
    emoji: '🎉',
    to: publicWeekendPath(),
    active: props.range === 'weekend',
  },
  { key: 'week', label: t('public.list.mapWhen.week'), emoji: '🗓️', window: 'week' },
  {
    key: 'online',
    label: 'Online',
    emoji: '🔴',
    to: `${PUBLIC_EVENTS}/online`,
    active: props.tags === 'online',
  },
  // Archív. Odkaz je vo výpise zámerne: je to jediná cesta na detaily
  // skončených podujatí — pre človeka, ktorý hľadá „čo tu bolo vlani",
  // aj pre crawlera, ktorému by inak tie stránky ostali nedostupné.
  {
    key: 'archive',
    label: t('filters.events.archive'),
    emoji: '🗄️',
    to: publicArchivePath(),
    active: props.list === 'past',
  },
])

/** Filtre zapísané v adrese — tie sa nedajú zrušiť tlačidlom, len odkazom. */
const hasRouteFilters = computed(() => Boolean(props.range || props.tags || props.municipality
  || route.query.municipality || route.query.tags))
const hasActiveFilters = computed(() => hasRouteFilters.value || Boolean(search.value.trim()) || Boolean(nearby.value) || Boolean(quickWindow.value))

const resultLabel = computed(() => plural('public.list.counts.events', total.value || events.value.length))

/**
 * Zoznam ako `ItemList` — vyhľadávaču povie, že stránka nesie usporiadaný
 * výber podujatí a v akom poradí. Jednotlivé detaily majú vlastný `Event`.
 */
useHead(computed(() => {
  if (!events.value.length) return {}
  const itemList = {
    '@context': 'https://schema.org',
    '@type': 'ItemList',
    name: props.heading,
    numberOfItems: events.value.length,
    itemListElement: events.value.map((event, idx) => ({
      '@type': 'ListItem',
      position: idx + 1,
      url: absoluteUrl(publicEventPath(event)),
      name: event.name,
    })),
  }
  return {
    script: [{ key: 'event-list-jsonld', type: 'application/ld+json', innerHTML: JSON.stringify(itemList) }],
  }
}))

function clearSearch() {
  if (!search.value) return
  search.value = ''
  void loadPage(1)
}

async function resetFilters() {
  nearby.value = null
  nearbyReset.value++
  search.value = ''
  await router.replace({ path: allPath.value, query: {} })
  await loadPage(1)
}

/** Po prestránkovaní sa vracia pohľad na začiatok zoznamu, nie doprostred. */
function goToPage(p: number) {
  pushPage(p)
  listTop.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

/**
 * Hľadanie aj strana žijú v adrese, aby sa dali zdieľať a prežili „späť".
 * Zapisujú sa až tu, pri načítaní — jedno miesto, kde adresa dobehne zoznam.
 */
function syncQuery(p: number) {
  const query = { ...route.query }
  const value = search.value.trim()
  if (value) query['q'] = value
  else delete query['q']
  replaceQuery(query, p)
}

/**
 * Poradie posledného dotazu. Prepnutie na mapu hneď po načítaní strany (alebo
 * rýchle písanie do hľadania) pustí dva dotazy naraz — pomalšia staršia
 * odpoveď nesmie prepísať novšiu.
 */
let requestSeq = 0

async function fetchPage(p: number) {
  syncQuery(p)
  const request = ++requestSeq
  loading.value = true
  error.value = null
  // Mapa nestránkuje: ukazuje celý výsledok filtra z vlastného odľahčeného
  // endpointu, inak by zobrazila len podujatia aktuálnej strany.
  const forMap = view.value === 'map'
  try {
    const params: Record<string, unknown> = {}
    // Archív ostáva archívom aj počas hľadania — inak by výraz zadaný nad
    // uplynulými podujatiami ticho preskočil na nadchádzajúce.
    params['list'] = props.list ?? (search.value.trim() ? 'all' : 'upcoming')
    if (municipalityParam.value) params['municipality'] = municipalityParam.value
    if (tagsParam.value) params['tags'] = tagsParam.value
    const windowRange = props.range ?? (props.list === 'past' ? null : quickWindow.value)
    if (windowRange) params['range'] = windowRange
    if (search.value.trim()) params['search'] = search.value.trim()
    if (nearby.value) {
      params['latitude'] = nearby.value.latitude
      params['longitude'] = nearby.value.longitude
      params['radius_km'] = nearby.value.radiusKm
    }
    // Bočné počty (obce, štítky) sa rátajú z rovnakého výberu ako výpis.
    facetParams.value = { ...params }
    if (!forMap) {
      params['page'] = p
      params['per_page'] = settings.value.publicEventsPerPage
    }
    if (forMap) {
      const res = await indexEventMapPoints(params)
      if (request !== requestSeq) return
      mapPoints.value = res.data
      total.value = res.total
      page.value = 1
      lastPage.value = 1
      return
    }

    const res = await indexEvents('public', params)
    if (request !== requestSeq) return
    events.value = res.data
    page.value = res.meta.current_page
    lastPage.value = res.meta.last_page
    total.value = res.meta.total ?? res.data.length
  } catch {
    if (request === requestSeq) error.value = t('public.list.loadFailed')
  } finally {
    if (request === requestSeq) loading.value = false
  }
}

// Mapa berie celý výsledok, zoznam po stranách — prepnutie znamená iný dotaz.
watch(() => view.value === 'map', () => loadPage(1))

// Iný filter je iný výsledok — tretia strana v ňom nemusí existovať.
watch(() => [municipalityParam.value, tagsParam.value, props.range, props.list, quickWindow.value], () => loadPage(1))

// Tlačidlo „späť" mení `?q=` mimo políčka — vstup aj výsledky sa musia dotiahnuť.
watch(() => route.query.q, (value) => {
  const next = typeof value === 'string' ? value : ''
  if (next === search.value) return
  search.value = next
  void loadPage(pageFromQuery())
})

onMounted(() => loadPage(pageFromQuery()))
</script>
