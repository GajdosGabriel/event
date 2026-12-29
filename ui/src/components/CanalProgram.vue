<template>
  <!-- Zborový program: riadok = čas, názov a jedna veta. Bez obrázkov, mapy
       a miesta — prichádzajú domáci, ktorí vedia, kam idú. -->
  <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="text-base font-semibold text-slate-800">{{ t('public.program.title') }}</h2>
      <div v-if="canalId && canalName" class="flex flex-wrap items-center gap-1.5">
        <a
          :href="webcalUrl"
          class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 no-underline transition hover:border-slate-300 hover:bg-slate-100"
          title="Odoberať živý kalendár v Google / Apple kalendári"
        >
          📅 Kalendár
        </a>
        <button
          type="button"
          class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100"
          @click="printBoard"
        >
          🖨️ Vytlačiť A4
        </button>
      </div>
    </div>

    <div v-if="liveItems.length" class="mt-3 space-y-2">
      <div
        v-for="item in liveItems"
        :key="`live-${item.id}`"
        class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3"
      >
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="min-w-0 flex-1">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide text-emerald-700">
              <span class="relative flex h-2 w-2 shrink-0">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75" />
                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
              </span>
              {{ t('public.program.liveNow') }}
            </span>
            <p class="mt-0.5 truncate text-sm font-semibold text-slate-900">{{ item.name }}</p>
            <p v-if="item.place || !isAllDay(item.startAt, item.endAt)" class="text-xs text-slate-600">
              <span v-if="!isAllDay(item.startAt, item.endAt)" class="tabular-nums">{{ fmtTime(item.startAt) }}</span>
              <span v-if="item.place && !isAllDay(item.startAt, item.endAt)"> · </span>
              <span v-if="item.place">{{ item.place }}</span>
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <a
              v-if="resolvedStreamUrl(item)"
              :href="resolvedStreamUrl(item)!"
              target="_blank"
              rel="noopener"
              class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white no-underline hover:bg-emerald-700"
            >{{ t('public.program.joinStream') }} →</a>
            <button
              v-else-if="item.requireAttendance && item.hasStream"
              type="button"
              class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
              :disabled="sending"
              @click="onAttend(item.id)"
            >{{ t('public.program.unlockStream') }}</button>
            <RouterLink
              v-if="item.questionBoard?.isOpen"
              :to="`/q/${item.questionBoard.token}`"
              class="inline-flex items-center gap-1 rounded-full border border-emerald-600 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 no-underline hover:bg-emerald-50"
            >{{ t('public.program.askQuestion') }}<span v-if="item.questionBoard.questionsCount"> ({{ item.questionBoard.questionsCount }})</span></RouterLink>
          </div>
        </div>
      </div>
    </div>

    <div v-if="categories.length > 1" class="mt-3 flex flex-wrap gap-1.5">
      <button
        v-for="key in ['', ...categories]"
        :key="key"
        type="button"
        class="rounded-full px-3 py-1 text-xs font-semibold transition"
        :class="filter === key ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
        :aria-pressed="filter === key"
        @click="filter = key; limit = PAGE"
      >{{ categoryLabel(key) }}</button>
    </div>

    <section v-for="day in days" :key="day.key" class="mt-5">
      <h3 class="border-b border-slate-200 pb-1 text-xs font-bold uppercase tracking-wide text-rose-600">{{ day.label }}</h3>

      <ul class="divide-y divide-slate-100">
        <li v-for="item in day.items" :key="item.id" class="py-2">
          <div class="flex items-start gap-3">
            <button
              type="button"
              class="flex min-w-0 flex-1 items-start gap-3 text-left"
              :aria-expanded="openId === item.id"
              @click="toggle(item.id)"
            >
              <span class="w-11 shrink-0 text-sm font-semibold tabular-nums text-slate-500">{{ isAllDay(item.startAt, item.endAt) ? '–' : fmtTime(item.startAt) }}</span>
              <span class="min-w-0 flex-1">
                <span class="flex flex-wrap items-center gap-1.5">
                  <span class="text-sm font-semibold leading-snug text-slate-900">{{ item.name }}</span>
                  <span v-if="item.isLive" class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-emerald-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                    {{ t('public.program.liveNow') }}
                  </span>
                  <span v-else-if="item.hasStream" class="rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-blue-700">
                    {{ t('public.program.online') }}
                  </span>
                </span>
                <span v-if="item.persons.length" class="block text-xs text-slate-600">
                  {{ item.persons.map(p => p.displayName).join(', ') }}
                </span>
                <span v-if="item.place" class="block text-xs font-medium text-amber-700">{{ item.place }}</span>
                <span v-if="item.note && openId !== item.id" class="block truncate text-xs text-slate-500">{{ item.note }}</span>
              </span>
            </button>

            <div v-if="item.isLive && (resolvedStreamUrl(item) || (item.requireAttendance && item.hasStream) || item.questionBoard?.isOpen)" class="flex shrink-0 items-center gap-1.5">
              <a
                v-if="resolvedStreamUrl(item)"
                :href="resolvedStreamUrl(item)!"
                target="_blank"
                rel="noopener"
                class="rounded-full bg-emerald-600 px-3 py-1 text-xs font-semibold text-white no-underline hover:bg-emerald-700"
              >{{ t('public.program.joinStream') }}</a>
              <button
                v-else-if="item.requireAttendance && item.hasStream"
                type="button"
                class="rounded-full bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                :disabled="sending"
                @click="onAttend(item.id)"
              >{{ t('public.program.unlockStream') }}</button>
              <RouterLink
                v-else-if="item.questionBoard?.isOpen"
                :to="`/q/${item.questionBoard.token}`"
                class="rounded-full border border-emerald-600 bg-white px-3 py-1 text-xs font-semibold text-emerald-700 no-underline hover:bg-emerald-50"
              >{{ t('public.program.askQuestion') }}</RouterLink>
            </div>
            <template v-else-if="item.rsvp !== 'none'">
              <button
                v-if="attending[item.id]"
                type="button"
                class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                :aria-expanded="openId === item.id"
                @click="toggle(item.id)"
              >✓ {{ attendedLabel(item) }}</button>
              <button
                v-else
                type="button"
                class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold disabled:opacity-60"
                :class="item.rsvp === 'interest' ? 'bg-white text-emerald-700 ring-1 ring-inset ring-emerald-600 hover:bg-emerald-50' : 'bg-emerald-600 text-white hover:bg-emerald-700'"
                :disabled="sending"
                :aria-label="`${actionLabel(item)} – ${item.name}`"
                @click="onAttend(item.id)"
              >{{ actionLabel(item) }}</button>
            </template>
          </div>

          <div v-if="openId === item.id" class="mt-2 space-y-2 pl-14">
            <p v-if="item.note" class="text-sm leading-relaxed text-slate-600">{{ item.note }}</p>

            <form v-if="formId === item.id" class="flex flex-wrap items-center gap-2" @submit.prevent="submit(item.id)">
              <input v-model.trim="name" class="form-input w-full sm:w-44" required maxlength="100" autocomplete="name"
                :placeholder="t('public.program.name')" :aria-label="t('public.program.name')" />
              <input v-model.trim="email" type="email" class="form-input w-full sm:w-52" maxlength="190" autocomplete="email"
                :placeholder="t('public.program.emailOptional')" :aria-label="t('public.program.emailOptional')" />
              <!-- Pasca na roboty — človek pole nevidí. -->
              <input v-model="website" type="text" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
              <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60" :disabled="sending">
                {{ t('public.program.confirm') }}
              </button>
              <p class="w-full text-xs text-slate-400">{{ t('public.program.privacy') }}</p>
            </form>

            <div v-if="item.rsvp !== 'none' && attending[item.id]" class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-emerald-700" role="status">
              <span>{{ t(item.rsvp === 'interest' ? 'public.program.interestSaved' : 'public.program.attendSaved') }}</span>
              <button v-if="attending[item.id]?.id" type="button" class="text-xs font-medium text-slate-500 underline hover:text-red-600 disabled:opacity-60" :disabled="sending" @click="cancel(item.id)">
                {{ t('public.program.cancel') }}
              </button>
            </div>

            <p v-if="error" class="text-sm text-red-600" role="alert">{{ error }}</p>

            <div v-if="item.persons.length" class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-600">
              <RouterLink
                v-for="p in item.persons"
                :key="p.id"
                :to="`${PUBLIC_PERSONS}/${p.slug}`"
                class="font-medium text-slate-700 hover:text-blue-600 hover:underline"
              >
                {{ p.displayName }}<span v-if="p.roleLabel" class="font-normal text-slate-400"> ({{ p.roleLabel }})</span>
              </RouterLink>
            </div>

            <div v-if="item.attachments.length" class="space-y-1">
              <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ t('public.program.materials') }}</span>
              <div class="flex flex-wrap gap-2">
                <a
                  v-for="att in item.attachments"
                  :key="att.id"
                  :href="att.url"
                  target="_blank"
                  rel="noopener"
                  class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 no-underline hover:bg-slate-100"
                >
                  📎 {{ att.name }}
                </a>
              </div>
            </div>

            <div class="flex flex-wrap gap-x-4 gap-y-1">
              <a v-if="item.isLive && resolvedStreamUrl(item)" :href="resolvedStreamUrl(item)!" target="_blank" rel="noopener" class="text-xs font-semibold text-emerald-700 hover:underline">{{ t('public.program.joinStream') }} →</a>
              <button v-else-if="item.isLive && item.requireAttendance && item.hasStream" type="button" class="text-xs font-semibold text-emerald-700 hover:underline" @click="onAttend(item.id)">{{ t('public.program.unlockStream') }}</button>
              <RouterLink v-if="item.questionBoard?.isOpen" :to="`/q/${item.questionBoard.token}`" class="text-xs font-semibold text-blue-600 hover:underline">
                {{ t('public.program.askQuestion') }}<span v-if="item.questionBoard.questionsCount"> ({{ item.questionBoard.questionsCount }})</span>
              </RouterLink>
              <RouterLink v-else-if="item.questionBoard && item.questionBoard.questionsCount > 0" :to="`/q/${item.questionBoard.token}`" class="text-xs font-medium text-blue-600 hover:underline">
                {{ t('public.program.questionsArchive') }} ({{ item.questionBoard.questionsCount }})
              </RouterLink>
              <a v-if="item.rsvp === 'interest' && item.sourceUrl" :href="item.sourceUrl" target="_blank" rel="noopener" class="text-xs font-semibold text-blue-600 hover:underline">{{ t('public.program.register') }} →</a>
              <a :href="noticeCalendarUrl(item.id)" class="text-xs font-medium text-blue-600 hover:underline">{{ t('public.calendar.add') }}</a>
              <RouterLink v-if="item.hasDetail" :to="publicEventPath({ id: item.id, name: item.name, slug: item.slug })" class="text-xs font-medium text-slate-500 hover:text-blue-600 hover:underline">
                {{ t('public.program.detailLink') }} →
              </RouterLink>
            </div>
          </div>
        </li>
      </ul>
    </section>

    <button v-if="upcomingItems.length > limit" type="button" class="mt-4 w-full rounded-lg bg-slate-100 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-200" @click="limit += PAGE">
      {{ t('public.program.more') }}
    </button>

    <section v-if="recentItems.length" class="mt-6 border-t border-slate-200 pt-4">
      <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ t('public.program.recentArchive') }}</h3>
      <ul class="mt-2 divide-y divide-slate-100">
        <li v-for="item in recentItems" :key="`recent-${item.id}`" class="py-2.5">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold leading-snug text-slate-900">{{ item.name }}</p>
              <p class="text-xs text-slate-500">
                {{ fmtDayMonth(item.startAt) }}
                <span v-if="item.persons.length"> · {{ item.persons.map(p => p.displayName).join(', ') }}</span>
              </p>
            </div>
            <a
              v-if="item.recordingUrl"
              :href="item.recordingUrl"
              target="_blank"
              rel="noopener"
              class="shrink-0 rounded-full bg-slate-900 px-3 py-1 text-xs font-semibold text-white no-underline hover:bg-slate-800"
            >{{ t('public.program.watchRecording') }} →</a>
          </div>
          <div class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-xs">
            <a
              v-for="att in item.attachments"
              :key="att.id"
              :href="att.url"
              target="_blank"
              rel="noopener"
              class="font-medium text-blue-600 hover:underline"
            >📎 {{ att.name }}</a>
            <RouterLink
              v-if="item.questionBoard && item.questionBoard.questionsCount > 0"
              :to="`/q/${item.questionBoard.token}`"
              class="font-medium text-blue-600 hover:underline"
            >{{ t('public.program.questionsArchive') }} ({{ item.questionBoard.questionsCount }})</RouterLink>
            <RouterLink
              v-if="item.hasDetail"
              :to="publicEventPath({ id: item.id, name: item.name, slug: item.slug })"
              class="font-medium text-slate-500 hover:text-blue-600 hover:underline"
            >{{ t('public.program.detailLink') }} →</RouterLink>
            <button
              v-if="!feedbackSent[item.id]"
              type="button"
              class="font-medium text-emerald-700 hover:underline"
              @click="openFeedback(item.id)"
            >{{ t('public.program.feedbackButton') }}</button>
            <span v-else class="font-medium text-emerald-700">✓ {{ t('public.program.feedbackSaved') }}</span>
          </div>

          <form
            v-if="feedbackId === item.id && !feedbackSent[item.id]"
            class="mt-2 space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3"
            @submit.prevent="submitFeedback(item.id)"
          >
            <div class="flex items-center gap-1" role="radiogroup">
              <button
                v-for="star in 5"
                :key="star"
                type="button"
                class="text-lg leading-none transition"
                :class="star <= feedbackRating ? 'text-amber-400' : 'text-slate-300 hover:text-amber-300'"
                :aria-label="`${star}/5`"
                @click="feedbackRating = star"
              >★</button>
            </div>
            <input v-model.trim="feedbackComment" type="text" maxlength="1000" class="form-input w-full text-xs" :placeholder="t('public.program.feedbackComment')" />
            <input v-model="website" type="text" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
            <div class="flex items-center gap-2">
              <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60" :disabled="feedbackSending || feedbackRating < 1">
                {{ t('public.program.feedbackSend') }}
              </button>
              <button type="button" class="text-xs text-slate-500 hover:underline" @click="feedbackId = null">{{ t('common.cancel') }}</button>
            </div>
            <p v-if="feedbackError" class="text-xs text-red-600" role="alert">{{ feedbackError }}</p>
          </form>
        </li>
      </ul>
    </section>

    <p v-if="source" class="mt-4 text-xs text-slate-400">
      {{ t('public.program.source') }}
      <a :href="source.url" target="_blank" rel="noopener" class="text-blue-600 hover:underline">{{ source.label }}</a>
    </p>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { attendNotice, cancelNoticeAttendance, noticeCalendarUrl, submitNoticeFeedback, type NoticeAttendance, type NoticeItem } from '@/api/notices'
