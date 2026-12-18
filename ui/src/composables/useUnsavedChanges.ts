import { onBeforeUnmount, onMounted, type Ref } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'

/**
 * Ochrana pred nechcenou stratou neuložených zmien v editačných formulároch
 * (zavretie karty prehliadača aj SPA navigácia).
 */
export function useUnsavedChanges(
  dirty: Ref<boolean>,
  message = 'Máte neuložené zmeny. Naozaj chcete odísť bez uloženia?',
) {
  function onBeforeUnload(event: BeforeUnloadEvent) {
    if (!dirty.value) return
    event.preventDefault()
    event.returnValue = ''
  }

  onMounted(() => window.addEventListener('beforeunload', onBeforeUnload))
  onBeforeUnmount(() => window.removeEventListener('beforeunload', onBeforeUnload))

  onBeforeRouteLeave(() => {
    if (!dirty.value) return true
    return window.confirm(message)
  })
}
