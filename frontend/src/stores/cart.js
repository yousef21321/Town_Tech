import { ref } from 'vue'
import api from '@/api'

function emptyCart() {
  return {
    items: [],
    count: 0,
    subtotal_egp: '0.00',
    discount_egp: '0.00',
    coupon_code: null,
    coupon: null,
    coupon_error: null,
    shipping_egp: null,
    shipping_pending: false,
    free_shipping: false,
    total_egp: '0.00',
    has_price_changes: false,
    governorate: null,
  }
}

export const cart = ref(emptyCart())
export const cartLoaded = ref(false)
export const cartLoading = ref(false)
export const cartBusy = ref(false)

let seq = 0

export function setCart(resource) {
  if (resource && typeof resource === 'object' && Array.isArray(resource.items)) {
    cart.value = { ...emptyCart(), ...resource }
    cartLoaded.value = true
  }
}

export async function refreshCart(governorate = null) {
  const mySeq = ++seq
  cartLoading.value = true
  try {
    const params = {}
    if (governorate) params.governorate = governorate
    const { data } = await api.get('/api/cart', { params })
    if (mySeq === seq) setCart(data)
    return data
  } finally {
    if (mySeq === seq) {
      cartLoading.value = false
      cartLoaded.value = true
    }
  }
}

export async function addProductToCart(itemId, quantity = 1, variantId = null) {
  const payload = { item_type: 'product', item_id: itemId, quantity }
  if (variantId) payload.variant_id = variantId
  const { data } = await api.post('/api/cart/items', payload)
  setCart(data)
  return data
}

export async function addBuildToCart(buildId, quantity = 1) {
  const { data } = await api.post('/api/cart/items', { item_type: 'build', item_id: buildId, quantity })
  setCart(data)
  return data
}

export async function updateCartItem(itemId, quantity, governorate = null) {
  const payload = { quantity }
  if (governorate) payload.governorate = governorate
  const { data } = await api.patch(`/api/cart/items/${itemId}`, payload)
  setCart(data)
  return data
}

export async function removeCartItem(itemId, governorate = null) {
  const params = {}
  if (governorate) params.governorate = governorate
  const { data } = await api.delete(`/api/cart/items/${itemId}`, { params })
  setCart(data)
  return data
}

export async function clearCart() {
  const { data } = await api.delete('/api/cart')
  setCart(data)
  return data
}

export async function quoteShipping(governorate) {
  const { data } = await api.post('/api/cart/shipping', { governorate })
  cart.value = {
    ...cart.value,
    governorate: data.governorate ?? governorate,
    shipping_egp: data.shipping_egp,
    shipping_pending: !!data.shipping_pending,
    free_shipping: !!data.free_shipping,
    subtotal_egp: data.subtotal_egp ?? cart.value.subtotal_egp,
    discount_egp: data.discount_egp ?? cart.value.discount_egp ?? '0.00',
    coupon_code: data.coupon_code ?? null,
    coupon: data.coupon ?? null,
    coupon_error: data.coupon_error ?? null,
    total_egp: data.total_egp ?? cart.value.total_egp,
    has_price_changes: data.has_price_changes ?? cart.value.has_price_changes,
  }
  return data
}

export async function applyCoupon(code, governorate = null) {
  const payload = { code }
  if (governorate) payload.governorate = governorate
  const { data } = await api.post('/api/cart/coupon', payload)
  setCart(data)
  return data
}

export async function removeCoupon(governorate = null) {
  const params = {}
  if (governorate) params.governorate = governorate
  const { data } = await api.delete('/api/cart/coupon', { params })
  setCart(data)
  return data
}

export const cartStore = {
  cart,
  cartLoaded,
  cartLoading,
  cartBusy,
  setCart,
  refreshCart,
  addProductToCart,
  addBuildToCart,
  updateCartItem,
  removeCartItem,
  clearCart,
  quoteShipping,
  applyCoupon,
  removeCoupon,
}
