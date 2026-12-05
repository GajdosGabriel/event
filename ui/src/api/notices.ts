import http from './index'

/** Oznam — úzka položka zborového programu na stránke kanála. */
export interface NoticeItem {
  id: number
  name: string
  startAt: string
  endAt: string | null
  note: string | null
  /** Len keď sa líši od obvyklého miesta zboru. */
  place: string | null
  category: string | null
  signup: boolean
  sourceLabel: string | null
  sourceUrl: string | null
}

export async function listCanalNotices(canalId: number): Promise<NoticeItem[]> {
  const { data } = await http.get(`/canals/${canalId}/notices`)

  return ((data.data ?? data) as Record<string, unknown>[]).map(r => ({
    id: r['id'] as number,
    name: r['name'] as string,
    startAt: r['start_at'] as string,
    endAt: (r['end_at'] as string) ?? null,
    note: (r['note'] as string) ?? null,
    place: (r['place'] as string) ?? null,
    category: (r['category'] as string) ?? null,
    signup: Boolean(r['signup']),
    sourceLabel: (r['source_label'] as string) ?? null,
    sourceUrl: (r['source_url'] as string) ?? null,
  }))
}

/** „Prídem" — stačí meno; prihlásenému ho doplní server z účtu. */
export async function attendNotice(
  eventId: number,
  payload: { name?: string; email?: string; website?: string },
): Promise<void> {
  await http.post(`/events/${eventId}/attendance`, payload)
}

export function noticeCalendarUrl(eventId: number): string {
  return `${(http.defaults.baseURL ?? '').replace(/\/$/, '')}/events/${eventId}/calendar.ics`
}
