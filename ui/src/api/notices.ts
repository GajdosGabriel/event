import http from './index'

/** „Prídem", „Mám záujem" (prihláška u organizátora), alebo bez tlačidla. */
export type NoticeRsvp = 'attend' | 'interest' | 'none'

/** Fáza oznamu voči aktuálnemu času. */
export type NoticePhase = 'before' | 'live' | 'after'

/** Verejný stav nástenky otázok priradenej k oznamu. */
export interface NoticeQuestionBoard {
  token: string
  isOpen: boolean
  questionsCount: number
  phase: NoticePhase
}

/** Verejná osoba pôsobiaca na ozname (prednášajúci, rečník…). */
export interface NoticePerson {
  id: number
  slug: string
  displayName: string
  roleLabel: string | null
}

/** Verejná príloha / podklad k oznamu (PDF, prezentácia…). */
export interface NoticeAttachment {
  id: number
  name: string
  url: string
  extension: string | null
  size: number | null
}

/** Oznam — úzka položka zborového programu na stránke kanála. */
export interface NoticeItem {
  id: number
  slug: string | null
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
  phase: NoticePhase
  streamUrl: string | null
  hasStream: boolean
  requireAttendance: boolean
  recordingUrl: string | null
  questionBoard: NoticeQuestionBoard | null
  persons: NoticePerson[]
  attachments: NoticeAttachment[]
  hasDetail: boolean
  feedbackCount: number
}

export async function listCanalNotices(canalId: number): Promise<NoticeItem[]> {
  const { data } = await http.get(`/canals/${canalId}/notices`)

  return ((data.data ?? data) as Record<string, unknown>[]).map((r) => {
    const qb = r['question_board'] as Record<string, unknown> | null | undefined
    const isLive = Boolean(r['is_live'])
    const phase = (r['phase'] as NoticePhase | undefined) ?? (isLive ? 'live' : 'before')
    const rawPersons = (r['persons'] as Record<string, unknown>[] | undefined) ?? []
    const rawAttachments = (r['attachments'] as Record<string, unknown>[] | undefined) ?? []

    return {
      id: r['id'] as number,
      slug: (r['slug'] as string) ?? null,
      name: r['name'] as string,
      startAt: r['start_at'] as string,
      endAt: (r['end_at'] as string) ?? null,
      note: (r['note'] as string) ?? null,
      place: (r['place'] as string) ?? null,
      category: (r['category'] as string) ?? null,
      rsvp: (r['rsvp'] as NoticeRsvp) ?? 'attend',
      sourceLabel: (r['source_label'] as string) ?? null,
      sourceUrl: (r['source_url'] as string) ?? null,
      isLive,
      phase,
      streamUrl: (r['stream_url'] as string) ?? null,
      hasStream: Boolean(r['has_stream'] ?? r['stream_url']),
      requireAttendance: Boolean(r['require_attendance']),
      recordingUrl: (r['recording_url'] as string) ?? null,
      questionBoard: qb
        ? {
            token: qb['token'] as string,
            isOpen: Boolean(qb['is_open']),
            questionsCount: Number(qb['questions_count'] ?? 0),
            phase: (qb['phase'] as NoticePhase | undefined) ?? phase,
          }
        : null,
      persons: rawPersons.map(p => ({
        id: p['id'] as number,
        slug: p['slug'] as string,
        displayName: p['display_name'] as string,
        roleLabel: (p['role_label'] as string) ?? null,
      })),
      attachments: rawAttachments.map(a => ({
        id: a['id'] as number,
        name: a['name'] as string,
        url: a['url'] as string,
        extension: (a['extension'] as string) ?? null,
        size: (a['size'] as number) ?? null,
      })),
      hasDetail: Boolean(r['has_detail']),
      feedbackCount: Number(r['feedback_count'] ?? 0),
    }
  })
}

/** Zápis, ktorý vie návštevník zrušiť. `null`, ak ho už skôr vytvoril niekto iný. */
export interface NoticeAttendance {
  id: number | null
  token: string | null
  streamUrl?: string | null
}

/** „Prídem" / „Mám záujem" — stačí meno; prihlásenému ho doplní server z účtu. */
export async function attendNotice(
  eventId: number,
  payload: { name?: string; email?: string; website?: string },
): Promise<NoticeAttendance> {
  const { data } = await http.post(`/events/${eventId}/attendance`, payload)

  return {
    id: data.id ?? null,
    token: data.token ?? null,
    streamUrl: (data.stream_url as string) ?? null,
  }
}

export async function submitNoticeFeedback(
  eventId: number,
  payload: { rating: number; comment?: string; name?: string; website?: string },
): Promise<{ id: number; rating: number }> {
  const { data } = await http.post(`/events/${eventId}/feedback`, payload)

  return { id: data.id as number, rating: data.rating as number }
}

export async function cancelNoticeAttendance(eventId: number, attendance: NoticeAttendance): Promise<void> {
  await http.delete(`/events/${eventId}/attendance/${attendance.id}`, { data: { token: attendance.token } })
}

export function noticeCalendarUrl(eventId: number): string {
  return `${(http.defaults.baseURL ?? '').replace(/\/$/, '')}/events/${eventId}/calendar.ics`
}
