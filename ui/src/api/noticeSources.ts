import http from './index'
import type { BulletinItem } from './bulletin'
import { mapBulletinItem } from './bulletin'

/** Web organizácie, z ktorého super-admin na požiadanie načíta oznamy. */
export interface NoticeSource {
  id: number
  canal: { id: number; name: string }
  url: string
  note: string | null
  auto: boolean
  approvedAt: string | null
  pausedAt: string | null
  /** Počet položiek čakajúcich na schválenie. */
  pending: number
  upcomingNotices: number
  loadedAt: string | null
  publishedAt: string | null
  lastError: string | null
  lastCheckedAt: string | null
  lastChangedAt: string | null
  /** Odhad z histórie denných kontrol; null, kým nie je dosť zmien. */
  estimatedIntervalDays: number | null
  /** Posledný dokument, ktorý na stránke pribudol (AI ho nečíta). */
  newDocumentUrl: string | null
  newDocumentAt: string | null
  usage: { calls: number; tokens: number; costUsd: number }
}

const BASE = '/admin/notice-sources'

export async function listNoticeSources(): Promise<NoticeSource[]> {
  const { data } = await http.get(BASE)

  return data.data as NoticeSource[]
}

export async function createNoticeSource(canalId: number, url: string, note: string): Promise<void> {
  await http.post(BASE, { canal_id: canalId, url, note: note || null })
}

export async function updateNoticeSource(id: number, url: string, note: string): Promise<void> {
  await http.put(`${BASE}/${id}`, { url, note: note || null })
}

export async function deleteNoticeSource(id: number): Promise<void> {
  await http.delete(`${BASE}/${id}`)
}

export async function approveNoticeSource(id: number): Promise<void> {
  await http.post(`${BASE}/${id}/approve`)
}

export async function pauseNoticeSource(id: number): Promise<void> {
  await http.post(`${BASE}/${id}/pause`)
}

export type AssessmentVerdict = 'worthwhile' | 'not_worthwhile' | 'inactive' | 'unreachable'

export interface NoticeSourceAssessmentRow {
  id: number
  canal: { id: number; name: string }
  website: string
  verdict: AssessmentVerdict
  sourceUrl: string | null
  reason: string | null
  attempts: number
  assessedAt: string | null
  nextReviewAt: string | null
  hasSource: boolean
}

export interface NoticeSourceAssessmentsResponse {
  data: NoticeSourceAssessmentRow[]
  counts: {
    total: number
    worthwhile: number
    not_worthwhile: number
    inactive: number
    unreachable: number
  }
  meta: { current_page: number; last_page: number; total: number }
}

export async function listNoticeSourceAssessments(params: {
  verdict?: string
  search?: string
  page?: number
} = {}): Promise<NoticeSourceAssessmentsResponse> {
  const { data } = await http.get(`${BASE}/assessments`, { params })

  return data as NoticeSourceAssessmentsResponse
}

export interface UploadedNoticeRow {
  id: number
  name: string
  canal: { id: number; name: string }
  status: string
  startAt: string | null
  endAt: string | null
  publishedAt: string | null
  createdAt: string | null
  sourceUrl: string | null
  sourceLabel: string | null
  place: string | null
}

export interface UploadedNoticesResponse {
  data: UploadedNoticeRow[]
  meta: { current_page: number; last_page: number; total: number }
}

export async function listUploadedNotices(params: {
  search?: string
  page?: number
} = {}): Promise<UploadedNoticesResponse> {
  const { data } = await http.get(`${BASE}/notices`, { params })

  return data as UploadedNoticesResponse
}

/** Jednorazové načítanie webu (volá AI). Vracia počet nájdených termínov. */
export async function loadNoticeSource(id: number): Promise<number> {
  const { data } = await http.post(`${BASE}/${id}/load`, {}, { timeout: 240000 })

  return data.found as number
}

export async function getNoticeDraft(id: number): Promise<{ url: string; title: string | null; items: BulletinItem[] }> {
  const { data } = await http.get(`${BASE}/${id}`)

  return {
    url: data.url as string,
    title: (data.title as string) ?? null,
    items: (data.items as Record<string, unknown>[]).map(mapBulletinItem),
  }
}
