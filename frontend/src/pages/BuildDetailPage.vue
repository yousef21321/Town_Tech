<template>
  <div>
    <div class="container">
      <nav class="breadcrumb" :aria-label="t('nav.menu')">
        <RouterLink to="/">{{ t('nav.home') }}</RouterLink>
        <span class="breadcrumb__sep">/</span>
        <RouterLink to="/builds">{{ t('nav.builds') }}</RouterLink>
        <template v-if="build">
          <span class="breadcrumb__sep">/</span>
          <span>{{ localized(build, 'name') }}</span>
        </template>
      </nav>
    </div>

    <div v-if="loading" class="container section section--tight">
      <div class="build-layout">
        <div class="stack">
          <div class="skeleton" style="block-size: 320px; border-radius: var(--r-lg)"></div>
          <div class="skeleton" style="block-size: 380px; border-radius: var(--r-lg)"></div>
        </div>
        <div class="skeleton" style="block-size: 300px; border-radius: var(--r-lg)"></div>
      </div>
    </div>

    <EmptyState v-else-if="!build" class="container section" icon="layers" :title="t('builds.notFoundTitle')" :text="t('builds.notFoundText')">
      <RouterLink class="btn btn--primary" to="/builds">{{ t('nav.builds') }}</RouterLink>
    </EmptyState>

    <div v-else class="container section section--tight">
      <div class="page-head">
        <div>
          <div class="row mb-4">
            <span v-if="build.platform" class="text-sm muted">{{ build.platform === 'amd' ? 'Ryzen (AMD)' : 'Intel' }}</span>
            <span class="text-sm text-accent">{{ useCaseLabel }}</span>
            <span class="text-sm muted">{{ t('builds.partsCount', { count: build.parts_count ?? build.items?.length ?? 0 }) }}</span>
          </div>
            <h1>{{ localized(build, 'name') }}</h1>
            <p v-if="localized(build, 'description')" class="mt-4">{{ localized(build, 'description') }}</p>
        </div>
        <div class="row">
          <RouterLink class="btn btn--outline" :to="{ path: '/build', query: { from: build.slug } }">
            <Icon name="wrench" :size="18" />
            {{ t('builds.editInBuilder') }}
          </RouterLink>
        </div>
      </div>

      <div class="build-layout">
        <div class="stack stack--lg">
          <div v-if="image" class="card" style="overflow: hidden">
            <img :src="image" :alt="build.name" width="1200" height="800" style="inline-size: 100%; block-size: auto; display: block" />
          </div>

          <section class="build">
            <div class="build__head">
              <div>
                <h2 class="build__title">{{ t('builds.partsTitle') }}</h2>
                <span class="build__meta">{{ t('builds.partsCount', { count: build.items?.length || 0 }) }}</span>
              </div>
            </div>
            <div class="build__rows">
              <div
                v-for="(item, idx) in configuredItems"
                :key="item.slot"
                class="build-row"
                style="--build-cols: 24px 44px minmax(0, 1fr) auto auto"
              >
                <span class="build-row__idx">{{ String(idx + 1).padStart(2, '0') }}</span>
                <span class="build-row__thumb">
                  <img v-if="item.image_thumb || item.image" :src="assetUrl(item.image_thumb || item.image)" alt="" width="44" height="44" loading="lazy" />
                  <Icon v-else name="cpu" :size="20" />
                </span>
                <span class="build-row__info">
                  <RouterLink class="build-row__name" :to="`/product/${item.slug}`">{{ localized(item, 'name') }}</RouterLink>
                  <span class="build-row__spec">
                    {{ localized(item, 'slot_label') }}
                    <template v-if="item.brand"> · {{ item.brand.name || item.brand }}</template>
                    <template v-if="item.quantity > 1"> · {{ t('common.quantity') }} {{ item.quantity }}</template>
                  </span>
                </span>
                <span class="build-row__price">
                  <Price :value="item.line_total_egp ?? (Number(item.unit_price_egp) * Number(item.quantity || 1))" size="sm" />
                </span>
                  <button type="button" class="btn btn--outline btn--sm" @click="openAlternatives(item)">{{ t('builds.changePart') }}</button>
              </div>
            </div>
            <div class="build__total">
              <div>
                <div class="build__total-label">{{ t('builds.total') }}</div>
                <div class="build__total-note">{{ t('builds.warrantyNote') }}</div>
              </div>
              <Price :value="summary.total_egp" size="lg" />
            </div>
          </section>
        </div>

        <aside class="build-side--desktop">
          <div class="card summary">
            <div class="card__body stack">
              <h2 class="h4 mb-0">{{ t('builds.summaryTitle') }}</h2>
              <div class="summary__row">
                <span>{{ t('builds.partsSubtotal') }}</span>
                <span class="summary__value"><Price :value="summary.parts_subtotal_egp" /></span>
              </div>
              <div v-if="Number(summary.assembly_fee_egp) > 0" class="summary__row">
                <span>{{ t('builds.assemblyFee') }}</span>
                <span class="summary__value"><Price :value="summary.assembly_fee_egp" /></span>
              </div>
              <div v-if="Number(summary.discount_egp) > 0" class="summary__row">
                <span>{{ t('builds.discount') }}</span>
                <span class="summary__value text-ok">− <Price :value="summary.discount_egp" /></span>
              </div>
              <div class="summary__row summary__row--total">
                <span>{{ t('builds.total') }}</span>
                <span class="summary__value"><Price :value="summary.total_egp" size="lg" /></span>
              </div>
              <button type="button" class="btn btn--primary btn--lg btn--block" :disabled="adding || !inStock" @click="addToCart">
                <Icon name="cart" :size="18" />
                {{ adding ? t('product.adding') : t('builds.addToCart') }}
              </button>
              <p v-if="!inStock" class="help help--error mb-0">{{ t('cart.unavailableText') }}</p>
              <p class="help mb-0">{{ t('builds.warrantyNote') }}</p>
              <div class="divider"></div>
              <ul class="parts-list">
                <li class="row row--top">
                  <Icon name="truck" :size="16" />
                  <span>{{ t('product.deliveryText') }}</span>
                </li>
                <li class="row row--top">
                  <Icon name="shield" :size="16" />
                  <span>{{ t('product.warrantyText') }}</span>
                </li>
              </ul>
            </div>
          </div>
        </aside>
      </div>

      <div v-if="configNotice" class="alert alert--info" role="status">{{ t('builds.configFallback') }}</div>

      <div class="build-bar">
        <div>
          <div class="build__total-note">{{ t('builds.total') }}</div>
          <Price :value="summary.total_egp" />
        </div>
        <button type="button" class="btn btn--primary" :disabled="adding || !inStock" @click="addToCart">
          <Icon name="cart" :size="18" />
          {{ t('builds.addToCart') }}
        </button>
      </div>
    </div>

    <PickerDrawer
      :open="picker.open"
      :slot="picker.slot"
      :slot-label="picker.label"
      :selection="selectionPayload"
      :current="picker.current"
      :current-price="picker.currentPrice"
      :platform="build?.platform || ''"
      @close="picker.open = false"
      @choose="choosePart"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { apiError } from '@/api'
