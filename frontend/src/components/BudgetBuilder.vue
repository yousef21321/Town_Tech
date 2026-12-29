<template>
  <div class="budget-builder stack stack--lg">
    <section class="card">
      <div class="card__body stack">
        <h2 class="h3 mb-0">{{ t('build.budgetHeading') }}</h2>
        <div class="field">
          <label class="label" for="budget-value">{{ t('build.budgetAmount') }} · <span class="num">{{ formatMoney(budget) }}</span> {{ t('common.currency') }}</label>
          <input id="budget-value" v-model.number="budget" class="input" type="range" min="10000" max="300000" step="1000" />
        </div>
        <div class="row">
          <button v-for="amount in chips" :key="amount" class="chip" :class="{ 'chip--active': Number(budget) === amount }" type="button" @click="budget = amount">{{ formatMoney(amount) }}</button>
        </div>
        <div class="form-grid">
          <div class="field">
            <label class="label" for="budget-use-case">{{ t('build.useCaseLabel') }}</label>
            <select id="budget-use-case" v-model="useCase" class="select">
              <option value="gaming">{{ t('useCase.gaming') }}</option>
              <option value="office">{{ t('useCase.office') }}</option>
              <option value="design">{{ t('useCase.design') }}</option>
              <option value="streaming">{{ t('useCase.streaming') }}</option>
            </select>
          </div>
          <div class="field">
            <label class="label" for="budget-platform">{{ t('build.platformLabel') }}</label>
            <select id="budget-platform" v-model="platform" class="select">
              <option value="all">{{ t('build.anyPlatform') }}</option>
              <option v-for="p in platforms" :key="p.value" :value="p.value">{{ platformName(p) }}</option>
            </select>
          </div>
          <div class="field">
            <label class="label" for="budget-monitor">{{ t('build.monitorTier') }}</label>
            <select id="budget-monitor" v-model="monitorTier" class="select">
              <option value="none">{{ t('build.noMonitor') }}</option>
              <option value="1080p">1080p</option>
              <option value="1440p">1440p</option>
            </select>
          </div>
        </div>
        <div class="row">
          <button class="btn btn--primary" type="button" :disabled="loading" @click="recommend">
            <Icon name="wrench" :size="18" />{{ loading ? t('common.loading') : t('build.getRecommendation') }}
          </button>
          <button v-if="result" class="btn btn--outline" type="button" :disabled="loading" @click="regenerate">{{ t('build.suggestAnother') }}</button>
        </div>
        <div v-if="error" class="alert alert--error" role="alert">{{ error }} <button type="button" class="link" @click="recommend">{{ t('common.retry') }}</button></div>
      </div>
    </section>

    <template v-if="result">
      <div v-if="!result.possible" class="alert alert--info" role="status">{{ t('build.budgetShortfall', { amount: formatMoney(result.gap_egp) }) }}</div>
      <div class="build-layout">
        <section class="build">
          <div class="build__head"><div><h2 class="build__title">{{ t('build.recommendationTitle') }}</h2><span class="build__meta">{{ t('build.suggestedBadge') }}</span></div></div>
          <div class="build__rows">
            <div v-for="(item, index) in result.items" :key="item.slot" class="build-row" style="--build-cols: 24px 44px minmax(0, 1fr) auto auto">
              <span class="build-row__idx">{{ String(index + 1).padStart(2, '0') }}</span>
              <span class="build-row__thumb"><img v-if="assetUrl(item.image_thumb || item.image)" :src="assetUrl(item.image_thumb || item.image)" alt="" width="44" height="44" /><Icon v-else name="box" :size="20" /></span>
              <span class="build-row__info"><RouterLink class="build-row__name" :to="`/product/${item.slug}`">{{ localized(item, 'name') }}</RouterLink><span class="build-row__spec">{{ localized(item, 'slot_label') }}</span><span class="text-xs muted">{{ t(`build.reason.${item.reason_key}`) }}</span></span>
              <span class="build-row__price"><Price :value="item.line_total_egp" size="sm" /></span>
              <button type="button" class="btn btn--outline btn--sm" @click="openPicker(item)">{{ t('build.changePart') }}</button>
            </div>
          </div>
          <div class="build__total"><div><div class="build__total-label">{{ t('build.total') }}</div><div class="build__total-note">{{ t('build.assemblyFee') }}: {{ formatMoney(result.assembly_fee_egp) }} {{ t('common.currency') }}</div></div><Price :value="result.total_egp" size="lg" /></div>
        </section>
        <aside class="card summary"><div class="card__body stack"><h2 class="h4 mb-0">{{ t('build.budgetSplit') }}</h2>
          <div class="budget-split" role="img" :aria-label="t('build.budgetSplit')"><span class="budget-split__gpu" :style="{ width: splitWidth('gpu') }"></span><span class="budget-split__cpu" :style="{ width: splitWidth('cpu') }"></span><span class="budget-split__board" :style="{ width: splitWidth('board_ram') }"></span><span class="budget-split__rest" :style="{ width: splitWidth('rest') }"></span></div>
          <div v-for="entry in splitEntries" :key="entry.key" class="summary__row"><span>{{ t(`build.split.${entry.key}`) }}</span><Price :value="result.split_egp[entry.key]" size="sm" /></div>
          <div class="summary__row"><span>{{ t('build.assemblyFee') }}</span><Price :value="result.assembly_fee_egp" size="sm" /></div>
          <div class="summary__row summary__row--total"><span>{{ t('build.total') }}</span><Price :value="result.total_egp" size="lg" /></div>
          <button type="button" class="btn btn--primary btn--block" :disabled="adding || !result.can_add_to_cart" @click="addToCart">{{ adding ? t('product.adding') : t('build.addSuggestedToCart') }}</button>
          <button type="button" class="btn btn--outline btn--block" :disabled="quoteBusy || !result.can_add_to_cart" @click="quoteOpen = true">{{ t('build.requestQuote') }}</button>
        </div></aside>
      </div>
    </template>

    <PickerDrawer :open="picker.open" :slot="picker.slot" :slot-label="picker.label" :selection="selection" :current="picker.current" :current-price="picker.price" :platform="result?.platform || ''" @close="picker.open = false" @choose="choosePart" />
    <AppModal :open="quoteOpen" :title="t('build.requestQuote')" @close="quoteOpen = false">
      <div class="form-grid"><div class="field"><label class="label" for="recommend-name">{{ t('checkout.name') }}</label><input id="recommend-name" v-model.trim="quote.name" class="input" autocomplete="name" /></div><div class="field"><label class="label" for="recommend-phone">{{ t('checkout.phone') }}</label><input id="recommend-phone" v-model.trim="quote.phone" class="input" type="tel" inputmode="tel" dir="ltr" /></div><div class="field field--full"><label class="label" for="recommend-notes">{{ t('build.quoteNotes') }}</label><textarea id="recommend-notes" v-model.trim="quote.notes" class="textarea" rows="3"></textarea></div></div>
      <div v-if="quoteError" class="alert alert--error" role="alert">{{ quoteError }}</div>
      <template #foot><button type="button" class="btn btn--ghost" @click="quoteOpen = false">{{ t('common.cancel') }}</button><button type="button" class="btn btn--primary" :disabled="quoteBusy" @click="submitQuote">{{ quoteBusy ? t('common.saving') : t('build.quoteSubmit') }}</button></template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api, { apiError } from '@/api'
