<template>
  <div class="grid grid-cols-1 gap-4">
    <div class="index-head">
      <div class="head-actions">
        <h1 class="text-2xl font-semibold text-slate-900">{{ cfg.title }}</h1>
        <RouterLink v-if="canCreate" :to="`${prefix}/create`" class="btn btn-primary inline-flex items-center"><svg class="mr-1 size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>{{ cfg.createLabel }}</RouterLink>
      </div>
      <div v-if="isDashboardEvents">
        <div v-if="showFilterBar" class="flex flex-wrap items-center justify-between gap-2">
          <div class="nav-tabs" role="tablist">
            <button
              v-for="tab in dashboardTabs"
              :key="tab.key"
              type="button"
              role="tab"
              class="nav-tab"
              :class="{ active: activeDashboardTab === tab.key }"
              :aria-selected="activeDashboardTab === tab.key"
              @click="selectDashboardTab(tab.key)"
            >
              {{ tab.label }}
            </button>
          </div>

          <div class="ml-auto flex flex-wrap items-center gap-2">
            <button
              v-if="canalFilter"
              type="button"
              class="inline-flex items-center gap-1.5 rounded-full bg-teal-100 px-3 py-1 text-xs font-medium text-teal-800 ring-1 ring-inset ring-teal-300 transition-colors hover:bg-teal-200"
              @click="canalFilter = null; load(1)"
            >
              {{ canalFilter.name }}
              <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
            </button>

            <button
              v-if="hasFilters || sortFilter !== 'newest'"
              type="button"
              class="inline-flex h-11 items-center gap-1.5 rounded-lg px-3 text-sm font-medium text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-700"
              @click="clearFilters"
            >
              <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"/></svg>
              {{ t('filters.reset') }}
            </button>

            <select
              v-model="sortFilter"
              class="form-input w-auto"
              :aria-label="t('filters.sortTitle')"
              :title="t('filters.sortTitle')"
              @change="load(1)"
            >
              <option v-for="opt in sortOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
            </select>

            <SearchField
              v-model="search"
              :history-key="`${scope}-${resource}`"
              shortcut
              @search="load(1)"
            />
          </div>
        </div>
      </div>

      <ResourceFilterBar
        v-else
        v-model:search="search"
        v-model:status="statusFilter"
        v-model:phase="phaseFilter"
        v-model:sort="sortFilter"
        v-model:date-from="dateFrom"
        v-model:date-to="dateTo"
        :status-options="statusOptions"
        :phase-options="phaseOptions"
        :sort-options="sortOptions"
        :show-date-range="resource === 'event'"
        :date-range-in-more="resource === 'event'"
        :more-active="resource === 'event' ? Number(Boolean(attentionFilter)) + Number(Boolean(formatFilter)) : 0"
        :canal-filter="canalFilter"
        :extra-active="Number(withoutOwner) + Number(Boolean(attentionFilter)) + Number(Boolean(formatFilter))"
        :history-key="`${scope}-${resource}`"
        @change="load(1)"
        @clear-canal="canalFilter = null"
        @reset="withoutOwner = false; attentionFilter = ''; formatFilter = ''"
      >
        <!-- Miesta bez správcu — zoznam na ručné priradenie (len admin). -->
        <template #filters>
          <label v-if="canFilterWithoutOwner" class="flex h-11 items-center gap-2 text-sm text-slate-600">
            <input v-model="withoutOwner" type="checkbox" class="form-checkbox" @change="load(1)" />
            {{ t('venues.filters.withoutOwner') }}
          </label>
        </template>

        <template v-if="resource === 'event'" #more>
          <select v-model="formatFilter" class="form-input w-auto" :aria-label="t('filters.format.title')" @change="load(1)">
            <option value="">{{ t('filters.format.all') }}</option>
            <option value="event">{{ t('filters.format.event') }}</option>
            <option value="notice">{{ t('filters.format.notice') }}</option>
          </select>
          <select v-model="attentionFilter" class="form-input w-auto" :aria-label="t('filters.attention.title')" @change="load(1)">
            <option value="">{{ t('filters.attention.all') }}</option>
            <option v-for="key in attentionKeys" :key="key" :value="key">{{ t(`filters.attention.${key}`) }}</option>
          </select>
        </template>
      </ResourceFilterBar>
    </div>

    <p v-if="loading" class="index-status">{{ t('common.loading') }}</p>
    <p v-if="error" class="index-status-error" role="alert">{{ error }} <button type="button" @click="load(requestedPage)">{{ t('roadmap.retry') }}</button></p>

    <ul class="index-list" :class="{ 'opacity-50': loading }" :aria-busy="loading">
      <li v-for="item in items" :key="item.id" class="index-list-entry">
        <IndexRow
          :title="item.name"
          :image-url="item.imageUrl ?? undefined"
          :meta="item.meta ?? undefined"
          :status="item.statusLabel ?? item.status"
          :status-value="item.status"
          :show-link="`${prefix}/${item.id}`"
          :views-count="item.viewsCount"
          :muted="Boolean(item.deletedAt)"
          :thumb-badge="resource === 'event' && item.format === 'notice' ? t('events.row.notice') : null"
        >
          <template v-if="resource === 'event'" #detail>
            <EventRowDetail
              :start-at="item.startAt"
              :end-at="item.endAt"
              :canal-id="item.canalId"
              :canal-name="item.canalName"
              :organization-title="item.organizationTitle"
              :venue-name="item.venueName"
              :created-at="item.createdAt"
              :deleted="Boolean(item.deletedAt)"
              :format="item.format"
              :notice-place="item.noticePlace"
              :notice-source-url="item.noticeSourceUrl"
              :notice-source-label="item.noticeSourceLabel"
              @filter-canal="setCanalFilter(item)"
            />
          </template>
          <template v-else-if="resource === 'canal'" #detail>
            <CanalRowDetail
              :municipality-id="item.municipalityId"
              :municipality-name="item.municipalityName"
              :organization-name="item.organizationName"
              :identity-mode-label="item.identityModeLabel"
              :events-count="item.eventsCount"
              :venues-count="item.venuesCount"
              :members-count="item.membersCount"
              :created-at="item.createdAt"
              :deleted="Boolean(item.deletedAt)"
              :index-path="prefix"
            />
          </template>
          <template v-else #detail>
            <VenueRowDetail
              :municipality-id="item.municipalityId"
              :municipality-name="item.municipalityName"
              :canals="item.canalsList"
              :events-count="item.eventsCount"
              :capacity="item.capacity"
              :category="item.category"
              :created-at="item.createdAt"
              :deleted="Boolean(item.deletedAt)"
              :index-path="prefix"
              :canal-prefix="canalPrefix"
            />
          </template>
          <template #actions>
            <ResourceActionsMenu
              :resource="resource"
              :scope="scope"
              :item="item"
              @changed="load(page)"
              @removed="load(page)"
            />
          </template>
        </IndexRow>
      </li>
      <li v-if="!loading && !error && items.length === 0" class="grid gap-2 p-4 text-slate-500">
        <p>{{ hasFilters ? t('filters.noResults') : cfg.emptyLabel }}</p>
        <button v-if="hasFilters" type="button" class="btn btn-secondary justify-self-start" @click="clearFilters">{{ t('roadmap.clear') }}</button>
        <RouterLink v-else-if="canCreate" :to="`${prefix}/create`" class="btn btn-primary justify-self-start">{{ cfg.createLabel }}</RouterLink>
      </li>
    </ul>

    <AppPaginator :current-page="page" :last-page="lastPage" @change="goToPage" />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter, type LocationQuery } from 'vue-router'
