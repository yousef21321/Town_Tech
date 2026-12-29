<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="drawer"
      role="dialog"
      aria-modal="true"
      :aria-label="title"
      @click.self="$emit('close')"
    >
      <aside class="drawer__panel">
        <div class="drawer__head">
          <div>
            <div class="drawer__title">{{ title }}</div>
            <div class="text-xs muted">{{ t('picker.subtitle') }}</div>
          </div>
          <button type="button" class="icon-btn" :aria-label="t('common.close')" @click="$emit('close')">
            <Icon name="close" :size="18" />
          </button>
        </div>
        <div class="drawer__body">
          <form class="search" role="search" @submit.prevent="load">
            <span class="search__icon"><Icon name="search" :size="18" /></span>
            <input
              v-model.trim="query"
              class="input"
              type="search"
              :placeholder="t('picker.searchPlaceholder')"
              :aria-label="t('common.search')"
              @input="onSearchInput"
            />
          </form>
          <div class="form-grid">
            <div class="field">
              <label class="label" for="picker-brand">{{ t('common.brand') }}</label>
              <select id="picker-brand" v-model="brandId" class="select" @change="load">
                <option value="">{{ t('common.allBrands') }}</option>
                <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
              </select>
            </div>
            <div class="field">
              <label class="label" for="picker-sort">{{ t('common.sort') }}</label>
              <select id="picker-sort" v-model="sort" class="select" @change="load">
                <option value="name">{{ t('sort.name') }}</option>
                <option value="price_asc">{{ t('sort.priceAsc') }}</option>
                <option value="price_desc">{{ t('sort.priceDesc') }}</option>
              </select>
            </div>
          </div>
          <p class="help mb-0">{{ t('picker.compatNote') }}</p>
          <p v-if="excludedOutOfStock" class="help mb-0">{{ t('picker.excludedOutOfStock', { count: excludedOutOfStock }) }}</p>

          <div v-if="loading" class="stack stack--sm" aria-hidden="true">
            <div v-for="n in 4" :key="n" class="skeleton" style="block-size: 76px"></div>
          </div>
          <div v-else-if="error" class="alert alert--error" role="alert">
            <Icon name="warning" :size="18" />
            <span>{{ error }}</span>
          </div>
          <EmptyState v-else-if="!items.length" icon="search" :title="t('picker.emptyTitle')" :text="t('picker.emptyText')" />
          <div v-else class="drawer__list">
            <button
              v-for="item in items"
              :key="item.id"
              type="button"
              class="pick-row"
              :class="{ 'pick-row--selected': item.id === current }"
              :disabled="item.id === current || !item.in_stock"
              @click="$emit('choose', item)"
            >
              <span class="pick-row__thumb">
                <img v-if="assetUrl(item.image_thumb || item.image)" :src="assetUrl(item.image_thumb || item.image)" alt="" width="56" height="56" loading="lazy" />
                <Icon v-else name="box" :size="22" />
              </span>
              <span class="pick-row__info">
                <span class="pick-row__name">{{ localized(item, 'name') }}</span>
                <span class="pick-row__meta">{{ metaLine(item) }}</span>
                <span v-if="item.id === current" class="pick-row__meta">{{ t('picker.current') }}</span>
                <span v-if="!item.in_stock" class="pick-row__meta text-danger">{{ t('product.outOfStock') }}</span>
              </span>
              <span class="pick-row__prices">
                <Price class="pick-row__price" :value="item.build_price_egp ?? item.price_egp" size="sm" />
                <span v-if="currentPrice !== null" class="text-xs muted">
                  {{ priceDelta(item) > 0 ? '+' : priceDelta(item) < 0 ? '−' : '' }}{{ formatMoney(Math.abs(priceDelta(item))) }} {{ t('common.currency') }}
                </span>
                <span v-if="Number(item.price_egp) > Number(item.build_price_egp ?? item.price_egp)" class="text-xs muted">
                  {{ t('product.regularPrice') }} <span class="num">{{ formatMoney(item.price_egp) }}</span>
                </span>
              </span>
            </button>
          </div>
        </div>
        <div class="drawer__foot">
          <span class="text-xs muted">{{ t('picker.count', { count: items.length }) }}</span>
          <div class="row">
            <button v-if="current" type="button" class="btn btn--danger btn--sm" @click="$emit('remove')">
              {{ t('picker.remove') }}
            </button>
            <button type="button" class="btn btn--ghost btn--sm" @click="$emit('close')">{{ t('common.close') }}</button>
          </div>
        </div>
      </aside>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import api, { apiError } from '@/api'
