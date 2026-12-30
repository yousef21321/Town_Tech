<template>
  <div>
    <div class="page-banner">
      <div class="container">
        <nav class="breadcrumb" :aria-label="t('nav.menu')">
          <RouterLink to="/">{{ t('nav.home') }}</RouterLink>
          <span class="breadcrumb__sep">/</span>
          <RouterLink to="/products">{{ t('nav.products') }}</RouterLink>
          <template v-if="mode === 'category' && meta">
            <span class="breadcrumb__sep">/</span>
            <span>{{ localized(meta, 'name') }}</span>
          </template>
          <template v-else-if="mode === 'brand' && meta">
            <span class="breadcrumb__sep">/</span>
            <span>{{ meta.name }}</span>
          </template>
        </nav>
        <div class="row row--between row--top">
          <div>
            <h1>{{ heading }}</h1>
            <img v-if="mode === 'brand' && (meta?.logo_url || meta?.image)" class="catalogue-brand-logo" :src="assetUrl(meta.logo_url || meta.image)" :alt="meta.name" width="120" height="72" />
            <p v-if="subheading" class="muted mb-0 mt-4">{{ subheading }}</p>
          </div>
          <span v-if="!loading" class="text-sm muted">{{ t('product.resultsCount', { count: total }) }}</span>
        </div>
      </div>
    </div>

    <div class="container section section--tight">
      <section v-if="mode === 'category' && localized(meta || {}, 'intro')" class="card category-intro">
        <div class="card__body prose"><p class="mb-0">{{ localized(meta, 'intro') }}</p></div>
      </section>
      <div class="catalogue">
        <aside>
          <div class="filters card">
            <div class="card__body stack stack--sm">
              <div class="filters__head">
                <strong>{{ t('common.filters') }}</strong>
                <button v-if="hasFilters" type="button" class="link text-xs" @click="resetFilters">{{ t('common.reset') }}</button>
              </div>
              <button type="button" class="btn btn--outline btn--sm filters-toggle" :aria-expanded="filtersOpen" @click="filtersOpen = !filtersOpen">
                <Icon name="filter" :size="18" />
                {{ t('product.filtersOpen') }}
              </button>
              <div class="filters__body" :class="{ 'filters__body--open': filtersOpen }">
                <div v-if="mode !== 'category'" class="filters__group">
                  <div class="filters__title">{{ t('common.category') }}</div>
                  <div class="filters__list">
                    <RouterLink class="chip" :class="{ 'chip--active': !$route.params.slug }" to="/products">{{ t('common.all') }}</RouterLink>
                    <RouterLink
                      v-for="cat in categories"
                      :key="cat.id"
                      class="chip"
                      :to="`/category/${cat.slug}`"
                    >
                      {{ localized(cat, 'name') }}
                    </RouterLink>
                  </div>
                </div>

                <div v-if="brandOptions.length" class="filters__group">
                  <div class="filters__title">{{ t('common.brand') }}</div>
                  <div class="filters__list">
                    <button
                      v-for="b in brandOptions"
                      :key="b.id"
                      type="button"
                      class="chip"
                      :aria-pressed="selectedBrands.includes(String(b.slug))"
                      @click="toggleList('brand', String(b.slug))"
                    >
                      {{ b.name }}
                    </button>
                  </div>
                </div>

                <div v-if="typeOptions.length" class="filters__group">
                  <div class="filters__title">{{ t('common.type') }}</div>
                  <div class="filters__list">
                    <button
                      v-for="tp in typeOptions"
                      :key="tp.id"
                      type="button"
                      class="chip"
                      :aria-pressed="selectedType === String(tp.slug)"
                      @click="setType(tp.slug)"
                    >
                      {{ localized(tp, 'name') }}
                    </button>
                  </div>
                </div>

                <div v-if="filterDefs.length" class="filters__group">
                  <div v-for="f in filterDefs" :key="f.key" class="mb-4">
                    <div class="filters__title">{{ localized(f, 'label') }} <span v-if="f.unit" class="muted">({{ f.unit }})</span></div>
                    <div class="filters__list">
                      <button
                        v-for="opt in f.options"
                        :key="opt.value"
                        type="button"
                        class="chip"
                        :aria-pressed="selectedAttr(f.key).includes(String(opt.value))"
                        @click="toggleAttr(f.key, String(opt.value))"
                      >
                        {{ opt.label }}
                      </button>
                    </div>
                  </div>
                </div>

                <div class="filters__group">
                  <div class="filters__title">{{ t('common.price') }}</div>
                  <div class="price-range">
                    <input v-model.trim="priceDraft.min" class="input" type="number" min="0" inputmode="decimal" :placeholder="t('common.priceFrom')" :aria-label="t('common.priceFrom')" />
                    <span class="muted">—</span>
                    <input v-model.trim="priceDraft.max" class="input" type="number" min="0" inputmode="decimal" :placeholder="t('common.to')" :aria-label="t('common.to')" />
                  </div>
                  <button type="button" class="btn btn--outline btn--sm mt-4 btn--block" @click="applyPrice">{{ t('common.apply') }}</button>
                </div>

                <div class="filters__group">
                  <label class="label" for="sort-select">{{ t('common.sort') }}</label>
                  <select id="sort-select" class="select" :value="sort" @change="setSort($event.target.value)">
                    <option value="newest">{{ t('sort.newest') }}</option>
                    <option value="price_asc">{{ t('sort.priceAsc') }}</option>
                    <option value="price_desc">{{ t('sort.priceDesc') }}</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
        </aside>

        <div>
          <div v-if="activeChips.length" class="row mb-4">
            <span v-for="chip in activeChips" :key="chip.key" class="active-filter">
              {{ chip.label }}
              <button type="button" :aria-label="`${t('common.remove')} ${chip.label}`" @click="chip.remove()">
                <Icon name="close" :size="14" />
              </button>
            </span>
          </div>

          <div v-if="loading" class="grid grid--products">
            <SkeletonCard v-for="n in 8" :key="n" />
          </div>
          <div v-else-if="loadError" class="alert alert--error" role="alert">
            <Icon name="warning" :size="18" />
            <span>{{ loadError }}</span>
            <button type="button" class="btn btn--ghost btn--sm" @click="fetchProducts">{{ t('common.retry') }}</button>
          </div>
          <EmptyState v-else-if="!products.length" icon="search" :title="emptyTitle" :text="emptyText">
            <button type="button" class="btn btn--outline" @click="resetFilters">{{ t('common.reset') }}</button>
          </EmptyState>
          <template v-else>
            <div class="grid grid--products">
              <ProductCard v-for="p in products" :key="p.id" :product="p" />
            </div>
            <Pagination :meta="pagination" @change="setPage" />
          </template>
        </div>
      </div>
      <section v-if="mode === 'category' && meta?.faqs?.length" class="card category-faq mt-6">
        <div class="card__body">
          <h2 class="h4">{{ t('product.categoryFaq') }}</h2>
          <details v-for="(faq, index) in meta.faqs" :key="index" class="category-faq__item">
            <summary>{{ localizedFaq(faq, 'question') }}</summary>
            <p class="mb-0 mt-4">{{ localizedFaq(faq, 'answer') }}</p>
          </details>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { apiError } from '@/api'
