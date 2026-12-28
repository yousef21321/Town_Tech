<template>
  <div>
    <div class="page-head">
      <div>
        <h1>المنصات</h1>
        <p>إدارة منصات التجميع (AMD / Intel / ...) والسوكتات التابعة لكل منصة.</p>
      </div>
      <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
        <Icon name="plus" :size="18" />
        إضافة منصة
      </button>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 4" :key="n" class="skeleton" style="block-size: 48px"></div>
      </div>
      <div v-else-if="error" class="card__body alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">إعادة المحاولة</button>
      </div>
      <EmptyState v-else-if="!items.length" icon="cpu" title="لا توجد منصات" text="أضف منصة مثل AMD أو Intel وحدد السوكتات التابعة لها.">
        <button type="button" class="btn btn--primary" @click="openCreate">إضافة منصة</button>
      </EmptyState>
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>الاسم</th>
              <th>المعرف (slug)</th>
              <th>السوكتات</th>
              <th>الحالة</th>
              <th>الترتيب</th>
              <th class="text-end">إجراءات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in items" :key="p.id">
              <td>
                <div class="cell-main">
                  <span>
                    <span class="cell-main__title">{{ p.name }}</span>
                    <span v-if="p.name_en" class="cell-main__meta">{{ p.name_en }}</span>
                  </span>
                </div>
              </td>
              <td><span class="mono text-xs">{{ p.slug }}</span></td>
              <td>
                <div class="row" style="gap: var(--s-1); flex-wrap: wrap">
                  <span v-for="s in (p.sockets || [])" :key="s" class="badge">{{ s }}</span>
                  <span v-if="!(p.sockets || []).length" class="text-xs muted">—</span>
                </div>
              </td>
              <td>
                <span class="badge" :class="p.is_active ? 'badge--success' : 'badge--muted'">
                  {{ p.is_active ? 'مفعّلة' : 'معطّلة' }}
                </span>
              </td>
              <td><span class="num">{{ p.sort_order ?? 0 }}</span></td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="openEdit(p)">
                    <Icon name="edit" :size="16" />
                    تعديل
                  </button>
                  <button type="button" class="btn btn--danger btn--sm" :disabled="deletingId === p.id" @click="remove(p)">
                    <Icon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <AppModal :open="formOpen" :title="editing ? 'تعديل منصة' : 'إضافة منصة'" size="md" @close="closeForm">
      <div v-if="generalError" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ generalError }}</span>
      </div>
      <div class="form-grid">
        <div class="field">
          <label class="label" for="pl-name">اسم المنصة <span class="text-danger">*</span></label>
          <input id="pl-name" v-model.trim="form.name" class="input" :class="{ 'input--error': errors.name }" type="text" placeholder="مثال: AMD (Ryzen)" />
          <span v-if="errors.name" class="help help--error">{{ errors.name }}</span>
        </div>
        <div class="field">
          <label class="label" for="pl-name-en">الاسم بالإنجليزية</label>
          <input id="pl-name-en" v-model.trim="form.name_en" class="input" :class="{ 'input--error': errors.name_en }" type="text" dir="ltr" placeholder="AMD (Ryzen)" />
          <span v-if="errors.name_en" class="help help--error">{{ errors.name_en }}</span>
        </div>
        <div class="field">
          <label class="label" for="pl-slug">المعرف (slug) <span class="text-danger">*</span></label>
          <input id="pl-slug" v-model.trim="form.slug" class="input mono" :class="{ 'input--error': errors.slug }" type="text" dir="ltr" placeholder="amd" />
          <span v-if="errors.slug" class="help help--error">{{ errors.slug }}</span>
          <span v-else class="help">حروف إنجليزية صغيرة وأرقام وشرطات (مثال: amd, intel).</span>
        </div>
        <div class="field">
          <label class="label" for="pl-sort">الترتيب</label>
          <input id="pl-sort" v-model.number="form.sort_order" class="input" :class="{ 'input--error': errors.sort_order }" type="number" min="0" />
          <span v-if="errors.sort_order" class="help help--error">{{ errors.sort_order }}</span>
        </div>
        <div class="field field--full">
          <label class="label" for="pl-sockets">السوكتات التابعة للمنصة</label>
          <textarea id="pl-sockets" v-model="form.socketsText" class="textarea" :class="{ 'input--error': errors.sockets }" rows="3" dir="ltr" placeholder="AM4, AM5"></textarea>
          <span v-if="errors.sockets" class="help help--error">{{ errors.sockets }}</span>
          <span v-else class="help">اكتب السوكتات مفصولة بفاصلة أو سطر جديد (مثال: AM4, AM5). تُستخدم لمطابقة المعالج/المذربورد تلقائيًا.</span>
        </div>
        <div class="field field--full">
          <label class="check">
            <input v-model="form.is_active" type="checkbox" />
            <span>مفعّلة (تظهر في اختيار المنصة)</span>
          </label>
        </div>
      </div>

      <template #foot>
        <button type="button" class="btn btn--ghost" @click="closeForm">إلغاء</button>
        <button type="button" class="btn btn--primary" :disabled="saving" @click="save">
          <span v-if="saving" class="spinner" aria-hidden="true"></span>
          {{ saving ? 'جاري الحفظ...' : 'حفظ' }}
        </button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api, { apiError, extractErrors } from '@/api'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import AppModal from '@/components/AppModal.vue'
