<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="modal"
      role="dialog"
      aria-modal="true"
      :aria-label="title"
      @click.self="$emit('close')"
    >
      <div class="modal__panel" :class="{ 'modal__panel--lg': size === 'lg' }">
        <div class="modal__head">
          <h3 class="modal__title">{{ title }}</h3>
          <button type="button" class="icon-btn icon-btn--sm" :aria-label="t('common.close')" @click="$emit('close')">
            <Icon name="close" :size="18" />
          </button>
        </div>
        <div class="modal__body"><slot /></div>
        <div v-if="$slots.foot" class="modal__foot"><slot name="foot" /></div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { onBeforeUnmount, watch } from 'vue'
import { t } from '@/i18n'
import Icon from './Icon.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, default: '' },
  size: { type: String, default: '' },
})
const emit = defineEmits(['close'])

function onKey(e) {
  if (e.key === 'Escape' && props.open) emit('close')
}

watch(() => props.open, (isOpen) => {
  if (typeof document === 'undefined') return
  document.body.classList.toggle('no-scroll', isOpen)
  if (isOpen) window.addEventListener('keydown', onKey)
  else window.removeEventListener('keydown', onKey)
}, { immediate: true })

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKey)
  document.body.classList.remove('no-scroll')
})
</script>
