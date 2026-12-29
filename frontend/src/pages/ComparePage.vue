<template>
  <div class="container section stack stack--lg">
    <div class="page-head"><div><h1>{{ t('compare.title') }}</h1><p>{{ t('compare.subtitle') }}</p></div></div>
    <div v-if="loading" class="skeleton" style="block-size: 320px" aria-hidden="true"></div>
    <div v-else-if="error" class="alert alert--error" role="alert">{{ error }} <button type="button" class="link" @click="load">{{ t('common.retry') }}</button></div>
    <EmptyState v-else-if="!products.length" icon="search" :title="t('compare.emptyTitle')" :text="t('compare.emptyText')"><RouterLink class="btn btn--primary" to="/products">{{ t('nav.products') }}</RouterLink></EmptyState>
    <template v-else>
      <button type="button" class="btn btn--outline btn--sm" @click="showIdentical = !showIdentical">{{ showIdentical ? t('compare.hideSame') : t('compare.showSame') }}</button>
      <div class="compare-scroll" tabindex="0" :aria-label="t('compare.tableLabel')">
        <table class="compare-table">
          <thead><tr><th scope="col">{{ t('compare.attribute') }}</th><th v-for="product in products" :key="product.id" scope="col"><RouterLink :to="`/product/${product.slug}`">{{ localized(product, 'name') }}</RouterLink><span class="compare-table__price"><Price :value="product.price_egp" size="sm" /></span><span class="compare-table__facts">{{ t('compare.buildPrice') }} <Price :value="product.build_price_egp || product.price_egp" size="sm" /></span><span class="compare-table__facts">{{ t('compare.warranty') }} {{ product.warranty_months || '—' }} {{ t('common.months') }}</span><span class="compare-table__facts">{{ product.in_stock ? t('product.inStock') : t('product.outOfStock') }}</span><button type="button" class="btn btn--primary btn--sm" :disabled="!product.in_stock" @click="add(product)">{{ t('product.addToCart') }}</button></th></tr></thead>
          <tbody><tr v-for="row in rows" v-show="showIdentical || !row.same" :key="row.key" :class="{ 'compare-table__same': row.same, 'compare-table__different': !row.same }"><th scope="row">{{ row.label }}</th><td v-for="product in products" :key="product.id">{{ row.values[product.id] ?? '—' }}</td></tr></tbody>
        </table>
      </div>
    </template>
  </div>
</template>
<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import api, { apiError } from '@/api'
import { locale, localized, t } from '@/i18n'
import { addProductToCart } from '@/stores/cart'
import { toastOk, toastError } from '@/stores/ui'
import Price from '@/components/Price.vue'
import EmptyState from '@/components/EmptyState.vue'

const route = useRoute()
const products = ref([])
const loading = ref(true)
const error = ref('')
const showIdentical = ref(false)
const rows = computed(() => {
  const keys = new Map()
  for (const product of products.value) for (const attribute of product.attributes || []) if (!keys.has(attribute.key)) keys.set(attribute.key, attribute)
  return [...keys.values()].map((attribute) => {
    const values = {}
    for (const product of products.value) values[product.id] = product.attributes?.find((item) => item.key === attribute.key)?.display || '—'
    const normalized = Object.values(values).map((value) => String(value).trim().toLowerCase())
    return { key: attribute.key, label: locale.value === 'en' ? (attribute.label_en || attribute.label_ar) : (attribute.label_ar || attribute.label_en), values, same: new Set(normalized).size === 1 }
  })
})
async function load() {
  loading.value = true; error.value = ''
  try {
    const ids = String(route.query.ids || '').split(',').map(Number).filter((id) => id > 0).slice(0, 4)
    if (ids.length < 2) { products.value = []; return }
    const { data } = await api.get('/api/products/compare', { params: { ids } })
    products.value = data.products || []
  } catch (e) { products.value = []; error.value = apiError(e, t('errors.generic')) }
  finally { loading.value = false }
}
async function add(product) {
  try { await addProductToCart(product.id); toastOk(t('cart.added', { name: localized(product, 'name') })) }
  catch (e) { toastError(apiError(e, t('errors.generic'))) }
}
onMounted(load)
watch(() => route.query.ids, load)
</script>
