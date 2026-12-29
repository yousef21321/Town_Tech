<template>
  <div>
    <div class="page-banner">
      <div class="container">
        <nav class="breadcrumb" :aria-label="t('nav.menu')">
          <RouterLink to="/">{{ t('nav.home') }}</RouterLink>
          <span class="breadcrumb__sep">/</span>
          <span>{{ t('nav.builds') }}</span>
        </nav>
        <div class="row row--between row--top">
          <div>
            <h1>{{ t('builds.title') }}</h1>
            <p class="muted mb-0 mt-4">{{ t('builds.subtitle') }}</p>
          </div>
          <RouterLink class="btn btn--primary" to="/build">
            <Icon name="wrench" :size="18" />
            {{ t('builds.customCtaButton') }}
          </RouterLink>
        </div>
      </div>
    </div>

    <div class="container section section--tight">
      <div class="card mb-4">
        <div class="card__body stack stack--sm">
          <div class="row">
            <button type="button" class="chip" :aria-pressed="!filters.platform" @click="setPlatform('')">{{ t('builds.allPlatforms') }}</button>
            <button type="button" class="chip" :aria-pressed="filters.platform === 'amd'" @click="setPlatform('amd')">Ryzen (AMD)</button>
            <button type="button" class="chip" :aria-pressed="filters.platform === 'intel'" @click="setPlatform('intel')">Intel</button>
          </div>
          <div class="row">
            <button type="button" class="chip" :aria-pressed="!filters.use_case" @click="setUseCase('')">{{ t('builds.allUseCases') }}</button>
            <button
              v-for="uc in useCases"
              :key="uc.value"
              type="button"
              class="chip"
              :aria-pressed="filters.use_case === uc.value"
              @click="setUseCase(uc.value)"
            >
              {{ localized(uc, 'label') }}
            </button>
          </div>
          <div class="row row--between">
            <form class="search w-full" role="search" style="max-inline-size: 320px" @submit.prevent="applyFilters">
              <span class="search__icon"><Icon name="search" :size="18" /></span>
              <input v-model.trim="filters.q" class="input" type="search" :placeholder="t('builds.searchPlaceholder')" :aria-label="t('common.search')" />
            </form>
            <div class="row">
              <div class="price-range">
                <input v-model.trim="filters.min_price" class="input" type="number" min="0" inputmode="numeric" :placeholder="t('common.priceFrom')" :aria-label="t('common.priceFrom')" style="inline-size: 110px" />
                <span class="muted">—</span>
                <input v-model.trim="filters.max_price" class="input" type="number" min="0" inputmode="numeric" :placeholder="t('common.to')" :aria-label="t('common.to')" style="inline-size: 110px" />
              </div>
              <select v-model="filters.sort" class="select" :aria-label="t('common.sort')" @change="applyFilters">
                <option value="featured">{{ t('builds.sortFeatured') }}</option>
                <option value="price_asc">{{ t('sort.priceAsc') }}</option>
                <option value="price_desc">{{ t('sort.priceDesc') }}</option>
              </select>
              <button type="button" class="btn btn--outline btn--sm" @click="applyFilters">{{ t('common.apply') }}</button>
            </div>
          </div>
        </div>
      </div>

      <div v-if="loading" class="grid grid--3">
        <div v-for="n in 6" :key="n" class="skeleton" style="block-size: 360px; border-radius: var(--r-lg)"></div>
      </div>
      <div v-else-if="error" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" />
        <span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
      </div>
      <EmptyState v-else-if="!builds.length" icon="layers" :title="t('builds.emptyTitle')" :text="t('builds.emptyText')">
        <RouterLink class="btn btn--primary" to="/build">{{ t('builds.customCtaButton') }}</RouterLink>
        <button type="button" class="btn btn--outline" @click="reset">{{ t('common.reset') }}</button>
      </EmptyState>
      <template v-else>
        <div class="grid grid--3">
          <BuildCard v-for="build in builds" :key="build.id" :build="build" />
        </div>
        <Pagination :meta="pagination" @change="setPage" />
      </template>

      <div class="card mt-8">
        <div class="card__body row row--between">
          <div>
            <h2 class="h3">{{ t('builds.customCta') }}</h2>
            <p class="text-sm muted mb-0">{{ t('builds.customCtaText') }}</p>
          </div>
          <RouterLink class="btn btn--primary" to="/build">{{ t('builds.customCtaButton') }}</RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api, { apiError } from '@/api'
import { localized, t } from '@/i18n'
import { loadBuildConfig, buildConfig } from '@/stores/build'
import BuildCard from '@/components/BuildCard.vue'
import Pagination from '@/components/Pagination.vue'
import EmptyState from '@/components/EmptyState.vue'
import Icon from '@/components/Icon.vue'

const loading = ref(true)
const error = ref('')
const builds = ref([])
const pagination = reactive({ current_page: 1, last_page: 1 })
const filters = reactive({ platform: '', use_case: '', q: '', min_price: '', max_price: '', sort: 'featured', page: 1 })

const useCases = computed(() => buildConfig.value.use_cases || [])

async function load() {
  loading.value = true
  error.value = ''
  try {
    const params = { page: filters.page, per_page: 9, sort: filters.sort }
    if (filters.platform) params.platform = filters.platform
    if (filters.use_case) params.use_case = filters.use_case
    if (filters.q) params.q = filters.q
    if (filters.min_price) params.min_price = filters.min_price
    if (filters.max_price) params.max_price = filters.max_price
    const { data } = await api.get('/api/builds', { params })
    builds.value = data.data || []
    pagination.current_page = data.current_page || 1
    pagination.last_page = data.last_page || 1
  } catch (e) {
    error.value = apiError(e, t('errors.generic'))
  } finally {
    loading.value = false
  }
}

function setPlatform(value) {
  filters.platform = value === filters.platform ? '' : value
  filters.page = 1
  load()
}
function setUseCase(value) {
  filters.use_case = value === filters.use_case ? '' : value
  filters.page = 1
  load()
}
function applyFilters() {
  filters.page = 1
  load()
}
function reset() {
  Object.assign(filters, { platform: '', use_case: '', q: '', min_price: '', max_price: '', sort: 'featured', page: 1 })
  load()
}
function setPage(page) {
  filters.page = page
  load()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

onMounted(async () => {
  await loadBuildConfig().catch(() => {})
  load()
})
</script>
