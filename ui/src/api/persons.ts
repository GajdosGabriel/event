import http from './index'
import type { PaginatedResponse } from '@/types'

/** Roly v poradí dôležitosti — zrkadlo `App\Enums\PersonRole`. */
export const PERSON_ROLES = [
  'celebrant', 'preacher', 'speaker', 'leader', 'performer', 'moderator', 'guest', 'participant', 'organizer',
] as const

export type PersonRole = (typeof PERSON_ROLES)[number]

export interface PersonSummary {
  id: number
  slug: string
  name: string
  /** Meno aj s titulmi — to, čo sa ukazuje. */
  displayName: string
}

/** Osoba na verejnom detaile podujatia. */
export interface EventPerson extends PersonSummary {
  role: PersonRole
  roleLabel: string | null
  /** Úseky popisu podujatia, ktoré túto osobu menujú — len na verejnom detaile. */
  mentions: string[]
}

export type PersonSource = 'meta' | 'title' | 'body' | 'poster' | 'ai' | 'manual'

/** Priradenie tak, ako ho vidí správa podujatia — aj neisté a skryté. */
export interface ManagedEventPerson extends EventPerson {
  source: PersonSource
  confidence: number
  public: boolean
  ignored: boolean
}

export interface ListedPerson extends PersonSummary {
  eventsCount: number
  upcomingCount: number
}

export interface PersonEvent {
  id: number
  name: string
  slug: string | null
  startAt: string | null
  endAt: string | null
  imageUrl: string | null
  canalName: string | null
  municipality: string | null
  role: PersonRole
}

export interface PersonProfile extends PersonSummary {
  /** Slovenský siedmy pád mena („Máriom Tomašikom“); null, keď sa nedá určiť. */
  nameInstrumental: string | null
  bio: string | null
  verified: boolean
  indexable: boolean
  canal: { id: number; name: string; slug: string | null } | null
  canals: { id: number; name: string; slug: string | null; eventsCount: number }[]
  upcoming: PersonEvent[]
  past: PersonEvent[]
}

export interface AdminPerson extends PersonSummary {
  verified: boolean
  ignored: boolean
  eventsCount: number
}

export interface AdminPersonDetail extends AdminPerson {
  firstName: string
  lastName: string
  prefix: string | null
  suffix: string | null
  bio: string | null
  canal: { id: number; name: string } | null
  aliases: string[]
  events: {
    id: number
    name: string
    startAt: string | null
    canalName: string | null
    role: PersonRole
    roleLabel: string | null
    source: PersonSource
    confidence: number
  }[]
}

export interface PersonSettings {
  aiEnabled: boolean
  apiKey: boolean
  dailyLimit: number
  remainingToday: number
  pendingEvents: number
}

export interface DuplicatePair {
  reason: 'name' | 'typo'
  persons: [AdminPerson, AdminPerson]
}

export type AdminPersonFilter = 'all' | 'unverified' | 'verified' | 'ai' | 'ignored'

type Raw = Record<string, unknown>

function summary(raw: Raw): PersonSummary {
  return {
    id: raw['id'] as number,
    slug: raw['slug'] as string,
    name: raw['name'] as string,
    displayName: (raw['display_name'] as string) ?? (raw['name'] as string),
  }
}

export function mapEventPerson(raw: Raw): EventPerson {
  return {
    ...summary(raw),
    role: raw['role'] as PersonRole,
    roleLabel: (raw['role_label'] as string) ?? null,
    mentions: (raw['mentions'] as string[]) ?? [],
  }
}

function managed(raw: Raw): ManagedEventPerson {
  return {
    ...mapEventPerson(raw),
    source: raw['source'] as PersonSource,
    confidence: Number(raw['confidence'] ?? 0),
    public: Boolean(raw['public']),
    ignored: Boolean(raw['ignored']),
  }
}

function listed(raw: Raw): ListedPerson {
  return { ...summary(raw), eventsCount: Number(raw['events_count'] ?? 0), upcomingCount: Number(raw['upcoming_count'] ?? 0) }
}

function personEvent(raw: Raw): PersonEvent {
  return {
    id: raw['id'] as number,
    name: raw['name'] as string,
    slug: (raw['slug'] as string) ?? null,
    startAt: (raw['start_at'] as string) ?? null,
    endAt: (raw['end_at'] as string) ?? null,
    imageUrl: (raw['image'] as string) ?? null,
    canalName: (raw['canal_name'] as string) ?? null,
    municipality: (raw['municipality'] as string) ?? null,
    role: raw['role'] as PersonRole,
  }
}

function adminRow(raw: Raw): AdminPerson {
  return {
    ...summary(raw),
    verified: Boolean(raw['verified']),
    ignored: Boolean(raw['ignored']),
    eventsCount: Number(raw['events_count'] ?? 0),
  }
}

function adminDetail(raw: Raw): AdminPersonDetail {
  return {
    ...adminRow(raw),
    firstName: raw['first_name'] as string,
    lastName: raw['last_name'] as string,
    prefix: (raw['prefix'] as string) ?? null,
    suffix: (raw['suffix'] as string) ?? null,
    bio: (raw['bio'] as string) ?? null,
    canal: (raw['canal'] as AdminPersonDetail['canal']) ?? null,
    aliases: (raw['aliases'] as string[]) ?? [],
    events: ((raw['events'] as Raw[]) ?? []).map((e) => ({
      id: e['id'] as number,
      name: e['name'] as string,
      startAt: (e['start_at'] as string) ?? null,
      canalName: (e['canal_name'] as string) ?? null,
      role: e['role'] as PersonRole,
      roleLabel: (e['role_label'] as string) ?? null,
      source: e['source'] as PersonSource,
      confidence: Number(e['confidence'] ?? 0),
    })),
  }
}

