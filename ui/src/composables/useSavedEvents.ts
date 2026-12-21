import { ref } from 'vue'

export interface SavedEventEntry {
  id: number
  name: string
  slug: string | null
  startAt: string | null
}

const STORAGE_KEY = 'tixio.savedEvents'

function read(): SavedEventEntry[] {
  try {
    const raw = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]')
    return Array.isArray(raw) ? raw : []
  } catch {
    return []
  }
}

const savedEvents = ref<SavedEventEntry[]>(read())

function persist() {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(savedEvents.value))
  } catch {
    /* súkromný režim */
  }
}

export function useSavedEvents() {
  function isSaved(id: number): boolean {
    return savedEvents.value.some((item) => item.id === id)
  }

  function toggleSaved(entry: SavedEventEntry): boolean {
    if (isSaved(entry.id)) {
      savedEvents.value = savedEvents.value.filter((item) => item.id !== entry.id)
      persist()
      return false
    }
    savedEvents.value = [entry, ...savedEvents.value].slice(0, 50)
    persist()
    return true
  }

  function removePast(nowMs: number = Date.now()): number {
    const before = savedEvents.value.length
    savedEvents.value = savedEvents.value.filter((item) => {
      if (!item.startAt) return true
      return new Date(item.startAt).getTime() >= nowMs
    })
    persist()
    return before - savedEvents.value.length
  }

  return {
    savedEvents,
    isSaved,
    toggleSaved,
    removePast,
  }
}
