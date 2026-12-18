<template>
  <div>
    <!-- Hero -->
    <!-- Pás len s fotkou: logo z webu by sa v ňom orezalo a rozmazalo. -->
    <!-- Obal drží pás v rovnakej šírke (max-w-[1200px] + px-4) ako obsah pod ním,
         rovnako ako hlavička podujatia. -->
    <div v-if="canal?.heroImageUrl" class="mx-auto w-full max-w-[1200px] sm:px-4 sm:pt-4">
    <div class="relative h-64 w-full overflow-hidden sm:rounded-2xl md:h-80">
      <img :src="canal.heroImageUrl" :alt="canal.name" class="h-full w-full object-cover" />
      <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent" />
      <div class="absolute bottom-0 left-0 right-0 px-6 pb-6 text-white">
        <div class="flex items-end gap-4">
          <img v-if="canal.logoImageUrl" :src="canal.logoImageUrl" alt=""
            class="h-16 w-16 shrink-0 rounded-xl border border-white/70 bg-white object-contain shadow md:h-20 md:w-20" />
          <h1 class="text-3xl font-bold leading-tight md:text-4xl">{{ canal.name }}</h1>
        </div>
      </div>
    </div>
    </div>

    <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
      <div v-if="loading" class="flex items-center gap-2 text-slate-500">
        <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-blue-600" />
        {{ t('common.loading') }}
      </div>
      <div v-else-if="error" class="rounded-xl border border-red-200 bg-red-50 p-6 text-center">
        <p class="mb-2 text-lg font-semibold text-red-700">{{ t('public.canal.loadFailed') }}</p>
        <RouterLink to="/" class="text-sm text-blue-600 hover:underline">{{ t('common.back') }}</RouterLink>
      </div>

      <template v-else-if="canal">
        <p v-if="contactResult" class="mb-4 rounded-lg p-3 text-sm"
          :class="contactResult === 'overeny' ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-900'">
          {{ contactResult === 'overeny' ? t('public.canal.contactVerified') : t('public.canal.contactInvalid') }}
        </p>
        <div v-if="!canal.heroImageUrl" class="mb-6">
          <RouterLink to="/" class="mb-3 inline-block text-sm text-blue-600 hover:underline">{{ t('common.back') }}</RouterLink>
          <div class="flex items-center gap-4">
            <img v-if="canal.logoImageUrl" :src="canal.logoImageUrl" alt=""
              class="h-16 w-16 shrink-0 rounded-xl border border-slate-200 bg-white object-contain md:h-20 md:w-20" />
            <h1 class="text-3xl font-bold text-slate-900 md:text-4xl">{{ canal.name }}</h1>
          </div>
        </div>
        <RouterLink v-else to="/" class="mb-6 inline-block text-sm text-blue-600 hover:underline">{{ t('common.back') }}</RouterLink>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
          <!-- Main -->
          <div class="min-w-0 space-y-6">
            <!-- Program zboru je prvý: kvôli nemu si domáci stránku otvárajú. -->
            <CanalProgram
              v-if="notices.length"
              :notices="notices"
              :canal-id="canal.id"
              :canal-name="canal.name"
              :canal-url="absoluteUrl(publicCanalPath(canal))"
            />

            <div v-if="canal.body" class="rounded-2xl border border-slate-200 bg-white p-6">
              <div class="prose prose-slate max-w-none leading-relaxed text-slate-700" v-html="bodyHtml" />
            </div>
            <div v-if="!canal.body" class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-500">
              {{ t('public.canal.noDescription') }}
            </div>

            <div v-if="canal.galleryCount" class="rounded-2xl border border-slate-200 bg-white p-6">
              <h2 class="mb-4 text-base font-semibold text-slate-800">{{ t('common.photos') }}</h2>
              <ImageGallery fileable-type="canal" :fileable-id="canal.id" :public="true" />
            </div>

            <!-- Mapa -->
            <div v-if="canal.latitude && canal.longitude" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
              <iframe
                :src="`https://www.openstreetmap.org/export/embed.html?bbox=${canal.longitude - 0.005},${canal.latitude - 0.003},${canal.longitude + 0.005},${canal.latitude + 0.003}&layer=mapnik&marker=${canal.latitude},${canal.longitude}`"
                width="100%" height="320" frameborder="0" scrolling="no" class="block" :title="t('public.event.map')" loading="lazy"
              />
              <div class="px-6 py-2 text-xs text-slate-500">
                <a :href="`https://www.google.com/maps?q=${canal.latitude},${canal.longitude}`" target="_blank" class="text-blue-600 hover:underline">{{ t('public.event.openInMaps') }}</a>
              </div>
            </div>

            <!-- Eventy -->
            <div v-if="eventsLoading || upcomingEvents.length || pastEvents.length || !notices.length" class="rounded-2xl border border-slate-200 bg-white p-6">
              <h2 class="mb-4 text-base font-semibold text-slate-800">{{ t('public.canal.events') }}</h2>
              <p v-if="eventsLoading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
              <p v-else-if="!upcomingEvents.length && !pastEvents.length" class="text-sm text-slate-400">{{ t('public.canal.eventsEmpty') }}</p>
              <template v-else>
                <div v-if="upcomingEvents.length" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <EventCard
                    v-for="ev in eventsPage.items.value"
                    :key="ev.id"
                    :id="ev.id"
                    :slug="ev.slug"
                    :name="ev.name"
                    :image-url="ev.imageUrl"
                    :image-url-large="ev.imageUrlLarge"
                    :date-label="ev.startAt ? formatDate(ev.startAt) : null"
                    :start-at="ev.startAt"
                    :canal-name="canal.name"
                    :ticket-cta="ev.ticketCta"
                  />
                </div>
                <p v-else class="text-sm text-slate-400">{{ t('public.canal.eventsEmpty') }}</p>
                <AppPaginator v-if="upcomingEvents.length" :current-page="eventsPage.page.value" :last-page="eventsPage.lastPage.value" @change="eventsPage.setPage" />

                <details v-if="pastEvents.length" class="mt-6 border-t border-slate-100 pt-4">
                  <summary class="cursor-pointer text-sm font-medium text-slate-500 hover:text-slate-800">
                    {{ t('public.seo.archiveHeading') }} ({{ pastEvents.length }})
                  </summary>
                  <div class="mt-3 grid grid-cols-1 gap-3 opacity-80 sm:grid-cols-2">
                    <EventCard
                      v-for="ev in pastEvents.slice(0, 12)"
                      :key="ev.id"
                      :id="ev.id"
                      :slug="ev.slug"
                      :name="ev.name"
                      :image-url="ev.imageUrl"
                      :image-url-large="ev.imageUrlLarge"
                      :date-label="ev.startAt ? formatDate(ev.startAt) : null"
                      :start-at="ev.startAt"
                      :canal-name="canal.name"
                    />
                  </div>
                </details>
              </template>
            </div>

            <!-- Miesta -->
            <div v-if="canal.venuesList.length" class="rounded-2xl border border-slate-200 bg-white p-6">
              <h2 class="mb-4 text-base font-semibold text-slate-800">{{ t('public.canal.venues') }}</h2>
              <ul class="grid gap-2">
                <li v-for="v in venuesPage.items.value" :key="v.id"
                  class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
                  <RouterLink :to="publicVenuePath(v)"
                    class="min-w-0 flex-1 truncate text-sm font-medium text-slate-900 no-underline hover:text-blue-700">
                    {{ v.name }}
                  </RouterLink>
                </li>
              </ul>
              <AppPaginator :current-page="venuesPage.page.value" :last-page="venuesPage.lastPage.value" @change="venuesPage.setPage" />
            </div>
          </div>

          <!-- Sidebar -->
          <aside class="space-y-4">
            <!-- Sledovanie hore: jediná vec, ktorú tu návštevník môže spraviť
                 „na neskôr" — o nových akciách sa dozvie e-mailom. -->
            <CanalFollow :canal-id="canal.id" :canal-name="canal.name" />
            <a
              :href="`webcal://${windowHost}/api/canals/${canal.id}/calendar.ics`"
              class="flex w-full items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 no-underline transition hover:border-blue-300 hover:bg-blue-50/40 hover:text-blue-700"
            >
              📅 Odoberať kalendár organizátora
            </a>

            <div v-if="canal.phone || canal.website || canal.contactable" class="rounded-2xl border border-slate-200 bg-white p-5">
              <div class="mb-3 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                {{ t('public.event.contact') }}
              </div>
              <div class="space-y-2 text-sm">
                <a v-if="canal.phone" :href="`tel:${canal.phone}`" class="flex items-center gap-2 text-slate-700 hover:text-blue-600">
                  <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                  {{ canal.phone }}
                </a>
                <ExternalLink v-if="canal.website" :href="canal.website" target="canal" :target-id="canal.id"
                  class="flex items-center gap-2 truncate text-blue-600 hover:underline">
                  <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2a10 10 0 100 20A10 10 0 0012 2zm0 0c-2.5 2.5-4 5.9-4 10s1.5 7.5 4 10m0-20c2.5 2.5 4 5.9 4 10s-1.5 7.5-4 10M2 12h20"/></svg>
                  {{ canal.website.replace(/^https?:\/\//, '') }}
                </ExternalLink>
              </div>
              <ContactButton v-if="canal.contactable" target-type="canal" :target-id="canal.id" :target-name="canal.name"
                :class="{ 'mt-3': canal.phone || canal.website }" />
            </div>

            <!-- Ľudia, ktorých organizátor uvádza pri svojich podujatiach -->
            <CanalPeople :canal-id="canal.id" />

            <CanalClaimBox v-if="canal.claimable" :canal-id="canal.id" :claim-contact="Boolean(canal.claimContact)" :auto-open="claimRequested" />

            <div v-if="canal.municipality" class="rounded-2xl border border-slate-200 bg-white p-5">
              <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ t('public.canal.activeIn') }}</div>
              <p class="text-sm text-slate-700">{{ canal.municipality.name }}</p>
            </div>

            <div v-if="!canal.claimable" class="rounded-2xl border border-slate-200 bg-white p-5">
              <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ t('public.canal.organizerSince') }}</div>
              <p class="text-sm text-slate-700">{{ formatDate(canal.createdAt) }}</p>
            </div>
          </aside>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useHead } from '@unhead/vue'
