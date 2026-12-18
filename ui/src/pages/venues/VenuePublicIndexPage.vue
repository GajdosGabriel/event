<template>
  <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
    <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.venues') }}</h1>
    <p class="mt-2 max-w-3xl text-slate-600">{{ t('public.home.subheading') }}</p>

    <input
      v-model="query"
      type="search"
      class="form-input mt-5 max-w-md"
      maxlength="100"
      :placeholder="t('filters.search')"
      :aria-label="t('filters.search')"
      @input="onSearch"
    />

    <div v-if="loading" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" aria-hidden="true">
      <div v-for="n in 9" :key="n" class="h-20 animate-pulse rounded-2xl bg-slate-200" />
    </div>
    <p v-else-if="failed" class="mt-6 text-red-700">{{ t('public.venue.loadFailed') }}</p>
    <p v-else-if="!venues.length" class="mt-6 text-slate-500">{{ t('public.list.empty') }}</p>
    <ul v-else class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
      <li v-for="venue in venues" :key="venue.id">
        <RouterLink
          :to="publicVenuePath({ id: venue.id, slug: venue.slug })"
          class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 no-underline transition hover:border-blue-400"
        >
          <img
            v-if="venue.imageUrl"
            :src="venue.imageUrl"
            alt=""
            loading="lazy"
            class="h-12 w-12 shrink-0 rounded-xl border border-slate-100 bg-slate-50 object-cover"
          />
          <span
            v-else
            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500"
            aria-hidden="true"
          >
            <AppIcon name="mapPin" class="h-5 w-5" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block truncate font-semibold text-slate-900">{{ venue.name }}</span>
            <span v-if="venue.municipalityName || venue.street" class="block truncate text-xs text-slate-500">
              {{ [venue.street, venue.municipalityName].filter(Boolean).join(', ') }}
            </span>
            <span v-if="venue.upcomingEventsCount" class="mt-1 inline-block rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">
              {{ plural('public.list.counts.events', venue.upcomingEventsCount) }}
            </span>
          </span>
        </RouterLink>
      </li>
    </ul>

    <AppPaginator v-if="!loading" :current-page="meta.current_page" :last-page="meta.last_page" @change="goToPage($event)" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useHead } from '@unhead/vue'
import { listPublicVenuesDirectory, type VenueDirectoryItem } from '@/api/venues'
import AppIcon from '@/components/AppIcon.vue'
import AppPaginator from '@/components/AppPaginator.vue'
import { usePageQuery } from '@/composables/usePageQuery'
import { useI18n } from '@/i18n'
import { absoluteUrl, publicVenuePath } from '@/utils/publicUrl'

const { t, plural } = useI18n()
const route = useRoute()

const query = ref(typeof route.query.q === 'string' ? route.query.q : '')
const venues = ref<VenueDirectoryItem[]>([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 24, total: 0 })
const loading = ref(true)
const failed = ref(false)
let request = 0
let timer: ReturnType<typeof setTimeout> | undefined

async function fetchPage(page: number) {
  const current = ++request
  loading.value = true
  failed.value = false
  try {
    const res = await listPublicVenuesDirectory({
      q: query.value.trim() || undefined,
      page,
    })
    if (current !== request) return
    venues.value = res.data
    meta.value = res.meta
  } catch {
    if (current === request) failed.value = true
  } finally {
    if (current === request) loading.value = false
  }
}

const { pageFromQuery, load, goToPage, replaceQuery } = usePageQuery(fetchPage)

function onSearch() {
  clearTimeout(timer)
  timer = setTimeout(() => {
    replaceQuery(query.value.trim() ? { q: query.value.trim() } : {}, 1)
    void load(1)
  }, 300)
}

useHead(computed(() => ({
  title: `${t('nav.venues')} | Tixio`,
  link: [{ rel: 'canonical', href: absoluteUrl('/miesta') }],
})))

onMounted(() => load(pageFromQuery()))
onUnmounted(() => clearTimeout(timer))
</script>
