<template>
  <div class="mx-auto w-full max-w-[1320px] px-4 pt-6 pb-8">
    <PublicEventList
      :heading="heading"
      :subheading="description"
      :municipality="municipalityFilter"
      :tags="tagFilter"
      :range="rangeFilter"
      :list="listFilter"
    />

    <section
      v-if="variant === 'municipality'"
      class="mt-6 rounded-2xl border border-blue-100 bg-blue-50/70 p-5"
    >
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="text-sm font-bold text-slate-900">
            📬 Každý štvrtok prehľad podujatí v meste {{ resolvedName || slug }}
          </h2>
          <p class="mt-0.5 text-xs text-slate-600">
            Raz týždenne e-mail s akciami na najbližší víkend. Bez registrácie, odhlásenie jedným klikom.
          </p>
        </div>

        <p v-if="digestSubscribed" class="text-sm font-semibold text-emerald-700">
          ✓ Odber pre {{ resolvedName || slug }} je zapnutý.
        </p>
        <form v-else class="flex flex-wrap items-center gap-2" @submit.prevent="subscribeCityDigest">
          <input
            v-model.trim="digestEmail"
            type="email"
            required
            maxlength="190"
            class="form-input w-full sm:w-56"
            placeholder="vas@email.sk"
            aria-label="E-mail pre týždenný prehľad"
          />
          <input v-model="digestWebsite" type="text" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
          <button
            type="submit"
            :disabled="digestBusy"
            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
          >
            {{ digestBusy ? 'Ukladám…' : 'Odoberať' }}
          </button>
        </form>
      </div>
      <p v-if="digestError" class="mt-2 text-xs text-red-600">{{ digestError }}</p>
    </section>

    <section
      v-if="variant === 'municipality' && cityPrograms.length"
      class="mt-8 rounded-2xl border border-slate-200 bg-white p-5"
    >
      <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-semibold text-slate-900">
          📋 Pravidelný program farností, zborov a centier ({{ resolvedName || slug }})
        </h2>
        <RouterLink to="/organizatori?program=1" class="text-xs font-semibold text-blue-600 hover:underline">
          Všetky programy →
        </RouterLink>
      </div>
      <ul class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="canal in cityPrograms" :key="canal.id">
          <RouterLink
            :to="publicCanalPath({ id: canal.id, slug: canal.slug })"
            class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-900 no-underline transition hover:border-blue-300 hover:bg-blue-50/40"
          >
            <span class="truncate">{{ canal.name }}</span>
            <span class="shrink-0 rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700">{{ canal.noticesCount }}</span>
          </RouterLink>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useHead } from '@unhead/vue'
import PublicEventList from '@/components/PublicEventList.vue'
import { showPublicMunicipality } from '@/api/municipalities'
import { listPublicCanalsDirectory, type CanalDirectoryItem } from '@/api/canals'
import { indexTags } from '@/api/tags'
import { tagLabel } from '@/utils/tagLabel'
import { absoluteUrl, publicArchivePath, publicCanalPath, publicMunicipalityPath, publicTagPath, publicWeekendPath, PUBLIC_EVENTS } from '@/utils/publicUrl'
import http from '@/api'
import { useI18n, currentLocale } from '@/i18n'

const { t } = useI18n()

/**
 * Verejný katalóg podujatí a jeho landing varianty.
 *
 * Každý variant má vlastnú adresu, `title`, popis a `canonical` — to je celý
 * dôvod jeho existencie. Predtým bol zoznam len homepage s query parametrami,
 * takže „podujatia v Košiciach" ani „tento víkend" nemali čo indexovať.
 *
 * Serverom vykreslenú podobu tých istých adries pre crawlerov vracia
 * `PrerenderController` na backende; nadpisy a popisy sú zámerne rovnaké.
 */
const props = withDefaults(defineProps<{
  variant?: 'all' | 'weekend' | 'municipality' | 'tag' | 'archive'
  slug?: string
}>(), {
  variant: 'all',
  slug: '',
})

/** Názov obce/štítku poznáme až po dotaze — do vtedy stojí nadpis na slugu. */
const resolvedName = ref<string | null>(null)
const cityPrograms = ref<CanalDirectoryItem[]>([])
const digestEmail = ref('')
const digestWebsite = ref('')
const digestBusy = ref(false)
const digestSubscribed = ref(false)
const digestError = ref<string | null>(null)

