<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.categories') }}</h1>
        <p>{{ t('admin.categoriesSub') }}</p>
      </div>
      <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
        <Icon name="plus" :size="18" />
        {{ t('admin.newCategory') }}
      </button>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 5" :key="n" class="skeleton" style="block-size: 52px"></div>
      </div>
      <div v-else-if="error" class="card__body alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
      </div>
      <EmptyState v-else-if="!rows.length" icon="grid" :title="t('common.noData')" :text="t('admin.categoriesSub')">
        <button type="button" class="btn btn--primary" @click="openCreate">{{ t('admin.newCategory') }}</button>
      </EmptyState>
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>{{ t('common.category') }}</th>
              <th>{{ t('common.slug') }}</th>
              <th>{{ t('common.products') }}</th>
              <th>{{ t('admin.categoryTypes') }}</th>
              <th>{{ t('admin.sortOrder') }}</th>
              <th>{{ t('common.status') }}</th>
              <th class="text-end">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in rows" :key="c.id">
              <td>
                <div class="cell-main">
                  <span class="thumb">
                    <img v-if="c.image_thumb || c.image" :src="assetUrl(c.image_thumb || c.image)" alt="" width="44" height="44" loading="lazy" />
                    <Icon v-else name="grid" :size="18" />
                  </span>
                  <span>
                    <span class="cell-main__title">{{ localized(c, 'name') }}</span>
                    <span v-if="c.name_en" class="cell-main__meta">{{ c.name_en }}</span>
                  </span>
                </div>
              </td>
              <td><span class="mono text-xs">{{ c.slug }}</span></td>
              <td><span class="num">{{ c.products_count ?? 0 }}</span></td>
              <td><span class="num">{{ c.product_types?.length || 0 }}</span></td>
              <td><span class="num">{{ c.sort_order }}</span></td>
              <td><StatusBadge kind="active" :value="c.is_active ? '1' : '0'" /></td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="openEdit(c)">
                    <Icon name="edit" :size="16" />
                    {{ t('common.edit') }}
                  </button>
                  <button type="button" class="btn btn--danger btn--sm" :disabled="deletingId === c.id" :aria-label="`${t('common.delete')} ${c.name}`" @click="remove(c)">
                    <Icon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <AppModal :open="formOpen" :title="editing ? t('admin.editCategory') : t('admin.newCategory')" @close="closeForm">
      <div v-if="generalError" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ generalError }}</span>
      </div>
      <div class="form-grid">
        <div class="field">
          <label class="label" for="cat-name">{{ t('admin.categoryName') }} <span class="text-danger">*</span></label>
          <input id="cat-name" v-model.trim="form.name" class="input" :class="{ 'input--error': errors.name }" type="text" />
          <span v-if="errors.name" class="help help--error">{{ errors.name }}</span>
        </div>
        <div class="field">
          <label class="label" for="cat-name-en">{{ t('admin.categoryNameEn') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <input id="cat-name-en" v-model.trim="form.name_en" class="input" :class="{ 'input--error': errors.name_en }" type="text" dir="ltr" />
          <span v-if="errors.name_en" class="help help--error">{{ errors.name_en }}</span>
        </div>
        <div class="field">
          <label class="label" for="cat-slug">{{ t('common.slug') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <input id="cat-slug" v-model.trim="form.slug" class="input" :class="{ 'input--error': errors.slug }" type="text" dir="ltr" />
          <span v-if="errors.slug" class="help help--error">{{ errors.slug }}</span>
        </div>
        <div class="field">
          <label class="label" for="cat-sort">{{ t('admin.sortOrder') }}</label>
          <input id="cat-sort" v-model.trim="form.sort_order" class="input num" type="number" min="0" step="1" dir="ltr" />
        </div>
        <div class="field field--full">
          <label class="label" for="cat-desc">{{ t('admin.description') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <textarea id="cat-desc" v-model.trim="form.description" class="textarea" rows="2"></textarea>
        </div>
        <div class="field field--full"><label class="label" for="cat-intro-ar">{{ t('admin.categoryIntroAr') }}</label><textarea id="cat-intro-ar" v-model.trim="form.intro_ar" class="textarea" rows="3"></textarea></div>
        <div class="field field--full"><label class="label" for="cat-intro-en">{{ t('admin.categoryIntroEn') }}</label><textarea id="cat-intro-en" v-model.trim="form.intro_en" class="textarea" rows="3" dir="ltr"></textarea></div>
        <div class="field field--full"><label class="label" for="cat-faq-ar">{{ t('admin.categoryFaqAr') }}</label><textarea id="cat-faq-ar" v-model="form.faq_ar" class="textarea" rows="4" :placeholder="t('admin.categoryFaqHelp')"></textarea></div>
        <div class="field field--full"><label class="label" for="cat-faq-en">{{ t('admin.categoryFaqEn') }}</label><textarea id="cat-faq-en" v-model="form.faq_en" class="textarea" rows="4" dir="ltr" :placeholder="t('admin.categoryFaqHelp')"></textarea></div>
        <label class="check-row field--full">
          <input v-model="form.is_active" type="checkbox" />
          <span class="text-sm">{{ t('admin.active') }}</span>
        </label>
      </div>

      <div v-if="editing" class="stack stack--sm mt-6">
        <h4 class="h5 mb-0">{{ t('admin.categoryImage') }}</h4>
        <p class="help mb-0">{{ t('admin.categoryImageHelp') }}</p>
        <div class="row row--top">
          <span class="thumb thumb--lg">
            <img v-if="editing.image_thumb || editing.image" :src="assetUrl(editing.image_thumb || editing.image)" alt="" />
            <Icon v-else name="image" :size="24" />
          </span>
          <div class="stack stack--xs">
            <label class="btn btn--outline btn--sm" :class="{ 'btn--loading': imageBusy }">
              <Icon name="upload" :size="18" />
              {{ imageBusy ? t('common.uploading') : t('common.upload') }}
              <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" :disabled="imageBusy" @change="uploadCategoryImage" />
            </label>
            <span class="help mb-0">{{ t('admin.categoryImageHelp') }}</span>
          </div>
        </div>
      </div>

      <div v-if="editing" class="stack stack--sm mt-6">
        <div class="row row--between">
          <div>
            <h4 class="h5 mb-0">{{ t('admin.categoryTypes') }}</h4>
            <p class="help mb-0">{{ t('admin.categoryTypesHelp') }}</p>
          </div>
          <button type="button" class="btn btn--outline btn--sm" @click="startTypeCreate">
            <Icon name="plus" :size="18" />
            {{ t('admin.addType') }}
          </button>
        </div>

        <div v-if="typeForm.open" class="card">
          <div class="card__body stack stack--sm">
            <div class="form-grid">
              <div class="field">
                <label class="label" for="type-name">{{ t('admin.typeName') }} <span class="text-danger">*</span></label>
                <input id="type-name" v-model.trim="typeForm.name" class="input" :class="{ 'input--error': typeErrors.name }" type="text" />
                <span v-if="typeErrors.name" class="help help--error">{{ typeErrors.name }}</span>
              </div>
              <div class="field">
                <label class="label" for="type-name-en">{{ t('admin.typeNameEn') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
                <input id="type-name-en" v-model.trim="typeForm.name_en" class="input" type="text" dir="ltr" />
              </div>
              <div class="field">
                <label class="label" for="type-sort">{{ t('admin.sortOrder') }}</label>
                <input id="type-sort" v-model.trim="typeForm.sort_order" class="input num" type="number" min="0" step="1" dir="ltr" />
              </div>
              <div class="field">
                <label class="check-row">
                  <input v-model="typeForm.is_active" type="checkbox" />
                  <span class="text-sm">{{ t('admin.active') }}</span>
                </label>
              </div>
            </div>
            <div class="row">
              <button type="button" class="btn btn--primary btn--sm" :disabled="typeSaving" @click="saveType">
                {{ typeSaving ? t('common.saving') : t('common.save') }}
              </button>
              <button type="button" class="btn btn--ghost btn--sm" @click="typeForm.open = false">{{ t('common.cancel') }}</button>
            </div>
          </div>
        </div>

        <div v-if="!editing.product_types?.length" class="text-sm muted">{{ t('admin.categoryTypesHelp') }}</div>
        <div v-else class="table-wrap">
          <table class="table table--dense">
            <thead>
              <tr>
                <th>{{ t('admin.typeName') }}</th>
                <th>{{ t('common.status') }}</th>
                <th class="text-end">{{ t('common.actions') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="tp in editing.product_types" :key="tp.id">
                <td>
                  {{ tp.name }}
                  <span v-if="tp.name_en" class="muted text-xs"> · {{ tp.name_en }}</span>
                </td>
                <td><StatusBadge kind="active" :value="tp.is_active ? '1' : '0'" /></td>
                <td>
                  <div class="inline-actions inline-actions--end">
                    <button type="button" class="icon-btn icon-btn--sm" :aria-label="t('common.edit')" :title="t('common.edit')" @click="startTypeEdit(tp)">
                      <Icon name="edit" :size="16" />
                    </button>
                    <button type="button" class="icon-btn icon-btn--sm" :aria-label="t('common.delete')" :title="t('common.delete')" @click="removeType(tp)">
                      <Icon name="trash" :size="16" />
                    </button>
                  </div>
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
import { onMounted, reactive, ref } from 'vue'
import api, { apiError, extractErrors, statusOf } from '@/api'
import { localized, t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import StatusBadge from '@/components/StatusBadge.vue'
import AppModal from '@/components/AppModal.vue'
import EmptyState from '@/components/EmptyState.vue'
import Icon from '@/components/Icon.vue'

const loading = ref(true)
const error = ref('')
const rows = ref([])
const deletingId = ref(null)

const formOpen = ref(false)
const editing = ref(null)
const saving = ref(false)
const imageBusy = ref(false)
const generalError = ref('')
const errors = reactive({})
const form = reactive({ name: '', name_en: '', slug: '', description: '', intro_ar: '', intro_en: '', faq_ar: '', faq_en: '', is_active: true, sort_order: '0' })

const typeForm = reactive({ open: false, id: null, name: '', name_en: '', is_active: true, sort_order: '0' })
const typeErrors = reactive({ name: '' })
const typeSaving = ref(false)

function clearErrors() {
  for (const k of Object.keys(errors)) delete errors[k]
  generalError.value = ''
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/admin/categories')
    rows.value = Array.isArray(data) ? data : []
    if (editing.value) {
      const fresh = rows.value.find((c) => c.id === editing.value.id)
      if (fresh) editing.value = fresh
    }
  } catch (e) {
    error.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  Object.assign(form, { name: '', name_en: '', slug: '', description: '', intro_ar: '', intro_en: '', faq_ar: '', faq_en: '', is_active: true, sort_order: '0' })
  clearErrors()
  typeForm.open = false
  formOpen.value = true
}

function openEdit(cat) {
  editing.value = cat
  Object.assign(form, {
    name: cat.name || '',
    name_en: cat.name_en || '',
    slug: cat.slug || '',
    description: cat.description || '',
    intro_ar: cat.intro_ar || '',
    intro_en: cat.intro_en || '',
    faq_ar: (cat.faqs || []).map((faq) => `${faq.question_ar || ''} | ${faq.answer_ar || ''}`).join('\n'),
    faq_en: (cat.faqs || []).map((faq) => `${faq.question_en || ''} | ${faq.answer_en || ''}`).join('\n'),
    is_active: cat.is_active !== false,
    sort_order: String(cat.sort_order ?? 0),
  })
  clearErrors()
  typeForm.open = false
  formOpen.value = true
}

function closeForm() {
  if (saving.value) return
  formOpen.value = false
  editing.value = null
  typeForm.open = false
}

function payload() {
  const parseFaq = (value) => String(value || '').split(/\r?\n/).map((line) => line.trim()).filter(Boolean).map((line) => { const [question = '', ...answer] = line.split('|'); return { question: question.trim(), answer: answer.join('|').trim() } })
  const arFaqs = parseFaq(form.faq_ar)
  const enFaqs = parseFaq(form.faq_en)
  const faq_json = arFaqs.map((faq, index) => ({ question_ar: faq.question, answer_ar: faq.answer, question_en: enFaqs[index]?.question || null, answer_en: enFaqs[index]?.answer || null })).filter((faq) => faq.question_ar && faq.answer_ar)
  return {
    name: form.name,
    name_en: form.name_en || null,
    slug: form.slug || null,
    description: form.description || null,
    intro_ar: form.intro_ar || null,
    intro_en: form.intro_en || null,
    faq_json,
    is_active: !!form.is_active,
    sort_order: Number(form.sort_order || 0),
  }
}

async function save() {
  if (saving.value) return
  clearErrors()
  saving.value = true
  try {
    if (editing.value) {
      await api.put(`/api/admin/categories/${editing.value.id}`, payload())
    } else {
      const { data } = await api.post('/api/admin/categories', payload())
      editing.value = data
    }
    toastOk(t('admin.categorySaved'))
    await load()
    if (editing.value) {
      const fresh = rows.value.find((c) => c.id === editing.value.id)
      if (fresh) editing.value = fresh
    }
  } catch (e) {
    const map = extractErrors(e)
    Object.assign(errors, map)
    generalError.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    saving.value = false
  }
}

async function uploadCategoryImage(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file || !editing.value || imageBusy.value) return
  imageBusy.value = true
  try {
    const fd = new FormData()
    fd.append('image', file)
    const { data } = await api.post(`/api/admin/categories/${editing.value.id}/image`, fd)
    editing.value = { ...editing.value, ...data }
    toastOk(t('admin.uploadDone'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    imageBusy.value = false
  }
}

async function remove(cat) {
  const ok = await confirmDialog({
    title: t('admin.deleteCategoryTitle'),
    message: t('admin.deleteCategoryText', { name: cat.name }),
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  deletingId.value = cat.id
  try {
    await api.delete(`/api/admin/categories/${cat.id}`)
    toastOk(t('admin.categoryDeleted'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    deletingId.value = null
  }
}

function startTypeCreate() {
  Object.assign(typeForm, { open: true, id: null, name: '', name_en: '', is_active: true, sort_order: String((editing.value?.product_types?.length || 0) + 1) })
  typeErrors.name = ''
}
function startTypeEdit(tp) {
  Object.assign(typeForm, {
    open: true, id: tp.id, name: tp.name || '', name_en: tp.name_en || '',
    is_active: tp.is_active !== false, sort_order: String(tp.sort_order ?? 0),
  })
  typeErrors.name = ''
}

async function saveType() {
  if (typeSaving.value || !editing.value) return
  typeErrors.name = ''
  if (!typeForm.name) { typeErrors.name = t('errors.required'); return }
  typeSaving.value = true
  try {
    const body = {
      name: typeForm.name,
      name_en: typeForm.name_en || null,
      is_active: !!typeForm.is_active,
      sort_order: Number(typeForm.sort_order || 0),
    }
    if (typeForm.id) await api.put(`/api/admin/product-types/${typeForm.id}`, body)
    else await api.post(`/api/admin/categories/${editing.value.id}/types`, body)
    toastOk(t('admin.typeSaved'))
    typeForm.open = false
    await load()
  } catch (e) {
    const map = extractErrors(e)
    typeErrors.name = map.name || apiError(e, t('admin.errorGeneric'))
  } finally {
    typeSaving.value = false
  }
}

async function removeType(tp) {
  const ok = await confirmDialog({
    title: t('common.delete'),
    message: t('admin.deleteTypeConfirm', { name: tp.name }),
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  try {
    await api.delete(`/api/admin/product-types/${tp.id}`)
    toastOk(t('admin.typeDeleted'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  }
}

onMounted(load)
</script>
