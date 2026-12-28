<script setup>
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '@/api'
import { useToastStore } from '@/stores/toast'
import { dewarpQuadToCanvas, stitchPanelsToPngBlob } from '@/utils/perspectiveCrop'

const { locale } = useI18n()
const toast = useToastStore()
const isAr = computed(() => locale.value === 'ar')

const loading = ref(true)
const projects = ref([])
const catalog = ref([])
const quota = ref({ neurons_used: 0, neurons_limit: 9000, requests_count: 0 })
const settings = ref({
  retention_originals_days: 7,
  retention_previews_days: 30,
  retention_data_days: 90,
  free_regen_limit: 2,
  daily_neurons_limit: 9000,
})
const statusFilter = ref('')
const activeTab = ref('projects') // projects | cutouts | settings
const cutoutModal = ref(false)
const cutoutProd = ref(null)
const cutoutImageIdx = ref(0)
const cropImgEl = ref(null)
const cropStageRef = ref(null)
const quadCorners = ref([
  { x: 0.22, y: 0.18 }, // TL
  { x: 0.78, y: 0.18 }, // TR
  { x: 0.78, y: 0.78 }, // BR
  { x: 0.22, y: 0.78 }, // BL
])
const draggingCornerIdx = ref(null)
const capturedPanels = ref([]) // [{ canvas, thumbUrl }]
const panelGapRatio = ref(0.045)
const savingCutout = ref(false)

// Review Modal
const reviewModal = ref(false)
const activeProj = ref(null)
const editHotspots = ref([])
const quoteEdits = ref({ installation_price: 0, shipping_price: '', installation_status: 'not_selected' })
const depositSource = ref('تحويل بنكي / إنستا باي')
const saving = ref(false)

const cutoutsReadyCount = computed(() => catalog.value.filter(c => c.has_clean_cutout).length)
const cutoutsPct = computed(() => {
  const total = Math.max(1, catalog.value.length)
  return Math.round((cutoutsReadyCount.value / total) * 100)
})
const quotedProjectsCount = computed(() => projects.value.filter(p => ['quoted', 'deposit_paid', 'download_unlocked'].includes(p.status)).length)
const depositProjectsCount = computed(() => projects.value.filter(p => p.deposit_paid).length)

async function fetchAdminData() {
  loading.value = true
  try {
    const params = {}
    if (statusFilter.value) params.status = statusFilter.value
    const [{ data }, { data: presetData }] = await Promise.all([
      api.get('/api/admin/space-preview/projects', { params }),
      api.get('/api/space-preview/presets'),
    ])
    projects.value = data.projects?.data || []
    quota.value = data.quota || quota.value
    settings.value = data.settings || settings.value
    catalog.value = presetData.catalog || []
  } catch (e) {
    toast.error('Failed to load Space Preview admin data.')
  } finally {
    loading.value = false
  }
}

function openReview(proj) {
  activeProj.value = proj
  const c = proj.spaces?.[0]?.concept
  editHotspots.value = (c?.placements || []).map(p => ({
    id: p.id,
    product_id: p.product_id,
    x: Number(p.x),
    y: Number(p.y),
    w: Number(p.w),
    h: Number(p.h),
    quantity: Number(p.quantity || 1),
    selected: Boolean(p.selected && p.status !== 'removed'),
  }))
  quoteEdits.value = {
    installation_price: Number(proj.installation_price || 0),
    shipping_price: proj.shipping_price !== null ? proj.shipping_price : '',
    installation_status: proj.installation_status || 'not_selected',
  }
  reviewModal.value = true
}

function addHotspotRow() {
  if (!catalog.value.length) return
  editHotspots.value.push({
    id: null,
    product_id: catalog.value[0].id,
    x: 0.35,
    y: 0.25,
    w: 0.30,
    h: 0.30,
    quantity: 1,
    selected: true,
  })
}

async function saveHotspots() {
  const c = activeProj.value?.spaces?.[0]?.concept
  if (!c) return
  saving.value = true
  try {
    const { data } = await api.patch(`/api/admin/space-preview/concepts/${c.id}/hotspots`, {
      hotspots: editHotspots.value,
    })
    activeProj.value = data
    toast.success(isAr.value ? 'تم حفظ مواضع الإطارات وتحديث الإجمالي.' : 'Hotspots & totals updated.')
    fetchAdminData()
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to save hotspots.')
  } finally {
    saving.value = false
  }
}

