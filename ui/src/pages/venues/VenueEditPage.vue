<template>
  <div class="edit-shell">
    <div class="edit-card">
      <EditPageHeader :back-to="indexRoute" :back-label="t('venues.form.back')" kind="venue" :scope="scope" :values="readinessValues"
        :title="fileableId ? t('venues.form.editTitle') : t('venues.form.createTitle')" />
      <p v-if="serverError" ref="errorBanner" class="text-red-600 mt-2">{{ serverError }}</p>

      <form class="grid gap-4 mt-4" @submit.prevent="submit">
        <SimilarRecords :scope="scope" resource="venues" :name="form.name" :exclude-id="route.params.id ? Number(route.params.id) : null" :municipality="address.municipalityId" :street="address.street" />
        <fieldset class="field-group">
          <legend class="field-legend">{{ t('venues.sections.basic') }}</legend>
          <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
            <FormField v-model="form.name" :label="t('venues.fields.name')" required maxlength="250" :error="errors.name" class="lg:col-span-2" />
            <!-- Správca miesta = kanál, ktorý smie miesto upravovať (canal_venue.is_owner).
                 Nie je to nájomca: kanály, ktorých podujatia sa tu konajú, sa
                 pripájajú samy. V dashboarde ostáva povinný (bez neho by si
                 používateľ miesto založil a stratil k nemu prístup), admin
                 ho môže nechať prázdny — miesto potom spravuje on. -->
            <FormField v-model="form.owner_canal_id" :label="t('venues.fields.ownerCanal')" :required="scope !== 'admin'"
              :hint="t('venues.fields.ownerCanalHint')" :error="errors.owner_canal_id ?? errors.canal_id" class="lg:col-span-2">
              <template #default="{ value, invalid, update }">
                <SearchableSelect :model-value="value ?? null" :options="canalOptions" :source="`/${scope}/canals`" :invalid="invalid" @update:model-value="update" />
                <button v-if="scope === 'admin' && value" type="button" class="mt-1 text-sm text-blue-700" @click="update(null)">
                  {{ t('venues.fields.ownerCanalNone') }}
                </button>
              </template>
            </FormField>
            <FormField v-model="form.category" :label="t('venues.fields.category')" maxlength="100" :error="errors.category" :placeholder="t('venues.fields.categoryPlaceholder')" />
            <FormField v-model="form.capacity" type="number" :label="t('venues.fields.capacity')" min="0" max="1000000" step="1" :error="errors.capacity" />
            <!-- Editor + AI pomocník (poznámky z kontroly, pripravenosť, vylepšenie) v jednom komponente. -->
            <DescriptionField v-model="form.body" :label="t('venues.fields.description')" :error="errors.body" min-height="130px"
              kind="venue" :scope="scope" :values="readinessValues" :name="form.name" :context="aiContext"
              :record-id="fileableId" class="lg:col-span-2" />
          </div>
        </fieldset>

        <AddressFieldset ref="addressFields" v-model="address" :scope="scope" :errors="errors" municipality-key="village_id" />

        <!-- AI doplnenie stojí až za názvom a adresou a ukáže sa, až keď je
             názov napísaný: hľadá sa podľa toho, čo už vo formulári je, takže
             nemá vlastné polia a na prázdnom formulári nemá čo ponúknuť. -->
        <div v-if="detectName" class="rounded-xl border border-blue-200 bg-blue-50 p-4">
          <p class="flex items-center gap-2 text-sm font-semibold text-blue-700">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            {{ t('venues.detect.title') }}
          </p>
          <p class="mt-1 text-sm text-blue-800">
            {{ detectCity ? t('venues.detect.lead', { name: detectName, city: detectCity }) : t('venues.detect.needCity') }}
          </p>
          <div class="mt-3 flex flex-wrap items-center gap-3">
            <button type="button" class="btn btn-sm btn-primary" :disabled="detecting || !detectCity" @click="runDetect">
              {{ detecting ? t('venues.detect.running') : t('venues.detect.run') }}
            </button>
            <span v-if="detectError" class="text-sm text-red-600">{{ detectError }}</span>
          </div>
          <div v-if="detectResult" class="mt-3 rounded-lg border border-blue-200 bg-white p-3 text-sm">
            <p class="mb-2 font-semibold text-slate-800">{{ t('venues.detect.result') }}</p>
            <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-slate-700">
              <template v-for="(val, key) in detectSummary" :key="key">
                <dt class="text-slate-500">{{ key }}</dt>
                <dd class="truncate">{{ val }}</dd>
              </template>
            </dl>
            <div class="mt-3 flex gap-2">
              <button type="button" class="btn btn-sm btn-primary" @click="applyDetect">{{ t('venues.detect.apply') }}</button>
              <button type="button" class="btn btn-sm btn-secondary" @click="detectResult = null">{{ t('ai.discard') }}</button>
            </div>
          </div>
        </div>

        <ContactFieldset v-model:email="form.email" v-model:phone="form.phone" v-model:website="form.website"
          kind="venues" :errors="errors" :website-issue="websiteIssue" />

        <fieldset class="field-group">
          <legend class="field-legend">{{ t('venues.fields.transitTitle') }}</legend>
          <p class="mb-3 text-sm text-slate-500">{{ t('venues.fields.transitLead') }}</p>
          <div v-if="transitInfo?.stops?.length" class="mb-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 ring-1 ring-inset ring-slate-200">
            <span class="font-semibold text-slate-700">{{ t('venues.fields.transitDetected') }}</span>
            <span class="ml-1">
              {{ transitInfo.stops.map(s => s.lines.length ? `${s.name} (${s.lines.join(', ')})` : s.name).join(' · ') }}
            </span>
          </div>
          <div class="grid grid-cols-1 gap-3">
            <label class="grid gap-1 text-sm">
              <span class="font-medium text-slate-700">{{ t('venues.fields.transitNote') }}</span>
              <textarea
                v-model="transitNote"
                rows="3"
                maxlength="1000"
                :placeholder="t('venues.fields.transitNotePlaceholder')"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
              />
              <span v-if="errors['transit_info.note']" class="text-xs text-red-600">{{ errors['transit_info.note'] }}</span>
            </label>
            <label class="grid gap-1 text-sm">
              <span class="font-medium text-slate-700">{{ t('venues.fields.parkingNote') }}</span>
              <textarea
                v-model="parkingNote"
                rows="2"
                maxlength="500"
                :placeholder="t('venues.fields.parkingNotePlaceholder')"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
              />
              <span v-if="errors['transit_info.parking_note']" class="text-xs text-red-600">{{ errors['transit_info.parking_note'] }}</span>
            </label>
          </div>
        </fieldset>

        <!-- Pri úprave až s načítaným stavom, inak by kým beží načítanie hlásila „Ešte neuložené". -->
        <PublishBar v-if="isCreate || savedStatus !== null" v-model="form.status" :saved-status="savedStatus" :saving="saving" :cancel-to="indexRoute" :blocked-reason="unpublishBlockedReason" />
      </form>
    </div>

    <div class="edit-card grid gap-6">
      <RecordImages ref="images" kind="venues" fileable-type="venue" :fileable-id="fileableId" />

      <AddressMapField v-model="address" :errors="errors" />
    </div>
  </div>
