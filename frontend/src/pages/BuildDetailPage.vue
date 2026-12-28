<template>
  <div>
    <div class="container">
      <nav class="breadcrumb" :aria-label="t('nav.menu')">
        <RouterLink to="/">{{ t('nav.home') }}</RouterLink>
        <span class="breadcrumb__sep">/</span>
        <RouterLink to="/builds">{{ t('nav.builds') }}</RouterLink>
        <template v-if="build">
          <span class="breadcrumb__sep">/</span>
          <span>{{ build.name }}</span>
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
            <span v-if="build.platform" class="badge" style="background:var(--surface-2)">{{ build.platform === 'amd' ? 'Ryzen (AMD)' : 'Intel' }}</span>
            <span class="badge badge--accent">{{ useCaseLabel }}</span>
            <span class="badge">{{ t('builds.partsCount', { count: build.parts_count ?? build.items?.length ?? 0 }) }}</span>
          </div>
          <h1>{{ build.name }}</h1>
          <p v-if="build.description" class="mt-4">{{ build.description }}</p>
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
                v-for="(item, idx) in build.items"
                :key="item.id"
                class="build-row"
                style="--build-cols: 24px 44px minmax(0, 1fr) auto"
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
              </div>
            </div>
            <div class="build__total">
              <div>
                <div class="build__total-label">{{ t('builds.total') }}</div>
                <div class="build__total-note">{{ t('builds.warrantyNote') }}</div>
              </div>
              <Price :value="build.summary?.total_egp ?? build.total_egp" size="lg" />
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
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import api, { apiError } from '@/api'
import { localized, t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { addBuildToCart } from '@/stores/cart'
import { toastOk, toastError } from '@/stores/ui'
import Price from '@/components/Price.vue'
import Icon from '@/components/Icon.vue'
import EmptyState from '@/components/EmptyState.vue'

const route = useRoute()

const loading = ref(true)
const adding = ref(false)
const build = ref(null)
const summary = reactive({ parts_subtotal_egp: '0.00', assembly_fee_egp: '0.00', discount_egp: '0.00', total_egp: '0.00' })

const image = computed(() => assetUrl(build.value?.image || build.value?.image_thumb))
const inStock = computed(() => {
  const items = build.value?.items || []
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
  try {
    const { data } = await api.get(`/api/builds/${route.params.slug}`)
    build.value = data
    Object.assign(summary, {
      parts_subtotal_egp: data.summary?.parts_subtotal_egp ?? '0.00',
      assembly_fee_egp: data.summary?.assembly_fee_egp ?? '0.00',
      discount_egp: data.summary?.discount_egp ?? '0.00',
      total_egp: data.summary?.total_egp ?? data.total_egp ?? '0.00',
    })
  } catch (e) {
    build.value = null
  } finally {
    loading.value = false
  }
}

async function addToCart() {
  if (!build.value || adding.value || !inStock.value) return
  adding.value = true
  try {
    await addBuildToCart(build.value.id, 1)
    toastOk(t('builds.added'))
  } catch (e) {
    toastError(apiError(e, t('errors.generic')))
  } finally {
    adding.value = false
  }
}

watch(() => route.params.slug, (slug, old) => { if (slug && slug !== old) load() })

onMounted(load)
</script>
