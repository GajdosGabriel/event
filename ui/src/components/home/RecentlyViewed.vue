<template>
  <!-- Zámerne nenápadné: skratka pre toho, kto sa vracia, nie ďalší obsah.
       Kto ešte žiadny kanál neotvoril, nevidí vôbec nič. -->
  <nav
    v-if="canals.length"
    :aria-label="t('public.recent.title')"
    class="flex flex-wrap items-baseline gap-x-3 gap-y-1 text-sm"
    :class="{ 'rounded-xl border border-slate-200 bg-white px-4 py-3': variant === 'panel' }"
  >
    <span class="text-xs text-slate-400" :class="{ grow: variant === 'panel' }">{{ t('public.recent.title') }}</span>
    <RouterLink
      v-for="canal in canals"
      :key="canal.id"
      :to="publicCanalPath({ id: canal.id, slug: canal.slug })"
      :title="canal.name"
      class="truncate text-slate-700 no-underline hover:text-blue-700 hover:underline"
      :class="variant === 'panel' ? 'order-1 w-full' : 'max-w-[14rem]'"
    >{{ canal.name }}</RouterLink>
    <button type="button" class="ml-auto text-xs text-slate-400 hover:text-slate-700 hover:underline" @click="clear">
      {{ t('public.recent.clear') }}
    </button>
  </nav>
</template>

<script setup lang="ts">
import { useRecentViews } from '@/composables/useRecentViews'
import { publicCanalPath } from '@/utils/publicUrl'
import { useI18n } from '@/i18n'

defineProps<{
  /** `panel` do bočného stĺpca, `strip` jeden riadok na úzkych obrazovkách. */
  variant: 'panel' | 'strip'
}>()

const { t } = useI18n()
const { canals, clear } = useRecentViews()
</script>