function settings(raw: Raw): PersonSettings {
  return {
    aiEnabled: Boolean(raw['ai_enabled']),
    apiKey: Boolean(raw['api_key']),
    dailyLimit: Number(raw['daily_limit'] ?? 0),
    remainingToday: Number(raw['remaining_today'] ?? 0),
    pendingEvents: Number(raw['pending_events'] ?? 0),
  }
}

function paginated<T>(data: Raw, map: (raw: Raw) => T): PaginatedResponse<T> {
  const items = ((data['data'] as Raw[]) ?? []).map(map)

  return {
    data: items,
    meta: {
      current_page: Number(data['current_page'] ?? 1),
      last_page: Number(data['last_page'] ?? 1),
      per_page: Number(data['per_page'] ?? items.length),
      total: Number(data['total'] ?? items.length),
    },
  }
}

// ── Verejné ──────────────────────────────────────────────────────────────

export async function indexPersons(params: { q?: string; page?: number }): Promise<PaginatedResponse<ListedPerson>> {
  const { data } = await http.get('/persons', { params })

  return paginated(data, listed)
}

export async function showPerson(slug: string): Promise<PersonProfile> {
  const { data } = await http.get(`/persons/${encodeURIComponent(slug)}`)
  const raw = data.data as Raw

  return {
    ...summary(raw),
    nameInstrumental: (raw['name_instrumental'] as string) ?? null,
    bio: (raw['bio'] as string) ?? null,
    verified: Boolean(raw['verified']),
    indexable: Boolean(raw['indexable']),
    canal: (raw['canal'] as PersonProfile['canal']) ?? null,
    canals: ((raw['canals'] as Raw[]) ?? []).map((c) => ({
      id: c['id'] as number,
      name: c['name'] as string,
      slug: (c['slug'] as string) ?? null,
      eventsCount: Number(c['events_count'] ?? 0),
    })),
    upcoming: ((raw['upcoming'] as Raw[]) ?? []).map(personEvent),
    past: ((raw['past'] as Raw[]) ?? []).map(personEvent),
  }
}

export async function canalPersons(canalId: number): Promise<ListedPerson[]> {
  const { data } = await http.get(`/canals/${canalId}/persons`)

  return (data.data as Raw[]).map(listed)
}

// ── Osoby jedného podujatia (organizátor aj admin) ───────────────────────

type Scope = 'dashboard' | 'admin'

const eventUrl = (scope: Scope, eventId: number) => `/${scope}/events/${eventId}/persons`

export async function indexEventPersons(scope: Scope, eventId: number): Promise<ManagedEventPerson[]> {
  const { data } = await http.get(eventUrl(scope, eventId))

  return (data.data as Raw[]).map(managed)
}

export async function saveEventPerson(
  scope: Scope,
  eventId: number,
  payload: { person_id?: number; name?: string; role: PersonRole; role_label?: string | null },
): Promise<ManagedEventPerson[]> {
  const { data } = await http.post(eventUrl(scope, eventId), payload)

  return (data.data as Raw[]).map(managed)
}

export async function removeEventPerson(scope: Scope, eventId: number, personId: number): Promise<ManagedEventPerson[]> {
  const { data } = await http.delete(`${eventUrl(scope, eventId)}/${personId}`)

  return (data.data as Raw[]).map(managed)
}

export async function detectEventPersons(scope: Scope, eventId: number): Promise<ManagedEventPerson[]> {
  const { data } = await http.post(`${eventUrl(scope, eventId)}/detect`)

  return (data.data as Raw[]).map(managed)
}

export async function searchPersons(scope: Scope, q: string): Promise<PersonSummary[]> {
  const { data } = await http.get(`/${scope}/persons-search`, { params: { q } })

  return (data.data as Raw[]).map(summary)
}

// ── Administrácia ────────────────────────────────────────────────────────

export async function indexAdminPersons(
  params: { q?: string; filter?: AdminPersonFilter; page?: number },
): Promise<PaginatedResponse<AdminPerson>> {
  const { data } = await http.get('/admin/persons', { params })

  return paginated(data, adminRow)
}

export async function showAdminPerson(id: number): Promise<AdminPersonDetail> {
  const { data } = await http.get(`/admin/persons/${id}`)

  return adminDetail(data.data as Raw)
}

export async function createPerson(name: string): Promise<AdminPersonDetail> {
  const { data } = await http.post('/admin/persons', { name })

  return adminDetail(data.data as Raw)
}

export async function updatePerson(id: number, payload: Record<string, unknown>): Promise<AdminPersonDetail> {
  const { data } = await http.put(`/admin/persons/${id}`, payload)

  return adminDetail(data.data as Raw)
}

export async function deletePerson(id: number): Promise<void> {
  await http.delete(`/admin/persons/${id}`)
}

export async function mergePerson(id: number, targetId: number): Promise<AdminPersonDetail> {
  const { data } = await http.post(`/admin/persons/${id}/merge`, { target_id: targetId })

  return adminDetail(data.data as Raw)
}

export async function duplicatePersons(): Promise<DuplicatePair[]> {
  const { data } = await http.get('/admin/persons/duplicates')

  return (data.data as Raw[]).map((pair) => ({
    reason: pair['reason'] as DuplicatePair['reason'],
    persons: (pair['persons'] as Raw[]).map(adminRow) as [AdminPerson, AdminPerson],
  }))
}

export async function showPersonSettings(): Promise<PersonSettings> {
  const { data } = await http.get('/admin/persons/settings')

  return settings(data.data as Raw)
}

export async function updatePersonSettings(aiEnabled: boolean): Promise<PersonSettings> {
  const { data } = await http.put('/admin/persons/settings', { ai_enabled: aiEnabled })

  return settings(data.data as Raw)
}
