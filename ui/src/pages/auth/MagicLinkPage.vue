<template>
  <div class="mx-auto my-12 w-full max-w-md px-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-xs">
      <p v-if="loading" class="text-sm text-slate-600">Prihlasujem vás…</p>
      <template v-else-if="error">
        <p class="text-base font-semibold text-red-700">{{ error }}</p>
        <RouterLink to="/login" class="mt-4 inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white no-underline hover:bg-blue-700">
          Späť na prihlásenie
        </RouterLink>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { consumeMagicLink } from '@/api/auth'
import { homePath } from '@/api/me'
import { useAuthStore } from '@/stores/auth'
import { usePrivatePageHead } from '@/composables/usePrivatePageHead'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

usePrivatePageHead(() => 'Prihlásenie odkazom')

const loading = ref(true)
const error = ref<string | null>(null)

onMounted(async () => {
  const token = String(route.params.token ?? '')
  try {
    await consumeMagicLink(token)
    await auth.fetchIdentity()
    await router.replace(await homePath())
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    error.value = err.response?.data?.message ?? 'Odkaz na prihlásenie vypršal alebo už bol použitý.'
  } finally {
    loading.value = false
  }
})
</script>