import { useAuthStore } from '@/stores/auth'
import { useI18n, type MessageKey } from '@/i18n'
import { dayName, fmtDayMonth, fmtTime, isAllDay, toLocalInput } from '@/utils/dateFormat'
import { publicEventPath, PUBLIC_PERSONS } from '@/utils/publicUrl'

const props = defineProps<{
  notices: NoticeItem[]
  canalId?: number
  canalName?: string
  canalUrl?: string
}>()

const webcalUrl = computed(() => {
  if (!props.canalId) return '#'
  const host = window.location.host
  return `webcal://${host}/api/canals/${props.canalId}/calendar.ics`
})

const PAGE = 20
const STORAGE_KEY = 'tixio.attending'
const FEEDBACK_KEY = 'tixio.feedback'
const CATEGORY_ORDER = ['service', 'prayer', 'kids', 'youth', 'women', 'seniors', 'other']

const { t } = useI18n()
const auth = useAuthStore()

const filter = ref('')
const limit = ref(PAGE)
const openId = ref<number | null>(null)
const formId = ref<number | null>(null)
const sending = ref(false)
const error = ref<string | null>(null)
const name = ref('')
const email = ref('')
const website = ref('')
// Zapamätané v prehliadači: hosť nemá účet, podľa ktorého by sme ho spoznali.
const attending = ref<Record<number, NoticeAttendance>>(readStored())
const feedbackSent = ref<Record<number, boolean>>(readFeedback())
const feedbackId = ref<number | null>(null)
const feedbackRating = ref(5)
const feedbackComment = ref('')
const feedbackSending = ref(false)
const feedbackError = ref<string | null>(null)

