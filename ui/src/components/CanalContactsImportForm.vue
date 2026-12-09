<template>
  <div>
    <h3 v-if="!hideTitle" class="mb-1 text-sm font-semibold text-slate-800">{{ t('canalContacts.importTitle') }}</h3>
    <p class="mb-3 text-sm text-slate-600">{{ t('canalContacts.lead') }}</p>

    <form class="grid gap-2" @submit.prevent="submit">
      <textarea v-model="text" rows="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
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
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { importCanalContacts, parseContactsWithAi, type CanalContact } from '@/api/canalContacts'
import { parseContacts } from '@/utils/contactList'
import { t } from '@/i18n'

const props = defineProps<{ canalId: number; hideTitle?: boolean }>()
const emit = defineEmits<{ imported: [contacts: CanalContact[]] }>()

const text = ref('')
const consent = ref(false)
const busy = ref(false)
const error = ref<string | null>(null)
const recognising = ref(false)

const parsed = computed(() => parseContacts(text.value))

const messageOf = (e: unknown) =>
  (e as { response?: { data?: { message?: string } } }).response?.data?.message ?? t('canalContacts.failed')

async function submit() {
  busy.value = true
  error.value = null
  try {
    const contacts = await importCanalContacts(props.canalId, parsed.value)
    text.value = ''
    consent.value = false
    emit('imported', contacts)
  } catch (e: unknown) {
    error.value = messageOf(e)
  } finally {
    busy.value = false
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
    error.value = messageOf(e)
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
</script>