import { localized, t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import Price from './Price.vue'
import { formatMoney } from '@/utils/format'
import EmptyState from './EmptyState.vue'
import Icon from './Icon.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  slot: { type: String, default: '' },
  slotLabel: { type: String, default: '' },
  // Selection map slot -> product id or { product_id, quantity } (context for compatibility)
  selection: { type: Object, default: () => ({}) },
  current: { type: Number, default: null },
  currentPrice: { type: [Number, String], default: null },
  mode: { type: String, default: 'public' },
  platform: { type: String, default: '' },
  buildId: { type: [Number, String], default: null },
})
const emit = defineEmits(['close', 'choose', 'remove'])

const items = ref([])
const brands = ref([])
const loading = ref(false)
const error = ref('')
const query = ref('')
const brandId = ref('')
const sort = ref('name')
const excludedOutOfStock = ref(0)
let seq = 0
let searchTimer = null

const title = computed(() => t('picker.title', { slot: props.slotLabel || '' }))

function metaLine(item) {
  const parts = []
  if (item.brand?.name) parts.push(item.brand.name)
  if (Array.isArray(item.attributes_summary) && item.attributes_summary.length) {
    parts.push(...item.attributes_summary.slice(0, 3))
  } else if (item.category) {
    parts.push(localized(item.category, 'name'))
  }
  return parts.join(' · ')
}

function priceDelta(item) {
  return Number(item.build_price_egp ?? item.price_egp ?? 0) - Number(props.currentPrice ?? 0)
}

function buildParams() {
  const params = { sort: sort.value }
  if (query.value) params.q = query.value
  if (brandId.value) params.brand_id = brandId.value
  if (props.platform) params.platform = props.platform
  if (props.buildId) params.build_id = props.buildId
  const context = {}
  for (const [slot, val] of Object.entries(props.selection || {})) {
    if (slot === props.slot) continue
    context[slot] = val
  }
  if (Object.keys(context).length) params.items = context
  return params
}

async function load() {
  if (!props.open || !props.slot) return
  const mySeq = ++seq
  loading.value = true
  error.value = ''
  try {
    const url = props.mode === 'admin'
      ? `/api/admin/builds/picker/${props.slot}`
      : `/api/build/options/${props.slot}`
    const { data } = await api.get(url, { params: buildParams() })
    if (mySeq !== seq) return
    items.value = data.items || []
    brands.value = data.brands || []
    excludedOutOfStock.value = Number(data.excluded_out_of_stock_count || 0)
  } catch (e) {
    if (mySeq !== seq) return
    items.value = []
    excludedOutOfStock.value = 0
    error.value = apiError(e, t('errors.generic'))
  } finally {
    if (mySeq === seq) loading.value = false
  }
}

function onSearchInput() {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(load, 280)
}

function onKey(e) {
  if (e.key === 'Escape' && props.open) emit('close')
}

watch(() => props.open, (isOpen) => {
  if (typeof document === 'undefined') return
  document.body.classList.toggle('no-scroll', isOpen)
  if (isOpen) {
    query.value = ''
    brandId.value = ''
    sort.value = 'name'
    items.value = []
    brands.value = []
    excludedOutOfStock.value = 0
    window.addEventListener('keydown', onKey)
    load()
  } else {
    window.removeEventListener('keydown', onKey)
    seq++
  }
}, { immediate: true })

onBeforeUnmount(() => {
  clearTimeout(searchTimer)
  window.removeEventListener('keydown', onKey)
  document.body.classList.remove('no-scroll')
})
</script>
