<template>
  <article class="p-card" :class="{ 'p-card--out': !product.in_stock }">
    <RouterLink class="p-card__media" :to="`/product/${product.slug}`" :aria-label="name">
      <img
        v-if="image"
        :src="image"
        :alt="name"
        width="400"
        height="300"
        loading="lazy"
      />
      <Icon v-else name="box" :size="56" />
    </RouterLink>
    <div class="p-card__body">
      <div class="row p-card__meta">
        <span v-if="product.brand" class="p-card__brand lat">{{ product.brand.name }}</span>
        <span v-if="product.platform && product.platform !== 'shared'" class="p-card__brand">{{ product.platform === 'amd' ? 'Ryzen' : 'Intel' }}</span>
      </div>
      <h3 class="p-card__title">
        <RouterLink :to="`/product/${product.slug}`">{{ name }}</RouterLink>
      </h3>
      <span class="p-card__spec">{{ specLine }}</span>
      <span class="p-card__status">
        <span v-if="!product.in_stock" class="text-danger">{{ t('product.outOfStock') }}</span>
        <span v-else-if="lowStock" class="text-warn">{{ t('product.lowStock', { count: product.stock_quantity }) }}</span>
        <span v-else class="text-ok">{{ t('product.inStock') }}</span>
        <span v-if="percent" class="text-warn">{{ t('product.discount', { percent }) }}</span>
        <span v-else-if="product.can_build && product.in_stock" class="text-accent">{{ t('product.buildable') }}</span>
      </span>
      <button type="button" class="chip compare-toggle" :aria-pressed="compared" @click="compareProduct">{{ compared ? t('compare.remove') : t('compare.add') }}</button>
    </div>
    <div class="p-card__foot">
      <div class="p-card__prices">
        <div class="price-row">
          <Price :value="product.price_egp" />
          <Price v-if="hasCompare" :value="product.compare_at_price_egp" old />
        </div>
        <span v-if="hasBuildPrice" class="p-card__build-note">
          {{ t('product.buildPriceShort') }}
          <Price :value="product.build_price_egp" size="sm" />
        </span>
      </div>
      <button
        class="p-card__add"
        type="button"
        :disabled="!product.in_stock || adding"
        :aria-label="t('product.addToCart')"
        :title="product.in_stock ? t('product.addToCart') : t('product.outOfStock')"
        @click="addToCart"
      >
        <Icon :name="added ? 'check' : 'plus'" :size="18" />
      </button>
    </div>
  </article>
</template>

<script setup>
import { computed, ref } from 'vue'
import { t, localized } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { discountPercent } from '@/utils/format'
import { addProductToCart } from '@/stores/cart'
import { toastError, toastOk, toastInfo } from '@/stores/ui'
import { settings } from '@/stores/settings'
import { apiError } from '@/api'
import Price from './Price.vue'
import Icon from './Icon.vue'
import { isCompared, toggleCompare } from '@/stores/compare'

const props = defineProps({
  product: { type: Object, required: true },
})

const adding = ref(false)
const added = ref(false)

const name = computed(() => localized(props.product, 'name'))
const image = computed(() => assetUrl(props.product.image_thumb || props.product.image))
const specLine = computed(() => {
  const parts = []
  if (props.product.category) parts.push(localized(props.product.category, 'name'))
  if (props.product.sku) parts.push(props.product.sku)
  return parts.join(' · ')
})
const percent = computed(() => {
  const p = props.product.compare_at_price_egp
  return p ? discountPercent(props.product.price_egp, p) : 0
})
const hasCompare = computed(() => percent.value > 0)
const hasBuildPrice = computed(() => {
  if (!props.product.can_build || !props.product.build_price_egp) return false
  return Number(props.product.build_price_egp) !== Number(props.product.price_egp)
})
const lowStock = computed(() => Number(props.product.stock_quantity || 0) <= Number(settings.low_stock_threshold ?? 5))
const compared = computed(() => isCompared(props.product.id))

function compareProduct() {
  const result = toggleCompare(props.product)
  if (!result.ok) toastError(t(result.reason === 'category' ? 'compare.sameCategory' : 'compare.limit'))
  else if (result.removed) toastInfo(t('compare.removed'))
  else toastInfo(t('compare.added'))
}

async function addToCart() {
  if (adding.value || !props.product.in_stock) return
  adding.value = true
  try {
    await addProductToCart(props.product.id, 1)
    added.value = true
    toastOk(t('cart.added', { name: name.value }))
    setTimeout(() => { added.value = false }, 1500)
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
  } finally {
    adding.value = false
  }
}
</script>
