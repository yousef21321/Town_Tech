<template>
  <div class="qty" :class="{ 'qty--sm': size === 'sm' }">
    <button
      type="button"
      class="qty__btn"
      :disabled="disabled || modelValue <= min"
      :aria-label="t('common.decrease')"
      @click="setValue(modelValue - 1)"
    >
      <Icon name="minus" :size="size === 'sm' ? 14 : 16" />
    </button>
    <span class="qty__val" aria-live="polite">{{ modelValue }}</span>
    <button
      type="button"
      class="qty__btn"
      :disabled="disabled || modelValue >= max"
      :aria-label="t('common.increase')"
      @click="setValue(modelValue + 1)"
    >
      <Icon name="plus" :size="size === 'sm' ? 14 : 16" />
    </button>
  </div>
</template>

<script setup>
import { t } from '@/i18n'
import Icon from './Icon.vue'

const props = defineProps({
  modelValue: { type: Number, default: 1 },
  min: { type: Number, default: 1 },
  max: { type: Number, default: 99 },
  size: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue'])

function setValue(next) {
  if (props.disabled) return
  const clamped = Math.max(props.min, Math.min(props.max, next))
  if (clamped !== props.modelValue) emit('update:modelValue', clamped)
}
</script>
