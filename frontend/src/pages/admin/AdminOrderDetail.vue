<template>
  <div>
    <div class="page-head no-print">
      <div>
        <nav class="breadcrumb" style="padding-block-start: 0" :aria-label="t('nav.menu')">
          <RouterLink to="/admin/orders">{{ t('admin.orders') }}</RouterLink>
          <span class="breadcrumb__sep">/</span>
          <span v-if="order" class="mono">{{ order.order_number }}</span>
        </nav>
        <div class="row">
          <h1 class="mb-0">{{ t('admin.orderDetail') }}</h1>
          <StatusBadge v-if="order" kind="order" :value="order.status" />
        </div>
      </div>
      <div class="row">
        <RouterLink class="btn btn--ghost btn--sm" to="/admin/orders">
          <Icon name="arrow-right" :size="18" flip />
          {{ t('admin.orders') }}
        </RouterLink>
        <button v-if="order" type="button" class="btn btn--outline btn--sm" @click="printPage">
          <Icon name="receipt" :size="18" />
          {{ t('common.print') }}
        </button>
      </div>
    </div>

    <div v-if="loading" class="stack" aria-hidden="true">
      <div v-for="n in 3" :key="n" class="skeleton" style="block-size: 160px; border-radius: var(--r-lg)"></div>
    </div>

    <EmptyState v-else-if="!order" icon="receipt" :title="t('order.notFoundTitle')" :text="t('order.notFoundText')">
      <RouterLink class="btn btn--primary" to="/admin/orders">{{ t('admin.orders') }}</RouterLink>
    </EmptyState>

    <div v-else class="with-summary">
      <div class="print-area stack stack--lg">
        <div class="card">
          <div class="card__head">
            <div class="row">
              <h2 class="h4 mb-0">{{ t('admin.orderSummary') }}</h2>
              <span class="mono">{{ order.order_number }}</span>
            </div>
            <span class="text-xs muted">{{ formatDate(order.created_at, locale) }}</span>
          </div>
          <div class="card__body form-grid">
            <div>
              <div class="text-xs muted">{{ t('admin.orderPayment') }}</div>
              <div class="text-sm row">
                <span>{{ order.payment_method === 'paymob' ? t('checkout.paymob') : t('checkout.cod') }}</span>
                <StatusBadge kind="payment" :value="order.payment_status" />
              </div>
            </div>
            <div>
              <div class="text-xs muted">{{ t('admin.orderStatus') }}</div>
              <StatusBadge kind="order" :value="order.status" />
            </div>
            <div v-if="order.cancelled_reason" class="field--full">
              <div class="alert alert--error mb-0" role="status">
                <Icon name="warning" :size="18" />
                <span>{{ t('order.cancelReason') }}: {{ order.cancelled_reason }}</span>
              </div>
            </div>
            <div v-if="order.notes" class="field--full">
              <div class="text-xs muted">{{ t('checkout.notes') }}</div>
              <div class="text-sm">{{ order.notes }}</div>
            </div>
          </div>
        </div>

        <div class="form-grid">
          <div class="card">
            <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.orderCustomer') }}</h2></div>
            <div class="card__body stack stack--xs">
              <div class="row"><Icon name="user" :size="18" /><span>{{ order.customer_name }}</span></div>
              <div class="row"><Icon name="phone" :size="18" /><a class="link num" dir="ltr" :href="`tel:${order.phone}`">{{ order.phone }}</a></div>
              <div v-if="order.email" class="row"><Icon name="mail" :size="18" /><span dir="ltr">{{ order.email }}</span></div>
              <div v-if="order.user_id" class="text-xs muted">#{{ order.user_id }}</div>
            </div>
          </div>
          <div class="card">
            <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.orderAddress') }}</h2></div>
            <div class="card__body stack stack--xs">
              <div class="row"><Icon name="map-pin" :size="18" /><span>{{ order.governorate }}</span></div>
              <div class="text-sm">{{ order.address }}</div>
              <div v-if="order.shipping_pending" class="text-xs muted">{{ t('order.shippingPending') }}</div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card__head">
            <h2 class="h4 mb-0">{{ t('admin.orderItems') }}</h2>
            <span class="text-xs muted">{{ t('cart.itemCount', { count: order.items_count }) }}</span>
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
                    {{ t('common.quantity') }} {{ item.quantity }} ×
                    <span class="num">{{ formatMoney(item.unit_price_egp) }}</span> {{ t('common.currency') }}
                  </div>
                </div>
                <Price :value="item.line_total_egp" size="sm" />
              </div>
              <details v-if="item.parts && item.parts.length" class="cart-parts">
                <summary>{{ t('order.parts') }} ({{ item.parts.length }})</summary>
                <div v-for="(part, idx) in item.parts" :key="idx" class="cart-parts__row">
                  <span>
                    <span class="muted">{{ localized(part, 'slot_label') }}:</span>
                    {{ localized(part, 'name') }}
                    <span v-if="part.quantity > 1" class="muted">× {{ part.quantity }}</span>
                  </span>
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
              <span v-else-if="Number(order.shipping_egp) === 0" class="summary__value text-ok">{{ t('order.free') }}</span>
              <span v-else class="summary__value"><Price :value="order.shipping_egp" /></span>
            </div>
            <div class="summary__row summary__row--total">
              <span>{{ t('common.total') }}</span>
              <span class="summary__value"><Price :value="order.total_egp" size="lg" /></span>
            </div>
          </div>
        </div>
      </div>

      <aside class="summary no-print">
        <div class="card">
          <div class="card__body stack">
            <h2 class="h4 mb-0">{{ t('admin.orderUpdateStatus') }}</h2>

            <div v-if="statusError" class="alert alert--error" role="alert">
              <Icon name="warning" :size="18" /><span>{{ statusError }}</span>
            </div>

            <template v-if="nextStatus">
              <div class="field">
                <label class="label" for="next-status">{{ t('admin.orderNextStatus') }}</label>
                <select id="next-status" v-model="selectedNext" class="select">
                  <option v-for="s in nextOptions" :key="s" :value="s">{{ t(`status.${s}`) }}</option>
                </select>
                <span class="help">{{ t('admin.orderAdvanceHelp') }}</span>
              </div>
              <button type="button" class="btn btn--primary btn--block" :disabled="busy || !selectedNext" @click="advanceStatus">
                <Icon name="check" :size="18" />
                {{ busy === 'advance' ? t('common.saving') : t('admin.orderAdvance') }}
              </button>
              <p v-if="selectedNext === 'delivered' && order.payment_method === 'cash_on_delivery'" class="help mb-0">
                {{ t('admin.orderDeliveredPaidNote') }}
              </p>
            </template>
            <p v-else-if="order.status === 'cancelled'" class="text-sm muted mb-0">{{ t('status.cancelled') }}</p>
            <p v-else-if="order.status === 'delivered'" class="text-sm muted mb-0">{{ t('status.delivered') }}</p>

            <div v-if="canCancel" class="divider"></div>
            <button v-if="canCancel" type="button" class="btn btn--danger btn--block" :disabled="busy" @click="openCancel">
              <Icon name="close" :size="18" />
              {{ t('admin.orderCancel') }}
            </button>
          </div>
        </div>
      </aside>
    </div>

    <AppModal :open="cancelOpen" :title="t('admin.orderCancelTitle')" @close="closeCancel">
      <div v-if="cancelError" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ cancelError }}</span>
      </div>
      <div class="field">
        <label class="label" for="cancel-reason">{{ t('admin.orderCancelReason') }} <span class="text-danger">*</span></label>
        <textarea id="cancel-reason" v-model.trim="cancelReason" class="textarea" :class="{ 'input--error': cancelError }" rows="3"></textarea>
        <span class="help">{{ t('admin.orderCancelReasonHelp') }}</span>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" :disabled="busy === 'cancel'" @click="closeCancel">{{ t('common.cancel') }}</button>
        <button type="button" class="btn btn--danger" :disabled="busy === 'cancel'" @click="confirmCancel">
          {{ busy === 'cancel' ? t('common.saving') : t('admin.orderCancelConfirm') }}
        </button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api, { apiError, extractErrors } from '@/api'
