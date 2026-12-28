<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/api'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const types = ref([])
const loading = ref(true)
const modalVisible = ref(false)
const editing = ref(false)
const saving = ref(false)
const form = ref(emptyForm())

const search = ref('')
const kindFilter = ref('all')
const statusFilter = ref('all')

function emptyForm() {
  return {
    id: null,
    name: '',
    slug: '',
    kind: 'physical',
    is_active: true,
    sort_order: 0,
  }
}

const stats = computed(() => {
  const list = types.value || []
  return {
    total: list.length,
    physical: list.filter((t) => t.kind === 'physical').length,
    digital: list.filter((t) => t.kind === 'digital').length,
    active: list.filter((t) => t.is_active).length,
  }
})

const filteredTypes = computed(() => {
  const q = search.value.trim().toLowerCase()
  return (types.value || []).filter((t) => {
    const matchesQuery =
      !q ||
      String(t.name || '').toLowerCase().includes(q) ||
      String(t.slug || '').toLowerCase().includes(q)
    const matchesKind = kindFilter.value === 'all' || t.kind === kindFilter.value
    const matchesStatus =
      statusFilter.value === 'all' ||
      (statusFilter.value === 'active' ? !!t.is_active : !t.is_active)
    return matchesQuery && matchesKind && matchesStatus
  })
})

async function fetchTypes() {
  loading.value = true
  try {
    const { data } = await api.get('/api/product-types')
    types.value = Array.isArray(data) ? data : (data.data || [])
  } catch (e) {
    toast.error('Failed to load product types.')
  } finally {
    loading.value = false
  }
}

function openCreate() {
  form.value = emptyForm()
  editing.value = false
  modalVisible.value = true
}

function openEdit(type) {
  form.value = { ...emptyForm(), ...type }
  editing.value = true
  modalVisible.value = true
}