import { showCanalPublic, listCanalEvents, type CanalEventItem } from '@/api/canals'
import type { CanalItem } from '@/types'
import ContactButton from '@/components/ContactButton.vue'
import CanalFollow from '@/components/CanalFollow.vue'
import CanalClaimBox from '@/components/CanalClaimBox.vue'
import CanalProgram from '@/components/CanalProgram.vue'
import { listCanalNotices, type NoticeItem } from '@/api/notices'
import CanalPeople from '@/components/persons/CanalPeople.vue'
import ExternalLink from '@/components/ExternalLink.vue'
import EventCard from '@/components/EventCard.vue'
import ImageGallery from '@/components/ImageGallery.vue'
import AppPaginator from '@/components/AppPaginator.vue'
import { useClientPagination } from '@/composables/useClientPagination'
import { absoluteUrl, idFromRouteParam, publicCanalPath, publicVenuePath } from '@/utils/publicUrl'
import { htmlToText } from '@/utils/htmlToText'
import { useBodyHtml } from '@/composables/useBodyHtml'
import { useI18n, localeTag } from '@/i18n'
import { useViewBeacon } from '@/composables/useViewBeacon'
import { forgetCanal, rememberCanal } from '@/composables/useRecentViews'
import { markCanalSeen } from '@/api/me'
import { markFollowedSeenLocally } from '@/composables/useFollowedCanals'
import { useAuthStore } from '@/stores/auth'

