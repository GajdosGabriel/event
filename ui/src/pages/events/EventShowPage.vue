<template>
  <div class="mx-auto my-5 w-full max-w-[1320px] px-4">
    <p v-if="loading" class="text-slate-600">{{ t('common.loading') }}</p>

    <div v-else-if="error" class="show-not-found">
      <h1>{{ t('events.show.notFound') }}</h1>
      <RouterLink :to="indexRoute">{{ t('common.backToList') }}</RouterLink>
    </div>

    <template v-else-if="event">
      <!-- Hero image -->
      <div v-if="event.imageUrl" class="relative mb-4 h-56 w-full overflow-hidden rounded-2xl sm:h-72">
        <img :src="event.imageUrl" :alt="event.name" class="h-full w-full object-cover" />
        <div class="absolute inset-0 bg-linear-to-t from-black/60 to-transparent" />
        <div class="absolute bottom-0 left-0 p-5">
          <h1 class="text-2xl font-bold text-white drop-shadow sm:text-3xl">{{ event.name }}</h1>
          <p v-if="event.dateRangeLabel" class="mt-1 text-sm text-white/80">{{ event.dateRangeLabel }}</p>
        </div>
      </div>

      <!-- Breadcrumb + akcie. Úprava a mazanie sedia v tom istom menu ako vo
           výpise; lístky, check-in a otázky ostávajú tlačidlami — sú to vlastné
           obrazovky, nie akcie nad záznamom. -->
      <div class="mb-4 flex flex-wrap items-center gap-2">
        <ActionButton :to="indexRoute" :label="t('common.back')" />
        <!-- Ikony sú tie isté ako na kartách vnútri sekcie (EventTicketsTabs) —
             obe strany si ich berú z registra v AppIcon, takže tlačidlo
             a karta, kam vedie, nikdy neukážu iný obrázok. -->
        <ActionButton v-if="event.permissions.viewTickets" variant="feature" icon="ticket"
          :to="`/dashboard/events/${route.params.id}/tickets`" :label="t('events.show.tickets')" />
        <!-- Check-in má zmysel až keď existuje typ lístka — dovtedy tlačidlo
             nikam nevedie a len povie, čo treba doplniť. Preto ostáva šedé:
             modrá v tomto pruhu znamená „funkcia je pripravená". -->
        <ActionButton v-if="event.permissions.checkin && ticketTypesLoaded && !ticketTypes.length"
          icon="checkin" :label="t('events.show.checkin')" class="opacity-60" @click="warnNoTicketTypes" />
        <ActionButton v-else-if="event.permissions.checkin" variant="feature" icon="checkin"
          :to="`/dashboard/events/${route.params.id}/checkin`" :label="t('events.show.checkin')" />
        <!-- Otázky z publika. Cesta je dashboardová aj v admin režime, rovnako
             ako lístky a check-in vyššie — nástenku spravuje organizátor. -->
        <ActionButton v-if="event.permissions.viewTickets" variant="feature" icon="question"
          :to="`/dashboard/events/${route.params.id}/otazky`" :label="t('questions.dashboard.tab')" />
        <!-- „Ako to vidí návštevník." Rovnaké tlačidlo ako susedia vľavo, len
             odsadené doprava — a otvára sa v novej karte. -->
        <PublicPreviewLink class="ml-auto" :to="publicEventPath(event)" />
        <ResourceActionsMenu
          bordered
          resource="event"
          :scope="scope"
          :item="event"
          :show-view="false"
          :show-publish="false"
          @changed="reload"
          @removed="router.push(indexRoute)"
        />
      </div>

      <!-- Title (without hero) -->
      <div v-if="!event.imageUrl" class="mb-4">
        <h1 class="text-3xl font-bold text-slate-900">{{ event.name }}</h1>
        <p v-if="event.dateRangeLabel" class="mt-1 text-slate-500">{{ event.dateRangeLabel }}</p>
      </div>

      <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <!-- Ľavý stĺpec. grid-cols-1 tu aj v zozname nižšie: stĺpec bez šírky sa
             rozťahuje podľa obsahu a dlhý názov by vytlačil kartu do bočného panela. -->
        <div class="grid grid-cols-1 gap-4">
          <!-- Popis -->
          <div class="show-card">
            <div v-if="event.body">
              <div class="prose prose-slate max-w-none text-slate-700" v-html="renderedBody" />
            </div>
            <p v-else class="text-sm text-slate-400">{{ t('events.show.noBody') }}</p>
          </div>

          <!-- Kto na podujatí pôsobí. Upraviť smie ten, kto smie upraviť aj
               podujatie; admin vždy (aj skončené). -->
          <EventPersonsPanel v-if="!event.deletedAt && (scope === 'admin' || event.permissions.update || event.permissions.viewTickets)"
            :scope="scope" :event-id="Number(route.params.id)" />

          <!-- Workshopy (sub-akcie eventu) -->
          <div v-if="workshops.length" class="show-card">
            <div class="mb-3 flex items-center justify-between gap-2">
              <h2 class="text-base font-semibold text-slate-800">{{ t('events.show.workshops', { n: workshops.length }) }}</h2>
              <RouterLink v-if="event.permissions.viewTickets" :to="`/dashboard/events/${route.params.id}/tickets`"
                class="text-xs text-blue-600 hover:underline">{{ t('events.show.manage') }}</RouterLink>
            </div>
            <EventWorkshops :workshops="workshops" show-inactive />
          </div>

          <!-- Termíny série. Nad galériou zámerne: pri repríznom programe je to
               to, čo organizátor hľadá častejšie než fotky. -->
          <EventSeriesPanel
            v-if="event.permissions.viewTickets"
            :event-id="Number(route.params.id)"
            :prefix="prefix"
            :can-add="Boolean(event.permissions.duplicate)"
            @changed="reload"
          />

          <!-- Galéria -->
          <div v-if="event.uploadedImages.length" class="show-card">
            <h2 class="mb-3 text-base font-semibold text-slate-800">{{ t('common.photos') }}</h2>
            <ImageGallery fileable-type="event" :fileable-id="Number(route.params.id)" />
          </div>


          <!-- Mapa -->
          <div v-if="event.latitude && event.longitude" class="show-card overflow-hidden p-0">
            <iframe
              :src="`https://www.openstreetmap.org/export/embed.html?bbox=${+event.longitude - 0.005},${+event.latitude - 0.003},${+event.longitude + 0.005},${+event.latitude + 0.003}&layer=mapnik&marker=${event.latitude},${event.longitude}`"
              class="h-64 w-full border-0"
              loading="lazy"
            />
            <div class="px-4 py-2 text-xs text-slate-500">
              GPS: {{ event.latitude }}, {{ event.longitude }} ·
              <a :href="`https://www.google.com/maps?q=${event.latitude},${event.longitude}`"
                target="_blank" class="text-blue-600">{{ t('common.googleMaps') }}</a>
            </div>
          </div>

          <!-- Ďalšie eventy tohto kanálu -->
          <div v-if="event.canal && relatedEvents.length" class="show-card">
            <div class="mb-3 flex items-center justify-between gap-2">
              <h2 class="text-base font-semibold text-slate-800">{{ t('events.show.relatedCanal', { name: event.canal.name }) }}</h2>
              <RouterLink :to="`${prefix}/canals/${event.canal.id}`"
                class="text-xs text-blue-600 hover:underline">{{ t('events.show.canalLink') }}</RouterLink>
            </div>
            <ul class="grid grid-cols-1 gap-1.5">
              <li v-for="ev in relatedEvents" :key="ev.id"
                class="flex items-center gap-3 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2">
                <span class="h-2 w-2 shrink-0 rounded-full"
                  :class="ev.status === 'published' ? 'bg-green-500' : ev.status === 'archived' ? 'bg-slate-400' : 'bg-amber-400'" />
                <RouterLink :to="`${prefix}/events/${ev.id}`"
                  class="flex-1 min-w-0 truncate text-sm font-medium text-slate-900 no-underline hover:text-blue-700" :title="ev.name">
                  {{ ev.name }}
                </RouterLink>
                <span v-if="ev.startAt" class="shrink-0 text-xs text-slate-500">{{ fmt(ev.startAt) }}</span>
                <div class="shrink-0">
                  <RowActions>
                    <RouterLink :to="`${prefix}/events/${ev.id}`" class="row-menu-item">{{ t('common.view') }}</RouterLink>
                    <RouterLink v-if="ev.status !== 'archived'" :to="`${prefix}/events/${ev.id}/edit`" class="row-menu-item">{{ t('common.edit') }}</RouterLink>
                    <!-- Archivovaný event sa neupravuje — jediná zmysluplná akcia je spraviť z neho kópiu na nový termín. -->
                    <button v-else type="button" class="row-menu-item" @click="duplicateRelated(ev.id)">{{ t('common.copy') }}</button>
                  </RowActions>
                </div>
              </li>
            </ul>
          </div>
        </div>

        <!-- Pravý stĺpec -->
        <aside class="grid gap-4 self-start">
          <!-- Propagácia hore v paneli: po zverejnení je to to prvé, čo
               organizátor s akciou robí. Koncept ani kôš ju nemajú — odkaz
               by viedol na 404 a vytlačený QR by sa už nedal opraviť. -->
          <EventPromotionPanel v-if="event.status === 'published' && !event.deletedAt" :event="event"
            :just-published="justPublished" />

          <!-- Zobrazenia. Číslo chodí z API len organizátorovi a adminovi;
               návštevník ho v odpovedi vôbec nemá. -->
          <dl v-if="event.viewsCount !== null" class="show-card grid gap-3">
            <div class="detail-card">
              <dt>{{ t('events.show.views') }}</dt>
              <dd class="flex items-center gap-1.5 font-semibold text-slate-800">
                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
                {{ event.viewsCount }}
              </dd>
              <dd class="text-xs text-slate-400">{{ t('events.show.viewsHint') }}</dd>
              <!-- Odkiaľ prišli: QR, pozvánka, odkaz z panela Propagácia. Bez
                   týchto čísel organizátor nevie, či sa plagát oplatil. -->
              <dd v-if="sourceRows.length" class="mt-2 grid gap-0.5 text-xs text-slate-600">
                <span v-for="row in sourceRows" :key="row.key" class="flex justify-between gap-2">
                  <span>{{ row.label }}</span><span class="font-semibold text-slate-800">{{ row.views }}</span>
                </span>
              </dd>
            </div>
          </dl>

          <!-- Termín -->
          <dl class="show-card grid gap-3">
            <div v-if="event.startAt" class="detail-card">
              <dt>{{ t('events.sections.schedule') }}</dt>
              <dd><EventDateRange :start-at="event.startAt" :end-at="event.endAt" /></dd>
            </div>
            <div v-if="event.registrationDeadlineAt" class="detail-card border-l-2 border-amber-400 pl-2">
              <dt class="text-amber-700">{{ t('events.show.deadline') }}</dt>
              <dd class="font-semibold text-amber-800">{{ fmtDateTime(event.registrationDeadlineAt) }}</dd>
            </div>
          </dl>

          <!-- Organizátor -->
          <dl v-if="event.canal" class="show-card grid gap-3">
            <div class="detail-card">
              <dt>{{ t('events.show.organizer') }}</dt>
              <dd>
                <RouterLink :to="`${prefix}/canals/${event.canal.id}`"
                  class="font-medium text-blue-700 no-underline hover:underline">
                  {{ event.canal.name }}
                </RouterLink>
                <a v-if="event.canal.website" :href="event.canal.website" target="_blank" rel="noopener noreferrer"
                  class="ml-2 text-sm text-blue-600 hover:underline">{{ t('common.web') }}</a>
              </dd>
            </div>
          </dl>

          <!-- Miesto -->
          <dl class="show-card grid gap-3">
            <div v-if="event.venue" class="detail-card">
              <dt>{{ t('events.fields.venue') }}</dt>
              <dd>
                <RouterLink :to="`${prefix}/venues/${event.venue.id}`"
                  class="font-semibold text-blue-700 no-underline hover:underline">
                  {{ event.venue.name }}
                </RouterLink>
                <p v-if="event.venue.street || event.venue.postcode" class="mt-0.5 text-sm text-slate-500">
                  <span v-if="event.venue.street">{{ event.venue.street }}, </span>
                  <span v-if="event.venue.postcode">{{ event.venue.postcode }}</span>
                </p>
                <div class="mt-1 flex flex-wrap gap-2 text-sm">
                  <a v-if="event.venue.phone" :href="`tel:${event.venue.phone}`" class="text-blue-600">{{ event.venue.phone }}</a>
                  <a v-if="event.venue.website" :href="event.venue.website" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline">{{ t('common.web') }}</a>
                </div>
              </dd>
            </div>
            <div v-if="event.locationName" class="detail-card">
              <dt>{{ t('events.show.locationName') }}</dt>
              <dd>{{ event.locationName }}</dd>
            </div>
            <div v-if="event.street" class="detail-card">
              <dt>{{ t('common.address') }}</dt>
              <dd>
                {{ event.street }}<br v-if="event.postcode || event.municipality" />
                <span v-if="event.postcode">{{ event.postcode }} </span>
                <span v-if="event.municipality">{{ event.municipality.name }}</span>
                <span v-if="event.country && event.country !== 'Slovakia'" class="block text-xs text-slate-500">{{ event.country }}</span>
              </dd>
            </div>
            <div v-else-if="event.municipality && !event.venue" class="detail-card">
              <dt>{{ t('common.municipality') }}</dt>
              <dd>{{ event.municipality.name }}</dd>
            </div>
            <div v-if="!event.locationName && !event.street && !event.municipality && !event.venue" class="text-sm text-slate-400">
              {{ t('events.show.noPlace') }}
            </div>
          </dl>

          <!-- Kontakt -->
          <dl v-if="event.phone || event.email || event.website" class="show-card grid gap-3">
            <div v-if="event.phone" class="detail-card">
              <dt>{{ t('common.phone') }}</dt>
              <dd class="grid gap-0.5">
                <a v-for="phone in [event.phone, ...event.additionalPhones]" :key="phone" :href="`tel:${phone}`" class="text-blue-700">{{ phone }}</a>
              </dd>
            </div>
            <div v-if="event.email" class="detail-card">
              <dt>{{ t('common.email') }}</dt>
              <dd class="grid gap-0.5">
                <a v-for="email in [event.email, ...event.additionalEmails]" :key="email" :href="`mailto:${email}`" class="text-blue-700">{{ email }}</a>
              </dd>
            </div>
            <div v-if="event.website" class="detail-card">
              <dt>{{ t('events.show.websiteLabel') }}</dt>
              <dd><a :href="event.website" target="_blank" rel="noopener noreferrer" class="text-blue-700 hover:underline">{{ t('events.show.websiteOpen') }}</a></dd>
            </div>
          </dl>

          <!-- Poslať správu organizátorovi -->
          <div v-if="event.contactable" class="show-card">
            <ContactButton target-type="event" :target-id="event.id" :target-name="event.name" />
          </div>

          <!-- Stav, dátumy vytvorenia a úpravy tu nie sú zámerne: technickú
               históriu záznamu pri práci s podujatím nikto nečíta. Zostáva len
               to, čo mení, čo vidieť ďalej — plánované zverejnenie a to, že je
               záznam v koši. -->
          <dl v-if="event.publishAt || event.deletedAt" class="show-card grid gap-3">
            <div v-if="event.publishAt" class="detail-card">
              <dt>{{ t('events.fields.publishAt') }}</dt>
              <dd class="font-medium text-amber-700">{{ fmt(event.publishAt) }}</dd>
            </div>
            <div v-if="event.deletedAt" class="detail-card bg-red-50">
              <dt class="text-red-600">{{ t('common.deletedAt') }}</dt>
              <dd>{{ fmt(event.deletedAt) }}</dd>
            </div>
          </dl>
        </aside>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { showEvent, duplicateEvent } from '@/api/events'
