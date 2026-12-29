import http from './index'

/** „Prídem", „Mám záujem" (prihláška u organizátora), alebo bez tlačidla. */
export type NoticeRsvp = 'attend' | 'interest' | 'none'

/** Verejný stav nástenky otázok priradenej k oznamu. */
export interface NoticeQuestionBoard {
  token: string
  isOpen: boolean
  questionsCount: number
}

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
  rsvp: NoticeRsvp
  sourceLabel: string | null
  sourceUrl: string | null
  isLive: boolean
  streamUrl: string | null
  questionBoard: NoticeQuestionBoard | null
}

export async function listCanalNotices(canalId: number): Promise<NoticeItem[]> {
  const { data } = await http.get(`/canals/${canalId}/notices`)

  return ((data.data ?? data) as Record<string, unknown>[]).map((r) => {
    const qb = r['question_board'] as Record<string, unknown> | null | undefined

    return {
      id: r['id'] as number,
      name: r['name'] as string,
      startAt: r['start_at'] as string,
      endAt: (r['end_at'] as string) ?? null,
      note: (r['note'] as string) ?? null,
      place: (r['place'] as string) ?? null,
      category: (r['category'] as string) ?? null,
      rsvp: (r['rsvp'] as NoticeRsvp) ?? 'attend',
      sourceLabel: (r['source_label'] as string) ?? null,
      sourceUrl: (r['source_url'] as string) ?? null,
      isLive: Boolean(r['is_live']),
      streamUrl: (r['stream_url'] as string) ?? null,
      questionBoard: qb
        ? {
            token: qb['token'] as string,
            isOpen: Boolean(qb['is_open']),
            questionsCount: Number(qb['questions_count'] ?? 0),
          }
        : null,
    }
  })
}

/** Zápis, ktorý vie návštevník zrušiť. `null`, ak ho už skôr vytvoril niekto iný. */
export interface NoticeAttendance {
  id: number | null
  token: string | null
}

/** „Prídem" / „Mám záujem" — stačí meno; prihlásenému ho doplní server z účtu. */
export async function attendNotice(
  eventId: number,
  payload: { name?: string; email?: string; website?: string },
): Promise<NoticeAttendance> {
  const { data } = await http.post(`/events/${eventId}/attendance`, payload)

  return { id: data.id ?? null, token: data.token ?? null }
}

export async function cancelNoticeAttendance(eventId: number, attendance: NoticeAttendance): Promise<void> {
  await http.delete(`/events/${eventId}/attendance/${attendance.id}`, { data: { token: attendance.token } })
}

export function noticeCalendarUrl(eventId: number): string {
  return `${(http.defaults.baseURL ?? '').replace(/\/$/, '')}/events/${eventId}/calendar.ics`
}