const { t } = useI18n()
const windowHost = window.location.host
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
// Výsledok odkazu na overenie kontaktu (CanalContactVerifier). Odloží sa hneď —
// presmerovanie na slugovú adresu nižšie query zahodí.
const contactResult = route.query.kontakt === 'overeny' || route.query.kontakt === 'neplatny'
  ? route.query.kontakt
  : null
// Príchod z výzvy „Organizujete túto akciu?" na detaile akcie — z rovnakého
// dôvodu odložené hneď; box prevzatia sa potom rovno otvorí.
const claimRequested = route.query.prevziat === '1'
const canal = ref<CanalItem | null>(null)
const bodyHtml = useBodyHtml(() => canal.value?.body)
const loading = ref(false)
const error = ref(false)
const events = ref<CanalEventItem[]>([])
const eventsLoading = ref(false)
const notices = ref<NoticeItem[]>([])
const upcomingEvents = computed(() => {
  const now = Date.now()
  return events.value
    .filter((ev) => {
      const refDate = ev.endAt ?? ev.startAt
      return refDate ? new Date(refDate).getTime() >= now : true
    })
    .sort((a, b) => new Date(a.startAt ?? 0).getTime() - new Date(b.startAt ?? 0).getTime())
})
const pastEvents = computed(() => {
  const now = Date.now()
  return events.value
    .filter((ev) => {
      const refDate = ev.endAt ?? ev.startAt
      return refDate ? new Date(refDate).getTime() < now : false
    })
    .sort((a, b) => new Date(b.startAt ?? 0).getTime() - new Date(a.startAt ?? 0).getTime())
})
const eventsPage = useClientPagination(upcomingEvents, 12)
const venuesPage = useClientPagination(computed(() => canal.value?.venuesList ?? []), 10)

