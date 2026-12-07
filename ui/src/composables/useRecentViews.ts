import { ref } from 'vue'

/**
 * Naposledy pozreté kanály, uložené len v tomto prehliadači.
 *
 * Návštevník sa po pár dňoch vracia na kanál svojej farnosti či zboru a nemá ho
 * ako rýchlo nájsť. Nič sa neposiela na server a netreba účet ani „Sledovať“.
 *
 * Podujatia sa zámerne nepamätajú: sú jednorazové a k ďalším vedie kanál.
 * Pozretie podujatia preto zapíše kanál, ktorý ho organizuje.
 */

export interface RecentCanal {
  id: number
  name: string
  slug: string | null
  /** V koľkých rôznych dňoch bol kanál otvorený. */
  days: number
  lastDay: string
}

const KEY = 'recent_views:canals'
const SHOWN = 3
// Pamätá sa viac, než sa ukazuje, aby kanál nestratil počet dní len preto,
// že si medzitým niekto pozrel tri iné.
const STORED = 12

function read(): RecentCanal[] {
  try {
    const raw = JSON.parse(localStorage.getItem(KEY) ?? '[]')
    return Array.isArray(raw)
      ? raw.filter((v): v is RecentCanal => typeof v?.id === 'number' && typeof v?.name === 'string')
      : []
  } catch {
    // Poškodený alebo nedostupný localStorage (privátny režim) nesmie zhodiť stránku.
    return []
  }
}

function write(items: RecentCanal[]) {
  try {
    localStorage.setItem(KEY, JSON.stringify(items))
  } catch {
    /* bez úložiska história jednoducho neprežije reload */
  }
}

/**
 * „Domáci“ kanál: ten, ku ktorému sa návštevník vracal vo viacerých dňoch.
 * Zoznam je od najnovšieho, pri zhode teda vyhráva ten čerstvejší.
 */
function favourite(items: RecentCanal[]): RecentCanal | undefined {
  return items.reduce<RecentCanal | undefined>(
    (best, item) => (item.days > (best?.days ?? 1) ? item : best),
    undefined,
  )
}

/** Najviac `limit` položiek od najnovšej, domáci kanál nevypadne nikdy. */
function pick(items: RecentCanal[], limit: number): RecentCanal[] {
  const home = favourite(items)
  const rest = items.filter(item => item !== home)

  return home ? [home, ...rest.slice(0, limit - 1)] : rest.slice(0, limit)
}

export function rememberCanal(canal: { id: number; name: string; slug?: string | null }, now: Date = new Date()) {
  const items = read()
  const previous = items.find(item => item.id === canal.id)
  const today = now.toDateString()
  const entry: RecentCanal = {
    id: canal.id,
    name: canal.name,
    // Detail podujatia slug kanála neposiela — známy sa nesmie prepísať prázdnym.
    slug: canal.slug ?? previous?.slug ?? null,
    // Obnovenie stránky ani klikanie v ten istý deň z kanála domáci nerobí.
    days: (previous?.days ?? 0) + (previous?.lastDay === today ? 0 : 1),
    lastDay: today,
  }
  const next = [entry, ...items.filter(item => item.id !== canal.id)]
  const kept = new Set(pick(next, STORED))

  // Ukladá sa v poradí od najnovšieho; domáci kanál sa dopredu presúva až pri zobrazení.
  write(next.filter(item => kept.has(item)))
}

export function forgetCanal(id: number) {
  write(read().filter(item => item.id !== id))
}

export function useRecentViews() {
  const canals = ref(pick(read(), SHOWN))

  function forget(id: number) {
    forgetCanal(id)
    canals.value = pick(read(), SHOWN)
  }

  return { canals, forget }
}
