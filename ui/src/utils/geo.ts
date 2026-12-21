/** Priemerný polomer Zeme v kilometroch — tá istá konštanta, akú používa SQL filter. */
const EARTH_RADIUS_KM = 6371

export interface Point {
  latitude: number
  longitude: number
}

/**
 * Súradnice miesta ako bod, alebo null, keď ich miesto nemá.
 *
 * Nestačí `Number(value)`: `Number(null)` je 0, takže miesto bez súradníc by
 * skončilo na 0,0 — v Guinejskom zálive.
 */
export function pointOf(
  place: { latitude?: number | string | null; longitude?: number | string | null } | null | undefined,
): Point | null {
  const latitude = toCoordinate(place?.latitude)
  const longitude = toCoordinate(place?.longitude)

  return latitude === null || longitude === null ? null : { latitude, longitude }
}

function toCoordinate(value: number | string | null | undefined): number | null {
  if (value === null || value === undefined || value === '') return null

  const number = Number(value)

  return Number.isFinite(number) ? number : null
}

/**
 * Vzdušná vzdialenosť dvoch bodov v kilometroch (haversine).
 *
 * Tá istá matematika beží aj v SQL pri filtri „v mojom okolí"
 * ([HasCommonFilters::byDistance]). Tu je preto, aby sa vzdialenosť dala
 * ukázať na karte bez toho, aby ju API muselo posielať pre každý riadok —
 * súradnice miesta už v odpovedi sú.
 */
export function distanceKm(from: Point, to: Point): number {
  const dLat = toRadians(to.latitude - from.latitude)
  const dLng = toRadians(to.longitude - from.longitude)

  const a = Math.sin(dLat / 2) ** 2
    + Math.cos(toRadians(from.latitude)) * Math.cos(toRadians(to.latitude)) * Math.sin(dLng / 2) ** 2

  return EARTH_RADIUS_KM * 2 * Math.asin(Math.min(1, Math.sqrt(a)))
}

/**
 * Vzdialenosť pre človeka: pod kilometer v stovkách metrov, do desiatich
 * kilometrov na desatinu, ďalej zaokrúhlene. Presnosť na metre by pri polohe
 * z prehliadača (a mieste zameranom na strede obce) bola predstieraná.
 */
export function formatDistance(km: number, locale: string): string {
  if (km < 1) {
    return `${Math.round(km * 1000 / 100) * 100} m`
  }

  const value = km < 10
    ? new Intl.NumberFormat(locale, { maximumFractionDigits: 1 }).format(km)
    : String(Math.round(km))

  return `${value} km`
}

function toRadians(degrees: number): number {
  return (degrees * Math.PI) / 180
}

/** Krajina je voľný text (importy, AI) — domáce je prázdna hodnota aj bežné zápisy Slovenska. */
export function isDomestic(country: string | null | undefined): boolean {
  const value = (country ?? '').trim().toLowerCase()
  return ['', 'sk', 'svk', 'slovakia', 'slovensko', 'slovak republic', 'slovenská republika'].includes(value)
}

/**
 * Zástupný stred Slovenska (NationwideCoordinates) znamená „poloha neznáma" —
 * nemá zmysel naň kresliť špendlík ani otvárať navigáciu.
 */
function isPlaceholderCoords(lat: number, lng: number): boolean {
  return Math.abs(lat - 48.7411522) < 1e-6 && Math.abs(lng - 19.4528646) < 1e-6
}

export interface Coords {
  lat: number
  lng: number
}

/**
 * Súradnice podujatia: najprv vlastné, potom záložne z miesta konania.
 */
export function eventMapCoords(
  event: {
    latitude?: number | string | null
    longitude?: number | string | null
    venue?: { latitude?: number | string | null; longitude?: number | string | null } | null
  } | null | undefined,
): Coords | null {
  if (!event) return null
  const candidates = [
    [event.latitude, event.longitude],
    [event.venue?.latitude, event.venue?.longitude],
  ]
  for (const [rawLat, rawLng] of candidates) {
    const lat = rawLat ? parseFloat(String(rawLat)) : NaN
    const lng = rawLng ? parseFloat(String(rawLng)) : NaN
    if (lat && lng && !isPlaceholderCoords(lat, lng)) return { lat, lng }
  }
  return null
}

export function googleMapsDirectionsUrl(lat: number, lng: number): string {
  return `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`
}

export function googleMapsTransitUrl(lat: number, lng: number): string {
  return `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}&travelmode=transit`
}

export function isBratislavaArea(
  event: {
    municipality?: { name?: string | null; fullname?: string | null } | null
    venue?: { postcode?: string | null } | null
    postcode?: string | null
  } | null | undefined,
): boolean {
  if (!event) return false
  const town = `${event.municipality?.name ?? ''} ${event.municipality?.fullname ?? ''}`.toLowerCase()
  const postcode = (event.venue?.postcode ?? event.postcode ?? '').replace(/\s+/g, '')
  return town.includes('petržalk') || town.includes('petrzalk') || town.includes('bratislav') || /^85\d{3}$/.test(postcode)
}