</template>

<script setup lang="ts">
import SimilarRecords from '@/components/SimilarRecords.vue'
import SearchableSelect from '@/components/SearchableSelect.vue'
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { showVenue, createVenue, updateVenue, detectVenue } from '@/api/venues'
import { addressFrom, emptyAddress, toAddressPayload } from '@/api/address'
import type { CoordinatesSource, VenueTransitInfo } from '@/types'
import { uploadFiles } from '@/api/files'
import { t } from '@/i18n'
import { useToast } from '@/composables/useToast'
import { useReturnAfterSave } from '@/composables/useReturnAfterSave'
import { useFormOptions, type SelectOption } from '@/composables/useFormOptions'
import { useAuthStore } from '@/stores/auth'
import { provideFormValidation } from '@/composables/useFormValidation'
import { useWebsiteIssue } from '@/composables/useWebsiteIssue'
import { scrollToError } from '@/utils/scrollToError'
import DescriptionField from '@/components/ai/DescriptionField.vue'
import EditPageHeader from '@/components/EditPageHeader.vue'
import AddressFieldset from '@/components/AddressFieldset.vue'
import AddressMapField from '@/components/AddressMapField.vue'
import ContactFieldset from '@/components/ContactFieldset.vue'
import PublishBar from '@/components/PublishBar.vue'
import { savedMessage } from '@/utils/publishFlow'
import RecordImages from '@/components/RecordImages.vue'
import FormField from '@/components/FormField.vue'