import { localized, t } from '@/i18n'
import { buildConfig, loadBuildConfig } from '@/stores/build'
import { setCart, removeCartItem } from '@/stores/cart'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import { formatMoney } from '@/utils/format'
import { assetUrl } from '@/utils/assetUrl'
import Price from './Price.vue'
import Icon from './Icon.vue'
import PickerDrawer from './PickerDrawer.vue'
import AppModal from './AppModal.vue'

const chips = [20000, 30000, 45000, 60000, 80000]
const splitEntries = [{ key: 'gpu' }, { key: 'cpu' }, { key: 'board_ram' }, { key: 'rest' }]
const budget = ref(30000)
const useCase = ref('gaming')
const platform = ref('all')
const monitorTier = ref('none')
const seed = ref(0)
const loading = ref(false)
const adding = ref(false)
const quoteBusy = ref(false)
const quoteOpen = ref(false)
const quoteError = ref('')
const error = ref('')
const result = ref(null)
const picker = reactive({ open: false, slot: '', label: '', current: null, price: null })
const quote = reactive({ name: '', phone: '', notes: '' })
const platforms = computed(() => buildConfig.value.platforms || [])
const selection = computed(() => Object.fromEntries((result.value?.items || []).map((item) => [item.slot, { product_id: item.product_id, quantity: item.quantity || 1 }])))

