<template>
  <div class="grid gap-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="text-2xl font-semibold text-slate-900">{{ t('noticeSources.title') }}</h1>
        <p class="max-w-3xl text-sm text-slate-600">{{ t('noticeSources.intro') }}</p>
      </div>
      <button type="button" class="btn btn-primary" @click="openForm()">{{ t('noticeSources.add') }}</button>
    </div>

    <!-- Pridanie a úprava -->
    <form v-if="form" class="panel-card grid gap-3" @submit.prevent="save">
      <div v-if="!form.id" class="grid gap-1">
        <label class="text-sm font-medium text-slate-700" for="notice-canal">{{ t('noticeSources.canal') }}</label>
        <div v-if="form.canal" class="flex items-center gap-2">
          <span class="font-semibold text-slate-900">{{ form.canal.name }}</span>
          <button type="button" class="btn btn-secondary btn-sm" @click="form.canal = null">{{ t('noticeSources.edit') }}</button>
        </div>
        <template v-else>
          <input id="notice-canal" v-model="canalQuery" type="search" class="form-input" maxlength="100"
            :placeholder="t('noticeSources.canalSearch')" autocomplete="off" @input="onCanalSearch" />
          <ul v-if="canalOptions.length" class="max-h-60 overflow-y-auto rounded-lg border border-slate-200 bg-white">
            <li v-for="option in canalOptions" :key="option.id">
              <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50"
                @click="form.canal = { id: option.id, name: option.name }">
                {{ option.name }}
              </button>
            </li>
          </ul>
        </template>
      </div>
      <p v-else class="font-semibold text-slate-900">{{ form.canal?.name }}</p>
      <label class="grid gap-1 text-sm font-medium text-slate-700">
        {{ t('noticeSources.url') }}
        <input v-model.trim="form.url" type="url" required maxlength="500" class="form-input" placeholder="https://" />
      </label>
      <label class="grid gap-1 text-sm font-medium text-slate-700">
        {{ t('noticeSources.note') }}
        <input v-model.trim="form.note" type="text" maxlength="255" class="form-input" />
      </label>
      <div class="flex gap-2">
        <button type="submit" class="btn btn-primary" :disabled="saving || !form.canal || !form.url">{{ t('noticeSources.save') }}</button>
        <button type="button" class="btn btn-secondary" @click="form = null">{{ t('noticeSources.cancel') }}</button>
      </div>
    </form>

    <div class="flex flex-wrap items-center gap-3">
      <input v-model="query" type="search" class="form-input sm:w-64" maxlength="100"
        :placeholder="t('noticeSources.search')" :aria-label="t('noticeSources.search')" />
      <label class="flex items-center gap-2 text-sm text-slate-700">
        <input v-model="onlyPending" type="checkbox" />
        {{ t('noticeSources.onlyPending') }}
      </label>
      <RouterLink to="/admin/ai-spotreba" class="text-sm text-blue-700 hover:underline sm:ml-auto">{{ t('noticeSources.allUsage') }}</RouterLink>
    </div>

    <p class="text-sm text-slate-600">{{ t('noticeSources.total', totals) }}</p>

    <div class="panel-card overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-slate-200 text-left text-xs uppercase text-slate-500">
            <th class="pb-2 pr-4">{{ t('noticeSources.colOrg') }}</th>
            <th class="pb-2 pr-4">{{ t('noticeSources.colState') }}</th>
            <th class="pb-2 pr-4">{{ t('noticeSources.colUsage') }}</th>
            <th class="pb-2"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="source in visible" :key="source.id" class="border-b border-slate-100 align-top last:border-0">
            <td class="py-3 pr-4">
              <RouterLink :to="`/admin/canals/${source.canal.id}`" class="font-semibold text-slate-900 hover:underline">{{ source.canal.name }}</RouterLink>
              <a :href="source.url" target="_blank" rel="noopener" class="block max-w-md truncate text-blue-700 hover:underline" :title="source.url">{{ source.url }}</a>
              <p v-if="source.note" class="max-w-md text-xs text-slate-500">{{ source.note }}</p>
            </td>
            <td class="py-3 pr-4 text-slate-600">
              <span v-if="!source.approvedAt" class="mb-1 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">{{ t('noticeSources.awaitingApproval') }}</span>
              <RouterLink :to="`/organizatori/${source.canal.id}`" class="block hover:underline">{{ t('noticeSources.published', { n: source.upcomingNotices }) }}</RouterLink>
              <span class="block text-xs">{{ source.loadedAt ? t('noticeSources.loadedAt', { date: formatDate(source.loadedAt) }) : t('noticeSources.never') }}</span>
              <span class="block text-xs">{{ source.estimatedIntervalDays ? t('noticeSources.changeEvery', { n: source.estimatedIntervalDays }) : t('noticeSources.changeUnknown') }}</span>
              <span v-if="source.lastChangedAt" class="block text-xs">{{ t('noticeSources.changedAt', { date: formatDate(source.lastChangedAt) }) }}</span>
              <a v-if="source.newDocumentUrl && source.newDocumentAt" :href="source.newDocumentUrl" target="_blank" rel="noopener noreferrer" class="block text-xs text-blue-700 hover:underline">{{ t('noticeSources.newDocument', { date: formatDate(source.newDocumentAt) }) }}</a>
              <span v-if="source.lastError" class="block max-w-xs text-xs text-red-600">{{ source.lastError }}</span>
            </td>
            <td class="whitespace-nowrap py-3 pr-4 tabular-nums text-slate-600">
              {{ source.usage.calls
                ? t('noticeSources.usage', { calls: source.usage.calls, tokens: number(source.usage.tokens), cost: usd(source.usage.costUsd) })
                : t('noticeSources.noUsage') }}
            </td>
            <td class="py-3">
              <div class="flex flex-wrap justify-end gap-2">
                <button v-if="!source.approvedAt" type="button" class="btn btn-primary btn-sm"
                  :disabled="approvingId === source.id" @click="approve(source)">
                  {{ t('noticeSources.approve') }}
                </button>
                <RouterLink v-if="source.pending" :to="reviewLink(source)" class="btn btn-primary btn-sm">{{ t('noticeSources.review', { n: source.pending }) }}</RouterLink>
                <button type="button" class="btn btn-secondary btn-sm"
                  :disabled="loadingId === source.id || queue.includes(source.id)" @click="load(source)">
                  {{ loadingId === source.id ? t('noticeSources.loadingOne') : queue.includes(source.id) ? t('noticeSources.queued') : t('noticeSources.load') }}
                </button>
                <button type="button" class="btn btn-secondary btn-sm" @click="openForm(source)">{{ t('noticeSources.edit') }}</button>
                <button type="button" class="btn btn-secondary btn-sm" :disabled="loadingId === source.id" @click="remove(source)">{{ t('noticeSources.remove') }}</button>
              </div>
            </td>
          </tr>
          <tr v-if="!visible.length">
            <td colspan="4" class="py-4 text-slate-500">{{ t('noticeSources.empty') }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { indexCanals } from '@/api/canals'
import {
  approveNoticeSource, createNoticeSource, deleteNoticeSource, listNoticeSources, loadNoticeSource, updateNoticeSource,
  type NoticeSource,
} from '@/api/noticeSources'
import { useToast } from '@/composables/useToast'
import { localeTag, useI18n } from '@/i18n'

type Form = { id: number | null; canal: { id: number; name: string } | null; url: string; note: string }

const { t } = useI18n()
const route = useRoute()
const toast = useToast()

const sources = ref<NoticeSource[]>([])
const query = ref('')
const onlyPending = ref(route.query.pending === '1')
const form = ref<Form | null>(null)
const saving = ref(false)
const approvingId = ref<number | null>(null)
const loadingId = ref<number | null>(null)
const queue = ref<number[]>([])
const canalQuery = ref('')
const canalOptions = ref<{ id: number; name: string }[]>([])
let searchTimer: ReturnType<typeof setTimeout> | undefined

const fold = (value: string) => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase()

const visible = computed(() => sources.value.filter(source =>
  (!onlyPending.value || !source.approvedAt || source.pending > 0)
  && fold(`${source.canal.name} ${source.url}`).includes(fold(query.value.trim()))))

const totals = computed(() => ({
  count: new Set(sources.value.map(s => s.canal.id)).size,
  pending: sources.value.filter(s => !s.approvedAt).length,
  cost: usd(sources.value.reduce((sum, s) => sum + s.usage.costUsd, 0)),
}))

const reviewLink = (source: NoticeSource) => ({ path: `/admin/canals/${source.canal.id}/bulletin`, query: { source: String(source.id) } })
const number = (value: number) => value.toLocaleString(localeTag())
const formatDate = (value: string) => new Date(value).toLocaleString(localeTag(), { day: 'numeric', month: 'numeric', hour: '2-digit', minute: '2-digit' })

function usd(value: number): string {
  return `$${value.toLocaleString(localeTag(), { minimumFractionDigits: 2, maximumFractionDigits: 4 })}`
}

function message(e: unknown): string {
  const err = e as { response?: { data?: { message?: string } } }

  return err.response?.data?.message ?? t('noticeSources.failed')
}

async function refresh() {
  try {
    sources.value = await listNoticeSources()
  } catch (e) {
    toast.error(message(e))
  }
}

function openForm(source?: NoticeSource) {
  canalQuery.value = ''
  canalOptions.value = []
  form.value = source
    ? { id: source.id, canal: source.canal, url: source.url, note: source.note ?? '' }
    : { id: null, canal: null, url: '', note: '' }
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function onCanalSearch() {
  clearTimeout(searchTimer)
  const search = canalQuery.value.trim()
  searchTimer = setTimeout(async () => {
    if (search.length < 2) {
      canalOptions.value = []
      return
    }
    try {
      const page = await indexCanals('admin', { search, per_page: 10 })
      if (search === canalQuery.value.trim()) canalOptions.value = page.data
    } catch (e) {
      toast.error(message(e))
    }
  }, 300)
}

async function save() {
  const value = form.value
  if (!value?.canal) return
  saving.value = true

  try {
    if (value.id) await updateNoticeSource(value.id, value.url, value.note)
    else await createNoticeSource(value.canal.id, value.url, value.note)
    form.value = null
    await refresh()
  } catch (e) {
    toast.error(message(e))
  } finally {
    saving.value = false
  }
}

async function approve(source: NoticeSource) {
  approvingId.value = source.id

  try {
    await approveNoticeSource(source.id)
    toast.success(t('noticeSources.approvedToast', { name: source.canal.name }))
    await refresh()
  } catch (e) {
    toast.error(message(e))
  } finally {
    approvingId.value = null
  }
}

async function remove(source: NoticeSource) {
  if (!window.confirm(t('noticeSources.removeConfirm', { name: source.canal.name }))) return

  try {
    await deleteNoticeSource(source.id)
    await refresh()
  } catch (e) {
    toast.error(message(e))
  }
}

async function load(source: NoticeSource) {
  if (loadingId.value === source.id || queue.value.includes(source.id)) return
  queue.value.push(source.id)
  if (loadingId.value !== null) return

  while (queue.value.length) {
    const id = queue.value.shift()!
    loadingId.value = id

    try {
      const found = await loadNoticeSource(id)
      toast.success(found ? t('noticeSources.found', { n: found }) : t('noticeSources.nothing'))
    } catch (e) {
      toast.error(message(e))
    } finally {
      loadingId.value = null
      await refresh()
    }
  }
}

onMounted(refresh)
</script>
