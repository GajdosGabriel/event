<template>
  <div class="mx-auto w-full max-w-md px-4 py-8">
    <div v-if="loading" class="text-center text-slate-500">{{ t('common.loading') }}</div>
    <div v-else-if="error" class="rounded-xl border border-red-200 bg-red-50 p-6 text-center">
      <p class="mb-2 text-lg font-semibold text-red-700">{{ t('public.ticket.notFound') }}</p>
      <RouterLink to="/" class="text-sm text-blue-600 hover:underline">{{ t('public.ticket.backHome') }}</RouterLink>
    </div>

    <div v-else-if="ticket" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
      <div class="bg-linear-to-br from-blue-600 to-blue-800 p-6 text-white">
        <p class="text-xs font-semibold uppercase tracking-wider text-blue-100">
          {{ ticket.admissions.length > 1 ? t('public.ticket.many') : t('public.ticket.one') }}
        </p>
        <h1 class="mt-1 text-2xl font-bold">{{ ticket.event?.name }}</h1>
        <p v-if="ticket.event?.dateRangeLabel" class="mt-1 text-sm text-blue-100">{{ ticket.event.dateRangeLabel }}</p>
        <p v-if="placeLabel" class="mt-1 text-sm text-blue-100">{{ placeLabel }}</p>
      </div>

      <div class="space-y-4 p-6">
        <!-- Rýchle akcie na cestu: navigácia, MHD, kalendár a tlač/offline záloha -->
        <div v-if="ticket.event" class="flex flex-wrap items-center gap-2 border-b border-slate-100 pb-4 print:hidden">
          <a
            v-if="mapCoords"
            :href="googleMapsDirectionsUrl(mapCoords.lat, mapCoords.lng)"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 no-underline hover:bg-slate-50"
          >
            {{ t('public.event.navigate') }}
          </a>
          <a
            v-if="mapCoords"
            :href="googleMapsTransitUrl(mapCoords.lat, mapCoords.lng)"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 no-underline hover:bg-slate-50"
          >
            {{ t('public.event.transit') }}
          </a>
          <a
            v-if="showImhd"
            href="https://imhd.sk/ba/planovac-cesty"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 no-underline hover:bg-slate-50"
          >
            imhd.sk ↗
          </a>
          <AddToCalendarButton v-if="ticket.event.calendarLinks" :links="ticket.event.calendarLinks" class="ml-auto" />
        </div>
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ t('public.ticket.holder') }}</p>
            <p class="text-lg font-semibold text-slate-900">{{ ticket.holderName }}</p>
          </div>
          <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="statusClass">{{ ticket.statusLabel }}</span>
        </div>

        <div v-if="ticket.priceAmount" class="text-sm text-slate-600">
          {{ t('public.ticket.price') }} <strong>{{ formatPrice(ticket.priceAmount, ticket.priceCurrency) }}</strong> ({{ ticket.paymentStatusLabel }})
        </div>

        <!-- Neuhradená platená objednávka: QR kódy prídu až po potvrdení platby. -->
        <div v-if="ticket.awaitsPayment" class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">
          <p class="font-semibold">{{ t('public.ticket.awaitsPaymentTitle', { amount: formatPrice(ticket.priceAmount ?? 0, ticket.priceCurrency) }) }}</p>
          <p class="mt-1">{{ t('public.ticket.awaitsPaymentLead') }}</p>
        </div>
        <PaymentInstructions v-if="ticket.awaitsPayment && ticket.paymentInstructions" :payment="ticket.paymentInstructions" />
        <p v-else class="text-xs text-slate-500">{{ t('public.ticket.qrLead') }}</p>

        <!-- Jednotlivé vstupenky s vlastným QR -->
        <div
          v-for="(admission, i) in ticket.admissions"
          :key="admission.uuid"
          class="rounded-xl border border-slate-200 bg-slate-50 p-4"
        >
          <div class="mb-2 flex items-center justify-between">
            <p class="text-sm font-semibold text-slate-800">
              {{ seatName(ticket, admission) || t('public.ticket.admission', { n: i + 1 }) }}
              <span v-if="admission.ticketType?.kind === 'workshop'" class="ml-1 rounded-full bg-violet-100 px-2 py-0.5 text-xs font-medium text-violet-700">
                {{ t('public.ticket.workshopPrefix', { name: admission.ticketType.name }) }}
              </span>
              <span v-else-if="admission.ticketType" class="ml-1 text-xs font-normal text-slate-500">· {{ admission.ticketType.name }}</span>
            </p>
            <span v-if="admission.status === 'waitlisted'" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">
              {{ t('public.ticket.waitlisted') }}
            </span>
            <span v-else-if="admission.confirmationStatus === 'pending'" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">
              {{ t('public.ticket.pending') }}
            </span>
            <span v-else-if="admission.isCheckedIn" class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">
              {{ t('public.ticket.usedAt', { time: formatDateTime(admission.checkedInAt) }) }}
            </span>
            <span v-else-if="admission.status === 'cancelled'" class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">
              {{ t('public.ticket.cancelled') }}
            </span>
          </div>

          <!-- Náhradník ešte nemá miesto — QR kód by pri vchode neprešiel. -->
          <p v-if="admission.status === 'waitlisted'" class="rounded-lg bg-amber-50 px-3 py-2 text-center text-xs text-amber-800">
            {{ t('public.ticket.waitlistLead') }}
          </p>
          <p v-else-if="ticket.awaitsPayment" class="rounded-lg bg-white px-3 py-2 text-center text-xs text-slate-500 ring-1 ring-slate-200">
            {{ t('public.ticket.qrAfterPayment') }}
          </p>
          <!-- Vstupenka pre iného účastníka čaká, kým potvrdí účasť. -->
          <p v-else-if="admission.confirmationStatus === 'pending'" class="rounded-lg bg-amber-50 px-3 py-2 text-center text-xs text-amber-800">
            {{ t('public.ticket.pendingLead', {
              name: admission.attendeeName ? t('public.ticket.pendingName', { name: admission.attendeeName }) : '',
            }) }}
          </p>
          <div v-else class="flex flex-col items-center gap-2">
            <img :src="admission.qrUrl" :alt="t('public.ticket.qrAlt', { n: i + 1 })" class="h-48 w-48"
              :class="{ 'opacity-30 grayscale': admission.isCheckedIn || admission.status === 'cancelled' }" />
            <a
              v-if="!admission.isCheckedIn && admission.status !== 'cancelled'"
              :href="admission.qrUrl"
              :download="`vstupenka-${i + 1}.png`"
              class="text-xs font-medium text-blue-600 hover:underline print:hidden"
            >
              {{ t('public.ticket.saveQr') }}
            </a>
          </div>
        </div>

        <div v-if="!ticket.awaitsPayment" class="flex flex-col items-center gap-1.5">
          <p class="text-center text-xs text-slate-400">{{ t('public.ticket.qrHint') }}</p>
          <button
            type="button"
            class="text-xs font-medium text-slate-500 hover:text-slate-800 hover:underline print:hidden"
            @click="printTicket"
          >
            {{ t('public.ticket.print') }}
          </button>
        </div>

        <!-- Dotazník (strava, ubytovanie…) — účastník si ho môže do uzávierky upraviť. -->
        <TicketAnswersPanel
          v-if="questions.length || ticket.answers?.length"
          class="border-t border-slate-200 pt-4"
          :ticket="ticket"
          :questions="questions"
          :save="payload => updateTicketAnswers(ticket!.uuid, payload)"
          @saved="ticket = $event"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { showTicket, updateTicketAnswers } from '@/api/tickets'
