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
  <RemindMeButton v-else :canal-id="canalId" :event-name="canalName" />
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { isFollowingCanal, unfollowCanal } from '@/api/me'
import RemindMeButton from '@/components/RemindMeButton.vue'
import { useAuthStore } from '@/stores/auth'
import { t } from '@/i18n'

const props = defineProps<{ canalId: number; canalName: string }>()
const auth = useAuthStore()
const following = ref(false)
const busy = ref(false)

async function unfollow() {
  busy.value = true
  try {
    await unfollowCanal(props.canalId)
    following.value = false
  } finally {
    busy.value = false
  }
}

onMounted(async () => {
  if (!auth.isAuthenticated) return
  following.value = await isFollowingCanal(props.canalId).catch(() => false)
})
</script>
