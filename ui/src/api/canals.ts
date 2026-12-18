import http from './index'
import { mapAttributeIssues } from './attributeIssues'
import { mapNestedEventPermissions, mapTicketCta, type NestedEventPermissions } from './events'
import type { CanalItem, EventTicketCta, FilterParams, PaginatedResponse, MunicipalityOverviewItem } from '@/types'

type Scope = 'dashboard' | 'admin'

function baseUrl(scope: Scope) {
  return scope === 'admin' ? '/admin/canals' : '/dashboard/canals'
}

function mapOrigin(value: unknown): CanalItem['origin'] {
  if (!value || typeof value !== 'object') return null
  const o = value as Record<string, unknown>
  const by = o['claimed_by'] as Record<string, unknown> | null

  return {
    source: (o['source'] as NonNullable<CanalItem['origin']>['source']) ?? null,
    createdAt: (o['created_at'] as string) ?? null,
    claimedAt: (o['claimed_at'] as string) ?? null,
    claimedBy: by ? { id: by['id'] as number, name: by['name'] as string } : null,
  }
}

function mapCanal(raw: Record<string, unknown>): CanalItem {
  return {
    id: raw['id'] as number,
    municipalityId: (raw['municipality_id'] as number) ?? null,
    venueId: (raw['venue_id'] as number) ?? null,
    identityMode: (raw['identity_mode'] as CanalItem['identityMode']) ?? 'organization',
    identityModeLabel: (raw['identity_mode_label'] as string) ?? null,
    name: raw['name'] as string,
    slug: (raw['slug'] as string) ?? '',
    titlePrefix: (raw['title_prefix'] as string) ?? null,
    titleSuffix: (raw['title_suffix'] as string) ?? null,
    email: (raw['email'] as string) ?? null,
    emailVerifiedAt: (raw['email_verified_at'] as string) ?? null,
    // Len super-admin — inak pole v odpovedi chýba a formulár prepínač neukáže.
    eventOfferDisabled: typeof raw['event_offer_disabled'] === 'boolean' ? raw['event_offer_disabled'] : undefined,
    eventOfferDomainExcluded: raw['event_offer_domain_excluded'] === true,
    emails: ((raw['emails'] as Record<string, unknown>[]) ?? []).map(e => ({
      email: e['email'] as string,
      isPrimary: Boolean(e['is_primary']),
      status: (e['status'] as CanalItem['emails'][number]['status']) ?? 'unverified',
      pending: Boolean(e['pending']),
      pendingPrimary: Boolean(e['pending_primary']),
      bouncedAt: (e['bounced_at'] as string) ?? null,
      bounceReason: (e['bounce_reason'] as string) ?? null,
    })),
    attributeIssues: mapAttributeIssues(raw['attribute_issues']),
    phone: (raw['phone'] as string) ?? null,
    body: (raw['body'] as string) ?? null,
    imageUrl: (raw['image_url'] as string) ?? ((raw['primary_image'] as Record<string,string>)?.['thumb']) ?? (raw['thumb_image'] as string) ?? null,
    publishedAt: (raw['published_at'] as string) ?? null,
    status: (raw['status'] as CanalItem['status']) ?? 'draft',
    website: (raw['website'] as string) ?? null,
    street: (raw['street'] as string) ?? null,
    postcode: (raw['postcode'] as string) ?? null,
    country: (raw['country'] as string) ?? null,
    latitude: raw['latitude'] != null ? Number(raw['latitude']) : null,
    longitude: raw['longitude'] != null ? Number(raw['longitude']) : null,
    coordinatesSource: (raw['coordinates_source'] as CanalItem['coordinatesSource']) ?? null,
    deletedAt: (raw['deleted_at'] as string) ?? null,
    createdAt: (raw['created_at'] as string) ?? '',
    updatedAt: (raw['updated_at'] as string) ?? '',
    uploadedFiles: (raw['uploaded_files'] as CanalItem['uploadedFiles']) ?? [],
    permissions: (raw['permissions'] as CanalItem['permissions']) ?? { view: true, update: false, delete: false, restore: false },
    unpublishBlockedReason: (raw['unpublish_blocked_reason'] as string) ?? null,
    allowedStatuses: (raw['allowed_statuses'] as CanalItem['allowedStatuses']) ?? [],
    municipality: raw['municipality'] ? { id: (raw['municipality'] as Record<string,unknown>)['id'] as number, name: (raw['municipality'] as Record<string,unknown>)['name'] as string } : null,
    organization: raw['organization'] ? { id: (raw['organization'] as Record<string,unknown>)['id'] as number, name: (raw['organization'] as Record<string,unknown>)['name'] as string } : null,
    venuesList: ((raw['venues_list'] as Record<string,unknown>[]) ?? []).map(v => ({ id: v['id'] as number, name: v['name'] as string, isOwner: v['is_owner'] as boolean })),
    membersList: ((raw['members_list'] as Record<string,unknown>[]) ?? []).map(u => ({ id: u['id'] as number, name: u['name'] as string, isOwner: u['is_owner'] as boolean, roleLabel: (u['role_label'] as string) ?? null, isPrimary: Boolean(u['is_primary']) })),
    origin: mapOrigin(raw['origin']),
    contactable: Boolean(raw['contactable']),
    claimable: Boolean(raw['claimable']),
    claimContact: Boolean(raw['claim_contact']),
    logoImageUrl: (raw['logo_image'] as string) ?? null,
    heroImageUrl: (raw['hero_image'] as string) ?? null,
    galleryCount: Number(raw['gallery_count'] ?? 0),
  }
}

