import http from './index'
import { mapTicket } from './tickets'
import type { PaginatedResponse, TicketItem } from '@/types'

/** Jeden odber „daj mi vedieť" tak, ako ho ukazuje stránka Moje lístky. */
export interface MySubscription {
  id: number
  type: 'event' | 'canal' | 'person' | null
  createdAt: string | null
  seenAt: string | null
  /** Pri kanáli počet príspevkov od poslednej návštevy, inak 0. */
  newEvents: number
  target: {
    id: number
    name: string | null
    startAt: string | null
    /** Absolútna verejná adresa cieľa — skladá ju API (PublicUrl). */
    url: string | null
  } | null
}

/**
 * Vstupenky prihláseného účtu. `list` delí zoznam na to, čo ešte len bude,
 * a na históriu (uplynulé podujatia a zrušené objednávky).
 */
export async function myTickets(params?: {
  list?: 'upcoming' | 'past'
  page?: number
  per_page?: number
}): Promise<PaginatedResponse<TicketItem>> {
  const { data } = await http.get('/me/tickets', { params })
  const items = (data.data ?? data) as Record<string, unknown>[]

  return {
    data: items.map(mapTicket),
    meta: data.meta ?? { current_page: 1, last_page: 1, per_page: 20, total: items.length },
  }
}

export async function mySubscriptions(): Promise<MySubscription[]> {
  const { data } = await http.get('/me/subscriptions')
  const items = (data.data ?? []) as Record<string, unknown>[]

  return items.map((raw) => {
    const target = raw['target'] as Record<string, unknown> | null

    return {
      id: raw['id'] as number,
      type: (raw['type'] as MySubscription['type']) ?? null,
      createdAt: (raw['created_at'] as string) ?? null,
      seenAt: (raw['seen_at'] as string) ?? null,
      newEvents: (raw['new_events'] as number) ?? 0,
      target: target
        ? {
            id: target['id'] as number,
            name: (target['name'] as string) ?? null,
            startAt: (target['start_at'] as string) ?? null,
            url: (target['url'] as string) ?? null,
          }
        : null,
    }
  })
}

export async function cancelMySubscription(id: number): Promise<void> {
  await http.delete(`/me/subscriptions/${id}`)
}

export interface RecentViewedCanal {
  id: number
  name: string
  slug: string | null
  viewedAt: string
  following: boolean
}

export interface RecentViewedEvent {
  id: number
  name: string
  slug: string | null
  startAt: string | null
  viewedAt: string
  canal: {
    id: number
    name: string
    slug: string | null
    following: boolean
  } | null
}

export interface MyRecentViews {
  events: RecentViewedEvent[]
  canals: RecentViewedCanal[]
}

export async function myRecentViews(): Promise<MyRecentViews> {
  const { data } = await http.get('/me/recent-views')
  const events = (data.events ?? []) as Record<string, unknown>[]
  const canals = (data.canals ?? []) as Record<string, unknown>[]

  return {
    events: events.map((ev) => {
      const canal = ev['canal'] as Record<string, unknown> | null

      return {
        id: ev['id'] as number,
        name: ev['name'] as string,
        slug: (ev['slug'] as string | null) ?? null,
        startAt: (ev['start_at'] as string | null) ?? null,
        viewedAt: ev['viewed_at'] as string,
        canal: canal
          ? {
              id: canal['id'] as number,
              name: canal['name'] as string,
              slug: (canal['slug'] as string | null) ?? null,
              following: canal['following'] === true,
            }
          : null,
      }
    }),
    canals: canals.map((c) => ({
      id: c['id'] as number,
      name: c['name'] as string,
      slug: (c['slug'] as string | null) ?? null,
      viewedAt: c['viewed_at'] as string,
      following: c['following'] === true,
    })),
  }
}

export async function deleteRecentView(type: 'event' | 'canal', id: number): Promise<void> {
  await http.delete(`/me/recent-views/${type}/${id}`)
}

export async function isFollowingCanal(canalId: number): Promise<boolean> {
  const { data } = await http.get(`/me/canals/${canalId}/follow`)
  return data.following === true
}

export async function followCanal(canalId: number): Promise<void> {
  await http.post(`/me/canals/${canalId}/follow`)
}

export async function unfollowCanal(canalId: number): Promise<void> {
  await http.delete(`/me/canals/${canalId}/follow`)
}

/** Otvorený kanál: doterajšie príspevky už sledovateľovi nesvietia ako nové. */
export async function markCanalSeen(canalId: number): Promise<void> {
  await http.post(`/me/canals/${canalId}/seen`)
}

/** Kam po prihlásení bez cieľa: na stránku svojho zboru, inak na nástenku. */
export async function homePath(): Promise<string> {
  try {
    const { data } = await http.get('/me/home')
    return typeof data.path === 'string' ? data.path : '/dashboard'
  } catch {
    // Presmerovanie je pohodlie — nesmie zablokovať prihlásenie.
    return '/dashboard'
  }
}
