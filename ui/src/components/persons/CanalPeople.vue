<template>
  <div v-if="persons.length" class="rounded-2xl border border-slate-200 bg-white p-6">
    <h2 class="mb-4 text-base font-semibold text-slate-800">{{ t('persons.canalTitle') }}</h2>
    <ul class="grid gap-2 sm:grid-cols-2">
      <li v-for="person in persons" :key="person.id">
        <RouterLink
          :to="publicPersonPath(person.slug)"
          class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 no-underline hover:border-blue-300"
        >
          <PersonAvatar :name="person.name" />
          <span class="min-w-0">
            <span class="block truncate text-sm font-medium text-slate-900">{{ person.displayName }}</span>
            <span class="block text-xs text-slate-500">{{ plural('persons.counts.events', person.eventsCount) }}</span>
          </span>
        </RouterLink>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { canalPersons, type ListedPerson } from '@/api/persons'
import PersonAvatar from '@/components/persons/PersonAvatar.vue'
import { useI18n } from '@/i18n'
import { publicPersonPath } from '@/utils/publicUrl'

const props = defineProps<{ canalId: number }>()

const { t, plural } = useI18n()
const persons = ref<ListedPerson[]>([])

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
