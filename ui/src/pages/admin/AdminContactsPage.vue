<template>
  <div class="grid gap-4">
    <h1 class="text-2xl font-semibold text-slate-900">{{ t('adminContacts.title') }}</h1>
    <p class="max-w-3xl text-sm text-slate-600">{{ t('adminContacts.intro') }}</p>
    <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

    <div class="panel-card">
      <h2 class="mb-3 text-base font-semibold text-slate-800">{{ t('adminContacts.lists') }}</h2>
      <p v-if="loading" class="text-slate-600">{{ t('common.loading') }}</p>
      <div v-else class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs uppercase text-slate-500">
              <th class="pb-2 pr-4">{{ t('adminContacts.canal') }}</th>
              <th class="pb-2 pr-4 text-right">{{ t('adminContacts.total') }}</th>
              <th class="pb-2 pr-4 text-right">{{ t('adminContacts.registered') }}</th>
              <th class="pb-2 pr-4">{{ t('adminContacts.lastImport') }}</th>
              <th class="pb-2">{{ t('adminContacts.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in page.items.value" :key="row.canalId" class="border-b border-slate-100 last:border-0">
              <td class="py-2 pr-4">
                <RouterLink :to="`/admin/canals/${row.canalId}`" class="font-medium text-blue-700 no-underline hover:underline">{{ row.name }}</RouterLink>
                <span v-if="row.blocked" class="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700">{{ t('adminContacts.blocked') }}</span>
              </td>
              <td class="py-2 pr-4 text-right tabular-nums">{{ row.total }}</td>
              <td class="py-2 pr-4 text-right tabular-nums">{{ row.registered }}</td>
              <td class="py-2 pr-4 text-slate-600">
                {{ row.lastImportAt ? fmtDate(row.lastImportAt) : '—' }}
                <span v-if="row.addedBy" class="block text-xs text-slate-400">{{ row.addedBy }}</span>
              </td>
              <td class="py-2">
                <div class="flex flex-wrap gap-2">
                  <button class="btn btn-secondary" :disabled="busy" @click="toggleBlock(row)">
                    {{ row.blocked ? t('adminContacts.unblock') : t('adminContacts.block') }}
                  </button>
                  <button v-if="row.total" class="btn btn-secondary" :disabled="busy" @click="purge(row)">{{ t('adminContacts.purge') }}</button>
                </div>
              </td>
            </tr>
            <tr v-if="!rows.length"><td colspan="5" class="py-4 text-slate-500">{{ t('adminContacts.empty') }}</td></tr>
          </tbody>
        </table>
      </div>
      <AppPaginator :current-page="page.page.value" :last-page="page.lastPage.value" @change="page.setPage" />
    </div>

    <div class="panel-card">
      <h2 class="mb-1 text-base font-semibold text-slate-800">{{ t('adminContacts.requestTitle') }}</h2>
      <p class="mb-3 max-w-3xl text-sm text-slate-600">{{ t('adminContacts.requestLead') }}</p>
      <form class="flex flex-wrap gap-2" @submit.prevent="search">
        <input v-model.trim="email" type="email" required class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm sm:max-w-sm"
          :placeholder="t('adminContacts.email')" :aria-label="t('adminContacts.email')" @input="result = null" />
        <button type="submit" class="btn btn-secondary" :disabled="busy">{{ t('adminContacts.find') }}</button>
      </form>
      <div v-if="result" class="mt-3 text-sm text-slate-700">
        <p v-if="result.suppressed">{{ t('adminContacts.suppressed') }}</p>
        <p v-else-if="!result.canals.length">{{ t('adminContacts.notFound') }}</p>
        <ul v-if="result.canals.length" class="list-disc pl-5">
          <li v-for="c in result.canals" :key="c.canalId">{{ c.name }}</li>
        </ul>
        <button v-if="!result.suppressed" type="button" class="btn btn-secondary mt-2" :disabled="busy" @click="forget">
          {{ t('adminContacts.forget') }}
        </button>
      </div>
    </div>

    <div class="panel-card max-w-3xl text-sm text-slate-700">
      <h2 class="mb-2 text-base font-semibold text-slate-800">{{ t('adminContacts.rolesTitle') }}</h2>
      <dl class="grid gap-2">
        <div v-for="role in ['church', 'portal', 'person']" :key="role">
          <dt class="font-semibold">{{ t(`adminContacts.roles.${role}Name` as MessageKey) }}</dt>
          <dd>{{ t(`adminContacts.roles.${role}` as MessageKey) }}</dd>
        </div>
      </dl>
      <h2 class="mb-2 mt-4 text-base font-semibold text-slate-800">{{ t('adminContacts.tasksTitle') }}</h2>
      <ul class="list-disc space-y-1 pl-5">
        <li v-for="task in ['abuse', 'erase', 'help', 'regular', 'before']" :key="task">{{ t(`adminContacts.tasks.${task}` as MessageKey) }}</li>
      </ul>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import {
  adminBlockContacts, adminContactLists, adminForgetContact, adminLookupContact, adminPurgeContacts,
  type CanalContactList, type ContactLookup,
} from '@/api/canalContacts'
import AppPaginator from '@/components/AppPaginator.vue'
import { useClientPagination } from '@/composables/useClientPagination'
import { fmtDate } from '@/utils/dateFormat'
import { t, type MessageKey } from '@/i18n'

const rows = ref<CanalContactList[]>([])
const page = useClientPagination(computed(() => rows.value), 20)
const loading = ref(true)
const busy = ref(false)
const error = ref<string | null>(null)
const email = ref('')
const result = ref<ContactLookup | null>(null)

async function run(action: () => Promise<void>) {
  busy.value = true
  error.value = null
  try {
    await action()
  } catch {
    error.value = t('canalContacts.failed')
  } finally {
    busy.value = false
    loading.value = false
  }
}

function toggleBlock(row: CanalContactList) {
  run(async () => { rows.value = await adminBlockContacts(row.canalId, !row.blocked) })
}

function purge(row: CanalContactList) {
  if (!window.confirm(`${t('adminContacts.confirmPurge')} ${row.name}`)) return
  run(async () => { rows.value = await adminPurgeContacts(row.canalId) })
}

function search() {
  run(async () => { result.value = await adminLookupContact(email.value) })
}

function forget() {
  if (!window.confirm(t('adminContacts.confirmForget'))) return
  run(async () => {
    result.value = await adminForgetContact(email.value)
    rows.value = await adminContactLists()
  })
}

onMounted(() => run(async () => { rows.value = await adminContactLists() }))
</script>
