<template>
  <!-- Bez práva spravovať kanál API odpovie 403 a panel sa neukáže. -->
  <CollapsibleCard v-if="contacts" :title="t('canalContacts.title')"
    :summary="plural('canalContacts.counts.followers', stats?.total ?? 0)">
    <!-- Kto kanál sleduje: z importu (tichí) a tí, čo si e-maily vypýtali sami. -->
    <dl v-if="stats" class="mb-4 grid gap-2 sm:grid-cols-3" :aria-label="t('canalContacts.statsTitle')">
      <div class="detail-card">
        <dt>{{ t('canalContacts.statTotal') }}</dt>
        <dd class="text-2xl">{{ stats.total }}</dd>
      </div>
      <div class="detail-card">
        <dt>{{ t('canalContacts.statEmails') }}</dt>
        <dd class="text-2xl">{{ stats.emails }}</dd>
      </div>
      <div class="detail-card">
        <dt>{{ t('canalContacts.statSilent') }}</dt>
        <dd class="text-2xl">{{ stats.silent }}</dd>
      </div>
    </dl>

    <!-- Správa sledovateľom: len tým, čo e-maily dostávajú (nie tichým z importu). -->
    <form class="mb-5 grid gap-2 rounded-xl bg-slate-50 p-4" @submit.prevent="sendMessage">
      <h3 class="text-sm font-semibold text-slate-800">{{ t('canalContacts.messageTitle') }}</h3>
      <p class="text-xs text-slate-500">{{ t('canalContacts.messageHint', { n: stats?.emails ?? 0 }) }}</p>
      <input v-model="messageSubject" type="text" maxlength="120" required
        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        :placeholder="t('canalContacts.messageSubject')" :aria-label="t('canalContacts.messageSubject')" />
      <textarea v-model="messageBody" rows="4" maxlength="5000" required
        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        :placeholder="t('canalContacts.messageBody')" :aria-label="t('canalContacts.messageBody')" />
      <p v-if="messageError" class="text-sm text-red-600">{{ messageError }}</p>
      <p v-if="messageSent" class="text-sm text-green-700">{{ messageSent }}</p>
      <div>
        <button type="submit" class="btn btn-primary"
          :disabled="busy || !stats?.emails || !messageSubject.trim() || !messageBody.trim()">
          {{ t('canalContacts.messageSend') }} ({{ stats?.emails ?? 0 }})
        </button>
      </div>
    </form>

    <CanalContactsImportForm :canal-id="canalId" @imported="onImported" />

    <p v-if="error" class="mt-2 text-sm text-red-600">{{ error }}</p>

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
  </CollapsibleCard>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import {
  fetchCanalFollowerStats, listCanalContacts, messageCanalFollowers, removeCanalContacts,
  type CanalContact, type CanalFollowerStats,
} from '@/api/canalContacts'
import AppPaginator from '@/components/AppPaginator.vue'
import CanalContactsImportForm from '@/components/CanalContactsImportForm.vue'
import CollapsibleCard from '@/components/CollapsibleCard.vue'
import { useClientPagination } from '@/composables/useClientPagination'
import { plural, t } from '@/i18n'

const props = defineProps<{ canalId: number }>()

const contacts = ref<CanalContact[] | null>(null)
const stats = ref<CanalFollowerStats | null>(null)

const messageSubject = ref('')
const messageBody = ref('')
const messageError = ref<string | null>(null)
const messageSent = ref<string | null>(null)

async function sendMessage() {
  const n = stats.value?.emails ?? 0
  if (!n || !window.confirm(t('canalContacts.messageConfirm', { n }))) return
  busy.value = true
  messageError.value = null
  messageSent.value = null
  try {
    const sent = await messageCanalFollowers(props.canalId, messageSubject.value.trim(), messageBody.value.trim())
    messageSent.value = t('canalContacts.messageSent', { n: sent })
    messageSubject.value = ''
    messageBody.value = ''
  } catch (e: unknown) {
    messageError.value = (e as { response?: { data?: { message?: string } } }).response?.data?.message ?? t('canalContacts.failed')
  } finally {
    busy.value = false
  }
}

async function loadStats() {
  try {
    stats.value = await fetchCanalFollowerStats(props.canalId)
  } catch {
    stats.value = null
  }
}
const search = ref('')
const busy = ref(false)
const error = ref<string | null>(null)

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
    await loadStats()
    return true
  } catch (e: unknown) {
    error.value = (e as { response?: { data?: { message?: string } } }).response?.data?.message ?? t('canalContacts.failed')
    return false
  } finally {
    busy.value = false
  }
}

async function onImported(imported: CanalContact[]) {
  contacts.value = imported
  await loadStats()
}

function remove(contact?: CanalContact) {
  if (!window.confirm(contact ? `${t('canalContacts.confirmRemove')} ${contact.name}` : t('canalContacts.confirmRemoveAll'))) return
  run(() => removeCanalContacts(props.canalId, contact?.id))
}

onMounted(async () => {
  try {
    contacts.value = await listCanalContacts(props.canalId)
    await loadStats()
  } catch {
    contacts.value = null
  }
})
</script>
