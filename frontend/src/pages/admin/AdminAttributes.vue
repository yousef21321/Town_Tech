<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.attributes') }}</h1>
        <p>{{ t('admin.attributesSub') }}</p>
      </div>
      <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
        <Icon name="plus" :size="18" />
        {{ t('admin.newAttribute') }}
      </button>
    </div>

    <div class="card">
      <div class="card__body stack stack--sm">
        <div class="admin-filters">
          <form class="search" role="search" @submit.prevent>
            <span class="search__icon"><Icon name="search" :size="18" /></span>
            <input v-model.trim="query" class="input" type="search" :placeholder="t('common.search')" :aria-label="t('common.search')" />
          </form>
          <select v-model="typeFilter" class="select" :aria-label="t('admin.attrType')">
            <option value="">{{ t('admin.attrType') }}</option>
            <option value="text">{{ t('admin.type.text') }}</option>
            <option value="number">{{ t('admin.type.number') }}</option>
            <option value="enum">{{ t('admin.type.enum') }}</option>
            <option value="bool">{{ t('admin.type.bool') }}</option>
          </select>
          <button type="button" class="btn btn--ghost btn--sm" @click="resetFilters">{{ t('common.reset') }}</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 6" :key="n" class="skeleton" style="block-size: 48px"></div>
      </div>
      <div v-else-if="error" class="card__body alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
      </div>
      <EmptyState v-else-if="!filtered.length" icon="list" :title="t('common.noData')" :text="t('admin.attributesSub')">
        <button type="button" class="btn btn--primary" @click="openCreate">{{ t('admin.newAttribute') }}</button>
      </EmptyState>
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>{{ t('admin.attrLabelAr') }}</th>
              <th>{{ t('admin.attrKey') }}</th>
              <th>{{ t('admin.attrType') }}</th>
              <th>{{ t('admin.attrCategories') }}</th>
              <th>{{ t('admin.valuesCount', { count: '' }) }}</th>
              <th class="text-end">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="a in filtered" :key="a.id">
              <td>
                <div class="cell-main">
                  <span>
                    <span class="cell-main__title">{{ a.label_ar }}</span>
                    <span class="cell-main__meta">{{ a.label_en }}<template v-if="a.unit"> · {{ a.unit }}</template></span>
                  </span>
                </div>
              </td>
              <td><span class="mono text-xs">{{ a.key }}</span></td>
              <td>
                <span class="badge">{{ t(`admin.type.${a.data_type}`) }}</span>
                <span v-if="a.options?.length" class="text-xs muted"> · {{ a.options.length }}</span>
              </td>
              <td>
                <div class="row" style="gap: var(--s-1)">
                  <span v-for="c in (a.categories || []).slice(0, 3)" :key="c.main_category_id" class="badge">{{ c.name }}</span>
                  <span v-if="(a.categories || []).length > 3" class="text-xs muted">+{{ a.categories.length - 3 }}</span>
                  <span v-if="!(a.categories || []).length" class="text-xs muted">—</span>
                </div>
              </td>
              <td><span class="num">{{ a.values_count ?? 0 }}</span></td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="openEdit(a)">
                    <Icon name="edit" :size="16" />
                    {{ t('common.edit') }}
                  </button>
                  <button type="button" class="btn btn--danger btn--sm" :disabled="deletingId === a.id" :aria-label="`${t('common.delete')} ${a.label_ar}`" @click="remove(a)">
                    <Icon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <AppModal :open="formOpen" :title="editing ? t('admin.editAttribute') : t('admin.newAttribute')" size="lg" @close="closeForm">
      <div v-if="generalError" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ generalError }}</span>
      </div>
      <div class="form-grid">
        <div class="field">
          <label class="label" for="attr-key">{{ t('admin.attrKey') }} <span class="text-danger">*</span></label>
          <input id="attr-key" v-model.trim="form.key" class="input mono" :class="{ 'input--error': errors.key }" type="text" dir="ltr" placeholder="socket" />
          <span v-if="errors.key" class="help help--error">{{ errors.key }}</span>
          <span v-else class="help">{{ t('admin.attrKeyHelp') }}</span>
        </div>
        <div class="field">
          <label class="label" for="attr-type">{{ t('admin.attrType') }} <span class="text-danger">*</span></label>
          <select id="attr-type" v-model="form.data_type" class="select" :class="{ 'input--error': errors.data_type }">
            <option value="text">{{ t('admin.type.text') }}</option>
            <option value="number">{{ t('admin.type.number') }}</option>
            <option value="enum">{{ t('admin.type.enum') }}</option>
            <option value="bool">{{ t('admin.type.bool') }}</option>
          </select>
          <span v-if="errors.data_type" class="help help--error">{{ errors.data_type }}</span>
        </div>
        <div class="field">
          <label class="label" for="attr-label-ar">{{ t('admin.attrLabelAr') }} <span class="text-danger">*</span></label>
          <input id="attr-label-ar" v-model.trim="form.label_ar" class="input" :class="{ 'input--error': errors.label_ar }" type="text" />
          <span v-if="errors.label_ar" class="help help--error">{{ errors.label_ar }}</span>
        </div>
        <div class="field">
          <label class="label" for="attr-label-en">{{ t('admin.attrLabelEn') }} <span class="text-danger">*</span></label>
          <input id="attr-label-en" v-model.trim="form.label_en" class="input" :class="{ 'input--error': errors.label_en }" type="text" dir="ltr" />
          <span v-if="errors.label_en" class="help help--error">{{ errors.label_en }}</span>
        </div>
        <div class="field">
          <label class="label" for="attr-unit">{{ t('admin.attrUnit') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <input id="attr-unit" v-model.trim="form.unit" class="input" type="text" dir="ltr" placeholder="GHz" />
        </div>
        <div v-if="form.data_type === 'enum'" class="field field--full">
          <label class="label" for="attr-options">{{ t('admin.attrOptions') }}</label>
          <textarea id="attr-options" v-model="form.optionsText" class="textarea" :class="{ 'input--error': errors.options }" rows="4" dir="ltr" placeholder="AM5&#10;AM4&#10;LGA1700"></textarea>
          <span v-if="errors.options" class="help help--error">{{ errors.options }}</span>
          <span v-else class="help">{{ t('admin.attrOptionsHelp') }}</span>
        </div>
      </div>

      <div class="stack stack--sm mt-6">
        <div>
          <h4 class="h5 mb-0">{{ t('admin.attrCategories') }} <span class="text-danger">*</span></h4>
          <p class="help mb-0">{{ t('admin.attrCategoriesHelp') }}</p>
        </div>
        <span v-if="errors.categories" class="help help--error">{{ errors.categories }}</span>
        <div class="table-wrap">
          <table class="table table--dense">
            <thead>
              <tr>
                <th>{{ t('common.category') }}</th>
                <th>{{ t('admin.attrRequired') }}</th>
                <th>{{ t('admin.attrFilterable') }}</th>
                <th>{{ t('admin.attrOrder') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="c in categories" :key="c.id">
                <td>
                  <label class="check-row">
                    <input type="checkbox" :checked="isCatSelected(c.id)" @change="toggleCat(c.id, $event.target.checked)" />
                    <span class="text-sm">{{ localized(c, 'name') }}</span>
                  </label>
                </td>
                <td>
                  <input v-if="isCatSelected(c.id)" v-model="catMeta[c.id].is_required" type="checkbox" :aria-label="`${t('admin.attrRequired')} ${c.name}`" />
                  <span v-else class="text-xs muted">—</span>
                </td>
                <td>
                  <input v-if="isCatSelected(c.id)" v-model="catMeta[c.id].is_filterable" type="checkbox" :aria-label="`${t('admin.attrFilterable')} ${c.name}`" />
                  <span v-else class="text-xs muted">—</span>
                </td>
                <td>
                  <input v-if="isCatSelected(c.id)" v-model.number="catMeta[c.id].sort_order" class="input input--sm num" type="number" min="0" step="1" dir="ltr" style="max-inline-size: 90px" :aria-label="t('admin.attrOrder')" />
                  <span v-else class="text-xs muted">—</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <template #foot>
        <button type="button" class="btn btn--ghost" @click="closeForm">{{ t('common.cancel') }}</button>
        <button type="button" class="btn btn--primary" :disabled="saving" @click="save">
          {{ saving ? t('common.saving') : t('common.save') }}
        </button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api, { apiError, extractErrors } from '@/api'
import { localized, t } from '@/i18n'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import AppModal from '@/components/AppModal.vue'
import EmptyState from '@/components/EmptyState.vue'
import Icon from '@/components/Icon.vue'

const loading = ref(true)
const error = ref('')
const rows = ref([])
const categories = ref([])
const deletingId = ref(null)
const query = ref('')
const typeFilter = ref('')

const formOpen = ref(false)
const editing = ref(null)
const saving = ref(false)
const generalError = ref('')
const errors = reactive({})
const form = reactive({ key: '', label_ar: '', label_en: '', data_type: 'text', unit: '', optionsText: '' })
const catMeta = reactive({})

const filtered = computed(() => {
  const q = query.value.toLowerCase()
  return rows.value.filter((a) => {
    if (typeFilter.value && a.data_type !== typeFilter.value) return false
    if (!q) return true
    return `${a.label_ar} ${a.label_en} ${a.key}`.toLowerCase().includes(q)
  })
})

function resetFilters() {
  query.value = ''
  typeFilter.value = ''
}

function clearErrors() {
  for (const k of Object.keys(errors)) delete errors[k]
  generalError.value = ''
}

function isCatSelected(id) {
  return !!catMeta[id]?.selected
}

function toggleCat(id, checked) {
  if (!catMeta[id]) {
    catMeta[id] = { selected: false, is_required: false, is_filterable: true, sort_order: 0 }
  }
  catMeta[id].selected = checked
}

function openCreate() {
  editing.value = null
  Object.assign(form, { key: '', label_ar: '', label_en: '', data_type: 'text', unit: '', optionsText: '' })
  for (const k of Object.keys(catMeta)) delete catMeta[k]
  for (const c of categories.value) catMeta[c.id] = { selected: false, is_required: false, is_filterable: true, sort_order: 0 }
  clearErrors()
  formOpen.value = true
}

function openEdit(attr) {
  editing.value = attr
  Object.assign(form, {
    key: attr.key || '',
    label_ar: attr.label_ar || '',
    label_en: attr.label_en || '',
    data_type: attr.data_type || 'text',
    unit: attr.unit || '',
    optionsText: (attr.options || []).join('\n'),
  })
  for (const k of Object.keys(catMeta)) delete catMeta[k]
  for (const c of categories.value) {
    const linked = (attr.categories || []).find((x) => x.main_category_id === c.id)
    catMeta[c.id] = linked
      ? { selected: true, is_required: !!linked.is_required, is_filterable: !!linked.is_filterable, sort_order: Number(linked.sort_order || 0) }
      : { selected: false, is_required: false, is_filterable: true, sort_order: 0 }
  }
  clearErrors()
  formOpen.value = true
}

function closeForm() {
  if (saving.value) return
  formOpen.value = false
  editing.value = null
}

function buildPayload() {
  const options = form.optionsText.split('\n').map((s) => s.trim()).filter(Boolean)
  const cats = []
  let i = 0
  for (const c of categories.value) {
    const meta = catMeta[c.id]
    if (meta?.selected) {
      cats.push({
        main_category_id: c.id,
        is_required: !!meta.is_required,
        is_filterable: !!meta.is_filterable,
        sort_order: Number(meta.sort_order || i),
      })
      i++
    }
  }
  return {
    key: form.key,
    label_ar: form.label_ar,
    label_en: form.label_en,
    data_type: form.data_type,
    unit: form.unit || null,
    options: form.data_type === 'enum' ? options : [],
    categories: cats,
  }
}

async function save() {
  if (saving.value) return
  clearErrors()
  const body = buildPayload()
  if (!body.categories.length) {
    errors.categories = t('admin.attrCategoriesHelp')
    return
  }
  saving.value = true
  try {
    if (editing.value) await api.put(`/api/admin/attributes/${editing.value.id}`, body)
    else await api.post('/api/admin/attributes', body)
    toastOk(t('admin.attrSaved'))
    formOpen.value = false
    editing.value = null
    await load()
  } catch (e) {
    const map = extractErrors(e)
    Object.assign(errors, map)
    generalError.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    saving.value = false
  }
}

async function remove(attr) {
  const ok = await confirmDialog({
    title: t('admin.deleteAttrTitle'),
    message: t('admin.deleteAttrText', { name: attr.label_ar }),
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  deletingId.value = attr.id
  try {
    await api.delete(`/api/admin/attributes/${attr.id}`)
    toastOk(t('admin.attrDeleted'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    deletingId.value = null
  }
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [attrsRes, catsRes] = await Promise.all([
      api.get('/api/admin/attributes'),
      api.get('/api/admin/categories'),
    ])
    rows.value = Array.isArray(attrsRes.data) ? attrsRes.data : []
    categories.value = Array.isArray(catsRes.data) ? catsRes.data : []
  } catch (e) {
    error.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>
