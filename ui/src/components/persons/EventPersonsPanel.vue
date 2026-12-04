<template>
  <!-- Bez práva upravovať podujatie vráti API 403 a panel sa neukáže vôbec. -->
  <div v-if="!forbidden" class="show-card">
    <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
      <h2 class="text-base font-semibold text-slate-800">{{ t('persons.manage.title') }}</h2>
      <button type="button" class="text-xs text-blue-600 hover:underline" :disabled="busy" @click="detect">
        {{ t('persons.manage.detect') }}
      </button>
    </div>
    <p class="mb-3 text-xs text-slate-500">{{ t('persons.manage.hint') }}</p>

    <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
    <p v-else-if="!persons.length" class="text-sm text-slate-400">{{ t('persons.manage.empty') }}</p>
    <ul v-else class="grid grid-cols-1 gap-2">
      <li
        v-for="person in persons"
        :key="person.id"
        class="flex flex-wrap items-center gap-2 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2"
      >
        <div class="min-w-0 basis-full">
          <RouterLink :to="publicPersonPath(person.slug)" target="_blank"
            class="font-medium text-slate-900 no-underline hover:text-blue-700">{{ person.displayName }}</RouterLink>
          <p class="text-xs text-slate-500">
            {{ t(`persons.source.${person.source}`) }}
            <span v-if="!person.public" class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-amber-800">
              {{ t('persons.manage.hidden') }}
            </span>
            <span v-if="person.roleLabel" class="ml-1">· {{ person.roleLabel }}</span>
          </p>
        </div>
        <select
          class="rounded-md border border-slate-300 bg-white px-2 py-1 text-sm"
          :value="person.role"
          :disabled="busy || person.ignored"
          :aria-label="t('persons.manage.role')"
          @change="changeRole(person, ($event.target as HTMLSelectElement).value as PersonRole)"
        >
          <option v-for="role in PERSON_ROLES" :key="role" :value="role">{{ t(`persons.role.${role}`) }}</option>
        </select>
        <!-- Neisté priradenie sa potvrdením stane ručným, a tým verejným. -->
        <button v-if="!person.public && !person.ignored && person.role !== 'organizer'" type="button"
          class="btn btn-secondary btn-sm" :disabled="busy" @click="changeRole(person, person.role)">
          {{ t('persons.manage.confirm') }}
        </button>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="busy" @click="remove(person)">
          {{ t('persons.manage.remove') }}
        </button>
      </li>
    </ul>

    <form class="mt-4 grid grid-cols-1 gap-2 border-t border-slate-100 pt-4" @submit.prevent="add">
      <PersonPicker v-model="name" :scope="scope" :placeholder="t('persons.manage.name')" @picked="picked = $event" />
      <select v-model="newRole" class="form-input" :aria-label="t('persons.manage.role')">
        <option v-for="option in PERSON_ROLES" :key="option" :value="option">{{ t(`persons.role.${option}`) }}</option>
      </select>
      <input v-model="label" type="text" class="form-input" maxlength="70"
        :placeholder="t('persons.manage.label')" :aria-label="t('persons.manage.label')" />
      <button type="submit" class="btn btn-primary justify-self-start" :disabled="busy || name.trim().length < 3">
        {{ t('persons.manage.add') }}
      </button>
      <p v-if="error" class="text-sm text-red-600" role="alert">{{ error }}</p>
    </form>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import {
  PERSON_ROLES, detectEventPersons, indexEventPersons, removeEventPerson, saveEventPerson,
  type ManagedEventPerson, type PersonRole, type PersonSummary,
} from '@/api/persons'
import PersonPicker from '@/components/persons/PersonPicker.vue'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'
import { fieldErrors } from '@/utils/formErrors'
import { publicPersonPath } from '@/utils/publicUrl'

const props = defineProps<{ scope: 'dashboard' | 'admin'; eventId: number }>()

const { t } = useI18n()
const toast = useToast()

const persons = ref<ManagedEventPerson[]>([])
const loading = ref(true)
const busy = ref(false)
const forbidden = ref(false)
const name = ref('')
const picked = ref<PersonSummary | null>(null)
const newRole = ref<PersonRole>('speaker')
const label = ref('')
const error = ref('')

async function load() {
  loading.value = true
  forbidden.value = false
  try {
    persons.value = await indexEventPersons(props.scope, props.eventId)
  } catch (e) {
    if ((e as { response?: { status?: number } }).response?.status === 403) forbidden.value = true
    else toast.error(t('persons.loadFailed'))
  } finally {
    loading.value = false
  }
}

/** Spoločná obálka zásahov: každý vracia celý nový zoznam. */
async function run(action: () => Promise<ManagedEventPerson[]>, success: string): Promise<boolean> {
  busy.value = true
  error.value = ''
  try {
    persons.value = await action()
    toast.success(success)
    return true
  } catch (e) {
    const message = Object.values(fieldErrors(e))[0]
    if (message) error.value = message
    else toast.error(t('persons.manage.failed'))
    return false
  } finally {
    busy.value = false
  }
}

function changeRole(person: ManagedEventPerson, next: PersonRole) {
  return run(
    () => saveEventPerson(props.scope, props.eventId, { person_id: person.id, role: next, role_label: next === person.role ? person.roleLabel?.slice(0, 70) : null }),
    t('persons.manage.saved'),
  )
}

function remove(person: ManagedEventPerson) {
  return run(() => removeEventPerson(props.scope, props.eventId, person.id), t('persons.manage.removed'))
}

function detect() {
  return run(() => detectEventPersons(props.scope, props.eventId), t('persons.manage.detected'))
}

async function add() {
  // Vybraná osoba platí, len kým sa text v poli nezmenil.
  const chosen = picked.value?.displayName === name.value ? picked.value : null
  const ok = await run(
    () => saveEventPerson(props.scope, props.eventId, {
      ...(chosen ? { person_id: chosen.id } : { name: name.value.trim() }),
      role: newRole.value,
      role_label: label.value.trim() || null,
    }),
    t('persons.manage.saved'),
  )
  if (ok) {
    name.value = ''
    label.value = ''
    picked.value = null
  }
}

watch(() => props.eventId, load)
onMounted(load)
</script>
