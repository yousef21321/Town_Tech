<template>
  <div class="container section">
    <div class="page-head">
      <div>
        <h1>{{ t('checkout.title') }}</h1>
        <p v-if="cart.count">{{ t('cart.itemCount', { count: cart.count }) }}</p>
      </div>
      <RouterLink class="btn btn--ghost btn--sm" to="/cart">
        <Icon name="chevron-right" :size="18" flip />
        {{ t('nav.cart') }}
      </RouterLink>
    </div>

    <div v-if="!cartLoaded" class="with-summary" aria-hidden="true">
      <div class="skeleton" style="block-size: 460px; border-radius: var(--r-lg)"></div>
      <div class="skeleton" style="block-size: 280px; border-radius: var(--r-lg)"></div>
    </div>

    <EmptyState v-else-if="!cart.items.length" icon="cart" :title="t('checkout.emptyTitle')" :text="t('checkout.emptyText')">
      <RouterLink class="btn btn--primary" to="/products">{{ t('cart.startShopping') }}</RouterLink>
    </EmptyState>

    <div v-else class="with-summary">
      <form class="stack stack--lg" novalidate @submit.prevent="submit(false)">
        <div v-if="generalError" class="alert alert--error" role="alert">
          <Icon name="warning" :size="18" />
          <span>{{ generalError }}</span>
        </div>

        <section class="card">
          <div class="card__head">
            <h2 class="h4 mb-0">{{ t('checkout.contactTitle') }}</h2>
            <RouterLink v-if="!isLoggedIn" class="link text-xs" :to="{ path: '/login', query: { redirect: '/checkout' } }">{{ t('checkout.loginHint') }}</RouterLink>
          </div>
          <div class="card__body">
            <div class="form-grid">
              <div class="field">
                <label class="label" for="co-name">{{ t('checkout.name') }} <span class="text-danger">*</span></label>
                <input id="co-name" v-model.trim="form.customer_name" class="input" :class="{ 'input--error': errors.customer_name }" type="text" autocomplete="name" :placeholder="t('checkout.namePlaceholder')" />
                <span v-if="errors.customer_name" class="help help--error">{{ errors.customer_name }}</span>
              </div>
              <div class="field">
                <label class="label" for="co-phone">{{ t('checkout.phone') }} <span class="text-danger">*</span></label>
                <input id="co-phone" v-model.trim="form.phone" class="input" :class="{ 'input--error': errors.phone }" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="01xxxxxxxxx" />
                <span v-if="errors.phone" class="help help--error">{{ errors.phone }}</span>
                <span v-else class="help">{{ t('checkout.phoneHelp') }}</span>
              </div>
              <div class="field">
                <label class="label" for="co-email">{{ t('checkout.email') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
                <input id="co-email" v-model.trim="form.email" class="input" :class="{ 'input--error': errors.email }" type="email" autocomplete="email" dir="ltr" placeholder="name@example.com" />
                <span v-if="errors.email" class="help help--error">{{ errors.email }}</span>
                <span v-else class="help">{{ t('checkout.emailHelp') }}</span>
              </div>
              <div class="field">
                <label class="label" for="co-gov">{{ t('checkout.governorate') }} <span class="text-danger">*</span></label>
                <select id="co-gov" v-model="form.governorate" class="select" :class="{ 'input--error': errors.governorate }" @change="onGovernorate">
                  <option value="">{{ t('checkout.governoratePlaceholder') }}</option>
                  <option v-for="g in activeGovernorates" :key="g.governorate" :value="g.governorate">{{ g.governorate }}</option>
                </select>
                <span v-if="errors.governorate" class="help help--error">{{ errors.governorate }}</span>
              </div>
              <div class="field field--full">
                <label class="label" for="co-address">{{ t('checkout.address') }} <span class="text-danger">*</span></label>
                <textarea id="co-address" v-model.trim="form.address" class="textarea" :class="{ 'input--error': errors.address }" rows="3" autocomplete="street-address" :placeholder="t('checkout.addressPlaceholder')"></textarea>
                <span v-if="errors.address" class="help help--error">{{ errors.address }}</span>
              </div>
              <div class="field field--full">
                <label class="label" for="co-notes">{{ t('checkout.notes') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
                <textarea id="co-notes" v-model.trim="form.notes" class="textarea" :class="{ 'input--error': errors.notes }" rows="2" :placeholder="t('checkout.notesPlaceholder')"></textarea>
                <span v-if="errors.notes" class="help help--error">{{ errors.notes }}</span>
              </div>
            </div>
          </div>
        </section>

        <section class="card">
          <div class="card__head">
            <h2 class="h4 mb-0">{{ t('checkout.paymentTitle') }}</h2>
          </div>
          <div class="card__body stack stack--sm">
            <label class="radio-card" :class="{ 'radio-card--active': form.payment_method === 'cash_on_delivery' }">
              <input v-model="form.payment_method" type="radio" name="payment" value="cash_on_delivery" />
              <span class="stack stack--xs">
                <strong class="text-sm">{{ t('checkout.cod') }}</strong>
                <span class="text-xs muted">{{ t('checkout.codText') }}</span>
              </span>
            </label>
            <label v-if="settings.paymob_enabled" class="radio-card" :class="{ 'radio-card--active': form.payment_method === 'paymob' }">
              <input v-model="form.payment_method" type="radio" name="payment" value="paymob" />
              <span class="stack stack--xs">
                <strong class="text-sm">{{ t('checkout.paymob') }}</strong>
                <span class="text-xs muted">{{ t('checkout.paymobText') }}</span>
              </span>
            </label>
            <span v-if="errors.payment_method" class="help help--error">{{ errors.payment_method }}</span>
          </div>
        </section>

        <div class="card">
          <div class="card__body stack stack--sm">
            <h2 class="h4 mb-0">{{ t('order.items') }}</h2>
            <div v-for="item in cart.items" :key="item.id" class="row row--between row--top">
              <div>
                <div class="order-item-name">{{ localized(item, 'name') }}</div>
                <div class="text-xs muted">
                  {{ t('common.quantity') }} {{ item.quantity }}
                  <template v-if="item.item_type === 'build'"> · {{ t('common.build') }}</template>
                </div>
              </div>
              <Price :value="item.line_total_egp" size="sm" />
            </div>
          </div>
        </div>
      </form>

      <aside class="summary">
        <div class="card">
          <div class="card__body stack">
            <h2 class="h4 mb-0">{{ t('checkout.summaryTitle') }}</h2>
            <div class="summary__row">
              <span>{{ t('common.subtotal') }}</span>
              <span class="summary__value"><Price :value="cart.subtotal_egp" /></span>
            </div>

            <div class="field" style="margin: 8px 0">
              <label class="label" for="checkout-coupon">كود الخصم</label>
              <div v-if="cart.coupon_code" class="row row--between" style="gap:8px;align-items:center">
                <div>
                  <span class="badge mono">{{ cart.coupon_code }}</span>
                  <span class="text-xs muted" style="margin-inline-start:8px">{{ cart.coupon?.description || 'تم تطبيق الكوبون' }}</span>
                </div>
                <button type="button" class="btn btn--ghost btn--sm" :disabled="couponBusy" @click="removeCouponCode">إزالة</button>
              </div>
              <div v-else class="row" style="gap:8px;align-items:flex-start">
                <input id="checkout-coupon" v-model.trim="couponCode" class="input" type="text" dir="ltr" placeholder="أدخل كود الخصم" @keyup.enter="applyCouponCode" />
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
            <p v-if="!form.governorate" class="help mb-0">{{ t('cart.shippingAtCheckout') }}</p>
            <p v-else-if="shippingBusy" class="help mb-0">{{ t('common.loading') }}</p>
            <p v-if="cart.has_price_changes" class="help help--error mb-0">{{ t('cart.priceChangedText') }}</p>
            <div class="summary__row summary__row--total">
              <span>{{ t('common.total') }}</span>
              <span class="summary__value"><Price :value="cart.total_egp" size="lg" /></span>
            </div>
            <button type="button" class="btn btn--primary btn--lg btn--block" :disabled="submitting || shippingBusy" @click="submit(false)">
              <Icon name="check" :size="18" />
              {{ submitting ? t('checkout.placing') : t('checkout.placeOrder') }}
            </button>
            <p class="help mb-0">{{ t('checkout.terms') }}</p>
          </div>
        </div>
      </aside>
    </div>

    <AppModal :open="priceModal.open" :title="t('checkout.priceChangedTitle')" @close="closePriceModal">
      <p class="text-sm muted mb-0">{{ t('checkout.priceChangedText') }}</p>
      <div class="summary__row">
        <span>{{ t('checkout.priceOld') }}</span>
        <span class="summary__value"><Price :value="priceModal.oldTotal" /></span>
      </div>
      <div class="summary__row summary__row--total">
        <span>{{ t('checkout.priceNew') }}</span>
        <span class="summary__value"><Price :value="priceModal.newTotal" size="lg" /></span>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" @click="closePriceModal">{{ t('common.cancel') }}</button>
        <button type="button" class="btn btn--primary" :disabled="submitting" @click="submit(true)">
          {{ submitting ? t('checkout.placing') : t('checkout.confirmNewPrice') }}
        </button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api, { apiError, extractErrors, statusOf } from '@/api'
import { localized, t } from '@/i18n'
import { loadSettings, loadGovernorates, governorates, settings } from '@/stores/settings'
import { cart, cartLoaded, refreshCart, quoteShipping, setCart, applyCoupon, removeCoupon } from '@/stores/cart'
import { user, isLoggedIn } from '@/stores/auth'
import { toastOk, toastError } from '@/stores/ui'
import { formatMoney } from '@/utils/format'
import Price from '@/components/Price.vue'
import Icon from '@/components/Icon.vue'
import EmptyState from '@/components/EmptyState.vue'
import AppModal from '@/components/AppModal.vue'

const router = useRouter()

const submitting = ref(false)
const shippingBusy = ref(false)
const generalError = ref('')
const errors = reactive({})
const priceModal = reactive({ open: false, oldTotal: '0.00', newTotal: '0.00' })
const couponCode = ref(cart.value.coupon_code || '')
const couponBusy = ref(false)
const couponError = ref('')

const form = reactive({
  customer_name: '',
  phone: '',
  email: '',
  governorate: cart.value.governorate || '',
  address: '',
  notes: '',
  payment_method: 'cash_on_delivery',
})

const activeGovernorates = computed(() => governorates.value.filter((g) => g.is_active !== false))

function clearErrors() {
  for (const key of Object.keys(errors)) delete errors[key]
  generalError.value = ''
}

function fillUser() {
  if (user.value) {
    if (!form.customer_name) form.customer_name = user.value.name || ''
    if (!form.phone) form.phone = user.value.phone || ''
    if (!form.email) form.email = user.value.email || ''
  }
}

function goToOrder(order) {
  if (order?.access_token) {
    try {
      const map = JSON.parse(localStorage.getItem('tt_order_tokens') || '{}')
      map[order.order_number] = order.access_token
      localStorage.setItem('tt_order_tokens', JSON.stringify(map))
    } catch (e) { /* ignore */ }
  }
  router.push(`/order-confirmation/${order.order_number}`)
}

async function submit(confirmPriceChange) {
  if (submitting.value) return
  clearErrors()
  submitting.value = true
  try {
    const payload = {
      customer_name: form.customer_name,
      phone: form.phone,
      email: form.email || null,
      governorate: form.governorate,
      address: form.address,
      notes: form.notes || null,
      payment_method: form.payment_method,
    }
    if (confirmPriceChange) {
      payload.confirm_price_change = true
      payload.expected_total_egp = priceModal.newTotal
    } else if (form.governorate) {
      payload.expected_total_egp = cart.value.total_egp
    }
    const { data } = await api.post('/api/checkout', payload)
    priceModal.open = false
    toastOk(t('checkout.success'))
    refreshCart().catch(() => {})
    goToOrder(data.order)
  } catch (e) {
    if (statusOf(e) === 409 && e.response?.data?.price_changed) {
      const corrected = e.response.data.corrected
      const previousTotal = confirmPriceChange ? priceModal.newTotal : (cart.value.total_egp || '0.00')
      if (corrected) setCart(corrected)
      priceModal.oldTotal = previousTotal
      priceModal.newTotal = corrected?.total_egp || cart.value.total_egp || '0.00'
      priceModal.open = true
    } else if (statusOf(e) === 422 || statusOf(e) === 400) {
      const map = extractErrors(e)
      Object.assign(errors, map)
      if (map.cart) generalError.value = map.cart
      else if (map.items) generalError.value = map.items
      else if (!Object.keys(map).length) generalError.value = apiError(e, t('errors.generic'))
      else generalError.value = apiError(e, t('errors.generic'))
    } else {
      generalError.value = apiError(e, t('errors.generic'))
    }
    if (statusOf(e) !== 409) window.scrollTo({ top: 0, behavior: 'smooth' })
  } finally {
    submitting.value = false
  }
}

async function onGovernorate() {
  if (errors.governorate) delete errors.governorate
  if (!form.governorate) return
  shippingBusy.value = true
  try {
    await quoteShipping(form.governorate)
    couponCode.value = cart.value.coupon_code || couponCode.value
    if (cart.value.coupon_error) couponError.value = cart.value.coupon_error
  } catch (e) {
    generalError.value = apiError(e, t('errors.generic'))
  } finally {
    shippingBusy.value = false
  }
}

async function applyCouponCode() {
  couponError.value = ''
  if (!couponCode.value.trim()) { couponError.value = 'اكتب كود الخصم.'; return }
  couponBusy.value = true
  try {
    await applyCoupon(couponCode.value.trim(), form.governorate || null)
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
    await removeCoupon(form.governorate || null)
    couponCode.value = ''
    toastOk('تم إزالة الكوبون.')
  } catch (e) {
    couponError.value = apiError(e, 'تعذر إزالة الكوبون.')
  } finally {
    couponBusy.value = false
  }
}

function closePriceModal() {
  if (submitting.value) return
  priceModal.open = false
}

watch(() => user.value, fillUser)
watch(() => cart.value.governorate, (gov) => {
  if (gov && !form.governorate) form.governorate = gov
})

onMounted(async () => {
  loadSettings()
  await loadGovernorates().catch(() => {})
  if (!cartLoaded.value) refreshCart().catch(() => {})
  if (cart.value.governorate) form.governorate = cart.value.governorate
  fillUser()
  if (form.governorate) onGovernorate()
})
</script>
