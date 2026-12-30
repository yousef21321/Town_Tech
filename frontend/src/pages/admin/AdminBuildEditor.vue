<template>
  <div>
    <div class="page-head">
      <div>
        <nav class="breadcrumb" style="padding-block-start: 0" :aria-label="t('nav.menu')">
          <RouterLink to="/admin/builds">{{ t('admin.builds') }}</RouterLink>
          <span class="breadcrumb__sep">/</span>
          <span>{{ isNew ? t('admin.newBuild') : t('admin.editBuild') }}</span>
        </nav>
        <div class="row">
          <h1 class="mb-0">{{ isNew ? t('admin.newBuild') : (detail?.name || t('admin.editBuild')) }}</h1>
          <StatusBadge v-if="detail" kind="build" :value="detail.status" />
        </div>
        <p class="mb-0">{{ t('admin.buildEditorSub') }}</p>
      </div>
      <div class="row">
        <RouterLink class="btn btn--ghost btn--sm" to="/admin/builds">
          <Icon name="arrow-right" :size="18" flip />
          {{ t('admin.builds') }}
        </RouterLink>
        <RouterLink
          v-if="detail && detail.status === 'published'"
          class="btn btn--outline btn--sm"
          :to="`/builds/${detail.slug}`"
          target="_blank"
        >
          <Icon name="external" :size="18" />
          {{ t('admin.viewStore') }}
        </RouterLink>
      </div>
    </div>

    <div v-if="loading" class="stack" aria-hidden="true">
      <div v-for="n in 3" :key="n" class="skeleton" style="block-size: 200px; border-radius: var(--r-lg)"></div>
    </div>

    <div v-else class="stack stack--lg">
      <div v-if="generalError" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" />
        <span>{{ generalError }}</span>
      </div>

      <form class="card" novalidate @submit.prevent="saveBasics">
        <div class="card__head">
          <h2 class="h4 mb-0">{{ t('admin.buildBasics') }}</h2>
          <span v-if="detail && isDirty" class="badge badge--sale">{{ t('common.save') }}؟</span>
        </div>
        <div class="card__body">
          <div class="form-grid">
            <div class="field">
              <label class="label" for="b-name">{{ t('admin.buildName') }} <span class="text-danger">*</span></label>
              <input id="b-name" v-model.trim="form.name" class="input" :class="{ 'input--error': errors.name }" type="text" />
              <span v-if="errors.name" class="help help--error">{{ errors.name }}</span>
            </div>
            <div class="field">
              <label class="label" for="b-name-en">{{ t('admin.buildNameEn') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
              <input id="b-name-en" v-model.trim="form.name_en" class="input" type="text" dir="ltr" />
            </div>
            <div class="field">
              <label class="label" for="b-slug">{{ t('common.slug') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
              <input id="b-slug" v-model.trim="form.slug" class="input" :class="{ 'input--error': errors.slug }" type="text" dir="ltr" />
              <span v-if="errors.slug" class="help help--error">{{ errors.slug }}</span>
            </div>
            <div class="field">
              <label class="label" for="b-platform">{{ t('admin.platform') }} <span class="text-danger">*</span></label>
              <select id="b-platform" v-model="form.platform" class="select" :class="{ 'input--error': errors.platform }" @change="onPlatformChange">
                <option value="">{{ t('admin.choosePlatform') }}</option>
                <option v-if="form.platform && !(config.platforms || []).some(p => p.value === form.platform)" :value="form.platform">{{ form.platform }}</option>
                <option v-for="p in (config.platforms || [])" :key="p.value" :value="p.value">{{ localized(p, 'label') || p.value }}</option>
              </select>
              <span class="help">{{ t('admin.buildPlatformHelp') }}</span>
              <span v-if="errors.platform" class="help help--error">{{ errors.platform }}</span>
            </div>
            <div v-if="detail && detail.status !== 'custom'" class="field">
              <label class="label" for="b-status">{{ t('common.status') }}</label>
              <select id="b-status" v-model="form.status" class="select" :class="{ 'input--error': errors.status }">
                <option value="draft">{{ t('status.draft') }}</option>
                <option value="published">{{ t('status.published') }}</option>
              </select>
              <span v-if="errors.status" class="help help--error">{{ errors.status }}</span>
            </div>

            <div class="field">
              <label class="label" for="b-use">{{ t('admin.useCase') }} <span class="text-danger">*</span></label>
              <select id="b-use" v-model="form.use_case" class="select" :class="{ 'input--error': errors.use_case }">
                <option v-for="u in useCaseOptions" :key="u.value" :value="u.value">{{ u.label }}</option>
              </select>
              <span v-if="errors.use_case" class="help help--error">{{ errors.use_case }}</span>
            </div>
            <div class="field">
              <label class="label" for="b-sort">{{ t('admin.sortOrder') }}</label>
              <input id="b-sort" v-model.trim="form.sort_order" class="input num" type="number" min="0" step="1" dir="ltr" />
            </div>
            <div class="field">
              <label class="label" for="b-fee">{{ t('admin.assemblyFee') }}</label>
              <input id="b-fee" v-model.trim="form.assembly_fee_egp" class="input num" :class="{ 'input--error': errors.assembly_fee_egp }" type="number" min="0" step="0.01" dir="ltr" />
              <span v-if="errors.assembly_fee_egp" class="help help--error">{{ errors.assembly_fee_egp }}</span>
            </div>
            <div class="field">
              <label class="label" for="b-discount">{{ t('admin.discount') }}</label>
              <input id="b-discount" v-model.trim="form.discount_egp" class="input num" :class="{ 'input--error': errors.discount_egp }" type="number" min="0" step="0.01" dir="ltr" />
              <span v-if="errors.discount_egp" class="help help--error">{{ errors.discount_egp }}</span>
            </div>
            <div class="field field--full">
              <label class="label" for="b-desc">{{ t('admin.buildDescription') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
              <textarea id="b-desc" v-model.trim="form.description" class="textarea" rows="3"></textarea>
            </div>
            <div class="field field--full">
              <label class="label" for="b-desc-en">{{ t('admin.buildDescriptionEn') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
              <textarea id="b-desc-en" v-model.trim="form.description_en" class="textarea" rows="3" dir="ltr"></textarea>
            </div>
            <label class="check-row">
              <input v-model="form.is_featured" type="checkbox" :disabled="detail?.status === 'custom'" />
              <span class="text-sm">{{ t('admin.featured') }}</span>
            </label>
          </div>

          <div v-if="isNew" class="compat mt-6">
            <Icon name="info" :size="20" />
            <div class="compat__body">
              <strong>{{ t('admin.buildSaveFirst') }}</strong>
              <span class="text-sm">{{ t('admin.buildPartsHelp') }}</span>
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn--primary" :disabled="saving">
              <Icon name="check" :size="18" />
              {{ saving ? t('common.saving') : (isNew ? t('common.create') : (detail?.status === 'custom' ? t('common.save') : (form.status === 'published' ? t('admin.buildPublish') : t('admin.buildSaveDraft')))) }}
            </button>
          </div>
        </div>
      </form>

      <section v-if="detail" class="card">
        <div class="card__head">
          <h2 class="h4 mb-0">{{ t('admin.buildImage') }}</h2>
        </div>
        <div class="card__body">
          <div class="row row--top">
            <span class="thumb thumb--lg" style="inline-size: 160px; block-size: 108px">
              <img v-if="detail.image_thumb || detail.image" :src="assetUrl(detail.image_thumb || detail.image)" alt="" />
              <Icon v-else name="image" :size="24" />
            </span>
            <div class="stack stack--xs">
              <label class="btn btn--outline btn--sm" :class="{ 'btn--loading': imageBusy }">
                <Icon name="upload" :size="18" />
                {{ imageBusy ? t('common.uploading') : t('admin.uploadImages') }}
                <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" :disabled="imageBusy" @change="uploadImage" />
              </label>
              <p class="help mb-0">{{ t('admin.buildImageHelp') }}</p>
            </div>
          </div>
        </div>
      </section>

      <div v-if="detail" class="build-layout">
        <div class="stack stack--lg">
          <section class="build">
            <div class="build__head">
              <div>
                <h2 class="build__title">{{ t('admin.buildParts') }}</h2>
                <span class="build__meta">{{ t('builds.partsCount', { count: detail.parts_count ?? 0 }) }}</span>
              </div>
            </div>
            <div class="build__rows">
              <template v-for="(slot, idx) in slots" :key="slot.key">
                <div v-if="itemFor(slot.key)" class="build-row">
                  <span class="build-row__idx">{{ String(idx + 1).padStart(2, '0') }}</span>
                  <button type="button" class="build-row__thumb" :aria-label="t('picker.title', { slot: slotLabel(slot) })" @click="openPicker(slot)">
                    <img v-if="itemFor(slot.key).image_thumb || itemFor(slot.key).image" :src="assetUrl(itemFor(slot.key).image_thumb || itemFor(slot.key).image)" alt="" width="44" height="44" loading="lazy" />
                    <Icon v-else :name="slotIcon(slot.key)" :size="20" />
                  </button>
                  <span class="build-row__info">
                    <button type="button" class="build-row__name link" @click="openPicker(slot)">
                      {{ localized(itemFor(slot.key), 'name') }}
                    </button>
                    <span class="build-row__spec">
                      {{ slotLabel(slot) }}
                      <template v-if="itemFor(slot.key).brand"> · {{ itemFor(slot.key).brand.name || itemFor(slot.key).brand }}</template>
                      <template v-if="itemFor(slot.key).stock_quantity <= 0"> · <span class="text-danger">{{ t('product.outOfStock') }}</span></template>
                    </span>
                    <div v-if="slot.qty_editable" class="build-row__qty">
                      <QtyStepper
                        :model-value="Number(itemFor(slot.key).quantity || 1)"
                        :min="1"
                        :max="99"
                        size="sm"
                        :disabled="busy"
                        @update:model-value="(v) => changeQty(itemFor(slot.key), v)"
                      />
                    </div>
                  </span>
                  <span class="build-row__price">
                    <Price :value="itemFor(slot.key).line_total_egp" size="sm" />
                  </span>
                  <button
                    type="button"
                    class="build-row__remove"
                    :disabled="busy"
                    :aria-label="`${t('common.remove')} ${localized(itemFor(slot.key), 'name')}`"
                    @click="removeItem(itemFor(slot.key))"
                  >
                    <Icon name="close" :size="16" />
                  </button>
                </div>
                <button v-else type="button" class="build-row build-row--empty" :disabled="busy" @click="openPicker(slot)">
                  <span class="build-row__idx">{{ String(idx + 1).padStart(2, '0') }}</span>
                  <span class="build-row__thumb"><Icon :name="slotIcon(slot.key)" :size="20" /></span>
                  <span class="build-row__info">
                    <span class="build-row__name">{{ t('build.choose', { slot: slotLabel(slot) }) }}</span>
                    <span class="build-row__spec">{{ slot.required ? t('build.required') : t('build.optional') }}</span>
                  </span>
                  <span class="badge" :class="{ 'badge--accent': slot.required }">{{ slot.required ? t('build.required') : t('build.optional') }}</span>
                </button>
              </template>
            </div>
            <div class="build__total">
              <div>
                <div class="build__total-label">{{ t('build.total') }}</div>
                <div class="build__total-note">{{ t('admin.buildPartsHelp') }}</div>
              </div>
              <Price :value="detail.total_egp" size="lg" />
            </div>
          </section>

          <section class="card">
            <div class="card__head">
              <h2 class="h4 mb-0">{{ t('admin.buildCompat') }}</h2>
            </div>
            <div class="card__body stack stack--sm">
              <div v-if="isClean" class="compat">
                <Icon name="check" :size="20" />
                <div class="compat__body">
                  <strong>{{ t('build.compatOk') }}</strong>
                  <span class="text-sm">{{ t('admin.buildNoIssues') }}</span>
                </div>
              </div>
              <template v-else>
                <div class="compat" :class="hardIssues.length ? 'compat--bad' : 'compat--warn'">
                  <Icon name="warning" :size="20" />
                  <div class="compat__body">
                    <strong>{{ hardIssues.length ? t('build.compatBad') : t('build.compatWarn') }}</strong>
                    <span v-if="hardIssues.length" class="text-sm">{{ t('admin.buildPublishBlocked') }}</span>
                  </div>
                </div>
                <div v-if="missingRequired.length" class="stack stack--xs">
                  <strong class="text-sm">{{ t('admin.buildMissing') }}</strong>
                  <div class="row">
                    <span v-for="label in missingRequired" :key="label" class="badge badge--out">{{ label }}</span>
                  </div>
                </div>
                <div v-if="hardIssues.length" class="stack stack--xs">
                  <strong class="text-sm">{{ t('admin.buildCompat') }}</strong>
                  <div v-for="(issue, i) in hardIssues" :key="`h-${i}`" class="compat compat--bad">
                    <Icon name="warning" :size="18" />
                    <div class="compat__body">
                      <strong>{{ slotLabelByKey(issue.slot) }}</strong>
                      <span class="text-sm">{{ localized(issue, 'message') }}</span>
                    </div>
                  </div>
                </div>
                <div v-if="softIssues.length" class="stack stack--xs">
                  <strong class="text-sm">{{ t('build.softIssue') }}</strong>
                  <div v-for="(issue, i) in softIssues" :key="`s-${i}`" class="compat compat--warn">
                    <Icon name="info" :size="18" />
                    <div class="compat__body">
                      <strong>{{ slotLabelByKey(issue.slot) }}</strong>
                      <span class="text-sm">{{ localized(issue, 'message') }}</span>
                    </div>
                  </div>
                </div>
              </template>
            </div>
          </section>
        </div>

        <aside class="build-side build-side--desktop">
          <div class="card summary">
            <div class="card__body stack">
              <h2 class="h4 mb-0">{{ t('admin.buildPricingTitle') }}</h2>
              <div class="summary__row">
                <span>{{ t('build.partsSubtotal') }}</span>
                <span class="summary__value"><Price :value="detail.summary?.parts_subtotal_egp || '0.00'" /></span>
              </div>
              <div class="summary__row">
                <span>{{ t('build.assemblyFee') }}</span>
                <span class="summary__value"><Price :value="detail.summary?.assembly_fee_egp || '0.00'" /></span>
              </div>
              <div v-if="Number(detail.summary?.discount_egp || 0) > 0" class="summary__row">
                <span>{{ t('admin.discount') }}</span>
                <span class="summary__value text-ok">− <Price :value="detail.summary.discount_egp" /></span>
              </div>
              <div class="summary__row summary__row--total">
                <span>{{ t('build.total') }}</span>
                <span class="summary__value"><Price :value="detail.total_egp" size="lg" /></span>
              </div>

              <div v-if="detail.status === 'custom'" class="compat compat--warn">
                <Icon name="info" :size="18" />
                <div class="compat__body">
                  <span class="text-sm">{{ t('status.custom') }}</span>
                </div>
              </div>

              <template v-else>
                <button
                  v-if="detail.status !== 'published'"
                  type="button"
                  class="btn btn--primary btn--lg btn--block"
                  :disabled="busy || !detail.can_publish"
                  @click="publish"
                >
                  <Icon name="check" :size="18" />
                  {{ t('admin.buildPublish') }}
                </button>
                <button
                  v-else
                  type="button"
                  class="btn btn--outline btn--lg btn--block"
                  :disabled="busy"
                  @click="unpublish"
                >
                  {{ t('admin.buildUnpublish') }}
                </button>
                <p v-if="detail.status !== 'published' && !detail.can_publish" class="help help--error mb-0">
                  {{ t('admin.buildPublishBlocked') }}
                </p>
              </template>

              <button type="button" class="btn btn--ghost btn--sm btn--block" :disabled="busy || saving" @click="saveBasics">
                <Icon name="check" :size="18" />
                {{ saving ? t('common.saving') : t('admin.buildSaveDraft') }}
              </button>
            </div>
          </div>
        </aside>
      </div>

      <div v-if="detail && detail.status !== 'published' && detail.status !== 'custom'" class="build-bar">
        <div>
          <div class="build__total-note">{{ t('build.total') }}</div>
          <Price :value="detail.total_egp" />
        </div>
        <button type="button" class="btn btn--primary" :disabled="busy || !detail.can_publish" @click="publish">
          <Icon name="check" :size="18" />
          {{ t('admin.buildPublish') }}
        </button>
      </div>
    </div>

    <PickerDrawer
      :open="picker.open"
      :slot="picker.slot"
      :slot-label="picker.label"
      :selection="selection"
      :current="picker.current"
      mode="admin"
      :platform="form.platform"
      :build-id="buildId"
      @close="picker.open = false"
      @choose="choosePart"
      @remove="removeFromPicker"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { apiError, extractErrors } from '@/api'
import { localized, t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { settings, loadSettings } from '@/stores/settings'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import Price from '@/components/Price.vue'
import QtyStepper from '@/components/QtyStepper.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import PickerDrawer from '@/components/PickerDrawer.vue'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()

const SLOT_ICONS = {
  cpu: 'cpu', motherboard: 'grid', ram: 'layers', gpu: 'monitor', storage: 'hdd',
  psu: 'zap', case: 'box', cooler: 'fan', monitor: 'monitor', keyboard: 'keyboard', mouse: 'mouse',
}

const loading = ref(true)
const saving = ref(false)
const imageBusy = ref(false)
const busy = ref(false)
const generalError = ref('')
const errors = reactive({})
const detail = ref(null)
const config = ref({ slots: [], use_cases: [] })
const lastSaved = ref('')
const picker = reactive({ open: false, slot: '', label: '', current: null })

const isNew = computed(() => !route.params.id)

const form = reactive({
  name: '', name_en: '', slug: '', description: '', description_en: '', platform: '', status: 'draft', use_case: 'gaming',
  assembly_fee_egp: '0', discount_egp: '0', is_featured: false, sort_order: '0',
})

const slots = computed(() => config.value.slots || [])
const useCaseOptions = computed(() => {
  const list = config.value.use_cases?.length
    ? config.value.use_cases
    : ['gaming', 'office', 'design', 'streaming', 'other'].map((v) => ({ value: v, label_ar: t(`useCase.${v}`), label_en: t(`useCase.${v}`) }))
  return list.map((u) => ({ value: u.value, label: localized(u, 'label') }))
})

const itemMap = computed(() => {
  const map = {}
  for (const item of detail.value?.items || []) map[item.slot] = item
  return map
})
const itemFor = (slot) => itemMap.value[slot] || null
const selection = computed(() => {
  const map = {}
  for (const [slot, item] of Object.entries(itemMap.value)) {
    map[slot] = { product_id: item.product_id, quantity: item.quantity }
  }
  return map
})

const missingRequired = computed(() => detail.value?.missing_required_slots || [])
const hardIssues = computed(() => detail.value?.hard_issues || [])
const softIssues = computed(() => (detail.value?.issues || []).filter((i) => i.severity === 'soft'))
const isClean = computed(() => !missingRequired.value.length && !hardIssues.value.length && !softIssues.value.length)

const isDirty = computed(() => {
  if (!detail.value) return false
  return JSON.stringify(snapshot()) !== lastSaved.value
})

function snapshot() {
  return {
    name: form.name, name_en: form.name_en, slug: form.slug, description: form.description, description_en: form.description_en,
    platform: form.platform, status: form.status,
    use_case: form.use_case, assembly_fee_egp: String(form.assembly_fee_egp),
    discount_egp: String(form.discount_egp), is_featured: !!form.is_featured,
    sort_order: String(form.sort_order),
  }
}

function slotLabel(slot) {
  return localized(slot, 'label')
}
function slotLabelByKey(key) {
  const slot = slots.value.find((s) => s.key === key)
  return slot ? slotLabel(slot) : key
}
function slotIcon(key) {
  return SLOT_ICONS[key] || 'box'
}

function fillForm(data) {
  Object.assign(form, {
    name: data.name || '',
    name_en: data.name_en || '',
    slug: data.slug || '',
    description: data.description || '',
    description_en: data.description_en || '',
    platform: data.platform || '',
    status: data.status || 'draft',
    use_case: data.use_case || 'gaming',
    assembly_fee_egp: String(Number(data.assembly_fee_egp ?? 0)),
    discount_egp: String(Number(data.discount_egp ?? 0)),
    is_featured: !!data.is_featured,
    sort_order: String(data.sort_order ?? 0),
  })
  lastSaved.value = JSON.stringify(snapshot())
}

function clearErrors() {
  for (const k of Object.keys(errors)) delete errors[k]
  generalError.value = ''
}

function openPicker(slot) {
  if (['cpu','motherboard'].includes(slot.key) && !form.platform) {
    toastError(t('admin.chooseBuildPlatformFirst'))
    return
  }
  picker.slot = slot.key
  picker.label = slotLabel(slot)
  picker.current = itemMap.value[slot.key]?.product_id || null
  picker.open = true
}

const prevPlatform = ref(form.platform)
async function onPlatformChange() {
  if (!detail.value) { prevPlatform.value = form.platform; return }
  const hadLocked = !!(itemMap.value.cpu || itemMap.value.motherboard)
  const old = detail.value.platform || prevPlatform.value
  if (hadLocked && old && form.platform && old !== form.platform) {
    const ok = await confirmDialog({ title: t('admin.platformChangeTitle'), message: t('admin.platformChangeText'), confirmLabel: t('common.confirm'), cancelLabel: t('common.cancel'), danger: true })
    if (!ok) { form.platform = old; return }
  }
  prevPlatform.value = form.platform
}

async function choosePart(product) {
  picker.open = false
  if (busy.value || !detail.value) return
  busy.value = true
  try {
    const { data } = await api.post(`/api/admin/builds/${detail.value.id}/items`, {
      slot: picker.slot,
      product_id: product.id,
      quantity: 1,
    })
    detail.value = data
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busy.value = false
  }
}

async function removeFromPicker() {
  picker.open = false
  const item = itemMap.value[picker.slot]
  if (item) await removeItem(item)
}

async function removeItem(item) {
  if (busy.value || !detail.value) return
  busy.value = true
  try {
    const { data } = await api.delete(`/api/admin/builds/${detail.value.id}/items/${item.id}`)
    detail.value = data
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busy.value = false
  }
}

async function changeQty(item, qty) {
  if (busy.value || !detail.value || Number(item.quantity) === Number(qty)) return
  busy.value = true
  try {
    const { data } = await api.patch(`/api/admin/builds/${detail.value.id}/items/${item.id}`, { quantity: qty })
    detail.value = data
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busy.value = false
  }
}

async function saveBasics() {
  if (saving.value) return
  clearErrors()
  saving.value = true
  try {
    const body = {
      name: form.name,
      name_en: form.name_en || null,
      slug: form.slug || null,
      description: form.description || null,
      description_en: form.description_en || null,
      platform: form.platform || null,
      status: detail.value?.status === 'custom' ? undefined : (form.status || 'draft'),
      confirm_platform_change: true,
      use_case: form.use_case,
      assembly_fee_egp: form.assembly_fee_egp === '' ? 0 : form.assembly_fee_egp,
      discount_egp: form.discount_egp === '' ? 0 : form.discount_egp,
      is_featured: !!form.is_featured,
      sort_order: Number(form.sort_order || 0),
    }
    if (isNew.value) {
      const { data } = await api.post('/api/admin/builds', body)
      if ((data.platform || '') !== (body.platform || '')) {
        throw new Error(t('admin.platformSaveFailed'))
      }
      toastOk(t('admin.buildCreated'))
      await router.replace(`/admin/builds/${data.id}/edit`)
      detail.value = data
      fillForm(data)
      prevPlatform.value = data.platform || ''
    } else {
      const { data } = await api.put(`/api/admin/builds/${detail.value.id}`, body)
      if ((data.platform || '') !== (body.platform || '')) {
        throw new Error(t('admin.platformSaveFailed'))
      }
      detail.value = data
      fillForm(data)
      toastOk(t('admin.buildSaved'))
    }
  } catch (e) {
    const map = extractErrors(e)
    Object.assign(errors, map)
    generalError.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    saving.value = false
  }
}

async function uploadImage(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file || !detail.value || imageBusy.value) return
  imageBusy.value = true
  try {
    const fd = new FormData()
    fd.append('image', file)
    await api.post(`/api/admin/builds/${detail.value.id}/image`, fd)
    const { data } = await api.get(`/api/admin/builds/${detail.value.id}`)
    detail.value = data
    toastOk(t('admin.uploadDone'))
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    imageBusy.value = false
  }
}

async function publish() {
  if (busy.value || !detail.value) return
  busy.value = true
  try {
    const { data } = await api.post(`/api/admin/builds/${detail.value.id}/publish`)
    detail.value = data
    toastOk(t('admin.buildPublished'))
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busy.value = false
  }
}

async function unpublish() {
  if (busy.value || !detail.value) return
  busy.value = true
  try {
    const { data } = await api.post(`/api/admin/builds/${detail.value.id}/unpublish`)
    detail.value = data
    toastOk(t('admin.buildUnpublished'))
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busy.value = false
  }
}

async function init() {
  loading.value = true
  generalError.value = ''
  detail.value = null
  try {
    const [cfgRes] = await Promise.all([
      api.get('/api/build/config'),
      loadSettings().catch(() => {}),
    ])
    config.value = cfgRes.data || { slots: [], use_cases: [] }
    if (isNew.value) {
      Object.assign(form, {
        name: '', name_en: '', slug: '', description: '', description_en: '', platform: '', use_case: 'gaming',
        assembly_fee_egp: String(Number(settings.assembly_fee_default_value || 300)),
        discount_egp: '0', is_featured: false, sort_order: '0',
      })
      lastSaved.value = ''
    } else {
      const { data } = await api.get(`/api/admin/builds/${route.params.id}`)
      detail.value = data
      fillForm(data)
    }
  } catch (e) {
    generalError.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}

watch(() => route.params.id, (val, old) => {
  if (val !== old) init()
})

onMounted(init)
</script>
