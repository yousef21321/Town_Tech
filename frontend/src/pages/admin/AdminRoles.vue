<template>
  <div>
    <div class="page-head">
      <div>
        <h1>الأدوار والصلاحيات</h1>
        <p>أنشئ أدوارًا وحدد صلاحيات كل دور بدقة.</p>
      </div>
      <div class="page-head__actions">
        <button type="button" class="btn btn--primary" @click="openCreate">إضافة دور</button>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 4" :key="n" class="skeleton" style="block-size: 52px"></div>
      </div>
      <EmptyState v-else-if="!roles.length" icon="user" title="لا توجد أدوار" text="أنشئ أول دور." />
      <div v-else class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>الدور</th>
              <th>المستخدمون</th>
              <th>الصلاحيات</th>
              <th class="text-end">إجراءات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in roles" :key="r.id">
              <td>
                <div class="cell-main__title">{{ r.name }}</div>
                <div class="cell-main__meta text-xs muted">{{ r.slug }} <span v-if="r.is_system">• دور أساسي</span></div>
              </td>
              <td><span class="num">{{ r.users_count }}</span></td>
              <td class="text-xs muted">{{ r.is_system && r.slug === 'super_admin' ? 'كل الصلاحيات' : (r.permissions?.length || 0) + ' صلاحية' }}</td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="openEdit(r)">تعديل</button>
                  <button type="button" class="btn btn--outline btn--sm" @click="duplicateRole(r)">نسخ</button>
                  <button type="button" class="btn btn--danger btn--sm" :disabled="r.is_system || r.users_count > 0" @click="removeRole(r)">حذف</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <AppModal :open="modal.open" :title="modal.id ? 'تعديل الدور' : 'إضافة دور'" size="lg" @close="modal.open = false">
      <div class="stack">
        <label class="field">
          <span class="field__label">اسم الدور (بالعربية)</span>
          <input v-model.trim="modal.form.name" class="input" type="text" :disabled="modal.isSuper" />
          <span v-if="modal.errors.name" class="field__error">{{ modal.errors.name }}</span>
        </label>

        <div v-if="modal.isSuper" class="alert alert--info">دور المدير العام له كل الصلاحيات ولا يمكن تعديله.</div>

        <div v-else class="stack stack--sm">
          <div class="text-sm muted">اختر الصلاحيات (يجب اختيار صلاحية واحدة على الأقل).</div>
          <div v-for="group in groups" :key="group.key" class="card" style="border:1px solid var(--border,#e5e7eb)">
            <div class="card__body" style="padding:12px">
              <label style="display:flex;align-items:center;gap:8px;font-weight:600;margin-bottom:8px">
                <input type="checkbox" :checked="isGroupAll(group)" @change="toggleGroup(group, $event.target.checked)" />
                <span>{{ group.group }}</span>
              </label>
              <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px">
                <label v-for="perm in group.items" :key="perm.key" style="display:flex;align-items:center;gap:8px">
                  <input type="checkbox" :value="perm.key" v-model="modal.form.permissions" />
                  <span>{{ perm.label }}</span>
                </label>
              </div>
            </div>
          </div>
          <span v-if="modal.errors.permissions" class="field__error">{{ modal.errors.permissions }}</span>
        </div>
        <p v-if="modal.errors.general" class="alert alert--error">{{ modal.errors.general }}</p>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" @click="modal.open = false">إلغاء</button>
        <button v-if="!modal.isSuper" type="button" class="btn btn--primary" :disabled="modal.saving" @click="saveRole">{{ modal.saving ? 'جارٍ الحفظ...' : 'حفظ' }}</button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api, { apiError, extractErrors } from '@/api'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import EmptyState from '@/components/EmptyState.vue'
import AppModal from '@/components/AppModal.vue'

const loading = ref(true)
const roles = ref([])
const groups = ref([])
const modal = reactive({ open: false, id: null, isSuper: false, saving: false, form: { name: '', permissions: [] }, errors: {} })

async function load() {
  loading.value = true
  try {
    const [rRes, pRes] = await Promise.all([api.get('/api/admin/roles'), api.get('/api/admin/permissions')])
    roles.value = rRes.data.data || []
    groups.value = pRes.data.groups || []
  } catch (e) {
    toastError(apiError(e, 'تعذر تحميل الأدوار.'))
  } finally {
    loading.value = false
  }
}

function openCreate() {
  modal.id = null; modal.isSuper = false
  modal.form = { name: '', permissions: [] }
  modal.errors = {}; modal.open = true
}
function openEdit(r) {
  modal.id = r.id; modal.isSuper = r.slug === 'super_admin'
  modal.form = { name: r.name, permissions: [...(r.permissions || [])] }
  modal.errors = {}; modal.open = true
}
function isGroupAll(group) {
  return group.items.every((p) => modal.form.permissions.includes(p.key))
}
function toggleGroup(group, checked) {
  const keys = group.items.map((p) => p.key)
  if (checked) {
    for (const k of keys) if (!modal.form.permissions.includes(k)) modal.form.permissions.push(k)
  } else {
    modal.form.permissions = modal.form.permissions.filter((k) => !keys.includes(k))
  }
}

async function saveRole() {
  modal.saving = true; modal.errors = {}
  try {
    const payload = { name: modal.form.name, permissions: modal.form.permissions }
    if (modal.id) {
      const { data } = await api.put(`/api/admin/roles/${modal.id}`, payload)
      toastOk(data.message || 'تم الحفظ.')
    } else {
      const { data } = await api.post('/api/admin/roles', payload)
      toastOk(data.message || 'تم إنشاء الدور.')
    }
    modal.open = false
    load()
  } catch (e) {
    modal.errors = extractErrors(e)
    if (!Object.keys(modal.errors).length) modal.errors.general = apiError(e, 'تعذر حفظ الدور.')
  } finally {
    modal.saving = false
  }
}

async function duplicateRole(r) {
  try {
    const { data } = await api.post(`/api/admin/roles/${r.id}/duplicate`)
    toastOk(data.message || 'تم نسخ الدور.')
    load()
  } catch (e) {
    toastError(apiError(e, 'تعذر نسخ الدور.'))
  }
}

async function removeRole(r) {
  const ok = await confirmDialog({ title: 'حذف الدور', message: `هل تريد حذف دور "${r.name}"؟`, confirmLabel: 'حذف', cancelLabel: 'إلغاء', danger: true })
  if (!ok) return
  try {
    const { data } = await api.delete(`/api/admin/roles/${r.id}`)
    toastOk(data.message || 'تم حذف الدور.')
    load()
  } catch (e) {
    toastError(apiError(e, 'تعذر حذف الدور.'))
  }
}

onMounted(load)
</script>
