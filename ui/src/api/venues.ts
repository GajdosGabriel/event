import http from './index'
import { mapAttributeIssues } from './attributeIssues'
import { mapNestedEventPermissions, mapTicketCta, type NestedEventPermissions } from './events'
import type { VenueItem, EventTicketCta, FilterParams, PaginatedResponse, MunicipalityOverviewItem, CoordinatesSource } from '@/types'

type Scope = 'dashboard' | 'admin'

function baseUrl(scope: Scope) {
  return scope === 'admin' ? '/admin/venues' : '/dashboard/venues'
}

/**
 * Obec z odpovede. Dashboard aj admin ju posielajú cez VenueResource ako
 * `name`, staršie surové payloady nesú stĺpec `fullname` — bez oboch by na
 * detaile mesto ticho zmizlo.
 */
function mapMunicipality(raw: unknown): VenueItem['municipality'] {
  if (!raw || typeof raw !== 'object') return null
  const m = raw as Record<string, unknown>
  const name = (m['name'] as string) ?? (m['fullname'] as string) ?? null
  if (!name) return null
  return { id: m['id'] as number, name }
}

/** Správca miesta z `canals_list` — kanál s `is_owner`, inak null. */
function ownerCanalIdOf(list: unknown): number | null {
  const owner = (Array.isArray(list) ? list : []).find((c: Record<string, unknown>) => c['is_owner'])
  return owner ? (owner['id'] as number) : null
}

function mapVenue(raw: Record<string, unknown>): VenueItem {
  return {
    id: raw['id'] as number,
    canalId: (raw['canal_id'] as number) ?? null,
    ownerCanalId: ownerCanalIdOf(raw['canals_list']),
    manager: (raw['manager'] as VenueItem['manager']) ?? null,
    villageId: (raw['village_id'] as number) ?? null,
    name: raw['name'] as string,
    reused: raw['reused'] === true,
    filledFields: Array.isArray(raw['filled_fields']) ? (raw['filled_fields'] as string[]) : [],
    slug: (raw['slug'] as string) ?? '',
    street: (raw['street'] as string) ?? null,
    postcode: (raw['postcode'] as string) ?? null,
    body: (raw['body'] as string) ?? null,
    website: (raw['website'] as string) ?? null,
    email: (raw['email'] as string) ?? null,
    attributeIssues: mapAttributeIssues(raw['attribute_issues']),
    phone: (raw['phone'] as string) ?? null,
    country: (raw['country'] as string) ?? null,
    latitude: (raw['latitude'] as number) ?? null,
    longitude: (raw['longitude'] as number) ?? null,
    coordinatesSource: (raw['coordinates_source'] as VenueItem['coordinatesSource']) ?? null,
    transitInfo: (raw['transit_info'] as VenueItem['transitInfo']) ?? null,
    capacity: (raw['capacity'] as number) ?? null,
    openingHours: (raw['opening_hours'] as string) ?? null,
    category: (raw['category'] as string) ?? null,
    imageUrl: (raw['image_url'] as string) ?? ((raw['primary_image'] as Record<string,string>)?.['thumb']) ?? (raw['thumb_image'] as string) ?? null,
    status: (raw['status'] as VenueItem['status']) ?? 'draft',
    deletedAt: (raw['deleted_at'] as string) ?? null,
    createdAt: (raw['created_at'] as string) ?? '',
    updatedAt: (raw['updated_at'] as string) ?? '',
    uploadedFiles: (raw['uploaded_files'] as VenueItem['uploadedFiles']) ?? [],
    permissions: (raw['permissions'] as VenueItem['permissions']) ?? { view: true, update: false, delete: false, restore: false },
    unpublishBlockedReason: (raw['unpublish_blocked_reason'] as string) ?? null,
    allowedStatuses: (raw['allowed_statuses'] as VenueItem['allowedStatuses']) ?? [],
    municipality: mapMunicipality(raw['municipality']),
    canalsList: ((raw['canals_list'] as Record<string,unknown>[]) ?? []).map(c => ({ id: c['id'] as number, name: c['name'] as string, isOwner: c['is_owner'] as boolean })),
    contactable: Boolean(raw['contactable']),
  }
}

export async function indexVenues(scope: Scope, params?: FilterParams & { page?: number }): Promise<PaginatedResponse<VenueItem>> {
  const { data } = await http.get(baseUrl(scope), { params })
  const items = (data.data ?? data) as Record<string, unknown>[]
  return {
    data: items.map(mapVenue),
    meta: data.meta ?? { current_page: 1, last_page: 1, per_page: 15, total: items.length },
  }
}

export async function showVenue(scope: Scope, id: number): Promise<VenueItem> {
  const { data } = await http.get(`${baseUrl(scope)}/${id}`)
  return mapVenue((data.data ?? data) as Record<string, unknown>)
}

