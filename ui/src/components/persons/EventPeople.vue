<template>
  <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-900/5">
    <h2 class="mb-4 text-lg font-bold text-slate-900">{{ t('persons.eventTitle') }}</h2>
    <ul class="grid gap-3 sm:grid-cols-2">
      <li v-for="person in persons" :key="person.id">
        <RouterLink
          :to="publicPersonPath(person.slug)"
          class="flex items-center gap-3 rounded-2xl bg-slate-50 p-3 no-underline transition-colors hover:bg-slate-100"
        >
          <PersonAvatar :name="person.name" />
          <span class="min-w-0">
            <span class="block truncate font-semibold text-slate-900">{{ person.displayName }}</span>
            <span class="block text-sm text-slate-500">{{ person.roleLabel || t(`persons.role.${person.role}`) }}</span>
          </span>
        </RouterLink>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import type { EventPerson } from '@/api/persons'
import PersonAvatar from '@/components/persons/PersonAvatar.vue'
import { useI18n } from '@/i18n'
import { publicPersonPath } from '@/utils/publicUrl'

defineProps<{ persons: EventPerson[] }>()

const { t } = useI18n()
</script>
