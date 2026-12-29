<template>
  <div>
    <div class="container">
      <nav class="breadcrumb" :aria-label="t('nav.menu')">
        <RouterLink to="/">{{ t('nav.home') }}</RouterLink>
        <span class="breadcrumb__sep">/</span>
        <RouterLink to="/products">{{ t('nav.products') }}</RouterLink>
        <template v-if="product?.category">
          <span class="breadcrumb__sep">/</span>
          <RouterLink :to="`/category/${product.category.slug}`">{{ localized(product.category, 'name') }}</RouterLink>
        </template>
        <template v-if="product">
          <span class="breadcrumb__sep">/</span>
          <span>{{ name }}</span>
        </template>
      </nav>
    </div>

    <div v-if="loading" class="container section section--tight">
      <div class="pdp">
        <div class="skeleton" style="aspect-ratio: 1 / 1; border-radius: var(--r-lg)"></div>
        <div class="stack">
          <div class="skeleton" style="block-size: 16px; inline-size: 30%"></div>
          <div class="skeleton" style="block-size: 34px; inline-size: 90%"></div>
          <div class="skeleton" style="block-size: 30px; inline-size: 45%"></div>
          <div class="skeleton" style="block-size: 52px"></div>
          <div class="skeleton" style="block-size: 52px"></div>
        </div>
      </div>
    </div>

    <EmptyState
      v-else-if="!product"
      class="container section"
      icon="box"
      :title="t('order.notFoundTitle')"
      :text="t('errors.notFound')"
    >
      <RouterLink class="btn btn--primary" to="/products">{{ t('nav.products') }}</RouterLink>
    </EmptyState>

    <div v-else class="container section section--tight">
      <div class="pdp">
        <div>
          <div class="gallery__main">
            <img v-if="images.length" :src="activeImage" :alt="name" width="1200" height="900" />
            <Icon v-else name="box" :size="72" />
          </div>
          <div v-if="images.length > 1" class="gallery__thumbs">
            <button
              v-for="(img, i) in images"
              :key="img.id || i"
              type="button"
              class="gallery__thumb"
              :class="{ 'gallery__thumb--active': i === imageIndex }"
              :aria-label="`${t('common.image')} ${i + 1}`"
              @click="imageIndex = i"
            >
              <img :src="assetUrl(img.thumb || img.path)" alt="" width="88" height="88" loading="lazy" />
            </button>
          </div>
        </div>

        <div class="buybox">
          <RouterLink v-if="product.brand" class="text-sm muted" :to="`/brand/${product.brand.slug}`">{{ product.brand.name }}</RouterLink>
          <h1 class="buybox__title">{{ name }}</h1>

          <div class="row">
            <span v-if="!product.in_stock" class="text-sm text-danger">{{ t('product.outOfStock') }}</span>
            <span v-else-if="totalStock <= Number(settings.low_stock_threshold ?? 5)" class="text-sm text-warn">{{ t('product.lowStock', { count: totalStock }) }}</span>
            <span v-else class="text-sm text-ok">{{ t('product.inStock') }}</span>
            <span v-if="percent" class="text-sm text-warn">{{ t('product.discount', { percent }) }}</span>
            <span v-else-if="product.can_build" class="text-sm text-accent">{{ t('product.buildable') }}</span>
          </div>

          <div class="buybox__price">
            <div class="price-row">
              <Price :value="displayPrice" size="lg" />
              <Price v-if="hasCompare" :value="product.compare_at_price_egp" old />
            </div>
            <div v-if="hasBuildPrice" class="text-sm muted">
              {{ t('product.buildPrice') }}:
              <Price :value="product.build_price_egp" size="sm" />
            </div>
          </div>

          <div class="compat" :class="compatClass" role="status">
            <Icon :name="compatIcon" :size="20" />
            <div class="compat__body">
              <strong>{{ compatTitle }}</strong>
              <span v-if="compatIssues.length" class="text-sm">
                <span v-for="(issue, idx) in compatIssues.slice(0, 2)" :key="idx">
                  {{ localized(issue, 'message') }}<template v-if="idx < Math.min(compatIssues.length, 2) - 1"> — </template>
                </span>
              </span>
              <span v-else class="text-sm">{{ compatText }}</span>
              <RouterLink v-if="product.can_build" class="link text-xs" to="/build">{{ t('product.viewBuild') }}</RouterLink>
            </div>
          </div>

          <div v-if="variants.length" class="field">
            <span class="label">{{ t('product.selectVariant') }}</span>
            <div class="choose-grid">
              <button
                v-for="v in variants"
                :key="v.id"
                type="button"
                class="chip"
                :aria-pressed="variantId === v.id"
                :disabled="!v.is_active || v.stock_quantity <= 0"
                @click="variantId = v.id"
              >
                {{ v.name }}
                <span v-if="Number(v.price_delta_egp) > 0" class="text-xs muted">+{{ formatMoney(v.price_delta_egp) }}</span>
              </button>
            </div>
          </div>

          <div class="row">
            <span class="text-sm muted">{{ t('product.quantity') }}</span>
            <QtyStepper v-model="quantity" :min="1" :max="Math.max(1, totalStock)" />
            <span class="text-xs muted">{{ t('product.stockCount', { count: totalStock }) }}</span>
          </div>

          <div class="buybox__actions">
            <button type="button" class="btn btn--primary btn--lg" :disabled="!canAdd || adding" @click="addToCart">
              <Icon name="cart" :size="18" />
              {{ adding ? t('product.adding') : t('product.addToCart') }}
            </button>
            <button v-if="product.can_build" type="button" class="btn btn--outline btn--lg" @click="addToBuild">
              <Icon name="wrench" :size="18" />
              {{ t('product.addToBuild') }}
            </button>
            <button type="button" class="btn btn--outline btn--lg" :aria-pressed="compared" @click="compareProduct">{{ compared ? t('compare.remove') : t('compare.add') }}</button>
          </div>

          <form v-if="!product.in_stock" class="card" @submit.prevent="requestRestock">
            <div class="card__body stack stack--sm">
              <label class="label" for="restock-contact">{{ t('product.backInStock') }}</label>
              <div class="row"><input id="restock-contact" v-model.trim="restockContact" class="input" :placeholder="t('product.backInStockContact')" autocomplete="on" required /><button type="submit" class="btn btn--outline" :disabled="restockBusy || restockSent">{{ restockBusy ? t('common.saving') : t(restockSent ? 'product.backInStockSent' : 'product.backInStockSubmit') }}</button></div>
              <div v-if="restockError" class="help help--error" role="alert">{{ restockError }}</div>
            </div>
          </form>

          <div class="card">
            <div class="card__body stack stack--sm">
              <div class="row row--top">
                <Icon name="truck" :size="20" />
                <div>
                  <strong class="text-sm">{{ t('product.deliveryTitle') }}</strong>
                  <p class="text-xs muted mb-0">{{ t('product.deliveryText') }}</p>
                </div>
              </div>
              <div class="row row--top">
                <Icon name="shield" :size="20" />
                <div>
                  <strong class="text-sm">{{ product.warranty_months ? t('product.warrantyMonths', { months: product.warranty_months }) : t('product.warrantyTitle') }}</strong>
                  <p class="text-xs muted mb-0">{{ t('product.warrantyText') }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <section v-if="localized(product, 'why')" class="section section--tight">
        <div class="section-head"><h2>{{ t('product.whyChoose') }}</h2></div>
        <div class="prose"><p v-for="(para, idx) in localized(product, 'why').split(/\n+/).filter(Boolean)" :key="idx">{{ para }}</p></div>
      </section>

      <section class="section section--tight">
        <div class="section-head"><h2>{{ t('product.specs') }}</h2></div>
        <div class="card">
          <div class="card__body">
            <table class="specs">
              <tbody>
                <tr v-if="product.sku">
                  <th>{{ t('product.sku') }}</th>
                  <td class="mono">{{ product.sku }}</td>
                </tr>
                <tr v-if="product.brand">
                  <th>{{ t('product.brand') }}</th>
                  <td>{{ product.brand.name }}</td>
                </tr>
                <tr v-if="product.category">
                  <th>{{ t('product.category') }}</th>
                  <td>{{ localized(product.category, 'name') }}</td>
                </tr>
                <tr v-if="product.warranty_months">
                  <th>{{ t('common.warranty') }}</th>
                  <td>{{ t('product.warrantyMonths', { months: product.warranty_months }) }}</td>
                </tr>
                <tr v-for="attr in product.attributes" :key="attr.key">
                  <th>{{ localized(attr, 'label') }}</th>
                  <td>
                    {{ attr.display }}
                    <span v-if="attr.unit && !String(attr.display || '').includes(attr.unit)" class="muted"> {{ attr.unit }}</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <section v-if="description" class="section section--tight">
        <div class="section-head"><h2>{{ t('product.description') }}</h2></div>
        <div class="prose">
          <p v-for="(para, idx) in descriptionParagraphs" :key="idx">{{ para }}</p>
        </div>
      </section>

      <section v-if="product.gaming_estimates?.length" class="section section--tight">
        <div class="section-head"><h2>{{ t('product.performanceEstimates') }}</h2></div>
        <div class="card"><div class="card__body table-wrap">
          <table class="table table--dense"><thead><tr><th>{{ t('product.game') }}</th><th>1080p</th><th>1440p</th><th>1440p High</th></tr></thead>
            <tbody><tr v-for="(estimate, idx) in product.gaming_estimates" :key="idx"><td>{{ locale === 'en' && estimate.game_en ? estimate.game_en : estimate.game_ar }}</td><td>{{ estimate.fps_1080p || '—' }}</td><td>{{ estimate.fps_1440p || '—' }}</td><td>{{ estimate.fps_1440p_high || '—' }}</td></tr></tbody>
          </table>
        </div><p class="help mb-0 px-4 pb-4">{{ t('product.estimateDisclaimer') }}</p></div>
      </section>

      <section v-if="recentProducts.length" class="section section--tight">
        <div class="section-head"><div><h2>{{ t('product.recentlyViewed') }}</h2></div></div>
        <div class="grid grid--products"><ProductCard v-for="item in recentProducts" :key="item.id" :product="item" /></div>
      </section>

      <section v-if="product.complementary?.length" class="section section--tight">
        <div class="section-head">
          <div>
            <h2>{{ t('product.complementaryTitle') }}</h2>
            <p>{{ t('product.complementarySub') }}</p>
          </div>
        </div>
        <div class="grid grid--products">
          <ProductCard v-for="rel in product.complementary" :key="rel.id" :product="rel" />
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { apiError } from '@/api'
import { localized, t, locale } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { formatMoney, discountPercent } from '@/utils/format'
import { addProductToCart } from '@/stores/cart'
import { setSlot, evaluateProduct, selection, buildPlatform, setPlatform } from '@/stores/build'
import { confirmDialog, toastOk, toastError, toastInfo } from '@/stores/ui'
import { settings } from '@/stores/settings'
import { isCompared, toggleCompare } from '@/stores/compare'
import Price from '@/components/Price.vue'
import QtyStepper from '@/components/QtyStepper.vue'
import Icon from '@/components/Icon.vue'
import ProductCard from '@/components/ProductCard.vue'
import EmptyState from '@/components/EmptyState.vue'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const product = ref(null)
const imageIndex = ref(0)
const variantId = ref(null)
const quantity = ref(1)
const adding = ref(false)
const compat = ref({ state: 'na', hard: [], soft: [] })
const recentProducts = ref([])
const restockContact = ref('')
const restockBusy = ref(false)
const restockSent = ref(false)
const restockError = ref('')

const name = computed(() => localized(product.value, 'name'))
const images = computed(() => {
  const list = product.value?.images || []
  if (list.length) return list
  if (product.value?.image) return [{ path: product.value.image, thumb: product.value.image_thumb }]
  return []
})
const activeImage = computed(() => assetUrl(images.value[imageIndex.value]?.path || images.value[0]?.path))
const description = computed(() => {
  if (!product.value) return ''
  if (locale.value === 'en') {
    return product.value.description_en || product.value.description || ''
  }
  return product.value.description || product.value.description_en || ''
})
const descriptionParagraphs = computed(() => description.value.split(/\n+/).map((s) => s.trim()).filter(Boolean))
const variants = computed(() => (product.value?.variants || []).filter((v) => v.is_active || v.id === variantId.value))
const selectedVariant = computed(() => variants.value.find((v) => v.id === variantId.value) || null)
const displayPrice = computed(() => {
  const base = Number(product.value?.price_egp || 0)
  const delta = Number(selectedVariant.value?.price_delta_egp || 0)
  return (Math.round(base * 100) + Math.round(delta * 100)) / 100
})
const totalStock = computed(() => {
  if (selectedVariant.value) return Number(selectedVariant.value.stock_quantity || 0)
  return Number(product.value?.stock_quantity || 0)
})
const percent = computed(() => (product.value?.compare_at_price_egp ? discountPercent(displayPrice.value, product.value.compare_at_price_egp) : 0))
const hasCompare = computed(() => percent.value > 0)
const compared = computed(() => product.value ? isCompared(product.value.id) : false)
const hasBuildPrice = computed(() => product.value?.can_build && product.value?.build_price_egp && Number(product.value.build_price_egp) !== Number(product.value.price_egp))
const canAdd = computed(() => !!product.value?.in_stock && totalStock.value > 0)

const compatState = computed(() => {
  if (!product.value?.can_build) return 'na'
  return compat.value.state || 'na'
})
const compatClass = computed(() => (compatState.value === 'warn' ? 'compat--warn' : compatState.value === 'bad' ? 'compat--bad' : ''))
const compatIcon = computed(() => {
  if (compatState.value === 'warn' || compatState.value === 'bad') return 'warning'
  if (compatState.value === 'na') return 'info'
  return 'check'
})
const compatIssues = computed(() => [...(compat.value.hard || []), ...(compat.value.soft || [])])
const compatTitle = computed(() => {
  if (compatState.value === 'bad') return t('product.compatBad')
  if (compatState.value === 'warn') return t('product.compatWarn')
  if (compatState.value === 'ok') return t('product.compatOk')
  return t('product.compatNa')
})
const compatText = computed(() => (compatState.value === 'na' ? t('product.compatNaText') : t('product.compatOkText')))

async function runCompat() {
  if (!product.value) return
  compat.value = await evaluateProduct(product.value)
}

async function load() {
  loading.value = true
  product.value = null
  restockSent.value = false; restockContact.value = ''; restockError.value = ''
  imageIndex.value = 0
  variantId.value = null
  quantity.value = 1
  try {
    const { data } = await api.get(`/api/products/${route.params.slug}`)
    product.value = data
    updateRecentlyViewed(data)
    const firstActive = (data.variants || []).find((v) => v.is_active && v.stock_quantity > 0)
    if ((data.variants || []).length) variantId.value = firstActive?.id ?? null
    if (data.id) runCompat()
  } catch (e) {
    product.value = null
  } finally {
    loading.value = false
  }
}

function updateRecentlyViewed(current) {
  try {
    const saved = JSON.parse(localStorage.getItem('tt_recent_products') || '[]')
    const previous = Array.isArray(saved) ? saved : []
    const usable = previous.filter((item) => item && Number(item.id) !== Number(current.id) && item.in_stock)
    recentProducts.value = usable.slice(0, 6)
    const snapshot = { id: current.id, slug: current.slug, name: current.name, name_en: current.name_en, price_egp: current.price_egp, build_price_egp: current.build_price_egp, compare_at_price_egp: current.compare_at_price_egp, stock_quantity: current.stock_quantity, in_stock: current.in_stock, can_build: current.can_build, build_slot: current.build_slot, image: current.image, image_thumb: current.image_thumb, category: current.category, brand: current.brand }
    localStorage.setItem('tt_recent_products', JSON.stringify([snapshot, ...usable].slice(0, 6)))
  } catch (e) { recentProducts.value = [] }
}

async function addToCart() {
  if (!canAdd.value || adding.value) return
  adding.value = true
  try {
    await addProductToCart(product.value.id, quantity.value, variantId.value)
    toastOk(t('cart.added', { name: name.value }))
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
  } finally {
    adding.value = false
  }
}

async function requestRestock() {
  if (!product.value || restockBusy.value || !restockContact.value) return
  restockBusy.value = true; restockError.value = ''
  try {
    await api.post('/api/products/back-in-stock', { product_id: product.value.id, contact: restockContact.value })
    restockSent.value = true; toastOk(t('product.backInStockSent'))
  } catch (e) { restockError.value = e?.response?.data?.code === 'invalid_contact' ? t('product.backInStockInvalid') : apiError(e, t('errors.generic')) }
  finally { restockBusy.value = false }
}

async function addToBuild() {
  const p = product.value
  if (!p?.can_build) return
  const slot = p.build_slot
  const locked = ['cpu', 'motherboard'].includes(slot)
  const partPlatform = p.platform || 'shared'

  if (locked && (partPlatform === 'amd' || partPlatform === 'intel')) {
    const current = buildPlatform.value
    if (current && current !== partPlatform) {
      const currentName = current === 'amd' ? 'Ryzen (AMD)' : 'Intel'
      const partName = partPlatform === 'amd' ? 'Ryzen (AMD)' : 'Intel'
      const ok = await confirmDialog({
        title: 'منصة مختلفة',
        message: `التجميعة اللي بتعملها ${currentName}. تحب نبدأ تجميعة ${partName} ونضيف القطعة دي؟`,
        confirmLabel: `ابدأ تجميعة ${partName}`,
        cancelLabel: t('common.cancel'),
        danger: true,
      })
      if (!ok) return
      setPlatform(partPlatform, { force: true })
    } else if (!current) {
      setPlatform(partPlatform, { force: true })
    }
  } else if (locked && !buildPlatform.value) {
    // legacy product without platform set - let builder/server decide
  }

  await setSlot(slot, p, 1)
  router.push('/build')
}

function compareProduct() {
  if (!product.value) return
  const result = toggleCompare(product.value)
  if (!result.ok) toastError(t(result.reason === 'category' ? 'compare.sameCategory' : 'compare.limit'))
  else toastInfo(t(result.removed ? 'compare.removed' : 'compare.added'))
}

watch(() => route.params.slug, (slug, old) => {
  if (slug && slug !== old) load()
})
watch(selection, () => { if (product.value?.can_build) runCompat() }, { deep: true })

onMounted(load)
</script>
