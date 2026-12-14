<template>
  <div class="grid gap-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="text-2xl font-semibold text-slate-900">{{ t('noticeSources.title') }}</h1>
        <p class="max-w-3xl text-sm text-slate-600">{{ t('noticeSources.intro') }}</p>
      </div>
      <button v-if="activeTab === 'sources'" type="button" class="btn btn-primary" @click="openForm()">{{ t('noticeSources.add') }}</button>
    </div>

    <!-- Záložky -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        type="button"
        class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
        :class="activeTab === tab.key ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
        @click="switchTab(tab.key)"
      >
        {{ tab.label }}
      </button>
    </div>

    <!-- ZDROJE -->
    <template v-if="activeTab === 'sources'">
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

      <div class="flex flex-wrap items-center gap-2">
        <input v-model="query" type="search" class="form-input sm:w-64" maxlength="100"
          :placeholder="t('noticeSources.search')" :aria-label="t('noticeSources.search')" />
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="filter in sourceFilters"
            :key="filter.key"
            type="button"
            class="rounded-full px-3 py-1 text-xs font-medium transition"
            :class="stateFilter === filter.key ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
            @click="stateFilter = filter.key"
          >
            {{ filter.label }}
          </button>
        </div>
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
                <span v-if="source.pausedAt" class="mb-1 inline-block rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-700">{{ t('noticeSources.paused') }}</span>
                <span v-else-if="!source.approvedAt" class="mb-1 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">{{ t('noticeSources.awaitingApproval') }}</span>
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
                    :disabled="approvingId === source.id || pausingId === source.id" @click="approve(source)">
                    {{ t('noticeSources.approve') }}
                  </button>
                  <button v-if="!source.approvedAt && !source.pausedAt" type="button" class="btn btn-secondary btn-sm"
                    :disabled="pausingId === source.id || approvingId === source.id" @click="pause(source)">
                    {{ t('noticeSources.pause') }}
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
    </template>

    <!-- POSÚDENÉ WEBY -->
    <template v-else-if="activeTab === 'assessments'">
      <p class="text-sm text-slate-600">{{ t('noticeSources.assessmentsIntro') }}</p>

      <div class="flex flex-wrap items-center gap-2">
        <input v-model="assessmentSearch" type="search" class="form-input sm:w-64" maxlength="100"
          :placeholder="t('noticeSources.search')" @input="onAssessmentSearch" />
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="item in verdictFilters"
            :key="item.key"
            type="button"
            class="rounded-full px-3 py-1 text-xs font-medium transition"
            :class="assessmentVerdict === item.key ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
            @click="setVerdictFilter(item.key)"
          >
            {{ item.label }}
          </button>
        </div>
      </div>

      <p class="text-sm text-slate-600">{{ t('noticeSources.assessmentsTotal', { total: assessmentCounts.total }) }}</p>

      <div class="panel-card overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs uppercase text-slate-500">
              <th class="pb-2 pr-4">{{ t('noticeSources.colOrg') }}</th>
              <th class="pb-2 pr-4">{{ t('noticeSources.colVerdict') }}</th>
              <th class="pb-2">{{ t('noticeSources.colAssessed') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in assessments" :key="row.id" class="border-b border-slate-100 align-top last:border-0">
              <td class="py-3 pr-4">
                <RouterLink :to="`/admin/canals/${row.canal.id}`" class="font-semibold text-slate-900 hover:underline">{{ row.canal.name }}</RouterLink>
                <a :href="row.website" target="_blank" rel="noopener" class="block max-w-md truncate text-blue-700 hover:underline" :title="row.website">{{ row.website }}</a>
                <a v-if="row.sourceUrl && row.sourceUrl !== row.website" :href="row.sourceUrl" target="_blank" rel="noopener" class="block max-w-md truncate text-xs text-slate-500 hover:underline" :title="row.sourceUrl">{{ row.sourceUrl }}</a>
              </td>
              <td class="py-3 pr-4">
                <span class="inline-block rounded-full px-2 py-0.5 text-xs font-medium" :class="verdictBadgeClass(row.verdict)">
                  {{ verdictLabel(row.verdict) }}
                </span>
                <span v-if="row.hasSource" class="ml-1 inline-block rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-800">{{ t('noticeSources.inSources') }}</span>
                <p v-if="row.reason" class="mt-1 max-w-md text-xs text-slate-600">{{ row.reason }}</p>
              </td>
              <td class="whitespace-nowrap py-3 text-xs text-slate-600">
                <span v-if="row.assessedAt" class="block">{{ formatDate(row.assessedAt) }}</span>
                <span v-if="row.nextReviewAt" class="block text-slate-400">{{ t('noticeSources.nextReview', { date: formatDate(row.nextReviewAt) }) }}</span>
              </td>
            </tr>
            <tr v-if="!assessments.length">
              <td colspan="3" class="py-4 text-slate-500">{{ t('noticeSources.empty') }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="assessmentMeta.last_page > 1" class="flex items-center justify-between text-sm text-slate-600">
        <span>{{ t('noticeSources.pageInfo', { page: assessmentMeta.current_page, last: assessmentMeta.last_page }) }}</span>
        <div class="flex gap-2">
          <button type="button" class="btn btn-secondary btn-sm" :disabled="assessmentMeta.current_page <= 1" @click="loadAssessments(assessmentMeta.current_page - 1)">{{ t('noticeSources.prevPage') }}</button>
          <button type="button" class="btn btn-secondary btn-sm" :disabled="assessmentMeta.current_page >= assessmentMeta.last_page" @click="loadAssessments(assessmentMeta.current_page + 1)">{{ t('noticeSources.nextPage') }}</button>
        </div>
      </div>
    </template>

    <!-- POSLEDNÉ UDALOSTI -->
    <template v-else>
      <p class="text-sm text-slate-600">{{ t('noticeSources.noticesIntro') }}</p>

      <div class="flex flex-wrap items-center gap-3">
        <input v-model="noticeSearch" type="search" class="form-input sm:w-64" maxlength="100"
          :placeholder="t('noticeSources.search')" @input="onNoticeSearch" />
        <span class="text-sm text-slate-600">{{ t('noticeSources.noticesTotal', { total: noticeMeta.total }) }}</span>
      </div>

      <div class="panel-card overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs uppercase text-slate-500">
              <th class="pb-2 pr-4">{{ t('noticeSources.colEvent') }}</th>
              <th class="pb-2 pr-4">{{ t('noticeSources.colWhen') }}</th>
              <th class="pb-2 pr-4">{{ t('noticeSources.colUploaded') }}</th>
              <th class="pb-2"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in uploadedNotices" :key="item.id" class="border-b border-slate-100 align-top last:border-0">
              <td class="py-3 pr-4">
                <RouterLink :to="`/admin/events/${item.id}`" class="font-semibold text-slate-900 hover:underline">{{ item.name }}</RouterLink>
                <div class="text-xs text-slate-600">
                  <RouterLink :to="`/admin/canals/${item.canal.id}`" class="hover:underline">{{ item.canal.name }}</RouterLink>
                  <span v-if="item.place"> · {{ item.place }}</span>
                </div>
                <a v-if="item.sourceUrl" :href="item.sourceUrl" target="_blank" rel="noopener" class="block max-w-md truncate text-xs text-blue-700 hover:underline" :title="item.sourceUrl">{{ item.sourceLabel || item.sourceUrl }}</a>
              </td>
              <td class="whitespace-nowrap py-3 pr-4 text-xs text-slate-600">
                {{ item.startAt ? formatDate(item.startAt) : '—' }}
              </td>
              <td class="whitespace-nowrap py-3 pr-4 text-xs text-slate-600">
                {{ (item.publishedAt || item.createdAt) ? formatDate((item.publishedAt || item.createdAt)!) : '—' }}
              </td>
              <td class="py-3">
                <div class="flex flex-wrap justify-end gap-2">
                  <RouterLink :to="`/admin/events/${item.id}/edit`" class="btn btn-secondary btn-sm">{{ t('noticeSources.edit') }}</RouterLink>
                  <button type="button" class="btn btn-secondary btn-sm" :disabled="deletingEventId === item.id" @click="removeNoticeEvent(item)">{{ t('noticeSources.deleteEvent') }}</button>
                </div>
              </td>
            </tr>
            <tr v-if="!uploadedNotices.length">
              <td colspan="4" class="py-4 text-slate-500">{{ t('noticeSources.empty') }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="noticeMeta.last_page > 1" class="flex items-center justify-between text-sm text-slate-600">
        <span>{{ t('noticeSources.pageInfo', { page: noticeMeta.current_page, last: noticeMeta.last_page }) }}</span>
        <div class="flex gap-2">
          <button type="button" class="btn btn-secondary btn-sm" :disabled="noticeMeta.current_page <= 1" @click="loadNotices(noticeMeta.current_page - 1)">{{ t('noticeSources.prevPage') }}</button>
          <button type="button" class="btn btn-secondary btn-sm" :disabled="noticeMeta.current_page >= noticeMeta.last_page" @click="loadNotices(noticeMeta.current_page + 1)">{{ t('noticeSources.nextPage') }}</button>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { indexCanals } from '@/api/canals'
import { deleteEvent } from '@/api/events'
import {
  approveNoticeSource, createNoticeSource, deleteNoticeSource, listNoticeSourceAssessments,
  listNoticeSources, listUploadedNotices, loadNoticeSource, pauseNoticeSource, updateNoticeSource,
  type AssessmentVerdict, type NoticeSource, type NoticeSourceAssessmentRow, type UploadedNoticeRow,
} from '@/api/noticeSources'
import { useToast } from '@/composables/useToast'
import { localeTag, useI18n } from '@/i18n'

type Form = { id: number | null; canal: { id: number; name: string } | null; url: string; note: string }
type TabKey = 'sources' | 'assessments' | 'notices'
type SourceFilterKey = 'all' | 'pending' | 'paused' | 'approved'

const { t } = useI18n()
const route = useRoute()
const toast = useToast()

const activeTab = ref<TabKey>('sources')
const sources = ref<NoticeSource[]>([])
const query = ref('')
const stateFilter = ref<SourceFilterKey>(route.query.pending === '1' ? 'pending' : 'all')
const form = ref<Form | null>(null)
const saving = ref(false)
const approvingId = ref<number | null>(null)
const pausingId = ref<number | null>(null)
const loadingId = ref<number | null>(null)
const queue = ref<number[]>([])
const canalQuery = ref('')
const canalOptions = ref<{ id: number; name: string }[]>([])
let searchTimer: ReturnType<typeof setTimeout> | undefined

// Posúdené weby
const assessments = ref<NoticeSourceAssessmentRow[]>([])
const assessmentCounts = ref({ total: 0, worthwhile: 0, not_worthwhile: 0, inactive: 0, unreachable: 0 })
const assessmentMeta = ref({ current_page: 1, last_page: 1, total: 0 })
const assessmentVerdict = ref<'' | AssessmentVerdict>('')
const assessmentSearch = ref('')
let assessmentTimer: ReturnType<typeof setTimeout> | undefined

// Posledné udalosti
const uploadedNotices = ref<UploadedNoticeRow[]>([])
const noticeMeta = ref({ current_page: 1, last_page: 1, total: 0 })
const noticeSearch = ref('')
const deletingEventId = ref<number | null>(null)
let noticeTimer: ReturnType<typeof setTimeout> | undefined

const tabs = computed(() => [
  { key: 'sources' as TabKey, label: t('noticeSources.tabSources') },
  { key: 'assessments' as TabKey, label: t('noticeSources.tabAssessments') },
  { key: 'notices' as TabKey, label: t('noticeSources.tabNotices') },
])

const fold = (value: string) => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase()

const isUnreviewedPending = (s: NoticeSource) => (!s.approvedAt && !s.pausedAt) || s.pending > 0

const sourceFilters = computed(() => [
  { key: 'all' as SourceFilterKey, label: t('noticeSources.filterAll') },
  { key: 'pending' as SourceFilterKey, label: t('noticeSources.filterPending', { n: sources.value.filter(isUnreviewedPending).length }) },
  { key: 'paused' as SourceFilterKey, label: t('noticeSources.filterPaused', { n: sources.value.filter(s => Boolean(s.pausedAt)).length }) },
  { key: 'approved' as SourceFilterKey, label: t('noticeSources.filterApproved', { n: sources.value.filter(s => Boolean(s.approvedAt)).length }) },
])

const visible = computed(() => sources.value.filter(source => {
  if (stateFilter.value === 'pending' && !isUnreviewedPending(source)) return false
  if (stateFilter.value === 'paused' && !source.pausedAt) return false
  if (stateFilter.value === 'approved' && !source.approvedAt) return false

  return fold(`${source.canal.name} ${source.url}`).includes(fold(query.value.trim()))
}))

const totals = computed(() => ({
  count: new Set(sources.value.map(s => s.canal.id)).size,
  pending: sources.value.filter(s => !s.approvedAt && !s.pausedAt).length,
  paused: sources.value.filter(s => Boolean(s.pausedAt)).length,
  cost: usd(sources.value.reduce((sum, s) => sum + s.usage.costUsd, 0)),
}))

const verdictFilters = computed(() => [
  { key: '' as const, label: t('noticeSources.verdictAll') },
  { key: 'worthwhile' as const, label: t('noticeSources.verdictWorthwhile', { n: assessmentCounts.value.worthwhile }) },
  { key: 'not_worthwhile' as const, label: t('noticeSources.verdictNotWorthwhile', { n: assessmentCounts.value.not_worthwhile }) },
  { key: 'inactive' as const, label: t('noticeSources.verdictInactive', { n: assessmentCounts.value.inactive }) },
  { key: 'unreachable' as const, label: t('noticeSources.verdictUnreachable', { n: assessmentCounts.value.unreachable }) },
])

const reviewLink = (source: NoticeSource) => ({ path: `/admin/canals/${source.canal.id}/bulletin`, query: { source: String(source.id) } })
const number = (value: number) => value.toLocaleString(localeTag())
const formatDate = (value: string) => new Date(value).toLocaleString(localeTag(), { day: 'numeric', month: 'numeric', hour: '2-digit', minute: '2-digit' })

function usd(value: number): string {
  return `$${value.toLocaleString(localeTag(), { minimumFractionDigits: 2, maximumFractionDigits: 4 })}`
}

function verdictLabel(verdict: AssessmentVerdict): string {
  if (verdict === 'worthwhile') return t('noticeSources.verdictWorthwhile', { n: assessmentCounts.value.worthwhile }).replace(/\s*\(\d+\)$/, '')
  if (verdict === 'not_worthwhile') return t('noticeSources.verdictNotWorthwhile', { n: assessmentCounts.value.not_worthwhile }).replace(/\s*\(\d+\)$/, '')
  if (verdict === 'inactive') return t('noticeSources.verdictInactive', { n: assessmentCounts.value.inactive }).replace(/\s*\(\d+\)$/, '')

  return t('noticeSources.verdictUnreachable', { n: assessmentCounts.value.unreachable }).replace(/\s*\(\d+\)$/, '')
}

function verdictBadgeClass(verdict: AssessmentVerdict): string {
  if (verdict === 'worthwhile') return 'bg-emerald-100 text-emerald-800'
  if (verdict === 'not_worthwhile') return 'bg-slate-200 text-slate-700'
  if (verdict === 'inactive') return 'bg-amber-100 text-amber-900'

  return 'bg-red-100 text-red-800'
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

async function loadAssessments(page = 1) {
  try {
    const res = await listNoticeSourceAssessments({
      verdict: assessmentVerdict.value || undefined,
      search: assessmentSearch.value.trim() || undefined,
      page,
    })
    assessments.value = res.data
    assessmentCounts.value = res.counts
    assessmentMeta.value = res.meta
  } catch (e) {
    toast.error(message(e))
  }
}

async function loadNotices(page = 1) {
  try {
    const res = await listUploadedNotices({
      search: noticeSearch.value.trim() || undefined,
      page,
    })
    uploadedNotices.value = res.data
    noticeMeta.value = res.meta
  } catch (e) {
    toast.error(message(e))
  }
}

function switchTab(tab: TabKey) {
  activeTab.value = tab
  if (tab === 'assessments' && !assessments.value.length) void loadAssessments(1)
  if (tab === 'notices' && !uploadedNotices.value.length) void loadNotices(1)
}

function setVerdictFilter(verdict: '' | AssessmentVerdict) {
  assessmentVerdict.value = verdict
  void loadAssessments(1)
}

function onAssessmentSearch() {
  clearTimeout(assessmentTimer)
  assessmentTimer = setTimeout(() => void loadAssessments(1), 300)
}

function onNoticeSearch() {
  clearTimeout(noticeTimer)
  noticeTimer = setTimeout(() => void loadNotices(1), 300)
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

async function pause(source: NoticeSource) {
  pausingId.value = source.id

  try {
    await pauseNoticeSource(source.id)
    toast.success(t('noticeSources.pausedToast', { name: source.canal.name }))
    await refresh()
  } catch (e) {
    toast.error(message(e))
  } finally {
    pausingId.value = null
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

async function removeNoticeEvent(item: UploadedNoticeRow) {
  if (!window.confirm(t('noticeSources.deleteEventConfirm', { name: item.name }))) return
  deletingEventId.value = item.id

  try {
    await deleteEvent(item.id, 'admin')
    toast.success(t('noticeSources.eventDeletedToast', { name: item.name }))
    await loadNotices(noticeMeta.value.current_page)
  } catch (e) {
    toast.error(message(e))
  } finally {
    deletingEventId.value = null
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
