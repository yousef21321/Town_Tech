<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.orders') }}</h1>
        <p>{{ t('admin.ordersSub') }}</p>
      </div>
      <button type="button" class="btn btn--outline btn--sm" :disabled="exporting" @click="exportCsv">
        <Icon name="download" :size="18" />
        {{ exporting ? t('common.loading') : t('admin.orderExport') }}
      </button>
    </div>

    <div class="stat-grid">
      <button
        v-for="s in statusCards"
        :key="s.key"
        type="button"
        class="stat-card"
        :class="{ 'stat-card--accent': filters.status === s.key }"
        @click="setStatus(s.key)"
      >
        <span class="stat-card__label">{{ t(`status.${s.key}`) }}</span>
        <span class="stat-card__value num">{{ summary[s.key] ?? 0 }}</span>
        <span class="stat-card__hint">{{ s.hint }}</span>
      </button>
    </div>

    <div class="card">
      <div class="card__body stack stack--sm">
        <div class="admin-filters">
          <form class="search" role="search" @submit.prevent="applyFilters">
            <span class="search__icon"><Icon name="search" :size="18" /></span>
            <input v-model.trim="filters.q" class="input" type="search" :placeholder="t('admin.searchOrders')" :aria-label="t('common.search')" />
          </form>
          <select v-model="filters.status" class="select" :aria-label="t('admin.orderStatus')" @change="applyFilters">
            <option value="">{{ t('admin.allStatuses') }}</option>
            <option v-for="s in statusCards" :key="s.key" :value="s.key">{{ t(`status.${s.key}`) }}</option>
          </select>
          <select v-model="filters.governorate" class="select" :aria-label="t('admin.orderGovernorate')" @change="applyFilters">
            <option value="">{{ t('admin.allGovernorates') }}</option>
            <option v-for="g in governorates" :key="g.governorate" :value="g.governorate">{{ g.governorate }}</option>
          </select>
          <label class="field" style="gap: 2px">
            <span class="text-xs muted">{{ t('admin.orderFrom') }}</span>
            <input v-model="filters.date_from" class="input" type="date" :aria-label="t('admin.orderFrom')" @change="applyFilters" />
          </label>
          <label class="field" style="gap: 2px">
            <span class="text-xs muted">{{ t('admin.orderTo') }}</span>
            <input v-model="filters.date_to" class="input" type="date" :aria-label="t('admin.orderTo')" @change="applyFilters" />
          </label>
          <button type="button" class="btn btn--ghost btn--sm" @click="resetFilters">{{ t('common.reset') }}</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 6" :key="n" class="skeleton" style="block-size: 48px"></div>
      </div>
      <div v-else-if="error" class="card__body alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
      </div>
      <EmptyState v-else-if="!orders.length" icon="receipt" :title="t('admin.ordersEmpty')" :text="t('admin.ordersSub')" />
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>{{ t('admin.orderNumber') }}</th>
              <th>{{ t('admin.orderCustomer') }}</th>
              <th>{{ t('admin.orderDate') }}</th>
              <th>{{ t('admin.orderItems') }}</th>
              <th>{{ t('admin.orderTotal') }}</th>
              <th>{{ t('admin.orderPayment') }}</th>
              <th>{{ t('admin.orderStatus') }}</th>
              <th class="text-end">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="o in orders" :key="o.id">
              <td><span class="mono">{{ o.order_number }}</span></td>
              <td>
                <div class="cell-main">
                  <span>
                    <span class="cell-main__title">{{ o.customer_name }}</span>
                    <span class="cell-main__meta num" dir="ltr">{{ o.phone }}</span>
                  </span>
                </div>
              </td>
              <td class="text-xs muted">{{ formatDate(o.created_at, locale) }}</td>
              <td><span class="num">{{ o.items_count }}</span></td>
              <td><Price :value="o.total_egp" size="sm" /></td>
              <td>
                <div class="stack stack--xs">
                  <span class="text-xs">{{ o.payment_method === 'paymob' ? t('checkout.paymob') : t('checkout.cod') }}</span>
                  <StatusBadge kind="payment" :value="o.payment_status" />
                </div>
              </td>
              <td><StatusBadge kind="order" :value="o.status" /></td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <RouterLink class="btn btn--outline btn--sm" :to="`/admin/orders/${o.id}`">
                    <Icon name="eye" :size="16" />
                    {{ t('common.details') }}
                  </RouterLink>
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
import api, { apiError } from '@/api'
import { locale, t } from '@/i18n'
import { formatDate } from '@/utils/format'
import { loadGovernorates, governorates } from '@/stores/settings'
import { toastError, toastOk } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Pagination from '@/components/Pagination.vue'
import EmptyState from '@/components/EmptyState.vue'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()

