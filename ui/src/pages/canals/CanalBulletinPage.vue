<template>
  <div class="mx-auto my-5 w-full max-w-[900px] px-4">
    <ActionButton :to="draftId ? '/admin/zdroje-oznamov' : `${prefix}/canals/${canalId}`" :label="t('common.back')" />
    <h1 class="mt-4 text-2xl font-bold text-slate-900">{{ t('canals.bulletin.title') }}</h1>
    <p v-if="canalName" class="text-sm font-medium text-teal-700">{{ canalName }}</p>

    <p v-if="error" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">{{ error }}</p>

    <!-- Hotovo -->
    <div v-if="result" class="show-card mt-4 space-y-3">
      <p class="font-semibold text-emerald-700">{{ t('canals.bulletin.published', result) }}</p>
      <RouterLink :to="`/organizatori/${canalId}`" class="block text-blue-700">{{ t('canals.bulletin.showPublic') }}</RouterLink>
      <RouterLink v-if="draftId" to="/admin/zdroje-oznamov" class="action-btn inline-block">{{ t('noticeSources.backToList') }}</RouterLink>
      <button v-else type="button" class="action-btn" @click="reset">{{ t('canals.bulletin.another') }}</button>
    </div>

    <!-- 1. Nahratie -->
    <form v-else-if="!items" class="show-card mt-4 space-y-4" @submit.prevent="analyze">
      <p class="text-sm text-slate-600">{{ t('canals.bulletin.lead') }}</p>
      <div class="flex flex-wrap gap-2" role="radiogroup" :aria-label="t('canals.bulletin.mode')">
        <button v-for="m in MODES" :key="m" type="button" role="radio" :aria-checked="mode === m"
          class="rounded-full border px-3 py-1.5 text-sm font-medium"
          :class="mode === m ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50'"
          :disabled="busy" @click="mode = m; error = null">
          {{ t(`canals.bulletin.modes.${m}` as MessageKey) }}
        </button>
      </div>

      <label v-if="mode === 'file'" class="block text-sm font-medium text-slate-700">
        {{ t('canals.bulletin.file') }}
        <input type="file" accept=".pdf,.docx,.txt" required class="form-input mt-1 w-full" @change="onFile" />
      </label>
      <label v-else-if="mode === 'url'" class="block text-sm font-medium text-slate-700">
        {{ t('canals.bulletin.pageUrl') }}
        <input v-model.trim="pageUrl" type="url" required maxlength="500" class="form-input mt-1 w-full" placeholder="https://" />
        <span class="mt-1 block text-xs font-normal text-slate-500">{{ t('canals.bulletin.pageUrlHint') }}</span>
      </label>
      <label v-else class="block text-sm font-medium text-slate-700">
        {{ t('canals.bulletin.text') }}
        <textarea v-model="text" rows="10" required minlength="20" maxlength="100000" class="form-input mt-1 w-full text-sm" />
      </label>
      <label v-if="mode !== 'url'" class="block text-sm font-medium text-slate-700">
        {{ t('canals.bulletin.sourceUrl') }}
        <input v-model.trim="sourceUrl" type="url" class="form-input mt-1 w-full" placeholder="https://" />
        <span class="mt-1 block text-xs font-normal text-slate-500">{{ t('canals.bulletin.sourceUrlHint') }}</span>
      </label>
      <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60" :disabled="busy || !ready">
        {{ busy ? t('canals.bulletin.analyzing') : t('canals.bulletin.analyze') }}
      </button>
    </form>

    <p v-else-if="!items.length" class="show-card mt-4 text-sm text-slate-600">
      {{ t('canals.bulletin.empty') }}
      <button type="button" class="action-btn ml-2" @click="reset">{{ t('canals.bulletin.another') }}</button>
    </p>

    <!-- 2. Schválenie -->
    <form v-else class="mt-4" @submit.prevent="publish">
      <p v-if="mode === 'url'" class="mb-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">{{ t('canals.bulletin.checkWeb') }}</p>

      <div class="mb-3 flex flex-wrap items-center gap-2">
        <p class="text-sm font-semibold text-slate-800">{{ t('canals.bulletin.found', { n: items.length }) }}</p>
        <button type="button" class="action-btn ml-auto" @click="selectAll(true)">{{ t('canals.bulletin.selectAll') }}</button>
        <button type="button" class="action-btn" @click="selectAll(false)">{{ t('canals.bulletin.selectNone') }}</button>
      </div>

      <label class="mb-3 block text-sm font-medium text-slate-700">
        {{ t('canals.bulletin.sourceLabel') }}
        <input v-model.trim="sourceLabel" class="form-input mt-1 w-full" maxlength="190" />
      </label>

      <ul class="space-y-2">
        <li v-for="item in items" :key="item.key" class="rounded-xl border bg-white p-3"
          :class="item.selected ? 'border-slate-300' : 'border-slate-200 opacity-60'">
          <div class="flex items-start gap-3">
            <input v-model="item.selected" type="checkbox" class="mt-2.5 h-4 w-4 shrink-0" :aria-label="item.name" />
            <div class="min-w-0 flex-1 space-y-2">
              <div class="flex flex-wrap items-center gap-2">
                <input v-model="item.date" type="date" required class="form-input w-auto" :aria-label="t('canals.bulletin.date')" />
                <input v-model="item.time" type="time" class="form-input w-auto" :aria-label="t('canals.bulletin.time')" />
                <span class="text-xs font-semibold uppercase text-slate-500">{{ item.date ? dayName(`${item.date}T12:00:00`) : '' }}</span>
                <span v-for="w in item.warnings" :key="w" class="rounded-full px-2 py-0.5 text-xs font-medium"
                  :class="w === 'weekday_mismatch' || w === 'past' || w === 'known_event' ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600'">
                  {{ warningLabel(w) }}
                </span>
              </div>
              <input v-model.trim="item.name" required maxlength="250" class="form-input w-full font-semibold" :aria-label="t('canals.bulletin.name')" />
              <textarea v-model="item.note" rows="2" maxlength="1000" class="form-input w-full text-sm" :placeholder="t('canals.bulletin.note')" :aria-label="t('canals.bulletin.note')" />
              <div class="flex flex-wrap items-center gap-2">
                <select v-model="item.category" class="form-input w-auto text-sm" :aria-label="t('canals.bulletin.category')">
                  <option v-for="c in CATEGORIES" :key="c" :value="c">{{ categoryLabel(c) }}</option>
                </select>
                <input v-model="item.place" maxlength="200" class="form-input min-w-0 flex-1 text-sm" :placeholder="t('canals.bulletin.place')" :aria-label="t('canals.bulletin.place')" />
                <label v-if="item.endDate" class="flex items-center gap-1 text-xs text-slate-600">
                  {{ t('canals.bulletin.endDate') }}
                  <input v-model="item.endDate" type="date" :min="item.date" class="form-input w-auto" />
                </label>
                <select v-model="item.rsvp" class="form-input w-auto text-sm" :aria-label="t('canals.bulletin.rsvpLabel')">
                  <option v-for="mode in RSVP_MODES" :key="mode" :value="mode">{{ t(`canals.bulletin.rsvp.${mode}` as MessageKey) }}</option>
                </select>
              </div>
              <div class="flex flex-wrap items-center gap-3">
                <input v-model.trim="item.streamUrl" type="url" maxlength="500" class="form-input min-w-0 flex-1 text-sm" :placeholder="t('canals.bulletin.streamUrl')" :aria-label="t('canals.bulletin.streamUrl')" />
                <input v-model.trim="item.recordingUrl" type="url" maxlength="500" class="form-input min-w-0 flex-1 text-sm" :placeholder="t('canals.bulletin.recordingUrl')" :aria-label="t('canals.bulletin.recordingUrl')" />
                <label class="inline-flex shrink-0 items-center gap-1.5 text-xs text-slate-700">
                  <input v-model="item.enableQuestions" type="checkbox" class="h-4 w-4" />
                  {{ t('canals.bulletin.enableQuestions') }}
                </label>
                <label class="inline-flex shrink-0 items-center gap-1.5 text-xs text-slate-700">
                  <input v-model="item.requireAttendance" type="checkbox" class="h-4 w-4" />
                  {{ t('canals.bulletin.requireAttendance') }}
                </label>
              </div>
            </div>
          </div>
        </li>
      </ul>

      <!-- Lišta ostáva na očiach aj pri dlhom liste. -->
      <div class="sticky bottom-0 mt-3 flex gap-2 border-t border-slate-200 bg-white/95 py-3">
        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60" :disabled="busy || !selected.length">
          {{ busy ? t('canals.bulletin.publishing') : t('canals.bulletin.publish', { n: selected.length }) }}
        </button>
        <button type="button" class="action-btn" :disabled="busy" @click="reset">{{ t('common.back') }}</button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { analyzeBulletin, publishBulletin, type BulletinInput, type BulletinItem } from '@/api/bulletin'