function slugify(value) {
  return String(value || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')
}

function onNameInput() {
  if (!editing.value) {
    form.value.slug = slugify(form.value.name)
  }
}

async function save() {
  saving.value = true
  try {
    const payload = {
      name: form.value.name,
      slug: form.value.slug || slugify(form.value.name),
      kind: form.value.kind,
      is_active: !!form.value.is_active,
      sort_order: Number(form.value.sort_order || 0),
    }

    if (editing.value) {
      await api.put(`/api/product-types/${form.value.id}`, payload)
      toast.success('Product type updated.')
    } else {
      await api.post('/api/product-types', payload)
      toast.success('Product type created.')
    }
    modalVisible.value = false
    await fetchTypes()
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to save product type.')
  } finally {
    saving.value = false
  }
}

async function remove(type) {
  if (!confirm(`Delete "${type.name}"?`)) return
  try {
    await api.delete(`/api/product-types/${type.id}`)
    toast.success('Product type deleted.')
    await fetchTypes()
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to delete product type.')
  }
}

function kindLabel(kind) {
  return kind === 'digital' ? 'Digital' : 'Physical'
}

function kindHint(kind) {
  return kind === 'digital'
    ? 'Delivered as files/downloads. No shipping required.'
    : 'Shipped goods with inventory and delivery handling.'
}

onMounted(fetchTypes)
</script>

<template>
  <div class="pt-page">
    <!-- Page header -->
    <div class="pt-header">
      <div class="pt-header__left">
        <div class="pt-header__eyebrow">
          <span class="pt-eyebrow-dot"></span>
          Catalog configuration
        </div>
        <h1 class="pt-header__title">Product Types</h1>
        <p class="pt-header__subtitle">
          Define how products behave across your store — from shippable goods to downloadable items.
        </p>
      </div>
      <div class="pt-header__right">
        <CButton class="pt-btn-primary" @click="openCreate">
          <CIcon icon="cil-plus" class="me-2" />
          New product type
        </CButton>
      </div>
    </div>

    <!-- Stats -->
    <CRow class="g-3 mb-4">
      <CCol :sm="6" :xl="3">
        <div class="pt-stat">
          <div class="pt-stat__icon pt-stat__icon--brand">
            <CIcon icon="cil-layers" size="lg" />
          </div>
          <div class="pt-stat__body">
            <div class="pt-stat__value">{{ stats.total }}</div>
            <div class="pt-stat__label">Total types</div>
          </div>
        </div>
      </CCol>
      <CCol :sm="6" :xl="3">
        <div class="pt-stat">
          <div class="pt-stat__icon pt-stat__icon--success">
            <span class="pt-stat__glyph">📦</span>
          </div>
          <div class="pt-stat__body">
            <div class="pt-stat__value">{{ stats.physical }}</div>
            <div class="pt-stat__label">Physical</div>
          </div>
        </div>
      </CCol>
      <CCol :sm="6" :xl="3">
        <div class="pt-stat">
          <div class="pt-stat__icon pt-stat__icon--info">
            <span class="pt-stat__glyph">⬇</span>
          </div>
          <div class="pt-stat__body">
            <div class="pt-stat__value">{{ stats.digital }}</div>
            <div class="pt-stat__label">Digital</div>
          </div>
        </div>
      </CCol>
      <CCol :sm="6" :xl="3">
        <div class="pt-stat">
          <div class="pt-stat__icon pt-stat__icon--muted">
            <span class="pt-stat__glyph pt-stat__glyph--dot"></span>
          </div>
          <div class="pt-stat__body">
            <div class="pt-stat__value">{{ stats.active }}</div>
            <div class="pt-stat__label">Active</div>
          </div>
        </div>
      </CCol>
    </CRow>

    <!-- Main panel -->
    <CCard class="pt-panel">
      <div class="pt-panel__toolbar">
        <div class="pt-panel__toolbar-left">
          <div class="pt-search">
            <CIcon icon="cil-search" class="pt-search__icon" />
            <input
              v-model="search"
              class="pt-search__input"
              type="text"
              placeholder="Search by name or slug…"
            />
          </div>
        </div>
        <div class="pt-panel__toolbar-right">
          <div class="pt-filter-group">
            <label class="pt-filter-label">Kind</label>
            <select v-model="kindFilter" class="pt-select">
              <option value="all">All kinds</option>
              <option value="physical">Physical</option>
              <option value="digital">Digital</option>
            </select>
          </div>
          <div class="pt-filter-group">
            <label class="pt-filter-label">Status</label>
            <select v-model="statusFilter" class="pt-select">
              <option value="all">All statuses</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
          <div class="pt-result-count">
            <span class="pt-result-count__num">{{ filteredTypes.length }}</span>
            <span class="pt-result-count__label">result{{ filteredTypes.length === 1 ? '' : 's' }}</span>
          </div>
        </div>
      </div>

      <div v-if="loading" class="pt-state">
        <CSpinner color="primary" />
        <p class="pt-state__text">Loading product types…</p>
      </div>

      <div v-else-if="!types.length" class="pt-empty">
        <div class="pt-empty__icon-wrap">
          <CIcon icon="cil-layers" size="3xl" />
        </div>
        <h4 class="pt-empty__title">No product types yet</h4>
        <p class="pt-empty__text">
          Product types define how items are sold and fulfilled. Create your first one to get started.
        </p>
        <CButton class="pt-btn-primary" @click="openCreate">
          <CIcon icon="cil-plus" class="me-2" /> Create product type
        </CButton>
      </div>

      <div v-else-if="!filteredTypes.length" class="pt-empty pt-empty--compact">
        <div class="pt-empty__icon-wrap pt-empty__icon-wrap--sm">
          <CIcon icon="cil-search" size="xl" />
        </div>
        <h5 class="pt-empty__title">No matches</h5>
        <p class="pt-empty__text">Try adjusting your search or filters.</p>
        <CButton color="secondary" variant="outline" size="sm" @click="search = ''; kindFilter = 'all'; statusFilter = 'all'">
          Clear filters
        </CButton>
      </div>

      <div v-else class="pt-table-wrap">
        <CTable hover responsive align="middle" class="pt-table mb-0">
          <CTableHead>
            <CTableRow>
              <CTableHeaderCell class="pt-th">Type</CTableHeaderCell>
              <CTableHeaderCell class="pt-th">Slug</CTableHeaderCell>
              <CTableHeaderCell class="pt-th">Behavior</CTableHeaderCell>
              <CTableHeaderCell class="pt-th">Products</CTableHeaderCell>
              <CTableHeaderCell class="pt-th">Status</CTableHeaderCell>
              <CTableHeaderCell class="pt-th">Sort</CTableHeaderCell>
              <CTableHeaderCell class="pt-th text-end">Actions</CTableHeaderCell>
            </CTableRow>
          </CTableHead>
          <CTableBody>
            <CTableRow v-for="t in filteredTypes" :key="t.id" class="pt-row">
              <CTableDataCell>
                <div class="pt-type-cell">
                  <div class="pt-type-avatar" :class="t.kind === 'digital' ? 'pt-type-avatar--digital' : 'pt-type-avatar--physical'">
                    <span class="pt-type-avatar__icon">{{ t.kind === 'digital' ? '⬇' : '📦' }}</span>
                  </div>
                  <div class="pt-type-meta">
                    <div class="pt-type-name">{{ t.name }}</div>
                    <div class="pt-type-sub">{{ kindLabel(t.kind) }} product type</div>
                  </div>
                </div>
              </CTableDataCell>
              <CTableDataCell>
                <span class="pt-slug">{{ t.slug }}</span>
              </CTableDataCell>
              <CTableDataCell>
                <span class="pt-kind-pill" :class="t.kind === 'digital' ? 'pt-kind-pill--digital' : 'pt-kind-pill--physical'">
                  <span class="pt-kind-pill__dot"></span>
                  {{ kindLabel(t.kind) }}
                </span>
              </CTableDataCell>
              <CTableDataCell>
                <span class="pt-count-badge">{{ t.products_count || 0 }}</span>
              </CTableDataCell>
              <CTableDataCell>
                <span class="pt-status" :class="t.is_active ? 'pt-status--active' : 'pt-status--inactive'">
                  <span class="pt-status__dot"></span>
                  {{ t.is_active ? 'Active' : 'Inactive' }}
                </span>
              </CTableDataCell>
              <CTableDataCell>
                <span class="pt-sort">{{ t.sort_order }}</span>
              </CTableDataCell>
              <CTableDataCell class="text-end">
                <div class="pt-actions">
                  <button class="pt-action-btn pt-action-btn--edit" title="Edit" @click="openEdit(t)">
                    <CIcon icon="cil-pencil" size="sm" />
                  </button>
                  <button class="pt-action-btn pt-action-btn--delete" title="Delete" @click="remove(t)">
                    <CIcon icon="cil-trash" size="sm" />
                  </button>
                </div>
              </CTableDataCell>
            </CTableRow>
          </CTableBody>
        </CTable>
      </div>

      <div v-if="!loading && filteredTypes.length" class="pt-panel__footer">
        <span class="pt-panel__footer-text">
          Showing <strong>{{ filteredTypes.length }}</strong> of <strong>{{ types.length }}</strong> type{{ types.length === 1 ? '' : 's' }}
        </span>
      </div>
    </CCard>

    <!-- Modal -->
    <CModal :visible="modalVisible" @close="modalVisible = false" backdrop="static" alignment="center" class="pt-modal">
      <CModalHeader class="pt-modal__header">
        <div>
          <div class="pt-modal__eyebrow">{{ editing ? 'Update configuration' : 'New configuration' }}</div>
          <CModalTitle class="pt-modal__title">
            {{ editing ? 'Edit product type' : 'Create product type' }}
          </CModalTitle>
        </div>
      </CModalHeader>
      <CModalBody class="pt-modal__body">
        <div class="pt-form-section">
          <div class="pt-form-section__label">Basic information</div>
          <CRow class="g-3">
            <CCol :md="7">
              <label class="pt-label">Name <span class="pt-label__req">*</span></label>
              <CFormInput
                v-model="form.name"
                class="pt-input"
                placeholder="e.g. Handmade, Digital download"
                @input="onNameInput"
              />
            </CCol>
            <CCol :md="5">
              <label class="pt-label">Slug</label>
              <CFormInput
                v-model="form.slug"
                class="pt-input pt-input--mono"
                placeholder="handmade"
              />
              <div class="pt-help">Used in URLs and API references.</div>
            </CCol>
          </CRow>
        </div>

        <div class="pt-form-section">
          <div class="pt-form-section__label">Behavior & visibility</div>
          <CRow class="g-3">
            <CCol :md="6">
              <label class="pt-label">Behavior (kind) <span class="pt-label__req">*</span></label>
              <div class="pt-kind-select">
                <label class="pt-kind-option" :class="{ 'is-selected': form.kind === 'physical' }">
                  <input type="radio" name="pt-kind" value="physical" v-model="form.kind" class="pt-kind-option__input" />
                  <span class="pt-kind-option__icon">📦</span>
                  <span class="pt-kind-option__content">
                    <span class="pt-kind-option__title">Physical</span>
                    <span class="pt-kind-option__desc">Shipping & inventory</span>
                  </span>
                </label>
                <label class="pt-kind-option" :class="{ 'is-selected': form.kind === 'digital' }">
                  <input type="radio" name="pt-kind" value="digital" v-model="form.kind" class="pt-kind-option__input" />
                  <span class="pt-kind-option__icon">⬇</span>
                  <span class="pt-kind-option__content">
                    <span class="pt-kind-option__title">Digital</span>
                    <span class="pt-kind-option__desc">Downloads & files</span>
                  </span>
                </label>
              </div>
              <div class="pt-kind-hint">
                <span class="pt-kind-hint__dot"></span>
                {{ kindHint(form.kind) }}
              </div>
            </CCol>
            <CCol :md="3" :sm="6">
              <label class="pt-label">Status</label>
              <CFormSelect v-model="form.is_active" class="pt-input">
                <option :value="true">Active</option>
                <option :value="false">Inactive</option>
              </CFormSelect>
              <div class="pt-help">Inactive types are hidden from selection.</div>
            </CCol>
            <CCol :md="3" :sm="6">
              <label class="pt-label">Sort order</label>
              <CFormInput v-model.number="form.sort_order" type="number" min="0" class="pt-input" />
              <div class="pt-help">Lower numbers appear first.</div>
            </CCol>
          </CRow>
        </div>
      </CModalBody>
      <CModalFooter class="pt-modal__footer">
        <CButton color="secondary" variant="ghost" class="pt-btn-ghost" @click="modalVisible = false">
          Cancel
        </CButton>
        <CButton class="pt-btn-primary" :disabled="saving || !form.name" @click="save">
          <CSpinner v-if="saving" size="sm" class="me-2" />
          {{ editing ? 'Save changes' : 'Create type' }}
        </CButton>
      </CModalFooter>
    </CModal>
  </div>
</template>

<style scoped>
.pt-page {
  padding-bottom: 1rem;
}

/* Header */
.pt-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1.5rem;
  margin-bottom: 1.5rem;
  flex-wrap: wrap;
}
.pt-header__eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--sahl-primary);
  margin-bottom: 0.6rem;
}
.pt-eyebrow-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--sahl-primary);
  box-shadow: 0 0 0 4px rgba(232, 137, 0, 0.12);
}
.pt-header__title {
  margin: 0;
  font-size: 1.85rem;
  font-weight: 700;
  color: var(--sahl-ink);
  letter-spacing: -0.02em;
  line-height: 1.2;
}
.pt-header__subtitle {
  margin: 0.45rem 0 0;
  color: var(--sahl-muted);
  font-size: 0.92rem;
  max-width: 640px;
}
.pt-header__right {
  padding-top: 0.35rem;
}

