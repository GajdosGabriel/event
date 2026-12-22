<template>
  <component
    :is="standalone ? 'section' : 'div'"
    v-if="hasContent"
    :class="standalone ? 'rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-900/5' : 'mt-4 border-t border-slate-100 pt-3'"
  >
    <h2
      v-if="standalone"
      class="mb-4 flex items-center gap-3 text-xl font-extrabold tracking-tight text-slate-900"
    >
      <span class="h-6 w-1.5 rounded-full bg-linear-to-b from-rose-500 to-indigo-500" aria-hidden="true" />
      {{ t('public.event.transitInfo.heading') }}
    </h2>

    <p v-if="!standalone || hasTransitSection" class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">
      {{ t('public.event.transitInfo.title') }}
    </p>

    <p v-if="info?.note" class="mb-2.5 text-sm leading-relaxed text-slate-700">
      {{ info.note }}
    </p>

    <!-- Hlavná cieľová zastávka -->
    <div v-if="primaryStop" class="rounded-xl bg-slate-50/80 px-3 py-2.5 ring-1 ring-inset ring-slate-200/70">
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <p class="text-sm text-slate-700">
          <span class="text-slate-500">{{ t('public.event.transitInfo.getOffAt') }}</span>
          <strong class="ml-1 font-semibold text-slate-900">{{ primaryStop.name }}</strong>
        </p>
        <span class="shrink-0 text-xs font-medium text-slate-500">
          {{ t('public.event.transitInfo.walkMin', { min: primaryStop.walk_min, dist: primaryStop.distance_m }) }}
        </span>
      </div>

      <div v-if="primaryGroups.length" class="mt-2 space-y-1">
        <div v-for="group in primaryGroups" :key="group.key" class="flex flex-wrap items-center gap-1.5 text-xs">
          <span class="text-slate-500">{{ group.label }}:</span>
          <span
            v-for="line in group.lines"
            :key="line"
            class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[11px] font-semibold leading-none ring-1 ring-inset"
            :class="group.badgeClass"
          >
            {{ line }}
          </span>
        </div>
      </div>
    </div>

    <!-- Ďalšie zastávky len ak prinášajú nové linky navyše -->
    <div v-if="extraStops.length" class="mt-2.5">
      <p class="mb-1 text-xs text-slate-500">
        {{ t('public.event.transitInfo.otherNearby') }}
      </p>
      <ul class="space-y-1">
        <li v-for="stop in extraStops" :key="stop.name" class="flex flex-wrap items-center gap-1.5 text-xs text-slate-600">
          <span class="font-medium text-slate-800">{{ stop.name }}</span>
          <span class="text-slate-400">({{ t('public.event.transitInfo.walkMinShort', { min: stop.walk_min }) }})</span>
          <span class="text-slate-400">— {{ t('public.event.transitInfo.extraLines') }}</span>
          <span
            v-for="line in stop.newLines"
            :key="line"
            class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[11px] font-semibold leading-none ring-1 ring-inset"
            :class="lineBadgeClass(stop.types, line)"
          >
            {{ line }}
          </span>
        </li>
      </ul>
    </div>

    <!-- Trasy zo staníc -->
    <div v-if="destination" class="mt-3 flex flex-wrap gap-1.5">
      <a
        v-if="info?.train_station"
        :href="transitDirectionsUrl(info.train_station.lat, info.train_station.lon)"
        :title="info.train_station.name"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-slate-200 transition-colors hover:bg-blue-50 hover:ring-blue-200"
      >
        {{ t('public.event.transitInfo.fromStation', { name: info.train_station.name }) }}
        <span class="ml-1 font-normal text-slate-500">({{ formatDistance(info.train_station.distance_m) }})</span>
        <span class="ml-0.5">↗</span>
      </a>
      <a
        v-if="info?.bus_station"
        :href="transitDirectionsUrl(info.bus_station.lat, info.bus_station.lon)"
        :title="info.bus_station.name"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-slate-200 transition-colors hover:bg-blue-50 hover:ring-blue-200"
      >
        {{ t('public.event.transitInfo.fromBus') }}
        <span class="ml-1 font-normal text-slate-500">({{ formatDistance(info.bus_station.distance_m) }})</span>
        <span class="ml-0.5">↗</span>
      </a>
      <a
        :href="transitDirectionsUrl()"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-inset ring-slate-200 transition-colors hover:bg-slate-100"
      >
        {{ t('public.event.transitInfo.planRoute') }} ↗
      </a>
    </div>

    <!-- Parkovanie v okolí -->
    <div v-if="info?.parking?.length || info?.parking_note" class="mt-3 border-t border-slate-100 pt-2.5">
      <p class="mb-1.5 text-xs font-semibold uppercase tracking-wide text-slate-400">
        {{ t('public.event.transitInfo.parkingTitle') }}
      </p>
      <p v-if="info?.parking_note" class="mb-1.5 text-xs leading-relaxed text-slate-700">
        {{ info.parking_note }}
      </p>
      <ul v-if="info?.parking?.length" class="space-y-1">
        <li
          v-for="spot in info.parking"
          :key="`${spot.name}-${spot.lat}-${spot.lon}`"
          class="flex flex-wrap items-center justify-between gap-2 text-xs"
        >
          <span class="text-slate-700">
            <span class="font-medium text-slate-800">{{ spot.name }}</span>
            <span class="ml-1 text-slate-400">({{ t('public.event.transitInfo.walkMinShort', { min: spot.walk_min }) }})</span>
            <span v-if="spot.fee === 'free'" class="ml-1 text-emerald-700">· {{ t('public.event.transitInfo.parkingFree') }}</span>
            <span v-else-if="spot.fee === 'paid'" class="ml-1 text-amber-700">· {{ t('public.event.transitInfo.parkingPaid') }}</span>
          </span>
          <a
            :href="drivingDirectionsUrl(spot.lat, spot.lon)"
            target="_blank"
            rel="noopener noreferrer"
            class="shrink-0 font-semibold text-blue-700 hover:underline"
          >
            {{ t('public.event.transitInfo.parkingNavigate') }} ↗
          </a>
        </li>
      </ul>
    </div>

    <p class="mt-2.5 text-[11px] leading-snug text-slate-400">
      {{ t('public.event.transitInfo.disclaimer') }}
    </p>
  </component>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'