import { showCanal } from '@/api/canals'
import { getNoticeDraft } from '@/api/noticeSources'
import ActionButton from '@/components/ActionButton.vue'
import { useI18n, type MessageKey } from '@/i18n'
import { dayName } from '@/utils/dateFormat'

type Row = BulletinItem & { key: number; selected: boolean }

const RSVP_MODES = ['attend', 'interest', 'none'] as const

const CATEGORIES = ['service', 'prayer', 'kids', 'youth', 'women', 'seniors', 'other']

const MODES = ['file', 'url', 'text'] as const

const props = defineProps<{ scope?: 'dashboard' | 'admin' }>()
const route = useRoute()
const { t } = useI18n()
const scope = props.scope ?? 'dashboard'
const prefix = `/${scope}`
const canalId = Number(route.params.id)
/** Schvaľovanie návrhu zo zoznamu zdrojov (/admin/zdroje-oznamov). */
const draftId = scope === 'admin' ? Number(route.query.source) || undefined : undefined

const canalName = ref('')
const mode = ref<(typeof MODES)[number]>('file')
const file = ref<File | null>(null)
const pageUrl = ref('')
const text = ref('')
const sourceUrl = ref('')
const sourceLabel = ref('')
const items = ref<Row[] | null>(null)
const result = ref<{ created: number; updated: number } | null>(null)
const busy = ref(false)
const error = ref<string | null>(null)