/* Primary button */
.pt-btn-primary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  padding: 0.7rem 1.25rem;
  border: none;
  border-radius: 10px;
  background: var(--gradient-primary);
  color: #fff !important;
  font-weight: 700;
  font-size: 0.88rem;
  box-shadow: 0 8px 20px rgba(232, 137, 0, 0.22);
  transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
  white-space: nowrap;
}
.pt-btn-primary:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 12px 28px rgba(232, 137, 0, 0.3);
  filter: saturate(1.02);
}
.pt-btn-primary:active:not(:disabled) {
  transform: translateY(0);
}
.pt-btn-primary:disabled {
  opacity: 0.65;
  cursor: not-allowed;
  box-shadow: none;
}
.pt-btn-ghost {
  font-weight: 600;
  color: var(--sahl-muted);
}

/* Stats */
.pt-stat {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1.1rem 1.15rem;
  background: var(--sahl-surface);
  border: 1px solid var(--sahl-border);
  border-radius: 14px;
  box-shadow: var(--sahl-shadow-xs);
  min-height: 88px;
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}
.pt-stat:hover {
  transform: translateY(-2px);
  box-shadow: var(--sahl-shadow-sm);
  border-color: var(--sahl-border-strong);
}
.pt-stat__icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 1.1rem;
}
.pt-stat__icon--brand {
  background: var(--sahl-brand-soft);
  color: var(--sahl-primary);
}
.pt-stat__icon--success {
  background: rgba(27, 158, 62, 0.1);
  color: #1b9e3e;
}
.pt-stat__icon--info {
  background: rgba(82, 82, 91, 0.08);
  color: #52525b;
}
.pt-stat__icon--muted {
  background: rgba(107, 119, 133, 0.1);
  color: var(--sahl-muted);
}
.pt-stat__glyph {
  font-size: 1.25rem;
  line-height: 1;
}
.pt-stat__glyph--dot {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: #1b9e3e;
  box-shadow: 0 0 0 5px rgba(27, 158, 62, 0.14);
  display: inline-block;
}
.pt-stat__value {
  font-size: 1.55rem;
  font-weight: 800;
  color: var(--sahl-ink);
  line-height: 1.1;
  letter-spacing: -0.02em;
}
.pt-stat__label {
  margin-top: 0.25rem;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--sahl-muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

/* Panel */
.pt-panel {
  border: 1px solid var(--sahl-border);
  border-radius: 16px;
  background: var(--sahl-surface);
  box-shadow: var(--sahl-shadow-sm);
  overflow: hidden;
}
.pt-panel__toolbar {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.1rem 1.25rem;
  border-bottom: 1px solid var(--sahl-border);
  background: linear-gradient(180deg, var(--sahl-surface) 0%, var(--sahl-surface-soft) 100%);
  flex-wrap: wrap;
}
.pt-panel__toolbar-left {
  flex: 1 1 260px;
  max-width: 420px;
}
.pt-panel__toolbar-right {
  display: flex;
  align-items: flex-end;
  gap: 0.85rem;
  flex-wrap: wrap;
}
.pt-panel__footer {
  padding: 0.85rem 1.25rem;
  border-top: 1px solid var(--sahl-border);
  background: var(--sahl-surface-soft);
}
.pt-panel__footer-text {
  font-size: 0.8rem;
  color: var(--sahl-muted);
}

/* Search */
.pt-search {
  position: relative;
}
.pt-search__icon {
  position: absolute;
  left: 0.9rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--sahl-muted);
  pointer-events: none;
}
.pt-search__input {
  width: 100%;
  min-height: 44px;
  padding: 0.65rem 1rem 0.65rem 2.4rem;
  border: 1px solid var(--sahl-border);
  border-radius: 10px;
  background: var(--sahl-surface);
  color: var(--sahl-ink);
  font-size: 0.88rem;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
  outline: none;
}
.pt-search__input::placeholder {
  color: #98a2b3;
}
.pt-search__input:focus {
  border-color: rgba(232, 137, 0, 0.55);
  box-shadow: 0 0 0 4px var(--sahl-brand-soft);
}

