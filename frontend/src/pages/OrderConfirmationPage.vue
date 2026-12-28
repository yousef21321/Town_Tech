<template>
  <div class="container section">
    <div v-if="loading" class="stack" aria-hidden="true">
      <div class="skeleton" style="block-size: 140px; border-radius: var(--r-lg)"></div>
      <div class="skeleton" style="block-size: 420px; border-radius: var(--r-lg)"></div>
    </div>

    <EmptyState v-else-if="!order" icon="receipt" :title="t('order.notFoundTitle')" :text="notFoundText">
      <RouterLink v-if="!isLoggedIn" class="btn btn--primary" :to="{ path: '/login', query: { redirect: route.fullPath } }">{{ t('nav.login') }}</RouterLink>
      <RouterLink class="btn btn--outline" to="/">{{ t('static.backHome') }}</RouterLink>
    </EmptyState>

    <template v-else>
      <div class="card mb-4 no-print">
        <div class="card__body row row--between">
          <div class="row row--top">
            <span class="compat__icon text-ok"><Icon name="check" :size="24" /></span>
            <div>
              <h1 class="h2 mb-0">{{ t('order.thankYou') }}</h1>
              <p class="muted mb-0 mt-4">{{ t('order.confirmedText') }}</p>
            </div>
          </div>
          <div class="row">
            <button type="button" class="btn btn--outline btn--sm" @click="printPage">
              <Icon name="receipt" :size="18" />
              {{ t('common.print') }}
            </button>
            <RouterLink class="btn btn--primary btn--sm" to="/products">{{ t('order.continueShopping') }}</RouterLink>
          </div>
        </div>
      </div>

      <div class="print-area stack stack--lg">
        <div class="card">
          <div class="card__head">
            <div class="row">
              <h2 class="h4 mb-0">{{ t('order.number') }}</h2>
              <span class="mono">{{ order.order_number }}</span>
              <button type="button" class="icon-btn icon-btn--sm no-print" :aria-label="t('common.copy')" :title="t('common.copy')" @click="copyNumber">
                <Icon :name="copied ? 'check' : 'copy'" :size="18" />
              </button>
            </div>
            <StatusBadge kind="order" :value="order.status" />
          </div>
          <div class="card__body">
            <div class="form-grid">
              <div>
                <div class="text-xs muted">{{ t('order.date') }}</div>
                <div class="text-sm">{{ formatDate(order.created_at, locale) }}</div>
              </div>
              <div>
                <div class="text-xs muted">{{ t('order.paymentMethod') }}</div>
                <div class="text-sm">{{ paymentLabel }}</div>
              </div>
              <div>
                <div class="text-xs muted">{{ t('order.paymentStatus') }}</div>
                <StatusBadge kind="payment" :value="order.payment_status" />
              </div>
              <div>
                <div class="text-xs muted">{{ t('order.status') }}</div>
                <StatusBadge kind="order" :value="order.status" />
              </div>
            </div>
            <div v-if="order.cancelled_reason" class="alert alert--error mt-4" role="status">
              <Icon name="warning" :size="18" />
              <span>{{ t('order.cancelReason') }}: {{ order.cancelled_reason }}</span>
            </div>
          </div>
        </div>

        <div class="form-grid">
          <div class="card">
            <div class="card__head"><h2 class="h4 mb-0">{{ t('order.customerInfo') }}</h2></div>
            <div class="card__body stack stack--xs">
              <div class="row"><Icon name="user" :size="18" /><span>{{ order.customer_name }}</span></div>
              <div class="row"><Icon name="phone" :size="18" /><span class="num" dir="ltr">{{ order.phone }}</span></div>
              <div v-if="order.email" class="row"><Icon name="mail" :size="18" /><span dir="ltr">{{ order.email }}</span></div>
            </div>
          </div>
          <div class="card">
            <div class="card__head"><h2 class="h4 mb-0">{{ t('order.shippingAddress') }}</h2></div>
            <div class="card__body stack stack--xs">
              <div class="row row--top"><Icon name="map-pin" :size="18" /><span>{{ order.address }}</span></div>
              <div class="row"><Icon name="truck" :size="18" /><span>{{ order.governorate }}</span></div>
              <p v-if="order.notes" class="text-sm muted mb-0 mt-4">{{ t('common.notes') }}: {{ order.notes }}</p>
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
                  <div class="text-xs muted">
                    {{ t('common.quantity') }} {{ item.quantity }} × <span class="num">{{ formatMoney(item.unit_price_egp) }}</span> {{ t('common.currency') }}
                  </div>
                </div>
                <Price :value="item.line_total_egp" size="sm" />
              </div>
              <details v-if="item.parts && item.parts.length" class="cart-parts">
                <summary>{{ t('order.parts') }} ({{ item.parts.length }})</summary>
                <div v-for="(part, idx) in item.parts" :key="idx" class="cart-parts__row">
                  <span>{{ part.name }} <span v-if="part.quantity > 1" class="muted">× {{ part.quantity }}</span></span>
                  <span class="num">{{ formatMoney(part.line_total_egp ?? part.unit_price_egp) }} {{ t('common.currency') }}</span>
                </div>
              </details>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card__body stack">
            <h2 class="h4 mb-0">{{ t('order.summary') }}</h2>
            <div class="summary__row">
              <span>{{ t('common.subtotal') }}</span>
              <span class="summary__value"><Price :value="order.subtotal_egp" /></span>
            </div>
            <div class="summary__row">
              <span>{{ t('common.shipping') }}</span>
              <span v-if="order.shipping_pending" class="text-xs muted">{{ t('order.shippingPending') }}</span>
              <span v-else-if="Number(order.shipping_egp) === 0" class="summary__value text-ok">{{ t('order.free') }}</span>
              <span v-else class="summary__value"><Price :value="order.shipping_egp" /></span>
            </div>
            <div class="summary__row summary__row--total">
              <span>{{ t('common.total') }}</span>
              <span class="summary__value"><Price :value="order.total_egp" size="lg" /></span>
            </div>
            <p class="help mb-0">{{ t('order.trackText') }}</p>
          </div>
        </div>
      </div>

      <div class="row mt-6 no-print">
        <RouterLink class="btn btn--outline" to="/products">{{ t('order.continueShopping') }}</RouterLink>
        <RouterLink v-if="isLoggedIn" class="btn btn--primary" to="/account/orders">{{ t('nav.orders') }}</RouterLink>
        <RouterLink v-else class="btn btn--primary" to="/">{{ t('static.backHome') }}</RouterLink>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/api'