function formatDate(d: string) { return new Date(d).toLocaleDateString(localeTag()) }

// Organizátor doteraz nemal žiadne meta tagy — pri zdieľaní jeho profilu
// nevidel Facebook ani názov kanála.
useHead(computed(() => {
  const c = canal.value
  if (!c) return { title: t('common.loading') }

  const description = c.body
    ? htmlToText(c.body).slice(0, 160).trim()
    : t('public.canal.seoDescription', { name: c.name })
  const url = absoluteUrl(publicCanalPath(c))

  return {
    title: `${c.name} | Tixio`,
    link: [{ rel: 'canonical', href: url }],
    meta: [
      { name: 'description', content: description },
      { property: 'og:type', content: 'profile' },
      { property: 'og:title', content: c.name },
      { property: 'og:description', content: description },
      { property: 'og:url', content: url },
      // Zdieľanie: fotka z pásu vo veľkom, inak hlavný obrázok (logo) ako malá karta.
      ...((c.heroImageUrl ?? c.imageUrl) ? [{ property: 'og:image', content: c.heroImageUrl ?? c.imageUrl }] : []),
      { name: 'twitter:card', content: c.heroImageUrl ? 'summary_large_image' : 'summary' },
    ],
  }
}))

const viewBeacon = useViewBeacon('canals')

async function load() {
  const id = Number(idFromRouteParam(route.params.slugId))
  loading.value = true
  error.value = false
  notices.value = []
  events.value = []
  try {
    canal.value = await showCanalPublic(id)
    viewBeacon.start(canal.value.id)
    rememberCanal(canal.value)
    // Zlyhanie nevadí — nanajvýš bude počet nových svietiť do ďalšej návštevy.
    if (auth.isAuthenticated) {
      markFollowedSeenLocally(canal.value.id)
      void markCanalSeen(canal.value.id).catch(() => {})
    }

    const canonicalPath = publicCanalPath(canal.value)
    if (route.path !== canonicalPath) {
      router.replace({ path: canonicalPath, query: route.query })
    }

    // Program je doplnok — jeho výpadok nesmie zhodiť celý profil.
    listCanalNotices(id).then((list) => { notices.value = list }).catch(() => {})

    eventsLoading.value = true
    events.value = await listCanalEvents('public', id)
  }
  catch (e: unknown) {
    error.value = true
    // Zrušený kanál nemá ostať medzi naposledy pozretými.
    if ((e as { response?: { status?: number } }).response?.status === 404) forgetCanal(id)
  }
  finally { loading.value = false; eventsLoading.value = false }
}

onMounted(load)
watch(() => route.params.slugId, (next, prev) => {
  if (next && next !== prev) void load()
})
</script>