const selected = computed(() => items.value?.filter(i => i.selected) ?? [])
const input = computed<BulletinInput | null>(() => {
  if (mode.value === 'file') return file.value ? { file: file.value } : null
  if (mode.value === 'url') return pageUrl.value ? { url: pageUrl.value } : null

  return text.value.trim().length >= 20 ? { text: text.value } : null
})
const ready = computed(() => input.value !== null)

const categoryLabel = (key: string) => t(`public.program.categories.${key}` as MessageKey)
const warningLabel = (key: string) => t(`canals.bulletin.warnings.${key}` as MessageKey)

function onFile(event: Event) {
  file.value = (event.target as HTMLInputElement).files?.[0] ?? null
}

function selectAll(value: boolean) {
  items.value?.forEach(i => { i.selected = value })
}

function reset() {
  items.value = null
  result.value = null
  file.value = null
  pageUrl.value = ''
  text.value = ''
  sourceUrl.value = ''
  error.value = null
}

function message(e: unknown): string {
  const err = e as { response?: { data?: { message?: string } } }

  return err.response?.data?.message ?? t('canals.bulletin.failed')
}

/** Minulé, sporné a už existujúce termíny nech človek zaškrtne vedome. */
function rows(list: BulletinItem[]): Row[] {
  return list.map((item, key) => ({
    ...item,
    key,
    selected: !item.warnings.some(w => w === 'past' || w === 'weekday_mismatch' || w === 'known_event'),
  }))
}

async function analyze() {
  const source = input.value
  if (!source) return
  busy.value = true
  error.value = null

  try {
    const parsed = await analyzeBulletin(scope, canalId, source)
    // Pri stránke je zdrojom rovno ona.
    if ('url' in source) sourceUrl.value = source.url
    sourceLabel.value = parsed.title
      ?? ('file' in source ? source.file.name : 'url' in source ? new URL(source.url).hostname : '')
    items.value = rows(parsed.items)
  } catch (e) {
    error.value = message(e)
  } finally {
    busy.value = false
  }
}

async function loadDraft(id: number) {
  mode.value = 'url'
  busy.value = true

  try {
    const draft = await getNoticeDraft(id)
    sourceUrl.value = draft.url
    pageUrl.value = draft.url
    sourceLabel.value = draft.title ?? new URL(draft.url).hostname
    items.value = rows(draft.items)
  } catch (e) {
    error.value = message(e)
  } finally {
    busy.value = false
  }
}

async function publish() {
  busy.value = true
  error.value = null

  try {
    result.value = await publishBulletin(scope, canalId, selected.value, { label: sourceLabel.value, url: sourceUrl.value, noticeSourceId: draftId })
  } catch (e) {
    error.value = message(e)
  } finally {
    busy.value = false
  }
}

onMounted(() => {
  if (draftId) loadDraft(draftId)
  showCanal(scope, canalId).then((canal) => { canalName.value = canal.name }).catch(() => {})
})
</script>