import EmptyState from '@/components/EmptyState.vue'
import Icon from '@/components/Icon.vue'

const items = ref([])
const loading = ref(true)
const error = ref('')
const formOpen = ref(false)
const editing = ref(null)
const saving = ref(false)
const deletingId = ref(null)
const generalError = ref('')
const errors = ref({})

const form = ref({
  name: '',
  name_en: '',
  slug: '',
  socketsText: '',
  is_active: true,
  sort_order: 0,
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/admin/platforms')
    items.value = Array.isArray(data?.data) ? data.data : (Array.isArray(data?.items) ? data.items : (Array.isArray(data) ? data : []))
  } catch (e) {
    error.value = apiError(e, 'تعذر تحميل المنصات.')
  } finally {
    loading.value = false
  }
}

function resetForm() {
  form.value = { name: '', name_en: '', slug: '', socketsText: '', is_active: true, sort_order: 0 }
  errors.value = {}
  generalError.value = ''
}

function openCreate() {
  editing.value = null
  resetForm()
  formOpen.value = true
}

function openEdit(p) {
  editing.value = p
  form.value = {
    name: p.name || '',
    name_en: p.name_en || '',
    slug: p.slug || '',
    socketsText: (p.sockets || []).join(', '),
    is_active: !!p.is_active,
    sort_order: p.sort_order ?? 0,
  }
  errors.value = {}
  generalError.value = ''
  formOpen.value = true
}

function closeForm() {
  if (saving.value) return
  formOpen.value = false
}

function payload() {
  return {
    name: form.value.name,
    name_en: form.value.name_en || null,
    slug: form.value.slug || null,
    sockets: form.value.socketsText,
    is_active: !!form.value.is_active,
    sort_order: Number(form.value.sort_order || 0),
  }
}

async function save() {
  saving.value = true
  errors.value = {}
  generalError.value = ''
  try {
    if (editing.value) {
      await api.put(`/api/admin/platforms/${editing.value.id}`, payload())
      toastOk('تم تحديث المنصة.')
    } else {
      await api.post('/api/admin/platforms', payload())
      toastOk('تمت إضافة المنصة.')
    }
    formOpen.value = false
    await load()
  } catch (e) {
    const map = extractErrors(e)
    if (map && typeof map === 'object') errors.value = map
    generalError.value = apiError(e, 'تعذر حفظ المنصة.')
  } finally {
    saving.value = false
  }
}

async function remove(p) {
  const ok = await confirmDialog({
    title: 'حذف المنصة',
    message: `حذف المنصة "${p.name}"؟ لو مستخدمة في منتجات/تجميعات الحذف هيتمنع.`,
    confirmLabel: 'حذف',
    cancelLabel: 'إلغاء',
    danger: true,
  })
  if (!ok) return
  deletingId.value = p.id
  try {
    await api.delete(`/api/admin/platforms/${p.id}`)
    toastOk('تم حذف المنصة.')
    await load()
  } catch (e) {
    toastError(apiError(e, 'تعذر حذف المنصة.'))
  } finally {
    deletingId.value = null
  }
}

onMounted(load)
</script>
