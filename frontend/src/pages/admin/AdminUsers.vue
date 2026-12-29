<template>
  <div>
    <div class="page-head">
      <div>
        <h1>المستخدمون</h1>
        <p>إدارة حسابات العملاء وفريق الإدارة والصلاحيات.</p>
      </div>
      <div class="page-head__actions">
        <button type="button" class="btn btn--primary" @click="openCreate">إضافة مستخدم</button>
      </div>
    </div>

    <div class="card">
      <div class="card__body stack stack--sm">
        <div class="admin-filters">
          <form class="search" role="search" @submit.prevent="applyFilters">
            <span class="search__icon"><Icon name="search" :size="18" /></span>
            <input v-model.trim="filters.q" class="input" type="search" placeholder="ابحث بالاسم أو الموبايل أو البريد" aria-label="بحث" />
          </form>
          <select v-model="filters.role_id" class="select" aria-label="الدور" @change="applyFilters">
            <option value="">كل الأدوار</option>
            <option value="none">بدون دور (عميل)</option>
            <option v-for="r in roles" :key="r.id" :value="String(r.id)">{{ r.name }}</option>
          </select>
          <select v-model="filters.active" class="select" aria-label="الحالة" @change="applyFilters">
            <option value="">كل الحالات</option>
            <option value="1">مفعّل</option>
            <option value="0">موقوف</option>
          </select>
          <button type="button" class="btn btn--ghost btn--sm" @click="resetFilters">إعادة ضبط</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 6" :key="n" class="skeleton" style="block-size: 46px"></div>
      </div>
      <div v-else-if="error" class="card__body alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">إعادة المحاولة</button>
      </div>
      <EmptyState v-else-if="!users.length" icon="user" title="لا يوجد مستخدمون" text="لم يتم العثور على نتائج." />
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>المستخدم</th>
              <th>الموبايل</th>
              <th>الدور</th>
              <th>الحالة</th>
              <th>آخر دخول</th>
              <th class="text-end">إجراءات</th>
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
              <td>
                <span v-if="u.role_name" class="badge">{{ u.role_name }}</span>
                <span v-else class="muted text-xs">عميل</span>
              </td>
              <td><StatusBadge kind="active" :value="u.is_active ? '1' : '0'" /></td>
              <td class="text-xs muted">{{ formatDate(u.last_login_at, locale) || '—' }}</td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="openEdit(u)">تعديل</button>
                  <button type="button" class="btn btn--outline btn--sm" @click="openPassword(u)">كلمة المرور</button>
                  <button type="button" class="btn btn--outline btn--sm" :disabled="!canImpersonate(u)" @click="doImpersonate(u)">الدخول كالمستخدم</button>
                  <button
                    type="button"
                    class="btn btn--sm"
                    :class="u.is_active ? 'btn--danger' : 'btn--primary'"
                    :disabled="busyId === u.id || !canToggle(u)"
                    @click="toggleActive(u)"
                  >
                    {{ u.is_active ? 'تعطيل الحساب' : 'تفعيل الحساب' }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <Pagination :meta="pagination" @change="setPage" />

    <!-- Create / Edit -->
    <AppModal :open="formModal.open" :title="formModal.id ? 'تعديل المستخدم' : 'إضافة مستخدم'" size="md" @close="formModal.open = false">
      <div class="stack">
        <label class="field">
          <span class="field__label">الاسم</span>
          <input v-model.trim="formModal.form.name" class="input" type="text" />
          <span v-if="formModal.errors.name" class="field__error">{{ formModal.errors.name }}</span>
        </label>
        <label class="field">
          <span class="field__label">رقم الموبايل</span>
          <input v-model.trim="formModal.form.phone" class="input" type="text" dir="ltr" />
          <span v-if="formModal.errors.phone" class="field__error">{{ formModal.errors.phone }}</span>
        </label>
        <label class="field">
          <span class="field__label">البريد الإلكتروني (اختياري)</span>
          <input v-model.trim="formModal.form.email" class="input" type="email" dir="ltr" />
          <span v-if="formModal.errors.email" class="field__error">{{ formModal.errors.email }}</span>
        </label>
        <label class="field">
          <span class="field__label">الدور</span>
          <select v-model="formModal.form.role_id" class="select">
            <option value="">بدون دور (عميل)</option>
            <option v-for="r in assignableRoles" :key="r.id" :value="String(r.id)">{{ r.name }}</option>
          </select>
          <span v-if="formModal.errors.role_id" class="field__error">{{ formModal.errors.role_id }}</span>
        </label>
        <template v-if="!formModal.id">
          <label class="field">
            <span class="field__label">كلمة المرور</span>
            <input v-model="formModal.form.password" class="input" type="password" autocomplete="new-password" />
            <span v-if="formModal.errors.password" class="field__error">{{ formModal.errors.password }}</span>
          </label>
          <label class="field">
            <span class="field__label">تأكيد كلمة المرور</span>
            <input v-model="formModal.form.password_confirmation" class="input" type="password" autocomplete="new-password" />
          </label>
        </template>
        <p v-if="formModal.errors.general" class="alert alert--error">{{ formModal.errors.general }}</p>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" @click="formModal.open = false">إلغاء</button>
        <button type="button" class="btn btn--primary" :disabled="formModal.saving" @click="saveUser">{{ formModal.saving ? 'جارٍ الحفظ...' : 'حفظ' }}</button>
      </template>
    </AppModal>

    <!-- Password -->
    <AppModal :open="pwModal.open" title="تغيير كلمة المرور" size="sm" @close="pwModal.open = false">
      <div class="stack">
        <p class="muted text-sm">سيتم تسجيل خروج المستخدم من جميع الجلسات بعد تغيير كلمة المرور.</p>
        <label class="field">
          <span class="field__label">كلمة المرور الجديدة</span>
          <input v-model="pwModal.password" class="input" type="password" autocomplete="new-password" />
        </label>
        <label class="field">
          <span class="field__label">تأكيد كلمة المرور</span>
          <input v-model="pwModal.password_confirmation" class="input" type="password" autocomplete="new-password" />
        </label>
        <p v-if="pwModal.error" class="alert alert--error">{{ pwModal.error }}</p>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" @click="pwModal.open = false">إلغاء</button>
        <button type="button" class="btn btn--primary" :disabled="pwModal.saving" @click="savePassword">{{ pwModal.saving ? 'جارٍ الحفظ...' : 'تغيير كلمة المرور' }}</button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { apiError, extractErrors } from '@/api'
import { locale } from '@/i18n'
import { formatDate } from '@/utils/format'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import { user as me, can, isSuperAdmin, impersonateUser } from '@/stores/auth'
import StatusBadge from '@/components/StatusBadge.vue'
import Pagination from '@/components/Pagination.vue'
import EmptyState from '@/components/EmptyState.vue'
import AppModal from '@/components/AppModal.vue'
import Icon from '@/components/Icon.vue'

const router = useRouter()
const loading = ref(true)
const error = ref('')
const users = ref([])
const roles = ref([])
const busyId = ref(null)
const pagination = reactive({ current_page: 1, last_page: 1 })
const filters = reactive({ q: '', active: '', role_id: '', page: 1 })

const formModal = reactive({
  open: false, id: null, saving: false,
  form: { name: '', phone: '', email: '', role_id: '', password: '', password_confirmation: '' },
  errors: {},
})
const pwModal = reactive({ open: false, id: null, password: '', password_confirmation: '', saving: false, error: '' })

const assignableRoles = computed(() => {
  if (isSuperAdmin.value) return roles.value
  return roles.value.filter((r) => r.slug !== 'super_admin')
})

async function loadRoles() {
  try {
    const { data } = await api.get('/api/admin/roles')
    roles.value = data.data || []
  } catch (e) { /* ignore */ }
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const params = { page: filters.page, per_page: 15 }
    if (filters.q) params.q = filters.q
    if (filters.active) params.active = filters.active
    if (filters.role_id === 'none') params.no_role = '1'
    else if (filters.role_id) params.role_id = filters.role_id
    const { data } = await api.get('/api/admin/users', { params })
    users.value = data.data || []
    pagination.current_page = data.current_page || 1
    pagination.last_page = data.last_page || 1
  } catch (e) {
    error.value = apiError(e, 'تعذر تحميل المستخدمين.')
  } finally {
    loading.value = false
  }
}

