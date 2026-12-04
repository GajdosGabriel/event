<template>
  <div class="relative">
    <input
      v-model="query"
      type="text"
      class="form-input"
      :placeholder="placeholder"
      :aria-label="placeholder"
      maxlength="150"
      autocomplete="off"
      @input="onInput"
      @keydown.esc="options = []"
    />
    <ul
      v-if="options.length"
      class="absolute left-0 right-0 top-full z-20 mt-1 max-h-60 overflow-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg"
    >
      <li v-for="option in options" :key="option.id">
        <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-100" @click="pick(option)">
          {{ option.displayName }}
        </button>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { onUnmounted, ref, watch } from 'vue'
import { searchPersons, type PersonSummary } from '@/api/persons'

const props = defineProps<{ scope: 'dashboard' | 'admin'; placeholder: string; excludeId?: number }>()
const emit = defineEmits<{ picked: [person: PersonSummary] }>()
/** Napísaný text — aj meno, ktoré v zozname ešte nie je. */
const query = defineModel<string>({ default: '' })

const options = ref<PersonSummary[]>([])
let timer: ReturnType<typeof setTimeout> | undefined
let request = 0

function onInput() {
  clearTimeout(timer)
  const q = query.value.trim()
  const current = ++request
  if (q.length < 2) {
    options.value = []
    return
  }
  timer = setTimeout(async () => {
    try {
      const found = await searchPersons(props.scope, q)
      // Pomalšia staršia odpoveď nesmie prepísať novšiu.
      if (current === request) options.value = found.filter(p => p.id !== props.excludeId)
    } catch {
      if (current === request) options.value = []
    }
  }, 250)
}

function pick(person: PersonSummary) {
  request++
  options.value = []
  query.value = person.displayName
  emit('picked', person)
}

watch(query, value => { if (!value) options.value = [] })
onUnmounted(() => clearTimeout(timer))
</script>