import { localized, t, locale } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { publicCategories, loadPublicCategories } from '@/stores/settings'
import { allBrands, allTypes } from '@/stores/settings'
import ProductCard from '@/components/ProductCard.vue'
import SkeletonCard from '@/components/SkeletonCard.vue'
import EmptyState from '@/components/EmptyState.vue'
import Pagination from '@/components/Pagination.vue'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const loadError = ref('')
const products = ref([])
const pagination = reactive({ current_page: 1, last_page: 1 })
const total = ref(0)
const meta = ref(null)
const allBrands = ref([])
const allTypes = ref([])
const filtersOpen = ref(false)
const priceDraft = reactive({ min: '', max: '' })

const categories = computed(() => publicCategories.value)
const mode = computed(() => (route.name === 'category' ? 'category' : route.name === 'brand' ? 'brand' : 'products'))
const isCategoryEmpty = computed(() => mode.value === 'category' && Object.keys(route.query).length === 0)
const emptyTitle = computed(() => isCategoryEmpty.value ? t('product.emptyCategory') : t('product.noResults'))
const emptyText = computed(() => isCategoryEmpty.value ? t('product.emptyCategoryText') : t('product.noResultsText'))
function localizedFaq(faq, field) {
  if (locale.value === 'en' && faq?.question_en && faq?.answer_en) return faq[`${field}_en`]
  return faq?.[`${field}_ar`] || faq?.[`${field}_en`] || ''
}

