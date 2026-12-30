import { computed, reactive, ref } from 'vue'
import api from '@/api'
import { locale } from '@/i18n'

export const settings = reactive({
  store_name: 'تاون تك',
  store_name_en: 'Town Tech',
  logo_url: '',
  phone: '',
  whatsapp: '',
  address: '',
  currency: 'EGP',
  free_shipping_threshold_value: '0.00',
  minimum_order_value_value: '0.00',
  assembly_fee_default_value: '300.00',
  facebook_url: '',
  instagram_url: '',
  tiktok_url: '',
  delivery_note: '',
  hero_image: '',
  hero_mobile_image: '',
  paymob_enabled: false,
})

export const settingsLoaded = ref(false)
export const publicCategories = ref([])
export const governorates = ref([])
export const governoratesLoaded = ref(false)

let settingsPromise = null
let categoriesPromise = null
let governoratesPromise = null

export function loadSettings(force = false) {
  if (settingsPromise && !force) return settingsPromise
  settingsPromise = api.get('/api/settings')
    .then(({ data }) => {
      Object.assign(settings, data)
      settingsLoaded.value = true
      return settings
    })
    .catch(() => {
      settingsLoaded.value = true
      return settings
    })
  return settingsPromise
}

export function loadPublicCategories(force = false) {
  if (categoriesPromise && !force) return categoriesPromise
  // Create a new promise that resolves to fresh data
  const promise = api.get('/api/categories')
    .then(({ data }) => {
      publicCategories.value = Array.isArray(data) ? data : []
      return publicCategories.value
    })
    .catch(() => publicCategories.value)
  categoriesPromise = promise
  return promise
}

export function loadGovernorates(force = false) {
  if (governoratesPromise && !force) return governoratesPromise
  governoratesPromise = api.get('/api/governorates')
    .then(({ data }) => {
      governorates.value = Array.isArray(data) ? data : []
      governoratesLoaded.value = true
      return governorates.value
    })
    .catch(() => governorates.value)
  return governoratesPromise
}

export const storeName = computed(() => {
  if (locale.value === 'en') return settings.store_name_en || 'Town Tech'
  return settings.store_name || 'تاون تك'
})

export const storeNameAlt = computed(() => {
  return locale.value === 'en' ? (settings.store_name || 'تاون تك') : (settings.store_name_en || 'Town Tech')
})

export const whatsappUrl = computed(() => {
  const raw = String(settings.whatsapp || '').replace(/[^\d]/g, '')
  return raw ? `https://wa.me/${raw}` : ''
})

export function digitsPhone(phone) {
  return String(phone || '').replace(/[^\d+]/g, '')
}