function readFeedback(): Record<number, boolean> {
  try {
    return (JSON.parse(localStorage.getItem(FEEDBACK_KEY) ?? '{}') as Record<number, boolean>) ?? {}
  } catch { return {} }
}

function openFeedback(id: number) {
  feedbackId.value = feedbackId.value === id ? null : id
  feedbackRating.value = 5
  feedbackComment.value = ''
  feedbackError.value = null
}

async function submitFeedback(id: number) {
  feedbackSending.value = true
  feedbackError.value = null

  try {
    await submitNoticeFeedback(id, {
      rating: feedbackRating.value,
      comment: feedbackComment.value || undefined,
      website: website.value || undefined,
    })
    const next = { ...feedbackSent.value, [id]: true }
    feedbackSent.value = next
    localStorage.setItem(FEEDBACK_KEY, JSON.stringify(next))
    feedbackId.value = null
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    feedbackError.value = err.response?.data?.message ?? t('public.program.failed')
  } finally {
    feedbackSending.value = false
  }
}

function resolvedStreamUrl(item: NoticeItem): string | null {
  return item.streamUrl || attending.value[item.id]?.streamUrl || null
}

function readStored(): Record<number, NoticeAttendance> {
  try {
    const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}') as number[] | Record<number, NoticeAttendance>

    // Starší zápis bol len zoznam ID — taký sa odhlásiť nedá.
    return Array.isArray(stored) ? Object.fromEntries(stored.map(id => [id, { id: null, token: null }])) : stored ?? {}
  } catch { return {} }
}

