<template>
  <a v-if="href" class="floating-whatsapp" :class="{ 'floating-whatsapp--with-compare': compareCount > 0 }" :href="href" target="_blank" rel="noopener" :aria-label="t('whatsapp.open')" :title="t('whatsapp.open')"><Icon name="whatsapp" :size="22" /></a>
</template>
<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/api'
import { localized, t } from '@/i18n'
import { whatsappUrl } from '@/stores/settings'
import { compareCount } from '@/stores/compare'
import Icon from './Icon.vue'

const route = useRoute()
const context = ref(null)
const message = computed(() => {
  const url = typeof window === 'undefined' ? '' : `${window.location.origin}${route.fullPath}`
  if (route.name === 'product' && context.value) return t('whatsapp.productMessage', { name: localized(context.value, 'name'), url })
  if (route.name === 'build-detail' && context.value) return t('whatsapp.buildMessage', { name: localized(context.value, 'name'), url })
  return t('whatsapp.genericMessage')
})
const href = computed(() => whatsappUrl.value ? `${whatsappUrl.value}?text=${encodeURIComponent(message.value)}` : '')
async function loadContext() {
  context.value = null
  try {
    if (route.name === 'product') context.value = (await api.get(`/api/products/${route.params.slug}`)).data
    else if (route.name === 'build-detail') context.value = (await api.get(`/api/builds/${route.params.slug}`)).data
  } catch (e) { context.value = null }
}
watch(() => [route.name, route.params.slug], loadContext, { immediate: true })
</script>