/* Filters */
.pt-filter-group {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.pt-filter-label {
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--sahl-muted);
}
.pt-select {
  min-height: 44px;
  padding: 0.55rem 2rem 0.55rem 0.85rem;
  border: 1px solid var(--sahl-border);
  border-radius: 10px;
  background-color: var(--sahl-surface);
  color: var(--sahl-ink);
  font-size: 0.85rem;
  font-weight: 500;
  min-width: 150px;
  outline: none;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
  appearance: auto;
}
.pt-select:focus {
  border-color: rgba(232, 137, 0, 0.55);
  box-shadow: 0 0 0 4px var(--sahl-brand-soft);
}
.pt-result-count {
  display: inline-flex;
  align-items: baseline;
  gap: 0.35rem;
  padding: 0.5rem 0.25rem;
  margin-left: 0.25rem;
  white-space: nowrap;
}
.pt-result-count__num {
  font-size: 1rem;
  font-weight: 800;
  color: var(--sahl-ink);
}
.pt-result-count__label {
  font-size: 0.78rem;
  color: var(--sahl-muted);
  font-weight: 500;
}

/* Table */
.pt-table-wrap {
  width: 100%;
  overflow-x: auto;
}
.pt-table {
  --cui-table-bg: transparent;
  --cui-table-border-color: var(--sahl-border);
  --cui-table-hover-bg: rgba(232, 137, 0, 0.025);
}
.pt-table :deep(thead th) {
  padding: 0.95rem 1.25rem;
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--sahl-muted);
  border-bottom: 1px solid var(--sahl-border);
  background: transparent;
  white-space: nowrap;
}
.pt-table :deep(tbody td) {
  padding: 1rem 1.25rem;
  border-bottom: 1px solid #eef0f4;
  vertical-align: middle;
  font-size: 0.88rem;
  color: var(--sahl-ink);
}
.pt-table :deep(tbody tr:last-child td) {
  border-bottom: none;
}
.pt-type-cell {
  display: flex;
  align-items: center;
  gap: 0.9rem;
  min-width: 220px;
}
.pt-type-avatar {
  width: 42px;
  height: 42px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  font-size: 1.05rem;
}
.pt-type-avatar--physical {
  background: rgba(27, 158, 62, 0.1);
}
.pt-type-avatar--digital {
  background: rgba(232, 137, 0, 0.1);
}
.pt-type-avatar__icon {
  line-height: 1;
}
.pt-type-name {
  font-weight: 700;
  color: var(--sahl-ink);
  line-height: 1.25;
}
.pt-type-sub {
  margin-top: 0.2rem;
  font-size: 0.74rem;
  color: var(--sahl-muted);
}
.pt-slug {
  display: inline-block;
  padding: 0.28rem 0.6rem;
  border-radius: 6px;
  background: var(--sahl-surface-soft);
  border: 1px solid #eceef2;
  color: #5c6675;
  font-size: 0.76rem;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
}