import { publicQuestionnaire } from '@/api/questionnaire'
import TicketAnswersPanel from '@/components/TicketAnswersPanel.vue'
import PaymentInstructions from '@/components/PaymentInstructions.vue'
import AddToCalendarButton from '@/components/AddToCalendarButton.vue'
import { seatName } from '@/utils/userDisplay'
import type { QuestionItem, TicketItem } from '@/types'
import { formatPrice } from '@/utils/money'
import { eventMapCoords, googleMapsDirectionsUrl, googleMapsTransitUrl, isBratislavaArea } from '@/utils/geo'
import { useI18n, localeTag } from '@/i18n'

const { t } = useI18n()
const route = useRoute()
const ticket = ref<TicketItem | null>(null)
const loading = ref(false)
const error = ref(false)
const questions = ref<QuestionItem[]>([])

const mapCoords = computed(() => eventMapCoords(ticket.value?.event))
const showImhd = computed(() => isBratislavaArea(ticket.value?.event))
const placeLabel = computed(() => {
  const e = ticket.value?.event
  if (!e) return ''
  const place = e.venue?.name ?? e.locationName ?? null
  const street = e.venue?.street ?? e.street ?? null
  const town = e.municipality?.name ?? null
  return [place, street, town].filter(Boolean).join(', ')
})

function printTicket() {
  window.print()
}

const statusClass = computed(() => {
  switch (ticket.value?.status) {
    case 'confirmed': return 'bg-green-100 text-green-700'
    case 'cancelled': return 'bg-red-100 text-red-700'
    default: return 'bg-amber-100 text-amber-700'
  }
})

function formatDateTime(d: string | null) {
  if (!d) return ''
  return new Date(d).toLocaleString(localeTag(), { day: 'numeric', month: 'numeric', hour: '2-digit', minute: '2-digit' })
}

onMounted(async () => {
  loading.value = true
  try {
    ticket.value = await showTicket(route.params.uuid as string)
    const eventId = ticket.value.event?.id
    if (eventId) questions.value = await publicQuestionnaire(eventId).catch(() => [])
  } catch {
    error.value = true
  } finally {
    loading.value = false
  }
})
</script>
