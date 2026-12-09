<template>
  <!-- Bez práva spravovať kanál API odpovie 403 a karta sa neukáže. -->
  <section v-if="stats && canalId" class="rounded-xl border p-5"
    :class="few ? 'border-teal-200 bg-teal-50' : 'border-slate-200 bg-white'">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="min-w-0">
        <h2 class="mb-1 text-lg">{{ t('dashboardFollowers.title') }}</h2>
        <p v-if="few" class="text-slate-600">{{ stats.total ? t('dashboardFollowers.fewLead') : t('dashboardFollowers.noneLead') }}</p>
        <p v-if="stats.total" class="text-slate-700">
          <strong>{{ plural('canalContacts.counts.followers', stats.total) }}</strong>
          · {{ t('dashboardFollowers.emails', { n: stats.emails }) }}
          · {{ t('dashboardFollowers.silent', { n: stats.silent }) }}
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" class="btn btn-primary" @click="open = true">{{ t('dashboardFollowers.import') }}</button>
        <RouterLink v-if="stats.total" :to="`/dashboard/canals/${canalId}`" class="btn btn-secondary">{{ t('dashboardFollowers.manage') }}</RouterLink>
      </div>
    </div>
    <CanalContactsImportDialog v-if="open" :canal-id="canalId" @close="open = false" @imported="load" />
  </section>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { fetchCanalFollowerStats, type CanalFollowerStats } from '@/api/canalContacts'
import CanalContactsImportDialog from '@/components/CanalContactsImportDialog.vue'
import { plural, t } from '@/i18n'
import { useAuthStore } from '@/stores/auth'

const FEW = 20

const auth = useAuthStore()
const canalId = computed(() => auth.canalId)
const stats = ref<CanalFollowerStats | null>(null)
const open = ref(false)
const few = computed(() => (stats.value?.total ?? 0) < FEW)
let version = 0

async function load() {
  const id = ++version
  const canal = canalId.value
  if (!canal) { stats.value = null; return }
  try {
    const result = await fetchCanalFollowerStats(canal)
    if (id === version) stats.value = result
  } catch {
    if (id === version) stats.value = null
  }
}

watch(canalId, load, { immediate: true })
</script>