/* Kind pill */
.pt-kind-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.38rem 0.75rem;
  border-radius: 999px;
  font-size: 0.74rem;
  font-weight: 700;
  white-space: nowrap;
}
.pt-kind-pill__dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}
.pt-kind-pill--physical {
  background: rgba(27, 158, 62, 0.1);
  color: #157a31;
}
.pt-kind-pill--digital {
  background: rgba(232, 137, 0, 0.1);
  color: #b86800;
}

.pt-count-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 30px;
  padding: 0.25rem 0.55rem;
  border-radius: 8px;
  background: var(--sahl-surface-soft);
  border: 1px solid var(--sahl-border);
  color: var(--sahl-ink);
  font-size: 0.76rem;
  font-weight: 700;
}

/* Status */
.pt-status {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8rem;
  font-weight: 600;
}
.pt-status__dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}
.pt-status--active {
  color: #157a31;
}
.pt-status--active .pt-status__dot {
  background: #1b9e3e;
  box-shadow: 0 0 0 4px rgba(27, 158, 62, 0.12);
}
.pt-status--inactive {
  color: var(--sahl-muted);
}
.pt-status--inactive .pt-status__dot {
  background: #a0aab8;
  box-shadow: 0 0 0 4px rgba(160, 170, 184, 0.12);
}
.pt-sort {
  font-size: 0.82rem;
  font-weight: 600;
  color: var(--sahl-muted);
  font-variant-numeric: tabular-nums;
}

