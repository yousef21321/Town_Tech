<template>
  <div>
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
      <div v-if="!configLoaded" class="stack">
        <div v-for="n in 4" :key="n" class="skeleton" style="block-size: 76px; border-radius: var(--r-md)"></div>
      </div>

      <div v-else class="build-layout">
        <div class="stack stack--lg">
          <section v-if="!buildPlatform" class="card">
            <div class="card__body stack">
              <div>
                <h2 class="h3 mb-0">اختار المنصة الأول</h2>
                <p class="muted mt-4 mb-0">اختار منصة التجميعة الأول. الاختيار ده بيحدد المعالج والمذربورد المتوافقين، وباقي القطع متاحة حسب التوافق.</p>
              </div>
              <div class="row" style="gap:12px; flex-wrap:wrap">
                <button
                  v-for="(p, idx) in (buildConfig.platforms || [])"
                  :key="p.value"
                  type="button"
                  class="btn btn--lg"
                  :class="idx === 0 ? 'btn--primary' : 'btn--outline'"
                  @click="choosePlatform(p.value)"
                >{{ p.label_ar || p.label_en || p.value }}</button>
              </div>
            </div>
          </section>

          <section v-else class="build">
            <div class="build__head">
              <div>
                <h2 class="build__title">{{ t('build.summaryTitle') }}</h2>
                <span class="build__meta">{{ t('builds.partsCount', { count: itemsInPreview }) }}</span>
              </div>
              <div class="row" style="gap:8px; flex-wrap:wrap">
                <span class="chip chip--active">المنصة: {{ platformLabel(buildPlatform) }}</span>
                <button type="button" class="btn btn--ghost btn--sm" @click="askChangePlatform">غيّر المنصة</button>
                <span v-if="previewLoading" class="text-xs muted">{{ t('common.loading') }}</span>
              </div>
            </div>
            <div class="build__head">
              <div>
                <h2 class="build__title">{{ t('build.summaryTitle') }}</h2>
                <span class="build__meta">{{ t('builds.partsCount', { count: itemsInPreview }) }}</span>
              </div>
              <span v-if="previewLoading" class="text-xs muted">{{ t('common.loading') }}</span>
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
                      <template v-if="itemFor(slot.key).sku"> · <span class="mono">{{ itemFor(slot.key).sku }}</span></template>
                    </span>
                    <div v-if="slot.qty_editable" class="build-row__qty">
                      <QtyStepper
                        :model-value="slotQuantity(slot.key)"
                        :min="1"
                        :max="Math.max(1, Number(itemFor(slot.key).stock_quantity || 1))"
                        size="sm"
                        @update:model-value="(v) => changeQty(slot.key, v)"
                      />
                    </div>
                    <span v-if="!itemFor(slot.key).in_stock" class="help help--error">{{ t('product.outOfStock') }}</span>
                  </span>
                  <span class="build-row__price">
                    <Price :value="itemFor(slot.key).line_total_egp" size="sm" />
                  </span>
                  <button type="button" class="build-row__remove" :aria-label="`${t('common.remove')} ${localized(itemFor(slot.key), 'name')}`" @click="remove(slot.key)">
                    <Icon name="close" :size="16" />
                  </button>
                </div>
                <button v-else type="button" class="build-row build-row--empty" @click="openPicker(slot)">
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

        <aside v-if="buildPlatform" class="build-side build-side--desktop">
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
                {{ t('build.saving', { amount: formatMoney(preview.saving_egp) }) }}
              </p>

              <button type="button" class="btn btn--primary btn--lg btn--block" :disabled="addDisabled || busy" @click="addToCart">
                <Icon name="cart" :size="18" />
                {{ busy === 'cart' ? t('build.adding') : t('build.addToCart') }}
              </button>
              <div class="row">
                <button type="button" class="btn btn--outline btn--sm" :disabled="!hasItems || busy" @click="saveBuild">
                  <Icon name="box" :size="18" />
                  {{ busy === 'save' ? t('build.saving') : t('build.save') }}
                </button>
                <button type="button" class="btn btn--ghost btn--sm" :disabled="!hasItems || busy" @click="quoteOpen = true">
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

const route = useRoute()
const router = useRouter()

const busy = ref('')
const picker = reactive({ open: false, slot: '', label: '', current: null })
const quoteOpen = ref(false)
const quote = reactive({ name: '', phone: '', notes: '' })
const quoteErrors = reactive({ customer_phone: '', general: '' })
const toastOverlay = ref('')

const slots = computed(() => buildConfig.value.slots || [])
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
const SLOT_ICONS = {
  cpu: 'cpu', motherboard: 'grid', ram: 'layers', gpu: 'monitor', storage: 'hdd',
  psu: 'zap', case: 'box', cooler: 'fan', fans: 'fan', monitor: 'monitor', accessories: 'mouse',
}
function slotIcon(key) {
  return SLOT_ICONS[key] || 'box'
}

function platformLabel(value) {
  const p = (buildConfig.value.platforms || []).find((x) => x.value === value)
  return p ? (p.label_ar || p.label_en || p.value) : (value || '')
}

function nextPlatformValue() {
  const list = (buildConfig.value.platforms || []).map((p) => p.value).filter(Boolean)
  if (!list.length) return buildPlatform.value
  const idx = list.indexOf(buildPlatform.value)
  if (idx === -1) return list[0]
  return list[(idx + 1) % list.length]
}

function choosePlatform(value) {
  setPlatform(value, { force: true })
}

async function askChangePlatform() {
  const list = (buildConfig.value.platforms || [])
  if (list.length <= 1) return
  const next = nextPlatformValue()
  const hasLocked = !!(selection.value.cpu || selection.value.motherboard)
  const nextName = platformLabel(next)
  const msg = hasLocked
    ? `لو غيّرت المنصة لـ ${nextName}، المعالج والمذربورد هيتشالوا. تحب تكمل؟`
    : `عايز تغيّر المنصة لـ ${nextName}؟` + (list.length > 2 ? ' (لو عايز منصة تانية اضغط "غيّر المنصة" تاني للتنقل.)' : '')
  const ok = await confirmDialog({
    title: 'تغيير المنصة',
    message: msg,
    confirmLabel: 'غيّر المنصة',
    cancelLabel: t('common.cancel'),
    danger: hasLocked,
  })
  if (!ok) return
  setPlatform(next, { force: true })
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
})

watch(quoteOpen, (open) => {
  if (open) {
    quoteErrors.customer_phone = ''
    quoteErrors.general = ''
  }
})
</script>