function listParam(key) {
  const raw = route.query[key]
  const str = Array.isArray(raw) ? raw.join(',') : (raw || '')
  return String(str).split(',').filter(Boolean)
}
const selectedBrands = computed(() => listParam('brand'))
const selectedType = computed(() => String(route.query.type || ''))
const sort = computed(() => String(route.query.sort || 'newest'))
const selectedAttr = (key) => listParam(`f_${key}`)

const brandOptions = computed(() => {
  if (mode.value === 'category' && meta.value?.brands) return meta.value.brands
  if (mode.value === 'brand' && meta.value) return [meta.value]
  return allBrands.value
})
const typeOptions = computed(() => (mode.value === 'category' && meta.value?.types ? meta.value.types : allTypes.value))
const filterDefs = computed(() => (mode.value === 'category' && meta.value?.filters ? meta.value.filters : []))

const heading = computed(() => {
  if (mode.value === 'category' && meta.value) return localized(meta.value, 'name')
  if (mode.value === 'brand' && meta.value) return meta.value.name
  const q = String(route.query.q || '').trim()
  return q ? t('product.searchIn', { q }) : t('nav.products')
})
const subheading = computed(() => {
  if (mode.value === 'category' && meta.value?.description) return meta.value.description
  if (mode.value === 'brand') return localized(meta.value || {}, 'description') || null
  return ''
})
const hasFilters = computed(() => {
  return selectedBrands.value.length || selectedType.value || sort.value !== 'newest' || priceDraft.min || priceDraft.max
    || Object.keys(route.query).some((k) => k.startsWith('f_'))
})

const activeChips = computed(() => {
  const chips = []
  for (const slug of selectedBrands.value) {
    const b = brandOptions.value.find((x) => String(x.slug) === slug)
    chips.push({ key: `brand-${slug}`, label: b?.name || slug, remove: () => toggleList('brand', slug) })
  }
  if (selectedType.value) {
    const tp = typeOptions.value.find((x) => String(x.slug) === selectedType.value)
    chips.push({ key: 'type', label: tp ? localized(tp, 'name') : selectedType.value, remove: () => setType('') })
  }
  for (const f of filterDefs.value) {
    for (const val of selectedAttr(f.key)) {
      const opt = f.options.find((o) => String(o.value) === val)
      chips.push({ key: `${f.key}-${val}`, label: `${localized(f, 'label')}: ${opt?.label || val}`, remove: () => toggleAttr(f.key, val) })
    }
  }
  const q = String(route.query.q || '').trim()
  if (q) chips.push({ key: 'q', label: q, remove: () => { const next = { ...route.query }; delete next.q; delete next.page; router.push({ path: route.path, query: next }) } })
  if (route.query.min_price || route.query.max_price) {
    chips.push({ key: 'price', label: `${route.query.min_price || 0} – ${route.query.max_price || '∞'}`, remove: () => { const next = { ...route.query }; delete next.min_price; delete next.max_price; delete next.page; router.push({ path: route.path, query: next }) } })
  }
  return chips
})

function setQuery(patch, push = false) {
  const next = { ...route.query, ...patch }
  for (const [k, v] of Object.entries(next)) {
    if (v === '' || v === null || v === undefined) delete next[k]
  }
  const nav = push ? router.push : router.replace
  return nav({ path: route.path, query: next })
}

