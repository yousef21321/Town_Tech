<template>
  <div class="container section">
    <div class="page-head">
      <div>
        <h1>{{ t('cart.title') }}</h1>
        <p v-if="cart.items.length">{{ t('cart.itemCount', { count: cart.count }) }}</p>
      </div>
      <RouterLink class="btn btn--ghost btn--sm" to="/products">
        <Icon name="arrow-right" :size="18" flip />
        {{ t('cart.continueShopping') }}
      </RouterLink>
    </div>

    <div v-if="loading && !cartLoaded" class="stack" aria-hidden="true">
      <div v-for="n in 3" :key="n" class="skeleton" style="block-size: 112px; border-radius: var(--r-md)"></div>
    </div>

    <div v-else-if="error && !cartLoaded" class="alert alert--error" role="alert">
      <Icon name="warning" :size="18" />
      <span>{{ error }}</span>
      <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
    </div>

    <EmptyState v-else-if="!cart.items.length" icon="cart" :title="t('cart.emptyTitle')" :text="t('cart.emptyText')">
      <RouterLink class="btn btn--primary" to="/products">{{ t('cart.startShopping') }}</RouterLink>
    </EmptyState>

    <div v-else class="with-summary">
      <div class="stack">
        <div v-if="cart.has_price_changes" class="alert alert--error" role="status">
          <Icon name="warning" :size="18" />
          <div>
            <strong>{{ t('cart.priceChanged') }}</strong>
            <div class="text-sm">{{ t('cart.priceChangedText') }}</div>
          </div>
        </div>

        <article v-for="item in cart.items" :key="item.id" class="cart-line cart-line--5 card">
          <div class="cart-line__media">
            <img v-if="item.image_thumb || item.image" :src="assetUrl(item.image_thumb || item.image)" :alt="localized(item, 'name')" width="120" height="120" loading="lazy" />
            <Icon v-else :name="item.item_type === 'build' ? 'layers' : 'box'" :size="24" />
          </div>
          <div class="cart-line__info">
            <div v-if="item.item_type === 'build' || item.price_changed || !item.available" class="row row--top">
              <span v-if="item.item_type === 'build'" class="text-xs text-accent">{{ t('common.build') }}</span>
              <span v-if="item.price_changed" class="text-xs text-warn">{{ t('cart.priceChangedShort') }}</span>
              <span v-if="!item.available" class="text-xs text-danger">{{ t('cart.unavailable') }}</span>
            </div>
            <RouterLink
              v-if="item.slug && item.item_type === 'product'"
              class="cart-line__name"
              :to="`/product/${item.slug}`"
            >{{ localized(item, 'name') }}</RouterLink>
            <div v-else class="cart-line__name">{{ localized(item, 'name') }}</div>
            <div class="cart-line__meta">
              <template v-if="item.brand_name">{{ item.brand_name }}</template>
              <template v-if="item.variant"> · {{ item.variant.name }}</template>
              <template v-if="item.item_type === 'build'"> · {{ t('builds.partsCount', { count: item.parts?.length || 0 }) }}</template>
            </div>
            <div v-if="item.item_type === 'product' && item.sku" class="mono muted">{{ item.sku }}</div>
            <details v-if="item.parts && item.parts.length" class="cart-parts">
              <summary>{{ t('cart.buildParts', { count: item.parts.length }) }}</summary>
              <div v-for="(part, i) in item.parts" :key="i" class="cart-parts__row">
                <span>{{ localized(part, 'name') }} <span v-if="part.quantity > 1" class="muted">× {{ part.quantity }}</span></span>
                <span class="num">{{ formatMoney(part.line_total_egp ?? part.unit_price_egp) }} {{ t('common.currency') }}</span>
              </div>
            </details>
            <p v-if="!item.available" class="help help--error mb-0 mt-4">{{ t('cart.unavailableText') }}</p>
            <p v-if="item.price_changed" class="help mb-0 mt-4">
              {{ t('cart.priceChangedText') }}
            </p>
          </div>
          <div class="cart-line__qty">
            <QtyStepper
              :model-value="item.quantity"
              :min="1"
              :max="Math.max(1, Number(item.stock_quantity || 1))"
              :disabled="busyId === item.id || !item.available"
              size="sm"
              @update:model-value="(v) => changeQty(item, v)"
            />
          </div>
          <div class="cart-line__total">
            <Price :value="item.line_total_egp" />
            <div v-if="item.price_changed" class="text-xs muted">
              <span class="num">{{ formatMoney(item.stored_unit_price_egp) }}</span>
            </div>
          </div>
          <button
            type="button"
            class="cart-line__remove icon-btn icon-btn--sm"
            :disabled="busyId === item.id"
            :aria-label="`${t('common.remove')} ${localized(item, 'name')}`"
            @click="remove(item)"
          >
            <Icon name="trash" :size="18" />
          </button>
        </article>

        <div class="row">
          <button type="button" class="btn btn--ghost btn--sm" :disabled="clearing" @click="clearAll">
            <Icon name="trash" :size="18" />
            {{ t('cart.clear') }}
          </button>
        </div>
      </div>

      <aside class="summary">
        <div class="card">
          <div class="card__body stack">
            <h2 class="h4 mb-0">{{ t('cart.summaryTitle') }}</h2>

            <div class="field">
              <label class="label" for="cart-governorate">{{ t('cart.governorate') }}</label>
              <select id="cart-governorate" class="select" :value="selectedGov" @change="changeGovernorate($event.target.value)">
                <option value="">{{ t('cart.chooseGovernorate') }}</option>
                <option v-for="g in activeGovernorates" :key="g.governorate" :value="g.governorate">{{ g.governorate }}</option>
              </select>
              <span v-if="shippingBusy" class="help">{{ t('common.loading') }}</span>
            </div>

            <div class="summary__row">
              <span>{{ t('common.subtotal') }}</span>
              <span class="summary__value"><Price :value="cart.subtotal_egp" /></span>
            </div>

            <div class="field" style="margin: 8px 0">
              <label class="label" for="cart-coupon">كود الخصم</label>
              <div v-if="cart.coupon_code" class="row row--between" style="gap:8px;align-items:center">
                <div>
                  <span class="badge mono">{{ cart.coupon_code }}</span>
                  <span class="text-xs muted" style="margin-inline-start:8px">{{ cart.coupon?.description || 'تم تطبيق الكوبون' }}</span>
                </div>
                <button type="button" class="btn btn--ghost btn--sm" :disabled="couponBusy" @click="removeCouponCode">إزالة</button>
              </div>
              <div v-else class="row" style="gap:8px;align-items:flex-start">
                <input id="cart-coupon" v-model.trim="couponCode" class="input" type="text" dir="ltr" placeholder="أدخل كود الخصم" @keyup.enter="applyCouponCode" />
                <button type="button" class="btn btn--outline" :disabled="couponBusy" @click="applyCouponCode">{{ couponBusy ? '...' : 'تطبيق' }}</button>
              </div>
              <span v-if="couponError || cart.coupon_error" class="help help--error">{{ couponError || cart.coupon_error }}</span>
            </div>

            <div v-if="Number(cart.discount_egp || 0) > 0 || cart.coupon?.free_shipping" class="summary__row">
              <span>الخصم</span>
              <span class="summary__value text-ok">- <Price :value="cart.discount_egp || '0.00'" /></span>
            </div>

            <div class="summary__row">
              <span>{{ t('common.shipping') }}</span>
              <span v-if="cart.free_shipping" class="summary__value text-ok">{{ t('cart.freeShipping') }}</span>
              <span v-else-if="cart.shipping_egp !== null && cart.shipping_egp !== undefined" class="summary__value"><Price :value="cart.shipping_egp" /></span>
              <span v-else class="text-xs muted">{{ t('cart.shippingPending') }}</span>
            </div>
            <p v-if="!selectedGov" class="help mb-0">{{ t('cart.shippingAtCheckout') }}</p>
            <p v-else-if="!cart.free_shipping" class="help mb-0">{{ shippingNote }}</p>
            <div class="summary__row summary__row--total">
              <span>{{ t('common.total') }}</span>
              <span class="summary__value"><Price :value="cart.total_egp" size="lg" /></span>
            </div>
            <RouterLink class="btn btn--primary btn--lg btn--block" to="/checkout">
              {{ t('cart.checkout') }}
              <Icon name="arrow-right" :size="18" flip />
            </RouterLink>
            <p class="help mb-0">{{ t('cart.secureNote') }}</p>
          </div>
        </div>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { t, localized } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { formatMoney } from '@/utils/format'
