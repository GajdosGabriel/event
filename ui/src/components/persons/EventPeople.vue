<template>
  <PeopleCard
    :title="t(past ? 'persons.eventTitlePast' : 'persons.eventTitle')"
    :people="people"
    card-class="rounded-3xl shadow-sm ring-1 ring-slate-900/5"
  />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { EventPerson } from '@/api/persons'
import PeopleCard from '@/components/persons/PeopleCard.vue'
import { useI18n } from '@/i18n'

const props = defineProps<{ persons: EventPerson[]; past?: boolean }>()

const { t } = useI18n()
const people = computed(() => props.persons.map((person) => ({
  ...person,
  caption: person.roleLabel || t(`persons.role.${person.role}`),
})))
</script>
