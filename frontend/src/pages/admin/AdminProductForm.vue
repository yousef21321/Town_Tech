<template>
  <div>
    <div class="page-head">
      <div>
        <nav class="breadcrumb" style="padding-block-start: 0" :aria-label="t('nav.menu')">
          <RouterLink to="/admin/products">{{ t('admin.products') }}</RouterLink>
          <span class="breadcrumb__sep">/</span>
          <span>{{ isEdit ? t('admin.editProduct') : t('admin.newProduct') }}</span>
        </nav>
        <h1 class="mb-0">{{ isEdit ? t('admin.editProduct') : t('admin.newProduct') }}</h1>
      </div>
      <RouterLink class="btn btn--ghost btn--sm" to="/admin/products">
        <Icon name="arrow-right" :size="18" flip />
        {{ t('admin.backProducts') }}
      </RouterLink>
    </div>

    <div v-if="loading" class="stack" aria-hidden="true">
      <div v-for="n in 3" :key="n" class="skeleton" style="block-size: 220px; border-radius: var(--r-lg)"></div>
    </div>

    <form v-else class="stack stack--lg" novalidate @submit.prevent="save">
      <div v-if="generalError" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" />
        <span>{{ generalError }}</span>
      </div>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.basics') }}</h2></div>
        <div class="card__body">
          <div class="form-grid">
            <div class="field">
              <label class="label" for="p-name">{{ t('admin.productName') }} <span class="text-danger">*</span></label>
              <input id="p-name" v-model.trim="form.name" class="input" :class="{ 'input--error': errors.name }" type="text" />
              <span v-if="errors.name" class="help help--error">{{ errors.name }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-name-en">{{ t('admin.productNameEn') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
              <input id="p-name-en" v-model.trim="form.name_en" class="input" :class="{ 'input--error': errors.name_en }" type="text" dir="ltr" />
              <span v-if="errors.name_en" class="help help--error">{{ errors.name_en }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-slug">{{ t('common.slug') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
              <input id="p-slug" v-model.trim="form.slug" class="input" :class="{ 'input--error': errors.slug }" type="text" dir="ltr" />
              <span v-if="errors.slug" class="help help--error">{{ errors.slug }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-cat">{{ t('admin.categoryRequired') }} <span class="text-danger">*</span></label>
              <select id="p-cat" v-model="form.main_category_id" class="select" :class="{ 'input--error': errors.main_category_id }" @change="onCategoryChange">
                <option value="">{{ t('common.select') }}</option>
                <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ localized(c, 'name') }}</option>
              </select>
              <span v-if="errors.main_category_id" class="help help--error">{{ errors.main_category_id }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-type">{{ t('admin.typeOptional') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
              <select id="p-type" v-model="form.product_type_id" class="select" :class="{ 'input--error': errors.product_type_id }" :disabled="!form.product_type_id && !typeOptions.length">
                <option value="">{{ t('common.select') }}</option>
                <option v-for="tp in typeOptions" :key="tp.id" :value="String(tp.id)">{{ localized(tp, 'name') }}</option>
              </select>
              <span v-if="errors.product_type_id" class="help help--error">{{ errors.product_type_id }}</span>
            </div>

            <div v-if="isPlatformCategory" class="field">
              <label class="label" for="p-platform">{{ t('admin.platform') }} <span class="text-danger">*</span></label>
              <select id="p-platform" v-model="form.platform" class="select" :class="{ 'input--error': errors.platform }">
                <option value="">{{ t('admin.choosePlatform') }}</option>
                <option v-if="form.platform && form.platform !== 'shared' && !platforms.some(p => p.slug === form.platform)" :value="form.platform">{{ form.platform }}</option>
                <option v-for="p in platforms" :key="p.slug" :value="p.slug">{{ p.name }}</option>
              </select>
              <span class="help">{{ t('admin.productPlatformHelp') }}</span>
              <span v-if="errors.platform" class="help help--error">{{ errors.platform }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-brand">{{ t('admin.brandOptional') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
              <select id="p-brand" v-model="form.brand_id" class="select" :class="{ 'input--error': errors.brand_id }">
                <option value="">{{ t('common.select') }}</option>
                <option v-for="b in brands" :key="b.id" :value="String(b.id)">{{ b.name }}</option>
              </select>
              <span v-if="errors.brand_id" class="help help--error">{{ errors.brand_id }}</span>
            </div>
            <div class="field field--full">
              <label class="label" for="p-desc">{{ t('admin.description') }}</label>
              <textarea id="p-desc" v-model="form.description" class="textarea" :class="{ 'input--error': errors.description }" rows="4"></textarea>
              <span v-if="errors.description" class="help help--error">{{ errors.description }}</span>
            </div>
            <div class="field field--full">
              <label class="label" for="p-desc-en">{{ t('admin.descriptionEn') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
              <textarea id="p-desc-en" v-model="form.description_en" class="textarea" :class="{ 'input--error': errors.description_en }" rows="3" dir="ltr"></textarea>
              <span v-if="errors.description_en" class="help help--error">{{ errors.description_en }}</span>
            </div>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.pricing') }}</h2></div>
        <div class="card__body">
          <div class="form-grid form-grid--3">
            <div class="field">
              <label class="label" for="p-price">{{ t('admin.price') }} <span class="text-danger">*</span></label>
              <input id="p-price" v-model.trim="form.price_egp" class="input num" :class="{ 'input--error': errors.price_egp }" type="number" min="0" step="0.01" dir="ltr" />
              <span v-if="errors.price_egp" class="help help--error">{{ errors.price_egp }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-build-price">{{ t('admin.buildPrice') }}</label>
              <input id="p-build-price" v-model.trim="form.build_price_egp" class="input num" :class="{ 'input--error': errors.build_price_egp }" type="number" min="0" step="0.01" dir="ltr" />
              <span v-if="errors.build_price_egp" class="help help--error">{{ errors.build_price_egp }}</span>
              <span v-else class="help">{{ t('admin.buildPriceHelp') }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-compare">{{ t('admin.compareAt') }}</label>
              <input id="p-compare" v-model.trim="form.compare_at_price_egp" class="input num" :class="{ 'input--error': errors.compare_at_price_egp }" type="number" min="0" step="0.01" dir="ltr" />
              <span v-if="errors.compare_at_price_egp" class="help help--error">{{ errors.compare_at_price_egp }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-usd">{{ t('admin.priceUsd') }}</label>
              <input id="p-usd" v-model.trim="form.price_usd" class="input num" :class="{ 'input--error': errors.price_usd }" type="number" min="0" step="0.01" dir="ltr" />
              <span v-if="errors.price_usd" class="help help--error">{{ errors.price_usd }}</span>
            </div>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.productContent') }}</h2></div>
        <div class="card__body"><div class="form-grid">
          <div class="field field--full"><label class="label" for="p-why-ar">{{ t('admin.whyAr') }}</label><textarea id="p-why-ar" v-model="form.why_ar" class="textarea" rows="3"></textarea></div>
          <div class="field field--full"><label class="label" for="p-why-en">{{ t('admin.whyEn') }}</label><textarea id="p-why-en" v-model="form.why_en" class="textarea" rows="3" dir="ltr"></textarea></div>
          <div v-if="selectedCategory?.slug === 'graphics-cards'" class="field field--full"><label class="label" for="p-estimates">{{ t('admin.gamingEstimatesJson') }}</label><textarea id="p-estimates" v-model="form.gaming_estimates_json" class="textarea mono" rows="6" dir="ltr" placeholder='[{"game_ar":"...","game_en":"...","fps_1080p":"...","fps_1440p":"...","fps_1440p_high":"..."}]'></textarea><span class="help">{{ t('admin.gamingEstimatesHelp') }}</span><span v-if="errors.gaming_estimates" class="help help--error">{{ errors.gaming_estimates }}</span></div>
        </div></div>
      </section>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.inventory') }}</h2></div>
        <div class="card__body">
          <div class="form-grid form-grid--3">
            <div class="field">
              <label class="label" for="p-sku">{{ t('admin.sku') }}</label>
              <input id="p-sku" v-model.trim="form.sku" class="input mono" :class="{ 'input--error': errors.sku }" type="text" dir="ltr" />
              <span v-if="errors.sku" class="help help--error">{{ errors.sku }}</span>
              <span v-else class="help">{{ t('admin.skuHelp') }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-stock">{{ t('admin.stock') }} <span class="text-danger">*</span></label>
              <input id="p-stock" v-model.trim="form.stock_quantity" class="input num" :class="{ 'input--error': errors.stock_quantity }" type="number" min="0" step="1" dir="ltr" />
              <span v-if="errors.stock_quantity" class="help help--error">{{ errors.stock_quantity }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-low">{{ t('admin.lowStockAlert') }}</label>
              <input id="p-low" v-model.trim="form.low_stock_alert" class="input num" :class="{ 'input--error': errors.low_stock_alert }" type="number" min="0" step="1" dir="ltr" />
              <span v-if="errors.low_stock_alert" class="help help--error">{{ errors.low_stock_alert }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-warranty">{{ t('admin.warrantyMonths') }}</label>
              <input id="p-warranty" v-model.trim="form.warranty_months" class="input num" :class="{ 'input--error': errors.warranty_months }" type="number" min="0" step="1" dir="ltr" />
              <span v-if="errors.warranty_months" class="help help--error">{{ errors.warranty_months }}</span>
            </div>
            <div class="field">
              <label class="label" for="p-status">{{ t('admin.status') }}</label>
              <select id="p-status" v-model="form.status" class="select">
                <option value="draft">{{ t('status.draft') }}</option>
                <option value="published">{{ t('status.published') }}</option>
              </select>
            </div>
            <div class="field">
              <label class="label" for="p-sort">{{ t('admin.sortOrder') }}</label>
              <input id="p-sort" v-model.trim="form.sort_order" class="input num" type="number" min="0" step="1" dir="ltr" />
            </div>
            <label class="check-row field--full">
              <input v-model="form.is_active" type="checkbox" />
              <span class="text-sm">{{ t('admin.active') }}</span>
            </label>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.images') }}</h2></div>
        <div class="card__body stack stack--sm">
          <p class="help mb-0">{{ t('admin.imagesHelp') }}</p>
          <div v-if="uploadError" class="alert alert--error" role="alert"><Icon name="warning" :size="18" /><span>{{ uploadError }}</span></div>
          <div class="row">
            <label class="btn btn--outline btn--sm" :class="{ 'btn--loading': uploading }">
              <Icon name="upload" :size="18" />
              {{ uploading ? t('admin.uploadingImages') : t('admin.uploadImages') }}
              <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" multiple :disabled="uploading || saving" @change="onFilesSelected" />
            </label>
            <span v-if="pendingFiles.length && !isEdit" class="text-xs muted">{{ pendingFiles.length }} {{ t('common.image') }} — {{ t('admin.buildSaveFirst') }}</span>
          </div>

          <div v-if="pendingFiles.length && !isEdit" class="image-grid">
            <div v-for="(pf, idx) in pendingFiles" :key="idx" class="image-tile">
              <div class="image-tile__media"><img :src="pf.url" alt="" /></div>
              <div class="image-tile__bar">
                <span class="text-xs muted">{{ pf.file.name }}</span>
                <button type="button" class="icon-btn icon-btn--sm" :aria-label="t('common.remove')" @click="removePending(idx)"><Icon name="close" :size="16" /></button>
              </div>
            </div>
          </div>

          <div v-if="images.length" class="image-grid">
            <div v-for="(img, idx) in images" :key="img.id" class="image-tile" :class="{ 'image-tile--main': idx === 0 }">
              <div class="image-tile__media"><img :src="assetUrl(img.thumb || img.path)" alt="" /></div>
              <div class="image-tile__bar">
                <span v-if="idx === 0" class="badge badge--accent">{{ t('admin.mainImage') }}</span>
                <span v-else class="text-xs muted">#{{ idx + 1 }}</span>
                <div class="row" style="gap: 2px">
                  <button type="button" class="icon-btn icon-btn--sm" :disabled="idx === 0 || imageBusy" :aria-label="t('admin.makeMain')" :title="t('admin.makeMain')" @click="moveImage(idx, -1)"><Icon name="chevron-right" :size="16" /></button>
                  <button type="button" class="icon-btn icon-btn--sm" :disabled="idx === images.length - 1 || imageBusy" :aria-label="t('admin.makeMain')" :title="t('admin.makeMain')" @click="moveImage(idx, 1)"><Icon name="chevron-left" :size="16" /></button>
                  <button type="button" class="icon-btn icon-btn--sm" :disabled="imageBusy" :aria-label="t('admin.deleteImage')" :title="t('admin.deleteImage')" @click="deleteImage(img)"><Icon name="trash" :size="16" /></button>
                </div>
              </div>
            </div>
          </div>
          <p v-else-if="!pendingFiles.length" class="text-sm muted mb-0">{{ t('common.noData') }}</p>
        </div>
      </section>

      <section class="card">
        <div class="card__head"><h2 class="h4 mb-0">{{ t('admin.attributesSection') }}</h2></div>
        <div class="card__body">
          <p v-if="!selectedCategory" class="text-sm muted mb-0">{{ t('admin.attributesEmpty') }}</p>
          <div v-else-if="!selectedCategory.attributes?.length" class="text-sm muted">{{ t('common.noData') }}</div>
          <div v-else class="form-grid">
            <div v-for="attr in selectedCategory.attributes" :key="attr.id" class="field">
              <label class="label" :for="`attr-${attr.key}`">
                {{ localized(attr, 'label') }}
                <span v-if="attr.unit" class="label__opt">({{ attr.unit }})</span>
                <span v-if="attr.is_required" class="text-danger">*</span>
              </label>
              <select
                v-if="attr.data_type === 'enum' || attr.data_type === 'bool'"
                :id="`attr-${attr.key}`"
                v-model="attrValues[attr.key]"
                class="select"
                :class="{ 'input--error': errors[`attributes.${attr.key}`] }"
              >
                <option value="">{{ t('common.select') }}</option>
                <template v-if="attr.data_type === 'enum'">
                  <option v-for="opt in attr.options" :key="opt" :value="opt">{{ opt }}</option>
                </template>
                <template v-else>
                  <option value="1">{{ t('common.yes') }}</option>
                  <option value="0">{{ t('common.no') }}</option>
                </template>
              </select>
              <input
                v-else
                :id="`attr-${attr.key}`"
                v-model.trim="attrValues[attr.key]"
                class="input"
                :class="{ 'input--error': errors[`attributes.${attr.key}`] }"
                :type="attr.data_type === 'number' ? 'number' : 'text'"
                :step="attr.data_type === 'number' ? 'any' : undefined"
                :dir="attr.data_type === 'number' ? 'ltr' : undefined"
              />
              <span v-if="errors[`attributes.${attr.key}`]" class="help help--error">{{ errors[`attributes.${attr.key}`] }}</span>
            </div>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card__head">
          <div>
            <h2 class="h4 mb-0">{{ t('admin.variants') }}</h2>
            <p class="help mb-0 mt-4">{{ t('admin.variantsHelp') }}</p>
          </div>
          <button type="button" class="btn btn--outline btn--sm" @click="addVariant">
            <Icon name="plus" :size="18" />
            {{ t('admin.addVariant') }}
          </button>
        </div>
        <div class="card__body stack stack--sm">
          <p v-if="!variants.length" class="text-sm muted mb-0">{{ t('admin.noVariants') }}</p>
          <div v-for="(v, idx) in variants" :key="v._key" class="card">
            <div class="card__body">
              <div class="form-grid">
                <div class="field">
                  <label class="label">{{ t('admin.variantName') }} <span class="text-danger">*</span></label>
                  <input v-model.trim="v.name" class="input" :class="{ 'input--error': errors[`variants.${idx}.name`] }" type="text" />
                  <span v-if="errors[`variants.${idx}.name`]" class="help help--error">{{ errors[`variants.${idx}.name`] }}</span>
                </div>
                <div class="field">
                  <label class="label">{{ t('admin.variantSku') }}</label>
                  <input v-model.trim="v.sku" class="input mono" type="text" dir="ltr" />
                </div>
                <div class="field">
                  <label class="label">{{ t('admin.variantDelta') }}</label>
                  <input v-model.trim="v.price_delta_egp" class="input num" type="number" step="0.01" dir="ltr" />
                  <span v-if="errors[`variants.${idx}.price_delta_egp`]" class="help help--error">{{ errors[`variants.${idx}.price_delta_egp`] }}</span>
                </div>
                <div class="field">
                  <label class="label">{{ t('admin.variantStock') }}</label>
                  <input v-model.trim="v.stock_quantity" class="input num" type="number" min="0" step="1" dir="ltr" />
                </div>
                <div class="row row--between field--full">
                  <label class="check-row">
                    <input v-model="v.is_active" type="checkbox" />
                    <span class="text-sm">{{ t('admin.variantActive') }}</span>
                  </label>
                  <button type="button" class="btn btn--danger btn--sm" @click="removeVariant(idx)">
                    <Icon name="trash" :size="16" />
                    {{ t('common.delete') }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <div class="form-actions">
        <RouterLink class="btn btn--ghost" to="/admin/products">{{ t('common.cancel') }}</RouterLink>
        <button type="submit" class="btn btn--primary btn--lg" :disabled="saving || uploading">
          <Icon name="check" :size="18" />
          {{ saving ? t('common.saving') : (isEdit ? t('admin.saveProduct') : t('admin.createProduct')) }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { apiError, extractErrors } from '@/api'
import { localized, t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import Price from '@/components/Price.vue'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()

const isEdit = computed(() => !!route.params.id)
const loading = ref(true)
const saving = ref(false)
const uploading = ref(false)
const imageBusy = ref(false)
const generalError = ref('')
const uploadError = ref('')
const errors = reactive({})
const categories = ref([])
const brands = ref([])
const platforms = ref([])
const images = ref([])
const variants = ref([])
const attrValues = reactive({})
const pendingFiles = ref([])
let variantKey = 0

const form = reactive({
  name: '', name_en: '', slug: '', description: '', description_en: '',
  why_ar: '', why_en: '', gaming_estimates_json: '[]',
  brand_id: '', main_category_id: '', product_type_id: '', platform: 'shared',
  price_egp: '', build_price_egp: '', compare_at_price_egp: '', price_usd: '',
  sku: '', stock_quantity: '0', low_stock_alert: '3', warranty_months: '',
  status: 'draft', is_active: true, sort_order: '0',
})

const selectedCategory = computed(() => categories.value.find((c) => String(c.id) === String(form.main_category_id)) || null)
const isPlatformCategory = computed(() => ['processors','motherboards'].includes(selectedCategory.value?.slug))
const typeOptions = computed(() => selectedCategory.value?.product_types || [])

function clearErrors() {
  for (const k of Object.keys(errors)) delete errors[k]
  generalError.value = ''
}

function addVariant() {
  variants.value.push({
    _key: ++variantKey, id: null, name: '', sku: '', price_delta_egp: '0', stock_quantity: '0', is_active: true,
  })
}
function removeVariant(idx) {
  variants.value.splice(idx, 1)
}

function onCategoryChange() {
  if (form.product_type_id && !typeOptions.value.some((tp) => String(tp.id) === String(form.product_type_id))) {
    form.product_type_id = ''
  }
  // Keep platform consistent with category type.
  const slug = selectedCategory.value?.slug
  const platformCat = ['processors', 'motherboards'].includes(slug)
  if (platformCat) {
    if (!form.platform || form.platform === 'shared') form.platform = ''
  } else {
    form.platform = 'shared'
  }
}

function fillForm(data) {
  Object.assign(form, {
    name: data.name || '',
    name_en: data.name_en || '',
    slug: data.slug || '',
    description: data.description || '',
    description_en: data.description_en || '',
    why_ar: data.why_ar || '',
    why_en: data.why_en || '',
    gaming_estimates_json: JSON.stringify(data.gaming_estimates || [], null, 2),
    brand_id: data.brand_id ? String(data.brand_id) : (data.brand?.id ? String(data.brand.id) : ''),
    main_category_id: data.main_category_id ? String(data.main_category_id) : (data.category?.id ? String(data.category.id) : ''),
    product_type_id: data.product_type_id ? String(data.product_type_id) : '',
    platform: data.platform || 'shared',
    price_egp: data.price_egp != null ? String(Number(data.price_egp)) : '',
    build_price_egp: data.build_price_egp != null ? String(Number(data.build_price_egp)) : '',
    compare_at_price_egp: data.compare_at_price_egp != null ? String(Number(data.compare_at_price_egp)) : '',
    price_usd: data.price_usd != null ? String(Number(data.price_usd)) : '',
    sku: data.sku || '',
    stock_quantity: String(data.stock_quantity ?? 0),
    low_stock_alert: String(data.low_stock_alert ?? 3),
    warranty_months: data.warranty_months != null ? String(data.warranty_months) : '',
    status: data.status || 'draft',
    is_active: data.is_active !== false,
    sort_order: String(data.sort_order ?? 0),
  })
  images.value = data.images || []
  variants.value = (data.variants || []).map((v) => ({
    _key: ++variantKey, id: v.id, name: v.name || '', sku: v.sku || '',
    price_delta_egp: String(Number(v.price_delta_egp ?? 0)),
    stock_quantity: String(v.stock_quantity ?? 0),
    is_active: v.is_active !== false,
  }))
  for (const k of Object.keys(attrValues)) delete attrValues[k]
  const map = data.attribute_map || {}
  for (const [k, v] of Object.entries(map)) {
    attrValues[k] = v === null || v === undefined ? '' : String(v)
  }
}

function payload() {
  let gamingEstimates = []
  try {
    gamingEstimates = JSON.parse(form.gaming_estimates_json || '[]')
    if (!Array.isArray(gamingEstimates)) throw new Error('Expected an array')
  } catch {
    errors.gaming_estimates = t('admin.invalidGamingEstimates')
    return null
  }
  const attrs = {}
  for (const attr of selectedCategory.value?.attributes || []) {
    const val = attrValues[attr.key]
    if (val !== undefined && val !== null && String(val) !== '') attrs[attr.key] = String(val)
  }
  return {
    name: form.name,
    name_en: form.name_en || null,
    slug: form.slug || null,
    description: form.description || null,
    description_en: form.description_en || null,
    why_ar: form.why_ar || null,
    why_en: form.why_en || null,
    gaming_estimates: gamingEstimates,
    brand_id: form.brand_id ? Number(form.brand_id) : null,
    main_category_id: form.main_category_id ? Number(form.main_category_id) : null,
    product_type_id: form.product_type_id ? Number(form.product_type_id) : null,
    platform: isPlatformCategory.value ? (form.platform || null) : 'shared',
    price_egp: form.price_egp,
    build_price_egp: form.build_price_egp === '' ? null : form.build_price_egp,
    compare_at_price_egp: form.compare_at_price_egp === '' ? null : form.compare_at_price_egp,
    price_usd: form.price_usd === '' ? null : form.price_usd,
    sku: form.sku || null,
    stock_quantity: Number(form.stock_quantity || 0),
    low_stock_alert: Number(form.low_stock_alert || 0),
    warranty_months: form.warranty_months === '' ? null : Number(form.warranty_months),
    status: form.status,
    is_active: !!form.is_active,
    sort_order: Number(form.sort_order || 0),
    attributes: attrs,
    variants: variants.value.map((v) => ({
      id: v.id || undefined,
      name: v.name,
      sku: v.sku || null,
      price_delta_egp: v.price_delta_egp === '' ? '0' : v.price_delta_egp,
      stock_quantity: Number(v.stock_quantity || 0),
      is_active: !!v.is_active,
    })),
  }
}

async function uploadFiles(files, productId) {
  if (!files.length) return
  uploading.value = true
  uploadError.value = ''
  try {
    const fd = new FormData()
    for (const file of files) fd.append('images[]', file)
    const { data } = await api.post(`/api/admin/products/${productId}/images`, fd)
    images.value = data.images || []
    toastOk(t('admin.uploadDone'))
  } catch (e) {
    uploadError.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    uploading.value = false
  }
}

function onFilesSelected(event) {
  const files = Array.from(event.target.files || [])
  event.target.value = ''
  if (!files.length) return
  if (isEdit.value) {
    uploadFiles(files, Number(route.params.id))
  } else {
    for (const file of files) {
      pendingFiles.value.push({ file, url: URL.createObjectURL(file) })
    }
  }
}
function removePending(idx) {
  const [removed] = pendingFiles.value.splice(idx, 1)
  if (removed?.url) URL.revokeObjectURL(removed.url)
}

async function refreshDetail() {
  const { data } = await api.get(`/api/admin/products/${route.params.id}`)
  const hadImages = images.value
  fillForm(data)
  return hadImages
}

async function moveImage(idx, dir) {
  const target = idx + dir
  if (target < 0 || target >= images.value.length || imageBusy.value) return
  const list = [...images.value]
  ;[list[idx], list[target]] = [list[target], list[idx]]
  images.value = list
  imageBusy.value = true
  try {
    await api.put(`/api/admin/products/${route.params.id}/images/reorder`, {
      images: list.map((img, i) => ({ id: img.id, sort_order: i + 1 })),
    })
    await refreshDetail()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
    await refreshDetail().catch(() => {})
  } finally {
    imageBusy.value = false
  }
}

async function deleteImage(img) {
  const ok = await confirmDialog({
    title: t('admin.deleteImage'),
    message: t('admin.deleteImageConfirm'),
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  imageBusy.value = true
  try {
    await api.delete(`/api/admin/products/${route.params.id}/images/${img.id}`)
    await refreshDetail()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    imageBusy.value = false
  }
}

async function save() {
  if (saving.value || uploading.value) return
  clearErrors()
  saving.value = true
  try {
    const body = payload()
    if (!body) return
    let productId = isEdit.value ? Number(route.params.id) : null
    let created = false
    if (isEdit.value) {
      await api.put(`/api/admin/products/${productId}`, body)
    } else {
      const { data } = await api.post('/api/admin/products', body)
      productId = data.id
      created = true
    }
    if (pendingFiles.value.length) {
      const files = pendingFiles.value.map((p) => p.file)
      pendingFiles.value.forEach((p) => URL.revokeObjectURL(p.url))
      pendingFiles.value = []
      await uploadFiles(files, productId)
    }
    if (pendingFiles.value.length === 0 && uploadError.value === '') {
      toastOk(created ? t('admin.productCreated') : t('admin.productSaved'))
      if (created) router.replace(`/admin/products/${productId}/edit`)
      else await refreshDetail()
    }
  } catch (e) {
    const map = extractErrors(e)
    Object.assign(errors, map)
    generalError.value = apiError(e, t('admin.errorGeneric'))
    window.scrollTo({ top: 0, behavior: 'smooth' })
  } finally {
    saving.value = false
  }
}

async function loadPlatforms() {
  try {
    const { data } = await api.get('/api/admin/platforms', { params: { active_only: 1 } })
    platforms.value = Array.isArray(data?.data) ? data.data : (Array.isArray(data?.items) ? data.items : [])
  } catch (_) {
    platforms.value = [
      { slug: 'amd', name: 'AMD (Ryzen)', name_en: 'AMD (Ryzen)' },
      { slug: 'intel', name: 'Intel', name_en: 'Intel' },
    ]
  }
}

async function init() {
  loading.value = true
  try {
    const [catsRes, brandsRes] = await Promise.all([
      api.get('/api/admin/categories'),
      api.get('/api/admin/brands'),
      loadPlatforms(),
    ])
    categories.value = Array.isArray(catsRes.data) ? catsRes.data : []
    brands.value = Array.isArray(brandsRes.data) ? brandsRes.data : []
    if (isEdit.value) {
      const { data } = await api.get(`/api/admin/products/${route.params.id}`)
      fillForm(data)
      if (data.main_category_id) onCategoryChange()
    }
  } catch (e) {
    generalError.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}

onMounted(init)
onBeforeUnmount(() => {
  pendingFiles.value.forEach((p) => URL.revokeObjectURL(p.url))
})
</script>
