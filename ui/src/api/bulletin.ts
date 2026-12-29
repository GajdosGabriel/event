import http from './index'
import type { NoticeRsvp } from './notices'

export type BulletinScope = 'dashboard' | 'admin'

/** Položka rozboru informačného listu — pred zverejnením ju človek upraví. */
export interface BulletinItem {
  name: string
  date: string
  time: string | null
  endDate: string | null
  note: string | null
  place: string | null
  category: string
  rsvp: NoticeRsvp
  streamUrl?: string | null
  recordingUrl?: string | null
  requireAttendance?: boolean
  enableQuestions?: boolean
  warnings: string[]
  existingId: number | null
}

const baseUrl = (scope: BulletinScope, canalId: number) => `/${scope}/canals/${canalId}/bulletin`

export type BulletinInput = { file: File } | { url: string } | { text: string }

export async function analyzeBulletin(scope: BulletinScope, canalId: number, input: BulletinInput): Promise<{ title: string | null; items: BulletinItem[] }> {
  let body: FormData | BulletinInput = input

  if ('file' in input) {
    body = new FormData()
    body.append('file', input.file)
  }

  const { data } = await http.post(`${baseUrl(scope, canalId)}/analyze`, body, {
    headers: { 'Content-Type': 'file' in input ? 'multipart/form-data' : 'application/json' },
    // Dlhý list číta model aj vyše minúty.
    timeout: 240000,
  })

  return {
    title: (data.title as string) ?? null,
    items: (data.items as Record<string, unknown>[]).map(mapBulletinItem),
  }
}

export function mapBulletinItem(r: Record<string, unknown>): BulletinItem {
  return {
    name: r['name'] as string,
    date: r['date'] as string,
    time: (r['time'] as string) ?? null,
    endDate: (r['end_date'] as string) ?? null,
    note: (r['note'] as string) ?? null,
    place: (r['place'] as string) ?? null,
    category: r['category'] as string,
    rsvp: (r['rsvp'] as NoticeRsvp) ?? 'attend',
    streamUrl: (r['stream_url'] as string) ?? null,
    recordingUrl: (r['recording_url'] as string) ?? null,
    requireAttendance: Boolean(r['require_attendance']),
    enableQuestions: Boolean(r['enable_questions']),
    warnings: (r['warnings'] as string[]) ?? [],
    existingId: (r['existing_id'] as number) ?? null,
  }
}

export async function publishBulletin(
  scope: BulletinScope,
  canalId: number,
  items: BulletinItem[],
  source: { label: string; url: string; noticeSourceId?: number },
): Promise<{ created: number; updated: number }> {
  const { data } = await http.post(`${baseUrl(scope, canalId)}/publish`, {
    notice_source_id: source.noticeSourceId ?? null,
    source_label: source.label || null,
    source_url: source.url || null,
    items: items.map(i => ({
      name: i.name,
      date: i.date,
      time: i.time || null,
      end_date: i.endDate || null,
      note: i.note || null,
      place: i.place || null,
      category: i.category,
      rsvp: i.rsvp,
      stream_url: i.streamUrl?.trim() || null,
      recording_url: i.recordingUrl?.trim() || null,
      require_attendance: Boolean(i.requireAttendance),
      enable_questions: Boolean(i.enableQuestions),
      existing_id: i.existingId,
    })),
  })

  return { created: data.created as number, updated: data.updated as number }
}