import { listCanalEvents, type CanalEventItem } from '@/api/canals'
import { indexTicketTypes } from '@/api/ticketTypes'
import type { EventItem, TicketTypeItem } from '@/types'
import ActionButton from '@/components/ActionButton.vue'
import ImageGallery from '@/components/ImageGallery.vue'
import EventDateRange from '@/components/EventDateRange.vue'
import EventWorkshops from '@/components/EventWorkshops.vue'
import EventSeriesPanel from '@/components/EventSeriesPanel.vue'
import EventPersonsPanel from '@/components/persons/EventPersonsPanel.vue'
import ContactButton from '@/components/ContactButton.vue'
import EventPromotionPanel from '@/components/EventPromotionPanel.vue'
import ResourceActionsMenu from '@/components/ResourceActionsMenu.vue'
import PublicPreviewLink from '@/components/PublicPreviewLink.vue'
import RowActions from '@/components/RowActions.vue'
import { useToast } from '@/composables/useToast'
import { fmtDate } from '@/utils/dateFormat'
import { useBodyHtml } from '@/composables/useBodyHtml'
import { useI18n, localeTag } from '@/i18n'
import { publicEventPath } from '@/utils/publicUrl'

const props = defineProps<{ scope?: 'dashboard' | 'admin' }>()
const route = useRoute()
const router = useRouter()
const toast = useToast()
const { t } = useI18n()