function applyFilters() { filters.page = 1; load() }
function resetFilters() { filters.q = ''; filters.active = ''; filters.role_id = ''; filters.page = 1; load() }
function setPage(page) { filters.page = page; load() }

function canToggle(u) {
  if (!u) return false
  if (u.id === me.value?.id) return false
  if (u.is_super_admin && !isSuperAdmin.value) return false
  return true
}
function canImpersonate(u) {
  if (!can('users.manage')) return false
  if (!u || u.id === me.value?.id) return false
  if (u.is_super_admin) return false
  if (!u.is_active) return false
  return true
}

function openCreate() {
  formModal.id = null
  formModal.form = { name: '', phone: '', email: '', role_id: '', password: '', password_confirmation: '' }
  formModal.errors = {}
  formModal.open = true
}
function openEdit(u) {
  formModal.id = u.id
  formModal.form = { name: u.name || '', phone: u.phone || '', email: u.email || '', role_id: u.role_id ? String(u.role_id) : '', password: '', password_confirmation: '' }
  formModal.errors = {}
  formModal.open = true
}

async function saveUser() {
  formModal.saving = true
  formModal.errors = {}
  try {
    const payload = {
      name: formModal.form.name,
      phone: formModal.form.phone,
      email: formModal.form.email || null,
      role_id: formModal.form.role_id ? Number(formModal.form.role_id) : null,
    }
    if (!formModal.id) {
      payload.password = formModal.form.password
      payload.password_confirmation = formModal.form.password_confirmation
    }
    if (formModal.id) {
      const { data } = await api.put(`/api/admin/users/${formModal.id}`, payload)
      toastOk(data.message || 'تم الحفظ.')
    } else {
      const { data } = await api.post('/api/admin/users', payload)
      toastOk(data.message || 'تم إنشاء المستخدم.')
    }
    formModal.open = false
    load()
  } catch (e) {
    formModal.errors = extractErrors(e)
    if (!Object.keys(formModal.errors).length) formModal.errors.general = apiError(e, 'تعذر حفظ المستخدم.')
  } finally {
    formModal.saving = false
  }
}