const statusCards = [
  { key: 'pending', hint: '' },
  { key: 'confirmed', hint: '' },
  { key: 'preparing', hint: '' },
  { key: 'shipped', hint: '' },
  { key: 'delivered', hint: '' },
  { key: 'cancelled', hint: '' },
]

const loading = ref(true)
const error = ref('')
const exporting = ref(false)
const orders = ref([])
const summary = reactive({ pending: 0, confirmed: 0, preparing: 0, shipped: 0, delivered: 0, cancelled: 0 })
const pagination = reactive({ current_page: 1, last_page: 1 })

const filters = reactive({
  q: String(route.query.q || ''),
  status: String(route.query.status || ''),
  governorate: String(route.query.governorate || ''),
  date_from: String(route.query.date_from || ''),
  date_to: String(route.query.date_to || ''),
  page: Number(route.query.page || 1) || 1,
})

function filterParams(includePage = true) {
  const p = {}
  if (filters.q) p.q = filters.q
  if (filters.status) p.status = filters.status
  if (filters.governorate) p.governorate = filters.governorate
  if (filters.date_from) p.date_from = filters.date_from
  if (filters.date_to) p.date_to = filters.date_to
  if (includePage) {
    p.page = filters.page
    p.per_page = 15
  }
  return p
}

function syncUrl() {
  const q = {}
  if (filters.q) q.q = filters.q
  if (filters.status) q.status = filters.status
  if (filters.governorate) q.governorate = filters.governorate
  if (filters.date_from) q.date_from = filters.date_from
  if (filters.date_to) q.date_to = filters.date_to
  if (filters.page > 1) q.page = filters.page
  router.replace({ path: '/admin/orders', query: q }).catch(() => {})
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/admin/orders', { params: filterParams() })
    orders.value = data.data || []
    pagination.current_page = data.current_page || 1
    pagination.last_page = data.last_page || 1
    if (data.summary) Object.assign(summary, data.summary)
  } catch (e) {
    error.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}

function setStatus(key) {
  filters.status = filters.status === key ? '' : key
  filters.page = 1
  syncUrl()
  load()
}
function applyFilters() {
  filters.page = 1
  syncUrl()
  load()
}
function setPage(page) {
  filters.page = page
  syncUrl()
  load()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
function resetFilters() {
  Object.assign(filters, { q: '', status: '', governorate: '', date_from: '', date_to: '', page: 1 })
  syncUrl()
  load()
}

async function exportCsv() {
  if (exporting.value) return
  exporting.value = true
  try {
    const { data } = await api.get('/api/admin/orders/export', { params: filterParams(false), responseType: 'blob' })
    const blob = data instanceof Blob ? data : new Blob([data], { type: 'text/csv;charset=utf-8' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `orders-${new Date().toISOString().slice(0, 10)}.csv`
    document.body.appendChild(a)
    a.click()
    a.remove()
    setTimeout(() => URL.revokeObjectURL(url), 1500)
    toastOk(t('admin.orderExport'))
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    exporting.value = false
  }
}

onMounted(() => {
  loadGovernorates().catch(() => {})
  load()
})
</script>
