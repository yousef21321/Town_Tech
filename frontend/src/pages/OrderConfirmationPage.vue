<template>
  <div class="container section">
    <div v-if="loading" class="stack" aria-hidden="true">
      <div class="skeleton" style="block-size: 140px; border-radius: var(--r-lg)"></div>
      <div class="skeleton" style="block-size: 420px; border-radius: var(--r-lg)"></div>
    </div>

    <EmptyState v-else-if="!order" icon="receipt" :title="t('order.notFoundTitle')" :text="notFoundText">
      <RouterLink v-if="!isLoggedIn" class="btn btn--primary" :to="{ path: '/login', query: { redirect: route.fullPath } }">{{ t('nav.login') }}</RouterLink>
      <RouterLink class="btn btn--outline" to="/">{{ t('static.backHome') }}</RouterLink>
    </EmptyState>

    <template v-else>
      <div class="card mb-4 no-print">
        <div class="card__body row row--between">
          <div class="row row--top">
            <span class="compat__icon text-ok"><Icon name="check" :size="24" /></span>
            <div>
              <h1 class="h2 mb-0">{{ t('order.thankYou') }}</h1>
              <p class="muted mb-0 mt-4">{{ t('order.confirmedText') }}</p>
            </div>
          </div>
          <div class="row">
            <button
              type="button"
              class="btn btn--primary btn--sm"
              :disabled="sharingInvoice || !String(settings.whatsapp || '').trim()"
              :title="!String(settings.whatsapp || '').trim() ? t('order.whatsappNotSet') : ''"
              style="background:#25D366;border-color:#25D366;color:#fff"
              @click="sendInvoiceWhatsApp"
            >
              <Icon name="whatsapp" :size="18" />
              {{ sharingInvoice ? t('common.loading') : t('order.sendWhatsApp') }}
            </button>
            <button type="button" class="btn btn--outline btn--sm" :disabled="sharingInvoice" @click="downloadInvoiceImage">
              <Icon name="download" :size="18" />
              {{ sharingInvoice ? t('common.loading') : t('order.downloadInvoice') }}
            </button>
            <button type="button" class="btn btn--outline btn--sm" @click="printPage">
              <Icon name="receipt" :size="18" />
              {{ t('common.print') }}
            </button>
            <RouterLink class="btn btn--outline btn--sm" to="/products">{{ t('order.continueShopping') }}</RouterLink>
          </div>
        </div>
      </div>

      <div class="print-area stack stack--lg">
        <div class="card">
          <div class="card__head">
            <div class="row">
              <h2 class="h4 mb-0">{{ t('order.number') }}</h2>
              <span class="mono">{{ order.order_number }}</span>
              <button type="button" class="icon-btn icon-btn--sm no-print" :aria-label="t('common.copy')" :title="t('common.copy')" @click="copyNumber">
                <Icon :name="copied ? 'check' : 'copy'" :size="18" />
              </button>
            </div>
            <StatusBadge kind="order" :value="order.status" />
          </div>
          <div class="card__body">
            <div class="form-grid">
              <div>
                <div class="text-xs muted">{{ t('order.date') }}</div>
                <div class="text-sm">{{ formatDate(order.created_at, locale) }}</div>
              </div>
              <div>
                <div class="text-xs muted">{{ t('order.paymentMethod') }}</div>
                <div class="text-sm">{{ paymentLabel }}</div>
              </div>
              <div>
                <div class="text-xs muted">{{ t('order.paymentStatus') }}</div>
                <StatusBadge kind="payment" :value="order.payment_status" />
              </div>
              <div>
                <div class="text-xs muted">{{ t('order.status') }}</div>
                <StatusBadge kind="order" :value="order.status" />
              </div>
            </div>
            <div v-if="order.cancelled_reason" class="alert alert--error mt-4" role="status">
              <Icon name="warning" :size="18" />
              <span>{{ t('order.cancelReason') }}: {{ order.cancelled_reason }}</span>
            </div>
          </div>
        </div>

        <div class="form-grid">
          <div class="card">
            <div class="card__head"><h2 class="h4 mb-0">{{ t('order.customerInfo') }}</h2></div>
            <div class="card__body stack stack--xs">
              <div class="row"><Icon name="user" :size="18" /><span>{{ order.customer_name }}</span></div>
              <div class="row"><Icon name="phone" :size="18" /><span class="num" dir="ltr">{{ order.phone }}</span></div>
              <div v-if="order.email" class="row"><Icon name="mail" :size="18" /><span dir="ltr">{{ order.email }}</span></div>
            </div>
          </div>
          <div class="card">
            <div class="card__head"><h2 class="h4 mb-0">{{ t('order.shippingAddress') }}</h2></div>
            <div class="card__body stack stack--xs">
              <div class="row row--top"><Icon name="map-pin" :size="18" /><span>{{ order.address }}</span></div>
              <div class="row"><Icon name="truck" :size="18" /><span>{{ order.governorate }}</span></div>
              <p v-if="order.notes" class="text-sm muted mb-0 mt-4">{{ t('common.notes') }}: {{ order.notes }}</p>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card__head">
            <h2 class="h4 mb-0">{{ t('order.items') }}</h2>
            <span class="text-xs muted">{{ t('cart.itemCount', { count: order.items_count || order.items?.length || 0 }) }}</span>
          </div>
          <div class="card__body stack">
            <div v-for="item in order.items" :key="item.id" class="stack stack--xs">
              <div class="row row--between row--top">
                <div>
                  <div class="order-item-name">
                    {{ item.name }}
                    <span v-if="item.item_type === 'build'" class="badge badge--accent">{{ t('common.build') }}</span>
                  </div>
                  <div class="text-xs muted">
                    {{ t('common.quantity') }} {{ item.quantity }} × <span class="num">{{ formatMoney(item.unit_price_egp) }}</span> {{ t('common.currency') }}
                  </div>
                </div>
                <Price :value="item.line_total_egp" size="sm" />
              </div>
              <details v-if="item.parts && item.parts.length" class="cart-parts">
                <summary>{{ t('order.parts') }} ({{ item.parts.length }})</summary>
                <div v-for="(part, idx) in item.parts" :key="idx" class="cart-parts__row">
                  <span>{{ part.name }} <span v-if="part.quantity > 1" class="muted">× {{ part.quantity }}</span></span>
                  <span class="num">{{ formatMoney(part.line_total_egp ?? part.unit_price_egp) }} {{ t('common.currency') }}</span>
                </div>
              </details>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card__body stack">
            <h2 class="h4 mb-0">{{ t('order.summary') }}</h2>
            <div class="summary__row">
              <span>{{ t('common.subtotal') }}</span>
              <span class="summary__value"><Price :value="order.subtotal_egp" /></span>
            </div>
            <div class="summary__row">
              <span>{{ t('common.shipping') }}</span>
              <span v-if="order.shipping_pending" class="text-xs muted">{{ t('order.shippingPending') }}</span>
              <span v-else-if="Number(order.shipping_egp) === 0" class="summary__value text-ok">{{ t('order.free') }}</span>
              <span v-else class="summary__value"><Price :value="order.shipping_egp" /></span>
            </div>
            <div class="summary__row summary__row--total">
              <span>{{ t('common.total') }}</span>
              <span class="summary__value"><Price :value="order.total_egp" size="lg" /></span>
            </div>
            <p class="help mb-0">{{ t('order.trackText') }}</p>
          </div>
        </div>
      </div>

      <div class="row mt-6 no-print">
        <button
          type="button"
          class="btn btn--primary"
          :disabled="sharingInvoice || !String(settings.whatsapp || '').trim()"
          :title="!String(settings.whatsapp || '').trim() ? t('order.whatsappNotSet') : ''"
          style="background:#25D366;border-color:#25D366;color:#fff"
          @click="sendInvoiceWhatsApp"
        >
          <Icon name="whatsapp" :size="18" />
          {{ sharingInvoice ? t('common.loading') : t('order.sendWhatsApp') }}
        </button>
        <RouterLink class="btn btn--outline" to="/products">{{ t('order.continueShopping') }}</RouterLink>
        <RouterLink v-if="isLoggedIn" class="btn btn--primary" to="/account/orders">{{ t('nav.orders') }}</RouterLink>
        <RouterLink v-else class="btn btn--primary" to="/">{{ t('static.backHome') }}</RouterLink>
      </div>

      <!-- Hidden professional invoice template for image export -->
      <div style="position:fixed;left:-99999px;top:0;pointer-events:none;z-index:-1;" aria-hidden="true">
        <div ref="invoiceRef" dir="rtl" style="width:860px;background:#ffffff;color:#1a1a1a;font-family:Tahoma,Arial,'Segoe UI',sans-serif;padding:0;overflow:hidden;border:1px solid #eee;">
          <!-- Header -->
          <div style="background:linear-gradient(135deg,#1f2430 0%,#2b3140 100%);color:#fff;padding:28px 32px;display:flex;align-items:center;justify-content:space-between;gap:20px;">
            <div style="display:flex;align-items:center;gap:16px;">
              <div style="width:72px;height:72px;background:#fff;border-radius:14px;display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
                <img v-if="settings.logo_url" :src="absUrl(settings.logo_url)" alt="logo" style="max-width:64px;max-height:64px;object-fit:contain;display:block;" @error="($event.target.style.display='none')" />
                <span v-else style="color:#E88900;font-weight:800;font-size:20px;">TT</span>
              </div>
              <div>
                <div style="font-size:28px;font-weight:800;line-height:1.2;">{{ settings.store_name || 'تاون تك' }}</div>
                <div style="font-size:13px;opacity:.85;margin-top:4px;">{{ settings.store_name_en || 'Town Tech' }}</div>
                <div style="font-size:12px;opacity:.75;margin-top:6px;">{{ settings.phone || '' }} <span v-if="settings.whatsapp"> | واتساب: {{ settings.whatsapp }}</span></div>
              </div>
            </div>
            <div style="text-align:left;">
              <div style="font-size:26px;font-weight:800;color:#F3A33A;">{{ t('order.invoiceTitle') }}</div>
              <div style="font-size:14px;margin-top:8px;background:rgba(255,255,255,.12);padding:8px 14px;border-radius:10px;display:inline-block;">
                <span style="opacity:.8;">رقم الطلب: </span>
                <strong style="letter-spacing:.5px;">{{ order.order_number }}</strong>
              </div>
              <div style="font-size:12px;opacity:.8;margin-top:10px;">{{ formatDate(order.created_at, locale) }}</div>
            </div>
          </div>

          <div style="height:5px;background:linear-gradient(90deg,#E88900,#F3A33A,#E88900);"></div>

          <!-- Info -->
          <div style="padding:24px 32px;display:flex;gap:20px;">
            <div style="flex:1;background:#faf8f5;border:1px solid #f0e6d8;border-radius:14px;padding:16px 18px;">
              <div style="font-size:13px;font-weight:800;color:#E88900;margin-bottom:10px;">بيانات العميل</div>
              <div style="font-size:14px;margin-bottom:6px;"><strong>الاسم:</strong> {{ order.customer_name }}</div>
              <div style="font-size:14px;margin-bottom:6px;"><strong>الهاتف:</strong> <span dir="ltr" style="display:inline-block;">{{ order.phone }}</span></div>
              <div v-if="order.email" style="font-size:14px;margin-bottom:6px;"><strong>البريد:</strong> <span dir="ltr" style="display:inline-block;">{{ order.email }}</span></div>
              <div style="font-size:14px;"><strong>المحافظة:</strong> {{ order.governorate }}</div>
            </div>
            <div style="flex:1;background:#faf8f5;border:1px solid #f0e6d8;border-radius:14px;padding:16px 18px;">
              <div style="font-size:13px;font-weight:800;color:#E88900;margin-bottom:10px;">تفاصيل الشحن والدفع</div>
              <div style="font-size:14px;margin-bottom:6px;"><strong>العنوان:</strong> {{ order.address }}</div>
              <div style="font-size:14px;margin-bottom:6px;"><strong>طريقة الدفع:</strong> {{ paymentLabel }}</div>
              <div style="font-size:14px;margin-bottom:6px;"><strong>حالة الدفع:</strong> {{ order.payment_status }}</div>
              <div style="font-size:14px;"><strong>حالة الطلب:</strong> {{ order.status }}</div>
            </div>
          </div>

          <!-- Items -->
          <div style="padding:0 32px 20px;">
            <div style="font-size:15px;font-weight:800;margin-bottom:12px;color:#1f2430;">المنتجات</div>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
              <thead>
                <tr style="background:#1f2430;color:#fff;">
                  <th style="padding:12px 10px;text-align:right;border-radius:0 10px 10px 0;">المنتج</th>
                  <th style="padding:12px 10px;text-align:center;">الكمية</th>
                  <th style="padding:12px 10px;text-align:center;">سعر الوحدة</th>
                  <th style="padding:12px 10px;text-align:left;border-radius:10px 0 0 10px;">الإجمالي</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(item, idx) in (order.items || [])" :key="item.id" :style="{ background: idx % 2 === 0 ? '#ffffff' : '#fcfaf7', borderBottom: '1px solid #eee' }">
                  <td style="padding:12px 10px;">
                    <div style="display:flex;align-items:center;gap:12px;">
                      <div style="width:54px;height:54px;border-radius:10px;background:#f3f3f3;border:1px solid #eee;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
                        <img v-if="item.image || item.image_thumb" :src="absUrl(item.image_thumb || item.image)" alt="" style="width:54px;height:54px;object-fit:cover;display:block;" @error="($event.target.style.display='none')" />
                        <span v-else style="font-size:10px;color:#999;">صورة</span>
                      </div>
                      <div>
                        <div style="font-weight:700;color:#1f2430;line-height:1.4;">{{ item.name }}</div>
                        <div v-if="item.item_type === 'build'" style="font-size:11px;color:#E88900;margin-top:3px;">تجميعة</div>
                      </div>
                    </div>
                  </td>
                  <td style="padding:12px 10px;text-align:center;font-weight:700;">{{ item.quantity }}</td>
                  <td style="padding:12px 10px;text-align:center;white-space:nowrap;">{{ formatMoney(item.unit_price_egp) }} ج.م</td>
                  <td style="padding:12px 10px;text-align:left;font-weight:800;white-space:nowrap;color:#1f2430;">{{ formatMoney(item.line_total_egp) }} ج.م</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Totals -->
          <div style="padding:0 32px 28px;display:flex;justify-content:flex-end;">
            <div style="width:320px;background:#faf8f5;border:1px solid #f0e6d8;border-radius:14px;padding:16px 18px;">
              <div style="display:flex;justify-content:space-between;margin-bottom:10px;font-size:14px;">
                <span style="color:#666;">المجموع الفرعي</span>
                <strong>{{ formatMoney(order.subtotal_egp) }} ج.م</strong>
              </div>
              <div style="display:flex;justify-content:space-between;margin-bottom:12px;font-size:14px;">
                <span style="color:#666;">الشحن</span>
                <strong v-if="order.shipping_pending">يُحدد لاحقًا</strong>
                <strong v-else-if="Number(order.shipping_egp) === 0" style="color:#1a8a4c;">مجاني</strong>
                <strong v-else>{{ formatMoney(order.shipping_egp) }} ج.م</strong>
              </div>
              <div style="height:1px;background:#e8dccb;margin:8px 0 12px;"></div>
              <div style="display:flex;justify-content:space-between;align-items:center;font-size:16px;">
                <span style="font-weight:800;color:#1f2430;">الإجمالي</span>
                <span style="font-weight:900;font-size:22px;color:#E88900;">{{ formatMoney(order.total_egp) }} ج.م</span>
              </div>
            </div>
          </div>

          <!-- Footer -->
          <div style="padding:18px 32px;background:#f7f7f7;border-top:1px solid #eee;display:flex;justify-content:space-between;align-items:center;gap:16px;">
            <div style="font-size:12px;color:#666;line-height:1.7;">
              <div style="font-weight:700;color:#333;margin-bottom:2px;">شكراً لثقتك في {{ settings.store_name || 'تاون تك' }} 💙</div>
              <div>للاستفسار: {{ settings.phone || settings.whatsapp || '-' }}</div>
            </div>
            <div style="text-align:left;font-size:11px;color:#888;">
              <div>{{ settings.address || '' }}</div>
              <div style="margin-top:4px;">{{ windowOrigin }}/order-confirmation/{{ order.order_number }}</div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, nextTick } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/api'
