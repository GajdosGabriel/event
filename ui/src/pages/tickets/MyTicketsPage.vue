<template>
  <div class="w-full max-w-[900px]">
    <h1 class="text-2xl font-semibold text-slate-900">{{ t('myTickets.title') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ t('myTickets.lead') }}</p>

    <!-- Prepínač zoznamov. Nadchádzajúce sú predvolené: kto sem príde, ide
         najčastejšie po vstupenke na dnes alebo zajtra. -->
    <div class="mt-5 flex gap-2">
      <button
        v-for="option in listOptions"
        :key="option.value"
        class="rounded-full border px-4 py-1.5 text-sm font-medium transition"
        :class="option.value === list
          ? 'border-blue-600 bg-blue-600 text-white'
          : 'border-slate-300 bg-white text-slate-700 hover:border-slate-400'"
        @click="switchList(option.value)"
      >
        {{ option.label }}
      </button>
    </div>

    <p v-if="loading" class="mt-6 text-slate-500">{{ t('common.loading') }}</p>

    <section v-else-if="tickets.length === 0" class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
      <p class="font-semibold text-slate-800">{{ list === 'past' ? t('myTickets.emptyPast') : t('myTickets.emptyUpcoming') }}</p>
      <p class="mt-2 text-sm text-slate-600">{{ t('myTickets.emptyLead') }}</p>
      <RouterLink :to="PUBLIC_EVENTS" class="btn btn-primary mt-4">{{ t('myTickets.browse') }}</RouterLink>
    </section>

    <template v-else>
      <ul class="mt-6 grid gap-3">
        <li
          v-for="ticket in tickets"
          :key="ticket.uuid"
          class="rounded-2xl border border-slate-200 bg-white p-4"
        >
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <RouterLink
                v-if="ticket.event"
                :to="publicEventPath(ticket.event)"
                class="text-lg font-semibold text-slate-900 hover:underline"
              >
                {{ ticket.event.name }}
              </RouterLink>
              <p v-else class="text-lg font-semibold text-slate-900">{{ t('myTickets.unknownEvent') }}</p>

              <p v-if="ticket.event?.dateRangeLabel" class="mt-0.5 text-sm text-slate-600">
                {{ ticket.event.dateRangeLabel }}
              </p>
              <p v-if="venueLabel(ticket)" class="text-sm text-slate-500">{{ venueLabel(ticket) }}</p>
            </div>

            <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="statusClass(ticket)">
              {{ statusLabel(ticket) }}
            </span>
          </div>

          <p class="mt-3 text-sm text-slate-600">
            {{ plural('myTickets.admissions', ticket.admissionsTotal) }}
            <span v-if="ticket.priceAmount">
              · {{ formatPrice(ticket.priceAmount, ticket.priceCurrency) }} ({{ ticket.paymentStatusLabel }})
            </span>
            <span v-if="ticket.attendeeOnly">· {{ t('myTickets.orderedBy', { name: ticket.holderName }) }}</span>
          </p>

          <div class="mt-4 flex flex-wrap gap-2">
            <!-- Vstupenka v cudzej objednávke: detail objednávky ukazuje QR
                 kódy všetkých miest, preto účastník dostane len svoje. -->
            <template v-if="ticket.attendeeOnly">
              <RouterLink v-if="seat(ticket)?.confirmationStatus === 'pending' && ticket.rsvpToken" :to="`/rsvp/${ticket.rsvpToken}`" class="btn btn-primary">
                {{ t('myTickets.confirm') }}
              </RouterLink>
              <template v-else>
                <a
                  v-for="admission in ticket.awaitsPayment ? [] : ticket.admissions.filter(hasQr)"
                  :key="admission.uuid"
                  :href="admission.qrUrl"
                  target="_blank"
                  rel="noopener"
                  class="btn btn-primary"
                >
                  {{ t('myTickets.openQr') }}
                </a>
              </template>
            </template>
            <!-- Detail s QR je tá istá stránka, na akú vedie odkaz z e-mailu. -->
            <RouterLink v-else :to="`/tickets/${ticket.uuid}`" class="btn btn-primary">
              {{ t('myTickets.open') }}
            </RouterLink>
            <a v-if="ticket.event" :href="calendarUrl(ticket.event.id)" class="action-btn">
              {{ t('myTickets.calendar') }}
            </a>
            <button
              v-if="canCancel(ticket)"
              class="action-btn text-red-700"
              :disabled="cancelling === ticket.uuid"
              @click="cancel(ticket)"
            >
              {{ cancelling === ticket.uuid ? t('myTickets.cancelling') : t('myTickets.cancel') }}
            </button>
          </div>

          <PaymentInstructions
            v-if="ticket.awaitsPayment && ticket.paymentInstructions"
            class="mt-4"
            :payment="ticket.paymentInstructions"
          />

          <!-- Dotazník: zhrnutie a do uzávierky úprava, bez odbočky na detail.
               Účastník v cudzej objednávke vidí a mení len svoje miesto. -->
          <TicketAnswersPanel
            class="mt-4 border-t border-slate-100 pt-4"
            :ticket="ticket"
            :questions="questionsFor(ticket)"
            :save="payload => saveAnswers(ticket, payload)"
            @saved="updated => replaceTicket(ticket, updated)"
          />
        </li>
      </ul>

      <AppPaginator :current-page="meta.current_page" :last-page="meta.last_page" @change="goToPage" />
    </template>

    <!-- Odbery sú tu, a nie na vlastnej stránke, lebo sú to tie isté „veci,
         na ktoré čakám" — len bez lístka. Sledovaní organizátori idú zvlášť:
         pribúdajú sami (rezervácia, lístok, otázka), takže človek musí na
         jednom mieste vidieť, kto mu píše, a vedieť ho jedným klikom vyškrtnúť. -->
    <section v-for="group in subscriptionGroups" :key="group.type" class="mt-10">
      <h2 class="text-lg font-semibold text-slate-900">{{ group.title }}</h2>
      <p class="mt-1 text-sm text-slate-500">{{ group.lead }}</p>

      <ul class="mt-3 grid gap-2">
        <li
          v-for="subscription in group.items"
          :key="subscription.id"
          class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3"
        >
          <div class="min-w-0">
            <a
              v-if="subscription.target?.url"
              :href="subscription.target.url"
              class="font-medium text-slate-900 hover:underline"
            >
              {{ subscription.target.name }}
            </a>
            <span v-else class="font-medium text-slate-900">{{ subscription.target?.name ?? '—' }}</span>
            <p v-if="subscription.target?.startAt" class="text-sm text-slate-500">
              {{ fmtDateLong(subscription.target.startAt) }}
            </p>
          </div>

          <button
            class="action-btn"
            :disabled="unsubscribing === subscription.id"
            @click="unsubscribe(subscription)"
          >
            {{ group.type === 'canal' ? t('myTickets.unfollow') : t('myTickets.unsubscribe') }}
          </button>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useHead } from '@unhead/vue'