const props = defineProps<{ scope?: 'dashboard' | 'admin' }>()
const route = useRoute(); const toast = useToast()
const returnAfterSave = useReturnAfterSave()
const scope = computed(() => props.scope ?? (route.path.startsWith('/admin') ? 'admin' : 'dashboard'))
const prefix = computed(() => scope.value === 'admin' ? '/admin' : '/dashboard')
const isCreate = computed(() => !route.params.id)
const indexRoute = computed(() => `${prefix.value}/venues`)

const savedId = ref<number | null>(null)
const fileableId = computed(() => route.params.id ? Number(route.params.id) : savedId.value)

const auth = useAuthStore()
const { canals, loadCanals } = useFormOptions(scope.value)

const validation = provideFormValidation()

const form = ref({
  name: '',
  owner_canal_id: null as number | null,
  capacity: null as number | null,
  category: '',
  website: '',
  email: '',
  phone: '',
  body: '',
  status: 'draft',
})

// Adresa aj poloha žijú v AddressFieldset / AddressMapField — vrátane PSČ z
// číselníka a geokódera. Rovnaký kus formulára má aj editor kanála.
const address = ref(emptyAddress())
const addressFields = ref<InstanceType<typeof AddressFieldset> | null>(null)
const images = ref<InstanceType<typeof RecordImages> | null>(null)
const transitInfo = ref<VenueTransitInfo | null>(null)
const transitNote = ref('')
const parkingNote = ref('')

/**
 * Hodnoty pre ukazovateľ pripravenosti pod menami z `config/content_review.php`.
 * Obec sa musí premenovať: miesto ju má v `village_id`, kanál v
 * `municipality_id`, a konfigurácia pozná len jedno meno — rovnako ako
 * `addressFrom()` a PublishReadiness::valuesFrom() na serveri.
 */
const readinessValues = computed(() => ({
  ...form.value,
  municipality_id: address.value.municipalityId,
  image: images.value?.hasImages ?? false,
}))

/** Obec ako kontext pre AI — bez nej model o polohe radšej nepíše. */
const aiContext = computed(() => addressFields.value?.municipalityName ?? undefined)

const errors = ref<Record<string, string>>({})

// Upozornenie na neodpovedajúcu webovú adresu (overuje sa na pozadí,
// viď App\Services\Attributes na backende).
const { apply: applyWebsiteIssue, issue: websiteIssue } = useWebsiteIssue(() => form.value.website)
const serverError = ref<string | null>(null)
const errorBanner = ref<HTMLElement | null>(null)
const saving = ref(false)

/** Prečo sa zverejnenie nedá zrušiť (odkazuje naň zverejnené podujatie). */
const unpublishBlockedReason = ref<string | null>(null)
/** Stav, ako je uložený na serveri — lišta ukazuje ten, nie rozkliknutý. */
const savedStatus = ref<string | null>(null)

