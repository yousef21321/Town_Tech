<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.users') }}</h1>
        <p>{{ t('admin.usersSub') }}</p>
      </div>
    </div>

    <div class="card">
      <div class="card__body stack stack--sm">
        <div class="admin-filters">
          <form class="search" role="search" @submit.prevent="applyFilters">
            <span class="search__icon"><Icon name="search" :size="18" /></span>
            <input v-model.trim="filters.q" class="input" type="search" :placeholder="t('admin.searchUsers')" :aria-label="t('common.search')" />
          </form>
          <select v-model="filters.active" class="select" :aria-label="t('admin.lastActive')" @change="applyFilters">
            <option value="">{{ t('admin.allStatuses') }}</option>
            <option value="1">{{ t('common.active') }}</option>
            <option value="0">{{ t('common.inactive') }}</option>
          </select>
          <button type="button" class="btn btn--ghost btn--sm" @click="resetFilters">{{ t('common.reset') }}</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 6" :key="n" class="skeleton" style="block-size: 46px"></div>
      </div>
      <div v-else-if="error" class="card__body alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
      </div>
      <EmptyState v-else-if="!users.length" icon="user" :title="t('admin.usersEmpty')" :text="t('admin.usersSub')" />
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>{{ t('admin.user') }}</th>
              <th>{{ t('common.phone') }}</th>
              <th>{{ t('admin.ordersCount') }}</th>
              <th>{{ t('admin.joined') }}</th>
              <th>{{ t('admin.lastActive') }}</th>
              <th class="text-end">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="u in users" :key="u.id">
              <td>
                <div class="cell-main">
                  <span>
                    <span class="cell-main__title">{{ u.name }}</span>
                    <span class="cell-main__meta">{{ u.email || '—' }}</span>
                  </span>
                </div>
              </td>
              <td><span class="num" dir="ltr">{{ u.phone }}</span></td>
              <td><span class="num">{{ u.orders_count ?? 0 }}</span></td>
              <td class="text-xs muted">{{ formatDate(u.created_at, locale) }}</td>
              <td><StatusBadge kind="active" :value="u.is_active ? '1' : '0'" /></td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="viewOrders(u)">
                    <Icon name="receipt" :size="16" />
                    {{ t('admin.ordersCount') }}
                  </button>
                  <button
                    type="button"
                    class="btn btn--sm"
                    :class="u.is_active ? 'btn--danger' : 'btn--primary'"
                    :disabled="busyId === u.id"
                    @click="toggleActive(u)"
                  >
                    <Icon :name="u.is_active ? 'close' : 'check'" :size="16" />
                    {{ u.is_active ? t('admin.deactivate') : t('admin.activate') }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <Pagination :meta="pagination" @change="setPage" />

    <AppModal :open="ordersModal.open" :title="t('admin.userOrdersTitle', { name: ordersModal.user?.name || '' })" size="lg" @close="ordersModal.open = false">
      <div v-if="ordersModal.loading" class="stack" aria-hidden="true">
        <div v-for="n in 3" :key="n" class="skeleton" style="block-size: 52px"></div>
      </div>
      <EmptyState v-else-if="!ordersModal.orders.length" icon="receipt" :title="t('admin.userOrdersEmpty')" :text="''" />
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>{{ t('admin.orderNumber') }}</th>
              <th>{{ t('common.date') }}</th>
              <th>{{ t('admin.orderTotal') }}</th>
              <th>{{ t('admin.orderStatus') }}</th>
              <th class="text-end">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="o in ordersModal.orders" :key="o.id">
              <td><span class="mono">{{ o.order_number }}</span></td>
              <td class="text-xs muted">{{ formatDate(o.created_at, locale) }}</td>
              <td><Price :value="o.total_egp" size="sm" /></td>
              <td><StatusBadge kind="order" :value="o.status" /></td>
              <td class="text-end">
                <RouterLink class="link text-xs" :to="`/admin/orders/${o.id}`" @click="ordersModal.open = false">{{ t('common.details') }}</RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" @click="ordersModal.open = false">{{ t('common.close') }}</button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api, { apiError } from '@/api'
import { locale, t } from '@/i18n'
import { formatDate } from '@/utils/format'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Pagination from '@/components/Pagination.vue'
import EmptyState from '@/components/EmptyState.vue'
import AppModal from '@/components/AppModal.vue'
import Icon from '@/components/Icon.vue'

const loading = ref(true)
const error = ref('')
const users = ref([])
const busyId = ref(null)
const pagination = reactive({ current_page: 1, last_page: 1 })
const filters = reactive({ q: '', active: '', page: 1 })
const ordersModal = reactive({ open: false, loading: false, user: null, orders: [] })

async function load() {
  loading.value = true
  error.value = ''
  try {
    const params = { page: filters.page, per_page: 15 }
    if (filters.q) params.q = filters.q
    if (filters.active) params.active = filters.active
    const { data } = await api.get('/api/admin/users', { params })
    users.value = data.data || []
    pagination.current_page = data.current_page || 1
    pagination.last_page = data.last_page || 1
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
function resetFilters() {
  filters.q = ''
  filters.active = ''
  filters.page = 1
  load()
}
function setPage(page) {
  filters.page = page
  load()
}

async function toggleActive(u) {
  if (busyId.value) return
  const ok = await confirmDialog({
    title: u.is_active ? t('admin.deactivateTitle') : t('admin.activateTitle'),
    message: u.is_active ? t('admin.deactivateText') : t('admin.activateText'),
    confirmLabel: u.is_active ? t('admin.deactivate') : t('admin.activate'),
    cancelLabel: t('common.cancel'),
    danger: u.is_active,
  })
  if (!ok) return
  busyId.value = u.id
  try {
    const { data } = await api.patch(`/api/admin/users/${u.id}/status`, { is_active: !u.is_active })
    u.is_active = data.user?.is_active ?? !u.is_active
    toastOk(t('admin.userUpdated'))
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busyId.value = null
  }
}

async function viewOrders(u) {
  ordersModal.open = true
  ordersModal.loading = true
  ordersModal.user = u
  ordersModal.orders = []
  try {
    const { data } = await api.get(`/api/admin/users/${u.id}/orders`)
    ordersModal.orders = data.orders || []
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
    ordersModal.open = false
  } finally {
    ordersModal.loading = false
  }
}

onMounted(load)
</script>
