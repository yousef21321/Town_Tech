<template>
  <div class="container section">
    <div class="page-head">
      <div>
        <nav class="breadcrumb" style="padding-block-start: 0" :aria-label="t('nav.menu')">
          <RouterLink to="/account/orders">{{ t('auth.ordersTitle') }}</RouterLink>
          <span class="breadcrumb__sep">/</span>
          <span v-if="order">{{ order.order_number }}</span>
        </nav>
        <h1 class="mb-0">{{ t('auth.orderDetails') }}</h1>
      </div>
      <div v-if="order" class="row">
        <RouterLink class="btn btn--ghost btn--sm" to="/account/orders">{{ t('common.back') }}</RouterLink>
        <button type="button" class="btn btn--outline btn--sm" :disabled="reordering" @click="reorder">
          <Icon name="refresh" :size="18" />
          {{ reordering ? t('common.loading') : t('order.reorder') }}
        </button>
      </div>
    </div>

    <div v-if="loading" class="stack" aria-hidden="true">
      <div class="skeleton" style="block-size: 160px; border-radius: var(--r-lg)"></div>
      <div class="skeleton" style="block-size: 360px; border-radius: var(--r-lg)"></div>
    </div>
    <EmptyState v-else-if="!order" icon="receipt" :title="t('order.notFoundTitle')" :text="t('order.notFoundText')">
      <RouterLink class="btn btn--primary" to="/account/orders">{{ t('auth.ordersTitle') }}</RouterLink>
    </EmptyState>

    <div v-else class="stack stack--lg">
      <div class="card">
        <div class="card__head">
          <div class="row">
            <span class="mono">{{ order.order_number }}</span>
            <StatusBadge kind="order" :value="order.status" />
            <StatusBadge kind="payment" :value="order.payment_status" />
          </div>
          <span class="text-xs muted">{{ formatDate(order.created_at, locale) }}</span>
        </div>
        <div class="card__body form-grid">
          <div>
            <div class="text-xs muted">{{ t('order.paymentMethod') }}</div>
            <div class="text-sm">{{ order.payment_method === 'paymob' ? t('checkout.paymob') : t('checkout.cod') }}</div>
          </div>
          <div>
            <div class="text-xs muted">{{ t('order.shippingAddress') }}</div>
            <div class="text-sm">{{ order.governorate }} — {{ order.address }}</div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card__head">
          <h2 class="h4 mb-0">{{ t('order.items') }}</h2>
          <span class="text-xs muted">{{ t('cart.itemCount', { count: order.items_count || order.items?.length || 0 }) }}</span>
        </div>
        <div class="card__body stack">
          <div v-for="item in order.items" :key="item.id" class="stack stack--xs">
            <div class="row row--between row--top">
              <div>
                <div class="order-item-name">
                  {{ item.name }}
                  <span v-if="item.item_type === 'build'" class="badge badge--accent">{{ t('common.build') }}</span>
                </div>
                <div class="text-xs muted">{{ t('common.quantity') }} {{ item.quantity }} × <span class="num">{{ formatMoney(item.unit_price_egp) }}</span> {{ t('common.currency') }}</div>
              </div>
              <Price :value="item.line_total_egp" size="sm" />
            </div>
            <details v-if="item.parts && item.parts.length" class="cart-parts">
              <summary>{{ t('order.parts') }} ({{ item.parts.length }})</summary>
              <div v-for="(part, i) in item.parts" :key="i" class="cart-parts__row">
                <span>{{ part.name }} <span v-if="part.quantity > 1" class="muted">× {{ part.quantity }}</span></span>
                <span class="num">{{ formatMoney(part.line_total_egp ?? part.unit_price_egp) }} {{ t('common.currency') }}</span>
              </div>
            </details>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card__body stack">
          <div class="summary__row">
            <span>{{ t('common.subtotal') }}</span>
            <span class="summary__value"><Price :value="order.subtotal_egp" /></span>
          </div>
          <div v-if="Number(order.discount_amount || 0) > 0" class="summary__row">
            <span>الخصم <span v-if="order.coupon_code" class="mono text-xs muted">({{ order.coupon_code }})</span></span>
            <span class="summary__value text-ok">- <Price :value="order.discount_amount" /></span>
          </div>
          <div class="summary__row">
            <span>{{ t('common.shipping') }}</span>
            <span v-if="order.shipping_pending" class="text-xs muted">{{ t('order.shippingPending') }}</span>
            <span v-else class="summary__value"><Price :value="order.shipping_egp" /></span>
          </div>
          <div class="summary__row summary__row--total">
            <span>{{ t('common.total') }}</span>
            <span class="summary__value"><Price :value="order.total_egp" size="lg" /></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { apiError } from '@/api'
import { locale, t } from '@/i18n'
import { formatDate, formatMoney } from '@/utils/format'
import { setCart } from '@/stores/cart'
import { toastOk, toastError, toastInfo } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()
const loading = ref(true)
const reordering = ref(false)
const order = ref(null)

async function load() {
  loading.value = true
  order.value = null
  try {
    const { data } = await api.get(`/api/account/orders/${route.params.id}`)
    order.value = data
  } catch (e) {
    order.value = null
  } finally {
    loading.value = false
  }
}

async function reorder() {
  if (!order.value || reordering.value) return
  reordering.value = true
  try {
    const { data } = await api.post(`/api/account/orders/${order.value.id}/reorder`)
    if (data.cart) setCart(data.cart)
    if (data.skipped) toastInfo(data.message || t('order.reordered'))
    else toastOk(data.message || t('order.reordered'))
    router.push('/cart')
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
  } finally {
    reordering.value = false
  }
}

onMounted(load)
</script>
