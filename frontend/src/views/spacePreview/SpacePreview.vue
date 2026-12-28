<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api'
import { useToastStore } from '@/stores/toast'

const { locale } = useI18n()
const route = useRoute()
const router = useRouter()
const toast = useToastStore()

const isAr = computed(() => locale.value === 'ar')

// Wizard & Data state
const step = ref(1) // 1: Place Type, 2: Upload & Questions, 3: Generating/Queue, 4: Interactive Result Studio
const loadingPresets = ref(true)
const presets = ref([])
const catalog = ref([])
const installRules = ref({})
const quotaInfo = ref({ available: true, used: 0, limit: 9000 })

// Step 1
const selectedPlaceType = ref('')
const customPlaceDescription = ref('')

// Step 2
const selectedRoomType = ref('')
const uploadedFiles = ref([])
const uploadedPreviews = ref([])
const primaryIndex = ref(0)
const processingConsent = ref(false)
const marketingConsent = ref(false)
const preferredProductIds = ref([])
const pickerModalVisible = ref(false)
const pickerSearch = ref('')
const configMode = ref('all') // 'all' | 'per_wall'
const activeConfigWall = ref(0)
const perWallConfigs = ref([])
const stageRef = ref(null)
const isDraggingSlider = ref(false)
const showBeforeOnly = ref(false)
const draggingPlId = ref(null)
const dragOffset = ref({ dx: 0, dy: 0 })
const addPieceModal = ref(false)
const addingPiece = ref(false)
const addPieceSearch = ref('')
let transformSaveTimer = null
const answers = ref({
  style: '',
  colors: '',
  budget: '1000_2500',
  wall_size: 'medium',
  goal: '',
  extra: {},
})
const submitting = ref(false)

// Step 3 & 4 (Live Project)
const project = ref(null)
const pollTimer = ref(null)
const beforeAfterPos = ref(50)
const activeSpaceIndex = ref(0)
const activePlacementId = ref(null)
const swapModalVisible = ref(false)
const swapTargetPlacement = ref(null)
const swapSearch = ref('')
const swapping = ref(false)
const regenerating = ref(false)
const needsVisualRefresh = ref(false)

// Quote & Custom Ticket
const quoteForm = ref({
  customer_name: '',
  customer_phone: '',
  customer_notes: '',
  installation_option: 'self_install',
  governorate: 'cairo_giza',
})
const submittingQuote = ref(false)
const quoteSubmitted = ref(false)
const customTicketModal = ref(false)
const customTicketNotes = ref('')
const creatingTicket = ref(false)
const deletingData = ref(false)

const activePreset = computed(() => presets.value.find(p => p.key === selectedPlaceType.value) || null)
const allSpaces = computed(() => project.value?.spaces || [])
const currentSpace = computed(() => allSpaces.value[activeSpaceIndex.value] || allSpaces.value[0] || null)
const currentConcept = computed(() => currentSpace.value?.concept || null)
const placements = computed(() => currentConcept.value?.placements || [])
const activePlacements = computed(() => placements.value.filter(p => p.selected && p.status !== 'removed'))
const selectedActivePlacement = computed(() =>
  activePlacements.value.find(p => p.id === activePlacementId.value) || activePlacements.value[0] || null
)
const filteredAddCatalog = computed(() => {
  const q = addPieceSearch.value.trim().toLowerCase()
  if (!q) return catalog.value
  return catalog.value.filter(c =>
    (c.name || '').toLowerCase().includes(q) ||
    (c.material || '').toLowerCase().includes(q) ||
    (c.dimensions || '').toLowerCase().includes(q)
  )
})

function ensureTransform(pl) {
  if (!pl.transform || typeof pl.transform !== 'object') {
    pl.transform = { rotateY: 0, brightness: 100, shadow: 55 }
  }
  return pl.transform
}

function tableauStyle(pl) {
  const tr = ensureTransform(pl)
  const rotY = Number(tr.rotateY || 0)
  const bright = Number(tr.brightness || 100)
  const sh = Number(tr.shadow ?? 55)
  const shAlpha = (sh / 100) * 0.55
  const shBlur = Math.round(8 + (sh / 100) * 20)
  const shY = Math.round(4 + (sh / 100) * 12)
  return {
    left: (pl.x * 100) + '%',
    top: (pl.y * 100) + '%',
    width: (pl.w * 100) + '%',
    transform: `perspective(900px) rotateY(${rotY}deg)`,
    filter: `brightness(${bright}%) drop-shadow(0 ${shY}px ${shBlur}px rgba(0, 0, 0, ${shAlpha.toFixed(2)}))`,
  }
}

function onTableauPointerDown(pl, e) {
  activePlacementId.value = pl.id
  const stage = stageRef.value
  if (!stage) return
  const rect = stage.getBoundingClientRect()
  const px = (e.clientX - rect.left) / Math.max(1, rect.width)
  const py = (e.clientY - rect.top) / Math.max(1, rect.height)
  draggingPlId.value = pl.id
  dragOffset.value = { dx: px - pl.x, dy: py - pl.y }
  if (e.currentTarget?.setPointerCapture && e.pointerId !== undefined) {
    try { e.currentTarget.setPointerCapture(e.pointerId) } catch (_) {}
  }
}

function onTableauPointerMove(pl, e) {
  if (draggingPlId.value !== pl.id) return
  const stage = stageRef.value
  if (!stage) return
  const rect = stage.getBoundingClientRect()
  const px = (e.clientX - rect.left) / Math.max(1, rect.width)
  const py = (e.clientY - rect.top) / Math.max(1, rect.height)
  pl.x = Math.max(0.01, Math.min(0.92 - pl.w, Number((px - dragOffset.value.dx).toFixed(4))))
  pl.y = Math.max(0.01, Math.min(0.88, Number((py - dragOffset.value.dy).toFixed(4))))
}

function onTableauPointerUp(pl, e) {
  if (draggingPlId.value !== pl.id) return
  draggingPlId.value = null
  if (e.currentTarget?.releasePointerCapture && e.pointerId !== undefined) {
    try { e.currentTarget.releasePointerCapture(e.pointerId) } catch (_) {}
  }
  savePlacementTransform(pl)
}

function scheduleTransformSave(pl) {
  clearTimeout(transformSaveTimer)
  transformSaveTimer = setTimeout(() => savePlacementTransform(pl), 300)
}

async function savePlacementTransform(pl) {
  try {
    await api.patch(`/api/space-preview/placements/${pl.id}`, {
      action: 'transform',
      x: pl.x,
      y: pl.y,
      w: pl.w,
      transform: ensureTransform(pl),
    })
  } catch (_) {}
}

async function addPieceToCurrentWall(prod) {
  if (!currentConcept.value) return
  addingPiece.value = true
  try {
    const { data } = await api.post(`/api/space-preview/concepts/${currentConcept.value.id}/placements`, {
      product_id: prod.id,
    })
    project.value = data
    addPieceModal.value = false
    const pls = currentSpace.value?.concept?.placements || []
    if (pls.length) activePlacementId.value = pls[pls.length - 1].id
    toast.success(isAr.value ? `تمت إضافة ${prod.name} على الحائط!` : `Added ${prod.name} to wall!`)
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to add product.')
  } finally {
    addingPiece.value = false
  }
}
const allProjectPlacements = computed(() => {
  const list = []
  allSpaces.value.forEach((sp, idx) => {
    ;(sp.concept?.placements || []).forEach(pl => {
      list.push({ ...pl, _wallNum: idx + 1 })
    })
  })
  return list
})
const hasPendingWalls = computed(() =>
  allSpaces.value.some(sp => ['queued', 'processing'].includes(sp.concept?.status || sp.status))
)

const activePickedIds = computed(() =>
  currentWallCfg.value ? currentWallCfg.value.preferred_product_ids : preferredProductIds.value
)

const selectedCatalogProducts = computed(() =>
  catalog.value.filter(c => activePickedIds.value.includes(c.id))
)

const filteredPickerCatalog = computed(() => {
  const q = pickerSearch.value.trim().toLowerCase()
  if (!q) return catalog.value
  return catalog.value.filter(c =>
    (c.name || '').toLowerCase().includes(q) ||
    (c.material || '').toLowerCase().includes(q) ||
    (c.dimensions || '').toLowerCase().includes(q)
  )
})

function togglePickProduct(prod) {
  const arr = currentWallCfg.value ? currentWallCfg.value.preferred_product_ids : preferredProductIds.value
  const idx = arr.indexOf(prod.id)
  if (idx >= 0) {
    arr.splice(idx, 1)
  } else {
    if (arr.length >= 2) {
      toast.info(isAr.value ? 'يمكنك اختيار منتجين كحد أقصى للحائط الواحد.' : 'You can select up to 2 products per wall.')
      return
    }
    arr.push(prod.id)
  }
}

