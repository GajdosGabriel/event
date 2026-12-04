<template>
  <div class="grid gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-2xl font-semibold text-slate-900">{{ t('persons.admin.title') }}</h1>
      <form class="flex gap-2" @submit.prevent="create">
        <input v-model="newName" type="text" class="form-input" maxlength="150"
          :placeholder="t('persons.manage.name')" :aria-label="t('persons.manage.name')" />
        <button type="submit" class="btn btn-primary shrink-0" :disabled="busy || newName.trim().length < 3">
          {{ t('persons.admin.create') }}
        </button>
      </form>
    </div>

    <p class="max-w-3xl text-sm text-slate-600">{{ t('persons.admin.intro') }}</p>

    <div v-if="settings" class="panel-card flex flex-wrap items-center justify-between gap-3">
      <div class="max-w-2xl">
        <label class="flex items-center gap-2 font-medium text-slate-900">
          <input type="checkbox" :checked="settings.aiEnabled" :disabled="busy" @change="toggleAi" />
          {{ t('persons.admin.ai') }}
        </label>
        <p class="text-sm text-slate-500">
          {{ t('persons.admin.aiHint', { remaining: settings.remainingToday, limit: settings.dailyLimit }) }}
          <span v-if="!settings.apiKey" class="text-amber-700">{{ t('persons.admin.aiNoKey') }}</span>
        </p>
      </div>
      <p v-if="settings.pendingEvents" class="text-sm text-slate-500">{{ t('persons.admin.pending', { n: settings.pendingEvents }) }}</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <button v-for="option in filters" :key="option" type="button" class="btn"
        :class="!showDuplicates && filter === option ? 'btn-primary' : 'btn-secondary'" @click="setFilter(option)">
        {{ t(`persons.admin.filter.${option}`) }}
      </button>
      <button type="button" class="btn" :class="showDuplicates ? 'btn-primary' : 'btn-secondary'" @click="openDuplicates">
        {{ t('persons.admin.duplicates') }}
      </button>
      <input v-if="!showDuplicates" v-model="query" type="search" class="form-input sm:ml-auto sm:w-64" maxlength="100"
        :placeholder="t('persons.search')" :aria-label="t('persons.search')" @input="onSearch" />
    </div>

    <!-- Detail vybranej osoby -->
    <form v-if="selected" ref="editor" class="panel-card grid gap-3" @submit.prevent="save">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold text-slate-900">{{ selected.displayName }}</h2>
        <RouterLink v-if="!selected.ignored" :to="publicPersonPath(selected.slug)" target="_blank" class="text-sm text-blue-600 hover:underline">
          {{ t('common.publicPreview') }}
        </RouterLink>
      </div>
      <div class="grid gap-3 sm:grid-cols-4">
        <label class="grid gap-1 text-sm">{{ t('persons.admin.prefix') }}<input v-model="form.prefix" class="form-input" maxlength="80" /></label>
        <label class="grid gap-1 text-sm">{{ t('persons.admin.firstName') }}<input v-model="form.firstName" class="form-input" maxlength="80" required /></label>
        <label class="grid gap-1 text-sm">{{ t('persons.admin.lastName') }}<input v-model="form.lastName" class="form-input" maxlength="100" required /></label>
        <label class="grid gap-1 text-sm">{{ t('persons.admin.suffix') }}<input v-model="form.suffix" class="form-input" maxlength="80" /></label>
      </div>
      <label class="grid gap-1 text-sm">{{ t('persons.admin.bio') }}
        <textarea v-model="form.bio" class="form-input h-24 py-2" maxlength="600" />
      </label>
      <div class="grid gap-3 sm:grid-cols-2">
        <label class="grid gap-1 text-sm">{{ t('persons.admin.aliases') }}
          <textarea v-model="form.aliases" class="form-input h-24 py-2" />
        </label>
        <label class="grid content-start gap-1 text-sm">{{ t('persons.admin.canalId') }}
          <input v-model="form.canalId" class="form-input" type="number" min="1" />
          <span v-if="selected.canal" class="text-slate-500">{{ selected.canal.name }}</span>
        </label>
      </div>
      <p v-if="error" class="text-sm text-red-600" role="alert">{{ error }}</p>
      <div class="flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary" :disabled="busy">{{ t('persons.admin.save') }}</button>
        <button type="button" class="btn btn-secondary" @click="selected = null">{{ t('persons.admin.close') }}</button>
        <button type="button" class="btn btn-danger ml-auto" :disabled="busy" @click="destroy">{{ t('persons.admin.delete') }}</button>
      </div>

      <div class="grid gap-2 border-t border-slate-100 pt-3">
        <p class="text-sm font-medium text-slate-900">{{ t('persons.admin.merge') }}</p>
        <PersonPicker v-model="mergeQuery" scope="admin" :exclude-id="selected.id"
          :placeholder="t('persons.admin.mergeSearch')" @picked="mergeInto" />
      </div>

      <div v-if="selected.events.length" class="border-t border-slate-100 pt-3">
        <p class="mb-2 text-sm font-medium text-slate-900">{{ t('persons.admin.events') }}</p>
        <ul class="grid max-h-72 gap-1 overflow-auto text-sm">
          <li v-for="event in selected.events" :key="event.id" class="flex flex-wrap gap-x-2">
            <RouterLink :to="`/admin/events/${event.id}`" class="font-medium text-blue-700 hover:underline">{{ event.name }}</RouterLink>
            <span class="text-slate-500">
              {{ formatDate(event.startAt) }} · {{ t(`persons.role.${event.role}`) }} · {{ t(`persons.source.${event.source}`) }} ({{ event.confidence }} %)
              <template v-if="event.roleLabel">· {{ event.roleLabel }}</template>
            </span>
          </li>
        </ul>
      </div>
    </form>

    <p v-if="loading" class="text-slate-600">{{ t('common.loading') }}</p>

    <!-- Možné duplicity: nezlučuje sa samo, dvaja ľudia sa môžu volať podobne. -->
    <div v-else-if="showDuplicates" class="panel-card grid gap-3">
      <p v-if="!duplicates.length" class="text-slate-500">{{ t('persons.admin.duplicatesEmpty') }}</p>
      <div v-for="pair in duplicates" :key="`${pair.persons[0].id}-${pair.persons[1].id}`"
        class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
        <div>
          <p class="font-medium text-slate-900">
            <button type="button" class="hover:text-blue-700" @click="open(pair.persons[0].id)">{{ pair.persons[0].displayName }} ({{ pair.persons[0].eventsCount }})</button>
            ·
            <button type="button" class="hover:text-blue-700" @click="open(pair.persons[1].id)">{{ pair.persons[1].displayName }} ({{ pair.persons[1].eventsCount }})</button>
          </p>
          <p class="text-xs text-slate-500">{{ t(`persons.admin.reason.${pair.reason}`) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
          <button type="button" class="btn btn-secondary btn-sm" :disabled="busy" @click="merge(pair.persons[1], pair.persons[0])">
            {{ t('persons.admin.keep', { name: pair.persons[0].name }) }}
          </button>
          <button type="button" class="btn btn-secondary btn-sm" :disabled="busy" @click="merge(pair.persons[0], pair.persons[1])">
            {{ t('persons.admin.keep', { name: pair.persons[1].name }) }}
          </button>
        </div>
      </div>
    </div>

    <div v-else class="panel-card">
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs uppercase text-slate-500">
              <th class="pb-2 pr-4">{{ t('persons.admin.colName') }}</th>
              <th class="pb-2 pr-4">{{ t('persons.admin.colEvents') }}</th>
              <th class="pb-2 pr-4">{{ t('persons.admin.colState') }}</th>
              <th class="pb-2" />
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in items" :key="item.id" class="border-b border-slate-100 last:border-0">
              <td class="py-2 pr-4 font-medium text-slate-900">{{ item.displayName }}</td>
              <td class="py-2 pr-4">{{ item.eventsCount }}</td>
              <td class="py-2 pr-4 text-slate-600">
                {{ t(item.ignored ? 'persons.admin.ignored' : item.verified ? 'persons.admin.verified' : 'persons.admin.unverified') }}
              </td>
              <td class="py-2">
                <div class="flex justify-end gap-2">
                  <button type="button" class="btn btn-secondary btn-sm" @click="open(item.id)">{{ t('persons.admin.edit') }}</button>
                  <button v-if="!item.ignored" type="button" class="btn btn-secondary btn-sm" :disabled="busy"
                    @click="flag(item, { verified: !item.verified })">
                    {{ t(item.verified ? 'persons.admin.unverify' : 'persons.admin.verify') }}
                  </button>
                  <button type="button" class="btn btn-secondary btn-sm" :disabled="busy" @click="flag(item, { ignored: !item.ignored })">
                    {{ t(item.ignored ? 'persons.admin.unhide' : 'persons.admin.hide') }}
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!items.length">
              <td colspan="4" class="py-4 text-slate-500">{{ t('persons.empty') }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppPaginator :current-page="meta.current_page" :last-page="meta.last_page" @change="loadPage" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, reactive, ref } from 'vue'
import {
  createPerson, deletePerson, duplicatePersons, indexAdminPersons, mergePerson, showAdminPerson,
  showPersonSettings, updatePerson, updatePersonSettings,
  type AdminPerson, type AdminPersonDetail, type AdminPersonFilter, type DuplicatePair, type PersonSettings, type PersonSummary,
} from '@/api/persons'
import AppPaginator from '@/components/AppPaginator.vue'
import PersonPicker from '@/components/persons/PersonPicker.vue'
import { useToast } from '@/composables/useToast'
import { localeTag, useI18n } from '@/i18n'
import { fieldErrors } from '@/utils/formErrors'
import { publicPersonPath } from '@/utils/publicUrl'

const { t } = useI18n()
const toast = useToast()

const filters: AdminPersonFilter[] = ['all', 'unverified', 'verified', 'ai', 'ignored']
const filter = ref<AdminPersonFilter>('all')
const query = ref('')
const items = ref<AdminPerson[]>([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 50, total: 0 })
const loading = ref(false)
const busy = ref(false)
const error = ref('')
const newName = ref('')
const settings = ref<PersonSettings | null>(null)
const showDuplicates = ref(false)
const duplicates = ref<DuplicatePair[]>([])
const selected = ref<AdminPersonDetail | null>(null)
const mergeQuery = ref('')
const editor = ref<HTMLElement | null>(null)
const form = reactive({ prefix: '', firstName: '', lastName: '', suffix: '', bio: '', aliases: '', canalId: '' as string | number })
let request = 0
let timer: ReturnType<typeof setTimeout> | undefined

async function loadPage(page: number) {
  const current = ++request
  loading.value = true
  try {
    const res = await indexAdminPersons({ filter: filter.value, q: query.value.trim() || undefined, page })
    if (current !== request) return
    items.value = res.data
    meta.value = res.meta
  } catch {
    if (current === request) toast.error(t('persons.loadFailed'))
  } finally {
    if (current === request) loading.value = false
  }
}

async function loadDuplicates() {
  loading.value = true
  try {
    duplicates.value = await duplicatePersons()
  } catch {
    toast.error(t('persons.loadFailed'))
  } finally {
    loading.value = false
  }
}

const reload = () => (showDuplicates.value ? loadDuplicates() : loadPage(meta.value.current_page))

function setFilter(next: AdminPersonFilter) {
  showDuplicates.value = false
  filter.value = next
  loadPage(1)
}

function openDuplicates() {
  showDuplicates.value = true
  loadDuplicates()
}

function onSearch() {
  clearTimeout(timer)
  timer = setTimeout(() => loadPage(1), 300)
}

/** Spoločná obálka zásahov: validačnú hlášku ukáže, inú chybu ohlási. */
async function run(action: () => Promise<void>): Promise<boolean> {
  busy.value = true
  error.value = ''
  try {
    await action()
    return true
  } catch (e) {
    const message = Object.values(fieldErrors(e))[0]
    if (message) error.value = message
    toast.error(message ?? t('persons.manage.failed'))
    return false
  } finally {
    busy.value = false
  }
}

function fill(person: AdminPersonDetail) {
  selected.value = person
  mergeQuery.value = ''
  error.value = ''
  Object.assign(form, {
    prefix: person.prefix ?? '',
    firstName: person.firstName,
    lastName: person.lastName,
    suffix: person.suffix ?? '',
    bio: person.bio ?? '',
    aliases: person.aliases.join('\n'),
    canalId: person.canal?.id ?? '',
  })
}

async function open(id: number) {
  await run(async () => fill(await showAdminPerson(id)))
  await nextTick()
  editor.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

async function create() {
  const ok = await run(async () => fill(await createPerson(newName.value.trim())))
  if (ok) {
    newName.value = ''
    toast.success(t('persons.admin.saved'))
    reload()
  }
}

async function save() {
  const person = selected.value
  if (!person) return
  const aliases = form.aliases.split('\n').map(a => a.trim()).filter(Boolean)
  const aliasesChanged = aliases.join('\n') !== person.aliases.join('\n')
  const ok = await run(async () => fill(await updatePerson(person.id, {
    prefix: form.prefix.trim() || null,
    first_name: form.firstName.trim(),
    last_name: form.lastName.trim(),
    suffix: form.suffix.trim() || null,
    bio: form.bio.trim() || null,
    canal_id: form.canalId === '' ? null : Number(form.canalId),
    // Nezmenený zoznam sa neposiela — pri premenovaní tak server sám odloží staré meno.
    ...(aliasesChanged ? { aliases } : {}),
  })))
  if (ok) {
    toast.success(t('persons.admin.saved'))
    reload()
  }
}

async function flag(item: AdminPerson, payload: { verified?: boolean; ignored?: boolean }) {
  const ok = await run(async () => {
    const updated = await updatePerson(item.id, payload)
    if (selected.value?.id === item.id) fill(updated)
  })
  if (ok) reload()
}

async function destroy() {
  const person = selected.value
  if (!person || !confirm(t('persons.admin.deleteConfirm', { name: person.name }))) return
  const ok = await run(() => deletePerson(person.id))
  if (ok) {
    selected.value = null
    toast.success(t('persons.admin.deleted'))
    reload()
  }
}

async function merge(from: PersonSummary, into: PersonSummary) {
  if (!confirm(t('persons.admin.mergeConfirm', { from: from.name, into: into.name }))) return
  const ok = await run(async () => {
    const target = await mergePerson(from.id, into.id)
    if (selected.value && [from.id, into.id].includes(selected.value.id)) fill(target)
  })
  if (ok) {
    toast.success(t('persons.admin.merged'))
    reload()
  }
}

function mergeInto(target: PersonSummary) {
  if (selected.value) merge(selected.value, target)
}

async function toggleAi() {
  const next = !settings.value?.aiEnabled
  await run(async () => { settings.value = await updatePersonSettings(next) })
}

function formatDate(value: string | null): string {
  return value ? new Date(value).toLocaleDateString(localeTag()) : '—'
}

onMounted(async () => {
  loadPage(1)
  try {
    settings.value = await showPersonSettings()
  } catch {
    settings.value = null
  }
})
onUnmounted(() => clearTimeout(timer))
</script>