import { myTickets, mySubscriptions, cancelMySubscription, type MySubscription } from '@/api/me'
import { cancelOwnRegistration, updateAdmissionAnswers, updateTicketAnswers, type TicketAnswersPayload } from '@/api/tickets'
import { publicQuestionnaire } from '@/api/questionnaire'
import { BASE_URL } from '@/api'
import type { AdmissionItem, QuestionItem, TicketItem } from '@/types'
import { t, plural } from '@/i18n'
import { useToast } from '@/composables/useToast'
import { publicEventPath, PUBLIC_EVENTS } from '@/utils/publicUrl'
import { fmtDateLong } from '@/utils/dateFormat'
import { formatPrice } from '@/utils/money'
import AppPaginator from '@/components/AppPaginator.vue'
import TicketAnswersPanel from '@/components/TicketAnswersPanel.vue'
import PaymentInstructions from '@/components/PaymentInstructions.vue'

const route = useRoute()
const router = useRouter()
const toast = useToast()

type ListKey = 'upcoming' | 'past'

const list = ref<ListKey>(route.query.list === 'past' ? 'past' : 'upcoming')
const page = ref(Number(route.query.page ?? 1) || 1)

const tickets = ref<TicketItem[]>([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 20, total: 0 })
const subscriptions = ref<MySubscription[]>([])

