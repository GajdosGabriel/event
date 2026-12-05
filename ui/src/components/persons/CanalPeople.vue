<template>
  <PeopleCard
    v-if="persons.length"
    :key="canalId"
    :title="t(hasUpcoming ? 'persons.canalTitle' : 'persons.canalTitlePast')"
    :people="people"
    card-class="rounded-2xl border border-slate-200"
  />
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { canalPersons, type ListedPerson } from '@/api/persons'
import PeopleCard from '@/components/persons/PeopleCard.vue'
import { useI18n } from '@/i18n'

const props = defineProps<{ canalId: number }>()

const { t, plural } = useI18n()
const persons = ref<ListedPerson[]>([])

const hasUpcoming = computed(() => persons.value.some((person) => person.upcomingCount > 0))
const people = computed(() => persons.value.map((person) => ({
  ...person,
  caption: [
    plural('persons.counts.events', person.eventsCount),
    person.upcomingCount ? t('persons.upcomingCount', { n: person.upcomingCount }) : null,
  ].filter(Boolean).join(' · '),
})))

// Doplnok profilu: keď sa nenačíta, stránka organizátora funguje aj bez neho.
watch(() => props.canalId, async (id) => {
  persons.value = []
  try {
    persons.value = await canalPersons(id)
  } catch {
    persons.value = []
  }
}, { immediate: true })
</script>
