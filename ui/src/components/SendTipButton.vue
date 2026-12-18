<template>
  <div>
    <button
      type="button"
      class="cursor-pointer text-slate-600 hover:text-slate-900"
      @click="open = true"
    >
      Poslať tip na akciu
    </button>

    <Teleport to="body">
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        @click.self="close"
      >
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
          <div class="mb-4 flex items-start justify-between gap-3">
            <div>
              <h2 class="text-lg font-bold text-slate-900">Poslať tip na podujatie alebo web</h2>
              <p class="mt-1 text-xs text-slate-500">Chýba tu podujatie alebo web vašej farnosti/obce s oznamami? Pošlite nám odkaz — bez registrácie.</p>
            </div>
            <button type="button" class="text-slate-400 hover:text-slate-700" aria-label="Zavrieť" @click="close">✕</button>
          </div>

          <div v-if="sent" class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">
            <p class="font-semibold">Ďakujeme za tip!</p>
            <p class="mt-1 text-xs">Odkaz sme zaradili na spracovanie.</p>
            <button type="button" class="mt-3 text-xs font-semibold text-emerald-700 underline" @click="close">Zavrieť</button>
          </div>

          <form v-else class="space-y-3" @submit.prevent="submit">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700" for="tip-url">Odkaz na web / udalosť</label>
              <input id="tip-url" v-model.trim="url" type="text" maxlength="500" class="form-input w-full" placeholder="https://..." />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700" for="tip-note">Poznámka (voliteľná)</label>
              <textarea id="tip-note" v-model.trim="note" rows="3" maxlength="1000" class="form-input w-full" placeholder="Názov akcie, mesto alebo farnosť..." />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700" for="tip-email">Váš e-mail (nepovinný)</label>
              <input id="tip-email" v-model.trim="email" type="email" maxlength="190" class="form-input w-full" placeholder="vas@email.sk" />
            </div>
            <input v-model="website" type="text" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />

            <p v-if="error" class="text-xs text-red-600">{{ error }}</p>

            <div class="flex justify-end gap-2 pt-1">
              <button type="button" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100" @click="close">Zrušiť</button>
              <button type="submit" :disabled="sending" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                {{ sending ? 'Odosielam…' : 'Odoslať tip' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import http from '@/api'

const open = ref(false)
const url = ref('')
const note = ref('')
const email = ref('')
const website = ref('')
const sending = ref(false)
const sent = ref(false)
const error = ref<string | null>(null)

function close() {
  open.value = false
  if (sent.value) {
    sent.value = false
    url.value = ''
    note.value = ''
    email.value = ''
  }
  error.value = null
}

async function submit() {
  if (!url.value && !note.value) {
    error.value = 'Zadajte odkaz alebo krátku poznámku.'
    return
  }
  sending.value = true
  error.value = null
  try {
    await http.post('/public/tips', {
      url: url.value || undefined,
      note: note.value || undefined,
      email: email.value || undefined,
      website: website.value || undefined,
    })
    sent.value = true
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    error.value = err.response?.data?.message ?? 'Nepodarilo sa odoslať tip.'
  } finally {
    sending.value = false
  }
}
</script>