async function approveConcept() {
  const c = activeProj.value?.spaces?.[0]?.concept
  if (!c) return
  await api.post(`/api/admin/space-preview/concepts/${c.id}/approve`)
  toast.success(isAr.value ? 'تم اعتماد المعاينة.' : 'Concept approved.')
  fetchAdminData()
}

async function rejectConcept() {
  const c = activeProj.value?.spaces?.[0]?.concept
  if (!c) return
  await api.post(`/api/admin/space-preview/concepts/${c.id}/reject`, { reason: 'Rejected by Admin' })
  toast.info(isAr.value ? 'تم رفض المعاينة.' : 'Concept rejected.')
  fetchAdminData()
}

async function saveQuotePricing() {
  if (!activeProj.value) return
  saving.value = true
  try {
    const payload = {
      installation_price: Number(quoteEdits.value.installation_price || 0),
      installation_status: quoteEdits.value.installation_status,
      shipping_price: quoteEdits.value.shipping_price === '' ? null : Number(quoteEdits.value.shipping_price),
    }
    const { data } = await api.patch(`/api/admin/space-preview/projects/${activeProj.value.id}/quote`, payload)
    activeProj.value = data
    toast.success(isAr.value ? 'تم تحديث عرض السعر بنجاح.' : 'Quote updated.')
    fetchAdminData()
  } finally {
    saving.value = false
  }
}

async function confirmDeposit() {
  if (!activeProj.value) return
  saving.value = true
  try {
    const { data } = await api.post(`/api/admin/space-preview/projects/${activeProj.value.id}/confirm-deposit`, {
      deposit_source: depositSource.value,
    })
    activeProj.value = data.project
    toast.success(data.message)
    fetchAdminData()
  } finally {
    saving.value = false
  }
}

async function revokeDeposit() {
  if (!activeProj.value) return
  saving.value = true
  try {
    const { data } = await api.post(`/api/admin/space-preview/projects/${activeProj.value.id}/revoke-deposit`, {
      reason: 'Deposit revoked by admin',
    })
    activeProj.value = data.project
    toast.info(data.message)
    fetchAdminData()
  } finally {
    saving.value = false
  }
}

async function saveSettings() {
  saving.value = true
  try {
    const { data } = await api.put('/api/admin/space-preview/settings', settings.value)
    settings.value = data
    toast.success(isAr.value ? 'تم حفظ إعدادات Space Preview بنجاح.' : 'Settings saved.')
  } finally {
    saving.value = false
  }
}

function resetQuadCorners() {
  quadCorners.value = [
    { x: 0.22, y: 0.18 },
    { x: 0.78, y: 0.18 },
    { x: 0.78, y: 0.78 },
    { x: 0.22, y: 0.78 },
  ]
}

function openCutoutEditor(prod) {
  cutoutProd.value = prod
  cutoutImageIdx.value = 0
  capturedPanels.value = []
  resetQuadCorners()
  cutoutModal.value = true
}

const quadPolygonPoints = computed(() =>
  quadCorners.value.map(c => `${(c.x * 100).toFixed(2)},${(c.y * 100).toFixed(2)}`).join(' ')
)

function onCornerPointerDown(idx, e) {
  draggingCornerIdx.value = idx
  if (e.currentTarget?.setPointerCapture && e.pointerId !== undefined) {
    try { e.currentTarget.setPointerCapture(e.pointerId) } catch (_) {}
  }
}

function onStageCropPointerMove(e) {
  if (draggingCornerIdx.value === null || !cropStageRef.value) return
  const r = cropStageRef.value.getBoundingClientRect()
  const nx = Math.max(0.01, Math.min(0.99, (e.clientX - r.left) / Math.max(1, r.width)))
  const ny = Math.max(0.01, Math.min(0.99, (e.clientY - r.top) / Math.max(1, r.height)))
  quadCorners.value[draggingCornerIdx.value] = { x: Number(nx.toFixed(4)), y: Number(ny.toFixed(4)) }
}

function onStageCropPointerUp() {
  draggingCornerIdx.value = null
}