function clearActivePickedProducts() {
  if (currentWallCfg.value) {
    currentWallCfg.value.preferred_product_ids = []
  } else {
    preferredProductIds.value = []
  }
}

const filteredCatalog = computed(() => {
  const q = swapSearch.value.trim().toLowerCase()
  if (!q) return catalog.value
  return catalog.value.filter(c =>
    (c.name || '').toLowerCase().includes(q) ||
    (c.material || '').toLowerCase().includes(q) ||
    (c.dimensions || '').toLowerCase().includes(q)
  )
})

const estimatedInstallFee = computed(() => {
  if (quoteForm.value.installation_option !== 'sahl_install') return 0
  const rule = installRules.value?.[quoteForm.value.governorate]
  if (!rule || rule.base_egp === null || rule.per_piece_egp === null) return null
  const qty = allProjectPlacements.value.filter(p => p.selected && p.status !== 'removed').reduce((sum, p) => sum + (p.quantity || 1), 0)
  if (qty <= 0) return 0
  return Number(rule.base_egp) + Number(rule.per_piece_egp) * qty
})

const liveGrandTotal = computed(() => {
  const sub = Number(project.value?.subtotal_egp || 0)
  const inst = estimatedInstallFee.value === null ? 0 : Number(estimatedInstallFee.value || 0)
  const ship = project.value?.shipping_price != null ? Number(project.value.shipping_price) : 0
  return sub + inst + ship
})

function formatEgp(val) {
  const n = Math.round(Number(val) || 0)
  return isAr.value ? `${n.toLocaleString()} ج.م` : `${n.toLocaleString()} EGP`
}

async function fetchPresets() {
  loadingPresets.value = true
  try {
    const { data } = await api.get('/api/space-preview/presets')
    presets.value = data.presets || []
    catalog.value = data.catalog || []
    installRules.value = data.installation_rules || {}
    quotaInfo.value = data.quota || { available: true, used: 0, limit: 9000 }
  } catch (e) {
    toast.error(isAr.value ? 'تعذر تحميل إعدادات المعاينة.' : 'Failed to load preview presets.')
  } finally {
    loadingPresets.value = false
  }
}

function choosePlace(preset) {
  selectedPlaceType.value = preset.key
  selectedRoomType.value = preset.room_types?.[0]?.key || 'main'
  answers.value.extra = {}
  step.value = 2
}

function makeWallConfig() {
  return {
    room_type: selectedRoomType.value || activePreset.value?.room_types?.[0]?.key || 'main',
    style: answers.value.style || '',
    budget: answers.value.budget || '1000_2500',
    wall_size: answers.value.wall_size || 'medium',
    extra: { ...(answers.value.extra || {}) },
    preferred_product_ids: [...preferredProductIds.value],
  }
}

const currentWallCfg = computed(() => {
  if (configMode.value === 'per_wall' && perWallConfigs.value[activeConfigWall.value]) {
    return perWallConfigs.value[activeConfigWall.value]
  }
  return null
})

function setConfigMode(mode) {
  configMode.value = mode
  if (mode === 'per_wall') {
    while (perWallConfigs.value.length < uploadedFiles.value.length) {
      perWallConfigs.value.push(makeWallConfig())
    }
    if (activeConfigWall.value >= uploadedFiles.value.length) activeConfigWall.value = 0
  }
}

function onFilesSelected(e) {
  const files = Array.from(e.target.files || []).slice(0, 6)
  uploadedFiles.value = files
  uploadedPreviews.value.forEach(u => URL.revokeObjectURL(u))
  uploadedPreviews.value = files.map(f => URL.createObjectURL(f))
  perWallConfigs.value = files.map(() => makeWallConfig())
  primaryIndex.value = 0
  activeConfigWall.value = 0
  if (files.length <= 1) configMode.value = 'all'
}

function removeFile(idx) {
  URL.revokeObjectURL(uploadedPreviews.value[idx])
  uploadedFiles.value.splice(idx, 1)
  uploadedPreviews.value.splice(idx, 1)
  perWallConfigs.value.splice(idx, 1)
  if (primaryIndex.value >= uploadedFiles.value.length) primaryIndex.value = 0
  if (activeConfigWall.value >= uploadedFiles.value.length) activeConfigWall.value = Math.max(0, uploadedFiles.value.length - 1)
  if (uploadedFiles.value.length <= 1) configMode.value = 'all'
}

function updateSliderFromPointer(e) {
  const el = stageRef.value
  if (!el) return
  const rect = el.getBoundingClientRect()
  const clientX = e.touches ? e.touches[0].clientX : e.clientX
  const pct = ((clientX - rect.left) / Math.max(1, rect.width)) * 100
  beforeAfterPos.value = Math.max(0, Math.min(100, Math.round(pct)))
}

function onStagePointerDown(e) {
  isDraggingSlider.value = true
  if (e.currentTarget?.setPointerCapture && e.pointerId !== undefined) {
    try { e.currentTarget.setPointerCapture(e.pointerId) } catch (_) {}
  }
  updateSliderFromPointer(e)
}

function onStagePointerMove(e) {
  if (!isDraggingSlider.value) return
  updateSliderFromPointer(e)
}

function onStagePointerUp(e) {
  isDraggingSlider.value = false
  if (e.currentTarget?.releasePointerCapture && e.pointerId !== undefined) {
    try { e.currentTarget.releasePointerCapture(e.pointerId) } catch (_) {}
  }
}

async function startGeneration() {
  if (!uploadedFiles.value.length) {
    toast.error(isAr.value ? 'يرجى رفع صورة واحدة على الأقل للمكان.' : 'Please upload at least one room photo.')
    return
  }
  if (!processingConsent.value) {
    toast.error(isAr.value ? 'يرجى الموافقة على معالجة الصور لتنفيذ طلب المعاينة.' : 'Please accept photo processing consent.')
    return
  }

  submitting.value = true
  try {
    // 1. Create Project
    const { data: projRes } = await api.post('/api/space-preview/projects', {
      place_type: selectedPlaceType.value,
      custom_place_description: customPlaceDescription.value || null,
      processing_consent: processingConsent.value,
      marketing_consent: marketingConsent.value,
    })

    // 2. Create, upload & submit a Space for EACH uploaded wall photo (1 to 6 walls together!)
    const mergedAnswers = {
      style: answers.value.style,
      colors: answers.value.colors,
      budget: answers.value.budget,
      wall_size: answers.value.wall_size,
      goal: answers.value.goal,
      custom_description: customPlaceDescription.value,
      ...answers.value.extra,
    }

    for (let i = 0; i < uploadedFiles.value.length; i++) {
      const wCfg = (configMode.value === 'per_wall' && perWallConfigs.value[i]) ? perWallConfigs.value[i] : null
      const wallAnswers = wCfg ? {
        style: wCfg.style,
        colors: answers.value.colors,
        budget: wCfg.budget,
        wall_size: wCfg.wall_size,
        goal: answers.value.goal,
        custom_description: customPlaceDescription.value,
        ...(wCfg.extra || {}),
      } : mergedAnswers
      const wallRoomType = wCfg ? wCfg.room_type : (selectedRoomType.value || 'main')
      const wallLabel = uploadedFiles.value.length > 1 ? `${wallRoomType}_${i + 1}` : wallRoomType
      const wallPickedIds = wCfg ? (wCfg.preferred_product_ids || []) : preferredProductIds.value

      const { data: spaceRes } = await api.post(`/api/space-preview/projects/${projRes.uuid}/spaces`, {
        room_type: wallLabel,
        input_mode: 'photo',
        answers: wallAnswers,
      })

      const fd = new FormData()
      fd.append('images[]', uploadedFiles.value[i])
      fd.append('primary_index', '0')
      await api.post(`/api/space-preview/spaces/${spaceRes.space_id}/media`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })

      await api.post(`/api/space-preview/spaces/${spaceRes.space_id}/submit`, {
        answers: wallAnswers,
        preferred_product_ids: wallPickedIds,
      })
    }
    activeSpaceIndex.value = 0

    // Save UUID in URL so customer can refresh without losing their preview!
    router.replace({ query: { project: projRes.uuid } })
    step.value = 3
    await loadProject(projRes.uuid)
    startPolling(projRes.uuid)
  } catch (e) {
    toast.error(e.response?.data?.message || (isAr.value ? 'حدث خطأ أثناء رفع الطلب.' : 'Failed to submit space preview.'))
  } finally {
    submitting.value = false
  }
}