import { loadSettings, loadGovernorates, governorates, settings } from '@/stores/settings'
import {
  cart, cartLoaded, cartLoading, refreshCart, updateCartItem, removeCartItem, clearCart, quoteShipping, applyCoupon, removeCoupon,
} from '@/stores/cart'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import { apiError } from '@/api'
import Price from '@/components/Price.vue'
import QtyStepper from '@/components/QtyStepper.vue'
import Icon from '@/components/Icon.vue'
import EmptyState from '@/components/EmptyState.vue'

const loading = ref(!cartLoaded.value)
const error = ref('')
const busyId = ref(null)
const clearing = ref(false)
const shippingBusy = ref(false)
const selectedGov = ref(cart.value.governorate || '')
const couponCode = ref(cart.value.coupon_code || '')
const couponBusy = ref(false)
const couponError = ref('')

const activeGovernorates = computed(() => governorates.value.filter((g) => g.is_active !== false))
const shippingNote = computed(() => {
  const threshold = Number(settings.free_shipping_threshold_value || 0)
  if (threshold > 0) {
    const remaining = Math.max(0, threshold - Number(cart.value.subtotal_egp || 0))
    if (remaining > 0) return t('cart.freeShippingRemaining', { amount: formatMoney(remaining) })
    return t('cart.freeShippingHint', { amount: formatMoney(threshold) })
  }
  return t('cart.shippingAtCheckout')
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    await refreshCart(selectedGov.value || null)
  } catch (e) {
    error.value = apiError(e, t('errors.generic'))
  } finally {
    loading.value = false
  }
}

