<template>
  <Teleport to="body">
    <div
      v-if="helpModalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      aria-labelledby="pwa-install-title"
      @click.self="closeHelpModal"
    >
      <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <div class="mb-4 flex items-start justify-between gap-3">
          <div class="flex items-center gap-3">
            <img src="/icon-192.png" alt="Tixio" class="h-11 w-11 shrink-0 rounded-xl shadow-sm" />
            <div>
              <h2 id="pwa-install-title" class="text-lg font-bold text-slate-900">
                {{ t('pwa.modalTitle') }}
              </h2>
              <p class="mt-0.5 text-xs text-slate-500">
                {{ t('pwa.modalSubtitle') }}
              </p>
            </div>
          </div>
          <button
            type="button"
            class="cursor-pointer text-slate-400 hover:text-slate-700"
            :aria-label="t('pwa.close')"
            @click="closeHelpModal"
          >
            ✕
          </button>
        </div>

        <div v-if="isInstalled" class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">
          {{ t('pwa.alreadyInstalled') }}
        </div>

        <div v-else class="space-y-3 text-sm text-slate-700">
          <template v-if="platform === 'ios'">
            <p class="font-medium text-slate-900">{{ t('pwa.iosHeading') }}</p>
            <ol class="list-decimal space-y-2 pl-5 text-slate-600">
              <li>{{ t('pwa.iosStep1') }}</li>
              <li>{{ t('pwa.iosStep2') }}</li>
              <li>{{ t('pwa.iosStep3') }}</li>
            </ol>
          </template>

          <template v-else-if="platform === 'android'">
            <p class="font-medium text-slate-900">{{ t('pwa.androidHeading') }}</p>
            <ol class="list-decimal space-y-2 pl-5 text-slate-600">
              <li>{{ t('pwa.androidStep1') }}</li>
              <li>{{ t('pwa.androidStep2') }}</li>
              <li>{{ t('pwa.androidStep3') }}</li>
            </ol>
          </template>

          <template v-else>
            <p class="font-medium text-slate-900">{{ t('pwa.desktopHeading') }}</p>
            <ol class="list-decimal space-y-2 pl-5 text-slate-600">
              <li>{{ t('pwa.desktopStep1') }}</li>
              <li>{{ t('pwa.desktopStep2') }}</li>
            </ol>
          </template>
        </div>

        <div class="mt-5 flex justify-end">
          <button
            type="button"
            class="cursor-pointer rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
            @click="closeHelpModal"
          >
            {{ t('pwa.close') }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { onBeforeUnmount, watch } from 'vue'
import { usePwaInstall } from '@/composables/usePwaInstall'
import { useI18n } from '@/i18n'

const { helpModalOpen, isInstalled, platform, closeHelpModal } = usePwaInstall()
const { t } = useI18n()

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape') {
    closeHelpModal()
  }
}

watch(helpModalOpen, (open) => {
  if (typeof window === 'undefined') return
  if (open) {
    window.addEventListener('keydown', onKeydown)
  } else {
    window.removeEventListener('keydown', onKeydown)
  }
})

onBeforeUnmount(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', onKeydown)
  }
})
</script>