// Kanál pre nové miesto: aktívny kanál používateľa, inak prvý dostupný.
// Rovnaká predvoľba ako v editore eventu — organizátor s jedným kanálom ho
// nemá čo vyberať ručne.
watch(() => auth.canalId, (id) => {
  if (isCreate.value && scope.value !== 'admin' && id && !form.value.owner_canal_id) form.value.owner_canal_id = id
}, { immediate: true })

watch(canals, (list) => {
  if (isCreate.value && scope.value !== 'admin' && list.length > 0 && form.value.owner_canal_id === null) {
    form.value.owner_canal_id = list[0].id
  }
})

// Kanál práve upravovaného miesta. `loadCanals()` ťahá len prvú stránku
// kanálov — keď v nej chýba, select by ostal prázdny, hoci miesto kanál má.
const venueCanal = ref<SelectOption | null>(null)

const canalOptions = computed(() => {
  const own = venueCanal.value
  if (!own || canals.value.some(c => c.id === own.id)) return canals.value
  return [own, ...canals.value]
})

const detecting = ref(false)
const detectError = ref<string | null>(null)
const detectResult = ref<Record<string, unknown> | null>(null)

// Detekcia hľadá podľa názvu a obce z formulára. Pod tri znaky je názov ešte
// len rozpísaný a panel by pri písaní preblikával.
const detectName = computed(() => {
  const name = form.value.name.trim()
  return name.length >= 3 ? name : ''
})
const detectCity = computed(() => addressFields.value?.municipalityName ?? '')

const detectSummary = computed(() => {
  const p = detectResult.value?.['venue_store_payload'] as Record<string, unknown> | undefined
  if (!p) return {}
  return Object.fromEntries(
    Object.entries(p).filter(([, v]) => v !== null && v !== '' && v !== undefined)
  )
})

async function runDetect() {
  detectError.value = null
  detectResult.value = null
  detecting.value = true
  try {
    const res = await detectVenue(detectName.value, detectCity.value, address.value.country || undefined)
    if (!(res['success'] as boolean)) throw new Error((res['error'] as string) ?? t('venues.detect.failed'))
    detectResult.value = res
  } catch (e: unknown) {
    detectError.value =
      (e as { response?: { data?: { message?: string } } })?.response?.data?.message ??
      (e as Error)?.message ??
      t('venues.detect.failed')
  } finally {
    detecting.value = false
  }
}

function applyDetect() {
  const p = detectResult.value?.['venue_store_payload'] as Record<string, unknown> | undefined
  if (!p) return
  if (p['name']) form.value.name = p['name'] as string
  if (p['website']) form.value.website = p['website'] as string
  if (p['email']) form.value.email = p['email'] as string
  if (p['phone']) form.value.phone = p['phone'] as string
  if (p['body']) form.value.body = p['body'] as string
  address.value = {
    municipalityId: (p['village_id'] as number) ?? address.value.municipalityId,
    street: (p['street'] as string) || address.value.street,
    postcode: (p['postcode'] as string) || address.value.postcode,
    country: (p['country'] as string) || address.value.country,
    latitude: (p['latitude'] as number) ?? address.value.latitude,
    longitude: (p['longitude'] as number) ?? address.value.longitude,
    coordinatesSource: (p['coordinates_source'] as CoordinatesSource) ?? null,
  }
  detectResult.value = null
  toast.success(t('venues.detect.applied'))

  // Detekcia obec a ulicu nájde častejšie než súradnice. Keď mapa ostane
  // prázdna, dotiahne ju geokóder z práve doplnenej adresy.
  if (address.value.latitude == null || address.value.longitude == null) {
    addressFields.value?.geocode()
  }
}

