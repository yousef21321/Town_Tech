<template>
  <div class="build-page">
    <div class="page-banner">
      <div class="container">
        <nav class="breadcrumb" :aria-label="t('nav.menu')">
          <RouterLink to="/">{{ t('nav.home') }}</RouterLink>
          <span class="breadcrumb__sep">/</span>
          <span>{{ t('nav.builder') }}</span>
        </nav>
        <div class="row row--between row--top">
          <div>
            <h1>{{ t('build.title') }}</h1>
            <p class="muted mb-0 mt-4">{{ t('build.subtitle') }}</p>
          </div>
          <button v-if="selectedSlotCount" type="button" class="btn btn--ghost btn--sm" @click="clearAll">
            <Icon name="trash" :size="18" />
            {{ t('build.clear') }}
          </button>
        </div>
      </div>
    </div>

    <div class="container section section--tight">
      <div class="tabs mb-5" role="tablist" :aria-label="t('build.title')">
        <button type="button" class="tab" :class="{ 'tab--active': activeTab === 'manual' }" role="tab" :aria-selected="activeTab === 'manual'" @click="activeTab = 'manual'">{{ t('build.manualTab') }}</button>
        <button type="button" class="tab" :class="{ 'tab--active': activeTab === 'budget' }" role="tab" :aria-selected="activeTab === 'budget'" @click="activeTab = 'budget'">{{ t('build.budgetTab') }}</button>
      </div>
      <div v-if="!configLoaded" class="stack">
        <div v-for="n in 4" :key="n" class="skeleton" style="block-size: 76px; border-radius: var(--r-md)"></div>
      </div>

      <BudgetBuilder v-else-if="activeTab === 'budget'" />

      <div v-else>
        <section v-if="!buildPlatform" class="platform-choose">
          <div class="platform-choose__head">
            <span class="platform-choose__icon"><Icon name="cpu" :size="24" /></span>
            <div>
              <h2 class="h3 mb-0">{{ t('build.platformChooseTitle') }}</h2>
              <p class="muted mb-0 mt-2">{{ t('build.platformChooseText') }}</p>
            </div>
          </div>
          <div class="platform-grid" role="group" :aria-label="t('build.platformLabel')">
            <button
              v-for="p in platforms"
              :key="p.value"
              type="button"
              class="platform-card"
              @click="choosePlatform(p.value)"
            >
              <span class="platform-card__icon"><Icon name="cpu" :size="20" /></span>
              <span class="platform-card__text">
                <strong>{{ platformLabel(p) }}</strong>
                <small>{{ t('build.platformCardHint') }}</small>
              </span>
            </button>
          </div>
        </section>

        <div v-else class="build-layout">
          <div class="stack stack--lg">
            <section class="build">
              <div class="build__platform">
                <div class="build__platform-label">
                  <span class="build__platform-icon"><Icon name="cpu" :size="18" /></span>
                  <span>
                    <small>{{ t('build.platformLabel') }}</small>
                    <strong>{{ platformLabel(buildPlatform) }}</strong>
                  </span>
                </div>
                <div class="platform-switch" role="group" :aria-label="t('build.platformLabel')">
                  <button
                    v-for="p in platforms"
                    :key="p.value"
                    type="button"
                    class="platform-switch__btn"
                    :class="{ 'platform-switch__btn--active': p.value === buildPlatform }"
                    :aria-pressed="p.value === buildPlatform"
                    @click="selectPlatform(p.value)"
                  >
                    {{ platformLabel(p) }}
                  </button>
                </div>
              </div>
              <div class="build__head">
                <div>
                  <h2 class="build__title">{{ t('build.partsTitle') }}</h2>
                  <span class="build__meta">
                    {{ t('build.progress', { done: requiredSelectedCount, total: requiredSlots.length }) }}
                    <template v-if="itemsInPreview"> · {{ t('builds.partsCount', { count: itemsInPreview }) }}</template>
                  </span>
                </div>
                <div class="build__head-side">
                  <span v-if="previewLoading" class="text-xs muted">{{ t('common.loading') }}</span>
                  <div
                    class="build__progress"
                    role="progressbar"
                    :aria-valuenow="progressPercent"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    :aria-label="t('build.progress', { done: requiredSelectedCount, total: requiredSlots.length })"
                  >
                    <span :style="{ inlineSize: `${progressPercent}%` }"></span>
                  </div>
                </div>
              </div>
              <div class="build__rows">
                <template v-for="row in buildRows" :key="row.key">
                  <div v-if="row.type === 'section'" class="build-section-head">
                    <span class="build-section-head__title"><strong>{{ row.title }}</strong></span>
                    <span class="build-section-head__meta">{{ row.meta }}</span>
                  </div>
                  <button
                    v-else-if="row.type === 'toggle'"
                    type="button"
                    class="build-section-head build-section-head--toggle"
                    :aria-expanded="showOptional"
                    @click="showOptional = !showOptional"
                  >
                    <span class="build-section-head__title">
                      <strong>{{ row.title }}</strong>
                      <small>{{ row.subtitle }}</small>
                    </span>
                    <span class="build-section-head__meta">
                      <span>{{ row.meta }}</span>
                      <Icon name="chevron-down" :size="18" :class="{ 'is-open': showOptional }" />
                    </span>
                  </button>
                  <template v-else>
                    <div v-if="itemFor(row.slot.key)" class="build-row">
                      <span class="build-row__idx">{{ slotNumber(row.slot) }}</span>
                      <button type="button" class="build-row__thumb" :aria-label="t('picker.title', { slot: slotLabel(row.slot) })" @click="openPicker(row.slot)">
                        <img v-if="itemFor(row.slot.key).image_thumb || itemFor(row.slot.key).image" :src="assetUrl(itemFor(row.slot.key).image_thumb || itemFor(row.slot.key).image)" alt="" width="44" height="44" loading="lazy" />
                        <Icon v-else :name="slotIcon(row.slot.key)" :size="20" />
                      </button>
                      <span class="build-row__info">
                        <button type="button" class="build-row__name link" @click="openPicker(row.slot)">
                          {{ localized(itemFor(row.slot.key), 'name') }}
                        </button>
                        <span class="build-row__spec">
                          {{ slotLabel(row.slot) }}
                          <template v-if="itemFor(row.slot.key).brand"> · {{ itemFor(row.slot.key).brand.name || itemFor(row.slot.key).brand }}</template>
                          <template v-if="itemFor(row.slot.key).sku"> · <span class="mono">{{ itemFor(row.slot.key).sku }}</span></template>
                        </span>
                        <div v-if="row.slot.qty_editable" class="build-row__qty">
                          <QtyStepper
                            :model-value="slotQuantity(row.slot.key)"
                            :min="1"
                            :max="Math.max(1, Number(itemFor(row.slot.key).stock_quantity || 1))"
                            size="sm"
                            @update:model-value="(v) => changeQty(row.slot.key, v)"
                          />
                        </div>
                        <span v-if="!itemFor(row.slot.key).in_stock" class="help help--error">{{ t('product.outOfStock') }}</span>
                      </span>
                      <span class="build-row__price">
                        <Price :value="itemFor(row.slot.key).line_total_egp" size="sm" />
                      </span>
                      <button type="button" class="build-row__remove" :aria-label="`${t('common.remove')} ${localized(itemFor(row.slot.key), 'name')}`" @click="remove(row.slot.key)">
                        <Icon name="close" :size="16" />
                      </button>
                    </div>
                    <button v-else type="button" class="build-row build-row--empty" @click="openPicker(row.slot)">
                      <span class="build-row__idx">{{ slotNumber(row.slot) }}</span>
                      <span class="build-row__thumb"><Icon :name="slotIcon(row.slot.key)" :size="20" /></span>
                      <span class="build-row__info">
                        <span class="build-row__name">{{ t('build.choose', { slot: slotLabel(row.slot) }) }}</span>
                        <span class="build-row__spec">{{ row.slot.required ? t('build.required') : t('build.optional') }}</span>
                      </span>
                      <span class="build-row__add"><Icon name="plus" :size="18" /></span>
                    </button>
                  </template>
                </template>
              </div>
            <div v-if="previewLoading || preview" class="build__total">
              <div>
                <div class="build__total-label">{{ t('build.total') }}</div>
                <div class="build__total-note">{{ preview?.assembly_fee_egp ? `${t('build.assemblyFee')}: ${formatMoney(preview.assembly_fee_egp)} ${t('common.currency')}` : '' }}</div>
              </div>
              <Price v-if="preview" :value="preview.total_egp" size="lg" />
            </div>
          </section>

          <div v-if="preview && preview.issues?.length" class="card">
            <div class="card__body stack stack--sm">
              <h2 class="h4 mb-0">{{ t('build.compatTitle') }}</h2>
              <div v-for="(issue, i) in preview.issues" :key="`${issue.slot}-${issue.code}-${i}`" class="compat" :class="issue.severity === 'hard' ? 'compat--bad' : 'compat--warn'">
                <Icon name="warning" :size="20" />
                <div class="compat__body">
                  <strong>{{ issue.severity === 'hard' ? t('build.hardIssue') : t('build.softIssue') }} — {{ slotLabelByKey(issue.slot) }}</strong>
                  <span class="text-sm">{{ localized(issue, 'message') }}</span>
                </div>
              </div>
            </div>
          </div>

        </div>

        <aside v-if="buildPlatform" class="build-side">
          <CompatPanel :preview="preview" />

          <div class="card summary">
            <div class="card__body stack">
              <h2 class="h4 mb-0">{{ t('build.summaryTitle') }}</h2>
              <div class="summary__row">
                <span>{{ t('build.partsSubtotal') }}</span>
                <span class="summary__value"><Price :value="preview?.parts_subtotal_egp || '0.00'" /></span>
              </div>
              <div v-if="Number(preview?.assembly_fee_egp || 0) > 0" class="summary__row">
                <span>{{ t('build.assemblyFee') }}</span>
                <span class="summary__value"><Price :value="preview.assembly_fee_egp" /></span>
              </div>
              <div v-if="Number(preview?.saving_egp || 0) > 0" class="summary__row">
                <span>{{ t('build.individualTotal') }}</span>
                <span class="summary__value muted"><Price :value="preview.individual_total_egp" old /></span>
              </div>
              <div class="summary__row summary__row--total">
                <span>{{ t('build.total') }}</span>
                <span class="summary__value"><Price :value="preview?.total_egp || '0.00'" size="lg" /></span>
              </div>
              <p v-if="Number(preview?.saving_egp || 0) > 0" class="text-sm text-ok mb-0">
                {{ t('build.savingAmount', { amount: formatMoney(preview.saving_egp) }) }}
              </p>

              <button type="button" class="btn btn--primary btn--lg btn--block" :disabled="addDisabled || !!busy" @click="addToCart">
                <Icon name="cart" :size="18" />
                {{ busy === 'cart' ? t('build.adding') : t('build.addToCart') }}
              </button>
              <div class="row">
                <button type="button" class="btn btn--outline btn--sm" :disabled="!hasItems || !!busy" @click="saveBuild">
                  <Icon name="box" :size="18" />
                  {{ busy === 'save' ? t('build.saving') : t('build.save') }}
                </button>
                <button type="button" class="btn btn--ghost btn--sm" :disabled="!hasItems || !!busy" @click="quoteOpen = true">
                  <Icon name="receipt" :size="18" />
                  {{ t('build.quote') }}
                </button>
              </div>
              <p class="help mb-0">{{ t('cart.secureNote') }}</p>
            </div>
          </div>
        </aside>
        </div>
      </div>
    </div>

    <div v-if="buildPlatform" class="build-bar">
      <div>
        <div class="build__total-note">{{ t('build.mobileTotal') }}</div>
        <Price :value="preview?.total_egp || '0.00'" />
      </div>
      <button type="button" class="btn btn--primary" :disabled="addDisabled || !!busy" @click="addToCart">
        <Icon name="cart" :size="18" />
        {{ busy === 'cart' ? t('build.adding') : t('build.addToCart') }}
      </button>
    </div>

    <PickerDrawer
      :open="picker.open"
      :slot="picker.slot"
      :slot-label="picker.label"
      :selection="selection"
      :current="picker.current"
      mode="public"
      :platform="buildPlatform"
      @close="picker.open = false"
      @choose="choosePart"
      @remove="removeAndClose"
    />

    <AppModal :open="quoteOpen" :title="t('build.quoteTitle')" @close="quoteOpen = false">
      <p class="text-sm muted mb-0">{{ t('build.quoteText') }}</p>
      <div class="form-grid">
        <div class="field">
          <label class="label" for="quote-name">{{ t('build.quoteName') }}</label>
          <input id="quote-name" v-model.trim="quote.name" class="input" type="text" autocomplete="name" />
        </div>
        <div class="field">
          <label class="label" for="quote-phone">{{ t('build.quotePhone') }} <span class="text-danger">*</span></label>
          <input id="quote-phone" v-model.trim="quote.phone" class="input" :class="{ 'input--error': quoteErrors.customer_phone }" type="tel" inputmode="tel" dir="ltr" placeholder="01xxxxxxxxx" />
          <span v-if="quoteErrors.customer_phone" class="help help--error">{{ quoteErrors.customer_phone }}</span>
        </div>
        <div class="field field--full">
          <label class="label" for="quote-notes">{{ t('build.quoteNotes') }}</label>
          <textarea id="quote-notes" v-model.trim="quote.notes" class="textarea" rows="3"></textarea>
        </div>
      </div>
      <div v-if="quoteErrors.general" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ quoteErrors.general }}</span>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" @click="quoteOpen = false">{{ t('common.cancel') }}</button>
        <button type="button" class="btn btn--primary" :disabled="busy === 'quote' || !hasItems" @click="submitQuote">
          {{ busy === 'quote' ? t('common.saving') : t('build.quoteSubmit') }}
        </button>
      </template>
    </AppModal>

    <Teleport to="body">
      <div v-if="toastOverlay" class="toast toast--ok" style="position: fixed; inset-block-start: 16px; inset-inline: 0; margin-inline: auto; z-index: 140; inline-size: max-content">
        {{ toastOverlay }}
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, defineComponent, h, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { apiError, extractErrors, statusOf } from '@/api'
import { localized, t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { formatMoney } from '@/utils/format'
import {
  buildConfig, configLoaded, selection, buildPlatform, preview, previewLoading,
  loadBuildConfig, initBuilder, refreshPreview, setSlot, setSlotQuantity,
  removeSlot, clearSelection, replaceSelection, setPlatform, slotQuantity, selectedSlotCount,
} from '@/stores/build'
import { setCart } from '@/stores/cart'
import { isLoggedIn } from '@/stores/auth'
import { toastOk, toastError, toastInfo, confirmDialog } from '@/stores/ui'
import Price from '@/components/Price.vue'
import QtyStepper from '@/components/QtyStepper.vue'
import Icon from '@/components/Icon.vue'
import PickerDrawer from '@/components/PickerDrawer.vue'
import AppModal from '@/components/AppModal.vue'
import CompatPanel from '@/components/CompatPanel.vue'
import BudgetBuilder from '@/components/BudgetBuilder.vue'

const route = useRoute()
const router = useRouter()

const busy = ref('')
const picker = reactive({ open: false, slot: '', label: '', current: null })
const quoteOpen = ref(false)
const quote = reactive({ name: '', phone: '', notes: '' })
const quoteErrors = reactive({ customer_phone: '', general: '' })
const toastOverlay = ref('')
const activeTab = ref(route.query.mode === 'budget' ? 'budget' : 'manual')

const showOptional = ref(false)
const slots = computed(() => buildConfig.value.slots || [])
const requiredSlots = computed(() => slots.value.filter((s) => s.required))
const optionalSlots = computed(() => slots.value.filter((s) => !s.required))
const requiredSelectedCount = computed(() => requiredSlots.value.filter((s) => !!selection.value[s.key]).length)
const optionalSelectedCount = computed(() => optionalSlots.value.filter((s) => !!selection.value[s.key]).length)
const progressPercent = computed(() => {
  const total = requiredSlots.value.length
  return total ? Math.round((requiredSelectedCount.value / total) * 100) : 0
})
const buildRows = computed(() => {
  const rows = []
  if (requiredSlots.value.length) {
    rows.push({
      type: 'section',
      key: 'section-required',
      title: t('build.requiredSection'),
      meta: `${requiredSelectedCount.value}/${requiredSlots.value.length}`,
    })
    for (const slot of requiredSlots.value) rows.push({ type: 'slot', key: slot.key, slot })
  }
  if (optionalSlots.value.length) {
    rows.push({
      type: 'toggle',
      key: 'section-optional',
      title: t('build.optionalSection'),
      subtitle: t('build.optionalSub'),
      meta: optionalSelectedCount.value
        ? t('build.optionalSelected', { count: optionalSelectedCount.value })
        : t('build.optionalCount', { count: optionalSlots.value.length }),
    })
    if (showOptional.value) {
      for (const slot of optionalSlots.value) rows.push({ type: 'slot', key: slot.key, slot })
    }
  }
  return rows
})
const previewMap = computed(() => {
  const map = {}
  for (const item of preview.value?.items || []) map[item.slot] = item
  return map
})
const itemFor = (slot) => previewMap.value[slot] || null
const itemsInPreview = computed(() => preview.value?.items?.length || 0)
const hasItems = computed(() => Object.keys(selection.value).length > 0)
const missingRequired = computed(() => preview.value?.missing_required_slots || [])
const hardIssues = computed(() => preview.value?.hard_issues || [])
const addDisabled = computed(() => {
  if (!hasItems.value || !preview.value) return true
  if (preview.value.can_add_to_cart === false) return true
  if (hardIssues.value.length) return true
  if (missingRequired.value.length) return true
  if (preview.value.stock_problem) return true
  return false
})

function slotLabel(slot) {
  return localized(slot, 'label')
}
function slotLabelByKey(key) {
  const slot = slots.value.find((s) => s.key === key)
  return slot ? slotLabel(slot) : key
}
function slotNumber(slot) {
  const idx = slots.value.findIndex((s) => s.key === slot.key)
  return String((idx >= 0 ? idx : 0) + 1).padStart(2, '0')
}
const SLOT_ICONS = {
  cpu: 'cpu', motherboard: 'grid', ram: 'layers', gpu: 'monitor', storage: 'hdd',
  psu: 'zap', case: 'box', cooler: 'fan', fans: 'fan', monitor: 'monitor', accessories: 'mouse',
}
function slotIcon(key) {
  return SLOT_ICONS[key] || 'box'
}

const platforms = computed(() => buildConfig.value.platforms || [])

function platformLabel(item) {
  const value = typeof item === 'object' && item !== null ? item.value : item
  const p = typeof item === 'object' && item !== null
    ? item
    : platforms.value.find((x) => x.value === value)
  const raw = p ? (p.label_ar || p.label_en || p.value) : (value || '')
  return raw ? raw.charAt(0).toUpperCase() + raw.slice(1) : ''
}

function choosePlatform(value) {
  setPlatform(value, { force: true })
}

async function selectPlatform(value) {
  if (!value || value === buildPlatform.value) return
  if (selection.value.cpu || selection.value.motherboard) {
    const ok = await confirmDialog({
      title: t('build.platformConfirmTitle'),
      message: t('build.platformConfirmWithParts', { platform: platformLabel(value) }),
      confirmLabel: t('build.platformConfirm'),
      cancelLabel: t('common.cancel'),
      danger: true,
    })
    if (!ok) return
  }
  setPlatform(value, { force: true })
}

function openPicker(slot) {
  if (['cpu','motherboard'].includes(slot.key) && !buildPlatform.value) {
    toastError('اختار منصة التجميعة الأول.')
    return
  }
  picker.slot = slot.key
  picker.label = slotLabel(slot)
  picker.current = selection.value[slot.key]?.product_id || null
  picker.open = true
}

function choosePart(product) {
  setSlot(picker.slot, product, 1)
  picker.open = false
}
function removeAndClose() {
  removeSlot(picker.slot)
  picker.open = false
}
function remove(slot) {
  removeSlot(slot)
}
function changeQty(slot, value) {
  setSlotQuantity(slot, value)
}

async function clearAll() {
  if (!hasItems.value) return
  const ok = await confirmDialog({
    title: t('build.clearConfirmTitle'),
    message: t('build.clearConfirmText'),
    confirmLabel: t('build.clear'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (ok) clearSelection()
}

async function addToCart() {
  if (addDisabled.value || busy.value) return
  busy.value = 'cart'
  try {
    const { data } = await api.post('/api/build/cart', {
      items: selection.value,
      platform: buildPlatform.value,
      action: 'cart',
    })
    if (data.cart) setCart(data.cart)
    clearSelection()
    toastOk(t('builds.added'))
    router.push('/cart')
  } catch (e) {
    if (statusOf(e) === 422) {
      const errs = extractErrors(e)
      toastError(errs.items || apiError(e, t('admin.errorGeneric')))
    } else {
      toastError(apiError(e, t('errors.generic')))
    }
  } finally {
    busy.value = ''
  }
}

async function saveBuild() {
  if (!hasItems.value || busy.value) return
  if (!isLoggedIn.value) {
    toastInfo(t('build.loginToSave'))
    router.push({ path: '/login', query: { redirect: '/build' } })
    return
  }
  busy.value = 'save'
  try {
    await api.post('/api/build/save', { items: selection.value, platform: buildPlatform.value, action: 'save' })
    toastOk(t('build.saved'))
  } catch (e) {
    if (statusOf(e) === 401) {
      toastInfo(t('build.loginToSave'))
      router.push({ path: '/login', query: { redirect: '/build' } })
    } else {
      toastError(apiError(e, t('errors.generic')))
    }
  } finally {
    busy.value = ''
  }
}

async function submitQuote() {
  quoteErrors.customer_phone = ''
  quoteErrors.general = ''
  if (!quote.phone) {
    quoteErrors.customer_phone = t('errors.required')
    return
  }
  if (busy.value) return
  busy.value = 'quote'
  try {
    await api.post('/api/build/quote', {
      items: selection.value,
      platform: buildPlatform.value,
      action: 'quote',
      customer_name: quote.name || undefined,
      customer_phone: quote.phone,
      notes: quote.notes || undefined,
    })
    quoteOpen.value = false
    quote.name = ''
    quote.phone = ''
    quote.notes = ''
    clearSelection()
    toastOk(t('build.quoteSent'))
  } catch (e) {
    const errs = extractErrors(e)
    quoteErrors.customer_phone = errs.customer_phone || errs.customer_name || ''
    quoteErrors.general = errs.items || (!errs.customer_phone ? apiError(e, t('errors.generic')) : '')
  } finally {
    busy.value = ''
  }
}

function showToast(message) {
  toastOverlay.value = message
  setTimeout(() => { toastOverlay.value = '' }, 3000)
}

async function loadFromQuery() {
  const slug = route.query.from
  if (!slug || typeof slug !== 'string') return
  try {
    const { data } = await api.get(`/api/builds/${slug}`)
    if (data.platform) {
      setPlatform(data.platform, { force: true })
    }
    replaceSelection(data.items || [], { refresh: false })
    await refreshPreview()
  } catch (e) { /* ignore missing build */ }
  router.replace({ path: '/build' })
}

onMounted(async () => {
  await initBuilder().catch(() => {})
  await loadFromQuery()
  if (optionalSelectedCount.value > 0) showOptional.value = true
})

watch(quoteOpen, (open) => {
  if (open) {
    quoteErrors.customer_phone = ''
    quoteErrors.general = ''
  }
})
</script>
