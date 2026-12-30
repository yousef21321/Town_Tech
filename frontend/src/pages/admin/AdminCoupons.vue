<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.coupons') }}</h1>
        <p>{{ t('admin.couponsSub') }}</p>
      </div>
      <div class="page-head__actions">
        <button type="button" class="btn btn--primary" @click="openCreate">
          <Icon name="plus" :size="18" />
          {{ t('admin.newCoupon') }}
        </button>
      </div>
    </div>

    <div class="card">
      <div class="card__body stack stack--sm">
        <div class="admin-filters">
          <form class="search" role="search" @submit.prevent="applyFilters">
            <span class="search__icon"><Icon name="search" :size="18" /></span>
            <input v-model.trim="filters.q" class="input" type="search" :placeholder="t('admin.searchCoupons')" :aria-label="t('common.search')" />
          </form>
          <select v-model="filters.active" class="select" :aria-label="t('common.status')" @change="applyFilters">
            <option value="">{{ t('admin.allStatuses') }}</option>
            <option value="1">{{ t('admin.couponActive') }}</option>
            <option value="0">{{ t('admin.couponInactive') }}</option>
          </select>
          <button type="button" class="btn btn--ghost btn--sm" @click="resetFilters">{{ t('common.reset') }}</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 5" :key="n" class="skeleton" style="block-size: 48px"></div>
      </div>
      <EmptyState
        v-else-if="!coupons.length"
        icon="tag"
        :title="t('admin.noCouponsTitle')"
        :text="t('admin.noCouponsText')"
      />
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>{{ t('admin.couponCode') }}</th>
              <th>{{ t('common.type') }}</th>
              <th>{{ t('admin.couponValue') }}</th>
              <th>{{ t('admin.couponUsage') }}</th>
              <th>{{ t('admin.couponPeriod') }}</th>
              <th>{{ t('common.status') }}</th>
              <th class="text-end">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in coupons" :key="c.id">
              <td>
                <div class="cell-main__title mono">{{ c.code }}</div>
                <div class="cell-main__meta text-xs muted">{{ c.description || '—' }}</div>
              </td>
              <td>{{ typeLabel(c.type) }}</td>
              <td>{{ valueLabel(c) }}</td>
              <td><span class="num">{{ c.used_count }}</span> / <span class="num">{{ c.usage_limit_total ?? '∞' }}</span></td>
              <td class="text-xs muted">
                <div>{{ c.starts_at ? formatDate(c.starts_at, locale) : t('admin.couponStartsNow') }}</div>
                <div>{{ c.ends_at ? formatDate(c.ends_at, locale) : t('admin.couponNoExpiry') }}</div>
              </td>
              <td>
                <button type="button" class="btn btn--sm" :class="c.is_active ? 'btn--ghost' : 'btn--outline'" @click="toggle(c)">
                  {{ c.is_active ? t('admin.couponActive') : t('admin.couponInactive') }}
                </button>
              </td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="openUsage(c)">{{ t('admin.couponUsage') }}</button>
                  <button type="button" class="btn btn--outline btn--sm" @click="openEdit(c)">{{ t('common.edit') }}</button>
                  <button type="button" class="btn btn--danger btn--sm" @click="removeCoupon(c)">{{ t('common.delete') }}</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <Pagination :meta="pagination" @change="setPage" />

    <!-- Editor -->
    <AppModal :open="modal.open" :title="modal.id ? t('admin.editCoupon') : t('admin.newCoupon')" size="lg" @close="modal.open = false">
      <div class="stack">
        <div class="form-grid">
          <label class="field">
            <span class="label">{{ t('admin.couponCode') }}</span>
            <input v-model.trim="modal.form.code" class="input" :class="{ 'input--error': modal.errors.code }" type="text" dir="ltr" placeholder="SAVE10" />
            <span v-if="modal.errors.code" class="help help--error">{{ modal.errors.code }}</span>
          </label>
          <label class="field">
            <span class="label">{{ t('common.type') }}</span>
            <select v-model="modal.form.type" class="select">
              <option value="percent">{{ t('admin.couponTypePercent') }}</option>
              <option value="fixed">{{ t('admin.couponTypeFixed') }}</option>
              <option value="free_shipping">{{ t('admin.couponTypeFreeShipping') }}</option>
            </select>
          </label>
          <label v-if="modal.form.type !== 'free_shipping'" class="field">
            <span class="label">{{ modal.form.type === 'percent' ? t('admin.couponPercent') : t('admin.couponAmount') }}</span>
            <input v-model="modal.form.value" class="input" :class="{ 'input--error': modal.errors.value }" type="number" min="0" step="0.01" dir="ltr" />
            <span v-if="modal.errors.value" class="help help--error">{{ modal.errors.value }}</span>
          </label>
          <label class="field">
            <span class="label">{{ t('admin.couponMinOrder') }}</span>
            <input v-model="modal.form.min_order_total" class="input" type="number" min="0" step="0.01" dir="ltr" />
          </label>
          <label v-if="modal.form.type === 'percent'" class="field">
            <span class="label">{{ t('admin.couponMaxDiscount') }}</span>
            <input v-model="modal.form.max_discount" class="input" type="number" min="0" step="0.01" dir="ltr" />
          </label>
          <label class="field">
            <span class="label">{{ t('admin.couponStartsAt') }}</span>
            <input v-model="modal.form.starts_at" class="input" type="datetime-local" />
          </label>
          <label class="field">
            <span class="label">{{ t('admin.couponEndsAt') }}</span>
            <input v-model="modal.form.ends_at" class="input" :class="{ 'input--error': modal.errors.ends_at }" type="datetime-local" />
            <span v-if="modal.errors.ends_at" class="help help--error">{{ modal.errors.ends_at }}</span>
          </label>
          <label class="field">
            <span class="label">{{ t('admin.couponUsageLimitTotal') }}</span>
            <input v-model="modal.form.usage_limit_total" class="input" type="number" min="1" step="1" dir="ltr" />
          </label>
          <label class="field">
            <span class="label">{{ t('admin.couponUsageLimitPerUser') }}</span>
            <input v-model="modal.form.usage_limit_per_user" class="input" type="number" min="1" step="1" dir="ltr" />
          </label>
          <label class="field">
            <span class="label">{{ t('admin.couponAppliesTo') }}</span>
            <select v-model="modal.form.applies_to" class="select">
              <option value="all">{{ t('admin.couponAppliesAll') }}</option>
              <option value="categories">{{ t('admin.couponAppliesCategories') }}</option>
              <option value="products">{{ t('admin.couponAppliesProducts') }}</option>
            </select>
          </label>
          <label class="field field--full">
            <span class="label">{{ t('admin.couponDescription') }}</span>
            <input v-model.trim="modal.form.description" class="input" type="text" />
          </label>
          <div class="field field--full">
            <label class="check-row">
              <input type="checkbox" v-model="modal.form.is_active" />
              <span class="text-sm">{{ t('admin.couponActive') }}</span>
            </label>
          </div>
        </div>

        <div v-if="modal.form.applies_to === 'categories'" class="field">
          <span class="label">{{ t('admin.couponCategories') }}</span>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:6px;max-height:220px;overflow:auto;padding:8px;border:1px solid var(--border,#e5e7eb);border-radius:8px">
            <label v-for="cat in categories" :key="cat.id" style="display:flex;gap:8px;align-items:center">
              <input type="checkbox" :value="cat.id" v-model="modal.form.category_ids" />
              <span>{{ localized(cat, 'name') }}</span>
            </label>
          </div>
          <span v-if="modal.errors.category_ids" class="help help--error">{{ modal.errors.category_ids }}</span>
        </div>

        <div v-if="modal.form.applies_to === 'products'" class="field">
          <span class="label">{{ t('admin.couponProducts') }}</span>
          <input v-model.trim="productSearch" class="input" type="search" :placeholder="t('admin.couponSearchProducts')" @input="searchProducts" />
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:6px;max-height:220px;overflow:auto;padding:8px;border:1px solid var(--border,#e5e7eb);border-radius:8px;margin-top:8px">
            <label v-for="p in productOptions" :key="p.id" style="display:flex;gap:8px;align-items:center">
              <input type="checkbox" :value="p.id" v-model="modal.form.product_ids" />
              <span>{{ localized(p, 'name') }}</span>
            </label>
          </div>
          <div class="text-xs muted" style="margin-top:6px">{{ t('admin.couponSelectedCount', { count: modal.form.product_ids.length }) }}</div>
          <span v-if="modal.errors.product_ids" class="help help--error">{{ modal.errors.product_ids }}</span>
        </div>

        <p v-if="modal.errors.general" class="alert alert--error">{{ modal.errors.general }}</p>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" @click="modal.open = false">{{ t('common.cancel') }}</button>
        <button type="button" class="btn btn--primary" :disabled="modal.saving" @click="saveCoupon">
          {{ modal.saving ? t('common.saving') : t('common.save') }}
        </button>
      </template>
    </AppModal>

    <!-- Usage -->
    <AppModal :open="usageModal.open" :title="t('admin.couponUsageTitle', { code: usageModal.coupon?.code || '' })" size="lg" @close="usageModal.open = false">
      <div v-if="usageModal.loading" class="stack"><div v-for="n in 4" :key="n" class="skeleton" style="block-size:40px"></div></div>
      <div v-else class="stack">
        <div class="admin-filters">
          <div class="card" style="padding:12px">
            <div class="text-xs muted">{{ t('admin.couponUsageCount') }}</div>
            <div class="num" style="font-size:20px;font-weight:700">{{ usageModal.summary.count || 0 }}</div>
          </div>
          <div class="card" style="padding:12px">
            <div class="text-xs muted">{{ t('admin.couponTotalDiscount') }}</div>
            <div style="font-size:20px;font-weight:700">{{ usageModal.summary.total_discount_egp || '0.00' }} {{ t('common.currency') }}</div>
          </div>
        </div>
        <EmptyState v-if="!usageModal.rows.length" icon="receipt" :title="t('admin.couponNoUsage')" text="" />
        <div v-else class="table-wrap">
          <table class="table table--dense">
            <thead>
              <tr>
                <th>{{ t('common.order') }}</th>
                <th>{{ t('common.customer') }}</th>
                <th>{{ t('admin.couponDiscount') }}</th>
                <th>{{ t('admin.couponOrderTotal') }}</th>
                <th>{{ t('common.date') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in usageModal.rows" :key="r.id">
                <td><RouterLink class="link mono" :to="`/admin/orders/${r.order_id}`" @click="usageModal.open=false">#{{ r.order_number }}</RouterLink></td>
                <td>{{ r.customer_name || r.user_name || '—' }}<div class="text-xs muted num" dir="ltr">{{ r.customer_phone }}</div></td>
                <td>{{ r.discount_amount }} {{ t('common.currency') }}</td>
                <td>{{ r.order_total_egp }} {{ t('common.currency') }}</td>
                <td class="text-xs muted">{{ formatDate(r.created_at, locale) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <template #foot><button type="button" class="btn btn--ghost" @click="usageModal.open=false">{{ t('common.close') }}</button></template>
    </AppModal>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api, { apiError, extractErrors } from '@/api'
import { localized, locale, t } from '@/i18n'
import { formatDate } from '@/utils/format'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import Pagination from '@/components/Pagination.vue'
import EmptyState from '@/components/EmptyState.vue'
import AppModal from '@/components/AppModal.vue'
import Icon from '@/components/Icon.vue'

const loading = ref(true)
const coupons = ref([])
const categories = ref([])
const productOptions = ref([])
const productSearch = ref('')
const pagination = reactive({ current_page: 1, last_page: 1 })
const filters = reactive({ q: '', active: '', page: 1 })
const modal = reactive({ open: false, id: null, saving: false, errors: {}, form: emptyForm() })
const usageModal = reactive({ open: false, loading: false, coupon: null, rows: [], summary: {} })

function emptyForm() {
  return { code: '', description: '', type: 'percent', value: '', min_order_total: '', max_discount: '', starts_at: '', ends_at: '', usage_limit_total: '', usage_limit_per_user: 1, applies_to: 'all', is_active: true, category_ids: [], product_ids: [] }
}
function typeLabel(type) {
  return ({
    percent: t('admin.couponTypePercent'),
    fixed: t('admin.couponTypeFixed'),
    free_shipping: t('admin.couponTypeFreeShipping'),
  })[type] || type
}
function valueLabel(c) {
  if (c.type === 'free_shipping') return t('admin.couponTypeFreeShipping')
  if (c.type === 'percent') return `${c.value}%`
  return `${c.value} ${t('common.currency')}`
}
function toLocalInput(v) {
  if (!v) return ''
  const d = new Date(v); if (isNaN(d.getTime())) return ''
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
}

async function load() {
  loading.value = true
  try {
    const params = { page: filters.page, per_page: 15 }
    if (filters.q) params.q = filters.q
    if (filters.active) params.active = filters.active
    const { data } = await api.get('/api/admin/coupons', { params })
    coupons.value = data.data || []
    pagination.current_page = data.current_page || 1
    pagination.last_page = data.last_page || 1
  } catch (e) {
    toastError(apiError(e, t('admin.couponLoadError')))
  } finally { loading.value = false }
}
function applyFilters() { filters.page = 1; load() }
function resetFilters() { filters.q = ''; filters.active = ''; filters.page = 1; load() }
function setPage(p) { filters.page = p; load() }

async function loadCategories() {
  try { const { data } = await api.get('/api/admin/categories'); categories.value = data.data || data || [] } catch (e) {}
}
async function searchProducts() {
  try {
    const { data } = await api.get('/api/admin/products', { params: { q: productSearch.value || undefined, per_page: 50 } })
    const list = (data.data || []).map((p) => ({ id: p.id, name: p.name, name_en: p.name_en || null }))
    // keep selected options visible
    const selected = productOptions.value.filter((p) => modal.form.product_ids.includes(p.id))
    const merged = [...selected]
    for (const p of list) if (!merged.find((x) => x.id === p.id)) merged.push(p)
    productOptions.value = merged
  } catch (e) {}
}

function openCreate() { modal.id = null; modal.form = emptyForm(); modal.errors = {}; modal.open = true; searchProducts() }
function openEdit(c) {
  modal.id = c.id
  modal.form = {
    code: c.code, description: c.description || '', type: c.type, value: c.value, min_order_total: c.min_order_total || '',
    max_discount: c.max_discount || '', starts_at: toLocalInput(c.starts_at), ends_at: toLocalInput(c.ends_at),
    usage_limit_total: c.usage_limit_total || '', usage_limit_per_user: c.usage_limit_per_user ?? 1,
    applies_to: c.applies_to || 'all', is_active: !!c.is_active,
    category_ids: [...(c.category_ids || [])], product_ids: [...(c.product_ids || [])],
  }
  // seed product options with selected
  productOptions.value = (c.products || []).map((p) => ({ id: p.id, name: p.name, name_en: p.name_en || null }))
  modal.errors = {}; modal.open = true; searchProducts()
}

async function saveCoupon() {
  modal.saving = true; modal.errors = {}
  try {
    const f = modal.form
    const payload = {
      code: f.code, description: f.description || null, type: f.type,
      value: f.type === 'free_shipping' ? 0 : (f.value === '' ? 0 : Number(f.value)),
      min_order_total: f.min_order_total === '' ? null : Number(f.min_order_total),
      max_discount: f.max_discount === '' ? null : Number(f.max_discount),
      starts_at: f.starts_at || null, ends_at: f.ends_at || null,
      usage_limit_total: f.usage_limit_total === '' ? null : Number(f.usage_limit_total),
      usage_limit_per_user: f.usage_limit_per_user === '' ? null : Number(f.usage_limit_per_user),
      applies_to: f.applies_to, is_active: !!f.is_active,
      category_ids: f.category_ids, product_ids: f.product_ids,
    }
    if (modal.id) {
      await api.put(`/api/admin/coupons/${modal.id}`, payload)
      toastOk(t('admin.couponSaved'))
    } else {
      await api.post('/api/admin/coupons', payload)
      toastOk(t('admin.couponCreated'))
    }
    modal.open = false; load()
  } catch (e) {
    modal.errors = extractErrors(e)
    if (!Object.keys(modal.errors).length) modal.errors.general = apiError(e, t('admin.couponSaveError'))
  } finally { modal.saving = false }
}

async function toggle(c) {
  try {
    await api.patch(`/api/admin/coupons/${c.id}/toggle`)
    toastOk(t('admin.couponUpdated'))
    load()
  } catch (e) { toastError(apiError(e, t('admin.couponUpdateError'))) }
}

async function removeCoupon(c) {
  const ok = await confirmDialog({
    title: t('admin.deleteCouponTitle'),
    message: t('admin.deleteCouponText', { code: c.code }),
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  try {
    await api.delete(`/api/admin/coupons/${c.id}`)
    toastOk(t('admin.couponDeleted'))
    load()
  } catch (e) { toastError(apiError(e, t('admin.couponDeleteError'))) }
}

async function openUsage(c) {
  usageModal.open = true; usageModal.loading = true; usageModal.coupon = c; usageModal.rows = []; usageModal.summary = {}
  try {
    const { data } = await api.get(`/api/admin/coupons/${c.id}/redemptions`)
    usageModal.rows = data.redemptions || []
    usageModal.summary = data.summary || {}
  } catch (e) { toastError(apiError(e, t('admin.couponUsageLoadError'))); usageModal.open = false }
  finally { usageModal.loading = false }
}

onMounted(async () => { await loadCategories(); await load() })
</script>
