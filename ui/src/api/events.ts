import http, { BASE_URL } from './index'
import { mapAttributeIssues } from './attributeIssues'
import { mapEventPerson } from './persons'
import { fmtEventRange } from '@/utils/dateFormat'
import type { EventItem, EventTicketCta, FilterParams, PaginatedResponse, MunicipalityOverviewItem } from '@/types'

type Scope = 'public' | 'dashboard' | 'admin'

/** Podujatie ako bod na mape — len to, čo mapa ukáže, nie celý EventResource. */
export interface EventMapPoint {
  id: number
  name: string
  slug: string | null
  startAt: string | null
  endAt: string | null
  dateRangeLabel: string | null
  venue: { name: string | null; latitude: number | string | null; longitude: number | string | null; country?: string | null } | null
}

/** Celý výsledok verejného filtra bez stránkovania (`GET /events/map`). */
export async function indexEventMapPoints(params: FilterParams): Promise<{ data: EventMapPoint[]; total: number }> {
  const { data } = await http.get('/events/map', { params })
  const items = (data.data ?? []) as Record<string, unknown>[]
  return {
    data: items.map((raw) => ({
      id: raw['id'] as number,
      name: raw['name'] as string,
      slug: (raw['slug'] as string) ?? null,
      startAt: (raw['start_at'] as string) ?? null,
      endAt: (raw['end_at'] as string) ?? null,
      dateRangeLabel: (raw['date_range_label'] as string) ?? null,
      venue: (raw['venue'] as EventMapPoint['venue']) ?? null,
    })),
    total: (data.meta?.total as number) ?? items.length,
  }
}

function baseUrl(scope: Scope) {
  if (scope === 'public') return '/events'
  if (scope === 'admin') return '/admin/events'
  return '/dashboard/events'
}

/**
 * Práva podujatia vo vnorených zoznamoch (detail miesta, detail kanála). Tie
 * zoznamy nesú len zopár stĺpcov, nie celý EventResource — ale menu akcií nad
 * nimi musí ponúkať presne to, čo policy povolí, tak isto ako výpis podujatí.
 */
export interface NestedEventPermissions {
  view: boolean
  update: boolean
}

/** `undefined` = odpoveď práva neniesla (verejný výpis) — menu sa nekreslí. */
export function mapNestedEventPermissions(raw: unknown): NestedEventPermissions | undefined {
  if (!raw || typeof raw !== 'object') return undefined
  const p = raw as Record<string, unknown>
  return { view: Boolean(p['view']), update: Boolean(p['update']) }
}

/**
 * `ticket_cta` z ktorejkoľvek odpovede s podujatím (výpis, kanál, miesto).
 * Neznámy druh sa zahodí — karta radšej nič, než tlačidlo bez významu.
 */
export function mapTicketCta(raw: unknown): EventTicketCta | null {
  if (!raw || typeof raw !== 'object') return null
  const c = raw as Record<string, unknown>
  if (c['kind'] !== 'buy' && c['kind'] !== 'reserve') return null
  return { kind: c['kind'], label: String(c['label'] ?? '') }
}


/**
 * Exportované kvôli vnoreným podujatiam v iných odpovediach (objednávka nesie
 * `event`). Bez toho si ich volajúci pretypovával priamo z raw dát a
 * camelCase polia — `dateRangeLabel` a spol. — zostali nevyplnené.
 */