/** Sledovaní organizátori hore — tých pribúda samo a človek ich má vidieť prvých. */
const subscriptionGroups = computed(() => [
  {
    type: 'canal' as const,
    title: t('myTickets.followedCanals'),
    lead: t('myTickets.followedCanalsLead'),
    items: subscriptions.value.filter(s => s.type === 'canal'),
  },
  {
    type: 'person' as const,
    title: t('myTickets.followedPersons'),
    lead: t('myTickets.followedPersonsLead'),
    items: subscriptions.value.filter(s => s.type === 'person'),
  },
  {
    type: 'event' as const,
    title: t('myTickets.subscriptions'),
    lead: t('myTickets.subscriptionsLead'),
    items: subscriptions.value.filter(s => s.type !== 'canal' && s.type !== 'person'),
  },
].filter(group => group.items.length > 0))
const loading = ref(true)
const cancelling = ref<string | null>(null)
const unsubscribing = ref<number | null>(null)

const listOptions = computed(() => [
  { value: 'upcoming' as const, label: t('myTickets.upcoming') },
  { value: 'past' as const, label: t('myTickets.past') },
])

useHead({ title: `${t('myTickets.title')} | Tixio` })

async function load() {
  loading.value = true
  try {
    const response = await myTickets({ list: list.value, page: page.value })
    tickets.value = response.data
    meta.value = response.meta
  } finally {
    loading.value = false
  }
  loadQuestionnaires()
}

/**
 * Otázky dotazníka podľa podujatia — panel podľa nich vie, ktoré miesta
 * sa pýtajú a čo sa dá upraviť. Raz na podujatie, nie na každú objednávku.
 */
const questionnaires = ref<Record<number, QuestionItem[]>>({})

function loadQuestionnaires() {
  const eventIds = new Set(tickets.value.map(ticket => ticket.event?.id).filter((id): id is number => Boolean(id)))
  for (const eventId of eventIds) {
    if (eventId in questionnaires.value) continue
    questionnaires.value[eventId] = []
    publicQuestionnaire(eventId)
      .then(questions => { questionnaires.value[eventId] = questions })
      .catch(() => {})
  }
}

function questionsFor(ticket: TicketItem): QuestionItem[] {
  const questions = ticket.event?.id ? questionnaires.value[ticket.event.id] ?? [] : []
  // Otázky za objednávku patria objednávateľovi, účastník ich nevidí.
  return ticket.attendeeOnly ? questions.filter(q => q.scope !== 'order') : questions
}

async function saveAnswers(ticket: TicketItem, payload: TicketAnswersPayload): Promise<TicketItem> {
  if (!ticket.attendeeOnly) return updateTicketAnswers(ticket.uuid, payload)

  // Účastník: jedno miesto cez vlastný odkaz, objednávka zostáva bez zmeny.
  const updated = await Promise.all(ticket.admissions
    .filter(admission => admission.id && payload.admissions?.[admission.id])
    .map(admission => updateAdmissionAnswers(admission.uuid, payload.admissions![admission.id!])))

  return {
    ...ticket,
    admissions: ticket.admissions.map(admission => {
      const fresh = updated.find(a => a.uuid === admission.uuid)
      return fresh ? { ...admission, answers: fresh.answers } : admission
    }),
  }
}

