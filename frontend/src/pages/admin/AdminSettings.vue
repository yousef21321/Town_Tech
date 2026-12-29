<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.settings') }}</h1>
        <p>{{ t('admin.settingsSub') }}</p>
      </div>
    </div>

    <div v-if="loading" class="stack" aria-hidden="true">
      <div v-for="n in 3" :key="n" class="skeleton" style="block-size: 220px; border-radius: var(--r-lg)"></div>
    </div>

    <form v-else class="stack stack--lg" novalidate @submit.prevent="save">
      <div v-if="generalError" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ generalError }}</span>
      </div>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.storeInfo') }}</h2></div>
        <div class="card__body">
          <div class="form-grid">
            <div class="field">
              <label class="label" for="s-name">{{ t('admin.storeName') }} <span class="text-danger">*</span></label>
              <input id="s-name" v-model.trim="form.store_name" class="input" :class="{ 'input--error': errors['settings.store_name'] || errors.store_name }" type="text" />
              <span v-if="errors['settings.store_name'] || errors.store_name" class="help help--error">{{ errors['settings.store_name'] || errors.store_name }}</span>
            </div>
            <div class="field">
              <label class="label" for="s-name-en">{{ t('admin.storeNameEn') }}</label>
              <input id="s-name-en" v-model.trim="form.store_name_en" class="input" type="text" dir="ltr" />
            </div>
            <div class="field">
              <label class="label" for="s-phone">{{ t('admin.phone') }}</label>
              <input id="s-phone" v-model.trim="form.phone" class="input" type="tel" inputmode="tel" dir="ltr" />
            </div>
            <div class="field">
              <label class="label" for="s-wa">{{ t('admin.whatsapp') }}</label>
              <input id="s-wa" v-model.trim="form.whatsapp" class="input" type="tel" inputmode="tel" dir="ltr" placeholder="2010xxxxxxxx" />
              <span class="help">{{ t('admin.whatsappHelp') }}</span>
            </div>
            <div class="field field--full">
              <label class="label" for="s-address">{{ t('admin.storeAddress') }}</label>
              <input id="s-address" v-model.trim="form.address" class="input" type="text" />
            </div>
            <div class="field field--full">
              <label class="label" for="s-address-en">{{ t('admin.storeAddressEn') }}</label>
              <input id="s-address-en" v-model.trim="form.address_en" class="input" type="text" dir="ltr" />
            </div>
            <div class="field">
              <label class="label" for="s-currency">{{ t('admin.currency') }}</label>
              <input id="s-currency" v-model.trim="form.currency" class="input" type="text" dir="ltr" />
            </div>
            <div class="field">
              <label class="label" for="s-delivery">{{ t('admin.deliveryNote') }}</label>
              <input id="s-delivery" v-model.trim="form.delivery_note" class="input" type="text" />
            </div>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.socials') }}</h2></div>
        <div class="card__body">
          <div class="form-grid form-grid--3">
            <div class="field">
              <label class="label" for="s-fb">{{ t('admin.facebook') }}</label>
              <input id="s-fb" v-model.trim="form.facebook_url" class="input" type="url" dir="ltr" placeholder="https://" />
            </div>
            <div class="field">
              <label class="label" for="s-ig">{{ t('admin.instagram') }}</label>
              <input id="s-ig" v-model.trim="form.instagram_url" class="input" type="url" dir="ltr" placeholder="https://" />
            </div>
            <div class="field">
              <label class="label" for="s-tk">{{ t('admin.tiktok') }}</label>
              <input id="s-tk" v-model.trim="form.tiktok_url" class="input" type="url" dir="ltr" placeholder="https://" />
            </div>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.commerce') }}</h2></div>
        <div class="card__body stack stack--sm">
          <div class="form-grid form-grid--3">
            <div class="field">
              <label class="label" for="s-free">{{ t('admin.freeShippingThreshold') }}</label>
              <input id="s-free" v-model.trim="form.free_shipping_threshold" class="input num" type="number" min="0" step="0.01" dir="ltr" />
              <span class="help">{{ t('admin.freeShippingThreshold') }}</span>
            </div>
            <div class="field">
              <label class="label" for="s-min">{{ t('admin.minOrderValue') }}</label>
              <input id="s-min" v-model.trim="form.minimum_order_value" class="input num" type="number" min="0" step="0.01" dir="ltr" />
            </div>
            <div class="field">
              <label class="label" for="s-fee">{{ t('admin.assemblyFeeDefault') }}</label>
              <input id="s-fee" v-model.trim="form.assembly_fee_default" class="input num" type="number" min="0" step="0.01" dir="ltr" />
            </div>
            <div class="field">
              <label class="label" for="s-stock-threshold">{{ t('admin.lowStockThreshold') }}</label>
              <input id="s-stock-threshold" v-model.trim="form.low_stock_threshold" class="input num" type="number" min="0" max="100000" step="1" dir="ltr" />
            </div>
          </div>
          <label class="check-row">
            <input v-model="form.paymob_enabled" type="checkbox" />
            <span class="text-sm">{{ t('admin.paymobEnabled') }}</span>
          </label>
          <div class="compat" :class="paymobConfigured ? '' : 'compat--warn'">
            <Icon :name="paymobConfigured ? 'check' : 'info'" :size="20" />
            <div class="compat__body">
              <span class="text-sm">{{ paymobConfigured ? t('admin.paymobConfigured') : t('admin.paymobNotConfigured') }}</span>
            </div>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.branding') }}</h2></div>
        <div class="card__body stack stack--lg">
          <div class="form-grid form-grid--4">
            <div v-for="asset in assets" :key="asset.key" class="stack stack--sm">
              <div>
                <h3 class="h5 mb-0">{{ t(asset.label) }}</h3>
                <p class="help mb-0">{{ t('admin.heroHelp') }}</p>
              </div>
              <div class="thumb thumb--lg image-upload-preview" :class="{ 'image-upload-preview--tall': asset.key === 'hero_mobile_image' }">
                <img v-if="form[asset.key]" :src="assetUrl(form[asset.key])" :alt="t(asset.label)" />
                <Icon v-else name="image" :size="24" />
              </div>
              <label class="btn btn--outline btn--sm" :class="{ 'btn--loading': uploadBusy === asset.key }">
                <Icon name="upload" :size="18" />
                {{ uploadBusy === asset.key ? t('common.uploading') : t('common.upload') }}
                <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" :disabled="!!uploadBusy" @change="uploadAsset(asset, $event)" />
              </label>
            </div>
          </div>
        </div>
      </section>

      <div class="form-actions">
        <button type="submit" class="btn btn--primary btn--lg" :disabled="saving">
          <Icon name="check" :size="18" />
          {{ saving ? t('common.saving') : t('admin.saveSettings') }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api, { apiError, extractErrors } from '@/api'
import { t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { loadSettings } from '@/stores/settings'
import { toastOk, toastError } from '@/stores/ui'
import Icon from '@/components/Icon.vue'

const assets = [
  { key: 'logo_url', label: 'admin.logo', endpoint: 'logo', type: null },
  { key: 'hero_image', label: 'admin.heroDesktop', endpoint: 'hero', type: 'desktop' },
  { key: 'hero_mobile_image', label: 'admin.heroMobile', endpoint: 'hero', type: 'mobile' },
]

const loading = ref(true)
const saving = ref(false)
const uploadBusy = ref('')
const generalError = ref('')
const paymobConfigured = ref(false)
const errors = reactive({})

const form = reactive({
  store_name: '', store_name_en: '', phone: '', whatsapp: '', address: '', address_en: '', currency: 'EGP',
  delivery_note: '', facebook_url: '', instagram_url: '', tiktok_url: '',
  free_shipping_threshold: '0', minimum_order_value: '0', assembly_fee_default: '300', low_stock_threshold: '5',
  paymob_enabled: false, logo_url: '', hero_image: '', hero_mobile_image: '',
})

function clearErrors() {
  for (const k of Object.keys(errors)) delete errors[k]
  generalError.value = ''
}

function str(v) {
  return v === null || v === undefined ? '' : String(v)
}

async function load() {
  loading.value = true
  try {
    const { data } = await api.get('/api/admin/settings')
    Object.assign(form, {
      store_name: str(data.store_name),
      store_name_en: str(data.store_name_en),
      phone: str(data.phone),
      whatsapp: str(data.whatsapp),
      address: str(data.address),
      address_en: str(data.address_en),
      currency: str(data.currency) || 'EGP',
      delivery_note: str(data.delivery_note),
      facebook_url: str(data.facebook_url),
      instagram_url: str(data.instagram_url),
      tiktok_url: str(data.tiktok_url),
      free_shipping_threshold: str(data.free_shipping_threshold ?? '0'),
      minimum_order_value: str(data.minimum_order_value ?? '0'),
      assembly_fee_default: str(data.assembly_fee_default ?? '300'),
      low_stock_threshold: str(data.low_stock_threshold ?? '5'),
      paymob_enabled: data.paymob_enabled === true || data.paymob_enabled === '1' || data.paymob_enabled === 1 || data.paymob_enabled === 'true',
      logo_url: str(data.logo_url),
      hero_image: str(data.hero_image),
      hero_mobile_image: str(data.hero_mobile_image),
    })
    paymobConfigured.value = !!data.paymob_configured
  } catch (e) {
    generalError.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}

async function save() {
  if (saving.value) return
  clearErrors()
  saving.value = true
  try {
    const payload = {
      store_name: form.store_name,
      store_name_en: form.store_name_en,
      phone: form.phone,
      whatsapp: form.whatsapp,
      address: form.address,
      address_en: form.address_en,
      currency: form.currency,
      free_shipping_threshold: form.free_shipping_threshold === '' ? '0' : form.free_shipping_threshold,
      minimum_order_value: form.minimum_order_value === '' ? '0' : form.minimum_order_value,
      assembly_fee_default: form.assembly_fee_default === '' ? '0' : form.assembly_fee_default,
      low_stock_threshold: form.low_stock_threshold || '5',
      facebook_url: form.facebook_url,
      instagram_url: form.instagram_url,
      tiktok_url: form.tiktok_url,
      delivery_note: form.delivery_note,
      paymob_enabled: form.paymob_enabled ? '1' : '0',
    }
    await api.put('/api/admin/settings', { settings: payload })
    toastOk(t('admin.settingsSaved'))
    loadSettings(true).catch(() => {})
  } catch (e) {
    Object.assign(errors, extractErrors(e))
    generalError.value = apiError(e, t('admin.errorGeneric'))
    window.scrollTo({ top: 0, behavior: 'smooth' })
  } finally {
    saving.value = false
  }
}

async function uploadAsset(asset, event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file || uploadBusy.value) return
  uploadBusy.value = asset.key
  try {
    const fd = new FormData()
    fd.append('image', file)
    if (asset.type) fd.append('type', asset.type)
    const { data } = await api.post(`/api/admin/settings/${asset.endpoint}`, fd)
    if (asset.key === 'logo_url') form.logo_url = data.logo_url || data.image || ''
    else if (asset.key === 'hero_image') form.hero_image = data.hero_image || data.image || ''
    else form.hero_mobile_image = data.hero_mobile_image || data.image || ''
    toastOk(t('admin.uploadDone'))
    loadSettings(true).catch(() => {})
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    uploadBusy.value = ''
  }
}

onMounted(load)
</script>
