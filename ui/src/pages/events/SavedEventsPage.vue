<template>
  <div class="mx-auto w-full max-w-[900px] px-4 py-8">
    <h1 class="text-3xl font-bold text-slate-900">★ Uložené podujatia</h1>
    <p class="mt-2 text-slate-600">Váš osobný zoznam podujatí uložených v tomto prehliadači.</p>

    <div v-if="!savedEvents.length" class="mt-8 rounded-2xl border border-slate-200 bg-white p-8 text-center">
      <p class="text-base font-medium text-slate-700">Zatiaľ nemáte uložené žiadne podujatie.</p>
      <p class="mt-1 text-sm text-slate-500">Na detaile ľubovoľného podujatia kliknite na „☆ Uložiť“ a nájdete ho tu na jednom mieste.</p>
      <RouterLink :to="PUBLIC_EVENTS" class="mt-4 inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white no-underline hover:bg-blue-700">
        {{ t('public.list.allEvents') }}
      </RouterLink>
    </div>

    <ul v-else class="mt-6 space-y-3">
      <li
        v-for="item in savedEvents"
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
          Odstrániť
        </button>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { useSavedEvents } from '@/composables/useSavedEvents'
import { useI18n, localeTag } from '@/i18n'
import { PUBLIC_EVENTS, publicEventPath } from '@/utils/publicUrl'

const { t } = useI18n()
const { savedEvents, toggleSaved } = useSavedEvents()

useHead({
  title: 'Uložené podujatia | Tixio',
  meta: [{ name: 'robots', content: 'noindex, nofollow' }],
})
</script>
