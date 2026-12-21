<template>
  <!-- Zámerne nenápadné: skratka pre toho, kto sa vracia, kanály, ktoré
       sleduje, a hľadanie organizátora pod lupou. -->
  <nav
    v-if="variant === 'panel' || recent.length || (auth.isAuthenticated && shownEvents.length) || shownFollowed.length || open"
    :aria-label="t('public.recent.title')"
    class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm"
    :class="{ 'rounded-xl border border-slate-200 bg-white px-4 py-3': variant === 'panel' }"
  >
    <span class="text-xs text-slate-400" :class="{ grow: variant === 'panel' }">{{ t('public.recent.title') }}</span>
    <span
      v-for="canal in recent"
      :key="`c-${canal.id}`"
      class="flex min-w-0 items-center gap-1"
      :class="variant === 'panel' ? 'order-1 w-full' : 'max-w-[15rem]'"
    >
      <RouterLink
        :to="publicCanalPath({ id: canal.id, slug: canal.slug })"
        :title="canal.name"
        class="grow truncate text-slate-700 no-underline hover:text-blue-700 hover:underline"
      >{{ canal.name }}</RouterLink>
      <button
        v-if="auth.isAuthenticated && !canal.following"
        type="button"
        class="shrink-0 rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 hover:bg-blue-100"
        @click="onFollowCanal(canal.id)"
      >+ {{ t('public.recent.follow') }}</button>
      <button
        type="button"
        class="shrink-0 px-1 text-slate-300 hover:text-slate-700"
        :title="t('public.recent.clear')"
        :aria-label="`${t('public.recent.clear')}: ${canal.name}`"
        @click="onForgetCanal(canal.id)"
      >×</button>
    </span>
    <template v-if="auth.isAuthenticated && shownEvents.length">
      <span class="text-xs text-slate-400" :class="{ 'order-1 mt-1 w-full': variant === 'panel' }">{{ t('public.recent.events') }}</span>
      <div
        v-for="ev in shownEvents"
        :key="`e-${ev.id}`"
        class="flex min-w-0 flex-col gap-0.5"
        :class="variant === 'panel' ? 'order-1 w-full' : 'max-w-[16rem]'"
      >
        <div class="flex min-w-0 items-center gap-1">
          <RouterLink
            :to="publicEventPath({ id: ev.id, slug: ev.slug })"
            :title="ev.name"
            class="grow truncate text-slate-700 no-underline hover:text-blue-700 hover:underline"
          >{{ ev.name }}</RouterLink>
          <button
            type="button"
            class="shrink-0 px-1 text-slate-300 hover:text-slate-700"
            :title="t('public.recent.clear')"
            :aria-label="`${t('public.recent.clear')}: ${ev.name}`"
            @click="serverViews.forget('event', ev.id)"
          >×</button>
        </div>
        <div v-if="ev.canal" class="flex min-w-0 items-center gap-1.5 text-xs">
          <RouterLink
            :to="publicCanalPath({ id: ev.canal.id, slug: ev.canal.slug })"
            :title="ev.canal.name"
            class="grow truncate text-slate-500 no-underline hover:text-blue-700 hover:underline"
          >{{ ev.canal.name }}</RouterLink>
          <button
            v-if="!ev.canal.following"
            type="button"
            class="shrink-0 rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700 hover:bg-blue-100"
            @click="onFollowCanal(ev.canal.id)"
          >+ {{ t('public.recent.follow') }}</button>
          <span v-else class="shrink-0 text-[11px] text-slate-400">{{ t('public.recent.following') }}</span>
        </div>
      </div>
    </template>
    <template v-if="followed.length">
      <span class="text-xs text-slate-400" :class="{ 'order-1 mt-1 w-full': variant === 'panel' }">{{ t('public.recent.followed') }}</span>
      <RouterLink
        v-for="canal in shownFollowed"
        :key="canal.id"
        :to="canal.path"
        :title="canal.name"
        class="flex min-w-0 items-center gap-2 text-slate-700 no-underline hover:text-blue-700"
        :class="variant === 'panel' ? 'order-1 w-full' : 'max-w-[15rem]'"
        @click="markFollowedSeenLocally(canal.id)"
      >
        <span class="grow truncate" :class="{ 'font-semibold': canal.newEvents }">{{ canal.name }}</span>
        <span
          v-if="canal.newEvents"
          :title="plural('public.recent.fresh', canal.newEvents)"
          class="shrink-0 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700"
        >{{ canal.newEvents }}</span>
      </RouterLink>
      <RouterLink
        v-if="followed.length > shownFollowed.length"
        to="/dashboard/moje-listky"
        class="text-xs text-slate-400 no-underline hover:text-blue-700 hover:underline"
        :class="{ 'order-1 w-full': variant === 'panel' }"
      >{{ t('public.recent.allFollowed') }} ({{ followed.length }})</RouterLink>
    </template>
    <button
      type="button"
      class="ml-auto p-1 text-slate-400 hover:text-slate-700"
      :title="t('public.recent.search')"
      :aria-label="t('public.recent.search')"
      :aria-expanded="open"
      @click="toggle"
    >
      <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
        <circle cx="11" cy="11" r="7" />
        <path d="m20 20-3.5-3.5" />
      </svg>
    </button>

    <div v-if="open" class="order-2 w-full">
      <input
        ref="input"
        v-model="query"
        type="search"
        class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
        :placeholder="t('public.recent.placeholder')"
        role="combobox"
        autocomplete="off"
        aria-autocomplete="list"
        :aria-label="t('public.recent.search')"
        :aria-expanded="!!results?.length"
        :aria-controls="listId"
        :aria-activedescendant="active >= 0 ? `${listId}-${active}` : undefined"
        @keydown.down.prevent="move(1)"
        @keydown.up.prevent="move(-1)"
        @keydown.enter.prevent="choose"
        @keydown.esc="toggle"
      >
      <ul v-if="results" :id="listId" role="listbox" class="mt-1">
        <li
          v-for="(canal, index) in results"
          :id="`${listId}-${index}`"
          :key="canal.id"
          role="option"
          :aria-selected="index === active"
          @mousemove="active = index"
        >
          <RouterLink
            :to="publicCanalPath({ id: canal.id, slug: canal.slug })"
            class="block truncate rounded px-2 py-1 no-underline"
            :class="index === active ? 'bg-blue-50 text-blue-700' : 'text-slate-700'"
          >{{ canal.name }}</RouterLink>
        </li>
        <li v-if="!results.length" class="py-1 text-xs text-slate-400">{{ t('public.recent.empty') }}</li>
      </ul>
    </div>
  </nav>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import { useRouter } from 'vue-router'
