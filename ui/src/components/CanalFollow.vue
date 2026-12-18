<template>
  <div v-if="following" class="rounded-2xl border border-green-200 bg-green-50 p-4 text-sm text-green-900">
    <div class="flex items-center justify-between gap-2">
      <p class="font-semibold">✓ {{ t('public.following.title') }}</p>
      <button type="button" class="text-xs text-slate-600 hover:underline" :disabled="busy" @click="unfollow">
        {{ t('public.following.stop') }}
      </button>
    </div>
    <p class="mt-1 text-xs text-green-800">{{ t('public.following.note') }}</p>
  </div>
  <button
    v-else-if="auth.isAuthenticated"
    type="button"
    :disabled="busy"
    class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-800 shadow-xs transition hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700 disabled:opacity-60"
    @click="follow"
  >
    <svg class="h-4 w-4 shrink-0 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
      <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
    </svg>
    {{ t('public.follow.button') }}
  </button>
  <RemindMeButton v-else :canal-id="canalId" :event-name="canalName" @subscribed="following = true" />
</template>

<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { followCanal, isFollowingCanal, unfollowCanal } from '@/api/me'
import RemindMeButton from '@/components/RemindMeButton.vue'
import { useAuthStore } from '@/stores/auth'
import { t } from '@/i18n'

const props = defineProps<{ canalId: number; canalName: string }>()
const auth = useAuthStore()
const following = ref(false)
const busy = ref(false)

async function follow() {
  busy.value = true
  try {
    await followCanal(props.canalId)
    following.value = true
  } finally {
    busy.value = false
  }
}

async function unfollow() {
  busy.value = true
  try {
    await unfollowCanal(props.canalId)
    following.value = false
  } finally {
    busy.value = false
  }
}

async function refresh() {
  if (!auth.isAuthenticated) {
    following.value = false
    return
  }
  following.value = await isFollowingCanal(props.canalId).catch(() => false)
}

onMounted(refresh)
watch(() => props.canalId, refresh)
</script>
