<template>
  <!-- Nadchádzajúce: riadok s kalendárnym lístkom a malým obrázkom. -->
  <ul v-if="!compact" class="divide-y divide-slate-100">
    <li v-for="event in events" :key="event.id">
      <RouterLink :to="publicEventPath(event)" class="group -mx-2 flex items-center gap-3 rounded-lg px-2 py-2.5 hover:bg-slate-50">
        <span class="w-10 shrink-0 text-center leading-tight">
          <template v-if="event.startAt">
            <span class="block text-[11px] font-bold uppercase text-rose-600">{{ dateTile(event.startAt).month }}</span>
            <span class="block text-lg font-extrabold text-slate-900">{{ dateTile(event.startAt).day }}</span>
            <span v-if="otherYear(event.startAt)" class="block text-[10px] text-slate-400">{{ otherYear(event.startAt) }}</span>
          </template>
        </span>
        <span class="flex h-12 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100 text-slate-300">
          <img v-if="event.imageUrl" :src="event.imageUrl" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover" />
          <AppIcon v-else name="calendar" class="h-5 w-5" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="line-clamp-2 text-sm font-semibold text-slate-900 group-hover:text-blue-700 sm:line-clamp-1">{{ event.name }}</span>
          <span class="block truncate text-xs text-slate-500">{{ upcomingMeta(event) }}</span>
          <span class="block text-xs text-slate-500 sm:hidden">{{ roleLabel(event) }}</span>
        </span>
        <span class="hidden shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600 sm:inline">{{ roleLabel(event) }}</span>
      </RouterLink>
    </li>
  </ul>

  <!-- Uplynulé: bez obrázkov, po mesiacoch a po častiach. -->
  <div v-else>
    <div v-for="group in months" :key="group.key" class="border-t border-slate-100 pt-3 first:border-t-0 first:pt-0 [&+&]:mt-2">
      <h3 class="mb-1 text-xs font-medium text-slate-400">{{ group.label }}</h3>
      <ul>
        <li v-for="event in group.events" :key="event.id">
          <RouterLink :to="publicEventPath(event)" class="group -mx-2 flex items-center gap-3 rounded-lg px-2 py-1.5 hover:bg-slate-50">
            <span class="w-10 shrink-0 text-center text-sm font-semibold text-slate-500">{{ event.startAt ? `${dateTile(event.startAt).day}.` : '' }}</span>
            <span class="min-w-0 flex-1">
              <span class="line-clamp-2 text-sm text-slate-800 group-hover:text-blue-700 sm:line-clamp-1">{{ event.name }}</span>
              <span class="block truncate text-xs text-slate-500">{{ join(event.municipality, event.canalName) }}</span>
              <span class="block text-xs text-slate-500 sm:hidden">{{ roleLabel(event) }}</span>
            </span>
            <span class="hidden shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600 sm:inline">{{ roleLabel(event) }}</span>
          </RouterLink>
        </li>
      </ul>
    </div>
    <button
      v-if="hidden > 0"
      type="button"
      class="mt-3 w-full rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
      @click="limit += STEP"
    >{{ t('persons.showMore', { n: Math.min(hidden, STEP) }) }}</button>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import type { PersonEvent } from '@/api/persons'
import AppIcon from '@/components/AppIcon.vue'
import { localeTag, useI18n } from '@/i18n'
import { dateTile, fmtAgendaTime } from '@/utils/dateFormat'
import { publicEventPath } from '@/utils/publicUrl'

const FIRST = 5
const STEP = 10

const props = defineProps<{
  events: PersonEvent[]
  /** História: úspornejšie riadky zoskupené po mesiacoch. */
  compact?: boolean
}>()

const { t } = useI18n()
const limit = ref(FIRST)
const hidden = computed(() => Math.max(0, props.events.length - limit.value))

/** Udalosti prichádzajú zoradené od najnovšej, mesiace preto idú za sebou. */
const months = computed(() => {
  const groups: { key: string; label: string; events: PersonEvent[] }[] = []

  for (const event of props.events.slice(0, limit.value)) {
    const date = event.startAt ? new Date(event.startAt) : null
    const key = date ? `${date.getFullYear()}-${date.getMonth()}` : ''
    let group = groups[groups.length - 1]

    if (!group || group.key !== key) {
      const label = date ? date.toLocaleDateString(localeTag(), { month: 'long', year: 'numeric' }) : ''
      group = { key, label: label.charAt(0).toUpperCase() + label.slice(1), events: [] }
      groups.push(group)
    }

    group.events.push(event)
  }

  return groups
})

function join(...parts: (string | null)[]) {
  return parts.filter(Boolean).join(' · ')
}

function roleLabel(event: PersonEvent) {
  return t(`persons.role.${event.role}`)
}

/** Rok pod dňom len vtedy, keď nie je tohtoročný. */
function otherYear(value: string): number | null {
  const year = new Date(value).getFullYear()
  return year === new Date().getFullYear() ? null : year
}

function upcomingMeta(event: PersonEvent) {
  const time = event.startAt
    ? fmtAgendaTime(event.startAt, event.endAt, {
        allDay: t('common.allDay'),
        until: (date) => t('public.ongoingUntil', { date }),
      })
    : null

  return join(time, event.municipality, event.canalName)
}
</script>
