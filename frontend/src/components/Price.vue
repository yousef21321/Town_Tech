<template>
  <span class="price" :class="[{ 'price--old': old, 'price--sale': sale }, sizeClass]">
    <span class="price__num">{{ formatted }}</span>
    <span v-if="showCur" class="price__cur">{{ t('common.currency') }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue'
import { t } from '@/i18n'
import { formatMoney } from '@/utils/format'

const props = defineProps({
  value: { type: [String, Number], default: 0 },
  size: { type: String, default: '' },
  old: { type: Boolean, default: false },
  sale: { type: Boolean, default: false },
  showCur: { type: Boolean, default: true },
})

const formatted = computed(() => formatMoney(props.value))
const sizeClass = computed(() => (props.size === 'lg' ? 'price--lg' : props.size === 'sm' ? 'price--sm' : ''))
</script>
