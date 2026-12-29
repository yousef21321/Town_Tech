import { computed, ref } from 'vue'

const KEY = 'tt_compare_ids'
function read() {
  try {
    const saved = JSON.parse(localStorage.getItem(KEY) || '[]')
    if (Array.isArray(saved)) return { ids: saved.map(Number).filter((id) => Number.isInteger(id) && id > 0).slice(0, 4), categoryId: 0, items: [] }
    const items = Array.isArray(saved.items) ? saved.items : []
    return { ids: (saved.ids || []).map(Number).filter((id) => Number.isInteger(id) && id > 0).slice(0, 4), categoryId: Number(saved.categoryId || 0), items }
  } catch (e) { return { ids: [], categoryId: 0, items: [] } }
}
const saved = read()
export const compareIds = ref(saved.ids)
export const compareCategoryId = ref(saved.categoryId)
export const compareItems = ref(saved.items)
export const compareCount = computed(() => compareIds.value.length)
function persist() { try { localStorage.setItem(KEY, JSON.stringify({ ids: compareIds.value, categoryId: compareCategoryId.value, items: compareItems.value })) } catch (e) { /* storage unavailable */ } }
export function isCompared(id) { return compareIds.value.includes(Number(id)) }
export function toggleCompare(product) {
  const id = Number(product?.id)
  if (!id) return { ok: false, reason: 'invalid' }
  if (isCompared(id)) {
    compareIds.value = compareIds.value.filter((value) => value !== id)
    compareItems.value = compareItems.value.filter((value) => value.id !== id)
    if (!compareIds.value.length) compareCategoryId.value = 0
    persist(); return { ok: true, removed: true }
  }
  const categoryId = Number(product.main_category_id ?? product.main_category?.id ?? product.category?.id ?? 0)
  const firstId = compareIds.value[0]
  if (firstId && compareCategoryId.value && categoryId && compareCategoryId.value !== categoryId) return { ok: false, reason: 'category' }
  if (compareIds.value.length >= 4) return { ok: false, reason: 'limit' }
  compareCategoryId.value = categoryId || compareCategoryId.value || 0
  compareItems.value = [...compareItems.value.filter((value) => value.id !== id), { id, name: product.name || '', name_en: product.name_en || '' }]
  compareIds.value = [...compareIds.value, id]; persist(); return { ok: true, removed: false }
}
export function clearCompare() { compareIds.value = []; compareCategoryId.value = 0; compareItems.value = []; try { localStorage.removeItem(KEY) } catch (e) { /* storage unavailable */ } }
