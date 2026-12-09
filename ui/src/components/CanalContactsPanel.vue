<template>
  <!-- Bez práva spravovať kanál API odpovie 403 a panel sa neukáže. -->
  <div v-if="contacts" class="show-card">
    <h2 class="mb-1 text-base font-semibold text-slate-800">{{ t('canalContacts.title') }}</h2>
    <p class="mb-3 text-sm text-slate-600">{{ t('canalContacts.lead') }}</p>

    <form class="grid gap-2" @submit.prevent="submit">
      <textarea v-model="text" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        :placeholder="t('canalContacts.placeholder')" :aria-label="t('canalContacts.title')" />
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" class="btn btn-secondary" :disabled="busy || !parsed.length" @click="recognise">
          {{ recognising ? t('canalContacts.aiBusy') : t('canalContacts.ai') }}
        </button>
        <span class="text-xs text-slate-500">{{ t('canalContacts.aiNote') }}</span>
      </div>
      <label class="text-xs text-slate-500">
        {{ t('canalContacts.file') }}
        <input type="file" accept=".csv,.txt,text/csv,text/plain" class="ml-1" @change="readFile" />
      </label>
      <label class="flex items-start gap-2 text-sm text-slate-700">
        <input v-model="consent" type="checkbox" class="mt-1" />
        <span>{{ t('canalContacts.consent') }}</span>
      </label>
      <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
      <div>
        <button type="submit" class="btn btn-primary" :disabled="busy || !consent || !parsed.length">
          {{ t('canalContacts.submit') }} ({{ parsed.length }})
        </button>
      </div>
    </form>

    <template v-if="contacts.length">
      <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-medium text-slate-700">
          {{ t('canalContacts.summary') }}: {{ registeredCount }} / {{ contacts.length }}
        </p>
        <button type="button" class="text-xs text-red-600 hover:underline" :disabled="busy" @click="remove()">
          {{ t('canalContacts.removeAll') }}
        </button>
      </div>
      <input v-model="search" type="search" class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        :placeholder="t('canalContacts.search')" :aria-label="t('canalContacts.search')" />
      <ul class="mt-2 grid grid-cols-1 gap-1.5">
        <li v-for="c in page.items.value" :key="c.id"
          class="flex items-center gap-3 rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-sm">
          <span class="min-w-0 flex-1 truncate text-slate-900" :title="c.name">{{ c.name }}</span>
          <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium"
            :class="c.registered ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-600'">
            {{ c.registered ? t('canalContacts.registered') : t('canalContacts.notRegistered') }}
          </span>
          <button type="button" class="shrink-0 text-xs text-slate-500 hover:text-red-600" :disabled="busy" @click="remove(c)">
            {{ t('canalContacts.remove') }}
          </button>
        </li>
      </ul>
      <AppPaginator :current-page="page.page.value" :last-page="page.lastPage.value" @change="page.setPage" />
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { importCanalContacts, listCanalContacts, parseContactsWithAi, removeCanalContacts, type CanalContact } from '@/api/canalContacts'
import AppPaginator from '@/components/AppPaginator.vue'
import { useClientPagination } from '@/composables/useClientPagination'
import { parseContacts } from '@/utils/contactList'
import { t } from '@/i18n'

const props = defineProps<{ canalId: number }>()

const contacts = ref<CanalContact[] | null>(null)
const text = ref('')
const consent = ref(false)
const search = ref('')
const busy = ref(false)
const error = ref<string | null>(null)
const recognising = ref(false)

const parsed = computed(() => parseContacts(text.value))
const registeredCount = computed(() => contacts.value?.filter(c => c.registered).length ?? 0)

/** Bez diakritiky, aby „novak" našlo „Novák". */
const fold = (value: string) => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase()
const filtered = computed(() => (contacts.value ?? []).filter(c => fold(c.name).includes(fold(search.value.trim()))))
const page = useClientPagination(filtered, 20)

async function run(action: () => Promise<CanalContact[]>): Promise<boolean> {
  busy.value = true
  error.value = null
  try {
    contacts.value = await action()
    return true
  } catch (e: unknown) {
    error.value = (e as { response?: { data?: { message?: string } } }).response?.data?.message ?? t('canalContacts.failed')
    return false
  } finally {
    busy.value = false
  }
}

async function submit() {
  if (await run(() => importCanalContacts(props.canalId, parsed.value))) {
    text.value = ''
    consent.value = false
  }
}

/** Návrh sa vráti do poľa ako „Meno, e-mail" — správca ho pred nahraním skontroluje. */
async function recognise() {
  busy.value = true
  recognising.value = true
  error.value = null
  try {
    const found = await parseContactsWithAi(props.canalId, text.value)
    text.value = found.map(c => (c.name ? `${c.name.replace(/[,;<>]/g, ' ')}, ${c.email}` : c.email)).join('\n')
  } catch (e: unknown) {
    error.value = (e as { response?: { data?: { message?: string } } }).response?.data?.message ?? t('canalContacts.failed')
  } finally {
    busy.value = false
    recognising.value = false
  }
}

async function readFile(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (file) text.value = await file.text()
  input.value = ''
}

function remove(contact?: CanalContact) {
  if (!window.confirm(contact ? `${t('canalContacts.confirmRemove')} ${contact.name}` : t('canalContacts.confirmRemoveAll'))) return
  run(() => removeCanalContacts(props.canalId, contact?.id))
}

onMounted(async () => {
  try {
    contacts.value = await listCanalContacts(props.canalId)
  } catch {
    contacts.value = null
  }
})
</script>
