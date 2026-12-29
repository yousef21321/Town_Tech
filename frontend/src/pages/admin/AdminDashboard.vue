<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.welcome', { name: user?.name || '' }) }}</h1>
        <p>{{ t('admin.dashboardSub') }}</p>
      </div>
      <RouterLink class="btn btn--primary btn--sm" to="/admin/products/new">
        <Icon name="plus" :size="18" />
        {{ t('admin.newProduct') }}
      </RouterLink>
    </div>

    <div v-if="loading" class="stat-grid" aria-hidden="true">
      <div v-for="n in 5" :key="n" class="skeleton" style="block-size: 106px; border-radius: var(--r-lg)"></div>
    </div>
    <div v-else-if="error" class="alert alert--error" role="alert">
      <Icon name="warning" :size="18" /><span>{{ error }}</span>
      <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
    </div>
    <template v-else>
      <div class="stat-grid">
        <div class="stat-card">
          <span class="stat-card__label">{{ t('admin.todayOrders') }}</span>
          <span class="stat-card__value num">{{ data.today_orders }}</span>
        </div>
        <div class="stat-card">
          <span class="stat-card__label">{{ t('admin.todayRevenue') }}</span>
          <span class="stat-card__value"><Price :value="data.today_revenue_egp" /></span>
        </div>
        <div class="stat-card">
          <span class="stat-card__label">{{ t('admin.monthRevenue') }}</span>
          <span class="stat-card__value"><Price :value="data.month_revenue_egp" /></span>
        </div>
        <RouterLink class="stat-card stat-card--accent" to="/admin/orders?status=pending">
          <span class="stat-card__label">{{ t('admin.pendingOrders') }}</span>
          <span class="stat-card__value num">{{ data.pending_orders }}</span>
          <span class="stat-card__hint">{{ t('admin.manageOrders') }}</span>
        </RouterLink>
        <RouterLink class="stat-card stat-card--accent" to="/admin/builds?tab=requests&request_status=new">
          <span class="stat-card__label">{{ t('admin.newRequestsAllTime') }}</span>
          <span class="stat-card__value num">{{ data.pending_build_requests }}</span>
          <span class="stat-card__hint">{{ t('admin.viewRequests') }}</span>
        </RouterLink>
      </div>

      <div class="admin-grid-2">
        <section class="card">
          <div class="card__head">
            <h2 class="h4 mb-0">{{ t('admin.latestOrders') }}</h2>
            <RouterLink class="link text-xs" to="/admin/orders">{{ t('common.viewAll') }}</RouterLink>
          </div>
          <div class="table-wrap">
            <table v-if="data.latest_orders.length" class="table table--dense">
              <thead>
                <tr>
                  <th>{{ t('admin.orderNumber') }}</th>
                  <th>{{ t('admin.orderCustomer') }}</th>
                  <th>{{ t('admin.orderTotal') }}</th>
                  <th>{{ t('admin.orderStatus') }}</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="o in data.latest_orders" :key="o.id">
                  <td><span class="mono">{{ o.order_number }}</span></td>
                  <td>{{ o.customer_name }}</td>
                  <td><Price :value="o.total_egp" /></td>
                  <td><StatusBadge kind="order" :value="o.status" /></td>
                  <td class="text-end"><RouterLink class="link text-xs" :to="`/admin/orders/${o.id}`">{{ t('common.details') }}</RouterLink></td>
                </tr>
              </tbody>
            </table>
            <div v-else class="card__body text-sm muted">{{ t('admin.latestOrdersEmpty') }}</div>
          </div>
        </section>

        <section class="card">
          <div class="card__head">
            <h2 class="h4 mb-0">{{ t('admin.lowStock') }}</h2>
            <RouterLink class="link text-xs" :to="{ path: '/admin/products', query: { low_stock: '1' } }">{{ t('common.viewAll') }}</RouterLink>
          </div>
          <div class="table-wrap">
            <table v-if="data.low_stock.length" class="table table--dense">
              <thead>
                <tr>
                  <th>{{ t('admin.product') }}</th>
                  <th>{{ t('admin.sku') }}</th>
                  <th>{{ t('admin.stockCol') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="p in data.low_stock" :key="p.id">
                  <td><RouterLink class="link" :to="`/admin/products/${p.id}/edit`">{{ p.name }}</RouterLink></td>
                  <td><span class="mono">{{ p.sku || '—' }}</span></td>
                  <td><span class="badge badge--out">{{ p.stock_quantity }}</span></td>
                </tr>
              </tbody>
            </table>
            <div v-else class="card__body text-sm muted row">
              <Icon name="check" :size="18" class="text-ok" />
              <span>{{ t('admin.lowStockEmpty') }}</span>
            </div>
          </div>
        </section>
      </div>

      <div class="admin-grid-2">
        <section class="card">
          <div class="card__head">
            <h2 class="h4 mb-0">{{ t('admin.bestSellers') }}</h2>
          </div>
          <div class="table-wrap">
            <table v-if="data.best_sellers.length" class="table table--dense">
              <thead>
                <tr>
                  <th>{{ t('admin.product') }}</th>
                  <th>{{ t('admin.sku') }}</th>
                  <th>{{ t('admin.sold') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in data.best_sellers" :key="item.product_id">
                  <td>{{ item.name }}</td>
                  <td><span class="mono">{{ item.sku || '—' }}</span></td>
                  <td><span class="num">{{ item.sold }}</span></td>
                </tr>
              </tbody>
            </table>
            <div v-else class="card__body text-sm muted">{{ t('admin.bestSellersEmpty') }}</div>
          </div>
        </section>

        <section class="card">
          <div class="card__head">
            <h2 class="h4 mb-0">{{ t('admin.quickActions') }}</h2>
          </div>
          <div class="card__body">
            <div class="row">
              <RouterLink class="btn btn--outline btn--sm" to="/admin/products"><Icon name="box" :size="18" />{{ t('admin.manageProducts') }}</RouterLink>
              <RouterLink class="btn btn--outline btn--sm" to="/admin/orders"><Icon name="receipt" :size="18" />{{ t('admin.manageOrders') }}</RouterLink>
              <RouterLink class="btn btn--outline btn--sm" to="/admin/builds"><Icon name="layers" :size="18" />{{ t('admin.manageBuilds') }}</RouterLink>
              <RouterLink class="btn btn--outline btn--sm" to="/admin/builds?tab=requests"><Icon name="wrench" :size="18" />{{ t('admin.viewRequests') }}</RouterLink>
            </div>
          </div>
        </section>
      </div>
    </template>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api, { apiError } from '@/api'
import { t } from '@/i18n'
import { user } from '@/stores/auth'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Icon from '@/components/Icon.vue'

const loading = ref(true)
const error = ref('')
const data = reactive({
  today_orders: 0, today_revenue_egp: '0.00', month_revenue_egp: '0.00',
  pending_orders: 0, pending_build_requests: 0,
  low_stock: [], best_sellers: [], latest_orders: [],
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await api.get('/api/admin/dashboard')
    Object.assign(data, res.data)
  } catch (e) {
    error.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>
