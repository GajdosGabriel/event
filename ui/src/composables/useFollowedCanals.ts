import { ref, watch } from 'vue'
import { mySubscriptions } from '@/api/me'
import { useAuthStore } from '@/stores/auth'

export interface FollowedCanal {
  id: number
  name: string
  path: string
}

// Modul na homepage je v stránke dvakrát (pás aj panel) — obe inštancie sa
// zvezú na jednej požiadavke. Hotová odpoveď sa nedrží, po odhlásení zo
// sledovania by bola neaktuálna.
let pending: ReturnType<typeof mySubscriptions> | null = null

function load() {
  pending ??= mySubscriptions().finally(() => { pending = null })
  return pending
}

/** Kanály, ktoré sleduje prihlásený účet, od najnovšie sledovaného. */
export function useFollowedCanals() {
  const auth = useAuthStore()
  const followed = ref<FollowedCanal[]>([])

  watch(() => auth.isAuthenticated, async (loggedIn) => {
    if (!loggedIn) {
      followed.value = []
      return
    }
    try {
      followed.value = (await load()).flatMap(({ type, target }) =>
        type === 'canal' && target?.name && target.url
          // API posiela absolútnu adresu, router potrebuje len cestu.
          ? [{ id: target.id, name: target.name, path: new URL(target.url, window.location.origin).pathname }]
          : [],
      )
    } catch {
      // Skratka je doplnok — bez nej stránka funguje ďalej.
      followed.value = []
    }
  }, { immediate: true })

  return { followed }
}