import { locale, t } from '@/i18n'
import { formatDate, formatMoney } from '@/utils/format'
import { isLoggedIn, initAuth } from '@/stores/auth'
import { toastOk } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Icon from '@/components/Icon.vue'
import EmptyState from '@/components/EmptyState.vue'

const route = useRoute()
const loading = ref(true)
const order = ref(null)
const copied = ref(false)
const notFoundText = ref(t('order.notFoundText'))

const paymentLabel = computed(() => {
  if (order.value?.payment_method === 'paymob') return t('checkout.paymob')
  return t('checkout.cod')
})

function storedToken(orderNumber) {
  try {
    const map = JSON.parse(localStorage.getItem('tt_order_tokens') || '{}')
    return map[orderNumber] || null
  } catch (e) {
    return null
  }
}

async function load() {
  loading.value = true
  order.value = null
  const number = String(route.params.orderNumber || '')
  const token = route.query.token || storedToken(number)
  try {
    if (token) {
      const { data } = await api.get(`/api/orders/guest/${encodeURIComponent(number)}`, {
        headers: { 'X-Order-Token': String(token) },
      })
      order.value = data
    } else {
      await initAuth()
      if (isLoggedIn.value) {
        const { data: list } = await api.get('/api/account/orders')
        const found = (Array.isArray(list) ? list : []).find((o) => o.order_number === number)
        if (found) {
          const { data } = await api.get(`/api/account/orders/${found.id}`)
          order.value = data
        }
      }
    }
  } catch (e) {
    notFoundText.value = t('order.notFoundText')
  } finally {
    loading.value = false
  }
}

async function copyNumber() {
  try {
    await navigator.clipboard.writeText(order.value.order_number)
    copied.value = true
    toastOk(t('common.copied'))
    setTimeout(() => { copied.value = false }, 1500)
  } catch (e) { /* ignore */ }
}

function printPage() {
  window.print()
}

onMounted(load)
</script>