export function mapEvent(raw: Record<string, unknown>): EventItem {
  const canal = (raw['canal'] as { id: number; name: string } | null) ?? null
  const startAt = (raw['start_at'] as string) ?? null
  const endAt = (raw['end_at'] as string) ?? null
  const primaryImage = raw['primary_image'] as Record<string, string> | null
  return {
    format: (raw['format'] as string) ?? 'event',
    id: raw['id'] as number,
    canalId: (raw['canal_id'] as number) ?? null,
    canalName: canal?.name ?? (raw['canal_name'] as string) ?? '',
    municipalityId: (raw['municipality_id'] as number) ?? null,
    venueId: (raw['venue_id'] as number) ?? null,
    name: raw['name'] as string,
    slug: (raw['slug'] as string) ?? '',
    body: (raw['body'] as string) ?? null,
    status: (raw['status'] as EventItem['status']) ?? 'draft',
    startAt,
    endAt,
    // Detail (`toArray`, nie EventResource) label neposiela — bez času by
    // hlavička aj spodný pruh ukazovali len dátum.
    dateRangeLabel: (raw['date_range_label'] as string) ?? fmtEventRange(startAt, endAt),
    seriesId: (raw['series_id'] as number) ?? null,
    // Vo výpise ich prilepí withCount, na detaile nie sú — vtedy null,
    // aby sa dalo odlíšiť „séria bez ďalších termínov" od „nevieme".
    seriesUpcomingCount: raw['series_upcoming_count'] === undefined
      ? null
      : Number(raw['series_upcoming_count']),
    seriesOccurrences: ((raw['series_occurrences'] as Record<string, unknown>[] | undefined) ?? []).map((item) => ({
      id: item['id'] as number,
      name: item['name'] as string,
      slug: (item['slug'] as string) ?? null,
      startAt: (item['start_at'] as string) ?? null,
      endAt: (item['end_at'] as string) ?? null,
      dateRangeLabel: (item['date_range_label'] as string) ?? null,
      url: (item['url'] as string) ?? null,
    })),
    persons: ((raw['persons'] as Record<string, unknown>[] | undefined) ?? []).map(mapEventPerson),
    registrationDeadlineAt: (raw['registration_deadline_at'] as string) ?? null,
    ticketsEnabled: Boolean(raw['tickets_enabled']),
    reservable: Boolean(raw['reservable'] ?? raw['tickets_enabled']),
    ticketCta: mapTicketCta(raw['ticket_cta']),
    workshopLockOnStart: raw['workshop_lock_on_start'] === undefined ? true : Boolean(raw['workshop_lock_on_start']),
    reminderHoursBefore: (raw['reminder_hours_before'] as number) ?? null,
    reminderSentAt: (raw['reminder_sent_at'] as string) ?? null,
    priceAmount: (raw['price_amount'] as number) ?? null,
    priceCurrency: (raw['price_currency'] as string) ?? null,
    publishedAt: (raw['published_at'] as string) ?? null,
    publishAt: (raw['publish_at'] as string) ?? null,
    deletedAt: (raw['deleted_at'] as string) ?? null,
    createdAt: (raw['created_at'] as string) ?? null,
    updatedAt: (raw['updated_at'] as string) ?? null,
    website: (raw['website'] as string) ?? null,
    noticeStreamUrl: (raw['notice_stream_url'] as string) ?? null,
    noticeRecordingUrl: (raw['notice_recording_url'] as string) ?? null,
    noticeRequireAttendance: Boolean(raw['notice_require_attendance']),
    locationName: (raw['location_name'] as string) ?? null,
    street: (raw['street'] as string) ?? null,
    postcode: (raw['postcode'] as string) ?? null,
    country: (raw['country'] as string) ?? null,
    latitude: (raw['latitude'] as number) ?? null,
    longitude: (raw['longitude'] as number) ?? null,
    imageUrl: (raw['image_url'] as string) ?? primaryImage?.['thumb'] ?? (raw['thumb_image'] as string) ?? null,
    imageUrlLarge: (raw['image_url_large'] as string) ?? primaryImage?.['large'] ?? null,
    uploadedFiles: (raw['uploaded_files'] as EventItem['uploadedFiles']) ?? [],
    phone: (raw['phone'] as string) ?? null,
    email: (raw['email'] as string) ?? null,
    additionalEmails: (raw['additional_emails'] as string[] | null) ?? [],
    additionalPhones: (raw['additional_phones'] as string[] | null) ?? [],
    attributeIssues: mapAttributeIssues(raw['attribute_issues']),
    contactable: Boolean(raw['contactable']),
    // Len verejný detail; vo výpisoch odkazy nie sú a tlačidlo sa nekreslí.
    calendarLinks: (raw['calendar_links'] as EventItem['calendarLinks']) ?? null,
    permissions: (() => {
      const p = (raw['permissions'] as Record<string, boolean>) ?? {}
      return {
        view: p['view'] ?? true,
        update: p['update'] ?? false,
        publish: p['publish'] ?? false,
        unpublish: p['unpublish'] ?? false,
        delete: p['delete'] ?? false,
        archive: p['archive'] ?? false,
        // Bez tohto kľúča by detail archivovaného podujatia neponúkol jedinú
        // cestu späť z archívu — právo chodí, len sa sem nemapovalo.
        unarchive: p['unarchive'] ?? false,
        duplicate: p['duplicate'] ?? false,
        restore: p['restore'] ?? false,
        viewTickets: p['view_tickets'] ?? false,
        checkin: p['checkin'] ?? false,
      }
    })(),
    allowedStatuses: (raw['allowed_statuses'] as EventItem['allowedStatuses']) ?? [],
    ticketTypeKindOptions: (raw['ticket_type_kind_options'] as EventItem['ticketTypeKindOptions']) ?? [],
    ticketTypeLabels: (raw['ticket_type_labels'] as EventItem['ticketTypeLabels']) ?? {},
    municipality: (raw['municipality'] as EventItem['municipality']) ?? null,
    canal,
    venue: (() => {
      const v = raw['venue'] as Record<string, unknown> | null
      if (!v) return null
      return {
        id: v['id'] as number,
        name: v['name'] as string,
        street: (v['street'] as string) ?? null,
        postcode: (v['postcode'] as string) ?? null,
        latitude: (v['latitude'] as string) ?? null,
        longitude: (v['longitude'] as string) ?? null,
        phone: (v['phone'] as string) ?? null,
        website: (v['website'] as string) ?? null,
        openingHours: (v['opening_hours'] as Record<string, string | null>) ?? null,
        transitInfo: (v['transit_info'] as EventItem['venue'] extends infer V ? V extends { transitInfo?: infer T } ? T : never : never) ?? null,
      }
    })(),
    tags: (raw['tags'] as EventItem['tags']) ?? [],
    viewsCount: typeof raw['views_count'] === 'number' ? (raw['views_count'] as number) : null,
    viewsBySource: raw['views_by_source'] && typeof raw['views_by_source'] === 'object' && !Array.isArray(raw['views_by_source'])
      ? (raw['views_by_source'] as Record<string, number>)
      : {},
    uploadedImages: (() => {
      const files = raw['files'] as Record<string, unknown>[] | null
      if (!files?.length) {
        const pi = raw['primary_image'] as Record<string, string> | null
        if (pi?.['thumb']) return [{ thumb: pi['thumb'], large: pi['large'] ?? pi['thumb'], original: pi['original'] ?? pi['thumb'] }]
        return []
      }
      return files
        .filter((f) => (f['type'] as string) === 'image')
        .map((f) => ({
          thumb: (f['thumb_image_url'] as string) ?? (f['original_file_url'] as string) ?? '',
          large: (f['large_image_url'] as string) ?? (f['original_file_url'] as string) ?? '',
          original: (f['original_file_url'] as string) ?? '',
        }))
    })(),
  }
}