function replaceTicket(ticket: TicketItem, updated: TicketItem) {
  // Odpoveď API na úpravu objednávky je TicketResource — príznak účastníka
  // a odkaz na potvrdenie si nesie len zoznam.
  tickets.value = tickets.value.map(row => row === ticket
    ? { ...updated, event: ticket.event, attendeeOnly: ticket.attendeeOnly, rsvpToken: ticket.rsvpToken }
    : row)
  toast.success(t('questionnaire.saved'))
}

async function loadSubscriptions() {
  subscriptions.value = await mySubscriptions()
}

function switchList(value: ListKey) {
  if (list.value === value) return
  list.value = value
  page.value = 1
  syncQuery()
}

function goToPage(next: number) {
  page.value = next
  syncQuery()
}

function syncQuery() {
  router.replace({
    query: {
      ...(list.value === 'past' ? { list: 'past' } : {}),
      ...(page.value > 1 ? { page: String(page.value) } : {}),
    },
  })
}

watch(() => [list.value, page.value], load)

function venueLabel(ticket: TicketItem): string | null {
  const event = ticket.event
  if (!event) return null
  return event.venue?.name ?? event.locationName ?? null
}

/** Účastníkova vstupenka v cudzej objednávke (API mu posiela len jeho miesta). */
function seat(ticket: TicketItem): AdmissionItem | undefined {
  return ticket.attendeeOnly ? ticket.admissions[0] : undefined
}

/** QR kód vzniká až po potvrdení účasti. */
function hasQr(admission: AdmissionItem): boolean {
  return admission.status === 'valid' && (admission.confirmationStatus === null || admission.confirmationStatus === 'confirmed')
}

function statusLabel(ticket: TicketItem): string {
  const own = seat(ticket)
  if (!own) return ticket.statusLabel
  return own.status === 'valid' ? own.confirmationStatusLabel ?? own.statusLabel : own.statusLabel
}

function statusClass(ticket: TicketItem): string {
  const own = seat(ticket)
  if (own) {
    if (own.status !== 'valid') return 'bg-red-100 text-red-700'
    return own.confirmationStatus === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700'
  }
  if (ticket.status === 'cancelled') return 'bg-red-100 text-red-700'
  if (ticket.status === 'reserved') return 'bg-amber-100 text-amber-800'
  return 'bg-emerald-100 text-emerald-700'
}

/**
 * Zrušiť sa dá len to, čo ešte len bude a nie je zrušené. Samotné pravidlo
 * („má platné hlavné miesto") drží API — tu ide len o to, aby sa nepýtalo
 * tlačidlo, ktoré nemá čo robiť.
 */
function canCancel(ticket: TicketItem): boolean {
  return list.value === 'upcoming' && !ticket.attendeeOnly && ticket.status !== 'cancelled' && Boolean(ticket.event?.id)
}

function calendarUrl(eventId: number): string {
  return `${BASE_URL}/events/${eventId}/calendar.ics`
}

async function cancel(ticket: TicketItem) {
  if (!ticket.event?.id) return
  if (!window.confirm(t('myTickets.cancelConfirm'))) return

  cancelling.value = ticket.uuid
  try {
    await cancelOwnRegistration(ticket.event.id)
    toast.success(t('myTickets.cancelled'))
    await load()
  } catch (e: unknown) {
    toast.error((e as { response?: { data?: { message?: string } } })?.response?.data?.message ?? t('myTickets.cancelFailed'))
  } finally {
    cancelling.value = null
  }
}

async function unsubscribe(subscription: MySubscription) {
  unsubscribing.value = subscription.id
  try {
    await cancelMySubscription(subscription.id)
    subscriptions.value = subscriptions.value.filter((s) => s.id !== subscription.id)
    toast.success(t('myTickets.unsubscribed'))
  } catch {
    toast.error(t('myTickets.unsubscribeFailed'))
  } finally {
    unsubscribing.value = null
  }
}

load()
loadSubscriptions()
</script>