import http from '@/api/index'
import IndexRow from '@/components/IndexRow.vue'
import EventRowDetail from '@/components/EventRowDetail.vue'
import CanalRowDetail from '@/components/CanalRowDetail.vue'
import VenueRowDetail from '@/components/VenueRowDetail.vue'
import ResourceActionsMenu from '@/components/ResourceActionsMenu.vue'
import AppPaginator from '@/components/AppPaginator.vue'
import ResourceFilterBar, { type FilterOption } from '@/components/ResourceFilterBar.vue'
import SearchField from '@/components/SearchField.vue'
import { useSettings } from '@/composables/useSettings'
import { fmtDate } from '@/utils/dateFormat'
import { usePageQuery } from '@/composables/usePageQuery'
import { useI18n } from '@/i18n'
import type { ModelPermissions, RowCanal } from '@/types'

const props = defineProps<{
  resource: 'canal' | 'venue' | 'event'
  scope?: 'dashboard' | 'admin'
}>()

const route = useRoute()
const router = useRouter()
const { settings } = useSettings()
const { t } = useI18n()

const perPage = computed(() => {
  if (props.resource === 'event') return settings.value.eventsPerPage
  if (props.resource === 'venue') return settings.value.venuesPerPage
  return settings.value.canalsPerPage
})