function openPassword(u) {
  pwModal.id = u.id
  pwModal.password = ''
  pwModal.password_confirmation = ''
  pwModal.error = ''
  pwModal.open = true
}

async function savePassword() {
  pwModal.saving = true
  pwModal.error = ''
  try {
    const { data } = await api.post(`/api/admin/users/${pwModal.id}/password`, {
      password: pwModal.password,
      password_confirmation: pwModal.password_confirmation,
    })
    toastOk(data.message || 'تم تغيير كلمة المرور.')
    pwModal.open = false
  } catch (e) {
    pwModal.error = apiError(e, 'تعذر تغيير كلمة المرور.')
  } finally {
    pwModal.saving = false
  }
}

async function toggleActive(u) {
  if (busyId.value) return
  const ok = await confirmDialog({
    title: u.is_active ? 'تعطيل الحساب' : 'تفعيل الحساب',
    message: u.is_active ? `هل تريد تعطيل حساب ${u.name}؟ لن يتمكن من تسجيل الدخول.` : `هل تريد تفعيل حساب ${u.name}؟`,
    confirmLabel: u.is_active ? 'تعطيل الحساب' : 'تفعيل الحساب',
    cancelLabel: 'إلغاء',
    danger: u.is_active,
  })
  if (!ok) return
  busyId.value = u.id
  try {
    const { data } = await api.patch(`/api/admin/users/${u.id}/status`, { is_active: !u.is_active })
    u.is_active = data.user?.is_active ?? !u.is_active
    toastOk(data.message || 'تم التحديث.')
  } catch (e) {
    toastError(apiError(e, 'تعذر تحديث حالة المستخدم.'))
  } finally {
    busyId.value = null
  }
}

async function doImpersonate(u) {
  const ok = await confirmDialog({
    title: 'الدخول كالمستخدم',
    message: `ستدخل إلى المتجر بحساب ${u.name}. يمكنك الرجوع لحسابك من الشريط العلوي.`,
    confirmLabel: 'الدخول كالمستخدم',
    cancelLabel: 'إلغاء',
    danger: false,
  })
  if (!ok) return
  try {
    await impersonateUser(u.id)
    toastOk('تم الدخول كالمستخدم.')
    router.push('/')
  } catch (e) {
    toastError(apiError(e, 'تعذر الدخول كالمستخدم.'))
  }
}

onMounted(async () => {
  await loadRoles()
  await load()
})
</script>