async function loadProject(uuid) {
  try {
    const { data } = await api.get(`/api/space-preview/projects/${uuid}`)
    project.value = data
    if (data.customer_name) quoteForm.value.customer_name = data.customer_name
    if (data.customer_phone) quoteForm.value.customer_phone = data.customer_phone
    if (data.installation_option) quoteForm.value.installation_option = data.installation_option
    if (data.governorate) quoteForm.value.governorate = data.governorate

    const spaces = data.spaces || []
    const readyIdx = spaces.findIndex(sp => sp.concept?.preview_image_url)
    const anyPending = spaces.some(sp => ['queued', 'processing'].includes(sp.concept?.status || sp.status))
    const allFailedOrQuota = spaces.length > 0 && spaces.every(sp => ['quota_wait', 'failed', 'needs_review'].includes(sp.concept?.status || sp.status))

    if (readyIdx >= 0) {
      step.value = 4
      if (!spaces[activeSpaceIndex.value]?.concept?.preview_image_url) {
        activeSpaceIndex.value = readyIdx
      }
      if (!anyPending) {
        stopPolling()
      }
    } else if (allFailedOrQuota) {
      stopPolling()
      step.value = 3
    } else {
      step.value = 3
    }
  } catch (e) {
    stopPolling()
  }
}

function startPolling(uuid) {
  stopPolling()
  pollTimer.value = setInterval(() => loadProject(uuid), 2500)
}

function stopPolling() {
  if (pollTimer.value) {
    clearInterval(pollTimer.value)
    pollTimer.value = null
  }
}

async function updatePlacementQty(pl, delta) {
  const next = Math.max(1, (pl.quantity || 1) + delta)
  try {
    const { data } = await api.patch(`/api/space-preview/placements/${pl.id}`, { action: 'quantity', quantity: next })
    project.value = data
  } catch (_) {
    toast.error(isAr.value ? 'تعذر تحديث الكمية.' : 'Failed to update quantity.')
  }
}

async function togglePlacementRemove(pl) {
  const action = pl.status === 'removed' ? 'restore' : 'remove'
  try {
    const { data } = await api.patch(`/api/space-preview/placements/${pl.id}`, { action })
    project.value = data
    needsVisualRefresh.value = true
  } catch (_) {
    toast.error(isAr.value ? 'تعذر تحديث القطعة.' : 'Failed to update placement.')
  }
}

function openSwapModal(pl) {
  swapTargetPlacement.value = pl
  swapSearch.value = ''
  swapModalVisible.value = true
}

async function confirmSwap(prod) {
  if (!swapTargetPlacement.value) return
  swapping.value = true
  try {
    const { data } = await api.post(`/api/space-preview/placements/${swapTargetPlacement.value.id}/replace`, {
      product_id: prod.id,
    })
    project.value = data
    swapModalVisible.value = false
    needsVisualRefresh.value = true
    toast.success(isAr.value ? `تم الاستبدال بـ ${prod.name} وتحديث السعر فوراً.` : `Replaced with ${prod.name} and updated totals.`)
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to replace product.')
  } finally {
    swapping.value = false
  }
}

async function triggerRegenerate() {
  if (!project.value) return
  regenerating.value = true
  try {
    await api.post(`/api/space-preview/projects/${project.value.uuid}/regenerate`, { space_id: currentSpace.value?.id })
    needsVisualRefresh.value = false
    step.value = 3
    startPolling(project.value.uuid)
    toast.info(isAr.value ? 'جارٍ تحديث الصورة بالقطع الجديدة...' : 'Refreshing preview with updated pieces...')
  } catch (e) {
    toast.error(e.response?.data?.message || 'Regeneration limit reached.')
  } finally {
    regenerating.value = false
  }
}

async function submitQuote() {
  if (!quoteForm.value.customer_name.trim() || !quoteForm.value.customer_phone.trim()) {
    toast.error(isAr.value ? 'يرجى إدخال الاسم ورقم الواتساب.' : 'Please enter your name and WhatsApp number.')
    return
  }
  submittingQuote.value = true
  try {
    const { data } = await api.post(`/api/space-preview/projects/${project.value.uuid}/quote`, quoteForm.value)
    project.value = data
    quoteSubmitted.value = true
    toast.success(isAr.value ? 'تم إرسال طلب عرض السعر بنجاح! سيتواصل معك فريق Sahl قريباً.' : 'Quote request sent successfully!')
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to submit quote.')
  } finally {
    submittingQuote.value = false
  }
}

async function submitCustomTicket() {
  if (!project.value) return
  creatingTicket.value = true
  try {
    const { data } = await api.post(`/api/space-preview/projects/${project.value.uuid}/custom-ticket`, {
      notes: customTicketNotes.value,
      customer_phone: quoteForm.value.customer_phone || null,
    })
    project.value.ticket_id = data.ticket_id
    customTicketModal.value = false
    toast.success(data.message)
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to create custom ticket.')
  } finally {
    creatingTicket.value = false
  }
}

function downloadZip() {
  if (!project.value?.download_unlocked) return
  window.open(`/api/space-preview/projects/${project.value.uuid}/download`, '_blank')
}

async function deleteMyPhotos() {
  if (!project.value) return
  if (!confirm(isAr.value ? 'هل تريد حذف صورك وبيانات هذا المشروع نهائياً؟' : 'Permanently delete your photos and this preview?')) return
  deletingData.value = true
  try {
    const { data } = await api.delete(`/api/space-preview/projects/${project.value.uuid}`)
    toast.success(data.message)
    project.value = null
    step.value = 1
    router.replace({ query: {} })
  } catch (e) {
    toast.error(e.response?.data?.message || 'Could not delete project.')
  } finally {
    deletingData.value = false
  }
}

function resetWizard() {
  stopPolling()
  project.value = null
  selectedPlaceType.value = ''
  uploadedFiles.value = []
  uploadedPreviews.value = []
  quoteSubmitted.value = false
  needsVisualRefresh.value = false
  step.value = 1
  router.replace({ query: {} })
}

onMounted(async () => {
  await fetchPresets()
  if (typeof route.query.project === 'string' && route.query.project) {
    await loadProject(route.query.project)
    if (step.value === 3 && ['queued', 'processing'].includes(project.value?.status)) {
      startPolling(route.query.project)
    }
  }
})

onUnmounted(stopPolling)
</script>

