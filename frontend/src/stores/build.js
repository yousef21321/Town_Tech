import { computed, ref } from 'vue'
import api, { extractErrors } from '@/api'

const SELECTION_KEY = 'tt_build_selection'
const PLATFORM_KEY = 'tt_build_platform'

function loadSelection() {
  try {
    const raw = JSON.parse(localStorage.getItem(SELECTION_KEY) || '{}')
    const out = {}
    if (raw && typeof raw === 'object') {
      for (const [slot, val] of Object.entries(raw)) {
        const id = Number(val && typeof val === 'object' ? val.product_id : val)
        const qty = Number(val && typeof val === 'object' ? val.quantity : 1)
        if (id > 0) out[slot] = { product_id: id, quantity: Number.isFinite(qty) && qty > 0 ? Math.min(99, Math.floor(qty)) : 1 }
      }
    }
    return out
  } catch (e) {
    return {}
  }
}

function normalizePlatform(value) {
  const v = String(value || '').trim().toLowerCase()
  if (!v) return ''
  // allow simple slugs (amd, intel, future ones)
  return /^[a-z0-9][a-z0-9_-]*$/.test(v) ? v : ''
}

function loadPlatform() {
  try {
    return normalizePlatform(localStorage.getItem(PLATFORM_KEY))
  } catch (e) { return '' }
}

export const buildConfig = ref({ slots: [], assembly_fee_egp: '0.00', use_cases: [] })
export const configLoaded = ref(false)
export const selection = ref(loadSelection())
export const buildPlatform = ref(loadPlatform())
export const preview = ref(null)
export const previewLoading = ref(false)
export const previewError = ref('')

let configPromise = null
let previewSeq = 0

function persist() {
  try {
    localStorage.setItem(SELECTION_KEY, JSON.stringify(selection.value))
    if (buildPlatform.value) localStorage.setItem(PLATFORM_KEY, buildPlatform.value)
    else localStorage.removeItem(PLATFORM_KEY)
  } catch (e) { /* ignore */ }
}

export async function loadBuildConfig(force = false) {
  if (configPromise && !force) return configPromise
  configPromise = api.get('/api/build/config').then(({ data }) => {
    buildConfig.value = data
    configLoaded.value = true
    return data
  })
  return configPromise
}

export function slotInfo(slot) {
  return buildConfig.value.slots.find((s) => s.key === slot) || null
}

export async function refreshPreview() {
  const mySeq = ++previewSeq
  previewLoading.value = true
  previewError.value = ''
  try {
    const payload = { items: selection.value }
    if (buildPlatform.value) payload.platform = buildPlatform.value
    const { data } = await api.post('/api/build/preview', payload)
    if (mySeq === previewSeq) {
      preview.value = data
      previewError.value = ''
    }
    return data
  } catch (e) {
    if (mySeq === previewSeq) {
      previewError.value = extractErrors(e).items || e?.response?.data?.message || ''
    }
    return null
  } finally {
    if (mySeq === previewSeq) previewLoading.value = false
  }
}

export async function initBuilder() {
  await loadBuildConfig()
  await refreshPreview()
}

export function setSlot(slot, product, quantity = 1) {
  const info = slotInfo(slot)
  const editable = !!info?.qty_editable
  const qty = editable ? Math.max(1, Math.min(99, Number(quantity) || 1)) : 1
  selection.value = { ...selection.value, [slot]: { product_id: product.id, quantity: qty } }
  persist()
  return refreshPreview()
}

export function setSlotQuantity(slot, quantity) {
  const current = selection.value[slot]
  if (!current) return Promise.resolve(null)
  const info = slotInfo(slot)
  const qty = info?.qty_editable ? Math.max(1, Math.min(99, Number(quantity) || 1)) : 1
  selection.value = { ...selection.value, [slot]: { ...current, quantity: qty } }
  persist()
  return refreshPreview()
}

