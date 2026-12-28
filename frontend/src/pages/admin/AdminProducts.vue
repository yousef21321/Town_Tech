<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.products') }}</h1>
        <p v-if="pagination.total !== null">{{ t('product.resultsCount', { count: pagination.total }) }}</p>
      </div>
      <RouterLink class="btn btn--primary btn--sm" to="/admin/products/new">
        <Icon name="plus" :size="18" />
        {{ t('admin.newProduct') }}
      </RouterLink>
    </div>

    <div class="card">
      <div class="card__body stack stack--sm">
        <div class="admin-filters">
          <form class="search" role="search" @submit.prevent="applyFilters">
            <span class="search__icon"><Icon name="search" :size="18" /></span>
            <input v-model.trim="filters.q" class="input" type="search" :placeholder="t('admin.searchProducts')" :aria-label="t('common.search')" />
          </form>
          <select v-model="filters.category_id" class="select" :aria-label="t('admin.filterCategory')" @change="applyFilters">
            <option value="">{{ t('common.allCategories') }}</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ localized(c, 'name') }}</option>
          </select>
          <select v-model="filters.brand_id" class="select" :aria-label="t('admin.filterBrand')" @change="applyFilters">
            <option value="">{{ t('common.allBrands') }}</option>
            <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
          <select v-model="filters.status" class="select" :aria-label="t('admin.status')" @change="applyFilters">
            <option value="">{{ t('admin.allStatuses') }}</option>
            <option value="published">{{ t('status.published') }}</option>
            <option value="draft">{{ t('status.draft') }}</option>
          </select>
          <select v-model="filters.sort" class="select" :aria-label="t('common.sort')" @change="applyFilters">
            <option value="newest">{{ t('sort.newest') }}</option>
            <option value="name">{{ t('sort.name') }}</option>
            <option value="price_asc">{{ t('sort.priceAsc') }}</option>
            <option value="price_desc">{{ t('sort.priceDesc') }}</option>
            <option value="stock_asc">{{ t('sort.stockAsc') }}</option>
          </select>
          <label class="check-row text-sm">
            <input v-model="filters.low_stock" type="checkbox" @change="applyFilters" />
            <span>{{ t('admin.onlyLowStock') }}</span>
          </label>
          <button type="button" class="btn btn--ghost btn--sm" @click="resetFilters">{{ t('common.reset') }}</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 5" :key="n" class="skeleton" style="block-size: 48px"></div>
      </div>
      <div v-else-if="error" class="card__body alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
      </div>
      <EmptyState v-else-if="!products.length" icon="box" :title="t('admin.noProductsTitle')" :text="t('admin.productsEmpty')">
        <RouterLink class="btn btn--primary" to="/admin/products/new">{{ t('admin.newProduct') }}</RouterLink>
      </EmptyState>
      <div v-else class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>{{ t('admin.product') }}</th>
              <th>{{ t('common.category') }}</th>
              <th>{{ t('common.brand') }}</th>
              <th>{{ t('admin.priceCol') }}</th>
              <th>{{ t('admin.stockCol') }}</th>
              <th>{{ t('common.status') }}</th>
              <th class="text-end">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in products" :key="p.id">
              <td>
                <div class="cell-main">
                  <span class="thumb">
                    <img v-if="p.image_thumb || p.image" :src="assetUrl(p.image_thumb || p.image)" alt="" width="52" height="52" loading="lazy" />
                    <Icon v-else name="box" :size="20" />
                  </span>
                  <span>
                    <span class="cell-main__title">{{ localized(p, 'name') }}</span>
                    <span class="cell-main__meta mono">{{ p.sku || '—' }}</span>
                  </span>
                </div>
              </td>
              <td>{{ p.main_category ? localized(p.main_category, 'name') : (p.category ? localized(p.category, 'name') : '—') }}</td>
              <td>{{ p.brand?.name || '—' }}</td>
              <td>
                <div class="stack stack--xs">
                  <Price :value="p.price_egp" size="sm" />
                  <Price v-if="p.compare_at_price_egp && Number(p.compare_at_price_egp) > Number(p.price_egp)" :value="p.compare_at_price_egp" old size="sm" />
                </div>
              </td>
              <td>
                <span v-if="p.stock_quantity <= 0" class="badge badge--out">{{ t('stock.out') }} · 0</span>
                <span v-else-if="p.is_low_stock || p.stock_quantity <= (p.low_stock_alert ?? 3)" class="badge badge--sale">{{ t('stock.low') }} · {{ p.stock_quantity }}</span>
                <span v-else class="badge badge--ok badge--dot num">{{ p.stock_quantity }}</span>
              </td>
              <td>
                <div class="row" style="gap: var(--s-1)">
                  <StatusBadge kind="product" :value="p.status" />
                  <span v-if="!p.is_active" class="badge badge--out">{{ t('common.inactive') }}</span>
                </div>
              </td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <RouterLink class="btn btn--outline btn--sm" :to="`/product/${p.slug}`" target="_blank" :aria-label="t('admin.viewStore')" :title="t('admin.viewStore')">
                    <Icon name="eye" :size="16" />
                  </RouterLink>
                  <RouterLink class="btn btn--outline btn--sm" :to="`/admin/products/${p.id}/edit`">
                    <Icon name="edit" :size="16" />
                    {{ t('common.edit') }}
                  </RouterLink>
                  <button type="button" class="btn btn--danger btn--sm" :disabled="deletingId === p.id" @click="remove(p)" :aria-label="`${t('common.delete')} ${p.name}`">
                    <Icon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <Pagination :meta="pagination" @change="setPage" />
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { apiError, statusOf } from '@/api'
import { localized, t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Pagination from '@/components/Pagination.vue'
import EmptyState from '@/components/EmptyState.vue'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const error = ref('')
const products = ref([])
const categories = ref([])
const brands = ref([])
const deletingId = ref(null)
const pagination = reactive({ current_page: 1, last_page: 1, total: null })

const filters = reactive({
  q: String(route.query.q || ''),
  category_id: String(route.query.category_id || ''),
  brand_id: String(route.query.brand_id || ''),
  status: String(route.query.status || ''),
  low_stock: route.query.low_stock === '1',
  sort: String(route.query.sort || 'newest'),
  page: Number(route.query.page || 1) || 1,
})

function params() {
  const p = { page: filters.page, per_page: 15, sort: filters.sort }
  if (filters.q) p.q = filters.q
  if (filters.category_id) p.category_id = filters.category_id
  if (filters.brand_id) p.brand_id = filters.brand_id
  if (filters.status) p.status = filters.status
  if (filters.low_stock) p.low_stock = 1
  return p
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/admin/products', { params: params() })
    products.value = data.data || []
    pagination.current_page = data.current_page || 1
    pagination.last_page = data.last_page || 1
    pagination.total = data.total ?? products.value.length
  } catch (e) {
    error.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  filters.page = 1
  load()
}
function setPage(page) {
  filters.page = page
  load()
}
function resetFilters() {
  Object.assign(filters, { q: '', category_id: '', brand_id: '', status: '', low_stock: false, sort: 'newest', page: 1 })
  load()
}

async function remove(p) {
  const ok = await confirmDialog({
    title: t('admin.deleteProductTitle'),
    message: t('admin.deleteProductText', { name: p.name }),
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  deletingId.value = p.id
  try {
    await api.delete(`/api/admin/products/${p.id}`)
    toastOk(t('admin.productDeleted'))
    await load()
  } catch (e) {
    const msg = statusOf(e) === 422 ? apiError(e, t('admin.errorGeneric')) : apiError(e, t('admin.errorGeneric'))
    toastError(msg)
  } finally {
    deletingId.value = null
  }
}

async function loadOptions() {
  try {
    const [cats, brs] = await Promise.all([api.get('/api/admin/categories'), api.get('/api/admin/brands')])
    categories.value = Array.isArray(cats.data) ? cats.data : []
    brands.value = Array.isArray(brs.data) ? brs.data : []
  } catch (e) { /* filters still work without options */ }
}

onMounted(() => {
  loadOptions()
  load()
})
</script>
