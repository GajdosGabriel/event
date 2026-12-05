<template>
  <!-- Karta do bočného stĺpca: dlhý zoznam sa rozbalí až na vyžiadanie a roluje
       vnútri, aby neodtlačil ostatné karty (bočný stĺpec detailu je `sticky`). -->
  <section class="bg-white p-5" :class="cardClass">
    <h2 class="mb-3 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
      <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
      </svg>
      {{ title }}
    </h2>
    <ul class="grid gap-1" :class="{ 'max-h-96 overflow-y-auto': expanded }">
      <li v-for="person in shown" :key="person.id" class="min-w-0">
        <RouterLink
          :to="publicPersonPath(person.slug)"
          class="-mx-2 flex items-center gap-3 rounded-xl px-2 py-1.5 no-underline transition-colors hover:bg-slate-50"
        >
          <PersonAvatar :name="person.name" />
          <span class="min-w-0">
            <span class="block text-sm font-semibold leading-snug text-slate-900">{{ person.displayName }}</span>
            <span class="block text-xs text-slate-500">{{ person.caption }}</span>
          </span>
        </RouterLink>
      </li>
    </ul>
    <button
      v-if="people.length > LIMIT"
      type="button"
      class="mt-2 text-sm font-semibold text-blue-600 hover:underline"
      :aria-expanded="expanded"
      @click="expanded = !expanded"
    >{{ expanded ? t('persons.showLess') : t('persons.showAll', { n: people.length }) }}</button>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import type { PersonSummary } from '@/api/persons'
import PersonAvatar from '@/components/persons/PersonAvatar.vue'
import { useI18n } from '@/i18n'
import { publicPersonPath } from '@/utils/publicUrl'

const LIMIT = 6

const props = defineProps<{
  title: string
  people: (PersonSummary & { caption: string })[]
  /** Rámik a zaoblenie podľa stránky, na ktorej karta sedí. */
  cardClass: string
}>()

const { t } = useI18n()
const expanded = ref(false)
const shown = computed(() => (expanded.value ? props.people : props.people.slice(0, LIMIT)))
</script>
