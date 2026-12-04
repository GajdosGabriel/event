<template>
  <!-- Osoby nemajú fotky: cudziu tvár z plagátu bez súhlasu neukazujeme. -->
  <span
    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700"
    aria-hidden="true"
  >{{ initials }}</span>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ name: string }>()

const initials = computed(() => {
  const words = props.name.split(/\s+/).filter(Boolean)

  return [words[0], words.length > 1 ? words[words.length - 1] : undefined]
    .map(word => word?.charAt(0).toUpperCase() ?? '')
    .join('')
})
</script>
