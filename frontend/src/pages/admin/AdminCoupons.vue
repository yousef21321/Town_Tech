<template>
  <div>
    <div class="page-head">
      <div>
        <h1>الكوبونات</h1>
        <p>إدارة أكواد الخصم وتتبع استخدامها.</p>
      </div>
      <div class="page-head__actions">
        <button type="button" class="btn btn--primary" @click="openCreate">إضافة كوبون</button>
      </div>
    </div>

    <div class="card">
      <div class="card__body stack stack--sm">
        <div class="admin-filters">
          <form class="search" role="search" @submit.prevent="applyFilters">
            <span class="search__icon"><Icon name="search" :size="18" /></span>
            <input v-model.trim="filters.q" class="input" type="search" placeholder="ابحث بالكود أو الوصف" />
          </form>
          <select v-model="filters.active" class="select" @change="applyFilters">
            <option value="">كل الحالات</option>
            <option value="1">مفعّل</option>
            <option value="0">غير مفعّل</option>
          </select>
          <button type="button" class="btn btn--ghost btn--sm" @click="resetFilters">إعادة ضبط</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 5" :key="n" class="skeleton" style="block-size: 48px"></div>
      </div>
      <EmptyState v-else-if="!coupons.length" icon="tag" title="لا توجد كوبونات" text="أضف أول كوبون." />
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>الكود</th>
              <th>النوع</th>
              <th>القيمة</th>
              <th>الاستخدام</th>
              <th>الفترة</th>
              <th>الحالة</th>
              <th class="text-end">إجراءات</th>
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
                <div>{{ c.starts_at ? formatDate(c.starts_at, locale) : 'من الآن' }}</div>
                <div>{{ c.ends_at ? formatDate(c.ends_at, locale) : 'بدون انتهاء' }}</div>
              </td>
              <td>
                <button type="button" class="btn btn--sm" :class="c.is_active ? 'btn--ghost' : 'btn--outline'" @click="toggle(c)">
                  {{ c.is_active ? 'مفعّل' : 'غير مفعّل' }}
                </button>
              </td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="openUsage(c)">الاستخدام</button>
                  <button type="button" class="btn btn--outline btn--sm" @click="openEdit(c)">تعديل</button>
                  <button type="button" class="btn btn--danger btn--sm" @click="removeCoupon(c)">حذف</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <Pagination :meta="pagination" @change="setPage" />

    <!-- Editor -->
    <AppModal :open="modal.open" :title="modal.id ? 'تعديل الكوبون' : 'إضافة كوبون'" size="lg" @close="modal.open = false">
      <div class="stack">
        <div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
          <label class="field">
            <span class="field__label">الكود</span>
            <input v-model.trim="modal.form.code" class="input" type="text" dir="ltr" placeholder="SAVE10" />
            <span v-if="modal.errors.code" class="field__error">{{ modal.errors.code }}</span>
          </label>
          <label class="field">
            <span class="field__label">النوع</span>
            <select v-model="modal.form.type" class="select">
              <option value="percent">نسبة مئوية</option>
              <option value="fixed">مبلغ ثابت</option>
              <option value="free_shipping">شحن مجاني</option>
            </select>
          </label>
          <label class="field" v-if="modal.form.type !== 'free_shipping'">
            <span class="field__label">{{ modal.form.type === 'percent' ? 'النسبة (%)' : 'القيمة (ج.م)' }}</span>
            <input v-model="modal.form.value" class="input" type="number" min="0" step="0.01" dir="ltr" />
            <span v-if="modal.errors.value" class="field__error">{{ modal.errors.value }}</span>
          </label>
          <label class="field">
            <span class="field__label">الحد الأدنى للطلب (ج.م)</span>
            <input v-model="modal.form.min_order_total" class="input" type="number" min="0" step="0.01" dir="ltr" />
          </label>
          <label class="field" v-if="modal.form.type === 'percent'">
            <span class="field__label">أقصى خصم (ج.م)</span>
            <input v-model="modal.form.max_discount" class="input" type="number" min="0" step="0.01" dir="ltr" />
          </label>
          <label class="field">
            <span class="field__label">بداية الصلاحية</span>
            <input v-model="modal.form.starts_at" class="input" type="datetime-local" />
          </label>
          <label class="field">
            <span class="field__label">نهاية الصلاحية</span>
            <input v-model="modal.form.ends_at" class="input" type="datetime-local" />
            <span v-if="modal.errors.ends_at" class="field__error">{{ modal.errors.ends_at }}</span>
          </label>
          <label class="field">
            <span class="field__label">حد الاستخدام الكلي</span>
            <input v-model="modal.form.usage_limit_total" class="input" type="number" min="1" step="1" dir="ltr" />
          </label>
          <label class="field">
            <span class="field__label">حد الاستخدام لكل عميل</span>
            <input v-model="modal.form.usage_limit_per_user" class="input" type="number" min="1" step="1" dir="ltr" />
          </label>
          <label class="field">
            <span class="field__label">ينطبق على</span>
            <select v-model="modal.form.applies_to" class="select">
              <option value="all">كل المنتجات</option>
              <option value="categories">أقسام محددة</option>
              <option value="products">منتجات محددة</option>
            </select>
          </label>
        </div>

        <label class="field">
          <span class="field__label">الوصف (اختياري)</span>
          <input v-model.trim="modal.form.description" class="input" type="text" />
        </label>

        <label class="field" style="display:flex;align-items:center;gap:8px">
          <input type="checkbox" v-model="modal.form.is_active" />
          <span>مفعّل</span>
        </label>

        <div v-if="modal.form.applies_to === 'categories'" class="field">
          <span class="field__label">الأقسام</span>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:6px;max-height:220px;overflow:auto;padding:8px;border:1px solid var(--border,#e5e7eb);border-radius:8px">
            <label v-for="cat in categories" :key="cat.id" style="display:flex;gap:8px;align-items:center">
              <input type="checkbox" :value="cat.id" v-model="modal.form.category_ids" />
              <span>{{ cat.name }}</span>
            </label>
          </div>
          <span v-if="modal.errors.category_ids" class="field__error">{{ modal.errors.category_ids }}</span>
        </div>

        <div v-if="modal.form.applies_to === 'products'" class="field">
          <span class="field__label">المنتجات (اختر بالمعرّف أو ابحث)</span>
          <input v-model.trim="productSearch" class="input" type="search" placeholder="ابحث عن منتج..." @input="searchProducts" />
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:6px;max-height:220px;overflow:auto;padding:8px;border:1px solid var(--border,#e5e7eb);border-radius:8px;margin-top:8px">
            <label v-for="p in productOptions" :key="p.id" style="display:flex;gap:8px;align-items:center">
              <input type="checkbox" :value="p.id" v-model="modal.form.product_ids" />
              <span>{{ p.name }}</span>
            </label>
          </div>
          <div class="text-xs muted" style="margin-top:6px">المحدد: {{ modal.form.product_ids.length }}</div>
          <span v-if="modal.errors.product_ids" class="field__error">{{ modal.errors.product_ids }}</span>
        </div>

        <p v-if="modal.errors.general" class="alert alert--error">{{ modal.errors.general }}</p>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" @click="modal.open = false">إلغاء</button>
        <button type="button" class="btn btn--primary" :disabled="modal.saving" @click="saveCoupon">{{ modal.saving ? 'جارٍ الحفظ...' : 'حفظ' }}</button>
      </template>
    </AppModal>

    <!-- Usage -->
    <AppModal :open="usageModal.open" :title="`استخدام الكوبون ${usageModal.coupon?.code || ''}`" size="lg" @close="usageModal.open = false">
      <div v-if="usageModal.loading" class="stack"><div v-for="n in 4" :key="n" class="skeleton" style="block-size:40px"></div></div>
      <div v-else class="stack">
        <div class="admin-filters">
          <div class="card" style="padding:12px"><div class="text-xs muted">عدد مرات الاستخدام</div><div class="num" style="font-size:20px;font-weight:700">{{ usageModal.summary.count || 0 }}</div></div>
          <div class="card" style="padding:12px"><div class="text-xs muted">إجمالي الخصم</div><div style="font-size:20px;font-weight:700">{{ usageModal.summary.total_discount_egp || '0.00' }} ج.م</div></div>
        </div>
        <EmptyState v-if="!usageModal.rows.length" icon="receipt" title="لا يوجد استخدام بعد" text="" />
        <div v-else class="table-wrap">
          <table class="table table--dense">
            <thead><tr><th>الطلب</th><th>العميل</th><th>الخصم</th><th>إجمالي الطلب</th><th>التاريخ</th></tr></thead>
            <tbody>
              <tr v-for="r in usageModal.rows" :key="r.id">
                <td><RouterLink class="link mono" :to="`/admin/orders/${r.order_id}`" @click="usageModal.open=false">#{{ r.order_number }}</RouterLink></td>
                <td>{{ r.customer_name || r.user_name || '—' }}<div class="text-xs muted num" dir="ltr">{{ r.customer_phone }}</div></td>
                <td>{{ r.discount_amount }} ج.م</td>
                <td>{{ r.order_total_egp }} ج.م</td>
                <td class="text-xs muted">{{ formatDate(r.created_at, locale) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <template #foot><button type="button" class="btn btn--ghost" @click="usageModal.open=false">إغلاق</button></template>
    </AppModal>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api, { apiError, extractErrors } from '@/api'
import { locale } from '@/i18n'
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
function typeLabel(t) { return ({ percent: 'نسبة مئوية', fixed: 'مبلغ ثابت', free_shipping: 'شحن مجاني' })[t] || t }
function valueLabel(c) {
  if (c.type === 'free_shipping') return 'شحن مجاني'
  if (c.type === 'percent') return `${c.value}%`
  return `${c.value} ج.م`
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
    toastError(apiError(e, 'تعذر تحميل الكوبونات.'))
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
    const list = data.data || []
    // keep selected options visible
    const selected = productOptions.value.filter(p => modal.form.product_ids.includes(p.id))
    const merged = [...selected]
    for (const p of list) if (!merged.find(x => x.id === p.id)) merged.push({ id: p.id, name: p.name })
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
  productOptions.value = (c.products || []).map(p => ({ id: p.id, name: p.name }))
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
      const { data } = await api.put(`/api/admin/coupons/${modal.id}`, payload)
      toastOk(data.message || 'تم حفظ الكوبون.')
    } else {
      const { data } = await api.post('/api/admin/coupons', payload)
      toastOk(data.message || 'تم إنشاء الكوبون.')
    }
    modal.open = false; load()
  } catch (e) {
    modal.errors = extractErrors(e)
    if (!Object.keys(modal.errors).length) modal.errors.general = apiError(e, 'تعذر حفظ الكوبون.')
  } finally { modal.saving = false }
}

async function toggle(c) {
  try {
    const { data } = await api.patch(`/api/admin/coupons/${c.id}/toggle`)
    toastOk(data.message || 'تم التحديث.')
    load()
  } catch (e) { toastError(apiError(e, 'تعذر تحديث الكوبون.')) }
}

async function removeCoupon(c) {
  const ok = await confirmDialog({ title: 'حذف الكوبون', message: `هل تريد حذف الكوبون ${c.code}؟ (لا يمكن حذف كوبون تم استخدامه)`, confirmLabel: 'حذف', cancelLabel: 'إلغاء', danger: true })
  if (!ok) return
  try { const { data } = await api.delete(`/api/admin/coupons/${c.id}`); toastOk(data.message || 'تم الحذف.'); load() }
  catch (e) { toastError(apiError(e, 'تعذر حذف الكوبون.')) }
}

async function openUsage(c) {
  usageModal.open = true; usageModal.loading = true; usageModal.coupon = c; usageModal.rows = []; usageModal.summary = {}
  try {
    const { data } = await api.get(`/api/admin/coupons/${c.id}/redemptions`)
    usageModal.rows = data.redemptions || []
    usageModal.summary = data.summary || {}
  } catch (e) { toastError(apiError(e, 'تعذر تحميل الاستخدام.')); usageModal.open = false }
  finally { usageModal.loading = false }
}

onMounted(async () => { await loadCategories(); await load() })
</script>