function captureCurrentPanel() {
  const imgEl = cropImgEl.value
  if (!imgEl || !imgEl.naturalWidth) {
    toast.error('Image not loaded yet.')
    return
  }
  const canvas = dewarpQuadToCanvas(imgEl, quadCorners.value, 900)
  capturedPanels.value.push({
    canvas,
    thumbUrl: canvas.toDataURL('image/png'),
  })
  toast.success(isAr.value ? `تم التقاط وتعديل زاوية اللوحة رقم ${capturedPanels.value.length}!` : `Captured & straightened panel #${capturedPanels.value.length}!`)
}

function removeCapturedPanel(idx) {
  capturedPanels.value.splice(idx, 1)
}

async function saveCropCutout() {
  if (!cutoutProd.value) return
  const imgEl = cropImgEl.value
  if (!imgEl || !imgEl.naturalWidth) return
  savingCutout.value = true
  try {
    const panels = capturedPanels.value.length
      ? capturedPanels.value.map(p => p.canvas)
      : [dewarpQuadToCanvas(imgEl, quadCorners.value, 900)]
    const blob = await stitchPanelsToPngBlob(panels, panelGapRatio.value)
    const fd = new FormData()
    fd.append('cutout_file', blob, `product_${cutoutProd.value.id}.png`)
    const { data } = await api.post(`/api/admin/space-preview/products/${cutoutProd.value.id}/cutout`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    cutoutProd.value.cutout_url = data.cutout_url
    cutoutProd.value.has_clean_cutout = true
    cutoutModal.value = false
    toast.success(data.message)
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to save perspective cutout.')
  } finally {
    savingCutout.value = false
  }
}

async function uploadDirectCutout(e) {
  const file = e.target.files?.[0]
  if (!file || !cutoutProd.value) return
  savingCutout.value = true
  try {
    const fd = new FormData()
    fd.append('cutout_file', file)
    const { data } = await api.post(`/api/admin/space-preview/products/${cutoutProd.value.id}/cutout`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    cutoutProd.value.cutout_url = data.cutout_url
    cutoutProd.value.has_clean_cutout = true
    cutoutModal.value = false
    toast.success(data.message)
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to upload cutout.')
  } finally {
    savingCutout.value = false
  }
}

onMounted(fetchAdminData)
</script>

<template>
  <div class="admin-space-preview">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
      <div>
        <h3 class="fw-bold mb-1">{{ isAr ? 'إدارة معاينة المساحات (Space Preview)' : 'Space Preview Management' }}</h3>
        <p class="text-body-secondary small mb-0">{{ isAr ? 'مراجعة الصور، ضبط الـ Hotspots، اعتماد عروض الأسعار، وتأكيد العربون لفتح التحميل.' : 'Review concepts, adjust hotspots, manage quotes & deposit download gate.' }}</p>
      </div>
      <div class="d-flex gap-2">
        <CButton :color="activeTab === 'projects' ? 'primary' : 'secondary'" variant="outline" size="sm" @click="activeTab = 'projects'">
          {{ isAr ? 'المشاريع والطلبات' : 'Projects' }}
        </CButton>
        <CButton :color="activeTab === 'cutouts' ? 'primary' : 'secondary'" variant="outline" size="sm" @click="activeTab = 'cutouts'">
          {{ isAr ? 'قص صور المنتجات (Cutouts)' : 'Product Cutouts' }}
        </CButton>
        <CButton :color="activeTab === 'settings' ? 'primary' : 'secondary'" variant="outline" size="sm" @click="activeTab = 'settings'">
          {{ isAr ? 'الإعدادات والاحتفاظ' : 'Settings' }}
        </CButton>
      </div>
    </div>

    <!-- Cutouts Readiness & Projects Summary Strip -->
    <CRow class="g-3 mb-4">
      <CCol lg="6">
        <CCard class="border-0 shadow-sm rounded-4 h-100">
          <CCardBody class="py-3">
            <div class="d-flex justify-content-between align-items-center mb-2 small">
              <strong>{{ isAr ? 'تجهيز قص صور المنتجات (Cutouts):' : 'Product Cutouts Readiness:' }}</strong>
              <span class="fw-bold">{{ cutoutsReadyCount }} / {{ catalog.length }} ({{ cutoutsPct }}%)</span>
            </div>
            <CProgress :value="cutoutsPct" :color="cutoutsPct === 100 ? 'success' : 'primary'" height="8" />
          </CCardBody>
        </CCard>
      </CCol>
      <CCol sm="4" lg="2">
        <CCard class="border-0 shadow-sm rounded-4 h-100 text-center">
          <CCardBody class="py-3">
            <div class="fs-4 fw-bold text-primary">{{ projects.length }}</div>
            <small class="text-body-secondary">{{ isAr ? 'مشاريع المعاينة' : 'Previews' }}</small>
          </CCardBody>
        </CCard>
      </CCol>
      <CCol sm="4" lg="2">
        <CCard class="border-0 shadow-sm rounded-4 h-100 text-center">
          <CCardBody class="py-3">
            <div class="fs-4 fw-bold text-warning">{{ quotedProjectsCount }}</div>
            <small class="text-body-secondary">{{ isAr ? 'عروض أسعار' : 'Quotes' }}</small>
          </CCardBody>
        </CCard>
      </CCol>
      <CCol sm="4" lg="2">
        <CCard class="border-0 shadow-sm rounded-4 h-100 text-center">
          <CCardBody class="py-3">
            <div class="fs-4 fw-bold text-success">{{ depositProjectsCount }}</div>
            <small class="text-body-secondary">{{ isAr ? 'عربون مؤكد' : 'Deposits' }}</small>
          </CCardBody>
        </CCard>
      </CCol>
    </CRow>

    <!-- Projects Tab -->
    <CCard v-if="activeTab === 'projects'" class="border-0 shadow-sm rounded-4">
      <CCardBody>
        <div class="d-flex gap-2 mb-3">
          <select v-model="statusFilter" class="form-select form-select-sm" style="max-width: 220px;" @change="fetchAdminData">
            <option value="">{{ isAr ? 'كل الحالات' : 'All Statuses' }}</option>
            <option value="queued">queued</option>
            <option value="ready">ready</option>
            <option value="quoted">quoted</option>
            <option value="download_unlocked">download_unlocked</option>
            <option value="quota_wait">quota_wait</option>
            <option value="needs_review">needs_review</option>
          </select>
          <CButton size="sm" color="light" @click="fetchAdminData">{{ isAr ? 'تحديث' : 'Refresh' }}</CButton>
        </div>

        <div v-if="loading" class="text-center py-4"><CSpinner color="primary" /></div>
        <div v-else-if="!projects.length" class="text-center py-4 text-body-secondary">
          {{ isAr ? 'لا توجد طلبات معاينة حتى الآن.' : 'No space preview projects yet.' }}
        </div>
        <div v-else class="table-responsive">
          <table class="table table-hover align-middle small">
            <thead>
              <tr>
                <th>#</th>
                <th>{{ isAr ? 'المكان' : 'Place' }}</th>
                <th>{{ isAr ? 'العميل / واتساب' : 'Customer' }}</th>
                <th>{{ isAr ? 'الإجمالي' : 'Total' }}</th>
                <th>{{ isAr ? 'الحالة' : 'Status' }}</th>
                <th>{{ isAr ? 'تذكرة خاصة' : 'Ticket' }}</th>
                <th>{{ isAr ? 'العربون' : 'Deposit' }}</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in projects" :key="p.id">
                <td class="fw-bold">#{{ p.id }}</td>
                <td class="text-capitalize">{{ p.place_type }}</td>
                <td>
                  <div>{{ p.customer_name || '-' }}</div>
                  <small class="text-body-secondary">{{ p.customer_phone || '-' }}</small>
                </td>
                <td class="fw-bold">{{ p.total_egp }} EGP</td>
                <td><CBadge color="info">{{ p.status }}</CBadge></td>
                <td>
                  <router-link v-if="p.ticket_id" :to="`/tickets/${p.ticket_id}`" class="badge bg-dark text-decoration-none">#{{ p.ticket_id }}</router-link>
                  <span v-else class="text-body-secondary">-</span>
                </td>
                <td>
                  <CBadge :color="p.deposit_paid ? 'success' : 'secondary'">
                    {{ p.deposit_paid ? (isAr ? 'مدفوع / مفتوح' : 'Paid / Unlocked') : (isAr ? 'مغلق' : 'Locked') }}
                  </CBadge>
                </td>
                <td>
                  <CButton size="sm" color="primary" variant="outline" @click="openReview(p)">
                    {{ isAr ? 'مراجعة وإدارة' : 'Review' }}
                  </CButton>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </CCardBody>
    </CCard>

    <!-- Cutouts Tab -->
    <CCard v-else-if="activeTab === 'cutouts'" class="border-0 shadow-sm rounded-4">
      <CCardBody class="p-4">
        <h5 class="fw-bold mb-1">{{ isAr ? 'قص صور المنتجات للتركيب المباشر على الحائط' : 'Product Cutouts for Exact Wall Preview' }}</h5>
        <p class="small text-body-secondary mb-3">
          {{ isAr ? 'حدد مربع التابلوه فقط لكل منتج مرة واحدة (بدون الكنبة أو الخلفية) ليظهر على حائط العميل بنسبة 100% طبق الأصل.' : 'Crop just the artwork itself once per product (without sofa/room background) for pixel-exact wall placement.' }}
        </p>
        <div class="row g-3">
          <div v-for="prod in catalog" :key="prod.id" class="col-6 col-md-4 col-lg-3">
            <div class="border rounded-4 p-2 h-100 d-flex flex-column">
              <div class="position-relative mb-2" style="aspect-ratio: 4/3; background: #f3f4f6; border-radius: 10px; overflow: hidden;">
                <img v-if="prod.cutout_url" :src="prod.cutout_url" :alt="prod.name" style="width:100%; height:100%; object-fit:contain;" />
                <CBadge :color="prod.has_clean_cutout ? 'success' : 'warning'" class="position-absolute top-0 end-0 m-1">
                  {{ prod.has_clean_cutout ? (isAr ? 'مقصوص ✓' : 'Cropped ✓') : (isAr ? 'يحتاج قص' : 'Needs Crop') }}
                </CBadge>
              </div>
              <div class="fw-bold small text-truncate">{{ prod.name }}</div>
              <small class="text-body-secondary mb-2">{{ prod.dimensions }} · {{ prod.price_egp }} EGP</small>
              <CButton size="sm" color="primary" variant="outline" class="mt-auto rounded-pill" @click="openCutoutEditor(prod)">
                {{ isAr ? 'قص التابلوه الآن' : 'Crop Artwork' }}
              </CButton>
            </div>
          </div>
        </div>
      </CCardBody>
    </CCard>

    <!-- Settings Tab -->
    <CCard v-else class="border-0 shadow-sm rounded-4">
      <CCardBody class="p-4">
        <h5 class="fw-bold mb-3">{{ isAr ? 'إعدادات الاحتفاظ والحصة اليومية' : 'Retention & Quota Settings' }}</h5>
        <CRow class="g-3">
          <CCol md="4">
            <CFormInput v-model.number="settings.retention_originals_days" type="number" :label="isAr ? 'مدة حفظ الصور الأصلية (أيام)' : 'Original Photos Retention (days)'" />
          </CCol>
          <CCol md="4">
            <CFormInput v-model.number="settings.retention_previews_days" type="number" :label="isAr ? 'مدة حفظ صور المعاينة (أيام)' : 'Preview Images Retention (days)'" />
          </CCol>
          <CCol md="4">
            <CFormInput v-model.number="settings.retention_data_days" type="number" :label="isAr ? 'مدة حفظ بيانات المتابعة (أيام)' : 'Tracking Data Retention (days)'" />
          </CCol>
          <CCol md="6">
            <CFormInput v-model.number="settings.free_regen_limit" type="number" :label="isAr ? 'حد إعادة التوليد المجاني لكل طلب' : 'Free Regenerations Per Project'" />
          </CCol>
          <CCol md="6">
            <CFormInput v-model.number="settings.daily_neurons_limit" type="number" :label="isAr ? 'سقف الـ Neurons اليومي (حد أقصى 9800)' : 'Daily Neurons Cap (max 9800)'" />
          </CCol>
        </CRow>
        <CButton color="primary" class="mt-3 rounded-pill px-4" :disabled="saving" @click="saveSettings">
          {{ isAr ? 'حفظ الإعدادات' : 'Save Settings' }}
        </CButton>
      </CCardBody>
    </CCard>

    <!-- Admin Review Modal -->
    <CModal :visible="reviewModal" size="xl" @close="reviewModal = false">
      <CModalHeader>
        <CModalTitle v-if="activeProj">
          {{ isAr ? `مراجعة مشروع معاينة #${activeProj.id} (${activeProj.place_type})` : `Review Project #${activeProj.id}` }}
        </CModalTitle>
      </CModalHeader>
      <CModalBody v-if="activeProj">
        <CRow class="g-3 mb-3">
          <CCol md="6">
            <div class="small fw-bold mb-1">{{ isAr ? 'الصورة الأصلية (قبل):' : 'Original (Before):' }}</div>
            <img v-if="activeProj.spaces?.[0]?.primary_image_url" :src="activeProj.spaces[0].primary_image_url" class="img-fluid rounded-3 border" />
          </CCol>
          <CCol md="6">
            <div class="small fw-bold mb-1">{{ isAr ? 'الصورة المولّدة + الإطارات الخضراء (بعد):' : 'Generated + Hotspots (After):' }}</div>
            <div class="position-relative" v-if="activeProj.spaces?.[0]?.concept?.preview_image_url">
              <img :src="activeProj.spaces[0].concept.preview_image_url" class="img-fluid rounded-3 border w-100" />
              <div
                v-for="(hs, i) in editHotspots.filter(h => h.selected)"
                :key="i"
                class="sp-hotspot-box"
                :style="{ left: (hs.x*100)+'%', top: (hs.y*100)+'%', width: (hs.w*100)+'%', height: (hs.h*100)+'%' }"
              >
                <span class="sp-hotspot-pin">{{ i + 1 }}</span>
              </div>
            </div>
          </CCol>
        </CRow>

        <!-- Approve / Reject -->
        <div class="d-flex gap-2 mb-3">
          <CButton color="success" size="sm" @click="approveConcept">{{ isAr ? 'اعتماد الصورة' : 'Approve Concept' }}</CButton>
          <CButton color="danger" variant="outline" size="sm" @click="rejectConcept">{{ isAr ? 'رفض الصورة' : 'Reject Concept' }}</CButton>
          <a :href="`/space-preview?project=${activeProj.uuid}`" target="_blank" class="btn btn-sm btn-outline-primary ms-auto">
            {{ isAr ? 'فتح رابط العميل' : 'Open Customer Link' }}
          </a>
        </div>

        <!-- Hotspots Editor -->
        <div class="p-3 border rounded-3 mb-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="small">{{ isAr ? 'تعديل مواضع الإطارات الخضراء (Hotspots 0..1):' : 'Adjust Hotspots (normalized 0..1):' }}</strong>
            <CButton size="sm" color="secondary" variant="outline" @click="addHotspotRow">+ {{ isAr ? 'إضافة قطعة' : 'Add Piece' }}</CButton>
          </div>
          <div v-for="(hs, idx) in editHotspots" :key="idx" class="row g-2 align-items-center mb-2">
            <div class="col-md-4">
              <select v-model.number="hs.product_id" class="form-select form-select-sm">
                <option v-for="c in catalog" :key="c.id" :value="c.id">{{ c.name }} ({{ c.price_egp }} EGP)</option>
              </select>
            </div>
            <div class="col-2"><input v-model.number="hs.x" type="number" step="0.02" min="0" max="0.95" class="form-control form-control-sm" title="X" /></div>
            <div class="col-2"><input v-model.number="hs.y" type="number" step="0.02" min="0" max="0.95" class="form-control form-control-sm" title="Y" /></div>
            <div class="col-1"><input v-model.number="hs.w" type="number" step="0.02" min="0.05" max="0.95" class="form-control form-control-sm" title="W" /></div>
            <div class="col-1"><input v-model.number="hs.h" type="number" step="0.02" min="0.05" max="0.95" class="form-control form-control-sm" title="H" /></div>
            <div class="col-1"><input v-model.number="hs.quantity" type="number" min="1" class="form-control form-control-sm" title="Qty" /></div>
            <div class="col-1 text-center"><input v-model="hs.selected" type="checkbox" class="form-check-input" /></div>
          </div>
          <CButton size="sm" color="primary" :disabled="saving" @click="saveHotspots">{{ isAr ? 'حفظ المواضع وتحديث الإجمالي' : 'Save Hotspots' }}</CButton>
        </div>

        <!-- Quote & Deposit Gate -->
        <CRow class="g-3">
          <CCol md="6">
            <div class="p-3 border rounded-3 h-100">
              <strong class="small d-block mb-2">{{ isAr ? 'تسعير التركيب والشحن:' : 'Installation & Shipping Pricing:' }}</strong>
              <div class="row g-2 mb-2">
                <div class="col-6"><CFormInput v-model.number="quoteEdits.installation_price" size="sm" type="number" :label="isAr ? 'سعر التركيب (ج.م)' : 'Install EGP'" /></div>
                <div class="col-6"><CFormInput v-model="quoteEdits.shipping_price" size="sm" type="number" :label="isAr ? 'سعر الشحن (ج.م)' : 'Shipping EGP'" /></div>
              </div>
              <CFormSelect v-model="quoteEdits.installation_status" size="sm" class="mb-2" :label="isAr ? 'حالة التركيب' : 'Install Status'">
                <option value="not_selected">not_selected</option>
                <option value="quoted">quoted</option>
                <option value="confirmed">confirmed</option>
                <option value="scheduled">scheduled</option>
                <option value="completed">completed</option>
                <option value="cancelled">cancelled</option>
              </CFormSelect>
              <CButton size="sm" color="primary" :disabled="saving" @click="saveQuotePricing">{{ isAr ? 'حفظ عرض السعر' : 'Save Quote' }}</CButton>
            </div>
          </CCol>
          <CCol md="6">
            <div class="p-3 border rounded-3 h-100">
              <strong class="small d-block mb-2">{{ isAr ? 'بوابة العربون والتحميل (Deposit Gate):' : 'Deposit & Download Gate:' }}</strong>
              <div v-if="!activeProj.deposit_paid">
                <CFormInput v-model="depositSource" size="sm" class="mb-2" :label="isAr ? 'مصدر تأكيد العربون' : 'Confirmation Source'" />
                <CButton size="sm" color="success" :disabled="saving" @click="confirmDeposit">
                  {{ isAr ? 'تأكيد دفع العربون وفتح التحميل (ZIP)' : 'Confirm Deposit & Unlock Download' }}
                </CButton>
              </div>
              <div v-else>
                <div class="alert alert-success small py-2 mb-2">
                  ✅ {{ isAr ? `العربون مؤكد (${activeProj.deposit_source}) — عدد التحميلات: ${activeProj.download_count}` : `Deposit Paid (${activeProj.deposit_source}) — Downloads: ${activeProj.download_count}` }}
                </div>
                <CButton size="sm" color="danger" variant="outline" :disabled="saving" @click="revokeDeposit">
                  {{ isAr ? 'إلغاء العربون وإعادة قفل التحميل' : 'Revoke Deposit & Re-lock' }}
                </CButton>
              </div>
            </div>
          </CCol>
        </CRow>
      </CModalBody>
    </CModal>
    <!-- Interactive 4-Corner Perspective + Multi-Panel Cutout Cropper Modal -->
    <CModal :visible="cutoutModal" size="lg" scrollable @close="cutoutModal = false">
      <CModalHeader>
        <CModalTitle v-if="cutoutProd">{{ isAr ? `قص وتعديل منظور التابلوه: ${cutoutProd.name}` : `Perspective Crop: ${cutoutProd.name}` }}</CModalTitle>
      </CModalHeader>
      <CModalBody v-if="cutoutProd">
        <div class="small text-body-secondary mb-2">
          {{
            isAr
              ? 'اسحب النقاط الأربع (1، 2، 3، 4) على زوايا التابلوه الأربعة بالظبط حتى لو الصورة مايلة — النظام هيعدل المنظور ويخلّيه مستقيماً 100%! ولو التابلوه متعدد اللوحات (قطعتين أو 3)، اضغط «+ التقاط اللوحة» لكل قطعة واحدة تلو الأخرى.'
              : 'Drag the 4 corner pins onto the exact 4 corners of the artwork (even if photographed at an angle) to auto-straighten it! For multi-panel sets, click "+ Capture Panel" for each piece.'
          }}
        </div>

        <div v-if="cutoutProd.gallery?.length > 1" class="d-flex gap-2 mb-2 overflow-auto">
          <button
            v-for="(g, i) in cutoutProd.gallery"
            :key="g.id"
            type="button"
            class="sp-wall-thumb-btn"
            :class="{ active: cutoutImageIdx === i }"
            @click="cutoutImageIdx = i"
          >
            <img :src="g.url" style="width: 56px; height: 42px;" />
          </button>
        </div>

        <!-- 4-Corner Perspective Polygon Stage -->
        <div class="text-center bg-dark rounded-3 p-2">
          <div
            v-if="cutoutProd.gallery?.[cutoutImageIdx]"
            ref="cropStageRef"
            class="position-relative d-inline-block user-select-none"
            style="line-height: 0; max-width: 100%; touch-action: none;"
            @pointermove="onStageCropPointerMove"
            @pointerup="onStageCropPointerUp"
            @pointercancel="onStageCropPointerUp"
          >
            <img
              ref="cropImgEl"
              :src="cutoutProd.gallery[cutoutImageIdx].url"
              crossorigin="anonymous"
              class="d-block"
              style="max-height: 52vh; max-width: 100%; width: auto; height: auto;"
              draggable="false"
            />
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" style="position:absolute; inset:0; width:100%; height:100%; pointer-events:none;">
              <polygon :points="quadPolygonPoints" fill="rgba(34,197,94,0.16)" stroke="#22c55e" stroke-width="0.6" />
            </svg>
            <button
              v-for="(pt, idx) in quadCorners"
              :key="idx"
              type="button"
              class="sp-crop-corner-pin"
              :style="{ left: (pt.x * 100) + '%', top: (pt.y * 100) + '%' }"
              @pointerdown.stop="onCornerPointerDown(idx, $event)"
            >
              {{ idx + 1 }}
            </button>
          </div>
        </div>

        <!-- Multi-Panel Capture Actions -->
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <CButton size="sm" color="primary" variant="outline" class="rounded-pill px-3 fw-semibold" @click="captureCurrentPanel">
              + {{ isAr ? `التقاط هذه اللوحة (لتجميع أكثر من لوحة)` : 'Capture Panel (Multi-Panel)' }}
            </CButton>
            <CButton size="sm" color="secondary" variant="outline" class="rounded-pill" @click="resetQuadCorners">
              {{ isAr ? 'إعادة ضبط الزوايا' : 'Reset Corners' }}
            </CButton>
          </div>
          <label class="btn btn-sm btn-outline-secondary rounded-pill mb-0">
            {{ isAr ? 'أو ارفع PNG مقصوصة جاهزة' : 'Or upload PNG' }}
            <input type="file" accept="image/png,image/webp,image/jpeg" class="d-none" @change="uploadDirectCutout" />
          </label>
        </div>

        <!-- Captured Panels Preview Strip -->
        <div v-if="capturedPanels.length" class="mt-3 p-2 border rounded-3 bg-body-tertiary">
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 small">
            <strong>{{ isAr ? `اللوحات الملتقطة (${capturedPanels.length}) — ستُجمع تلقائياً بفاصل شفاف:` : `Captured Panels (${capturedPanels.length}) — auto-stitched with transparent gaps:` }}</strong>
            <div v-if="capturedPanels.length > 1" class="d-flex align-items-center gap-2">
              <span>{{ isAr ? 'المسافة بين اللوحات:' : 'Gap:' }}</span>
              <input v-model.number="panelGapRatio" type="range" min="0.01" max="0.14" step="0.01" style="width: 90px;" />
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <div v-for="(pan, idx) in capturedPanels" :key="idx" class="position-relative border rounded p-1 bg-body">
              <img :src="pan.thumbUrl" style="height: 74px; width: auto; display: block;" />
              <button type="button" class="sp-thumb-del" @click="removeCapturedPanel(idx)">×</button>
            </div>
          </div>
        </div>
      </CModalBody>
      <CModalFooter>
        <CButton color="secondary" variant="outline" @click="cutoutModal = false">{{ isAr ? 'إلغاء' : 'Cancel' }}</CButton>
        <CButton color="success" class="rounded-pill px-4 fw-bold" :disabled="savingCutout" @click="saveCropCutout">
          <CSpinner v-if="savingCutout" size="sm" class="me-1" />
          {{ capturedPanels.length > 1 ? (isAr ? `حفظ تجميع الـ ${capturedPanels.length} لوحات` : `Save ${capturedPanels.length} Stitched Panels`) : (isAr ? 'حفظ وتعديل المنظور' : 'Save Straightened Cutout') }}
        </CButton>
      </CModalFooter>
    </CModal>
  </div>
</template>
