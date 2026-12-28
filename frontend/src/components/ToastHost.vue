<template>
  <div class="toasts" aria-live="polite" aria-atomic="false">
    <div v-for="item in toasts" :key="item.id" class="toast" :class="`toast--${item.type}`" role="status">
      <Icon :name="iconFor(item.type)" :size="18" />
      <span class="toast__msg">{{ item.message }}</span>
      <button type="button" class="icon-btn icon-btn--sm" :aria-label="t('common.close')" @click="dismissToast(item.id)">
        <Icon name="close" :size="16" />
      </button>
    </div>
  </div>
</template>

<script setup>
import { t } from '@/i18n'
import { toasts, dismissToast } from '@/stores/ui'
import Icon from './Icon.vue'

function iconFor(type) {
  if (type === 'error') return 'warning'
  if (type === 'info') return 'info'
  return 'check'
}
</script>
