<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[600] grid place-items-center overflow-y-auto bg-slate-900/40 p-4" @click.self="emit('close')">
      <section role="dialog" aria-modal="true" :aria-labelledby="titleId" class="grid w-full max-w-xl gap-3 rounded-2xl bg-white p-5">
        <div class="flex items-start justify-between gap-2">
          <h2 :id="titleId" class="text-lg font-semibold text-slate-900">{{ t('canalContacts.importTitle') }}</h2>
          <button ref="closeButton" type="button" class="action-btn" :aria-label="t('common.close')" @click="emit('close')">✕</button>
        </div>
        <CanalContactsImportForm :canal-id="canalId" hide-title @imported="onImported" />
      </section>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import type { CanalContact } from '@/api/canalContacts'
import CanalContactsImportForm from '@/components/CanalContactsImportForm.vue'
import { useI18n } from '@/i18n'

const props = defineProps<{ canalId: number }>()
const emit = defineEmits<{ close: []; imported: [contacts: CanalContact[]] }>()
const { t } = useI18n()

const titleId = `contacts-import-title-${props.canalId}`
const closeButton = ref<HTMLButtonElement | null>(null)

function onImported(contacts: CanalContact[]) {
  emit('imported', contacts)
  emit('close')
}

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape') emit('close')
}

onMounted(() => {
  document.addEventListener('keydown', onKeydown)
  closeButton.value?.focus()
})

onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown))
</script>