const scope = computed(() => props.scope ?? (route.path.startsWith('/admin') ? 'admin' : 'dashboard'))
const prefix = computed(() => scope.value === 'admin' ? '/admin' : '/dashboard')
const indexRoute = computed(() => `${prefix.value}/events`)

const event = ref<EventItem | null>(null)
const loading = ref(false)
const error = ref(false)
const relatedEvents = ref<CanalEventItem[]>([])
const workshops = ref<TicketTypeItem[]>([])
const ticketTypes = ref<TicketTypeItem[]>([])
const ticketTypesLoaded = ref(false)

/**
 * Editor sem posiela `?zverejnene=1` hneď po zverejnení (leaveAfterSave).
 * Príznak sa prečíta raz a z adresy hneď zmizne — obnovenie stránky ani
 * zdieľaný odkaz nemajú privítanie ukazovať znova.
 */
const justPublished = route.query.zverejnene === '1'
if (justPublished) {
  const { zverejnene: _, ...query } = route.query
  router.replace({ query })
}

/** Klik na Check-in, kým event nemá typ lístka: povieme prečo sa nikam nejde. */
function warnNoTicketTypes() {
  toast.info(t('events.show.checkinNoTypes'))
}

/** Po akcii z menu (napr. obnova) — stav aj práva prídu nanovo. */
async function reload() {
  try {
    event.value = await showEvent(scope.value, Number(route.params.id))
  } catch {
    error.value = true
  }
}