import { locale, localized, t } from '@/i18n'
import { formatDate, formatMoney } from '@/utils/format'
import { toastOk, toastError } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import AppModal from '@/components/AppModal.vue'
import Icon from '@/components/Icon.vue'

const FORWARD = ['pending', 'confirmed', 'preparing', 'shipped', 'delivered']

const route = useRoute()
const loading = ref(true)
const busy = ref('')
const order = ref(null)
const selectedNext = ref('')
const statusError = ref('')
const cancelOpen = ref(false)
const cancelReason = ref('')
const cancelError = ref('')

const nextOptions = computed(() => {
  if (!order.value) return []
  const idx = FORWARD.indexOf(order.value.status)
  if (idx === -1) return []
  return FORWARD.slice(idx + 1)
})
const nextStatus = computed(() => nextOptions.value.length > 0 && order.value && order.value.status !== 'cancelled')
const canCancel = computed(() => order.value && !['delivered', 'cancelled'].includes(order.value.status))

async function load() {
  loading.value = true
  try {
    const { data } = await api.get(`/api/admin/orders/${route.params.id}`)
    order.value = data
    if (!selectedNext.value && nextOptions.value.length) selectedNext.value = nextOptions.value[0]
  } catch (e) {
    order.value = null
  } finally {
    loading.value = false
  }
}

async function advanceStatus() {
  if (busy.value || !order.value || !selectedNext.value) return
  busy.value = 'advance'
  statusError.value = ''
  try {
    const { data } = await api.patch(`/api/admin/orders/${order.value.id}/status`, { status: selectedNext.value })
    order.value = data.order
    selectedNext.value = ''
    toastOk(data.message || t('admin.orderStatusUpdated'))
  } catch (e) {
    const map = extractErrors(e)
    statusError.value = map.status || apiError(e, t('admin.errorGeneric'))
  } finally {
    busy.value = ''
  }
}

function openCancel() {
  cancelReason.value = ''
  cancelError.value = ''
  cancelOpen.value = true
}
function closeCancel() {
  if (busy.value === 'cancel') return
  cancelOpen.value = false
}

async function confirmCancel() {
  if (busy.value || !order.value) return
  cancelError.value = ''
  if (cancelReason.value.trim().length < 2) {
    cancelError.value = t('admin.orderCancelReasonHelp')
    return
  }
  busy.value = 'cancel'
  try {
    const { data } = await api.patch(`/api/admin/orders/${order.value.id}/status`, {
      status: 'cancelled',
      cancelled_reason: cancelReason.value,
    })
    order.value = data.order
    cancelOpen.value = false
    toastOk(t('admin.orderCancelled'))
  } catch (e) {
    const map = extractErrors(e)
    cancelError.value = map.cancelled_reason || map.status || apiError(e, t('admin.errorGeneric'))
  } finally {
    busy.value = ''
  }
}

function printPage() {
  window.print()
}

onMounted(load)
</script>