const scope = computed(() => props.scope ?? (route.path.startsWith('/admin') ? 'admin' : 'dashboard'))
const prefix = computed(() => `${scope.value === 'admin' ? '/admin' : '/dashboard'}/${props.resource}s`)
/** Riadok miesta odkazuje na detail kanála — ten žije pod iným zdrojom. */
const canalPrefix = computed(() => `${scope.value === 'admin' ? '/admin' : '/dashboard'}/canals`)

// ── Per-resource config ──────────────────────────────────────────────────────

interface ResourceConfig {
  title: string
  createLabel: string
  emptyLabel: string
  loadFailed: string
  apiSlug: string
}

// Popisky nesie slovník pod svojím zdrojom (`canals.index`, …), nie tento
// súbor — tie isté slová používa aj detail a formulár.
const API_SLUGS: Record<string, string> = { canal: 'canals', venue: 'venues', event: 'events' }

const cfg = computed<ResourceConfig>(() => {
  const section = API_SLUGS[props.resource] as 'canals' | 'venues' | 'events'
  return {
    title: t(`${section}.index.title`),
    createLabel: t(`${section}.index.create`),
    emptyLabel: t(`${section}.index.empty`),
    loadFailed: t(`${section}.index.loadFailed`),
    apiSlug: section,
  }
})

// ── Generic item shape (maps what backend returns) ──────────────────────────

interface ResourceItem {
  id: number
  name: string
  status: string
  statusLabel?: string | null
  imageUrl?: string | null
  meta?: string | null
  publishedAt?: string | null
  deletedAt?: string | null
  createdAt?: string | null
  permissions?: ModelPermissions
  /** Prečo sa záznam nedá stiahnuť z výpisu — odkazuje naň podujatie. */
  unpublishBlockedReason?: string | null
  canalId?: number | null
  canalName?: string | null
  /** Firma nad kanálom — v odpovedi je len v admin výpise. */
  organizationTitle?: string | null
  venueName?: string | null
  format?: string | null
  noticePlace?: string | null
  noticeSourceUrl?: string | null
  noticeSourceLabel?: string | null
  /** ISO termín; formátuje až EventRowDetail, ktorý z neho počíta aj fázu. */
  startAt?: string | null
  endAt?: string | null
  /** Počet zobrazení; chýba, keď naň používateľ nemá právo. */
  viewsCount?: number | null
  /** Obec záznamu — kanál ju má priamo, miesto cez `village_id`. */
  municipalityId?: number | null
  municipalityName?: string | null
  /** Firma kanála (jeho vlastná, nie firma nad kanálom podujatia). */
  organizationName?: string | null
  identityModeLabel?: string | null
  /** Kanály, ktoré miesto používajú. */
  canalsList?: RowCanal[]
  capacity?: number | null
  category?: string | null
  /**
   * Počty zo vzťahov — dotiahne ich `withCount` v index dotaze. `null` znamená
   * „odpoveď ich neniesla", nie nulu, takže sa fakt radšej nevykreslí.
   */
  eventsCount?: number | null
  venuesCount?: number | null
  membersCount?: number | null
}

/** Z `*_count` atribútov modelu — chýbajúci kľúč nesmie skončiť ako 0. */
function countOrNull(value: unknown): number | null {
  return typeof value === 'number' ? value : null
}

