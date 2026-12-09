<template>
  <!-- Natívny <details> zámerne (ako FormSection): klávesnica aj čítačka fungujú
       bez JS. Zbalená karta v hlavičke ukáže zhrnutie, napr. „1 člen". -->
  <details class="show-card collapsible group" :open="open" @toggle="sync">
    <summary class="flex cursor-pointer items-center justify-between gap-3">
      <h2 class="text-base font-semibold text-slate-800">{{ title }}</h2>
      <span class="flex shrink-0 items-center gap-2">
        <span v-if="summary" class="text-xs text-slate-500">{{ summary }}</span>
        <span class="text-slate-400 transition-transform group-open:rotate-180" aria-hidden="true">▾</span>
      </span>
    </summary>

    <div class="mt-3">
      <slot />
    </div>
  </details>
</template>

<script setup lang="ts">
import { ref } from 'vue'

const props = withDefaults(defineProps<{
  title: string
  /** Čo je vnútri, kým je karta zbalená. */
  summary?: string
  defaultOpen?: boolean
}>(), { summary: '', defaultOpen: false })

const open = ref(props.defaultOpen)

function sync(e: Event) {
  open.value = (e.target as HTMLDetailsElement).open
}
</script>