async function changeQty(item, qty) {
  if (qty === item.quantity || busyId.value) return
  busyId.value = item.id
  try {
    await updateCartItem(item.id, qty, selectedGov.value || null)
    toastOk(t('cart.updated'))
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
    await refreshCart(selectedGov.value || null).catch(() => {})
  } finally {
    busyId.value = null
  }
}

async function remove(item) {
  const ok = await confirmDialog({
    title: t('cart.removeConfirmTitle'),
    message: t('cart.removeConfirmText', { name: localized(item, 'name') }),
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  busyId.value = item.id
  try {
    await removeCartItem(item.id, selectedGov.value || null)
    toastOk(t('cart.removed'))
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
  } finally {
    busyId.value = null
  }
}

async function clearAll() {
  const ok = await confirmDialog({
    title: t('cart.clearConfirmTitle'),
    message: t('cart.clearConfirmText'),
    confirmLabel: t('cart.clear'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  clearing.value = true
  try {
    await clearCart()
    selectedGov.value = ''
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
  } finally {
    clearing.value = false
  }
}

async function changeGovernorate(gov) {
  selectedGov.value = gov
  if (!gov) {
    await refreshCart(null).catch(() => {})
    return
  }
  shippingBusy.value = true
  try {
    await quoteShipping(gov)
    couponCode.value = cart.value.coupon_code || couponCode.value
    if (cart.value.coupon_error) couponError.value = cart.value.coupon_error
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
  } finally {
    shippingBusy.value = false
  }
}

async function applyCouponCode() {
  couponError.value = ''
  if (!couponCode.value.trim()) { couponError.value = 'اكتب كود الخصم.'; return }
  couponBusy.value = true
  try {
    await applyCoupon(couponCode.value.trim(), selectedGov.value || null)
    couponCode.value = cart.value.coupon_code || couponCode.value.trim().toUpperCase()
    toastOk('تم تطبيق الكوبون.')
  } catch (e) {
    couponError.value = apiError(e, 'تعذر تطبيق الكوبون.')
  } finally {
    couponBusy.value = false
  }
}

async function removeCouponCode() {
  couponBusy.value = true
  couponError.value = ''
  try {
    await removeCoupon(selectedGov.value || null)
    couponCode.value = ''
    toastOk('تم إزالة الكوبون.')
  } catch (e) {
    couponError.value = apiError(e, 'تعذر إزالة الكوبون.')
  } finally {
    couponBusy.value = false
  }
}

onMounted(() => {
  loadSettings()
  loadGovernorates()
  selectedGov.value = cart.value.governorate || ''
  load()
})
</script>
