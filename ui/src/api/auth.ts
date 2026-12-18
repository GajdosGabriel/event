import http from './index'
import { beginImpersonation, clearAuthToken, endImpersonation, setAuthToken } from './authToken'
import type { AuthIdentity, BotGuardPayload, LoginPayload, RegisterPayload } from '@/types'
import type { EventSignupResult } from './tickets'

const CSRF_URL = '/sanctum/csrf-cookie'

async function csrf() {
  await http.get(CSRF_URL, { baseURL: '' })
}

function unwrapIdentity(data: unknown): AuthIdentity | null {
  const candidates: unknown[] = []
  if (data && typeof data === 'object') {
    if ('data' in data) {
      const d = (data as Record<string, unknown>)['data']
      candidates.push(d)
      if (d && typeof d === 'object' && 'user' in d) {
        candidates.push((d as Record<string, unknown>)['user'])
      }
    }
    if ('user' in data) candidates.push((data as Record<string, unknown>)['user'])
  }
  candidates.push(data)

  for (const c of candidates) {
    if (!c || typeof c !== 'object') continue
    const obj = c as Record<string, unknown>
    const id = typeof obj['id'] === 'number' ? obj['id'] : null
    if (id === null) continue
    return obj as unknown as AuthIdentity
  }
  return null
}

export async function login(payload: LoginPayload): Promise<AuthIdentity> {
  await csrf()
  const { data } = await http.post('/login', payload)
  const token = data.access_token ?? data.token ?? data.auth_token
  if (token) setAuthToken(token)
  const identity = unwrapIdentity(data)
  if (!identity) throw new Error('No identity in login response')
  return identity
}

export async function register(payload: RegisterPayload & Partial<BotGuardPayload>): Promise<{ already_pending?: boolean }> {
  await csrf()
  const { data } = await http.post('/register', payload)
  return data
}

export async function logout(): Promise<void> {
  await http.post('/logout', {})
  clearAuthToken()
}

export async function fetchMe(): Promise<AuthIdentity | null> {
  await csrf()
  const { data } = await http.get('/user')
  return unwrapIdentity(data)
}

export async function requestMagicLink(email: string): Promise<void> {
  await csrf()
  await http.post('/auth/magic-link', { email })
}

export async function consumeMagicLink(token: string): Promise<AuthIdentity> {
  await csrf()
  const { data } = await http.post('/auth/magic-link/consume', { token })
  const identity = unwrapIdentity(data)
  if (!identity) throw new Error('No identity in magic link response')
  return identity
}

export async function resendVerification(email: string, guard?: BotGuardPayload): Promise<void> {
  await csrf()
  await http.post('/register/resend', { email, ...guard })
}

/**
 * „Zabudnuté heslo". Backend odpovedá rovnako pre známu aj neznámu adresu,
 * takže z návratovej hodnoty sa nedá (a nemá) zistiť, či účet existuje —
 * stránka ukazuje to isté potvrdenie v oboch prípadoch.
 */
export async function forgotPassword(email: string, guard?: BotGuardPayload): Promise<void> {
  await csrf()
  await http.post('/password/forgot', { email, ...guard })
}

export interface ResetPasswordPayload {
  token: string
  email: string
  password: string
  password_confirmation: string
}

export async function resetPassword(payload: ResetPasswordPayload): Promise<void> {
  await csrf()
  await http.post('/password/reset', payload)
}

export async function verifyEmail(payload: { id: string; hash: string; expires: string; signature: string }): Promise<void> {
  await csrf()
  await http.post('/register/verify', payload)
}

export async function setActiveCanal(canalId: number): Promise<AuthIdentity | null> {
  await http.post('/dashboard/users/active-canal', { canal_id: canalId })
  const { data } = await http.get('/user')
  return unwrapIdentity(data)
}

/**
 * Overenie e-mailu z odkazu. Ak sa človek registráciou hlásil na podujatie,
 * backend ho naň overením rovno prihlási: `signup` nesie výsledok (vstupenka,
 * záujem, povinný dotazník…), `reserve_event` samotné podujatie. Keď je
 * `signup` null pri známom podujatí, rezervácia zlyhala — stránka ponúkne
 * tlačidlo „Rezervovať miesto".
 */
export async function verifyRegistrationLink(token: string): Promise<{
  message: string
  reserveEvent: { id: number; name: string | null } | null
  signup: EventSignupResult | null
}> {
  const { data } = await http.get(`/register/verify/${token}`)
  return { message: data?.message, reserveEvent: data?.reserve_event ?? null, signup: data?.signup ?? null }
}

export interface SocialLoginResult {
  identity: AuthIdentity
  isNewUser: boolean
}

/**
 * Prihlásenie/registrácia cez poskytovateľa identity. Google posiela `id_token`
 * (JWT z GSI), Facebook `access_token`. `terms_accepted` je povinné len keď
 * tým vzniká nový účet — backend to inak odmietne s `code: 'terms_required'`.
 */
export async function socialLogin(
  mode: 'login' | 'register',
  provider: 'google' | 'facebook',
  payload: { id_token?: string; access_token?: string; terms_accepted?: boolean; organization_name?: string | null },
): Promise<SocialLoginResult> {
  await csrf()
  const { data } = await http.post(`/${mode}/${provider}`, payload)
  const token = data.access_token ?? data.token ?? data.auth_token
  if (token) setAuthToken(token)
  const identity = unwrapIdentity(data)
  if (!identity) throw new Error('No identity in social login response')
  return { identity, isNewUser: Boolean(data.is_new_user) }
}

/**
 * Super-admin sa prihlási do cudzieho účtu. Vlastný token si odloží
 * (`beginImpersonation`) a od tejto chvíle API odpovedá za toho používateľa.
 */
export async function impersonate(userId: number): Promise<void> {
  const { data } = await http.post(`/admin/users/${userId}/impersonate`)
  beginImpersonation(data.access_token)
}

/** Návrat do účtu admina: zruší impersonačný token a vráti ten pôvodný. */
export async function stopImpersonating(): Promise<void> {
  try {
    await http.delete('/impersonation')
  } finally {
    endImpersonation()
  }
}