export async function showPublicEvent(id: number | string): Promise<EventItem> {
  const { data } = await http.get(`/events/${id}`)
  return mapEvent((data.data ?? data) as Record<string, unknown>)
}

export async function indexEvents(scope: Scope, params?: FilterParams & { page?: number }): Promise<PaginatedResponse<EventItem>> {
  const { data } = await http.get(baseUrl(scope), { params })
  const items = (data.data ?? data) as Record<string, unknown>[]
  return {
    data: items.map(mapEvent),
    meta: data.meta ?? { current_page: 1, last_page: 1, per_page: 15, total: items.length },
  }
}

export async function showEvent(scope: Exclude<Scope, 'public'>, id: number): Promise<EventItem> {
  const { data } = await http.get(`${baseUrl(scope)}/${id}`)
  return mapEvent((data.data ?? data) as Record<string, unknown>)
}

export async function createEvent(payload: FormData | Record<string, unknown>, scope: Exclude<Scope, 'public'> = 'dashboard'): Promise<EventItem> {
  const { data } = await http.post(baseUrl(scope), payload)
  return mapEvent((data.data ?? data) as Record<string, unknown>)
}

export async function updateEvent(id: number, payload: FormData | Record<string, unknown>, scope: Exclude<Scope, 'public'> = 'dashboard'): Promise<EventItem> {
  const isForm = payload instanceof FormData
  if (isForm) payload.append('_method', 'PUT')
  const { data } = isForm
    ? await http.post(`${baseUrl(scope)}/${id}`, payload)
    : await http.put(`${baseUrl(scope)}/${id}`, payload)
  return mapEvent((data.data ?? data) as Record<string, unknown>)
}

export async function deleteEvent(id: number, scope: Exclude<Scope, 'public'> = 'dashboard'): Promise<void> {
  await http.delete(`${baseUrl(scope)}/${id}`)
}

export async function restoreEvent(id: number): Promise<void> {
  await http.post(`${baseUrl('dashboard')}/${id}/restore`)
}

export async function publishEvent(id: number, published: boolean): Promise<void> {
  await http.post(`${baseUrl('dashboard')}/${id}/publish`, { published })
}

/** Jeden termín série tak, ako ho vracia dashboard. */
export interface SeriesOccurrenceRow {
  id: number
  name: string
  startAt: string | null
  endAt: string | null
  dateRangeLabel: string | null
  status: string
  isCurrent: boolean
}

function mapOccurrence(raw: Record<string, unknown>): SeriesOccurrenceRow {
  return {
    id: raw['id'] as number,
    name: raw['name'] as string,
    startAt: (raw['start_at'] as string) ?? null,
    endAt: (raw['end_at'] as string) ?? null,
    dateRangeLabel: (raw['date_range_label'] as string) ?? null,
    status: (raw['status'] as string) ?? 'draft',
    isCurrent: Boolean(raw['is_current']),
  }
}

