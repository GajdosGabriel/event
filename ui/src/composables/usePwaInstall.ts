import { computed, ref } from 'vue'

export interface BeforeInstallPromptEvent extends Event {
  prompt: () => Promise<void>
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed'; platform: string }>
}

const deferredPrompt = ref<BeforeInstallPromptEvent | null>(null)
const isInstalled = ref(false)
const helpModalOpen = ref(false)

let listenersBound = false

function detectStandalone(): boolean {
  if (typeof window === 'undefined') return false
  const nav = window.navigator as Navigator & { standalone?: boolean }
  if (nav.standalone === true) return true
  if (typeof window.matchMedia === 'function') {
    return window.matchMedia('(display-mode: standalone)').matches
  }
  return false
}

function bindListeners() {
  if (listenersBound || typeof window === 'undefined') return
  listenersBound = true

  isInstalled.value = detectStandalone()

  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault()
    deferredPrompt.value = event as BeforeInstallPromptEvent
  })

  window.addEventListener('appinstalled', () => {
    deferredPrompt.value = null
    isInstalled.value = true
    helpModalOpen.value = false
  })

  if (typeof window.matchMedia === 'function') {
    const mq = window.matchMedia('(display-mode: standalone)')
    const onChange = (e: MediaQueryListEvent) => {
      if (e.matches) isInstalled.value = true
    }
    if (typeof mq.addEventListener === 'function') {
      mq.addEventListener('change', onChange)
    }
  }
}

export function detectPlatform(): 'ios' | 'android' | 'desktop' {
  if (typeof window === 'undefined') return 'desktop'
  const ua = window.navigator.userAgent.toLowerCase()
  const isIos =
    /iphone|ipad|ipod/.test(ua) ||
    (ua.includes('macintosh') && window.navigator.maxTouchPoints > 1)
  if (isIos) return 'ios'
  if (/android/.test(ua)) return 'android'
  return 'desktop'
}

export function usePwaInstall() {
  bindListeners()

  const canPrompt = computed(() => deferredPrompt.value !== null && !isInstalled.value)
  const platform = computed(() => detectPlatform())

  async function triggerInstall(): Promise<'accepted' | 'dismissed' | 'unavailable'> {
    if (!deferredPrompt.value) {
      return 'unavailable'
    }
    const event = deferredPrompt.value
    await event.prompt()
    const { outcome } = await event.userChoice
    deferredPrompt.value = null
    if (outcome === 'accepted') {
      isInstalled.value = true
    }
    return outcome
  }

  async function openInstall() {
    const outcome = await triggerInstall()
    if (outcome === 'unavailable') {
      helpModalOpen.value = true
    }
  }

  function closeHelpModal() {
    helpModalOpen.value = false
  }

  return {
    canPrompt,
    isInstalled,
    platform,
    helpModalOpen,
    triggerInstall,
    openInstall,
    closeHelpModal,
  }
}

/** Len pre unit testy: vynuluje vnútorný stav bez reloadu modulu. */
export function _resetPwaInstallForTests() {
  deferredPrompt.value = null
  isInstalled.value = detectStandalone()
  helpModalOpen.value = false
}
