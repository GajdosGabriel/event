<template>
  <!-- Platobné údaje neuhradenej objednávky — účet organizácie z Accountu.
       Rovnaké údaje idú aj do e-mailu s rekapituláciou rezervácie. -->
  <div class="rounded-xl border border-amber-200 bg-white p-4 text-sm">
    <p class="font-semibold text-slate-900">{{ t('payment.title') }}</p>

    <div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
      <dl class="space-y-1.5">
        <div v-for="row in rows" :key="row.key" class="flex flex-wrap items-center gap-x-2">
          <dt class="text-slate-500">{{ row.label }}:</dt>
          <dd class="font-medium text-slate-900" :class="{ 'font-mono': row.mono }">{{ row.value }}</dd>
          <button
            v-if="row.copy"
            type="button"
            class="text-xs font-medium text-blue-600 hover:underline"
            @click="copy(row.key, row.copy)"
          >
            {{ copied === row.key ? t('payment.copied') : t('payment.copy') }}
          </button>
        </div>
      </dl>

      <div v-if="qrUrl" class="shrink-0 text-center">
        <img
          :src="qrUrl"
          alt="QR platba (SEPA)"
          class="mx-auto h-32 w-32 rounded-lg border border-slate-200 bg-white p-1"
          loading="lazy"
        />
        <p class="mt-1 text-[11px] text-slate-500">QR platba do banky</p>
      </div>
    </div>

    <p class="mt-3 text-xs text-slate-500">{{ t('payment.after') }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { t } from '@/i18n'
import { formatPrice } from '@/utils/money'
import type { PaymentInstructionsItem } from '@/types'

const props = defineProps<{ payment: PaymentInstructionsItem }>()

const copied = ref<string | null>(null)

const qrUrl = computed(() => {
  const p = props.payment
  if (!p.iban) return null
  const params = new URLSearchParams({
    iban: p.iban.replace(/\s+/g, ''),
    recipient: p.recipient,
    amount: String(p.amount),
    currency: p.currency || 'EUR',
  })
  if (p.swift) params.set('swift', p.swift)
  if (p.variableSymbol) params.set('vs', p.variableSymbol)
  if (p.note) params.set('note', p.note)
  return `/api/payment/qr.svg?${params.toString()}`
})

const rows = computed(() => {
  const p = props.payment
  return [
    { key: 'recipient', label: t('payment.recipient'), value: p.recipient },
    // Do schránky bez medzier — tak ho berú bankové aplikácie.
    { key: 'iban', label: t('payment.iban'), value: p.iban, copy: p.iban.replace(/\s+/g, ''), mono: true },
    ...(p.swift ? [{ key: 'swift', label: t('payment.swift'), value: p.swift, mono: true }] : []),
    { key: 'vs', label: t('payment.variableSymbol'), value: p.variableSymbol, copy: p.variableSymbol, mono: true },
    { key: 'amount', label: t('payment.amount'), value: formatPrice(p.amount, p.currency), copy: (p.amount / 100).toFixed(2) },
    { key: 'note', label: t('payment.note'), value: p.note },
  ] as { key: string; label: string; value: string; copy?: string; mono?: boolean }[]
})

async function copy(key: string, value: string) {
  try {
    await navigator.clipboard.writeText(value)
    copied.value = key
    setTimeout(() => { if (copied.value === key) copied.value = null }, 2000)
  } catch {
    // Bez prístupu k schránke ostáva údaj viditeľný na ručné prepísanie.
  }
}
</script>
