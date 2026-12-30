import { computed, ref } from 'vue'

const KEY = 'tt_compare_ids'
export const MAX_COMPARE = 4
const EMPTY = { ids: [], categoryId: 0, items: [] }

function sanitizeIds(raw) {
  const list = Array.isArray(raw) ? raw : []
  const ids = []
  for (const value of list) {
    const id = Number(value)
    if (!Number.isInteger(id) || id <= 0 || ids.includes(id)) continue
    ids.push(id)
    if (ids.length >= MAX_COMPARE) break
  }
  return ids
}

function sanitizeItems(raw, ids) {
  const list = Array.isArray(raw) ? raw : []
  return ids.map((id) => {
    const item = list.find((entry) => Number(entry?.id) === id)
    if (!item) return null
    return { id, name: String(item.name || ''), name_en: String(item.name_en || '') }
  }).filter(Boolean)
}

function read() {
  try {
    const raw = localStorage.getItem(KEY)
    if (!raw) return { ...EMPTY }
    const saved = JSON.parse(raw)
    if (Array.isArray(saved)) {
      const ids = sanitizeIds(saved)
      return { ids, categoryId: 0, items: [] }
    }
    if (saved && typeof saved === 'object') {
      const ids = sanitizeIds(saved.ids)
      return {
        ids,
        categoryId: Number(saved.categoryId || 0) || 0,
        items: sanitizeItems(saved.items, ids),
      }
    }
    return { ...EMPTY }
  } catch (e) {
    return { ...EMPTY }
  }
}

const saved = read()
export const compareIds = ref(saved.ids)
export const compareCategoryId = ref(saved.categoryId)
export const compareItems = ref(saved.items)
export const compareCount = computed(() => compareIds.value.length)

function persist() {
  try {
    localStorage.setItem(KEY, JSON.stringify({
      ids: compareIds.value,
      categoryId: compareCategoryId.value,
      items: compareItems.value,
    }))
  } catch (e) { /* storage unavailable */ }
}

export function isCompared(id) {
  return compareIds.value.includes(Number(id))
}

export function removeCompare(id) {
  const num = Number(id)
  if (!compareIds.value.includes(num)) return
  compareIds.value = compareIds.value.filter((value) => value !== num)
  compareItems.value = compareItems.value.filter((value) => Number(value.id) !== num)
  if (!compareIds.value.length) compareCategoryId.value = 0
  persist()
}

export function toggleCompare(product) {
  const id = Number(product?.id)
  if (!id) return { ok: false, reason: 'invalid' }
  if (isCompared(id)) {
    removeCompare(id)
    return { ok: true, removed: true }
  }
  const categoryId = Number(product.main_category_id ?? product.main_category?.id ?? product.category?.id ?? 0)
  const firstId = compareIds.value[0]
  if (firstId && compareCategoryId.value && categoryId && compareCategoryId.value !== categoryId) {
    return { ok: false, reason: 'category' }
  }
  if (compareIds.value.length >= MAX_COMPARE) return { ok: false, reason: 'limit' }
  compareCategoryId.value = categoryId || compareCategoryId.value || 0
  compareItems.value = [
    ...compareItems.value.filter((value) => Number(value.id) !== id),
    { id, name: product.name || '', name_en: product.name_en || '' },
  ]
  compareIds.value = [...compareIds.value, id]
  persist()
  return { ok: true, removed: false }
}

export function clearCompare() {
  compareIds.value = []
  compareCategoryId.value = 0
  compareItems.value = []
  persist()
}

if (typeof window !== 'undefined') {
  window.addEventListener('storage', (event) => {
    if (event.key !== KEY) return
    const next = read()
    compareIds.value = next.ids
    compareCategoryId.value = next.categoryId
    compareItems.value = next.items
  })
}