/* Actions */
.pt-actions {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  justify-content: flex-end;
}
.pt-action-btn {
  width: 34px;
  height: 34px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 9px;
  border: 1px solid var(--sahl-border);
  background: var(--sahl-surface);
  color: var(--sahl-muted);
  cursor: pointer;
  transition: all 0.18s ease;
}
.pt-action-btn:hover {
  transform: translateY(-1px);
}
.pt-action-btn--edit:hover {
  color: #b86800;
  border-color: rgba(232, 137, 0, 0.35);
  background: rgba(232, 137, 0, 0.06);
}
.pt-action-btn--delete:hover {
  color: #d93636;
  border-color: rgba(229, 83, 83, 0.35);
  background: rgba(229, 83, 83, 0.06);
}

/* Empty / loading states */
.pt-state {
  padding: 4rem 1.5rem;
  text-align: center;
  color: var(--sahl-muted);
}
.pt-state__text {
  margin: 0.9rem 0 0;
  font-size: 0.9rem;
}
.pt-empty {
  padding: 4rem 1.5rem;
  text-align: center;
  max-width: 520px;
  margin: 0 auto;
}
.pt-empty--compact {
  padding: 3rem 1.5rem;
}
.pt-empty__icon-wrap {
  width: 84px;
  height: 84px;
  margin: 0 auto 1.25rem;
  border-radius: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(180deg, rgba(232, 137, 0, 0.12), rgba(232, 137, 0, 0.04));
  color: var(--sahl-primary);
  border: 1px solid rgba(232, 137, 0, 0.12);
}
.pt-empty__icon-wrap--sm {
  width: 64px;
  height: 64px;
  border-radius: 18px;
}
.pt-empty__title {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 700;
  color: var(--sahl-ink);
}
.pt-empty__text {
  margin: 0.6rem 0 1.25rem;
  color: var(--sahl-muted);
  font-size: 0.9rem;
  line-height: 1.7;
}

