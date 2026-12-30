<template>
  <div class="container section stack stack--lg">
    <div class="page-head">
      <div>
        <h1>{{ t('compare.title') }}</h1>
        <p>{{ t('compare.subtitle') }}</p>
      </div>
      <div v-if="compareCount > 0" class="page-head__actions">
        <button type="button" class="btn btn--ghost btn--sm" @click="clearAll">{{ t('compare.clear') }}</button>
      </div>
    </div>
    <div v-if="loading" class="skeleton" style="block-size: 320px" aria-hidden="true"></div>
    <div v-else-if="error" class="alert alert--error" role="alert">
      {{ error }}
      <button type="button" class="link" @click="load">{{ t('common.retry') }}</button>
    </div>
    <EmptyState v-else-if="!products.length" icon="search" :title="t('compare.emptyTitle')" :text="t('compare.emptyText')">
      <RouterLink class="btn btn--primary" to="/products">{{ t('nav.products') }}</RouterLink>
    </EmptyState>
    <template v-else>
      <div class="row row--between row--wrap">
        <button type="button" class="btn btn--outline btn--sm" @click="showIdentical = !showIdentical">
          {{ showIdentical ? t('compare.hideSame') : t('compare.showSame') }}
        </button>
      </div>
      <div class="compare-scroll" tabindex="0" :aria-label="t('compare.tableLabel')">
        <table class="compare-table">
          <thead>
            <tr>
              <th scope="col">{{ t('compare.attribute') }}</th>
              <th v-for="product in products" :key="product.id" scope="col">
                <RouterLink :to="`/product/${product.slug}`">{{ localized(product, 'name') }}</RouterLink>
                <span class="compare-table__price"><Price :value="product.price_egp" size="sm" /></span>
                <span class="compare-table__facts">{{ t('compare.buildPrice') }} <Price :value="product.build_price_egp || product.price_egp" size="sm" /></span>
                <span class="compare-table__facts">{{ t('compare.warranty') }} {{ product.warranty_months || '—' }} {{ t('common.months') }}</span>
                <span class="compare-table__facts">{{ product.in_stock ? t('product.inStock') : t('product.outOfStock') }}</span>
                <div class="row" style="margin-block-start: var(--s-3); gap: var(--s-2); flex-wrap: wrap">
                  <button type="button" class="btn btn--primary btn--sm" :disabled="!product.in_stock" @click="add(product)">
                    {{ t('product.addToCart') }}
                  </button>
                  <button type="button" class="btn btn--ghost btn--sm" @click="removeItem(product)">
                    {{ t('compare.remove') }}
                  </button>
                </div>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in rows"
              v-show="showIdentical || !row.same"
              :key="row.key"
              :class="{ 'compare-table__same': row.same, 'compare-table__different': !row.same }"
            >
              <th scope="row">{{ row.label }}</th>
              <td v-for="product in products" :key="product.id">{{ row.values[product.id] ?? '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </div>
</template>
<script setup>
import { computed, ref, watch } from 'vue'
import api, { apiError } from '@/api'
import { locale, localized, t } from '@/i18n'
import { addProductToCart } from '@/stores/cart'
import { compareIds, compareCount, removeCompare, clearCompare } from '@/stores/compare'
import { toastOk, toastError } from '@/stores/ui'
import Price from '@/components/Price.vue'
import EmptyState from '@/components/EmptyState.vue'

const products = ref([])
const loading = ref(true)
const error = ref('')
const showIdentical = ref(false)
const ids = computed(() => compareIds.value.slice(0, 4))
const rows = computed(() => {
  const keys = new Map()
  for (const product of products.value) {
    for (const attribute of product.attributes || []) {
      if (!keys.has(attribute.key)) keys.set(attribute.key, attribute)
    }
  }
  return [...keys.values()].map((attribute) => {
    const values = {}
    for (const product of products.value) {
      values[product.id] = product.attributes?.find((item) => item.key === attribute.key)?.display || '—'
    }
    const normalized = Object.values(values).map((value) => String(value).trim().toLowerCase())
    return {
      key: attribute.key,
      label: locale.value === 'en' ? (attribute.label_en || attribute.label_ar) : (attribute.label_ar || attribute.label_en),
      values,
      same: products.value.length > 1 && new Set(normalized).size === 1,
    }
  })
})

let seq = 0
async function load() {
  const mySeq = ++seq
  const currentIds = ids.value
  loading.value = true
  error.value = ''
  if (!currentIds.length) {
    products.value = []
    loading.value = false
    return
  }
  try {
    const { data } = await api.get('/api/products/compare', { params: { ids: currentIds } })
    if (mySeq !== seq) return
    products.value = data.products || []
  } catch (e) {
    if (mySeq !== seq) return
    products.value = []
    error.value = apiError(e, t('errors.generic'))
  } finally {
    if (mySeq === seq) loading.value = false
  }
}

async function add(product) {
  try {
    await addProductToCart(product.id)
    toastOk(t('cart.added', { name: localized(product, 'name') }))
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
  }
}

function removeItem(product) {
  removeCompare(product.id)
  toastOk(t('compare.removed'))
}

function clearAll() {
  clearCompare()
  products.value = []
  error.value = ''
  loading.value = false
}

watch(ids, load, { deep: true, immediate: true })
</script>
