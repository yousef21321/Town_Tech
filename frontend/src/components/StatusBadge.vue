<template>
  <span class="badge" :class="[tone ? `badge--${tone}` : '', { 'badge--dot': dot && tone === 'ok' }]">
    {{ label }}
  </span>
</template>

<script setup>
import { computed } from 'vue'
import { t } from '@/i18n'

const props = defineProps({
  kind: { type: String, default: 'order' },
  value: { type: String, default: '' },
  dot: { type: Boolean, default: true },
})

const MAPS = {
  order: {
    pending: ['sale', 'status.pending'],
    confirmed: ['accent', 'status.confirmed'],
    preparing: ['accent', 'status.preparing'],
    shipped: ['accent', 'status.shipped'],
    delivered: ['ok', 'status.delivered'],
    cancelled: ['out', 'status.cancelled'],
  },
  request: {
    new: ['accent', 'status.requestNew'],
    contacted: ['sale', 'status.requestContacted'],
    converted: ['ok', 'status.requestConverted'],
    closed: ['', 'status.requestClosed'],
  },
  payment: {
    pending: ['sale', 'status.paymentPending'],
    paid: ['ok', 'status.paymentPaid'],
    failed: ['out', 'status.paymentFailed'],
    refunded: ['', 'status.paymentRefunded'],
  },
  product: {
    published: ['ok', 'status.published'],
    draft: ['', 'status.draft'],
  },
  build: {
    published: ['ok', 'status.published'],
    draft: ['', 'status.draft'],
    custom: ['accent', 'status.custom'],
  },
  active: {
    '1': ['ok', 'common.active'],
    '0': ['out', 'common.inactive'],
  },
  stock: {
    ok: ['ok', 'stock.ok'],
    low: ['sale', 'stock.low'],
    out: ['out', 'stock.out'],
  },
}

const entry = computed(() => MAPS[props.kind]?.[String(props.value)] || ['', ''])
const tone = computed(() => entry.value[0])
const label = computed(() => {
  const key = entry.value[1]
  return key ? t(key) : props.value
})
</script>
