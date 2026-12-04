<template>
  <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
    <h1 class="text-3xl font-bold text-slate-900">{{ t('persons.title') }}</h1>
    <p class="mt-2 max-w-3xl text-slate-600">{{ t('persons.intro') }}</p>

    <input
      v-model="query"
      type="search"
      class="form-input mt-5 max-w-md"
      maxlength="100"
      :placeholder="t('persons.search')"
      :aria-label="t('persons.search')"
      @input="onSearch"
    />

    <p v-if="loading" class="mt-6 text-slate-500">{{ t('common.loading') }}</p>
    <p v-else-if="failed" class="mt-6 text-red-700">{{ t('persons.loadFailed') }}</p>
    <p v-else-if="!persons.length" class="mt-6 text-slate-500">{{ t('persons.empty') }}</p>
    <ul v-else class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
      <li v-for="person in persons" :key="person.id">
        <RouterLink
          :to="publicPersonPath(person.slug)"
          class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 no-underline hover:border-blue-400"
        >
          <PersonAvatar :name="person.name" />
          <span class="min-w-0">
            <span class="block truncate font-semibold text-slate-900">{{ person.displayName }}</span>
            <span class="block text-sm text-slate-500">
              {{ plural('persons.counts.events', person.eventsCount) }}
              <span v-if="person.upcomingCount" class="text-emerald-700">· {{ t('persons.upcomingCount', { n: person.upcomingCount }) }}</span>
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
import { indexPersons, type ListedPerson } from '@/api/persons'
import AppPaginator from '@/components/AppPaginator.vue'
import PersonAvatar from '@/components/persons/PersonAvatar.vue'
import { usePageQuery } from '@/composables/usePageQuery'
import { useI18n } from '@/i18n'
import { PUBLIC_PERSONS, absoluteUrl, publicPersonPath } from '@/utils/publicUrl'

const { t, plural } = useI18n()
const route = useRoute()

const query = ref(typeof route.query.q === 'string' ? route.query.q : '')
const persons = ref<ListedPerson[]>([])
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
    const res = await indexPersons({ q: query.value.trim() || undefined, page })
    if (current !== request) return
    persons.value = res.data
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
  title: `${t('persons.title')} | Tixio`,
  link: [{ rel: 'canonical', href: absoluteUrl(PUBLIC_PERSONS) }],
  meta: [{ name: 'description', content: t('persons.intro') }],
})))

onMounted(() => load(pageFromQuery()))
onUnmounted(() => clearTimeout(timer))
</script>