export interface CanalEventItem {
  id: number
  name: string
  slug: string | null
  startAt: string | null
  endAt: string | null
  status: string
  imageUrl: string | null
  imageUrlLarge: string | null
  /** „Kúpiť lístok" / „Rezervovať" na karte — viď Event::ticketCta(). */
  ticketCta: EventTicketCta | null
  /** Čo s podujatím smie prihlásený používateľ; verejný výpis ich neposiela. */
  permissions?: NestedEventPermissions
}

export interface CanalDirectoryItem {
  id: number
  name: string
  slug: string
  municipalityName: string | null
  imageUrl: string | null
  upcomingEventsCount: number
  noticesCount: number
}

export async function listPublicCanalsDirectory(params?: {
  q?: string
  municipality_slug?: string
  has_notices?: boolean
  page?: number
  per_page?: number
}): Promise<PaginatedResponse<CanalDirectoryItem>> {
  const { data } = await http.get('/canals/directory', {
    params: {
      ...params,
      has_notices: params?.has_notices ? 1 : undefined,
    },
  })
  const items = (data.data ?? []) as Record<string, unknown>[]
  return {
    data: items.map((raw) => ({
      id: raw['id'] as number,
      name: raw['name'] as string,
      slug: (raw['slug'] as string) ?? '',
      municipalityName: (raw['municipality_name'] as string) ?? null,
      imageUrl: (raw['image_url'] as string) ?? null,
      upcomingEventsCount: Number(raw['upcoming_events_count'] ?? 0),
      noticesCount: Number(raw['notices_count'] ?? 0),
    })),
    meta: data.meta ?? { current_page: 1, last_page: 1, per_page: 24, total: items.length },
  }
}

export async function listCanalEvents(scope: Scope | 'public', canalId: number): Promise<CanalEventItem[]> {
  const url = scope === 'public' ? `/canals/${canalId}/events` : `${baseUrl(scope)}/${canalId}/events`
  const { data } = await http.get(url)
  return ((data.data ?? data) as Record<string, unknown>[]).map(r => ({
    id: r['id'] as number,
    name: r['name'] as string,
    slug: (r['slug'] as string) ?? null,
    startAt: (r['start_at'] as string) ?? null,
    endAt: (r['end_at'] as string) ?? null,
    status: (r['status'] as string) ?? 'draft',
    imageUrl: (r['image_url'] as string) ?? null,
    imageUrlLarge: (r['image_url_large'] as string) ?? null,
    ticketCta: mapTicketCta(r['ticket_cta']),
    permissions: mapNestedEventPermissions(r['permissions']),
  }))
}

export async function indexCanals(scope: Scope, params?: FilterParams & { page?: number }): Promise<PaginatedResponse<CanalItem>> {
  const { data } = await http.get(baseUrl(scope), { params })
  const items = (data.data ?? data) as Record<string, unknown>[]
  return {
    data: items.map(mapCanal),
    meta: data.meta ?? { current_page: 1, last_page: 1, per_page: 15, total: items.length },
  }
}