/* Modal (scoped-safe parts) */
.pt-modal__eyebrow {
  font-size: 0.67rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: var(--sahl-primary);
  margin-bottom: 0.35rem;
}
.pt-modal__title {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--sahl-ink);
  letter-spacing: -0.01em;
  margin: 0;
}
.pt-form-section {
  padding: 0.25rem 0;
}
.pt-form-section + .pt-form-section {
  margin-top: 1.25rem;
  padding-top: 1.25rem;
  border-top: 1px dashed var(--sahl-border);
}
.pt-form-section__label {
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--sahl-muted);
  margin-bottom: 1rem;
}
.pt-label {
  display: inline-block;
  margin-bottom: 0.45rem;
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--sahl-ink);
}
.pt-label__req {
  color: #e55353;
}
.pt-input.form-control,
.pt-input.form-select,
.pt-input :deep(.form-control),
.pt-input :deep(.form-select) {
  min-height: 44px;
  border-radius: 10px;
  border-color: var(--sahl-border);
  font-size: 0.88rem;
}
.pt-input.form-control:focus,
.pt-input.form-select:focus,
.pt-input :deep(.form-control:focus),
.pt-input :deep(.form-select:focus) {
  border-color: rgba(232, 137, 0, 0.55);
  box-shadow: 0 0 0 4px var(--sahl-brand-soft);
}
.pt-input--mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 0.84rem;
}
.pt-help {
  margin-top: 0.4rem;
  font-size: 0.72rem;
  color: var(--sahl-muted);
  line-height: 1.5;
}

/* Kind selector */
.pt-kind-select {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
}
.pt-kind-option {
  position: relative;
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 0.9rem;
  border: 1px solid var(--sahl-border);
  border-radius: 12px;
  background: var(--sahl-surface);
  cursor: pointer;
  transition: all 0.18s ease;
  margin: 0;
}
.pt-kind-option:hover {
  border-color: rgba(232, 137, 0, 0.35);
  background: rgba(232, 137, 0, 0.02);
}
.pt-kind-option.is-selected {
  border-color: rgba(232, 137, 0, 0.55);
  background: rgba(232, 137, 0, 0.05);
  box-shadow: 0 0 0 4px rgba(232, 137, 0, 0.06);
}
.pt-kind-option__input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}
.pt-kind-option__icon {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--sahl-surface-soft);
  border: 1px solid var(--sahl-border);
  font-size: 1rem;
  flex-shrink: 0;
}
.pt-kind-option.is-selected .pt-kind-option__icon {
  background: rgba(232, 137, 0, 0.12);
  border-color: rgba(232, 137, 0, 0.2);
}
.pt-kind-option__title {
  display: block;
  font-size: 0.86rem;
  font-weight: 700;
  color: var(--sahl-ink);
  line-height: 1.2;
}
.pt-kind-option__desc {
  display: block;
  margin-top: 0.2rem;
  font-size: 0.72rem;
  color: var(--sahl-muted);
  line-height: 1.4;
}
.pt-kind-hint {
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
  margin-top: 0.75rem;
  padding: 0.7rem 0.85rem;
  border-radius: 10px;
  background: var(--sahl-surface-soft);
  border: 1px solid #eceef2;
  font-size: 0.74rem;
  color: var(--sahl-muted);
  line-height: 1.6;
}
.pt-kind-hint__dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--sahl-primary);
  flex-shrink: 0;
  margin-top: 0.35rem;
}

