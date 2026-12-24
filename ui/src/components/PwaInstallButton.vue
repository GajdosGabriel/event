<template>
  <button
    v-if="variant === 'footer' || !isInstalled"
    type="button"
    :class="buttonClass"
    @click="openInstall"
  >
    <AppIcon name="download" class="h-4 w-4 shrink-0" />
    <span>{{ t('pwa.downloadButton') }}</span>
  </button>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import AppIcon from '@/components/AppIcon.vue'
import { usePwaInstall } from '@/composables/usePwaInstall'
import { useI18n } from '@/i18n'

const props = withDefaults(defineProps<{
  variant?: 'footer' | 'mobile-menu'
}>(), {
  variant: 'footer',
})

const { isInstalled, openInstall } = usePwaInstall()
const { t } = useI18n()

const buttonClass = computed(() =>
  props.variant === 'mobile-menu'
    ? 'nav-top-link flex w-full cursor-pointer items-center gap-2 rounded-lg px-2 py-2.5 text-left hover:bg-white/10'
    : 'inline-flex cursor-pointer items-center gap-1.5 text-slate-600 hover:text-slate-900',
)
</script>