import type { VenueTransitInfo, VenueTransitStop } from '@/types'

const props = defineProps<{
  info: VenueTransitInfo | null | undefined
  lat: number | string | null | undefined
  lng: number | string | null | undefined
  standalone?: boolean
}>()

const { t } = useI18n()

const primaryStop = computed<VenueTransitStop | null>(() => props.info?.stops?.[0] ?? null)

const hasTransitSection = computed(() => Boolean(
  primaryStop.value
  || props.info?.note?.trim()
  || destination.value
))

const hasContent = computed(() => Boolean(
  primaryStop.value
  || props.info?.note?.trim()
  || props.info?.parking_note?.trim()
  || props.info?.parking?.length
))

interface LineGroup {
  key: string
  label: string
  lines: string[]
  badgeClass: string
}

function isNightLine(line: string): boolean {
  return /^N\d/i.test(line)
}

function isTramLine(types: string[], line: string): boolean {
  return types.includes('tram') && /^\d{1,2}$/.test(line) && Number(line) <= 15
}

const primaryGroups = computed<LineGroup[]>(() => {
  const stop = primaryStop.value
  if (!stop || !stop.lines.length) return []

  const night: string[] = []
  const trams: string[] = []
  const trolley: string[] = []
  const buses: string[] = []

  for (const line of stop.lines) {
    if (isNightLine(line)) {
      night.push(line)
    } else if (isTramLine(stop.types, line)) {
      trams.push(line)
    } else if (stop.types.includes('trolleybus') && !stop.types.includes('bus')) {
      trolley.push(line)
    } else {
      buses.push(line)
    }
  }

  const groups: LineGroup[] = []
  if (trams.length) {
    groups.push({
      key: 'tram',
      label: t('public.event.transitInfo.trams'),
      lines: trams,
      badgeClass: 'bg-rose-50 text-rose-700 ring-rose-200',
    })
  }
  if (trolley.length) {
    groups.push({
      key: 'trolley',
      label: t('public.event.transitInfo.trolleybuses'),
      lines: trolley,
      badgeClass: 'bg-amber-50 text-amber-800 ring-amber-200',
    })
  }
  if (buses.length) {
    groups.push({
      key: 'bus',
      label: t('public.event.transitInfo.buses'),
      lines: buses,
      badgeClass: 'bg-sky-50 text-sky-800 ring-sky-200',
    })
  }
  if (night.length) {
    groups.push({
      key: 'night',
      label: t('public.event.transitInfo.night'),
      lines: night,
      badgeClass: 'bg-slate-900 text-white ring-slate-900',
    })
  }
  return groups
})

/** Zobrazí ďalšie zastávky iba vtedy, ak majú aspoň jednu novú linku navyše oproti bližším zastávkam. */
const extraStops = computed(() => {
  const stops = props.info?.stops ?? []
  if (stops.length <= 1) return []

  const seenLines = new Set(stops[0].lines)
  const result: Array<VenueTransitStop & { newLines: string[] }> = []

  for (const stop of stops.slice(1)) {
    const newLines = stop.lines.filter((line) => !seenLines.has(line))
    if (newLines.length) {
      result.push({ ...stop, newLines })
      for (const line of newLines) seenLines.add(line)
    }
  }

  return result
})

const destination = computed(() => {
  const lat = props.lat !== null && props.lat !== undefined ? Number(props.lat) : NaN
  const lng = props.lng !== null && props.lng !== undefined ? Number(props.lng) : NaN
  if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null
  return `${lat},${lng}`
})

function transitDirectionsUrl(originLat?: number, originLng?: number): string {
  const params = new URLSearchParams({
    api: '1',
    destination: destination.value ?? '',
    travelmode: 'transit',
  })
  if (originLat !== undefined && originLng !== undefined) {
    params.set('origin', `${originLat},${originLng}`)
  }
  return `https://www.google.com/maps/dir/?${params.toString()}`
}

function formatDistance(meters: number): string {
  if (meters < 1000) {
    return `${meters} m`
  }
  return `${(meters / 1000).toFixed(1).replace('.', ',')} km`
}

function drivingDirectionsUrl(destLat: number, destLng: number): string {
  const params = new URLSearchParams({
    api: '1',
    destination: `${destLat},${destLng}`,
    travelmode: 'driving',
  })
  return `https://www.google.com/maps/dir/?${params.toString()}`
}

function lineBadgeClass(types: string[], line: string): string {
  if (isNightLine(line)) {
    return 'bg-slate-900 text-white ring-slate-900'
  }
  if (isTramLine(types, line)) {
    return 'bg-rose-50 text-rose-700 ring-rose-200'
  }
  if (types.includes('trolleybus') && !types.includes('bus')) {
    return 'bg-amber-50 text-amber-800 ring-amber-200'
  }
  return 'bg-sky-50 text-sky-800 ring-sky-200'
}
</script>