export async function showCanal(scope: Scope, id: number): Promise<CanalItem> {
  const { data } = await http.get(`${baseUrl(scope)}/${id}`)
  return mapCanal((data.data ?? data) as Record<string, unknown>)
}

export async function showCanalPublic(id: number): Promise<CanalItem> {
  const { data } = await http.get(`/canals/${id}`)
  return mapCanal((data.data ?? data) as Record<string, unknown>)
}

/** Verejné hľadanie organizátora podľa názvu. */
export async function searchCanalsPublic(search: string): Promise<{ id: number; name: string; slug: string | null }[]> {
  const { data } = await http.get('/canals', { params: { search } })
  return (data.data as Record<string, unknown>[]).map(r => ({
    id: r['id'] as number,
    name: r['name'] as string,
    slug: (r['slug'] as string) ?? null,
  }))
}

// Zápis rešpektuje scope rovnako ako čítanie — viď rovnaký komentár vo venues.ts.
export async function createCanal(payload: FormData | Record<string, unknown>, scope: Scope = 'dashboard'): Promise<CanalItem> {
  const { data } = await http.post(baseUrl(scope), payload)
  return mapCanal((data.data ?? data) as Record<string, unknown>)
}

export async function updateCanal(id: number, payload: FormData | Record<string, unknown>, scope: Scope = 'dashboard'): Promise<CanalItem> {
  const isForm = payload instanceof FormData
  if (isForm) payload.append('_method', 'PUT')
  const { data } = isForm
    ? await http.post(`${baseUrl(scope)}/${id}`, payload)
    : await http.put(`${baseUrl(scope)}/${id}`, payload)
  return mapCanal((data.data ?? data) as Record<string, unknown>)
}

/** Odkaz na potvrdenie čakajúcej adresy kanála znova (len dashboard — super-admin ju mení hneď). */
export async function resendCanalEmailVerification(id: number, email: string): Promise<void> {
  await http.post(`/dashboard/canals/${id}/emails/verification`, { email })
}

export async function deleteCanal(id: number, scope: Scope = 'dashboard'): Promise<void> {
  await http.delete(`${baseUrl(scope)}/${id}`)
}

export async function restoreCanal(id: number, scope: Scope = 'dashboard'): Promise<void> {
  await http.post(`${baseUrl(scope)}/${id}/restore`)
}

export async function publishCanal(id: number, published: boolean, scope: Scope = 'dashboard'): Promise<void> {
  await http.post(`${baseUrl(scope)}/${id}/publish`, { published })
}

export async function canalsMunicipalitiesOverview(scope: Scope): Promise<MunicipalityOverviewItem[]> {
  const url = `/${scope === 'admin' ? 'admin' : 'dashboard'}/canals/municipalities-overview`
  const { data } = await http.get(url)
  return (data.data ?? data) as MunicipalityOverviewItem[]
}

export type CanalLookupKind = 'profile' | 'coordinates' | 'email'

/** Stav dopĺňania údajov kanála — len admin (Admin\CanalLookupController). */
export interface CanalLookups {
  profile: {
    missing: string[]
    completedAt: string | null
    attempts: number
    retryAt: string | null
    lastError: string | null
    changedFields: string[]
    inputsChanged: boolean
    blocker: string | null
    running: boolean
  }
  coordinates: {
    coordinatesSource: string | null
    missing: boolean
    lookedUpAt: string | null
    foundSource: string | null
    inputsChanged: boolean
    blocker: string | null
    running: boolean
  }
  email: {
    result: 'found' | 'none' | 'skipped' | null
    foundVia: string | null
    searchedAt: string | null
    retryAt: string | null
    attempts: number
    lastError: string | null
    autoSkipReason: string | null
    blocker: string | null
    running: boolean
  }
}

export async function getCanalLookups(canalId: number): Promise<CanalLookups> {
  const { data } = await http.get(`/admin/canals/${canalId}/lookups`)
  return data.data as CanalLookups
}

/** Ručné spustenie kroku; hľadanie beží vo fronte, stav treba sledovať cez getCanalLookups. */
export async function runCanalLookup(canalId: number, kind: CanalLookupKind): Promise<CanalLookups> {
  const { data } = await http.post(`/admin/canals/${canalId}/lookups/${kind}`)
  return data.data as CanalLookups
}