import { locale, t } from '@/i18n'
import { formatDate, formatMoney } from '@/utils/format'
import { toPng } from 'html-to-image'
import { isLoggedIn, initAuth } from '@/stores/auth'
import { settings, loadSettings, whatsappUrl } from '@/stores/settings'
import { assetUrl } from '@/utils/assetUrl'
import { toastOk, toastError } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Icon from '@/components/Icon.vue'
import EmptyState from '@/components/EmptyState.vue'

const route = useRoute()
const loading = ref(true)
const windowOrigin = window.location.origin
const order = ref(null)
const copied = ref(false)
const notFoundText = ref(t('order.notFoundText'))
const invoiceRef = ref(null)
const sharingInvoice = ref(false)

const paymentLabel = computed(() => {
  if (order.value?.payment_method === 'paymob') return t('checkout.paymob')
  return t('checkout.cod')
})

function absUrl(path) {
  const u = assetUrl(path)
  if (!u) return ''
  if (/^https?:\/\//i.test(u)) return u
  return new URL(u, window.location.origin).href
}

const whatsappHref = computed(() => {
  const raw = String(settings.whatsapp || '').replace(/[^\d]/g, '')
  if (!raw || !order.value) return ''
  const o = order.value
  const store = settings.store_name || 'تاون تك'
  const lines = []
  lines.push(`🧾 *فاتورة طلب جديدة - ${store}*`)
  lines.push('━━━━━━━━━━━━━━━━')
  lines.push(`🔢 *رقم الطلب:* ${o.order_number}`)
  lines.push(`📅 *التاريخ:* ${formatDate(o.created_at, locale.value)}`)
  lines.push(`📦 *حالة الطلب:* ${o.status || '-'}`)
  lines.push(`💳 *طريقة الدفع:* ${paymentLabel.value}`)
  lines.push('')
  lines.push('👤 *بيانات العميل*')
  lines.push(`• الاسم: ${o.customer_name || '-'}`)
  lines.push(`• الهاتف: ${o.phone || '-'}`)
  if (o.email) lines.push(`• البريد: ${o.email}`)
  lines.push(`• المحافظة: ${o.governorate || '-'}`)
  lines.push(`• العنوان: ${o.address || '-'}`)
  if (o.notes) lines.push(`• ملاحظات: ${o.notes}`)
  lines.push('')
  lines.push('🛒 *تفاصيل المنتجات*')
  const items = Array.isArray(o.items) ? o.items : []
  items.forEach((item, idx) => {
    const name = item.name || 'منتج'
    const qty = Number(item.quantity || 1)
    const unit = formatMoney(item.unit_price_egp)
    const line = formatMoney(item.line_total_egp)
    lines.push(`${idx + 1}) ${name}`)
    lines.push(`   • الكمية: ${qty} × ${unit} ج.م`)
    lines.push(`   • الإجمالي: ${line} ج.م`)
    const img = absUrl(item.image || item.image_thumb)
    if (img) lines.push(`   • صورة المنتج: ${img}`)
    if (Array.isArray(item.parts) && item.parts.length) {
      lines.push(`   • مكونات التجميعة:`)
      item.parts.forEach((part) => {
        const pName = part.name || 'مكون'
        const pQty = Number(part.quantity || 1)
        const pTotal = formatMoney(part.line_total_egp ?? part.unit_price_egp)
        lines.push(`     - ${pName}${pQty > 1 ? ` (×${pQty})` : ''}: ${pTotal} ج.م`)
      })
    }
  })
  lines.push('')
  lines.push('━━━━━━━━━━━━━━━━')
  lines.push(`💰 *المجموع الفرعي:* ${formatMoney(o.subtotal_egp)} ج.م`)
  if (o.shipping_pending) {
    lines.push(`🚚 *الشحن:* يتم تأكيده`)
  } else {
    const ship = Number(o.shipping_egp || 0)
    lines.push(`🚚 *الشحن:* ${ship === 0 ? 'مجاني' : `${formatMoney(o.shipping_egp)} ج.م`}`)
  }
  lines.push(`✅ *الإجمالي:* ${formatMoney(o.total_egp)} ج.م`)
  lines.push('')
  lines.push(`🔗 رابط الطلب: ${window.location.origin}/order-confirmation/${encodeURIComponent(o.order_number)}`)
  lines.push('')
  lines.push(`شكراً لتسوقك من ${store} 💙`)
  lines.push('سيتم التواصل معك قريباً لتأكيد الطلب.')
  const text = lines.join('\n')
  return `https://wa.me/${raw}?text=${encodeURIComponent(text)}`
})

function storedToken(orderNumber) {
  try {
    const map = JSON.parse(localStorage.getItem('tt_order_tokens') || '{}')
    return map[orderNumber] || null
  } catch (e) {
    return null
  }
}

async function load() {
  loading.value = true
  order.value = null
  const number = String(route.params.orderNumber || '')
  const token = route.query.token || storedToken(number)
  try {
    if (token) {
      const { data } = await api.get(`/api/orders/guest/${encodeURIComponent(number)}`, {
        headers: { 'X-Order-Token': String(token) },
      })
      order.value = data
    } else {
      await initAuth()
      if (isLoggedIn.value) {
        const { data: list } = await api.get('/api/account/orders')
        const found = (Array.isArray(list) ? list : []).find((o) => o.order_number === number)
        if (found) {
          const { data } = await api.get(`/api/account/orders/${found.id}`)
          order.value = data
        }
      }
    }
  } catch (e) {
    notFoundText.value = t('order.notFoundText')
  } finally {
    loading.value = false
  }
}

async function copyNumber() {
  try {
    await navigator.clipboard.writeText(order.value.order_number)
    copied.value = true
    toastOk(t('common.copied'))
    setTimeout(() => { copied.value = false }, 1500)
  } catch (e) { /* ignore */ }
}

async function generateInvoiceImage() {
  if (!invoiceRef.value) return null
  await nextTick()
  // ensure fonts/images settle
  await new Promise((r) => setTimeout(r, 150))
  const dataUrl = await toPng(invoiceRef.value, {
    cacheBust: true,
    pixelRatio: 2,
    backgroundColor: '#ffffff',
  })
  return dataUrl
}

function dataUrlToFile(dataUrl, filename) {
  const arr = dataUrl.split(',')
  const mime = (arr[0].match(/:(.*?);/) || [])[1] || 'image/png'
  const bstr = atob(arr[1])
  let n = bstr.length
  const u8arr = new Uint8Array(n)
  while (n--) u8arr[n] = bstr.charCodeAt(n)
  return new File([u8arr], filename, { type: mime })
}

async function downloadInvoiceImage() {
  if (sharingInvoice.value || !order.value) return
  sharingInvoice.value = true
  try {
    const dataUrl = await generateInvoiceImage()
    if (!dataUrl) throw new Error('no image')
    const filename = `invoice-${order.value.order_number}.png`
    const file = dataUrlToFile(dataUrl, filename)

    // Prefer native share (lets user send image directly to WhatsApp on mobile)
    if (navigator.canShare && navigator.canShare({ files: [file] })) {
      try {
        await navigator.share({
          files: [file],
          title: `فاتورة ${order.value.order_number}`,
          text: `فاتورة طلب ${order.value.order_number} - ${settings.store_name || 'تاون تك'}`,
        })
        return
      } catch (e) {
        if (e && e.name === 'AbortError') return
      }
    }

    const a = document.createElement('a')
    a.href = dataUrl
    a.download = filename
    document.body.appendChild(a)
    a.click()
    a.remove()
    toastOk(t('order.downloadInvoice'))
  } catch (e) {
    toastError(t('errors.generic'))
  } finally {
    sharingInvoice.value = false
  }
}

async function sendInvoiceWhatsApp() {
  if (sharingInvoice.value || !order.value) return
  const raw = String(settings.whatsapp || '').replace(/[^\d]/g, '')
  if (!raw) {
    toastError(t('order.whatsappNotSet'))
    return
  }
  sharingInvoice.value = true
  try {
    const dataUrl = await generateInvoiceImage()
    if (!dataUrl) throw new Error('no image')
    const filename = `invoice-${order.value.order_number}.png`
    const file = dataUrlToFile(dataUrl, filename)
    const caption = `فاتورة طلب ${order.value.order_number} - ${settings.store_name || 'تاون تك'}`

    // Best case: native share sheet with image file (user can pick WhatsApp) -> sends as image
    if (navigator.canShare && navigator.canShare({ files: [file] })) {
      try {
        await navigator.share({
          files: [file],
          title: `فاتورة ${order.value.order_number}`,
          text: caption,
        })
        return
      } catch (e) {
        if (e && e.name === 'AbortError') return
        // fall through to fallback
      }
    }

    // Fallback (desktop): download the invoice image, then open WhatsApp chat with text
    const a = document.createElement('a')
    a.href = dataUrl
    a.download = filename
    document.body.appendChild(a)
    a.click()
    a.remove()

    const text = `${caption}\n\nتم تنزيل صورة الفاتورة، برجاء إرفاقها في المحادثة.`
    window.open(`https://wa.me/${raw}?text=${encodeURIComponent(text)}`, '_blank', 'noopener')
    toastOk(t('order.downloadInvoice'))
  } catch (e) {
    toastError(t('errors.generic'))
  } finally {
    sharingInvoice.value = false
  }
}

function printPage() {
  window.print()
}

onMounted(() => {
  loadSettings().catch(() => {})
  load()
})
</script>
