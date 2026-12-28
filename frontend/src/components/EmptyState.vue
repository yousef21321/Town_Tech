<template>
  <div class="empty">
    <div class="empty__icon"><Icon :name="icon" :size="24" /></div>
    <h3>{{ title }}</h3>
    <p v-if="text" class="muted text-sm mb-0">{{ text }}</p>
    <div v-if="$slots.default" class="empty__actions"><slot /></div>
  </div>
</template>

<script setup>
import Icon from './Icon.vue'

defineProps({
  icon: { type: String, default: 'box' },
  title: { type: String, default: '' },
  text: { type: String, default: '' },
})
</script>