/* Dark mode adjustments */
:global([data-coreui-theme="dark"]) .pt-panel__toolbar {
  background: linear-gradient(180deg, var(--sahl-surface) 0%, rgba(42, 48, 61, 0.7) 100%);
}
:global([data-coreui-theme="dark"]) .pt-table :deep(tbody td) {
  border-bottom-color: #323a49;
}
:global([data-coreui-theme="dark"]) .pt-slug {
  background: #2a303d;
  border-color: #3a4354;
  color: #cfd6e2;
}
:global([data-coreui-theme="dark"]) .pt-kind-pill--physical {
  color: #5dd88a;
  background: rgba(27, 158, 62, 0.16);
}
:global([data-coreui-theme="dark"]) .pt-kind-pill--digital {
  color: #f0b45a;
  background: rgba(232, 137, 0, 0.16);
}
:global([data-coreui-theme="dark"]) .pt-kind-hint {
  background: #2a303d;
  border-color: #3a4354;
}
:global([data-coreui-theme="dark"]) .pt-action-btn {
  background: #2a303d;
  border-color: #3a4354;
}

/* Responsive */
@media (max-width: 768px) {
  .pt-header {
    flex-direction: column;
    align-items: stretch;
  }
  .pt-header__right {
    padding-top: 0;
  }
  .pt-btn-primary {
    width: 100%;
  }
  .pt-panel__toolbar {
    flex-direction: column;
    align-items: stretch;
  }
  .pt-panel__toolbar-left {
    max-width: none;
  }
  .pt-panel__toolbar-right {
    flex-direction: column;
    align-items: stretch;
  }
  .pt-select {
    width: 100%;
    min-width: 0;
  }
  .pt-result-count {
    margin-left: 0;
    padding: 0.25rem 0;
  }
  .pt-kind-select {
    grid-template-columns: 1fr;
  }
  .pt-table :deep(thead th),
  .pt-table :deep(tbody td) {
    padding: 0.85rem 0.9rem;
  }
}
</style>

<style>
/* Product types modal (unscoped because CoreUI modal is teleported) */
.pt-modal .modal-content,
.modal.pt-modal .modal-content {
  border: 1px solid var(--sahl-border);
  border-radius: 18px;
  box-shadow: 0 20px 60px rgba(8, 10, 12, 0.16);
  overflow: hidden;
  background: var(--sahl-surface);
}
.pt-modal .modal-header,
.modal.pt-modal .modal-header {
  padding: 1.35rem 1.5rem 1rem;
  border-bottom: 1px solid var(--sahl-border);
  background: linear-gradient(180deg, var(--sahl-surface) 0%, var(--sahl-surface-soft) 100%);
}
.pt-modal .modal-body,
.modal.pt-modal .modal-body {
  padding: 1.25rem 1.5rem;
  background: var(--sahl-surface);
}
.pt-modal .modal-footer,
.modal.pt-modal .modal-footer {
  padding: 1rem 1.5rem 1.35rem;
  border-top: 1px solid var(--sahl-border);
  background: var(--sahl-surface-soft);
  gap: 0.5rem;
}
.pt-modal .pt-modal__eyebrow,
.modal.pt-modal .pt-modal__eyebrow {
  font-size: 0.67rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: var(--sahl-primary);
  margin-bottom: 0.35rem;
}
.pt-modal .pt-modal__title,
.modal.pt-modal .pt-modal__title {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--sahl-ink);
  letter-spacing: -0.01em;
  margin: 0;
}
[data-coreui-theme="dark"] .pt-modal .modal-content,
.modal.pt-modal .modal-content {
  background: var(--sahl-surface);
}
[data-coreui-theme="dark"] .pt-modal .modal-header,
.modal.pt-modal .modal-header {
  background: linear-gradient(180deg, var(--sahl-surface) 0%, rgba(42, 48, 61, 0.7) 100%);
}
[data-coreui-theme="dark"] .pt-modal .modal-footer,
.modal.pt-modal .modal-footer {
  background: #242a36;
}
</style>