function store(next: Record<number, NoticeAttendance>) {
  attending.value = next
  localStorage.setItem(STORAGE_KEY, JSON.stringify(next))
}

const actionLabel = (item: NoticeItem) => {
  if (item.phase === 'live') return t('public.program.hereNow')
  return t(item.rsvp === 'interest' ? 'public.program.interest' : 'public.program.attend')
}

const attendedLabel = (item: NoticeItem) => {
  if (item.phase === 'live') return t('public.program.hereNowConfirmed')
  return t(item.rsvp === 'interest' ? 'public.program.interested' : 'public.program.attending')
}

const categoryLabel = (key: string) => t(`public.program.categories.${key || 'all'}` as MessageKey)

const categories = computed(() => CATEGORY_ORDER.filter(key => props.notices.some(n => n.category === key)))
const liveItems = computed(() => props.notices.filter(n => n.isLive))
const filtered = computed(() => (filter.value ? props.notices.filter(n => n.category === filter.value) : props.notices))
const upcomingItems = computed(() => filtered.value.filter(n => n.phase !== 'after'))
const recentItems = computed(() =>
  filtered.value
    .filter(n => n.phase === 'after')
    .sort((a, b) => new Date(b.startAt).getTime() - new Date(a.startAt).getTime()),
)

const days = computed(() => {
  const groups: { key: string; label: string; items: NoticeItem[] }[] = []

  for (const item of upcomingItems.value.slice(0, limit.value)) {
    const key = toLocalInput(item.startAt).slice(0, 10)
    let group = groups[groups.length - 1]

    if (!group || group.key !== key) {
      group = { key, label: `${dayName(item.startAt)} ${fmtDayMonth(item.startAt)}`, items: [] }
      groups.push(group)
    }

    group.items.push(item)
  }

  return groups
})

