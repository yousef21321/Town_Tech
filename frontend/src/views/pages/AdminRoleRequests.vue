<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '@/api'
import { useToastStore } from '@/stores/toast'

const { t, locale } = useI18n()
const toast = useToastStore()
const rows = ref([])
const loading = ref(true)
const saving = ref(null)
const filter = ref('pending')
const error = ref('')
const isArabic = computed(() => locale.value === 'ar')

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/admin/role-change-requests', { params: filter.value ? { status: filter.value } : {} })
    rows.value = data.data || []
  } catch (e) {
    error.value = e.response?.data?.message || t('role_admin.load_error')
  } finally { loading.value = false }
}

async function review(item, action) {
  saving.value = item.id
  try {
    if (action === 'reject') {
      const note = window.prompt(t('role_admin.reject_prompt'))
      if (note === null) return
      await api.post(`/api/admin/role-change-requests/${item.id}/reject`, { review_note: note })
    } else {
      await api.post(`/api/admin/role-change-requests/${item.id}/approve`)
    }
    toast.success(t(action === 'approve' ? 'role_admin.approved_toast' : 'role_admin.rejected_toast'))
    await load()
  } catch (e) {
    toast.error(e.response?.data?.message || t('role_admin.action_error'))
  } finally { saving.value = null }
}

const roleName = (role) => role === 'industor' ? t('role_requests.industor') : t('role_requests.designer')
const dateLabel = (value) => value ? new Date(value).toLocaleString(isArabic.value ? 'ar-EG' : 'en-US', { dateStyle: 'medium', timeStyle: 'short' }) : '—'
onMounted(load)
</script>

<template>
  <div class="role-requests-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
      <div class="text-primary small fw-bold text-uppercase mb-1">{{ $t('role_admin.eyebrow') }}</div>
        <h2 class="fw-bold mb-1">{{ $t('role_admin.title') }}</h2>
        <p class="text-body-secondary mb-0">{{ $t('role_admin.subtitle') }}</p>
      </div>
      <div class="d-flex gap-2 align-items-center">
        <select v-model="filter" class="form-select" style="min-width: 150px" @change="load">
          <option value="pending">{{ $t('role_admin.pending') }}</option><option value="approved">{{ $t('role_admin.approved') }}</option><option value="rejected">{{ $t('role_admin.rejected') }}</option><option value="">{{ $t('role_admin.all') }}</option>
        </select>
        <CButton color="light" variant="outline" @click="load"><CIcon icon="cil-reload" /></CButton>
      </div>
    </div>
    <CAlert v-if="error" color="danger">{{ error }}</CAlert>
    <div v-if="loading" class="text-center py-5"><CSpinner color="primary" /></div>
    <div v-else-if="!rows.length" class="text-center bg-body rounded-4 border py-5 px-3">
      <CIcon icon="cil-check-circle" size="3xl" class="text-body-secondary mb-3" />
      <h5>{{ $t('role_admin.empty') }}</h5><p class="text-body-secondary mb-0">{{ $t('role_admin.empty_desc') }}</p>
    </div>
    <div v-else class="row g-3">
      <div v-for="item in rows" :key="item.id" class="col-12 col-xl-6">
        <CCard class="h-100 border-0 shadow-sm role-request-card">
          <CCardBody class="p-4">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
              <div class="d-flex gap-3 align-items-center">
                <div class="role-avatar">{{ item.user?.name?.slice(0, 1)?.toUpperCase() }}</div>
                <div><h5 class="mb-1 fw-bold">{{ item.user?.name }}</h5><div class="small text-body-secondary">{{ item.user?.email }}</div></div>
              </div>
              <CBadge :color="item.status === 'pending' ? 'warning' : item.status === 'approved' ? 'success' : 'danger'" class="text-capitalize">{{ $t(`role_requests.${item.status}`) }}</CBadge>
            </div>
            <div class="request-role-panel d-flex justify-content-between align-items-center rounded-3 p-3 mb-3">
              <div><div class="small text-body-secondary">{{ $t('role_requests.current_role') }}</div><strong>{{ item.current_role === 'user' ? $t('role_requests.regular_user') : roleName(item.current_role) }}</strong></div>
              <CIcon icon="cil-arrow-right" class="text-body-secondary" />
              <div class="text-end"><div class="small text-body-secondary">{{ $t('role_requests.requested_role') }}</div><strong class="text-primary">{{ roleName(item.requested_role) }}</strong></div>
            </div>
            <div class="small text-body-secondary mb-3">{{ $t('role_requests.submitted') }} · {{ dateLabel(item.created_at) }}</div>
              <div v-if="item.status === 'pending'" class="d-flex justify-content-end gap-2">
              <CButton color="danger" variant="outline" :disabled="saving === item.id" @click="review(item, 'reject')">{{ $t('role_admin.reject') }}</CButton>
              <CButton color="success" :disabled="saving === item.id" @click="review(item, 'approve')"><CSpinner v-if="saving === item.id" size="sm" class="me-1" />{{ $t('role_admin.approve') }}</CButton>
            </div>
            <div v-else-if="item.review_note" class="small text-body-secondary border-top pt-3">{{ item.review_note }}</div>
          </CCardBody>
        </CCard>
      </div>
    </div>
  </div>
</template>

<style scoped>
.role-request-card { border-radius: 16px; }
.role-avatar { display: grid; place-items: center; width: 46px; height: 46px; border-radius: 14px; background: linear-gradient(135deg,#E88900,#7a0d00); color: white; font-weight: 700; font-size: 1.1rem; }
.request-role-panel { background: var(--cui-tertiary-bg); }
</style>