async function duplicateRelated(id: number) {
  try {
    const copy = await duplicateEvent(id, scope.value)
    toast.success(t('events.copy.created'))
    router.push(`${prefix.value}/events/${copy.id}/edit`)
  } catch { toast.error(t('events.copy.failed')) }
}

const renderedBody = useBodyHtml(() => event.value?.body)

const SOURCES = ['qr', 'pozvanka', 'odkaz'] as const
const sourceRows = computed(() => SOURCES
  .map(key => ({ key, label: t(`events.show.viewsFrom.${key}`), views: event.value?.viewsBySource?.[key] ?? 0 }))
  .filter(row => row.views > 0))

function fmt(d: string | null) {
  return d ? fmtDate(d) : t('common.none')
}

function fmtDateTime(d: string) {
  const date = new Date(d)
  return date.toLocaleString(localeTag(), { day: 'numeric', month: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

onMounted(async () => {
  const id = Number(route.params.id)
  loading.value = true
  try {
    event.value = await showEvent(scope.value, id)
    document.title = event.value.name

    if (event.value.permissions.viewTickets) {
      try {
        const types = await indexTicketTypes(id)
        ticketTypes.value = types
        workshops.value = types.filter(t => t.kind === 'workshop')
        ticketTypesLoaded.value = true
      } catch { /* non-fatal */ }
    }

    if (event.value.canal?.id) {
      try {
        const all = await listCanalEvents(scope.value, event.value.canal.id)
        relatedEvents.value = all.filter(e => e.id !== id).slice(0, 10)
      } catch { /* non-fatal */ }
    }
  } catch {
    error.value = true
  } finally {
    loading.value = false
  }
})
</script>