function mapItem(raw: Record<string, unknown>): ResourceItem {
  const primaryImage = raw['primary_image'] as Record<string, string> | null
  const imageUrl =
    (raw['image_url'] as string) ??
    primaryImage?.['thumb'] ??
    (raw['thumb_image'] as string) ??
    null

  // meta: only for non-event resources (venue address, etc.)
  const startAt = (raw['start_at'] as string) ?? null
  const endAt = (raw['end_at'] as string) ?? null
  const meta = !startAt && raw['street']
    ? [raw['street'], raw['postcode']].filter(Boolean).join(', ')
    : null

  const canalRaw = raw['canal'] as { id?: number; name: string; organization?: { title: string } | null } | null
  const venueRaw = raw['venue'] as { name: string } | null
  const metaRaw = raw['meta'] as { notice?: { place?: string | null; source_url?: string | null; source_label?: string | null } } | null
  const noticeMeta = metaRaw?.notice ?? null
  const canalId = (canalRaw?.id ?? (raw['canal_id'] as number)) ?? null
  const canalName = canalRaw?.name ?? (raw['canal_name'] as string) ?? null
  const venueName = venueRaw?.name ?? null

  const createdAtRaw = raw['created_at'] as string | null
  const createdAt = createdAtRaw ? fmtDate(createdAtRaw) : null

  // Obec chodí ako objekt len tam, kde ju dotaz dotiahol vzťahom; pri kanáli
  // ostane aspoň id zo stĺpca, ale bez názvu chip nekreslíme.
  const municipalityRaw = raw['municipality'] as { id: number; name: string } | null
  const organizationRaw = raw['organization'] as { id: number; name: string } | null

  const canalsList = ((raw['canals_list'] as { id: number; name: string; is_owner: boolean }[] | undefined) ?? [])
    .map((c) => ({ id: c.id, name: c.name, isOwner: Boolean(c.is_owner) }))

  return {
    id: raw['id'] as number,
    name: (raw['name'] as string) ?? '',
    status: (raw['status'] as string) ?? '',
    statusLabel: (raw['status_label'] as string) ?? null,
    imageUrl,
    meta,
    startAt,
    endAt,
    publishedAt: (raw['published_at'] as string) ?? null,
    deletedAt: (raw['deleted_at'] as string) ?? null,
    createdAt,
    permissions: raw['permissions'] as ModelPermissions | undefined,
    unpublishBlockedReason: (raw['unpublish_blocked_reason'] as string) ?? null,
    canalId,
    canalName,
    organizationTitle: canalRaw?.organization?.title ?? null,
    venueName,
    format: (raw['format'] as string) ?? null,
    noticePlace: noticeMeta?.place ?? null,
    noticeSourceUrl: noticeMeta?.source_url ?? null,
    noticeSourceLabel: noticeMeta?.source_label ?? null,
    // Backend ho do odpovede dáva len organizátorovi a adminovi — pre ostatných
    // kľúč vôbec neexistuje a počítadlo sa nevykreslí.
    viewsCount: typeof raw['views_count'] === 'number' ? (raw['views_count'] as number) : null,
    municipalityId: municipalityRaw?.id ?? null,
    municipalityName: municipalityRaw?.name ?? null,
    organizationName: organizationRaw?.name ?? null,
    identityModeLabel: (raw['identity_mode_label'] as string) ?? null,
    canalsList,
    capacity: countOrNull(raw['capacity']),
    category: (raw['category'] as string) ?? null,
    eventsCount: countOrNull(raw['events_count']),
    venuesCount: countOrNull(raw['venues_count']),
    membersCount: countOrNull(raw['users_count']),
  }
}

// ── State ───────────────────────────────────────────────────────────────────

