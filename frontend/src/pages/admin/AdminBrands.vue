<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.brands') }}</h1>
        <p>{{ t('admin.brandsSub') }}</p>
      </div>
      <button type="button" class="btn btn--primary btn--sm" @click="openCreate">
        <Icon name="plus" :size="18" />
        {{ t('admin.newBrand') }}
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
      <EmptyState v-else-if="!rows.length" icon="tag" :title="t('common.noData')" :text="t('admin.brandsSub')">
        <button type="button" class="btn btn--primary" @click="openCreate">{{ t('admin.newBrand') }}</button>
      </EmptyState>
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>{{ t('common.brand') }}</th>
              <th>{{ t('common.slug') }}</th>
              <th>{{ t('common.products') }}</th>
              <th>{{ t('admin.sortOrder') }}</th>
              <th>{{ t('common.status') }}</th>
              <th class="text-end">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="b in rows" :key="b.id">
              <td>
                <div class="cell-main">
                  <span class="thumb">
                    <img v-if="b.logo_url" :src="assetUrl(b.logo_url)" alt="" width="44" height="44" loading="lazy" />
                    <Icon v-else name="tag" :size="18" />
                  </span>
                  <span class="cell-main__title">{{ b.name }}</span>
                </div>
              </td>
              <td><span class="mono text-xs">{{ b.slug }}</span></td>
              <td><span class="num">{{ b.products_count ?? 0 }}</span></td>
              <td><span class="num">{{ b.sort_order }}</span></td>
              <td><StatusBadge kind="active" :value="b.is_active ? '1' : '0'" /></td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="openEdit(b)">
                    <Icon name="edit" :size="16" />
                    {{ t('common.edit') }}
                  </button>
                  <button type="button" class="btn btn--danger btn--sm" :disabled="deletingId === b.id" :aria-label="`${t('common.delete')} ${b.name}`" @click="remove(b)">
                    <Icon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <AppModal :open="formOpen" :title="editing ? t('admin.editBrand') : t('admin.newBrand')" @close="closeForm">
      <div v-if="generalError" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ generalError }}</span>
      </div>
      <div class="form-grid">
        <div class="field">
          <label class="label" for="brand-name">{{ t('common.name') }} <span class="text-danger">*</span></label>
          <input id="brand-name" v-model.trim="form.name" class="input" :class="{ 'input--error': errors.name }" type="text" dir="ltr" />
          <span v-if="errors.name" class="help help--error">{{ errors.name }}</span>
        </div>
        <div class="field">
          <label class="label" for="brand-slug">{{ t('common.slug') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <input id="brand-slug" v-model.trim="form.slug" class="input" :class="{ 'input--error': errors.slug }" type="text" dir="ltr" />
          <span v-if="errors.slug" class="help help--error">{{ errors.slug }}</span>
        </div>
        <div class="field">
          <label class="label" for="brand-sort">{{ t('admin.sortOrder') }}</label>
          <input id="brand-sort" v-model.trim="form.sort_order" class="input num" type="number" min="0" step="1" dir="ltr" />
        </div>
        <label class="check-row">
          <input v-model="form.is_active" type="checkbox" />
          <span class="text-sm">{{ t('admin.active') }}</span>
        </label>
      </div>

      <div v-if="editing" class="stack stack--sm mt-6">
        <h4 class="h5 mb-0">{{ t('admin.brandLogo') }}</h4>
        <div class="row row--top">
          <span class="thumb thumb--lg">
            <img v-if="editing.logo_url" :src="assetUrl(editing.logo_url)" alt="" />
            <Icon v-else name="image" :size="24" />
          </span>
          <label class="btn btn--outline btn--sm" :class="{ 'btn--loading': logoBusy }">
            <Icon name="upload" :size="18" />
            {{ logoBusy ? t('common.uploading') : t('common.upload') }}
            <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" :disabled="logoBusy" @change="uploadLogo" />
          </label>
        </div>
        <p class="help mb-0">{{ t('admin.brandLogo') }}</p>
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
import api, { apiError, extractErrors } from '@/api'
import { t } from '@/i18n'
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
const logoBusy = ref(false)
const generalError = ref('')
const errors = reactive({})
const form = reactive({ name: '', slug: '', is_active: true, sort_order: '0' })

function clearErrors() {
  for (const k of Object.keys(errors)) delete errors[k]
  generalError.value = ''
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/admin/brands')
    rows.value = Array.isArray(data) ? data : []
    if (editing.value) {
      const fresh = rows.value.find((b) => b.id === editing.value.id)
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
  Object.assign(form, { name: '', slug: '', is_active: true, sort_order: '0' })
  clearErrors()
  formOpen.value = true
}

function openEdit(brand) {
  editing.value = brand
  Object.assign(form, {
    name: brand.name || '',
    slug: brand.slug || '',
    is_active: brand.is_active !== false,
    sort_order: String(brand.sort_order ?? 0),
  })
  clearErrors()
  formOpen.value = true
}

function closeForm() {
  if (saving.value) return
  formOpen.value = false
  editing.value = null
}

async function save() {
  if (saving.value) return
  clearErrors()
  saving.value = true
  try {
    const body = {
      name: form.name,
      slug: form.slug || null,
      is_active: !!form.is_active,
      sort_order: Number(form.sort_order || 0),
    }
    if (editing.value) await api.put(`/api/admin/brands/${editing.value.id}`, body)
    else await api.post('/api/admin/brands', body)
    toastOk(t('admin.brandSaved'))
    await load()
  } catch (e) {
    const map = extractErrors(e)
    Object.assign(errors, map)
    generalError.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    saving.value = false
  }
}

async function uploadLogo(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file || !editing.value || logoBusy.value) return
  logoBusy.value = true
  try {
    const fd = new FormData()
    fd.append('image', file)
    const { data } = await api.post(`/api/admin/brands/${editing.value.id}/logo`, fd)
    editing.value = { ...editing.value, ...data }
    toastOk(t('admin.uploadDone'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    logoBusy.value = false
  }
}

async function remove(brand) {
  const ok = await confirmDialog({
    title: t('admin.deleteBrandTitle'),
    message: t('admin.deleteBrandText', { name: brand.name }),
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  deletingId.value = brand.id
  try {
    await api.delete(`/api/admin/brands/${brand.id}`)
    toastOk(t('admin.brandDeleted'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    deletingId.value = null
  }
}

onMounted(load)
</script>
