<template>
  <article class="p-card" :class="{ 'p-card--out': !product.in_stock }">
    <RouterLink class="p-card__media" :to="`/product/${product.slug}`" :aria-label="name">
      <img
        :src="assetUrl(product.image_thumb || product.image) || placeholder"
        :alt="name"
        width="400"
        height="300"
        loading="lazy"
      />
      <div class="p-card__badges">
        <span v-if="!product.in_stock" class="badge badge--out">{{ t('product.outOfStock') }}</span>
        <span v-else class="badge badge--ok badge--dot">{{ t('product.inStock') }}</span>
        <span v-if="percent" class="badge badge--sale">{{ t('product.discount', { percent }) }}</span>
        <span v-else-if="product.can_build && product.in_stock" class="badge badge--accent">{{ t('product.buildable') }}</span>
      </div>
    </RouterLink>
    <div class="p-card__body">
      <div class="row" style="gap:6px; align-items:center; flex-wrap:wrap">
        <span v-if="product.brand" class="p-card__brand lat">{{ product.brand.name }}</span>
        <span v-if="product.platform && product.platform !== 'shared'" class="badge" style="font-size:10px">{{ product.platform === 'amd' ? 'Ryzen' : 'Intel' }}</span>
      </div>
      <h3 class="p-card__title">
        <RouterLink :to="`/product/${product.slug}`">{{ name }}</RouterLink>
      </h3>
      <span class="p-card__spec">{{ specLine }}</span>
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
import { toastError, toastOk } from '@/stores/ui'
import { apiError } from '@/api'
import Price from './Price.vue'
import Icon from './Icon.vue'

const props = defineProps({
  product: { type: Object, required: true },
})

const placeholder = '/favicon.svg'
const adding = ref(false)
const added = ref(false)

const name = computed(() => localized(props.product, 'name'))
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