<template>
  <div class="space-preview-page">
    <!-- Top Header Banner -->
    <div class="sp-hero-banner mb-4">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
          <span class="sahl-section-eyebrow mb-2">
            {{ isAr ? 'Sahl Space Preview — معاينة ذكية مجانية' : 'Sahl Space Preview — Interactive AI Visualizer' }}
          </span>
          <h2 class="fw-bold mb-1">
            {{ isAr ? 'تخيّل منتجات Sahl داخل مكانك قبل التنفيذ' : 'Preview Sahl Products Inside Your Actual Space' }}
          </h2>
          <p class="text-body-secondary mb-0">
            {{
              isAr
                ? 'ارفع صورة لمطعمك أو كافيهك أو مكتبك أو شقتك — وشاهد الديكورات الخشبية بالأسعار الحقيقية من الكتالوج مباشرة.'
                : 'Upload a photo of your restaurant, cafe, office, shop, or home — see real Sahl wall pieces with live catalog pricing.'
            }}
          </p>
        </div>
        <CButton v-if="step > 1" color="secondary" variant="outline" size="sm" class="rounded-pill px-3" @click="resetWizard">
          {{ isAr ? 'بدء معاينة جديدة' : 'Start New Preview' }}
        </CButton>
      </div>
    </div>

    <!-- Stepper Indicator -->
    <div class="sp-stepper mb-4">
      <div class="sp-step" :class="{ active: step >= 1, current: step === 1 }">
        <span class="sp-step-num">1</span>
        <span>{{ isAr ? 'نوع المكان' : 'Place Type' }}</span>
      </div>
      <div class="sp-step" :class="{ active: step >= 2, current: step === 2 }">
        <span class="sp-step-num">2</span>
        <span>{{ isAr ? 'الصور والتفاصيل' : 'Photos & Details' }}</span>
      </div>
      <div class="sp-step" :class="{ active: step >= 3, current: step === 3 }">
        <span class="sp-step-num">3</span>
        <span>{{ isAr ? 'التوليد' : 'Generation' }}</span>
      </div>
      <div class="sp-step" :class="{ active: step >= 4, current: step === 4 }">
        <span class="sp-step-num">4</span>
        <span>{{ isAr ? 'المعاينة وعرض السعر' : 'Preview & Quote' }}</span>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loadingPresets" class="text-center py-5">
      <CSpinner color="primary" />
    </div>

    <!-- ================= STEP 1: Choose Place Type ================= -->
    <div v-else-if="step === 1">
      <CRow class="g-3 mb-4">
        <CCol md="6">
          <div class="sp-mode-card sp-mode-active h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <strong class="fs-5">{{ isAr ? 'المسار B — ارفع صوراً لمكانك' : 'Path B — Upload Room Photos' }}</strong>
              <CBadge color="success" shape="rounded-pill">{{ isAr ? 'متاح الآن' : 'Live Now' }}</CBadge>
            </div>
            <p class="small text-body-secondary mb-0">
              {{ isAr ? 'ارفع صورة لمكانك القائم ليضع النظام منتجات Sahl المناسبة على حوائطك مع مقارنة قبل/بعد وأسعار حية.' : 'Upload photos of your real space to preview Sahl decor on your walls with before/after slider and live pricing.' }}
            </p>
          </div>
        </CCol>
        <CCol md="6">
          <div class="sp-mode-card sp-mode-soon h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <strong class="fs-5">{{ isAr ? 'المسار A — ارسم مخططاً بالأبعاد (2D)' : 'Path A — 2D Floorplan Editor' }}</strong>
              <CBadge color="secondary" shape="rounded-pill">{{ isAr ? 'المرحلة 2 — قريباً' : 'Phase 2 — Soon' }}</CBadge>
            </div>
            <p class="small text-body-secondary mb-0">
              {{ isAr ? 'للأماكن قيد التجهيز بدون صور جاهزة: إدخال الأبعاد ورسم الحوائط والفتحات.' : 'For spaces under construction: draw walls, openings & exact millimeter dimensions.' }}
            </p>
          </div>
        </CCol>
      </CRow>

      <h5 class="fw-bold mb-3">{{ isAr ? '1. اختر نوع المكان أولاً:' : '1. Choose Your Place Type:' }}</h5>
      <CRow class="g-3">
        <CCol v-for="p in presets" :key="p.key" sm="6" md="4" lg="3">
          <button type="button" class="sp-preset-card w-100 h-100 text-start" @click="choosePlace(p)">
            <div class="sp-preset-title fw-bold mb-1">{{ isAr ? p.label_ar : p.label_en }}</div>
            <p class="small text-body-secondary mb-0">{{ isAr ? p.desc_ar : p.desc_en }}</p>
          </button>
        </CCol>
      </CRow>
    </div>

    <!-- ================= STEP 2: Upload & Short Questions ================= -->
    <div v-else-if="step === 2 && activePreset">
      <CRow class="g-4">
        <CCol lg="7">
          <CCard class="border-0 shadow-sm rounded-4 mb-3">
            <CCardBody class="p-4">
              <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0">
                  {{ isAr ? `ارفع صورة المكان (${activePreset.label_ar})` : `Upload Space Photo (${activePreset.label_en})` }}
                </h5>
                <CButton color="link" size="sm" class="p-0" @click="step = 1">{{ isAr ? 'تغيير النوع' : 'Change Type' }}</CButton>
              </div>

              <div class="sp-photo-tips small mb-3 p-3 rounded-3">
                <strong>{{ isAr ? 'إرشاد سريع لأفضل نتيجة:' : 'Tips for best results:' }}</strong>
                {{ isAr ? 'صورة واضحة ومستقيمة للحائط المستهدف، إضاءة جيدة، وبدون أشخاص قدر الإمكان (JPG / PNG / WebP).' : 'Take a clear, well-lit, straight-on photo of the target wall with no people.' }}
              </div>

              <label class="sp-upload-dropzone mb-3">
                <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="d-none" @change="onFilesSelected" />
                <CIcon icon="cil-cloud-upload" size="2xl" class="text-primary mb-2" />
                <div class="fw-semibold">{{ isAr ? 'اضغط لاختيار 1 إلى 6 صور لحوائط مكانك (سيتم توليدها كلها معاً)' : 'Click to upload 1–6 wall photos (all generated together)' }}</div>
                <small class="text-body-secondary">{{ isAr ? 'يتم مسح بيانات الموقع (EXIF) تلقائياً لحماية خصوصيتك' : 'GPS/EXIF metadata is stripped automatically for your privacy' }}</small>
              </label>

              <div v-if="uploadedPreviews.length" class="d-flex flex-wrap gap-2 mb-3">
                <div
                  v-for="(src, idx) in uploadedPreviews"
                  :key="idx"
                  class="sp-thumb-item"
                  :class="{ primary: idx === primaryIndex }"
                  @click="primaryIndex = idx"
                >
                  <img :src="src" alt="preview" />
                  <span v-if="idx === primaryIndex" class="sp-thumb-badge">{{ isAr ? 'رئيسية' : 'Primary' }}</span>
                  <button type="button" class="sp-thumb-del" @click.stop="removeFile(idx)">×</button>
                </div>
              </div>

              <!-- Privacy Consents -->
              <div class="border-top pt-3 mt-3">
                <div class="form-check mb-2">
                  <input id="spConsentProc" v-model="processingConsent" class="form-check-input" type="checkbox" />
                  <label class="form-check-label small" for="spConsentProc">
                    <strong>{{ isAr ? 'أوافق على معالجة الصور لإنشاء المعاينة' : 'I consent to photo processing for generating this preview' }}</strong>
                    <span class="text-danger">*</span>
                    <span class="text-body-secondary d-block">{{ isAr ? 'تُحذف الصور الأصلية تلقائياً خلال 7 أيام، ويمكنك حذفها فوراً في أي وقت.' : 'Original photos auto-delete in 7 days, or instantly anytime on request.' }}</span>
                  </label>
                </div>
                <div class="form-check">
                  <input id="spConsentMkt" v-model="marketingConsent" class="form-check-input" type="checkbox" />
                  <label class="form-check-label small text-body-secondary" for="spConsentMkt">
                    {{ isAr ? '(اختياري) أوافق على استخدام صورة المعاينة بدون بياناتي الشخصية في معرض أعمال Sahl' : '(Optional) Allow anonymized preview showcase in Sahl portfolio' }}
                  </label>
                </div>
              </div>
            </CCardBody>
          </CCard>
        </CCol>

        <CCol lg="5">
          <CCard class="border-0 shadow-sm rounded-4">
            <CCardBody class="p-4">
              <h5 class="fw-bold mb-2">{{ isAr ? 'تخصيص التوصية والمنتجات' : 'Customize Recommendations' }}</h5>

              <!-- All Walls vs Per-Wall Mode Toggle (shown when 2+ photos uploaded) -->
              <div v-if="uploadedFiles.length > 1" class="mb-3 p-2 rounded-3 bg-body-tertiary">
                <div class="btn-group w-100 btn-group-sm mb-2">
                  <button
                    type="button"
                    class="btn"
                    :class="configMode === 'all' ? 'btn-primary fw-bold' : 'btn-outline-secondary'"
                    @click="setConfigMode('all')"
                  >
                    {{ isAr ? 'نفس الإعدادات لكل الحوائط' : 'Same for All Walls' }}
                  </button>
                  <button
                    type="button"
                    class="btn"
                    :class="configMode === 'per_wall' ? 'btn-primary fw-bold' : 'btn-outline-secondary'"
                    @click="setConfigMode('per_wall')"
                  >
                    {{ isAr ? 'تخصيص كل حائط على حدة' : 'Customize Per Wall' }}
                  </button>
                </div>
                <div v-if="configMode === 'per_wall'" class="d-flex gap-2 overflow-auto pb-1">
                  <button
                    v-for="(src, idx) in uploadedPreviews"
                    :key="idx"
                    type="button"
                    class="sp-wall-thumb-btn"
                    :class="{ active: activeConfigWall === idx }"
                    @click="activeConfigWall = idx"
                  >
                    <img :src="src" :alt="`Wall ${idx + 1}`" style="width: 52px; height: 38px;" />
                    <span class="sp-wall-thumb-label">{{ isAr ? `حائط ${idx + 1}` : `Wall ${idx + 1}` }}</span>
                  </button>
                </div>
              </div>

              <div v-if="activePreset.room_types?.length" class="mb-3">
                <label class="form-label small fw-semibold">{{ isAr ? 'المنطقة / الغرفة' : 'Room / Zone' }}</label>
                <select v-if="currentWallCfg" v-model="currentWallCfg.room_type" class="form-select form-select-sm">
                  <option v-for="rt in activePreset.room_types" :key="rt.key" :value="rt.key">
                    {{ isAr ? rt.label_ar : rt.label_en }}
                  </option>
                </select>
                <select v-else v-model="selectedRoomType" class="form-select form-select-sm">
                  <option v-for="rt in activePreset.room_types" :key="rt.key" :value="rt.key">
                    {{ isAr ? rt.label_ar : rt.label_en }}
                  </option>
                </select>
              </div>

              <div v-if="selectedPlaceType === 'custom'" class="mb-3">
                <label class="form-label small fw-semibold">{{ isAr ? 'صف المكان ونشاطه باختصار' : 'Briefly describe the space' }}</label>
                <input v-model="customPlaceDescription" class="form-control form-control-sm" :placeholder="isAr ? 'مثال: عيادة أسنان، صالون، استوديو...' : 'e.g. Dental clinic, studio...'" />
              </div>

              <div v-for="q in activePreset.questions" :key="q.key" class="mb-3">
                <label class="form-label small fw-semibold">{{ isAr ? q.label_ar : q.label_en }}</label>
                <select v-model="answers.extra[q.key]" class="form-select form-select-sm">
                  <option value="">{{ isAr ? 'اختر...' : 'Select...' }}</option>
                  <option v-for="opt in q.options" :key="opt" :value="opt">{{ opt }}</option>
                </select>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold">{{ isAr ? 'الستايل والألوان المفضلة' : 'Preferred Style & Colors' }}</label>
                <input v-if="currentWallCfg" v-model="currentWallCfg.style" class="form-control form-control-sm" :placeholder="isAr ? 'مثال: مودرن دافئ، خشبي وأسود، إسلامي...' : 'e.g. Modern warm...'" /><input v-else v-model="answers.style" class="form-control form-control-sm" :placeholder="isAr ? 'مثال: مودرن دافئ، خشبي وأسود، إسلامي...' : 'e.g. Modern warm, wood & black, Islamic...'" />
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold">{{ isAr ? 'الميزانية التقريبية للقطع' : 'Approximate Budget' }}</label>
                <select v-if="currentWallCfg" v-model="currentWallCfg.budget" class="form-select form-select-sm"><option value="under_1000">{{ isAr ? 'أقل من 1,000 ج.م' : 'Under 1,000 EGP' }}</option><option value="1000_2500">{{ isAr ? '1,000 – 2,500 ج.م' : '1,000 – 2,500 EGP' }}</option><option value="2500_5000">{{ isAr ? '2,500 – 5,000 ج.م' : '2,500 – 5,000 EGP' }}</option><option value="above_5000">{{ isAr ? 'أكثر من 5,000 ج.م' : 'Above 5,000 EGP' }}</option></select><select v-else v-model="answers.budget" class="form-select form-select-sm">
                  <option value="under_1000">{{ isAr ? 'أقل من 1,000 ج.م' : 'Under 1,000 EGP' }}</option>
                  <option value="1000_2500">{{ isAr ? '1,000 – 2,500 ج.م' : '1,000 – 2,500 EGP' }}</option>
                  <option value="2500_5000">{{ isAr ? '2,500 – 5,000 ج.م' : '2,500 – 5,000 EGP' }}</option>
                  <option value="above_5000">{{ isAr ? 'أكثر من 5,000 ج.م' : 'Above 5,000 EGP' }}</option>
                </select>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold">{{ isAr ? 'عرض الحائط التقريبي (لضبط مقاس التابلوه بدقة)' : 'Approx. Wall Width (for accurate scale)' }}</label>
                <select v-if="currentWallCfg" v-model="currentWallCfg.wall_size" class="form-select form-select-sm"><option value="small">{{ isAr ? 'حائط صغير (~2 متر — قطعة واحدة)' : 'Small Wall (~2m — 1 piece)' }}</option><option value="medium">{{ isAr ? 'حائط متوسط (~3.5 متر)' : 'Medium Wall (~3.5m)' }}</option><option value="large">{{ isAr ? 'حائط كبير (~5 متر فأكثر — يناسب قطعتين)' : 'Large Wall (~5m+ — fits 2 pieces)' }}</option></select><select v-else v-model="answers.wall_size" class="form-select form-select-sm">
                  <option value="small">{{ isAr ? 'حائط صغير (~2 متر — قطعة واحدة)' : 'Small Wall (~2m — 1 piece)' }}</option>
                  <option value="medium">{{ isAr ? 'حائط متوسط (~3.5 متر)' : 'Medium Wall (~3.5m)' }}</option>
                  <option value="large">{{ isAr ? 'حائط كبير (~5 متر فأكثر — يناسب قطعتين)' : 'Large Wall (~5m+ — fits 2 pieces)' }}</option>
                </select>
              </div>

              <div class="mb-4">
                <label class="form-label small fw-semibold d-block">{{ isAr ? '(اختياري) اختر منتجاً أو منتجين بالصور من الكتالوج' : '(Optional) Visually pick 1–2 products from catalog' }}</label>
                <CButton color="secondary" variant="outline" size="sm" class="w-100 rounded-3 d-flex align-items-center justify-content-between py-2 px-3" @click="pickerModalVisible = true">
                  <span>
                    <CIcon icon="cil-grid" class="me-1" />
                    {{
                      selectedCatalogProducts.length
                        ? (isAr ? `تم اختيار ${selectedCatalogProducts.length} منتج (اضغط للتعديل)` : `${selectedCatalogProducts.length} product(s) selected (edit)`)
                        : (isAr ? 'تصفح الصور واختر منتجاً (أو اتركه تلقائياً)' : 'Browse photos to pick (or keep Auto)')
                    }}
                  </span>
                  <span class="badge bg-primary rounded-pill">{{ catalog.length }}</span>
                </CButton>

                <div v-if="selectedCatalogProducts.length" class="d-flex flex-wrap gap-2 mt-2">
                  <div v-for="sp in selectedCatalogProducts" :key="sp.id" class="d-flex align-items-center gap-2 p-1 pe-2 border rounded-3 bg-body-tertiary small">
                    <img v-if="sp.image_url" :src="sp.image_url" :alt="sp.name" style="width: 38px; height: 38px; object-fit: cover; border-radius: 6px;" />
                    <div>
                      <div class="fw-bold lh-1">{{ sp.name }}</div>
                      <small class="text-body-secondary">{{ sp.dimensions }} · {{ formatEgp(sp.price_egp) }}</small>
                    </div>
                    <button type="button" class="btn-close ms-1" style="font-size: 0.6rem;" @click="togglePickProduct(sp)"></button>
                  </div>
                </div>
              </div>

              <CButton color="primary" class="w-100 rounded-pill py-2 fw-bold" :disabled="submitting" @click="startGeneration">
                <CSpinner v-if="submitting" size="sm" class="me-2" />
                {{ isAr ? 'أنشئ معاينة مكاني الآن' : 'Generate My Space Preview' }}
              </CButton>
            </CCardBody>
          </CCard>
        </CCol>
      </CRow>
    </div>

    <!-- ================= STEP 3: Honest Queue / Processing Screen ================= -->
    <div v-else-if="step === 3">
      <CCard class="border-0 shadow-sm rounded-4 text-center p-5 mx-auto" style="max-width: 640px;">
        <template v-if="currentConcept?.status === 'quota_wait' || project?.status === 'quota_wait'">
          <div class="fs-1 mb-2">⏳</div>
          <h4 class="fw-bold mb-2">{{ isAr ? 'طلبك محفوظ — حصة التوليد المجانية لليوم اكتملت' : 'Request Saved — Daily Free Quota Reached' }}</h4>
          <p class="text-body-secondary mb-4">
            {{ isAr ? 'سيُستكمل طلبك تلقائياً فور تجديد الحصة المجانية، أو يمكنك ترك رقم واتساب ليراجعه فريقنا يدوياً.' : 'Your preview will resume automatically once the daily free quota resets, or leave your WhatsApp for manual review.' }}
          </p>
        </template>
        <template v-else-if="currentConcept?.status === 'failed' || project?.status === 'needs_review'">
          <div class="fs-1 mb-2">🛠️</div>
          <h4 class="fw-bold mb-2">{{ isAr ? 'تم تحويل طلبك للمراجعة اليدوية' : 'Routed to Manual Review' }}</h4>
          <p class="text-body-secondary mb-3">{{ currentConcept?.error_message || (isAr ? 'تعذر التوليد التلقائي لهذه الصورة، وفريقنا جاهز لمساعدتك.' : 'Automatic generation could not complete; our team can assist manually.') }}</p>
          <CButton color="primary" class="rounded-pill px-4" @click="resetWizard">{{ isAr ? 'جرب صورة أخرى' : 'Try Another Photo' }}</CButton>
        </template>
        <template v-else>
          <CSpinner color="primary" class="mb-3" style="width: 3rem; height: 3rem;" />
          <h4 class="fw-bold mb-2">
            {{ currentConcept?.status === 'processing' ? (isAr ? 'جارٍ تركيب منتجات Sahl في مكانك...' : 'Placing Sahl products in your space...') : (isAr ? 'طلبك في الطابور — يبدأ خلال لحظات...' : 'Queued — starting shortly...') }}
          </h4>
          <p class="text-body-secondary small mb-0">
            {{ isAr ? 'يستغرق التوليد عادةً من 3 إلى 10 ثوانٍ تقريباً (تقدير تقريبي).' : 'Generation typically takes ~3–10 seconds (approximate estimate).' }}
          </p>
        </template>
      </CCard>
    </div>

    <!-- ================= STEP 4: Interactive Preview Studio ================= -->
    <div v-else-if="step === 4 && project && currentConcept">
      <!-- Exact Preview Guidance Banner -->
      <div class="sp-honesty-banner mb-3">
        <strong>{{ isAr ? 'معاينة حقيقية 100% بالمنتج الفعلي:' : '100% Real Product Interactive Studio:' }}</strong>
        {{
          isAr
            ? 'غرفتك كما هي بدون أي تغيير — والتابلوهات المعروضة هي منتجات Sahl الحقيقية بالبكسل! اسحب أي تابلوه على الحائط بالماوس أو الإصبع، واضبط الحجم وميل الحائط والإضاءة بحرية كاملة.'
            : 'Your room stays 100% untouched — every artwork is the real Sahl product! Drag any piece on the wall and fine-tune scale, 3D wall perspective, and room lighting.'
        }}
      </div>

      <CRow class="g-4">
        <!-- Left/Main: Interactive Before/After + Hotspots Canvas -->
        <CCol lg="8">
          <CCard class="border-0 shadow-sm rounded-4 overflow-hidden mb-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 border-bottom">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <strong v-if="allSpaces.length > 1" class="small">
                  {{ isAr ? `الحائط ${activeSpaceIndex + 1} من ${allSpaces.length}` : `Wall ${activeSpaceIndex + 1} of ${allSpaces.length}` }}
                </strong>
                <CButton
                  size="sm"
                  :color="showBeforeOnly ? 'warning' : 'secondary'"
                  variant="outline"
                  class="rounded-pill px-3"
                  @click="showBeforeOnly = !showBeforeOnly"
                >
                  {{ showBeforeOnly ? (isAr ? 'إظهار التابلوهات (بعد)' : 'Show Artworks (After)') : (isAr ? 'معاينة الحائط فارغاً (قبل)' : 'View Bare Wall (Before)') }}
                </CButton>
              </div>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <template v-if="allSpaces.length > 1">
                  <CButton size="sm" color="secondary" variant="outline" class="rounded-pill px-3" :disabled="activeSpaceIndex <= 0" @click="activeSpaceIndex--">
                    {{ isAr ? 'الحائط السابق' : 'Prev Wall' }}
                  </CButton>
                  <CButton size="sm" color="secondary" variant="outline" class="rounded-pill px-3" :disabled="activeSpaceIndex >= allSpaces.length - 1" @click="activeSpaceIndex++">
                    {{ isAr ? 'الحائط التالي' : 'Next Wall' }}
                  </CButton>
                </template>
                <CButton size="sm" color="primary" class="rounded-pill px-3 fw-semibold" @click="addPieceModal = true">
                  + {{ isAr ? 'إضافة منتج على هذا الحائط' : 'Add Product to Wall' }}
                </CButton>
              </div>
            </div>

            <!-- Multi-Wall Switcher Strip (when 2+ walls uploaded) -->
            <div v-if="allSpaces.length > 1" class="sp-walls-strip px-3 py-2 border-bottom d-flex align-items-center gap-2 overflow-auto">
              <button
                v-for="(sp, idx) in allSpaces"
                :key="sp.id"
                type="button"
                class="sp-wall-thumb-btn"
                :class="{ active: activeSpaceIndex === idx }"
                @click="activeSpaceIndex = idx"
              >
                <img v-if="sp.primary_image_url" :src="sp.primary_image_url" :alt="`Wall ${idx + 1}`" />
                <span class="sp-wall-thumb-label">{{ isAr ? `حائط ${idx + 1}` : `Wall ${idx + 1}` }} ✓</span>
              </button>
            </div>

            <!-- Interactive Real-Photo Wall Compositor Stage -->
            <div ref="stageRef" class="sp-stage sp-compositor-stage" @contextmenu.prevent>
              <img
                v-if="currentSpace?.primary_image_url"
                :src="currentSpace.primary_image_url"
                alt="Your actual space"
                class="sp-stage-base-img"
                draggable="false"
              />

              <!-- Real Pixel-Exact Sahl Tableaux (Draggable on the Wall!) -->
              <template v-if="!showBeforeOnly">
                <div
                  v-for="pl in activePlacements"
                  :key="pl.id"
                  class="sp-tableau-layer"
                  :class="{ active: selectedActivePlacement?.id === pl.id, dragging: draggingPlId === pl.id }"
                  :style="tableauStyle(pl)"
                  @pointerdown.stop="onTableauPointerDown(pl, $event)"
                  @pointermove.stop="onTableauPointerMove(pl, $event)"
                  @pointerup.stop="onTableauPointerUp(pl, $event)"
                  @pointercancel.stop="onTableauPointerUp(pl, $event)"
                >
                  <img
                    v-if="pl.product?.cutout_url || pl.product?.image_url"
                    :src="pl.product.cutout_url || pl.product.image_url"
                    :alt="pl.product?.name"
                    class="sp-tableau-img"
                    draggable="false"
                  />
                </div>
              </template>
            </div>

            <!-- Fine-Tune Controls for Selected Tableau (Scale, 3D Perspective, Room Lighting, Shadow) -->
            <div v-if="selectedActivePlacement && !showBeforeOnly" class="p-3 border-top bg-body-tertiary">
              <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                <small class="fw-bold">
                  {{ isAr ? `ضبط القطعة المحددة على الحائط: ${selectedActivePlacement.product?.name}` : `Adjust on Wall: ${selectedActivePlacement.product?.name}` }}
                </small>
                <small class="text-body-secondary">
                  {{ isAr ? 'اسحب التابلوه مباشرة على الصورة لتغيير مكانه' : 'Drag the artwork directly on the wall to move it' }}
                </small>
              </div>
              <CRow class="g-2 align-items-center small">
                <CCol sm="6" md="3">
                  <label class="d-flex justify-content-between mb-1">
                    <span>{{ isAr ? 'الحجم' : 'Scale' }}</span>
                    <strong>{{ Math.round(selectedActivePlacement.w * 100) }}%</strong>
                  </label>
                  <input
                    v-model.number="selectedActivePlacement.w"
                    type="range" min="0.10" max="0.65" step="0.01"
                    class="form-range mb-0"
                    @input="scheduleTransformSave(selectedActivePlacement)"
                  />
                </CCol>
                <CCol sm="6" md="3">
                  <label class="d-flex justify-content-between mb-1">
                    <span>{{ isAr ? 'ميل الحائط (3D)' : 'Wall Angle (3D)' }}</span>
                    <strong>{{ ensureTransform(selectedActivePlacement).rotateY }}°</strong>
                  </label>
                  <input
                    v-model.number="ensureTransform(selectedActivePlacement).rotateY"
                    type="range" min="-45" max="45" step="1"
                    class="form-range mb-0"
                    @input="scheduleTransformSave(selectedActivePlacement)"
                  />
                </CCol>
                <CCol sm="6" md="3">
                  <label class="d-flex justify-content-between mb-1">
                    <span>{{ isAr ? 'إضاءة الغرفة' : 'Lighting' }}</span>
                    <strong>{{ ensureTransform(selectedActivePlacement).brightness }}%</strong>
                  </label>
                  <input
                    v-model.number="ensureTransform(selectedActivePlacement).brightness"
                    type="range" min="70" max="130" step="2"
                    class="form-range mb-0"
                    @input="scheduleTransformSave(selectedActivePlacement)"
                  />
                </CCol>
                <CCol sm="6" md="3">
                  <label class="d-flex justify-content-between mb-1">
                    <span>{{ isAr ? 'عمق الظل' : 'Wall Shadow' }}</span>
                    <strong>{{ ensureTransform(selectedActivePlacement).shadow }}%</strong>
                  </label>
                  <input
                    v-model.number="ensureTransform(selectedActivePlacement).shadow"
                    type="range" min="0" max="100" step="5"
                    class="form-range mb-0"
                    @input="scheduleTransformSave(selectedActivePlacement)"
                  />
                </CCol>
              </CRow>
            </div>
          </CCard>

          <!-- Real Catalog Product Cards for Current Wall (Clickable to Product Page!) -->
          <div class="d-flex flex-column gap-3">
            <CCard v-for="pl in placements" :key="pl.id" class="border-0 shadow-sm rounded-4" :class="{ 'opacity-75': pl.status === 'removed' }">
              <CCardBody v-if="pl.product" class="p-3">
                <div class="d-flex align-items-start gap-3 flex-wrap">
                  <a
                    :href="`/products/${pl.product.slug}`"
                    target="_blank"
                    rel="noopener"
                    class="sp-prod-link-thumb"
                    :title="isAr ? 'عرض صفحة المنتج وصوره' : 'View product details & photos'"
                  >
                    <img
                      v-if="pl.product.image_url"
                      :src="pl.product.image_url"
                      :alt="pl.product.name"
                      class="sp-real-prod-thumb"
                    />
                  </a>
                  <div class="flex-grow-1">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                      <a
                        :href="`/products/${pl.product.slug}`"
                        target="_blank"
                        rel="noopener"
                        class="fw-bold text-decoration-none sp-prod-title-link"
                      >
                        {{ pl.product.name }}
                        <span class="small ms-1">↗</span>
                      </a>
                      <span class="fw-bold text-success fs-5">{{ formatEgp(pl.unit_price_egp) }}</span>
                    </div>
                    <div class="small text-body-secondary mb-2">
                      {{ isAr ? 'المقاس:' : 'Size:' }} <strong>{{ pl.product.dimensions }}</strong> ·
                      {{ isAr ? 'الخامة:' : 'Material:' }} <strong>{{ pl.product.material }}</strong> ·
                      <a :href="`/products/${pl.product.slug}`" target="_blank" rel="noopener" class="text-primary text-decoration-none fw-semibold">
                        {{ isAr ? 'شاهد صور وتفاصيل المنتج' : 'View full product & gallery' }}
                      </a>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                      <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" @click="updatePlacementQty(pl, -1)">-</button>
                        <span class="btn btn-light disabled fw-bold">{{ pl.quantity }}</span>
                        <button type="button" class="btn btn-outline-secondary" @click="updatePlacementQty(pl, 1)">+</button>
                      </div>
                      <CButton size="sm" color="primary" variant="outline" class="rounded-pill" @click="openSwapModal(pl)">
                        {{ isAr ? 'استبدال بمنتج آخر' : 'Swap Product' }}
                      </CButton>
                      <CButton size="sm" color="danger" variant="outline" class="rounded-pill" @click="togglePlacementRemove(pl)">
                        {{ pl.status === 'removed' ? (isAr ? 'استعادة' : 'Restore') : (isAr ? 'إزالة القطعة' : 'Remove') }}
                      </CButton>
                    </div>
                  </div>
                </div>
              </CCardBody>
            </CCard>
          </div>
        </CCol>

        <!-- Right: Live BOM Summary, Installation, Custom Ticket & Quote Form -->
        <CCol lg="4">
          <CCard class="border-0 shadow-sm rounded-4 mb-3">
            <CCardBody class="p-4">
              <h5 class="fw-bold mb-3">{{ isAr ? 'ملخص الباقة والسعر الحي' : 'Live Package Summary' }}</h5>

              <!-- Active Pieces Across All Walls -->
              <div v-for="pl in allProjectPlacements" :key="pl.id" class="d-flex justify-content-between align-items-center py-2 border-bottom small" :class="{ 'opacity-50 text-decoration-line-through': pl.status === 'removed' }">
                <div>
                  <a
                    v-if="pl.product"
                    :href="`/products/${pl.product.slug}`"
                    target="_blank"
                    rel="noopener"
                    class="fw-semibold text-decoration-none sp-prod-title-link"
                  >
                    {{ pl.product.name }} ↗
                  </a>
                  <div class="text-body-secondary">
                    <span v-if="allSpaces.length > 1" class="badge bg-body-secondary text-body me-1">{{ isAr ? `حائط ${pl._wallNum}` : `Wall ${pl._wallNum}` }}</span>
                    {{ pl.quantity }} × {{ formatEgp(pl.unit_price_egp) }}
                  </div>
                </div>
                <div class="fw-bold">{{ formatEgp(pl.line_total_egp) }}</div>
              </div>

              <!-- Subtotal before install -->
              <div class="d-flex justify-content-between py-2 mt-2">
                <span class="small text-body-secondary">{{ isAr ? 'إجمالي المنتجات (قبل التركيب):' : 'Products Subtotal (before install):' }}</span>
                <strong>{{ formatEgp(project.subtotal_egp) }}</strong>
              </div>

              <!-- Installation Option -->
              <div class="p-3 rounded-3 bg-body-tertiary my-2">
                <label class="form-label small fw-bold mb-2">{{ isAr ? 'خيار التركيب (اختياري):' : 'Installation Option (Optional):' }}</label>
                <div class="form-check small mb-1">
                  <input id="instSelf" v-model="quoteForm.installation_option" class="form-check-input" type="radio" value="self_install" />
                  <label class="form-check-label" for="instSelf">{{ isAr ? 'استلام والتركيب بنفسي (0 ج.م)' : 'Self-Install (0 EGP)' }}</label>
                </div>
                <div class="form-check small mb-2">
                  <input id="instSahl" v-model="quoteForm.installation_option" class="form-check-input" type="radio" value="sahl_install" />
                  <label class="form-check-label" for="instSahl">{{ isAr ? 'تركيب بواسطة فريق Sahl (بند منفصل)' : 'Sahl Professional Installation (separate line)' }}</label>
                </div>
                <div v-if="quoteForm.installation_option === 'sahl_install'" class="mt-2">
                  <select v-model="quoteForm.governorate" class="form-select form-select-sm">
                    <option v-for="(rule, key) in installRules" :key="key" :value="key">
                      {{ isAr ? rule.label_ar : rule.label_en }}
                    </option>
                  </select>
                  <div class="small mt-1 fw-semibold text-primary">
                    <template v-if="estimatedInstallFee !== null">
                      {{ isAr ? `تقدير التركيب: ${formatEgp(estimatedInstallFee)}` : `Est. Install: ${formatEgp(estimatedInstallFee)}` }}
                    </template>
                    <template v-else>
                      {{ isAr ? 'التركيب لهذه المحافظة يُسعّر بعد المراجعة البشرية.' : 'Installation for this area is quoted after human review.' }}
                    </template>
                  </div>
                </div>
              </div>

              <div class="d-flex justify-content-between small text-body-secondary py-1">
                <span>{{ isAr ? 'الشحن:' : 'Shipping:' }}</span>
                <span>{{ project.shipping_price != null ? formatEgp(project.shipping_price) : (isAr ? 'يُحدد حسب العنوان' : 'Calculated by address') }}</span>
              </div>

              <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top fs-5 fw-bold">
                <span>{{ isAr ? 'الإجمالي التقديري:' : 'Estimated Total:' }}</span>
                <span class="text-primary">{{ formatEgp(liveGrandTotal) }}</span>
              </div>

              <!-- Custom Ticket Button -->
              <div class="mt-3">
                <CButton
                  v-if="!project.ticket_id"
                  color="dark"
                  variant="outline"
                  size="sm"
                  class="w-100 rounded-pill"
                  @click="customTicketModal = true"
                >
                  {{ isAr ? 'اطلب تعديل خاص / تصميم غير موجود بالكتالوج' : 'Request Custom / Off-Catalog Design' }}
                </CButton>
                <div v-else class="alert alert-info py-2 px-3 small mb-0 rounded-3">
                  {{ isAr ? `تم ربط طلبك بتذكرة تصميم مخصص رقم #${project.ticket_id}` : `Linked to Custom Design Ticket #${project.ticket_id}` }}
                </div>
              </div>

              <!-- Quote Form -->
              <div class="border-top pt-3 mt-3">
                <h6 class="fw-bold mb-2">{{ isAr ? 'اطلب عرض سعر رسمي' : 'Request Official Quote' }}</h6>
                <div class="mb-2">
                  <input v-model="quoteForm.customer_name" class="form-control form-control-sm" :placeholder="isAr ? 'الاسم الكامل' : 'Full Name'" />
                </div>
                <div class="mb-2">
                  <input v-model="quoteForm.customer_phone" class="form-control form-control-sm" :placeholder="isAr ? 'رقم الواتساب (مثال: 010xxxxxxxx)' : 'WhatsApp Number'" />
                </div>
                <div class="mb-2">
                  <textarea v-model="quoteForm.customer_notes" rows="2" class="form-control form-control-sm" :placeholder="isAr ? 'ملاحظات إضافية (اختياري)' : 'Additional notes (optional)'"></textarea>
                </div>
                <CButton color="primary" class="w-100 rounded-pill fw-bold" :disabled="submittingQuote" @click="submitQuote">
                  <CSpinner v-if="submittingQuote" size="sm" class="me-1" />
                  {{ isAr ? 'إرسال طلب عرض السعر' : 'Submit Quote Request' }}
                </CButton>
                <div v-if="quoteSubmitted" class="alert alert-success small py-2 mt-2 mb-0 rounded-3">
                  {{ isAr ? 'تم استلام طلبك! سيراجع فريق Sahl التصميم ويتواصل معك على واتساب.' : 'Quote received! Our team will contact you on WhatsApp.' }}
                </div>
              </div>

              <!-- Deposit-Gated Download -->
              <div class="border-top pt-3 mt-3">
                <CButton
                  v-if="project.download_unlocked"
                  color="success"
                  class="w-100 rounded-pill fw-bold"
                  @click="downloadZip"
                >
                  <CIcon icon="cil-cloud-download" class="me-1" />
                  {{ isAr ? 'تحميل حزمة التصميم وعرض السعر (ZIP)' : 'Download Full Package (ZIP)' }}
                </CButton>
                <div v-else class="small text-body-secondary text-center p-2 rounded-3 bg-body-tertiary">
                  🔒 {{ isAr ? 'التحميل عالي الجودة وحزمة عرض السعر تُفتح تلقائياً بعد تأكيد دفع العربون.' : 'Full-res ZIP package unlocks automatically after deposit confirmation.' }}
                </div>
              </div>

              <!-- Instant Privacy Delete -->
              <div v-if="!project.deposit_paid" class="text-center mt-3">
                <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none p-0" :disabled="deletingData" @click="deleteMyPhotos">
                  {{ isAr ? 'حذف صوري وبيانات المعاينة فوراً' : 'Delete my photos immediately' }}
                </button>
              </div>
            </CCardBody>
          </CCard>
        </CCol>
      </CRow>
    </div>

    <!-- Swap Product Modal -->
    <CModal :visible="swapModalVisible" size="lg" @close="swapModalVisible = false">
      <CModalHeader>
        <CModalTitle>{{ isAr ? 'استبدال القطعة بمنتج آخر من الكتالوج' : 'Swap with Another Catalog Product' }}</CModalTitle>
      </CModalHeader>
      <CModalBody>
        <input v-model="swapSearch" class="form-control form-control-sm mb-3" :placeholder="isAr ? 'ابحث باسم المنتج أو الخامة أو المقاس...' : 'Search by name, material or size...'" />
        <div class="row g-2" style="max-height: 420px; overflow-y: auto;">
          <div v-for="c in filteredCatalog" :key="c.id" class="col-sm-6">
            <div class="d-flex align-items-center gap-2 p-2 border rounded-3 h-100">
              <img v-if="c.image_url" :src="c.image_url" :alt="c.name" style="width: 58px; height: 58px; object-fit: cover; border-radius: 8px;" />
              <div class="flex-grow-1 small">
                <div class="fw-bold">{{ c.name }}</div>
                <div class="text-body-secondary">{{ c.dimensions }} · {{ formatEgp(c.price_egp) }}</div>
                <div v-if="swapTargetPlacement" class="fw-semibold" :class="(c.price_egp - swapTargetPlacement.unit_price_egp) > 0 ? 'text-danger' : 'text-success'">
                  {{ (c.price_egp - swapTargetPlacement.unit_price_egp) >= 0 ? '+' : '' }}{{ formatEgp(c.price_egp - swapTargetPlacement.unit_price_egp) }}
                </div>
              </div>
              <CButton size="sm" color="primary" :disabled="swapping" @click="confirmSwap(c)">
                {{ isAr ? 'اختيار' : 'Pick' }}
              </CButton>
            </div>
          </div>
        </div>
      </CModalBody>
    </CModal>

    <!-- Custom Ticket Modal -->
    <CModal :visible="customTicketModal" @close="customTicketModal = false">
      <CModalHeader>
        <CModalTitle>{{ isAr ? 'اطلب تعديل خاص / تصميم غير موجود بالكتالوج' : 'Request Custom / Off-Catalog Design' }}</CModalTitle>
      </CModalHeader>
      <CModalBody>
        <p class="small text-body-secondary">
          {{ isAr ? 'سيتم فتح تذكرة تصميم مخصص تلقائياً وربطها بمشروع المعاينة الحالي بكل تفاصيل المكان والقطع.' : 'A custom design ticket will be created and linked automatically with your space context.' }}
        </p>
        <textarea v-model="customTicketNotes" rows="4" class="form-control" :placeholder="isAr ? 'اكتب تفاصيل التعديل المطلوب (مقاس خاص، لوجو، خط معين، ألوان خاصة)...' : 'Describe your custom request...'"></textarea>
      </CModalBody>
      <CModalFooter>
        <CButton color="secondary" variant="outline" @click="customTicketModal = false">{{ isAr ? 'إلغاء' : 'Cancel' }}</CButton>
        <CButton color="primary" :disabled="creatingTicket" @click="submitCustomTicket">
          <CSpinner v-if="creatingTicket" size="sm" class="me-1" />
          {{ isAr ? 'إنشاء تذكرة التصميم المخصص' : 'Create Custom Ticket' }}
        </CButton>
      </CModalFooter>
    </CModal>
    <!-- Visual Product Picker Modal (Step 2) -->
    <CModal :visible="pickerModalVisible" size="lg" @close="pickerModalVisible = false">
      <CModalHeader>
        <CModalTitle>{{ isAr ? 'اختر منتجاً أو منتجين بالصور لتجربتهما في مكانك' : 'Visually Pick 1–2 Products for Your Space' }}</CModalTitle>
      </CModalHeader>
      <CModalBody>
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <input v-model="pickerSearch" class="form-control form-control-sm flex-grow-1" style="max-width: 340px;" :placeholder="isAr ? 'ابحث بالاسم أو المقاس أو الخامة...' : 'Search by name, size or material...'" />
          <CButton v-if="activePickedIds.length" size="sm" color="danger" variant="outline" @click="clearActivePickedProducts">
            {{ isAr ? 'ترك الاختيار تلقائياً للنظام' : 'Reset to Auto' }}
          </CButton>
        </div>
        <div class="row g-3" style="max-height: 460px; overflow-y: auto;">
          <div v-for="c in filteredPickerCatalog" :key="c.id" class="col-6 col-md-4">
            <div
              class="sp-visual-pick-card h-100"
              :class="{ picked: activePickedIds.includes(c.id) }"
              @click="togglePickProduct(c)"
            >
              <div class="sp-visual-pick-img-wrap">
                <img v-if="c.image_url" :src="c.image_url" :alt="c.name" />
                <span v-if="activePickedIds.includes(c.id)" class="sp-visual-pick-check">✓</span>
              </div>
              <div class="p-2">
                <div class="fw-bold small text-truncate">{{ c.name }}</div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                  <span class="badge bg-body-secondary text-body" style="font-size: 0.7rem;">{{ c.dimensions }}</span>
                  <span class="fw-bold text-primary small">{{ formatEgp(c.price_egp) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </CModalBody>
      <CModalFooter>
        <small class="text-body-secondary me-auto">
          {{ isAr ? `تم اختيار ${activePickedIds.length} من 2` : `Selected ${activePickedIds.length} of 2` }}
        </small>
        <CButton color="primary" class="rounded-pill px-4" @click="pickerModalVisible = false">
          {{ isAr ? 'تأكيد الاختيار' : 'Confirm Selection' }}
        </CButton>
      </CModalFooter>
    </CModal>
    <!-- Add Product to Current Wall Modal -->
    <CModal :visible="addPieceModal" size="lg" @close="addPieceModal = false">
      <CModalHeader>
        <CModalTitle>{{ isAr ? 'إضافة منتج آخر على هذا الحائط' : 'Add Another Product to This Wall' }}</CModalTitle>
      </CModalHeader>
      <CModalBody>
        <input v-model="addPieceSearch" class="form-control form-control-sm mb-3" :placeholder="isAr ? 'ابحث بالاسم أو المقاس أو الخامة...' : 'Search by name, size or material...'" />
        <div class="row g-3" style="max-height: 440px; overflow-y: auto;">
          <div v-for="c in filteredAddCatalog" :key="c.id" class="col-6 col-md-4">
            <div class="sp-visual-pick-card h-100" @click="addPieceToCurrentWall(c)">
              <div class="sp-visual-pick-img-wrap">
                <img v-if="c.cutout_url || c.image_url" :src="c.cutout_url || c.image_url" :alt="c.name" />
              </div>
              <div class="p-2">
                <div class="fw-bold small text-truncate">{{ c.name }}</div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                  <span class="badge bg-body-secondary text-body" style="font-size: 0.7rem;">{{ c.dimensions }}</span>
                  <span class="fw-bold text-primary small">{{ formatEgp(c.price_egp) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </CModalBody>
    </CModal>
  </div>
</template>
