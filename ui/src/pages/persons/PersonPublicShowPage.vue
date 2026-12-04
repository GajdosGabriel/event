<template>
  <div class="mx-auto w-full max-w-[1200px] px-4 py-8">
    <p v-if="loading" class="text-slate-500">{{ t('common.loading') }}</p>
    <div v-else-if="!person" class="rounded-xl border border-red-200 bg-red-50 p-6 text-center">
      <p class="mb-2 text-lg font-semibold text-red-700">{{ t('persons.notFound') }}</p>
      <RouterLink :to="PUBLIC_PERSONS" class="text-sm text-blue-600 hover:underline">{{ t('persons.title') }}</RouterLink>
    </div>

    <template v-else>
      <RouterLink :to="PUBLIC_PERSONS" class="mb-4 inline-block text-sm text-blue-600 hover:underline">← {{ t('persons.title') }}</RouterLink>

      <header class="mb-6 flex items-center gap-4">
        <PersonAvatar :name="person.name" />
        <h1 class="text-3xl font-bold text-slate-900 md:text-4xl">{{ person.displayName }}</h1>
      </header>

      <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="space-y-6">
          <p v-if="person.bio" class="whitespace-pre-line rounded-2xl border border-slate-200 bg-white p-6 leading-relaxed text-slate-700">{{ person.bio }}</p>

          <section v-for="section in sections" :key="section.key" class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="mb-4 text-base font-semibold text-slate-800">{{ t(`persons.${section.key}`) }}</h2>
            <p v-if="!section.events.length" class="text-sm text-slate-400">{{ t('persons.noUpcoming') }}</p>
            <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div v-for="event in section.events" :key="event.id" class="grid content-start gap-1">
                <EventCard
                  :id="event.id"
                  :slug="event.slug"
                  :name="event.name"
                  :image-url="event.imageUrl"
                  :date-label="event.startAt ? formatDate(event.startAt) : null"
                  :start-at="event.startAt"
                  :canal-name="event.canalName"
                />
                <p class="px-1 text-xs text-slate-500">
                  {{ t(`persons.role.${event.role}`) }}<template v-if="event.municipality"> · {{ event.municipality }}</template>
                </p>
              </div>
            </div>
          </section>
        </div>

        <aside class="space-y-4">
          <div v-if="person.canal" class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ t('persons.ownCanal') }}</div>
            <RouterLink :to="publicCanalPath(person.canal)" class="text-blue-600 hover:underline">{{ person.canal.name }}</RouterLink>
          </div>
          <div v-if="person.canals.length" class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ t('persons.organizers') }}</div>
            <ul class="grid grid-cols-1 gap-2 text-sm">
              <li v-for="canal in person.canals" :key="canal.id" class="flex min-w-0 justify-between gap-3">
                <RouterLink :to="publicCanalPath(canal)" class="min-w-0 truncate text-blue-600 hover:underline">{{ canal.name }}</RouterLink>
                <span class="text-slate-400">{{ canal.eventsCount }}×</span>
              </li>
            </ul>
          </div>
          <p class="px-1 text-xs leading-relaxed text-slate-500">
            {{ t('persons.autoNotice') }}
            <RouterLink to="/ochrana-osobnych-udajov" class="text-blue-600 hover:underline">{{ t('legal.privacy') }}</RouterLink>
          </p>
        </aside>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useHead } from '@unhead/vue'
import { showPerson, type PersonProfile } from '@/api/persons'
import EventCard from '@/components/EventCard.vue'
import PersonAvatar from '@/components/persons/PersonAvatar.vue'
import { localeTag, useI18n } from '@/i18n'
import { PUBLIC_PERSONS, absoluteUrl, publicCanalPath, publicPersonPath } from '@/utils/publicUrl'

const { t } = useI18n()
const route = useRoute()

const person = ref<PersonProfile | null>(null)
const loading = ref(true)

const sections = computed(() => {
  const p = person.value
  if (!p) return []

  return [
    { key: 'upcoming' as const, events: p.upcoming },
    ...(p.past.length ? [{ key: 'past' as const, events: p.past }] : []),
  ]
})

function formatDate(value: string) {
  return new Date(value).toLocaleDateString(localeTag(), { day: 'numeric', month: 'long', year: 'numeric' })
}

watch(() => route.params.slug, async (slug) => {
  if (typeof slug !== 'string') return
  loading.value = true
  person.value = null
  try {
    person.value = await showPerson(slug)
  } catch {
    person.value = null
  } finally {
    loading.value = false
  }
}, { immediate: true })

useHead(computed(() => {
  const p = person.value
  if (!p) return { title: t('persons.title') }

  const url = absoluteUrl(publicPersonPath(p.slug))
  const description = p.bio?.slice(0, 160) || t('persons.seoDescription', { name: p.displayName })

  return {
    title: `${p.displayName} | Tixio`,
    link: [{ rel: 'canonical', href: url }],
    meta: [
      { name: 'description', content: description },
      { property: 'og:type', content: 'profile' },
      { property: 'og:title', content: p.displayName },
      { property: 'og:description', content: description },
      { property: 'og:url', content: url },
      // Neoverená osoba s jediným podujatím sa neindexuje.
      ...(p.indexable ? [] : [{ name: 'robots', content: 'noindex' }]),
    ],
  }
}))
</script>