const source = computed(() => {
  const item = props.notices.find(n => n.sourceUrl)

  return item?.sourceUrl ? { url: item.sourceUrl, label: item.sourceLabel ?? item.sourceUrl } : null
})

function toggle(id: number) {
  openId.value = openId.value === id ? null : id
  formId.value = null
  error.value = null
}

/** Prihlásený potvrdí jedným klikom, hosťovi sa rozbalí meno. */
function onAttend(id: number) {
  openId.value = id
  error.value = null

  if (auth.isAuthenticated) {
    submit(id)
  } else {
    formId.value = id
  }
}

async function submit(id: number) {
  sending.value = true
  error.value = null

  try {
    const attendance = await attendNotice(id, auth.isAuthenticated
      ? {}
      : { name: name.value, email: email.value || undefined, website: website.value || undefined })

    store({ ...attending.value, [id]: attendance })
    formId.value = null
  } catch (e: unknown) {
    fail(e)
  } finally {
    sending.value = false
  }
}

async function cancel(id: number) {
  const attendance = attending.value[id]
  if (!attendance) return

  sending.value = true
  error.value = null

  try {
    await cancelNoticeAttendance(id, attendance)
    forget(id)
  } catch (e: unknown) {
    // Zápis už neexistuje (zmazal ho organizátor) — zabudne ho aj prehliadač.
    if ((e as { response?: { status?: number } }).response?.status === 404) forget(id)
    else fail(e)
  } finally {
    sending.value = false
  }
}

