<template>
  <div>
    <button type="button"
      class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
      @click="open = true">
      <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.8L3 20l.8-4A7.94 7.94 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
      </svg>
      {{ buttonLabel }}
    </button>

    <!-- Modal -->
    <Teleport to="body">
      <Transition enter-active-class="transition duration-150" enter-from-class="opacity-0" enter-to-class="opacity-100"
        leave-active-class="transition duration-100" leave-from-class="opacity-100" leave-to-class="opacity-0">
        <div v-if="open" class="fixed inset-0 z-9999 flex items-center justify-center bg-black/50 p-4"
          @click.self="close">
          <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <div class="mb-4 flex items-start justify-between gap-2">
              <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ buttonLabel }}</h2>
                <p v-if="targetName" class="mt-0.5 text-sm text-slate-500">{{ targetName }}</p>
              </div>
              <button type="button" class="rounded-full p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" @click="close">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
              </button>
            </div>

            <!-- Neprihlásený → výzva na registráciu (správy posielajú len overené účty) -->
            <div v-if="!auth.isAuthenticated" class="space-y-4">
              <div class="rounded-lg bg-blue-50 p-4 text-sm text-blue-900">
                <p class="mb-1 font-semibold">{{ t('contact.loginTitle') }}</p>
                <p>{{ t('contact.loginLead') }}</p>
              </div>
              <div class="flex gap-2">
                <RouterLink :to="{ name: 'login', query: { redirect: route.fullPath } }"
                  class="flex-1 rounded-lg bg-blue-600 px-4 py-2 text-center text-sm font-semibold text-white no-underline hover:bg-blue-700">
                  {{ t('contact.login') }}
                </RouterLink>
                <RouterLink :to="{ name: 'register', query: { redirect: route.fullPath } }"
                  class="flex-1 rounded-lg border border-blue-600 px-4 py-2 text-center text-sm font-semibold text-blue-600 no-underline hover:bg-blue-50">
                  {{ t('contact.register') }}
                </RouterLink>
              </div>
            </div>

            <!-- Odoslané -->
            <div v-else-if="sent" class="rounded-lg bg-green-50 p-4 text-sm text-green-800">
              <p class="mb-1 font-semibold">{{ t('contact.sentTitle') }}</p>
              <p>{{ t('contact.sentLead') }}</p>
              <button type="button" class="mt-3 text-sm font-medium text-green-700 hover:underline" @click="close">{{ t('contact.close') }}</button>
            </div>

            <!-- Prihlásený → posiela z účtu -->
            <form v-else class="space-y-4" @submit.prevent="submit">
              <FormField
                v-model="body"
                type="textarea"
                :label="t('contact.body')"
                required
                trim
                rows="4"
                maxlength="5000"
                :placeholder="t('contact.bodyPlaceholder')"
              />

              <div class="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
                {{ t('contact.identityPrefix') }} <strong>{{ auth.displayName || t('contact.identityFallback') }}</strong>. {{ t('contact.identitySuffix') }}
              </div>

              <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

              <button type="submit" :disabled="loading"
                class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                {{ loading ? t('contact.submitting') : t('contact.submit') }}
              </button>
            </form>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import { sendMessage, type MessageTargetType } from '@/api/messages'
import { t } from '@/i18n'
import { useWindowKeydown } from '@/composables/useWindowKeydown'
import { provideFormValidation } from '@/composables/useFormValidation'
import { useAuthStore } from '@/stores/auth'
import FormField from '@/components/FormField.vue'

const props = withDefaults(defineProps<{
  /** Typ cieľa — 'event' | 'venue' | 'canal' (musí byť vo whitelist na backende). */
  targetType: MessageTargetType
  targetId: number
  /** Názov cieľa zobrazený v hlavičke modálu (nepovinné). */
  targetName?: string
  /** Text tlačidla — dá sa prepísať (napr. „Kontaktovať organizátora"). */
  label?: string
}>(), {
  targetName: '',
  label: '',
})

// Predvolený popis sa berie zo slovníka až tu — default v `withDefaults`
// vzniká pri načítaní modulu, teda ešte pred voľbou jazyka.
const buttonLabel = computed(() => props.label || t('contact.label'))

const auth = useAuthStore()
const route = useRoute()
const validation = provideFormValidation()

const open = ref(false)
const loading = ref(false)
const sent = ref(false)
const error = ref<string | null>(null)
const body = ref('')

function close() {
  open.value = false
  // Po zatvorení resetujeme, aby ďalšie otvorenie začínalo načisto.
  if (sent.value) {
    sent.value = false
    body.value = ''
  }
  error.value = null
  validation.reset()
}

// Zatvorenie Escapom. Musí ísť cez window listener — vo Vue neexistuje
// modifikátor `.window`, takže pôvodné @keydown.esc.window nič nerobilo.
useWindowKeydown((event) => {
  if (event.key === 'Escape' && open.value) {
    close()
  }
})

async function submit() {
  validation.markValidated()
  loading.value = true
  error.value = null
  try {
    await sendMessage({
      target_type: props.targetType,
      target_id: props.targetId,
      body: body.value,
    })
    sent.value = true
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    error.value = err.response?.data?.message ?? t('contact.failed')
  } finally {
    loading.value = false
  }
}
</script>