/** Termíny série vrátane tohto podujatia. Prázdne, keď do série nepatrí. */
export async function eventOccurrences(id: number): Promise<SeriesOccurrenceRow[]> {
  const { data } = await http.get(`/dashboard/events/${id}/occurrences`)
  return ((data.data ?? []) as Record<string, unknown>[]).map(mapOccurrence)
}

/**
 * Pridá ďalší termín. Prvé volanie sériu založí a zaradí do nej aj zdrojové
 * podujatie; nový termín vzniká ako koncept.
 */
export async function addEventOccurrence(
  id: number,
  payload: { start_at?: string | null; end_at?: string | null } = {},
): Promise<EventItem> {
  const { data } = await http.post(`/dashboard/events/${id}/occurrences`, payload)
  return mapEvent((data.data ?? data) as Record<string, unknown>)
}

/** Vyradí termín zo série; podujatie zostáva. */
export async function detachEventFromSeries(id: number): Promise<void> {
  await http.delete(`/dashboard/events/${id}/series`)
}

export async function duplicateEvent(id: number, scope: Exclude<Scope, 'public'> = 'dashboard'): Promise<EventItem> {
  const { data } = await http.post(`${baseUrl(scope)}/${id}/duplicate`)
  return mapEvent((data.data ?? data) as Record<string, unknown>)
}

export async function detectEventFromText(text: string): Promise<Record<string, unknown>> {
  const { data } = await http.post('/dashboard/events/detect-from-text', { text })
  return data as Record<string, unknown>
}

// Vylepšenie textu už nie je vecou podujatia — ten istý panel obsluhuje aj
// miesto a kanál cez spoločný endpoint, viď `@/api/ai`.

export async function runAdminTool(tool: 'ai-detector' | 'archive-events' | 'merge-duplicates', options?: Record<string, unknown>): Promise<{ success: boolean; output: string }> {
  const { data } = await http.post(`/admin/tools/${tool}`, options ?? {})
  return data as { success: boolean; output: string }
}

export interface ToolRunStatus {
  run_id: string
  tool: string
  status: 'queued' | 'running' | 'done' | 'failed'
  output: string
  queued_at?: string | null
  started_at?: string | null
  finished_at?: string | null
}

export async function startEventImport(options: Record<string, unknown>): Promise<{ run_id: string }> {
  const { data } = await http.post('/admin/tools/import-events', options)
  return data as { run_id: string }
}

export async function getEventImportStatus(runId: string): Promise<ToolRunStatus> {
  const { data } = await http.get(`/admin/tools/import-events/runs/${runId}`)
  return data as ToolRunStatus
}

export async function municipalitiesOverview(scope: Scope): Promise<MunicipalityOverviewItem[]> {
  const url = scope === 'public'
    ? '/events/municipalities-overview'
    : `/${scope === 'admin' ? 'admin' : 'dashboard'}/events/municipalities-overview`
  const { data } = await http.get(url)
  return (data.data ?? data) as MunicipalityOverviewItem[]
}

/**
 * QR kód pozvánky na akciu. Obyčajné odkazy pre `<img>` a `<a download>`,
 * mimo axiosu — rovnaký vzor ako `boardQrUrl` pri nástenke otázok.
 */
export function eventQrPngUrl(id: number, options: { size?: number; download?: boolean } = {}): string {
  const params = new URLSearchParams({ size: String(options.size ?? 1200) })
  if (options.download) params.set('download', '1')

  return `${BASE_URL}/events/${id}/qr.png?${params.toString()}`
}

export function eventQrSvgUrl(id: number): string {
  return `${BASE_URL}/events/${id}/qr.svg?download=1`
}

/** Formáty a motívy pozvánky — zrkadlo SlideVariant::inviteValues() a SlideTheme. */
export type EventInviteVariant = 'square' | 'story' | 'slide' | 'poster'
export type EventInviteTheme = 'dark' | 'light' | 'bold'

/**
 * Pozvánka s QR kódom. Jazyk ide do adresy, nie hlavičkou — `<img>`
 * a `<a download>` idú mimo axiosu (rovnako ako `slidePngUrl`).
 */
export function eventInvitePngUrl(
  id: number,
  options: { variant: EventInviteVariant; theme: EventInviteTheme; lang: string; download?: boolean },
): string {
  const params = new URLSearchParams({ variant: options.variant, theme: options.theme, lang: options.lang })
  if (options.download) params.set('download', '1')

  return `${BASE_URL}/events/${id}/invite.png?${params.toString()}`
}
