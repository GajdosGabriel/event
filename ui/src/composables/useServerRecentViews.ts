import { ref, watch } from 'vue'
import {
  deleteRecentView,
  followCanal,
  myRecentViews,
  type RecentViewedCanal,
  type RecentViewedEvent,
} from '@/api/me'
import { useAuthStore } from '@/stores/auth'

// Zdieľaný stav medzi oboma inštanciami RecentlyViewed (pás aj bočný panel) na homepage.
const events = ref<RecentViewedEvent[]>([])
const canals = ref<RecentViewedCanal[]>([])
let pending: Promise<void> | null = null
let watcherAttached = false

async function fetchViews(): Promise<void> {
  pending ??= myRecentViews()
    .then((data) => {
      events.value = data.events
      canals.value = data.canals
    })
    .catch(() => {
      events.value = []
      canals.value = []
    })
    .finally(() => {
      pending = null
    })

  return pending
}

/**
 * História posledných kliknutí pre prihláseného používateľa (z databázy).
 * Neprihlásený používateľ ju nevolá — ten používa `useRecentViews` (localStorage).
 */
export function useServerRecentViews() {
  const auth = useAuthStore()

  if (!watcherAttached) {
    watcherAttached = true
    watch(
      () => auth.isAuthenticated,
      (loggedIn) => {
        if (!loggedIn) {
          events.value = []
          canals.value = []
          return
        }
        void fetchViews()
      },
      { immediate: true },
    )
  }

  async function forget(type: 'event' | 'canal', id: number) {
    if (type === 'event') {
      events.value = events.value.filter(e => e.id !== id)
    } else {
      canals.value = canals.value.filter(c => c.id !== id)
    }
    await deleteRecentView(type, id).catch(() => {})
  }

  async function follow(canalId: number) {
    await followCanal(canalId)
    events.value = events.value.map(ev =>
      ev.canal && ev.canal.id === canalId
        ? { ...ev, canal: { ...ev.canal, following: true } }
        : ev,
    )
    canals.value = canals.value.map(c =>
      c.id === canalId ? { ...c, following: true } : c,
    )
  }

  return { events, canals, forget, follow }
}
