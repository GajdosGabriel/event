<template>
  <div class="mx-auto w-full max-w-[900px] px-4 py-8">
    <h1 class="text-3xl font-bold text-slate-900">★ {{ t('public.saved.title') }}</h1>
    <p class="mt-2 text-slate-600">{{ t('public.saved.lead') }}</p>

    <div v-if="!savedEvents.length" class="mt-8 rounded-2xl border border-slate-200 bg-white p-8 text-center">
      <p class="text-base font-medium text-slate-700">{{ t('public.saved.empty') }}</p>
      <p class="mt-1 text-sm text-slate-500">{{ t('public.saved.emptyHint') }}</p>
      <RouterLink :to="PUBLIC_EVENTS" class="mt-4 inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white no-underline hover:bg-blue-700">
        {{ t('public.list.allEvents') }}
      </RouterLink>
    </div>

    <template v-else>
      <ul v-if="upcomingEvents.length" class="mt-6 space-y-3">
        <li
          v-for="item in upcomingEvents"
          :key="item.id"
          class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white px-5 py-4"
        >
          <RouterLink
            :to="publicEventPath({ id: item.id, slug: item.slug })"
            class="min-w-0 flex-1 no-underline"
          >
            <span class="block truncate text-base font-semibold text-slate-900 hover:text-blue-700">{{ item.name }}</span>
            <span v-if="item.startAt" class="mt-0.5 block text-xs text-slate-500">
              {{ new Date(item.startAt).toLocaleString(localeTag(), { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
            </span>
          </RouterLink>
          <button
            type="button"
            class="shrink-0 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 hover:border-red-200 hover:bg-red-50 hover:text-red-700"
            @click="toggleSaved(item)"
          >
            {{ t('public.saved.remove') }}
          </button>
        </li>
      </ul>

      <p v-else class="mt-6 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
        {{ t('public.saved.empty') }}
      </p>

      <section v-if="pastEvents.length" class="mt-8 border-t border-slate-200 pt-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">
            {{ t('public.saved.pastHeading') }} ({{ pastEvents.length }})
          </h2>
          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 hover:border-red-200 hover:bg-red-50 hover:text-red-700"
            @click="removePast()"
          >
            {{ t('public.saved.removePast') }}
          </button>
        </div>

        <ul class="mt-3 space-y-2 opacity-75">
          <li
            v-for="item in pastEvents"
            :key="item.id"
            class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3"
          >
            <RouterLink
              :to="publicEventPath({ id: item.id, slug: item.slug })"
              class="min-w-0 flex-1 no-underline"
            >
              <span class="block truncate text-sm font-medium text-slate-700 hover:text-blue-700">{{ item.name }}</span>
              <span v-if="item.startAt" class="mt-0.5 block text-xs text-slate-500">
                {{ new Date(item.startAt).toLocaleString(localeTag(), { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
              </span>
            </RouterLink>
            <button
              type="button"
              class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 hover:border-red-200 hover:bg-red-50 hover:text-red-700"
              @click="toggleSaved(item)"
            >
              {{ t('public.saved.remove') }}
            </button>
          </li>
        </ul>
      </section>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useHead } from '@unhead/vue'
import { useSavedEvents } from '@/composables/useSavedEvents'
import { useI18n, localeTag } from '@/i18n'
import { PUBLIC_EVENTS, publicEventPath } from '@/utils/publicUrl'

const { t } = useI18n()
const { savedEvents, toggleSaved, removePast } = useSavedEvents()

const upcomingEvents = computed(() => {
  const startOfToday = new Date()
  startOfToday.setHours(0, 0, 0, 0)
  return savedEvents.value.filter((item) => !item.startAt || new Date(item.startAt).getTime() >= startOfToday.getTime())
})

const pastEvents = computed(() => {
  const startOfToday = new Date()
  startOfToday.setHours(0, 0, 0, 0)
  return savedEvents.value.filter((item) => item.startAt && new Date(item.startAt).getTime() < startOfToday.getTime())
})

useHead(computed(() => ({
  title: `${t('public.saved.title')} | Tixio`,
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
})))
</script>