const items = ref<ResourceItem[]>([])
const canCreate = ref(false)
const unfilteredTotal = ref<number | null>(null)
const requestedPage = ref(1)
let requestVersion = 0
const isDashboardEvents = computed(() => scope.value === 'dashboard' && props.resource === 'event')
const hasFilters = computed(() => Boolean(search.value || statusFilter.value || phaseFilter.value || attentionFilter.value || formatFilter.value || withoutOwner.value || dateFrom.value || dateTo.value || canalFilter.value || route.query.municipality))
const showFilterBar = computed(() =>
  !isDashboardEvents.value
  || hasFilters.value
  || sortFilter.value !== 'newest'
  || (unfilteredTotal.value !== null && (unfilteredTotal.value > 5 || lastPage.value > 1)),
)
type DashboardEventTab = 'all' | 'upcoming' | 'drafts' | 'past'
const dashboardTabs = computed<{ key: DashboardEventTab; label: string }[]>(() => [
  { key: 'all', label: t('filters.tabs.all') },
  { key: 'upcoming', label: t('filters.tabs.upcoming') },
  { key: 'drafts', label: t('filters.tabs.drafts') },
  { key: 'past', label: t('filters.tabs.past') },
])
const activeDashboardTab = computed<DashboardEventTab | null>(() => {
  if (attentionFilter.value || formatFilter.value || dateFrom.value || dateTo.value) return null
  if (!statusFilter.value && !phaseFilter.value) return 'all'
  if (!statusFilter.value && phaseFilter.value === 'active') return 'upcoming'
  if (statusFilter.value === 'draft' && !phaseFilter.value) return 'drafts'
  if (!statusFilter.value && phaseFilter.value === 'past') return 'past'
  return null
})
function selectDashboardTab(tab: DashboardEventTab) {
  attentionFilter.value = ''
  formatFilter.value = ''
  dateFrom.value = ''
  dateTo.value = ''
  if (tab === 'all') {
    statusFilter.value = ''
    phaseFilter.value = ''
  } else if (tab === 'upcoming') {
    statusFilter.value = ''
    phaseFilter.value = 'active'
  } else if (tab === 'drafts') {
    statusFilter.value = 'draft'
    phaseFilter.value = ''
  } else {
    statusFilter.value = ''
    phaseFilter.value = 'past'
  }
  load(1)
}
async function clearFilters() {
  search.value = ''; statusFilter.value = ''; phaseFilter.value = ''
  dateFrom.value = ''; dateTo.value = ''; canalFilter.value = null
  sortFilter.value = 'newest'
  attentionFilter.value = ''; formatFilter.value = ''; withoutOwner.value = false
  await router.replace({ query: {} })
  load(1)
}
const loading = ref(false)
const error = ref<string | null>(null)
const page = ref(1)
const lastPage = ref(1)
const search = ref('')
const statusFilter = ref('')
const phaseFilter = ref('')
const attentionKeys = ['stale_drafts', 'past_drafts', 'missing_image', 'empty_upcoming'] as const
const attentionFilter = ref('')
const formatKeys = ['event', 'notice'] as const
const formatFilter = ref('')
const sortFilter = ref('newest')
const dateFrom = ref('')
const dateTo = ref('')
const canalFilter = ref<{ id: number; name: string } | null>(null)
const withoutOwner = ref(false)
const canFilterWithoutOwner = computed(() => props.resource === 'venue' && scope.value === 'admin')
const apiStatusOptions = ref<FilterOption[]>([])

/**
 * „Zmazaný" nie je stav z backendu (je to soft delete), ale pre používateľa je
 * to tá istá otázka — „v akom stave to je". Vo filtri preto stojí vedľa
 * ostatných stavov a do API sa prekladá na `deleted=1`.
 */
const DELETED_STATUS = 'deleted'
const statusOptions = computed<FilterOption[]>(() => [
  ...apiStatusOptions.value,
  { value: DELETED_STATUS, label: t('filters.deleted') },
])
/**
 * Časové okno termínu — tie isté štyri pohľady, ktoré na dashboarde ukazujú
 * dlaždice prehľadu. Podujatia sú jediný zdroj s termínom, inde by filter
 * nemal čo triediť.
 */
const phaseOptions = computed<FilterOption[]>(() => props.resource === 'event'
  ? [
      { value: 'running', label: t('filters.phase.running') },
      { value: 'today', label: t('filters.phase.today') },
      { value: 'next7d', label: t('filters.phase.next7d') },
      { value: 'active', label: t('filters.phase.active') },
      { value: 'past', label: t('filters.phase.past') },
    ]
  : [])

const sortOptions = computed<FilterOption[]>(() => {
  const opts: FilterOption[] = [
    { value: 'newest', label: t('filters.sort.newest') },
    { value: 'oldest', label: t('filters.sort.oldest') },
    { value: 'name', label: t('filters.sort.name') },
  ]
  if (props.resource === 'event') opts.push({ value: 'upcoming', label: t('filters.sort.upcoming') })
  return opts
})

watch(() => route.query.municipality, () => load(1))

// ── Filters ⇆ URL query (shareable links, survives reload/back) ─────────────