function platformName(item) { return localized(item, 'label') || item.value }
function splitWidth(key) {
  const total = Number(result.value?.parts_subtotal_egp || 0)
  return total ? `${Math.max(0, Number(result.value.split_egp?.[key] || 0) / total * 100)}%` : '0%'
}
async function recommend() {
  loading.value = true; error.value = ''
  try {
    const { data } = await api.post('/api/build/recommend', { budget_egp: budget.value, use_case: useCase.value, platform: platform.value, monitor_tier: monitorTier.value, seed: seed.value })
    result.value = data
    if (!data.items?.length) error.value = t('build.noRecommendation')
  } catch (e) { error.value = apiError(e, t('errors.generic')) }
  finally { loading.value = false }
}
function regenerate() { seed.value += 1; recommend() }
function openPicker(item) { picker.slot = item.slot; picker.label = localized(item, 'slot_label'); picker.current = Number(item.product_id); picker.price = item.build_price_egp; picker.open = true }
async function choosePart(product) {
  const candidate = result.value.items.map((item) => item.slot === picker.slot ? { ...item, product_id: product.id } : item)
  const items = Object.fromEntries(candidate.map((item) => [item.slot, { product_id: item.product_id, quantity: item.quantity || 1 }]))
  try {
    const { data } = await api.post('/api/build/preview', { items, platform: result.value.platform })
    if (!data.can_add_to_cart) throw new Error(t('build.invalidConfiguration'))
    const previousItems = Object.fromEntries(result.value.items.map((item) => [item.slot, item]))
    result.value = { ...result.value, ...data, items: data.items.map((item) => ({ ...item, reason_key: previousItems[item.slot]?.reason_key || 'balancedPart' })), split_egp: splitFromItems(data.items) }
    picker.open = false
  } catch (e) { toastError(apiError(e, t('build.invalidConfiguration'))) }
}
function splitFromItems(items) {
  const amount = (slots) => items.filter((item) => slots.includes(item.slot)).reduce((sum, item) => sum + Number(item.line_total_egp || 0), 0)
  const gpu = amount(['gpu']), cpu = amount(['cpu']), board_ram = amount(['motherboard', 'ram'])
  const total = amount(items.map((item) => item.slot))
  return { gpu: gpu.toFixed(2), cpu: cpu.toFixed(2), board_ram: board_ram.toFixed(2), rest: Math.max(0, total - gpu - cpu - board_ram).toFixed(2) }
}
async function addToCart() {
  if (!result.value?.can_add_to_cart || adding.value) return
  adding.value = true
  try {
    const before = result.value.total_egp
    const { data } = await api.post('/api/build/cart', { action: 'cart', suggested: true, build_name: t('build.suggestedCartName'), platform: result.value.platform, items: selection.value })
    if (data.cart) setCart(data.cart)
    if (Number(before) !== Number(data.total_egp)) {
      const ok = await confirmDialog({ title: t('checkout.priceChangedTitle'), message: t('checkout.priceChangedText'), confirmLabel: t('checkout.confirmNewPrice'), cancelLabel: t('common.cancel') })
      if (!ok) {
        if (data.cart_item_id) await removeCartItem(data.cart_item_id)
        return
      }
    }
    toastOk(t('build.addedSuggested'))
  } catch (e) { toastError(apiError(e, t('errors.generic'))) }
  finally { adding.value = false }
}
async function submitQuote() {
  quoteBusy.value = true; quoteError.value = ''
  try {
    await api.post('/api/build/quote', { action: 'quote', suggested: true, build_name: t('build.suggestedCartName'), platform: result.value.platform, items: selection.value, customer_name: quote.name || undefined, customer_phone: quote.phone, notes: quote.notes || undefined })
    quoteOpen.value = false; toastOk(t('build.quoteSent'))
  } catch (e) { quoteError.value = apiError(e, t('errors.generic')) }
  finally { quoteBusy.value = false }
}
onMounted(() => loadBuildConfig())
</script>