function toggleList(key, value) {
  const cur = key === 'brand' ? selectedBrands.value : []
  const next = cur.includes(String(value)) ? cur.filter((x) => x !== String(value)) : [...cur, String(value)]
  setQuery({ [key]: next.join(','), page: '' })
  if (key === 'brand') refreshMetaForBrandMode()
}
function setType(slug) { setQuery({ type: slug === selectedType.value ? '' : slug, page: '' }) }
function toggleAttr(key, value) {
  const cur = selectedAttr(key)
  const next = cur.includes(value) ? cur.filter((x) => x !== value) : [...cur, value]
  setQuery({ [`f_${key}`]: next.join(','), page: '' })
}
function setSort(value) { setQuery({ sort: value === 'newest' ? '' : value, page: '' }) }
function setPage(page) {
  setQuery({ page: page > 1 ? String(page) : '' })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
function applyPrice() {
  setQuery({ min_price: priceDraft.min, max_price: priceDraft.max, page: '' })
}
function resetFilters() {
  const keep = {}
  if (route.query.q) keep.q = route.query.q
  router.push({ path: route.path, query: keep })
}
function refreshMetaForBrandMode() { /* brand filter applies in-place without re-fetching metadata */ }

function buildParams() {
  const params = {
    page: Number(route.query.page || 1) || 1,
    per_page: 12,
    sort: sort.value,
    q: route.query.q || undefined,
    min_price: route.query.min_price || undefined,
    max_price: route.query.max_price || undefined,
  }
  if (mode.value === 'category') params.category = route.params.slug
  else if (mode.value === 'brand') params.brand = route.params.slug
  else if (selectedBrands.value.length) params.brand = selectedBrands.value.join(',')
  if (selectedType.value) params.product_type = selectedType.value
  const attrs = {}
  for (const f of filterDefs.value) {
    const vals = selectedAttr(f.key)
    if (vals.length) attrs[f.key] = vals
  }
  if (Object.keys(attrs).length) params.attrs = attrs
  return params
}

async function fetchProducts() {
  loading.value = true
  loadError.value = ''
  try {
    const { data } = await api.get('/api/products', { params: buildParams() })
    products.value = data.data || []
    pagination.current_page = data.current_page || 1
    pagination.last_page = data.last_page || 1
    total.value = data.total ?? products.value.length
  } catch (e) {
    loadError.value = apiError(e, t('errors.generic'))
    products.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

async function fetchMeta() {
  meta.value = null
  try {
    if (mode.value === 'category') {
      const { data } = await api.get(`/api/categories/${route.params.slug}`)
      meta.value = data
    } else if (mode.value === 'brand') {
      const { data } = await api.get(`/api/brands/${route.params.slug}`)
      meta.value = data
    }
    return true
  } catch (e) {
    meta.value = null
    if ((mode.value === 'category' || mode.value === 'brand') && (e?.response?.status === 404)) {
      return false
    }
    return true
  }
}

async function init() {
  // Force refresh categories and brands to reflect any admin changes (active/inactive toggles)
  loadPublicCategories(true)
  api.get('/api/brands').then(({ data }) => { allBrands.value = Array.isArray(data) ? data : [] }).catch(() => {})
  if (!allTypes.value.length) {
    api.get('/api/product-types').then(({ data }) => { allTypes.value = Array.isArray(data) ? data : (data.data || []) }).catch(() => {})
  }
  priceDraft.min = route.query.min_price || ''
  priceDraft.max = route.query.max_price || ''
  const ok = await fetchMeta()
  if (!ok) { router.replace({ name: 'not-found', params: { pathMatch: route.path.slice(1).split('/') } }); return }
  await fetchProducts()
}

watch(() => route.fullPath, () => {
  if (!['products', 'category', 'brand'].includes(String(route.name))) return
  // Refresh categories and brands on navigation to reflect admin changes
  loadPublicCategories(true)
  api.get('/api/brands').then(({ data }) => { allBrands.value = Array.isArray(data) ? data : [] }).catch(() => {})
  priceDraft.min = route.query.min_price || ''
  priceDraft.max = route.query.max_price || ''
  fetchMeta().then((ok) => {
    if (!ok) { router.replace({ name: 'not-found', params: { pathMatch: route.path.slice(1).split('/') } }); return }
    fetchProducts()
  })
})
onMounted(init)

defineExpose({})
</script>