async function subscribeCityDigest() {
  if (!digestEmail.value || !props.slug) return
  digestBusy.value = true
  digestError.value = null
  try {
    await http.post(`/municipalities/${encodeURIComponent(props.slug)}/subscription`, {
      email: digestEmail.value,
      locale: currentLocale(),
      website: digestWebsite.value || undefined,
    })
    digestSubscribed.value = true
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    digestError.value = err.response?.data?.message ?? 'Nepodarilo sa zapnúť odber.'
  } finally {
    digestBusy.value = false
  }
}

const municipalityFilter = computed(() => (props.variant === 'municipality' ? props.slug : null))
const tagFilter = computed(() => (props.variant === 'tag' ? props.slug : null))
const rangeFilter = computed(() => (props.variant === 'weekend' ? 'weekend' : null))
/** Archív si pýta uplynulé podujatia; ostatné varianty berú predvolený výpis. */
const listFilter = computed(() => (props.variant === 'archive' ? 'past' : null))

const label = computed(() => resolvedName.value ?? props.slug)

const heading = computed(() => {
  switch (props.variant) {
    case 'weekend': return t('public.seo.listHeadingWeekend')
    case 'archive': return t('public.seo.archiveHeading')
    case 'municipality':
    case 'tag': return t('public.seo.listHeadingLabel', { label: label.value })
    default: return t('public.seo.listHeading')
  }
})

const title = computed(() => {
  switch (props.variant) {
    case 'weekend': return t('public.seo.listHeadingWeekend')
    case 'archive': return t('public.seo.archiveTitle')
    case 'municipality': return t('public.seo.listTitleMunicipality', { label: label.value })
    case 'tag': return t('public.seo.listTitleTag', { label: label.value })
    default: return t('public.seo.homeTitle')
  }
})

const description = computed(() => {
  switch (props.variant) {
    case 'weekend': return t('public.seo.listDescriptionWeekend')
    case 'archive': return t('public.seo.archiveDescription')
    case 'municipality': return t('public.seo.listDescriptionMunicipality', { label: label.value })
    case 'tag': return t('public.seo.listDescriptionTag', { label: label.value })
    default: return t('public.seo.homeDescription')
  }
})

const canonical = computed(() => {
  switch (props.variant) {
    case 'weekend': return publicWeekendPath()
    case 'archive': return publicArchivePath()
    case 'municipality': return publicMunicipalityPath(props.slug)
    case 'tag': return publicTagPath(props.slug)
    default: return PUBLIC_EVENTS
  }
})

useHead(computed(() => ({
  title: `${title.value} | Tixio`,
  link: [{ rel: 'canonical', href: absoluteUrl(canonical.value) }],
  meta: [
    { name: 'description', content: description.value },
    { property: 'og:type', content: 'website' },
    { property: 'og:title', content: title.value },
    { property: 'og:description', content: description.value },
    { property: 'og:url', content: absoluteUrl(canonical.value) },
  ],
})))

/**
 * Slug sám o sebe nie je nadpis („bratislava"), preto sa dotiahne čitateľný
 * názov. Zlyhanie je neškodné — stránka ostane pri slugu a zoznam sa načíta
 * tak či tak.
 */
async function resolveName() {
  resolvedName.value = null
  cityPrograms.value = []

  try {
    if (props.variant === 'municipality') {
      const [muni, programs] = await Promise.all([
        showPublicMunicipality(props.slug),
        listPublicCanalsDirectory({ municipality_slug: props.slug, has_notices: true, per_page: 9 }).catch(() => null),
      ])
      resolvedName.value = muni.name
      cityPrograms.value = programs?.data ?? []
    } else if (props.variant === 'tag') {
      const tags = (await indexTags()).flatMap((group) => group.tags)
      const matched = tags.find((tag) => tag.slug === props.slug)
      resolvedName.value = matched ? tagLabel(matched) : null
    }
  } catch {
    resolvedName.value = null
  }
}

watch(() => [props.variant, props.slug], resolveName)
onMounted(resolveName)
</script>