export function removeSlot(slot) {
  if (!selection.value[slot]) return Promise.resolve(null)
  const next = { ...selection.value }
  delete next[slot]
  selection.value = next
  persist()
  return refreshPreview()
}

export function clearSelection() {
  selection.value = {}
  persist()
  return refreshPreview()
}

export function setPlatform(value, { force = false } = {}) {
  const next = normalizePlatform(value)
  const prev = buildPlatform.value
  if (next === prev) return { changed: false, cleared: false }
  const hasLocked = !!(selection.value.cpu || selection.value.motherboard)
  if (!force && hasLocked && prev && next && prev !== next) {
    return { changed: false, cleared: false, needsConfirm: true }
  }
  buildPlatform.value = next
  let cleared = false
  if (hasLocked && prev && next && prev !== next) {
    const s = { ...selection.value }
    delete s.cpu
    delete s.motherboard
    selection.value = s
    cleared = true
  }
  persist()
  refreshPreview()
  return { changed: true, cleared }
}

export function replaceSelection(items, { refresh = true } = {}) {
  const next = {}
  for (const item of items || []) {
    if (item && item.slot && item.product_id) {
      next[item.slot] = { product_id: Number(item.product_id), quantity: Math.max(1, Number(item.quantity) || 1) }
    }
  }
  selection.value = next
  persist()
  return refresh ? refreshPreview() : Promise.resolve(null)
}

export function slotQuantity(slot) {
  return selection.value[slot]?.quantity || 1
}

export const selectedSlotCount = computed(() => Object.keys(selection.value).length)

function issueKey(issue) {
  return `${issue.slot}|${issue.code}|${issue.message_ar || issue.message_en || ''}`
}

async function previewCall(items) {
  const payload = { items }
  if (buildPlatform.value) payload.platform = buildPlatform.value
  const { data } = await api.post('/api/build/preview', payload)
  return data
}

/**
 * Live compatibility of a single product against the parts already in the customer's build.
 * Compares the evaluation with and without the product in its slot, so only conflicts
 * introduced by this product are reported.
 * Returns { state: 'ok' | 'warn' | 'bad' | 'na', hard: [], soft: [] }.
 */
export async function evaluateProduct(product) {
  if (!product || !product.can_build || !product.build_slot) {
    return { state: 'na', hard: [], soft: [] }
  }
  const slot = product.build_slot
  const existing = selection.value[slot]
  const baseItems = { ...selection.value }
  if (existing && Number(existing.product_id) === Number(product.id)) {
    delete baseItems[slot]
  }
  const withItems = {
    ...selection.value,
    [slot]: { product_id: product.id, quantity: existing?.quantity || 1 },
  }
  try {
    const [base, next] = await Promise.all([previewCall(baseItems), previewCall(withItems)])
    const baseKeys = new Set((base.issues || []).map(issueKey))
    const fresh = (next.issues || []).filter((i) => !baseKeys.has(issueKey(i)))
    const hard = fresh.filter((i) => i.severity === 'hard')
    const soft = fresh.filter((i) => i.severity !== 'hard')
    if (hard.length) return { state: 'bad', hard, soft }
    if (soft.length) return { state: 'warn', hard, soft }
    return { state: 'ok', hard: [], soft: [] }
  } catch (e) {
    try {
      const solo = await previewCall({ [slot]: { product_id: product.id, quantity: 1 } })
      return { state: 'ok', hard: [], soft: [], errors: solo.issues || [] }
    } catch (err) {
      return { state: 'na', hard: [], soft: [] }
    }
  }
}

export const buildStore = {
  buildConfig,
  configLoaded,
  selection,
  buildPlatform,
  preview,
  previewLoading,
  previewError,
  selectedSlotCount,
  initBuilder,
  loadBuildConfig,
  refreshPreview,
  setSlot,
  setSlotQuantity,
  removeSlot,
  clearSelection,
  replaceSelection,
  setPlatform,
  slotQuantity,
  slotInfo,
  evaluateProduct,
}