onMounted(async () => {
  loadCanals()
  if (!isCreate.value) {
    try {
      const v = await showVenue(scope.value, Number(route.params.id))
      form.value = {
        name: v.name,
        owner_canal_id: v.ownerCanalId,
        capacity: v.capacity ?? null,
        category: v.category ?? '',
        website: v.website ?? '',
        email: v.email ?? '',
        phone: v.phone ?? '',
        body: v.body ?? '',
        status: v.status,
      }
      const own = v.canalsList.find(c => c.id === v.ownerCanalId)
      venueCanal.value = own ? { id: own.id, name: own.name } : null
      unpublishBlockedReason.value = v.unpublishBlockedReason
      savedStatus.value = v.status
      address.value = addressFrom(v)
      transitInfo.value = v.transitInfo ?? null
      transitNote.value = v.transitInfo?.note ?? ''
      parkingNote.value = v.transitInfo?.parking_note ?? ''
      applyWebsiteIssue(v)
    } catch { serverError.value = t('venues.form.loadFailed') }
  }
})

function buildTransitPayload(): VenueTransitInfo | null {
  const note = transitNote.value.trim() || null
  const pNote = parkingNote.value.trim() || null
  const existing = transitInfo.value

  if (!existing && !note && !pNote) {
    return null
  }

  return {
    source: existing?.source ?? 'manual',
    fetched_at: existing?.fetched_at ?? new Date().toISOString(),
    stops: existing?.stops ?? [],
    train_station: existing?.train_station ?? null,
    bus_station: existing?.bus_station ?? null,
    parking: existing?.parking ?? [],
    note,
    parking_note: pNote,
  }
}

function payload(): Record<string, unknown> {
  return {
    ...form.value,
    ...toAddressPayload(address.value, 'village_id'),
    transit_info: buildTransitPayload(),
  }
}

// Admin miesto nezlučuje — server pri podozrení na duplicitu vráti 409 a admin
// rozhodne, či založí nový záznam napriek tomu.
async function createVenueConfirmingDuplicate() {
  try {
    return await createVenue(payload(), scope.value)
  } catch (e: unknown) {
    const resp = (e as { response?: { status?: number; data?: { message?: string } } })?.response
    if (resp?.status !== 409 || !window.confirm(t('venues.form.duplicateConfirm', { message: resp.data?.message ?? '' }))) throw e
    return await createVenue({ ...payload(), allow_duplicate: true }, scope.value)
  }
}

async function submit() {
  validation.markValidated()
  errors.value = {}; serverError.value = null; saving.value = true
  try {
    if (isCreate.value) {
      const v = await createVenueConfirmingDuplicate()
      savedId.value = v.id
      const pending = images.value?.pendingFiles ?? []
      if (pending.length && !v.reused) {
        const fd = new FormData()
        fd.append('fileable_type', 'venue')
        fd.append('fileable_id', String(v.id))
        pending.forEach(f => fd.append('files[]', f))
        await uploadFiles(fd)
      }
      // Znovupoužité miesto si drží svoj stav — o tom, čo sa stalo, hovorí hláška o zlúčení.
      savedStatus.value = v.status
      toast.success(v.reused ? t(v.filledFields?.length ? 'venues.form.reusedFilled' : 'venues.form.reused') : savedMessage(null, v.status))
      returnAfterSave(`${prefix.value}/venues/${v.id}`)
    } else {
      const updated = await updateVenue(Number(route.params.id), payload(), scope.value)
      toast.success(savedMessage(savedStatus.value, updated.status))
      savedStatus.value = updated.status
      unpublishBlockedReason.value = updated.unpublishBlockedReason
      returnAfterSave(`${prefix.value}/venues/${route.params.id}`)
    }
  } catch (e: unknown) {
    const resp = (e as { response?: { data?: { errors?: Record<string, string[]>; message?: string } } })?.response?.data
    if (resp?.errors) errors.value = Object.fromEntries(Object.entries(resp.errors).map(([k, v]) => [k, v[0]]))
    serverError.value = resp?.message ?? t('venues.form.saveFailed')
    await scrollToError(errorBanner)
  } finally { saving.value = false }
}
</script>