export interface VenueDirectoryItem {
  id: number
  name: string
  slug: string
  street: string | null
  municipalityName: string | null
  imageUrl: string | null
  upcomingEventsCount: number
}

export async function listPublicVenuesDirectory(params?: {
  q?: string
  page?: number
  per_page?: number
}): Promise<PaginatedResponse<VenueDirectoryItem>> {
  const { data } = await http.get('/venues/directory', { params })
  const items = (data.data ?? []) as Record<string, unknown>[]
  return {
    data: items.map((raw) => ({
      id: raw['id'] as number,
      name: raw['name'] as string,
      slug: (raw['slug'] as string) ?? '',
      street: (raw['street'] as string) ?? null,
      municipalityName: (raw['municipality_name'] as string) ?? null,
      imageUrl: (raw['image_url'] as string) ?? null,
      upcomingEventsCount: Number(raw['upcoming_events_count'] ?? 0),
    })),
    meta: data.meta ?? { current_page: 1, last_page: 1, per_page: 24, total: items.length },
  }
}

export async function showVenuePublic(id: number): Promise<VenueItem> {
  const { data } = await http.get(`/venues/${id}`)
  return mapVenue((data.data ?? data) as Record<string, unknown>)
}

// Zápis rešpektuje scope rovnako ako čítanie. Kým tu bol natvrdo dashboard,
// admin ukladal cudzie miesto cez endpoint, ktorý vyžaduje vlastníctvo cez
// kanál — a narazil na 403.
export async function createVenue(payload: FormData | Record<string, unknown>, scope: Scope = 'dashboard'): Promise<VenueItem> {
  const { data } = await http.post(baseUrl(scope), payload)
  return mapVenue((data.data ?? data) as Record<string, unknown>)
}

export async function updateVenue(id: number, payload: FormData | Record<string, unknown>, scope: Scope = 'dashboard'): Promise<VenueItem> {
  const isForm = payload instanceof FormData
  if (isForm) payload.append('_method', 'PUT')
  const { data } = isForm
    ? await http.post(`${baseUrl(scope)}/${id}`, payload)
    : await http.put(`${baseUrl(scope)}/${id}`, payload)
  return mapVenue((data.data ?? data) as Record<string, unknown>)
}

export async function deleteVenue(id: number, scope: Scope = 'dashboard'): Promise<void> {
  await http.delete(`${baseUrl(scope)}/${id}`)
}

export async function restoreVenue(id: number, scope: Scope = 'dashboard'): Promise<void> {
  await http.post(`${baseUrl(scope)}/${id}/restore`)
}

export async function detectVenue(
  name: string,
  city: string,
  country?: string,
): Promise<Record<string, unknown>> {
  const { data } = await http.post('/dashboard/venues/detect', { name, city, country })
  return data as Record<string, unknown>
}

// Geokódovanie adresy sa presťahovalo do `@/api/address` — endpoint je
// spoločný pre miesto aj kanál, tak ako editor adresy nad ním.

export interface VenueEventItem {
  id: number
  name: string
  slug: string | null
  startAt: string | null
  endAt: string | null
  status: string
  canalName: string | null
  imageUrl: string | null
  imageUrlLarge: string | null
  /** „Kúpiť lístok" / „Rezervovať" na karte — viď Event::ticketCta(). */
  ticketCta: EventTicketCta | null
  /** Čo s podujatím smie prihlásený používateľ; verejný výpis ich neposiela. */
  permissions?: NestedEventPermissions
}

function mapVenueEvent(r: Record<string, unknown>): VenueEventItem {
  return {
    id: r['id'] as number,
    name: r['name'] as string,
    slug: (r['slug'] as string) ?? null,
    startAt: (r['start_at'] as string) ?? null,
    endAt: (r['end_at'] as string) ?? null,
    status: (r['status'] as string) ?? 'draft',
    canalName: (r['canal_name'] as string) ?? null,
    imageUrl: (r['image_url'] as string) ?? null,
    imageUrlLarge: (r['image_url_large'] as string) ?? null,
    ticketCta: mapTicketCta(r['ticket_cta']),
    permissions: mapNestedEventPermissions(r['permissions']),
  }
}

export async function listVenueEvents(scope: Scope | 'public', venueId: number): Promise<VenueEventItem[]> {
  const url = scope === 'public' ? `/venues/${venueId}/events` : `${baseUrl(scope as Scope)}/${venueId}/events`
  const { data } = await http.get(url)
  return ((data.data ?? data) as Record<string, unknown>[]).map(mapVenueEvent)
}

export async function venuesMunicipalitiesOverview(scope: Scope): Promise<MunicipalityOverviewItem[]> {
  const url = `/${scope === 'admin' ? 'admin' : 'dashboard'}/venues/municipalities-overview`
  const { data } = await http.get(url)
  return (data.data ?? data) as MunicipalityOverviewItem[]
}
