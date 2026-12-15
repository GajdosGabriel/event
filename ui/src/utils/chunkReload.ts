const CHUNK_RELOAD_KEY = 'tixio:chunk-reload'
const RELOAD_COOLDOWN_MS = 15_000

const CHUNK_ERROR_RE =
  /Failed to fetch dynamically imported module|Importing a module script failed|error loading dynamically imported module|Unable to preload CSS/i

/**
 * Rozpozná chybu načítania lazy chunku po nasadení nového buildu.
 */
export function isChunkLoadError(error: unknown): boolean {
  const message = error instanceof Error ? error.message : String(error ?? '')
  return CHUNK_ERROR_RE.test(message)
}

/**
 * Raz obnoví stránku, aby si prehliadač stiahol aktuálny `index.html` s novými
 * hashami assetov. Krátky cooldown v `sessionStorage` bráni nekonečnej slučke.
 */
export function reloadOnStaleChunk(targetUrl?: string): boolean {
  const now = Date.now()
  try {
    const lastReload = Number(sessionStorage.getItem(CHUNK_RELOAD_KEY) ?? 0)
    if (Number.isFinite(lastReload) && lastReload > 0 && now - lastReload < RELOAD_COOLDOWN_MS) {
      return false
    }
    sessionStorage.setItem(CHUNK_RELOAD_KEY, String(now))
  } catch {
    // Bez sessionStorage by opakované zlyhanie zacyklilo reload.
    return false
  }

  if (targetUrl) {
    window.location.assign(targetUrl)
  } else {
    window.location.reload()
  }
  return true
}