import { searchCanalsPublic } from '@/api/canals'
import { markFollowedSeenLocally, useFollowedCanals } from '@/composables/useFollowedCanals'
import { useRecentViews } from '@/composables/useRecentViews'
import { useServerRecentViews } from '@/composables/useServerRecentViews'
import { useAuthStore } from '@/stores/auth'
import { publicCanalPath, publicEventPath } from '@/utils/publicUrl'
import { plural, useI18n } from '@/i18n'

const props = defineProps<{
  /** `panel` do bočného stĺpca, `strip` jeden riadok na úzkych obrazovkách. */
  variant: 'panel' | 'strip'
}>()

const { t } = useI18n()
const auth = useAuthStore()
const { canals: localCanals, forget: forgetLocal } = useRecentViews()
const serverViews = useServerRecentViews()
const { followed, refresh: refreshFollowed } = useFollowedCanals()

const shownFollowed = computed(() => followed.value.slice(0, 5))
// Sledovaný kanál sa medzi naposledy pozretými neopakuje.
const recent = computed(() => {
  const source = auth.isAuthenticated
    ? serverViews.canals.value
    : localCanals.value.map(c => ({ ...c, following: false }))

  return source
    .filter(canal => !shownFollowed.value.some(f => f.id === canal.id))
    .slice(0, 3)
})

const shownEvents = computed(() =>
  serverViews.events.value.slice(0, props.variant === 'panel' ? 3 : 2),
)

function onForgetCanal(id: number) {
  if (auth.isAuthenticated) {
    void serverViews.forget('canal', id)
  } else {
    forgetLocal(id)
  }
}

async function onFollowCanal(canalId: number) {
  await serverViews.follow(canalId).catch(() => {})
  await refreshFollowed()
}

const open = ref(false)
const query = ref('')
const input = ref<HTMLInputElement>()
/** `null` = ešte sa nehľadalo. */
const results = ref<Awaited<ReturnType<typeof searchCanalsPublic>> | null>(null)
let timer: number | undefined

const router = useRouter()
const listId = useId()
/** Šípkami označený výsledok; `-1` = žiadny. */
const active = ref(-1)

watch(results, () => { active.value = -1 })

// Za posledným sa pokračuje od prvého a naopak.
function move(step: 1 | -1) {
  const count = results.value?.length ?? 0
  if (!count) return
  active.value = active.value < 0 && step < 0 ? count - 1 : (active.value + step + count) % count
}

// Enter bez označenia otvorí prvý výsledok.
function choose() {
  const canal = results.value?.[Math.max(active.value, 0)]
  if (canal) router.push(publicCanalPath({ id: canal.id, slug: canal.slug }))
}

async function toggle() {
  open.value = !open.value
  query.value = ''
  if (!open.value) return
  await nextTick()
  input.value?.focus()
}

watch(query, value => {
  window.clearTimeout(timer)
  const term = value.trim()
  if (term.length < 2) {
    results.value = null
    return
  }
  timer = window.setTimeout(async () => {
    try {
      const found = await searchCanalsPublic(term)
      // Pomalšia odpoveď na starší výraz nesmie prepísať novšiu.
      if (term === query.value.trim()) results.value = found
    } catch {
      results.value = null
    }
  }, 250)
})

onBeforeUnmount(() => window.clearTimeout(timer))
</script>
