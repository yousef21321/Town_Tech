<template>
  <div class="container section">
    <div class="page-head"><div><h1>{{ t('track.title') }}</h1><p>{{ t('track.subtitle') }}</p></div></div>
    <form class="card mb-5" @submit.prevent="track">
      <div class="card__body stack">
        <div class="form-grid">
          <div class="field"><label class="label" for="track-number">{{ t('order.number') }}</label><input id="track-number" v-model.trim="form.order_number" class="input mono" autocomplete="off" required /></div>
          <div class="field"><label class="label" for="track-phone">{{ t('checkout.phone') }}</label><input id="track-phone" v-model.trim="form.phone" class="input" type="tel" inputmode="tel" dir="ltr" autocomplete="tel" required /></div>
        </div>
        <div v-if="error" class="alert alert--error" role="alert">{{ error }}</div>
        <div><button class="btn btn--primary" type="submit" :disabled="loading">{{ loading ? t('common.loading') : t('track.submit') }}</button></div>
      </div>
    </form>

    <template v-if="order">
      <div class="card mb-5"><div class="card__head"><h2 class="h3 mb-0">{{ order.order_number }}</h2><StatusBadge kind="order" :value="order.status" /></div>
        <div class="card__body">
          <div v-if="order.cancelled" class="alert alert--error" role="status">{{ t('status.cancelled') }}</div>
          <ol v-else class="track-steps" :aria-label="t('track.timeline')"><li v-for="step in order.timeline" :key="step.status" class="track-steps__item" :class="{ 'track-steps__item--done': step.complete, 'track-steps__item--current': step.current }"><span class="track-steps__dot"></span><span>{{ t(`status.${step.status}`) }}</span></li></ol>
          <div class="form-grid mt-5"><div><span class="text-xs muted">{{ t('checkout.governorate') }}</span><div>{{ order.governorate }}</div></div><div><span class="text-xs muted">{{ t('common.total') }}</span><div><Price :value="order.total_egp" /></div></div></div>
        </div>
      </div>
      <section class="card"><div class="card__head"><h2 class="h4 mb-0">{{ t('track.items') }}</h2></div><div class="table-wrap"><table class="table"><thead><tr><th>{{ t('admin.product') }}</th><th>{{ t('common.quantity') }}</th><th>{{ t('common.total') }}</th></tr></thead><tbody><tr v-for="(item, index) in order.items" :key="index"><td>{{ item.name }}</td><td>{{ item.quantity }}</td><td><Price :value="item.line_total_egp" size="sm" /></td></tr></tbody></table></div>
        <div v-if="whatsappUrl" class="card__body"><a class="btn btn--outline" :href="supportUrl" target="_blank" rel="noopener"><Icon name="whatsapp" :size="18" />{{ t('track.support') }}</a></div>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import api, { apiError, statusOf } from '@/api'
import { t } from '@/i18n'
import { whatsappUrl } from '@/stores/settings'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const form = reactive({ order_number: String(route.query.order || ''), phone: '' })
const order = ref(null)
const loading = ref(false)
const error = ref('')
const supportUrl = computed(() => `${whatsappUrl.value}${whatsappUrl.value ? `?text=${encodeURIComponent(t('track.supportMessage'))}` : ''}`)
async function track() {
  loading.value = true; error.value = ''; order.value = null
  try { const { data } = await api.post('/api/orders/track', form); order.value = data }
  catch (e) { error.value = statusOf(e) === 429 ? t('track.rateLimited') : t('track.notFound') }
  finally { loading.value = false }
}
onMounted(() => { if (form.order_number) document.getElementById('track-phone')?.focus() })
</script>
