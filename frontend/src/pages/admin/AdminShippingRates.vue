<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.shipping') }}</h1>
        <p>{{ t('admin.shippingSub') }}</p>
      </div>
      <button type="button" class="btn btn--primary btn--sm" @click="openBulk">
        <Icon name="edit" :size="18" />
        {{ t('admin.bulkEdit') }}
      </button>
    </div>

    <div class="card">
      <div class="card__body">
        <div class="admin-filters">
          <select v-model="regionFilter" class="select" :aria-label="t('admin.region')">
            <option value="">{{ t('admin.region') }} — {{ t('common.all') }}</option>
            <option v-for="r in regions" :key="r" :value="r">{{ r }}</option>
          </select>
          <span class="text-xs muted">{{ t('admin.rateStatus') }}: {{ filtered.length }} / {{ rates.length }}</span>
        </div>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 6" :key="n" class="skeleton" style="block-size: 44px"></div>
      </div>
      <div v-else-if="error" class="card__body alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
      </div>
      <div v-else class="table-wrap">
        <table class="table table--dense">
          <thead>
            <tr>
              <th>{{ t('admin.governorate') }}</th>
              <th>{{ t('admin.region') }}</th>
              <th>{{ t('admin.shippingCost') }}</th>
              <th>{{ t('admin.freeOver') }}</th>
              <th>{{ t('admin.rateStatus') }}</th>
              <th class="text-end">{{ t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in filtered" :key="r.governorate">
              <td>{{ r.governorate }}</td>
              <td><span class="badge">{{ r.region }}</span></td>
              <td>
                <span v-if="r.id === null" class="badge badge--out">{{ t('admin.rateNotSet') }}</span>
                <Price v-else :value="r.cost_egp" size="sm" />
              </td>
              <td>
                <span v-if="r.free_over_egp !== null && r.free_over_egp !== undefined && Number(r.free_over_egp) > 0">
                  <Price :value="r.free_over_egp" size="sm" />
                </span>
                <span v-else-if="r.id !== null" class="text-xs muted">—</span>
                <span v-else class="text-xs muted">—</span>
              </td>
              <td>
                <span v-if="r.id === null" class="text-xs muted">—</span>
                <StatusBadge v-else kind="active" :value="r.is_active ? '1' : '0'" />
              </td>
              <td>
                <div class="inline-actions inline-actions--end">
                  <button type="button" class="btn btn--outline btn--sm" @click="openEdit(r)">
                    <Icon name="edit" :size="16" />
                    {{ t('admin.editRate') }}
                  </button>
                  <button
                    v-if="r.id !== null"
                    type="button"
                    class="btn btn--danger btn--sm"
                    :disabled="deletingId === r.id"
                    :aria-label="`${t('common.delete')} ${r.governorate}`"
                    @click="remove(r)"
                  >
                    <Icon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <AppModal :open="editOpen" :title="`${t('admin.editRate')} — ${editForm.governorate}`" @close="closeEdit">
      <div v-if="editGeneral" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ editGeneral }}</span>
      </div>
      <div class="form-grid">
        <div class="field">
          <label class="label">{{ t('admin.governorate') }}</label>
          <input class="input" type="text" :value="editForm.governorate" disabled />
        </div>
        <div class="field">
          <label class="label">{{ t('admin.region') }}</label>
          <input class="input" type="text" :value="editForm.region" disabled />
        </div>
        <div class="field">
          <label class="label" for="rate-cost">{{ t('admin.shippingCost') }} <span class="text-danger">*</span></label>
          <input id="rate-cost" v-model.trim="editForm.cost_egp" class="input num" :class="{ 'input--error': editErrors.cost_egp }" type="number" min="0" step="0.01" dir="ltr" />
          <span v-if="editErrors.cost_egp" class="help help--error">{{ editErrors.cost_egp }}</span>
        </div>
        <div class="field">
          <label class="label" for="rate-free">{{ t('admin.freeOver') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <input id="rate-free" v-model.trim="editForm.free_over_egp" class="input num" :class="{ 'input--error': editErrors.free_over_egp }" type="number" min="0" step="0.01" dir="ltr" />
          <span v-if="editErrors.free_over_egp" class="help help--error">{{ editErrors.free_over_egp }}</span>
        </div>
        <label class="check-row field--full">
          <input v-model="editForm.is_active" type="checkbox" />
          <span class="text-sm">{{ t('admin.rateStatus') }}</span>
        </label>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" :disabled="saving" @click="closeEdit">{{ t('common.cancel') }}</button>
        <button type="button" class="btn btn--primary" :disabled="saving" @click="saveEdit">
          {{ saving ? t('common.saving') : t('admin.saveRate') }}
        </button>
      </template>
    </AppModal>

    <AppModal :open="bulkOpen" :title="t('admin.bulkEditTitle')" @close="closeBulk">
      <div v-if="bulkGeneral" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ bulkGeneral }}</span>
      </div>
      <div class="form-grid">
        <div class="field field--full">
          <label class="label" for="bulk-region">{{ t('admin.bulkRegion') }} <span class="text-danger">*</span></label>
          <select id="bulk-region" v-model="bulkForm.region" class="select" :class="{ 'input--error': bulkErrors.region }">
            <option value="">{{ t('common.select') }}</option>
            <option v-for="r in regions" :key="r" :value="r">{{ r }}</option>
          </select>
          <span v-if="bulkErrors.region" class="help help--error">{{ bulkErrors.region }}</span>
        </div>
        <div class="field">
          <label class="label" for="bulk-cost">{{ t('admin.bulkCost') }} <span class="text-danger">*</span></label>
          <input id="bulk-cost" v-model.trim="bulkForm.cost_egp" class="input num" :class="{ 'input--error': bulkErrors.cost_egp }" type="number" min="0" step="0.01" dir="ltr" />
          <span v-if="bulkErrors.cost_egp" class="help help--error">{{ bulkErrors.cost_egp }}</span>
        </div>
        <div class="field">
          <label class="label" for="bulk-free">{{ t('admin.bulkFreeOver') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <input id="bulk-free" v-model.trim="bulkForm.free_over_egp" class="input num" :class="{ 'input--error': bulkErrors.free_over_egp }" type="number" min="0" step="0.01" dir="ltr" />
          <span v-if="bulkErrors.free_over_egp" class="help help--error">{{ bulkErrors.free_over_egp }}</span>
        </div>
        <p class="help field--full mb-0">{{ t('admin.bulkApply') }}</p>
        <label class="check-row field--full">
          <input v-model="bulkForm.is_active" type="checkbox" />
          <span class="text-sm">{{ t('admin.bulkActive') }}</span>
        </label>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" :disabled="bulkSaving" @click="closeBulk">{{ t('common.cancel') }}</button>
        <button type="button" class="btn btn--primary" :disabled="bulkSaving" @click="saveBulk">
          {{ bulkSaving ? t('common.saving') : t('admin.bulkApply') }}
        </button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api, { apiError, extractErrors } from '@/api'
import { t } from '@/i18n'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import AppModal from '@/components/AppModal.vue'
import Icon from '@/components/Icon.vue'

const loading = ref(true)
const error = ref('')
const regions = ref([])
const rates = ref([])
const regionFilter = ref('')
const deletingId = ref(null)

const editOpen = ref(false)
const saving = ref(false)
const editGeneral = ref('')
const editErrors = reactive({})
const editForm = reactive({ id: null, governorate: '', region: '', cost_egp: '0', free_over_egp: '', is_active: true })

const bulkOpen = ref(false)
const bulkSaving = ref(false)
const bulkGeneral = ref('')
const bulkErrors = reactive({})
const bulkForm = reactive({ region: '', cost_egp: '', free_over_egp: '', is_active: true })

const filtered = computed(() => {
  if (!regionFilter.value) return rates.value
  return rates.value.filter((r) => r.region === regionFilter.value)
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/admin/shipping-rates')
    regions.value = data.regions || []
    rates.value = data.rates || []
  } catch (e) {
    error.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}

function clearErrors(target) {
  for (const k of Object.keys(target)) delete target[k]
}

function openEdit(rate) {
  clearErrors(editErrors)
  editGeneral.value = ''
  Object.assign(editForm, {
    id: rate.id,
    governorate: rate.governorate,
    region: rate.region,
    cost_egp: String(Number(rate.cost_egp ?? 0)),
    free_over_egp: rate.free_over_egp !== null && rate.free_over_egp !== undefined && Number(rate.free_over_egp) > 0
      ? String(Number(rate.free_over_egp))
      : '',
    is_active: rate.id === null ? true : !!rate.is_active,
  })
  editOpen.value = true
}
function closeEdit() {
  if (saving.value) return
  editOpen.value = false
}

async function saveEdit() {
  if (saving.value) return
  clearErrors(editErrors)
  editGeneral.value = ''
  saving.value = true
  try {
    const payload = {
      governorate: editForm.governorate,
      region: editForm.region,
      cost_egp: editForm.cost_egp,
      free_over_egp: editForm.free_over_egp === '' ? null : editForm.free_over_egp,
      is_active: !!editForm.is_active,
    }
    if (editForm.id === null) await api.post('/api/admin/shipping-rates', payload)
    else await api.put(`/api/admin/shipping-rates/${editForm.id}`, payload)
    editOpen.value = false
    toastOk(t('admin.rateSaved'))
    await load()
  } catch (e) {
    Object.assign(editErrors, extractErrors(e))
    editGeneral.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    saving.value = false
  }
}

async function remove(rate) {
  const ok = await confirmDialog({
    title: t('admin.rateDeleted'),
    message: `${rate.governorate} — ${t('admin.shippingCost')}: ${rate.cost_egp}`,
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  deletingId.value = rate.id
  try {
    await api.delete(`/api/admin/shipping-rates/${rate.id}`)
    toastOk(t('admin.rateDeleted'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    deletingId.value = null
  }
}

function openBulk() {
  clearErrors(bulkErrors)
  bulkGeneral.value = ''
  Object.assign(bulkForm, { region: '', cost_egp: '', free_over_egp: '', is_active: true })
  bulkOpen.value = true
}
function closeBulk() {
  if (bulkSaving.value) return
  bulkOpen.value = false
}

async function saveBulk() {
  if (bulkSaving.value) return
  clearErrors(bulkErrors)
  bulkGeneral.value = ''
  bulkSaving.value = true
  try {
    await api.post('/api/admin/shipping-rates/bulk', {
      region: bulkForm.region,
      cost_egp: bulkForm.cost_egp,
      free_over_egp: bulkForm.free_over_egp === '' ? null : bulkForm.free_over_egp,
      is_active: !!bulkForm.is_active,
    })
    bulkOpen.value = false
    toastOk(t('admin.bulkSaved'))
    await load()
  } catch (e) {
    Object.assign(bulkErrors, extractErrors(e))
    bulkGeneral.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    bulkSaving.value = false
  }
}

onMounted(load)
</script>
