import { onMounted, ref, watch } from 'vue'
import { mySubscriptions } from '@/api/me'
import { useAuthStore } from '@/stores/auth'

export interface FollowedCanal {
  id: number
  name: string
  path: string
  newEvents: number
}

// Modul na homepage je v stránke dvakrát (pás aj panel) — obe inštancie sa
// zvezú na jednej požiadavke. Hotová odpoveď sa nedrží, po odhlásení zo
// sledovania by bola neaktuálna.
let pending: ReturnType<typeof mySubscriptions> | null = null
const followed = ref<FollowedCanal[]>([])
let watcherAttached = false

function load() {
  pending ??= mySubscriptions().finally(() => { pending = null })
  return pending
}

async function refresh(): Promise<void> {
  try {
    followed.value = (await load()).flatMap(({ type, target, newEvents }) =>
      type === 'canal' && target?.name && target.url
        // API posiela absolútnu adresu, router potrebuje len cestu.
        ? [{ id: target.id, name: target.name, path: new URL(target.url, window.location.origin).pathname, newEvents }]
        : [],
    ).sort((a, b) => Number(b.newEvents > 0) - Number(a.newEvents > 0))
  } catch {
    // Skratka je doplnok — bez nej stránka funguje ďalej.
    followed.value = []
  }
}

export function markFollowedSeenLocally(canalId: number): void {
  followed.value = followed.value
    .map(c => (c.id === canalId ? { ...c, newEvents: 0 } : c))
    .sort((a, b) => Number(b.newEvents > 0) - Number(a.newEvents > 0))
}

/** Sledované kanály: najprv tie s novými príspevkami, inak od najnovšie sledovaného. */
export function useFollowedCanals() {
  const auth = useAuthStore()

  if (!watcherAttached) {
    watcherAttached = true
    watch(() => auth.isAuthenticated, async (loggedIn) => {
      if (!loggedIn) {
        followed.value = []
        return
      }
      await refresh()
    }, { immediate: true })
  }

  onMounted(() => {
    if (auth.isAuthenticated) void refresh()
  })

  return { followed, refresh }
}
