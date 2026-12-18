<template>
  <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
    <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.canals') }}</h1>
    <p class="mt-2 max-w-3xl text-slate-600">{{ t('public.home.subheading') }}</p>

    <div class="mt-5 flex flex-wrap items-center gap-3">
      <input
        v-model="query"
        type="search"
        class="form-input w-full max-w-md"
        maxlength="100"
        :placeholder="t('public.recent.search')"
        :aria-label="t('public.recent.search')"
        @input="onSearch"
      />
      <button
        type="button"
        class="chip"
        :class="{ active: hasNotices }"
        :aria-pressed="hasNotices"
        @click="toggleNotices"
      >
        📋 {{ t('public.program.title') }}
      </button>
    </div>

    <div v-if="loading" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" aria-hidden="true">
      <div v-for="n in 9" :key="n" class="h-20 animate-pulse rounded-2xl bg-slate-200" />
    </div>
    <p v-else-if="failed" class="mt-6 text-red-700">{{ t('public.canal.loadFailed') }}</p>
    <p v-else-if="!canals.length" class="mt-6 text-slate-500">{{ t('public.list.empty') }}</p>
    <ul v-else class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
      <li v-for="canal in canals" :key="canal.id">
        <RouterLink
          :to="publicCanalPath({ id: canal.id, slug: canal.slug })"
          class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 no-underline transition hover:border-blue-400"
        >
          <img
            v-if="canal.imageUrl"
            :src="canal.imageUrl"
            alt=""
            loading="lazy"
            class="h-12 w-12 shrink-0 rounded-xl border border-slate-100 bg-slate-50 object-cover"
          />
          <span
            v-else
            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-base font-bold text-slate-600"
            aria-hidden="true"
          >{{ canal.name.trim().charAt(0).toUpperCase() }}</span>
          <span class="min-w-0 flex-1">
            <span class="block truncate font-semibold text-slate-900">{{ canal.name }}</span>
            <span v-if="canal.municipalityName" class="block truncate text-xs text-slate-500">{{ canal.municipalityName }}</span>
            <span class="mt-1 flex flex-wrap gap-2 text-xs">
              <span v-if="canal.noticesCount" class="rounded-full bg-rose-50 px-2 py-0.5 font-medium text-rose-700">
                {{ t('public.program.title') }} ({{ canal.noticesCount }})
              </span>
              <span v-if="canal.upcomingEventsCount" class="rounded-full bg-emerald-50 px-2 py-0.5 font-medium text-emerald-700">
                {{ plural('public.list.counts.events', canal.upcomingEventsCount) }}
              </span>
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
import { listPublicCanalsDirectory, type CanalDirectoryItem } from '@/api/canals'
import AppPaginator from '@/components/AppPaginator.vue'
import { usePageQuery } from '@/composables/usePageQuery'
import { useI18n } from '@/i18n'
import { absoluteUrl, publicCanalPath } from '@/utils/publicUrl'

const { t, plural } = useI18n()
const route = useRoute()

const query = ref(typeof route.query.q === 'string' ? route.query.q : '')
const hasNotices = ref(route.query.program === '1')
const canals = ref<CanalDirectoryItem[]>([])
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
    const res = await listPublicCanalsDirectory({
      q: query.value.trim() || undefined,
      has_notices: hasNotices.value || undefined,
      page,
    })
    if (current !== request) return
    canals.value = res.data
    meta.value = res.meta
  } catch {
    if (current === request) failed.value = true
  } finally {
    if (current === request) loading.value = false
  }
}

const { pageFromQuery, load, goToPage, replaceQuery } = usePageQuery(fetchPage)

function syncQuery() {
  const next: Record<string, string> = {}
  if (query.value.trim()) next.q = query.value.trim()
  if (hasNotices.value) next.program = '1'
  replaceQuery(next, 1)
  void load(1)
}

function onSearch() {
  clearTimeout(timer)
  timer = setTimeout(syncQuery, 300)
}

function toggleNotices() {
  hasNotices.value = !hasNotices.value
  syncQuery()
}

useHead(computed(() => ({
  title: `${t('nav.canals')} | Tixio`,
  link: [{ rel: 'canonical', href: absoluteUrl('/organizatori') }],
})))

onMounted(() => load(pageFromQuery()))
onUnmounted(() => clearTimeout(timer))
</script>
