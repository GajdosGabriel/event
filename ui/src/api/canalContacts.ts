import http from './index'
import type { ParsedContact } from '@/utils/contactList'

export interface CanalContact {
  id: number
  name: string
  registered: boolean
}

export interface CanalFollowerStats {
  total: number
  emails: number
  silent: number
}

export async function fetchCanalFollowerStats(canalId: number): Promise<CanalFollowerStats> {
  const { data } = await http.get(`/dashboard/canals/${canalId}/followers`)
  return data.data
}

/** Správa sledovateľom, ktorí dostávajú e-maily. Vráti počet adresátov. */
export async function messageCanalFollowers(canalId: number, subject: string, body: string): Promise<number> {
  const { data } = await http.post(`/dashboard/canals/${canalId}/followers/message`, { subject, body })
  return data.data.sent
}

export async function listCanalContacts(canalId: number): Promise<CanalContact[]> {
  const { data } = await http.get(`/dashboard/canals/${canalId}/contacts`)
  return data.data
}

export async function importCanalContacts(canalId: number, contacts: ParsedContact[]): Promise<CanalContact[]> {
  const { data } = await http.post(`/dashboard/canals/${canalId}/contacts`, { contacts, consent: true })
  return data.data
}

/** Bez `contactId` zmaže celý zoznam. */
export async function removeCanalContacts(canalId: number, contactId?: number): Promise<CanalContact[]> {
  const { data } = await http.delete(`/dashboard/canals/${canalId}/contacts${contactId ? `/${contactId}` : ''}`)
  return data.data
}

/** AI doplní mená k adresám z neupraveného textu. Nič neukladá. */
export async function parseContactsWithAi(canalId: number, text: string): Promise<ParsedContact[]> {
  const { data } = await http.post(`/dashboard/canals/${canalId}/contacts/parse`, { text }, { timeout: 150000 })
  return data.data
}

export interface CanalContactList {
  canalId: number
  name: string
  total: number
  registered: number
  lastImportAt: string | null
  addedBy: string | null
  blocked: boolean
}

export interface ContactLookup {
  suppressed: boolean
  canals: { canalId: number; name: string }[]
}

export async function adminContactLists(): Promise<CanalContactList[]> {
  const { data } = await http.get('/admin/contacts')
  return data.data
}

export async function adminBlockContacts(canalId: number, blocked: boolean): Promise<CanalContactList[]> {
  const { data } = await http.put(`/admin/contacts/${canalId}`, { blocked })
  return data.data
}

export async function adminPurgeContacts(canalId: number): Promise<CanalContactList[]> {
  const { data } = await http.delete(`/admin/contacts/${canalId}`)
  return data.data
}

export async function adminLookupContact(email: string): Promise<ContactLookup> {
  const { data } = await http.post('/admin/contacts/lookup', { email })
  return data.data
}

export async function adminForgetContact(email: string): Promise<ContactLookup> {
  const { data } = await http.post('/admin/contacts/forget', { email })
  return data.data
}