/** Bez `page` — to do adresy pridá až `replaceQuery`/`goToPage`. */
function filtersToQuery(): Record<string, string> {
  const q: Record<string, string> = {}
  if (route.query.municipality) q['municipality'] = String(route.query.municipality)
  if (search.value) q['q'] = search.value
  if (statusFilter.value) q['status'] = statusFilter.value
  if (phaseFilter.value) q['phase'] = phaseFilter.value
  if (attentionFilter.value && props.resource === 'event') q['attention'] = attentionFilter.value
  if (formatFilter.value && props.resource === 'event') q['format'] = formatFilter.value
  if (sortFilter.value && sortFilter.value !== 'newest') q['sort'] = sortFilter.value
  if (dateFrom.value) q['from'] = dateFrom.value
  if (dateTo.value) q['to'] = dateTo.value
  if (withoutOwner.value && canFilterWithoutOwner.value) q['without_owner'] = '1'
  if (canalFilter.value) {
    q['canal_id'] = String(canalFilter.value.id)
    q['canal_name'] = canalFilter.value.name
  }
  return q
}

function filtersFromQuery(q: LocationQuery = route.query) {
  search.value = typeof q.q === 'string' ? q.q : ''
  statusFilter.value = typeof q.status === 'string' ? q.status : ''
  phaseFilter.value = typeof q.phase === 'string' ? q.phase : ''
  attentionFilter.value = props.resource === 'event' && typeof q.attention === 'string' && attentionKeys.some(key => key === q.attention) ? q.attention : ''
  formatFilter.value = props.resource === 'event' && typeof q.format === 'string' && formatKeys.some(key => key === q.format) ? q.format : ''
  sortFilter.value = typeof q.sort === 'string' ? q.sort : 'newest'
  dateFrom.value = typeof q.from === 'string' ? q.from : ''
  dateTo.value = typeof q.to === 'string' ? q.to : ''
  withoutOwner.value = q.without_owner === '1'
  // Staré odkazy s ?deleted=1 nech ďalej fungujú.
  if (q.deleted === '1') statusFilter.value = DELETED_STATUS
  canalFilter.value = typeof q.canal_id === 'string' && Number(q.canal_id) > 0
    ? {
        id: Number(q.canal_id),
        name: typeof q.canal_name === 'string' ? q.canal_name : t('canals.index.fallbackName', { id: String(q.canal_id) }),
      }
    : null
}

function syncQuery(page: number) {
  const query = filtersToQuery()
  replaceQuery(query, page)
  saveFilters(query, page)
}

/**
 * Filtre si zoznam pamätá aj mimo adresy — „Späť" z detailu a odkaz v menu
 * vedú na holé `/admin/events`, takže by sa „Koncepty" stratili. Uložené
 * platia, kým ich človek nezruší; odkaz s vlastnými filtrami (dlaždica
 * prehľadu) ich prepíše. Obec nie — tú nesie len odkaz z detailu obce.
 */
const storageKey = computed(() => `resource-index-filters:${scope.value}-${props.resource}`)

function saveFilters(query: Record<string, string>, page: number) {
  const { municipality: _municipality, ...saved } = query
  try {
    if (Object.keys(saved).length === 0 && page <= 1) {
      localStorage.removeItem(storageKey.value)
    } else {
      localStorage.setItem(storageKey.value, JSON.stringify({ ...saved, ...(page > 1 ? { page: String(page) } : {}) }))
    }
  } catch { /* bez úložiska si zoznam filtre len nepamätá */ }
}

/**
 * Filter platí len v zozname, kde bol nastavený. Pri prechode z kanálov do
 * eventov či miest sa uložené filtre ostatných zoznamov zahodia; detail a
 * „Späť" na ten istý zoznam ich nechá.
 */
function clearOtherListFilters() {
  try {
    const prefix = 'resource-index-filters:'
    for (const key of Object.keys(localStorage)) {
      if (key.startsWith(prefix) && key !== storageKey.value) localStorage.removeItem(key)
    }
  } catch { /* bez úložiska nie je čo čistiť */ }
}

function savedFilters(): LocationQuery | null {
  try {
    const raw = localStorage.getItem(storageKey.value)
    const parsed: unknown = raw ? JSON.parse(raw) : null
    return parsed && typeof parsed === 'object' ? parsed as LocationQuery : null
  } catch {
    return null
  }
}