import { localized, t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { setCart, removeCartItem } from '@/stores/cart'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import Price from '@/components/Price.vue'
import Icon from '@/components/Icon.vue'
import EmptyState from '@/components/EmptyState.vue'
import PickerDrawer from '@/components/PickerDrawer.vue'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const adding = ref(false)
const build = ref(null)
const configuredItems = ref([])
const configNotice = ref(false)
const picker = reactive({ open: false, slot: '', label: '', current: null, currentPrice: null })
const selectionPayload = computed(() => Object.fromEntries(configuredItems.value.map((item) => [item.slot, { product_id: item.product_id, quantity: item.quantity || 1 }])))
const summary = reactive({ parts_subtotal_egp: '0.00', assembly_fee_egp: '0.00', discount_egp: '0.00', total_egp: '0.00' })

const image = computed(() => assetUrl(build.value?.image || build.value?.image_thumb))
const inStock = computed(() => {
  const items = configuredItems.value
  return items.length > 0 && items.every((it) => Number(it.stock_quantity ?? 1) >= Number(it.quantity || 1))
})
const useCaseLabel = computed(() => {
  const key = `useCase.${build.value?.use_case}`
  const label = t(key)
  return label === key ? (build.value?.use_case || '') : label
})

async function load() {
  loading.value = true
  build.value = null
  configuredItems.value = []
  try {
    const { data } = await api.get(`/api/builds/${route.params.slug}`)
    build.value = data
    configuredItems.value = (data.items || []).map((item) => ({ ...item, slot: item.slot, product_id: item.product_id, build_price_egp: item.unit_price_egp }))
    configNotice.value = false
    const ids = typeof route.query.parts === 'string' ? route.query.parts.split(',').map(Number) : null
    if (ids) {
      const validShape = ids.length === configuredItems.value.length && ids.every((id) => Number.isInteger(id) && id > 0)
      if (validShape) {
        const requested = configuredItems.value.map((item, i) => ({ ...item, product_id: ids[i] }))
        if (await previewSelection(requested)) configuredItems.value = requested
        else configNotice.value = true
      } else configNotice.value = true
    }
    const result = await previewSelection(configuredItems.value)
    if (result) configuredItems.value = result.items
    else configNotice.value = true
    syncSummary(result)
  } catch (e) {
    build.value = null
  } finally {
    loading.value = false
  }
}

function syncSummary(preview = null) {
  const source = preview || build.value?.summary || {}
  Object.assign(summary, {
    parts_subtotal_egp: source.parts_subtotal_egp ?? '0.00',
    assembly_fee_egp: source.assembly_fee_egp ?? '0.00',
    discount_egp: source.discount_egp ?? '0.00',
    total_egp: source.total_egp ?? build.value?.total_egp ?? '0.00',
  })
}

async function previewSelection(items) {
  try {
    const { data } = await api.post('/api/build/preview', {
      platform: build.value?.platform,
      items: Object.fromEntries(items.map((item) => [item.slot, { product_id: item.product_id, quantity: item.quantity || 1 }])),
    })
    if (!data.can_add_to_cart) return null
    return data
  } catch (e) {
    return null
  }
}

function openAlternatives(item) {
  picker.slot = item.slot
  picker.label = localized(item, 'slot_label')
  picker.current = Number(item.product_id)
  picker.currentPrice = item.build_price_egp ?? item.unit_price_egp
  picker.open = true
}

async function choosePart(product) {
  const slot = picker.slot
  const candidate = configuredItems.value.map((item) => item.slot === slot
    ? { ...item, ...product, slot, product_id: product.id, quantity: item.quantity || 1, build_price_egp: product.build_price_egp ?? product.price_egp }
    : item)
  const preview = await previewSelection(candidate)
  if (!preview) {
    toastError(t('builds.invalidConfiguration'))
    return
  }
  configuredItems.value = preview.items
  syncSummary(preview)
  picker.open = false
  router.replace({ query: { ...route.query, parts: configuredItems.value.map((item) => item.product_id).join(',') } })
}

async function addToCart() {
  if (!build.value || adding.value || !inStock.value) return
  adding.value = true
  try {
    const before = summary.total_egp
    const { data } = await api.post('/api/build/cart', { action: 'cart', platform: build.value.platform, items: selectionPayload.value })
    if (data.cart) setCart(data.cart)
    if (Number(data.total_egp) !== Number(before)) {
      const ok = await confirmDialog({ title: t('checkout.priceChangedTitle'), message: t('checkout.priceChangedText'), confirmLabel: t('checkout.confirmNewPrice'), cancelLabel: t('common.cancel') })
      if (!ok) {
        if (data.cart_item_id) await removeCartItem(data.cart_item_id)
        return
      }
    }
    toastOk(t('builds.added'))
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
  } finally {
    adding.value = false
  }
}

watch(() => [route.params.slug, route.query.parts], () => load())

onMounted(load)
</script>