function forget(id: number) {
  const next = { ...attending.value }
  delete next[id]
  store(next)
}

function fail(e: unknown) {
  const err = e as { response?: { data?: { message?: string } } }
  error.value = err.response?.data?.message ?? t('public.program.failed')
}

function escapeHtml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
}

/** Otvorí čistú tlačovú A4 vývesku s programom na najbližšie 2 týždne a QR kódom kanála. */
function printBoard() {
  const win = window.open('', '_blank', 'width=840,height=1000')
  if (!win) return

  const cutoff = Date.now() + 14 * 24 * 60 * 60 * 1000
  const upcomingDays = days.value
    .map((day) => ({
      ...day,
      items: day.items.filter((item) => new Date(item.startAt).getTime() <= cutoff),
    }))
    .filter((day) => day.items.length > 0)

  const sections = (upcomingDays.length ? upcomingDays : days.value.slice(0, 7))
    .map((day) => {
      const rows = day.items.map((item) => {
        const time = isAllDay(item.startAt, item.endAt) ? '–' : fmtTime(item.startAt)
        const place = item.place ? `<div class="place">${escapeHtml(item.place)}</div>` : ''
        const note = item.note ? `<div class="note">${escapeHtml(item.note)}</div>` : ''
        return `<tr><td class="time">${escapeHtml(time)}</td><td><strong>${escapeHtml(item.name)}</strong>${place}${note}</td></tr>`
      }).join('')
      return `<h2>${escapeHtml(day.label)}</h2><table>${rows}</table>`
    })
    .join('')

  const qrSrc = props.canalId ? `${window.location.origin}/api/canals/${props.canalId}/qr.svg` : ''
  const displayUrl = (props.canalUrl ?? window.location.href).replace(/^https?:\/\//, '')

  win.document.write(`<!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<title>${escapeHtml(props.canalName ?? 'Program')} — Výveska A4</title>
<style>
  @page { size: A4 portrait; margin: 14mm 16mm; }
  body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; color: #0f172a; margin: 0; font-size: 13px; line-height: 1.4; }
  header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
  h1 { margin: 0; font-size: 22px; }
  .sub { margin: 2px 0 0; color: #475569; font-size: 13px; }
  h2 { margin: 14px 0 6px; font-size: 12px; text-transform: uppercase; letter-spacing: .05em; color: #be123c; border-bottom: 1px solid #e2e8f0; padding-bottom: 2px; }
  table { width: 100%; border-collapse: collapse; }
  td { padding: 4px 0; vertical-align: top; }
  td.time { width: 52px; font-weight: 700; color: #334155; white-space: nowrap; }
  .place { font-size: 11px; color: #b45309; }
  .note { font-size: 11.5px; color: #475569; margin-top: 1px; }
  footer { margin-top: 20px; padding-top: 12px; border-top: 1px solid #cbd5e1; display: flex; align-items: center; gap: 14px; page-break-inside: avoid; }
  footer img { width: 76px; height: 76px; }
  .foot-text { font-size: 11.5px; color: #334155; }
  .foot-url { font-weight: 700; color: #0f172a; margin-top: 2px; }
</style>
</head>
<body>
  <header>
    <h1>${escapeHtml(props.canalName ?? '')}</h1>
    <p class="sub">${escapeHtml(t('public.program.title'))}</p>
  </header>
  ${sections}
  <footer>
    ${qrSrc ? `<img src="${qrSrc}" alt="QR">` : ''}
    <div class="foot-text">
      <div>Aktuálny program, zmeny a podrobnosti nájdete v mobile po naskenovaní QR kódu:</div>
      <div class="foot-url">${escapeHtml(displayUrl)}</div>
    </div>
  </footer>
  <script>window.onload = function () { window.print(); };${'</'}script>
</body>
</html>`)
  win.document.close()
}
</script>