// Sidebar links and browser history can change filters while Vue reuses this page.
// Register before the pagination watcher so a simultaneous page change uses the new filters.
watch(() => route.query, query => {
  const keys = ['q', 'status', 'phase', 'sort', 'from', 'to', 'without_owner', 'canal_id', 'canal_name', 'attention', 'format']
  const current = filtersToQuery()
  if (keys.every(key => (query[key] ?? '') === (current[key] ?? ''))) return
  filtersFromQuery()
  load(pageFromQuery())
})

/**
 * Číslo strany drží v adrese (`?page=`) — inak sa zoznam po návrate z detailu
 * tlačidlom „späť" vždy začínal na prvej strane.
 */
const { pageFromQuery, load, goToPage, replaceQuery } = usePageQuery(fetchPage)

// ── API calls (generic — no per-resource imports needed) ────────────────────

const apiBase = computed(() => `/${scope.value}/${cfg.value.apiSlug}`)

async function fetchPage(p: number) {
  const version = ++requestVersion
  requestedPage.value = p
  loading.value = true
  error.value = null
  try {
    const params: Record<string, unknown> = { page: p, per_page: perPage.value }
    if (search.value) params['search'] = search.value
    if (statusFilter.value === DELETED_STATUS) {
      params['deleted'] = 1
    } else if (statusFilter.value) {
      params['status'] = statusFilter.value
    }
    if (phaseFilter.value) params['phase'] = phaseFilter.value
    if (attentionFilter.value && props.resource === 'event') params['attention'] = attentionFilter.value
    if (formatFilter.value && props.resource === 'event') params['format'] = formatFilter.value
    if (sortFilter.value && sortFilter.value !== 'newest') params['sort'] = sortFilter.value
    if (dateFrom.value) params['date_from'] = dateFrom.value
    if (dateTo.value) params['date_to'] = dateTo.value
    if (canalFilter.value) params['canal_id'] = canalFilter.value.id
    if (withoutOwner.value && canFilterWithoutOwner.value) params['without_owner'] = 1
    if (route.query.municipality) params['municipality'] = route.query.municipality
    syncQuery(p)
    const { data } = await http.get(apiBase.value, { params })
    if (version !== requestVersion) return
    canCreate.value = data.meta?.permissions?.create === true
    const list: Record<string, unknown>[] = data.data ?? data
    items.value = list.map(mapItem)
    page.value = data.meta?.current_page ?? 1
    lastPage.value = data.meta?.last_page ?? 1
    if (!hasFilters.value) {
      const metaTotal = data.meta?.total
      unfilteredTotal.value = typeof metaTotal === 'number'
        ? metaTotal
        : (lastPage.value > 1 ? Infinity : items.value.length)
    }

    // Populate status options from API on first successful load
    const allowed = data.meta?.allowed_statuses as { value: string; label: string }[] | undefined
    if (allowed?.length && !apiStatusOptions.value.length) {
      apiStatusOptions.value = allowed
    }
  } catch {
    if (version === requestVersion) error.value = cfg.value.loadFailed
  } finally {
    if (version === requestVersion) loading.value = false
  }
}

function setCanalFilter(item: ResourceItem) {
  if (!item.canalId || !item.canalName) return
  canalFilter.value = { id: item.canalId, name: item.canalName }
  load(1)
}

// Reload when resource prop changes (router reuse)
watch(() => [props.resource, scope.value], () => {
  ++requestVersion
  items.value = []
  canCreate.value = false
  unfilteredTotal.value = null
  lastPage.value = 1
  search.value = ''
  statusFilter.value = ''
  phaseFilter.value = ''
  attentionFilter.value = ''
  formatFilter.value = ''
  withoutOwner.value = false
  sortFilter.value = 'newest'
  dateFrom.value = ''
  dateTo.value = ''
  canalFilter.value = null
  apiStatusOptions.value = []
  loadFromQueryOrSaved()
})

/** Adresa bez parametrov = návrat na zoznam, nie žiadosť o čistý výpis. */
function loadFromQueryOrSaved() {
  clearOtherListFilters()
  const saved = Object.keys(route.query).length === 0 ? savedFilters() : null
  if (saved) {
    filtersFromQuery(saved)
    const savedPage = Number(saved['page'])
    load(Number.isInteger(savedPage) && savedPage > 1 ? savedPage : 1)
    return
  }
  filtersFromQuery()
  load(pageFromQuery())
}

onMounted(loadFromQueryOrSaved)
</script>
