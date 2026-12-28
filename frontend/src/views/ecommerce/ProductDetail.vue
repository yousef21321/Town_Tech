<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import api from '@/api'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { formatProductPrice } from '@/utils/price'
import { imageSrcSet, thumbImageUrl, imageUrl } from '@/utils/image'
import { flyToCart } from '@/utils/flyToCart'
import fbPixel from '@/utils/fbPixel'
import StarRating from '@/components/StarRating.vue'

const { locale } = useI18n()
const route = useRoute()
const router = useRouter()
const cart = useCartStore()
const auth = useAuthStore()
const toast = useToastStore()

const product = ref(null)
const loading = ref(true)
const error = ref('')
const selectedImage = ref(0)
const quantity = ref(1)
const adding = ref(false)
const isWishlisted = ref(false)

async function fetchWishlistState(productId) {
  if (!auth.isAuthenticated || !productId) return
  try {
    const { data } = await api.get('/api/wishlist')
    isWishlisted.value = data.some((w) => w.product_id === productId)
  } catch (_) {}
}

async function toggleWishlist() {
  if (!product.value) return
  if (!auth.isAuthenticated) {
    toast.info(locale.value === 'ar' ? 'يرجى تسجيل الدخول لاستخدام المفضلة' : 'Please login to use wishlist.')
    return
  }
  try {
    const { data } = await api.post('/api/wishlist/toggle', { product_id: product.value.id })
    isWishlisted.value = !!data.wishlisted
    if (isWishlisted.value) {
      toast.success(locale.value === 'ar' ? 'تمت الإضافة إلى المفضلة' : 'Added to wishlist.')
    } else {
      toast.info(locale.value === 'ar' ? 'تمت الإزالة من المفضلة' : 'Removed from wishlist.')
    }
  } catch (e) {
    toast.error(e.response?.data?.message || (locale.value === 'ar' ? 'فشل تحديث المفضلة' : 'Failed to update wishlist.'))
  }
}

function shareProduct() {
  if (!product.value) return
  const url = `${window.location.origin}/products/${product.value.slug}`
  if (navigator.share) {
    navigator.share({ title: product.value.name, url }).catch(() => {})
  } else {
    navigator.clipboard.writeText(url).then(() => {
      toast.success(locale.value === 'ar' ? 'تم نسخ رابط المنتج' : 'Product link copied!')
    })
  }
}
const selectedVariant = ref(null)

const zoomLevel = ref(1)
const zoomMin = 1
const zoomMax = 3
const zoomStep = 0.5
const panX = ref(0)
const panY = ref(0)
const isDragging = ref(false)
let dragStartX = 0
let dragStartY = 0
let dragOriginX = 0
let dragOriginY = 0
const galleryRef = ref(null)

function clampPan(x, y, scale) {
  const rect = galleryRef.value?.getBoundingClientRect()
  if (!rect || scale <= 1) return { x: 0, y: 0 }
  const maxX = ((scale - 1) * rect.width) / (2 * scale)
  const maxY = ((scale - 1) * rect.height) / (2 * scale)
  return {
    x: Math.max(-maxX, Math.min(maxX, x)),
    y: Math.max(-maxY, Math.min(maxY, y)),
  }
}

function zoomIn() {
  zoomLevel.value = Math.min(Number((zoomLevel.value + zoomStep).toFixed(2)), zoomMax)
  const clamped = clampPan(panX.value, panY.value, zoomLevel.value)
  panX.value = clamped.x
  panY.value = clamped.y
}

function zoomOut() {
  zoomLevel.value = Math.max(Number((zoomLevel.value - zoomStep).toFixed(2)), zoomMin)
  const clamped = clampPan(panX.value, panY.value, zoomLevel.value)
  panX.value = clamped.x
  panY.value = clamped.y
}

function resetZoom() {
  zoomLevel.value = 1
  panX.value = 0
  panY.value = 0
}

function onGalleryPointerDown(e) {
  if (zoomLevel.value <= 1) return
  isDragging.value = true
  dragStartX = e.clientX
  dragStartY = e.clientY
  dragOriginX = panX.value
  dragOriginY = panY.value
}

function onGalleryPointerMove(e) {
  if (!isDragging.value || zoomLevel.value <= 1) return
  const dx = (e.clientX - dragStartX) / zoomLevel.value
  const dy = (e.clientY - dragStartY) / zoomLevel.value
  const clamped = clampPan(dragOriginX + dx, dragOriginY + dy, zoomLevel.value)
  panX.value = clamped.x
  panY.value = clamped.y
}

function onGalleryPointerUp() {
  isDragging.value = false
}

watch(selectedImage, () => {
  resetZoom()
})

function onGalleryLeave() {
  window.removeEventListener('resize', scheduleGalleryRectRefresh)
  window.removeEventListener('scroll', scheduleGalleryRectRefresh)
  isZooming.value = false
}

const hasVariants = computed(() => (product.value?.variants?.length || 0) > 0)

const activeVariants = computed(() =>
  (product.value?.variants || []).filter(v => v.is_active)
)

const isBaseSelected = computed(() => selectedVariant.value === null)

const currentImages = computed(() => {
  if (selectedVariant.value) {
    const variantImages = selectedVariant.value.images || []
    if (variantImages.length > 0) return variantImages
  }
  return product.value?.images || []
})

const currentImage = computed(() => {
  if (currentImages.value[selectedImage.value]) {
    return imageUrl(currentImages.value[selectedImage.value].image_url)
  }
  return null
})

const displayProduct = computed(() => {
  if (selectedVariant.value) {
    return {
      ...product.value,
      price_egp: selectedVariant.value.price_egp,
      price_usd: selectedVariant.value.price_usd,
      fake_price_egp: selectedVariant.value.fake_price_egp,
      fake_price_usd: selectedVariant.value.fake_price_usd,
      description: selectedVariant.value.description || product.value.description,
    }
  }
  return product.value
})

function renderDescription(text) {
  if (!text) return ''
  const lines = text.split('\n')
  const hasBullets = lines.some(l => l.trimStart().startsWith('- '))
  if (!hasBullets) return text.replace(/\n/g, '<br>')
  let html = ''
  let inList = false
  for (const line of lines) {
    const trimmed = line.trimStart()
    if (trimmed.startsWith('- ')) {
      if (!inList) { html += '<ul class="desc-list mb-2">'; inList = true }
      html += `<li>${trimmed.slice(2)}</li>`
    } else {
      if (inList) { html += '</ul>'; inList = false }
      if (line.trim()) html += `<p class="mb-1">${line}</p>`
    }
  }
  if (inList) html += '</ul>'
  return html
}

const formatPrice = computed(() => formatProductPrice(displayProduct.value))

const fakePriceLabel = computed(() => {
  const p = displayProduct.value
  if (!p) return null
  const currency = auth.userCurrency || 'EGP'
  const rate = auth.exchangeRate || 30
  if (currency === 'USD') {
    if (parseFloat(p.fake_price_usd) > 0) return `${parseFloat(p.fake_price_usd).toFixed(2)} USD`
    if (parseFloat(p.fake_price_egp) > 0) return `${(parseFloat(p.fake_price_egp) / rate).toFixed(2)} USD`
  }
  if (parseFloat(p.fake_price_egp) > 0) return `${parseFloat(p.fake_price_egp).toFixed(2)} EGP`
  if (parseFloat(p.fake_price_usd) > 0) return `${(parseFloat(p.fake_price_usd) * rate).toFixed(2)} EGP`
  return null
})

const digitalSpecsView = computed(() => {
  const p = product.value
  if (!p || p.product_type !== 'digital') return null
  const ds = (p.digital_specs && typeof p.digital_specs === 'object') ? p.digital_specs : {}

  // Detect formats from digital_specs.formats, digital_files, and design_file_path
  const fmtSet = new Set()
  if (Array.isArray(ds.formats)) {
    ds.formats.forEach(f => {
      if (f && typeof f === 'string') fmtSet.add(f.trim().toUpperCase())
    })
  }
  const addExt = (path) => {
    if (!path || typeof path !== 'string') return
    const m = path.match(/\.([a-zA-Z0-9]+)(\?|$)/)
    if (m) fmtSet.add(m[1].toUpperCase())
  }
  if (Array.isArray(p.digital_files)) {
    p.digital_files.forEach(f => addExt(f.file_url))
  }
  addExt(p.design_file_path)
  if (fmtSet.size === 0) {
    fmtSet.add('PDF')
    fmtSet.add('DXF')
    fmtSet.add('SVG')
  }

  // Extract dimensions from digital_specs.dimensions or regex from description
  let dimensions = ds.dimensions || ''
  if (!dimensions && p.description) {
    const dm = p.description.match(/(\d+\s*[xX×]\s*\d+(?:\s*[xX×]\s*\d+)?\s*(?:cm|mm|m|in)?)/i)
    if (dm) dimensions = dm[1].trim()
  }

  const method = (p.manufacturing_method || '').toLowerCase()
  const defaultMachines = method.includes('laser')
    ? 'CO2 Laser / Fiber Laser / Laser Cutter'
    : method.includes('cnc')
      ? 'CNC Router / Wood CNC / Laser Cutter'
      : 'CO2 Laser / CNC Router'

  const defaultSoftware = 'AutoCAD, LightBurn, RDWorks, ArtCAM, CorelDRAW, Illustrator'

  const licenseRaw = (ds.license_type || p.digital_files?.[0]?.license_type || 'commercial').toLowerCase()
  const isCommercial = licenseRaw !== 'personal'

  const firstFile = p.digital_files?.[0]
  const maxDownloads = firstFile?.max_downloads || 5
  const expiryDays = firstFile?.link_expiry_days || 30

  return {
    formats: Array.from(fmtSet),
    layers: ds.layers || (locale.value === 'ar'
      ? 'طبقات فيكتور نظيفة ومفصولة (قص / حفر / تعليم) جاهزة للتنفيذ مباشرة'
      : 'Clean separated vector layers (Cut / Engrave / Score) ready for production'),
    machines: ds.machines || defaultMachines,
    software: ds.software || defaultSoftware,
    dimensions: dimensions || (locale.value === 'ar'
      ? 'مقاس فيكتور مرن قابل للتكبير والتصغير بدون فقدان الدقة'
      : 'Scalable vector dimensions — resize freely without quality loss'),
    thickness: ds.thickness || (locale.value === 'ar'
      ? 'مناسب لسمك 3mm – 6mm (MDF / خشب / أكريليك)'
      : 'Suitable for 3mm – 6mm (MDF / Wood / Acrylic)'),
    isCommercial,
    licenseTitle: isCommercial
      ? (locale.value === 'ar' ? 'ترخيص تجاري للمصانع والورش' : 'Commercial Workshop & Factory License')
      : (locale.value === 'ar' ? 'ترخيص استخدام شخصي' : 'Personal Use License'),
    licenseNote: isCommercial
      ? (locale.value === 'ar'
          ? 'يسمح بالتصنيع والبيع المادي لعملاء ورشتك أو مصنعك — يُمنع إعادة بيع أو مشاركة الملف الرقمي.'
          : 'Permitted for physical manufacturing & sales in your workshop — reselling or sharing the digital file is prohibited.')
      : (locale.value === 'ar'
          ? 'مخصص للاستخدام الشخصي وغير التجاري فقط.'
          : 'For personal, non-commercial projects only.'),
    maxDownloads,
    expiryDays,
  }
})

const reviews = ref([])
const relatedProducts = ref([])

function selectVariant(variant) {
  selectedVariant.value = variant
  selectedImage.value = 0
}

function selectBase() {
  selectedVariant.value = null
  selectedImage.value = 0
}

async function fetchProduct() {
  loading.value = true
  try {
    const { data } = await api.get(`/api/products/${route.params.slug}`)
    product.value = data
    selectedVariant.value = null
    selectedImage.value = 0
    await fetchReviews()
    await fetchRelated()
    trackViewContent(data)
  } catch (e) {
    error.value = 'Failed to load product'
  } finally {
    loading.value = false
  }
}

function trackViewContent(p) {
  const value = parseFloat(p.price_usd) > 0 ? p.price_usd : p.price_egp
  const currency = parseFloat(p.price_usd) > 0 ? 'USD' : 'EGP'
  fbPixel.viewContent({
    content_name: p.name,
    content_category: p.product_type,
    content_ids: [String(p.id)],
    content_type: 'product',
    value: parseFloat(value || 0),
    currency,
  })
}

async function fetchReviews() {
  try {
    const { data } = await api.get(`/api/products/${route.params.slug}/reviews`)
    reviews.value = data
  } catch (_) {}
}

async function fetchRelated() {
  try {
    const { data } = await api.get('/api/products', { params: { per_page: 4 } })
    relatedProducts.value = data.data?.filter((p) => p.id !== product.value?.id).slice(0, 4) || []
  } catch (_) {}
}

async function addToCart(event) {
  if (!product.value) return
  adding.value = true
  try {
    const variantId = selectedVariant.value?.id || null
    await cart.addItem(product.value.id, quantity.value, variantId)
    flyToCart({ from: event?.currentTarget || null, imageSrc: currentImage.value })
    toast.success(`"${product.value.name}" added to cart.`)
    quantity.value = 1
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to add to cart.')
  } finally {
    adding.value = false
  }
}

onMounted(fetchProduct)

onUnmounted(() => {
  if (rectRafId !== null) cancelAnimationFrame(rectRafId)
  window.removeEventListener('resize', scheduleGalleryRectRefresh)
  window.removeEventListener('scroll', scheduleGalleryRectRefresh)
})

watch(() => route.params.slug, (newSlug) => {
  if (newSlug) {
    selectedImage.value = 0
    quantity.value = 1
    fetchProduct()
  }
})
</script>

<template>
  <div class="product-detail-page">
    <div v-if="loading" class="text-center py-5">
      <CSpinner color="primary" />
      <p class="mt-2 text-body-secondary">Loading product...</p>
    </div>

    <div v-else-if="error" class="text-center py-5">
      <CIcon icon="cil-warning" size="3xl" class="text-danger mb-3" />
      <h2 class="fs-5">{{ error }}</h2>
    </div>

    <template v-else-if="product">
      <nav class="breadcrumb-nav small mb-3 d-flex align-items-center gap-2 text-body-secondary">
        <router-link to="/products" class="text-decoration-none">{{ locale === 'ar' ? 'المنتجات' : 'Products' }}</router-link>
        <span>/</span>
        <span class="fw-semibold text-body">{{ product.name }}</span>
      </nav>

      <CRow class="g-4 mb-5">
        <CCol lg="6">
          <div class="gallery-zoom-wrapper">
            <div
              ref="galleryRef"
              class="gallery-main"
              :class="{ 'is-zoomed': zoomLevel > 1, 'is-dragging': isDragging }"
              @pointerdown="onGalleryPointerDown"
              @pointermove="onGalleryPointerMove"
              @pointerup="onGalleryPointerUp"
              @pointerleave="onGalleryPointerUp"
            >
              <img
                v-if="currentImage"
                :key="selectedImage"
                :src="thumbImageUrl(currentImages[selectedImage])"
                :srcset="imageSrcSet(currentImages[selectedImage])"
                sizes="(max-width: 991px) 92vw, 600px"
                :alt="product.name"
                class="gallery-img gallery-img-animated"
                :style="{
                  transform: `scale(${zoomLevel}) translate(${panX}px, ${panY}px)`,
                }"
                width="800"
                height="600"
                draggable="false"
              />
              <div v-else class="gallery-placeholder">
                <CIcon :icon="product.product_type === 'digital' ? 'cil-cloud-download' : 'cil-box'" size="5xl" class="text-body-secondary" />
              </div>
              <span class="gallery-badge" :class="'badge-' + product.product_type">
                {{ product.product_type }}
              </span>
            </div>
            <div v-if="currentImage" class="zoom-controls sahl-zoom-controls">
              <button
                type="button"
                class="zoom-btn"
                :disabled="zoomLevel <= zoomMin"
                @click="zoomOut"
                aria-label="Zoom Out"
                title="Zoom Out"
              >
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/></svg>
              </button>
              <button
                type="button"
                class="zoom-level-btn"
                @click="resetZoom"
                title="Reset Zoom"
              >
                {{ Math.round(zoomLevel * 100) }}%
              </button>
              <button
                type="button"
                class="zoom-btn"
                :disabled="zoomLevel >= zoomMax"
                @click="zoomIn"
                aria-label="Zoom In"
                title="Zoom In"
              >
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
              </button>
            </div>
          </div>
          <div v-if="currentImages.length > 1" class="gallery-thumbs mt-3">
            <button
              v-for="(img, idx) in currentImages"
              :key="img.id || idx"
              class="thumb-btn"
              :class="{ active: selectedImage === idx }"
              @click="selectedImage = idx"
            >
              <img :src="thumbImageUrl(img)" :alt="'Thumbnail ' + (idx + 1)" class="thumb-img" loading="lazy" width="64" height="64" />
            </button>
          </div>
        </CCol>

        <CCol lg="6">
          <div class="product-info">
            <div class="d-flex align-items-center gap-2 mb-2">
              <span class="type-dot-badge" :class="product.product_type"></span>
              <span class="small text-body-secondary text-capitalize">{{ locale === 'ar' ? (product.product_type === 'digital' ? 'منتج رقمي' : 'منتج فيزيائي') : `${product.product_type} Product` }}</span>
              <span v-if="product.status" class="vr mx-1"></span>
              <span v-if="product.status" class="small text-capitalize" :class="product.status === 'active' ? 'text-success' : 'text-body-secondary'">{{ product.status }}</span>
            </div>

            <h1 class="product-title fw-bold mb-3">{{ product.name }}</h1>

            <div class="product-meta d-flex align-items-center gap-3 mb-3 flex-wrap">
              <div class="rating-display d-flex align-items-center gap-1">
                <StarRating :rating="displayProduct.star_rating || 0" :size="17" />
                <span class="small text-body-secondary ms-1">({{ displayProduct.star_rating || 0 }})</span>
              </div>
              <span class="vr"></span>
              <span class="small text-body-secondary">
                <CIcon icon="cil-basket" class="me-1" />{{ displayProduct.sold_count || 0 }} {{ locale === 'ar' ? 'مبيعة' : 'sold' }}
              </span>
            </div>

            <!-- Variant Selector -->
            <div v-if="hasVariants && activeVariants.length > 0" class="variant-selector mb-4">
              <label class="form-label fw-semibold small text-body-secondary mb-2">Type:</label>
              <div class="d-flex flex-wrap gap-2">
                <button
                  class="variant-btn"
                  :class="{ active: isBaseSelected }"
                  @click="selectBase"
                >
                  {{ product.name }}
                </button>
                <button
                  v-for="variant in activeVariants"
                  :key="variant.id"
                  class="variant-btn"
                  :class="{ active: selectedVariant?.id === variant.id }"
                  @click="selectVariant(variant)"
                >
                  {{ variant.name }}
                </button>
              </div>
            </div>

            <div class="price-section d-inline-flex align-items-baseline flex-wrap gap-3 mb-4">
              <span class="price-current" dir="ltr">{{ formatPrice }}</span>
              <span v-if="fakePriceLabel" class="fake-price text-decoration-line-through text-body-secondary" dir="ltr">{{ fakePriceLabel }}</span>
            </div>

            <div class="product-description text-body-secondary mb-4" v-html="renderDescription(displayProduct.description)"></div>

            <div class="product-details-grid mb-4">
              <div class="detail-item">
                <span class="detail-label">{{ locale === 'ar' ? 'الخامة' : 'Material' }}</span>
                <span class="detail-value">{{ selectedVariant?.material || product.material || 'N/A' }}</span>
              </div>
              <div class="detail-item">
                <span class="detail-label">{{ locale === 'ar' ? 'طريقة التصنيع' : 'Manufacturing' }}</span>
                <span class="detail-value">{{ selectedVariant?.manufacturing_method || product.manufacturing_method || 'N/A' }}</span>
              </div>
              <div class="detail-item">
                <span class="detail-label">{{ locale === 'ar' ? 'النوع' : 'Type' }}</span>
                <span class="detail-value text-capitalize">{{ product.product_type }}</span>
              </div>
              <div v-if="selectedVariant?.sku" class="detail-item">
                <span class="detail-label">SKU</span>
                <span class="detail-value">{{ selectedVariant.sku }}</span>
              </div>
              <div v-if="product.country_availability" class="detail-item">
                <span class="detail-label">{{ locale === 'ar' ? 'متاح في' : 'Available in' }}</span>
                <span class="detail-value">{{ product.country_availability }}</span>
              </div>
            </div>

            <div v-if="digitalSpecsView" class="digital-specs-card mb-4">
              <div class="digital-specs-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                  <span class="digital-specs-icon">
                    <CIcon icon="cil-cloud-download" />
                  </span>
                  <div>
                    <h6 class="fw-bold mb-0">
                      {{ locale === 'ar' ? 'المواصفات الفنية للملف الرقمي' : 'Digital File Technical Specifications' }}
                    </h6>
                    <small class="text-body-secondary">
                      {{ locale === 'ar' ? 'مفحوص فنياً وجاهز للتشغيل الفوري على الماكينة' : 'QA-verified & ready for immediate machine production' }}
                    </small>
                  </div>
                </div>
                <span class="digital-qa-pill">
                  <CIcon icon="cil-check-circle" class="me-1" />
                  {{ locale === 'ar' ? 'جاهز للقص' : 'Cut-Ready' }}
                </span>
              </div>

              <div class="digital-specs-grid">
                <div class="digital-spec-row">
                  <span class="digital-spec-label">{{ locale === 'ar' ? 'صيغ الملفات' : 'File Formats' }}</span>
                  <div class="d-flex flex-wrap gap-1 mt-1">
                    <span v-for="fmt in digitalSpecsView.formats" :key="fmt" class="digital-format-pill">{{ fmt }}</span>
                  </div>
                </div>

                <div class="digital-spec-row">
                  <span class="digital-spec-label">{{ locale === 'ar' ? 'طبقات القص والحفر' : 'Cut & Engrave Layers' }}</span>
                  <span class="digital-spec-val">{{ digitalSpecsView.layers }}</span>
                </div>

                <div class="digital-spec-row">
                  <span class="digital-spec-label">{{ locale === 'ar' ? 'الماكينات المتوافقة' : 'Compatible Machines' }}</span>
                  <span class="digital-spec-val">{{ digitalSpecsView.machines }}</span>
                </div>

                <div class="digital-spec-row">
                  <span class="digital-spec-label">{{ locale === 'ar' ? 'البرامج المتوافقة' : 'Compatible Software' }}</span>
                  <span class="digital-spec-val">{{ digitalSpecsView.software }}</span>
                </div>

                <div class="digital-spec-row">
                  <span class="digital-spec-label">{{ locale === 'ar' ? 'المقاس وقابلية التعديل' : 'Dimensions & Scale' }}</span>
                  <span class="digital-spec-val">{{ digitalSpecsView.dimensions }}</span>
                </div>

                <div class="digital-spec-row">
                  <span class="digital-spec-label">{{ locale === 'ar' ? 'سماكة الخامة المقترحة' : 'Recommended Thickness' }}</span>
                  <span class="digital-spec-val">{{ digitalSpecsView.thickness }}</span>
                </div>
              </div>

              <div class="digital-license-box mt-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                  <strong class="small">
                    <CIcon icon="cil-shield-alt" class="me-1 text-primary" />
                    {{ digitalSpecsView.licenseTitle }}
                  </strong>
                  <CBadge :color="digitalSpecsView.isCommercial ? 'success' : 'info'" shape="rounded-pill">
                    {{ digitalSpecsView.isCommercial ? (locale === 'ar' ? 'تجاري' : 'Commercial') : (locale === 'ar' ? 'شخصي' : 'Personal') }}
                  </CBadge>
                </div>
                <p class="small text-body-secondary mb-0">{{ digitalSpecsView.licenseNote }}</p>
              </div>

              <div class="digital-delivery-box mt-2">
                <CIcon icon="cil-bolt" class="text-warning flex-shrink-0 mt-1" />
                <div class="small">
                  <strong>{{ locale === 'ar' ? 'طريقة التحميل والاستلام:' : 'Instant Download Delivery:' }}</strong>
                  {{
                    locale === 'ar'
                      ? `يتاح رابط التحميل فوراً بعد إتمام الدفع داخل صفحة «طلباتي» (حتى ${digitalSpecsView.maxDownloads} مرات تحميل خلال ${digitalSpecsView.expiryDays} يوماً).`
                      : `Download link unlocks immediately after payment in "My Orders" (up to ${digitalSpecsView.maxDownloads} downloads within ${digitalSpecsView.expiryDays} days).`
                  }}
                </div>
              </div>
            </div>

            <div class="d-flex align-items-center gap-3 mb-4">
              <div v-if="product.product_type !== 'digital'" class="quantity-selector">
                <button class="qty-btn" :disabled="quantity <= 1" @click="quantity--">-</button>
                <span class="qty-value">{{ quantity }}</span>
                <button class="qty-btn" @click="quantity++">+</button>
              </div>
              <CButton color="primary" size="lg" class="btn-add-cart-detail flex-grow-1" :disabled="adding" @click="(e) => addToCart(e)">
                <CSpinner v-if="adding" size="sm" class="me-2" />
                <CIcon v-else icon="cil-cart" class="me-2" />
                {{ locale === 'ar' ? 'أضف إلى العربة' : 'Add to Cart' }}
              </CButton>
              <CButton
                color="danger"
                variant="outline"
                size="lg"
                class="btn-wishlist-detail"
                :class="{ liked: isWishlisted }"
                :aria-label="locale === 'ar' ? 'المفضلة' : 'Wishlist'"
                @click="toggleWishlist"
              >
                <CIcon icon="cil-heart" />
              </CButton>
              <CButton
                color="light"
                size="lg"
                class="btn-share-detail"
                :aria-label="locale === 'ar' ? 'مشاركة' : 'Share'"
                :title="locale === 'ar' ? 'مشاركة' : 'Share'"
                @click="shareProduct"
              >
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
              </CButton>
            </div>

            <div v-if="product.tags?.length" class="tags-section">
              <span class="small fw-semibold text-body-secondary me-2">Tags:</span>
              <span v-for="tag in product.tags" :key="tag" class="tag-pill">{{ tag }}</span>
            </div>

            <div v-if="product.digital_files?.length" class="files-section mt-4">
              <h6 class="fw-semibold mb-2">
                <CIcon icon="cil-files" class="me-1" /> Included Files ({{ product.digital_files.length }})
              </h6>
              <div class="d-flex flex-column gap-1">
                <div v-for="file in product.digital_files" :key="file.id" class="d-flex align-items-center gap-2 p-2 rounded" style="background: var(--cui-tertiary-bg, #f8f9fa);">
                  <CIcon icon="cil-file" class="text-primary" />
                  <span class="small flex-grow-1 text-truncate">{{ file.file_url.split('/').pop() }}</span>
                  <CBadge color="info" class="text-capitalize">{{ file.license_type }}</CBadge>
                </div>
              </div>
            </div>
          </div>
        </CCol>
      </CRow>

      <CRow class="g-4 mb-5">
        <CCol lg="8">
          <CCard class="detail-section-card">
            <CCardHeader class="fw-semibold">
              <CIcon icon="cil-comment-bubble" class="me-2" />{{ locale === 'ar' ? 'التقييمات' : 'Reviews' }} ({{ reviews.length }})
            </CCardHeader>
            <CCardBody>
              <div v-if="!reviews.length" class="text-center py-4 text-body-secondary">
                <CIcon icon="cil-comment-bubble" size="3xl" class="mb-2" />
                <p class="mb-0">{{ locale === 'ar' ? 'لا توجد تقييمات بعد.' : 'No reviews yet.' }}</p>
              </div>
              <div v-for="review in reviews" :key="review.id" class="review-item">
                <div class="d-flex align-items-start gap-3">
                  <div class="review-avatar">{{ review.user?.name?.charAt(0) || '?' }}</div>
                  <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mb-1">
                      <span class="fw-semibold small">{{ review.user?.name || 'Anonymous' }}</span>
                      <span class="small text-body-secondary">{{ new Date(review.created_at).toLocaleDateString() }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-1 mb-1">
                      <CIcon v-for="i in 5" :key="i" :icon="i <= (review.rating || 0) ? 'cil-star' : 'cil-star-half'" size="sm" :class="i <= (review.rating || 0) ? 'star-icon' : 'star-icon-empty'" />
                    </div>
                    <p class="review-comment mb-0 small">{{ review.comment }}</p>
                  </div>
                </div>
              </div>
            </CCardBody>
          </CCard>
        </CCol>

        <CCol lg="4">
          <CCard class="detail-section-card">
            <CCardHeader class="fw-semibold">
              <CIcon icon="cil-info" class="me-2" />{{ locale === 'ar' ? 'تفاصيل المنتج' : 'Product Details' }}
            </CCardHeader>
            <CCardBody>
              <div class="info-row"><span>SKU</span><span>{{ selectedVariant?.sku || product.slug || 'N/A' }}</span></div>
              <div class="info-row"><span>Type</span><span class="text-capitalize">{{ product.product_type }}</span></div>
              <div class="info-row"><span>Status</span><span class="text-capitalize">{{ product.status || 'N/A' }}</span></div>
              <div v-if="selectedVariant" class="info-row"><span>Variant</span><span>{{ selectedVariant.name }}</span></div>
              <div v-else-if="hasVariants" class="info-row"><span>Variant</span><span class="text-body-secondary">Base Product</span></div>
              <div class="info-row"><span>Material</span><span>{{ selectedVariant?.material || product.material || 'N/A' }}</span></div>
              <div class="info-row"><span>Manufacturing</span><span>{{ selectedVariant?.manufacturing_method || product.manufacturing_method || 'N/A' }}</span></div>
              <div class="info-row"><span>Country</span><span>{{ product.country_availability || 'All' }}</span></div>
              <div class="info-row"><span>Star Rating</span><span>{{ product.star_rating || 0 }}</span></div>
              <div class="info-row"><span>Sold</span><span>{{ product.sold_count || 0 }}</span></div>
              <div class="info-row"><span>Published</span><span>{{ product.publish_date ? new Date(product.publish_date).toLocaleDateString() : 'N/A' }}</span></div>
            </CCardBody>
          </CCard>
        </CCol>
      </CRow>

      <div v-if="relatedProducts.length" class="related-section mb-5">
        <h2 class="fw-bold mb-4 fs-5">
          <CIcon icon="cil-grid" class="me-2 text-primary" />Related Products
        </h2>
        <CRow class="g-3">
          <CCol v-for="p in relatedProducts" :key="p.id" sm="6" lg="3">
            <router-link :to="`/products/${p.slug}`" class="text-decoration-none">
              <CCard class="related-card h-100">
                <div class="related-img-wrapper">
                  <img
                    v-if="p.images?.[0]"
                    :src="thumbImageUrl(p.images[0])"
                    :srcset="imageSrcSet(p.images[0])"
                    sizes="(max-width: 575px) 92vw, (max-width: 991px) 46vw, 23vw"
                    :alt="p.name"
                    class="related-img"
                    loading="lazy"
                    width="320"
                    height="160"
                  />
                  <div v-else class="related-img-placeholder">
                    <CIcon :icon="p.product_type === 'digital' ? 'cil-cloud-download' : 'cil-box'" size="2xl" class="text-body-secondary" />
                  </div>
                </div>
                <CCardBody>
                  <h3 class="related-name mb-1 fs-6">{{ p.name }}</h3>
                  <span class="related-price">{{ formatProductPrice(p) }}</span>
                </CCardBody>
              </CCard>
            </router-link>
          </CCol>
        </CRow>
      </div>
    </template>
  </div>
</template>

<style scoped>
.gallery-zoom-wrapper {
  position: relative;
}
.gallery-main {
  position: relative;
  border-radius: 12px;
  overflow: hidden;
  cursor: crosshair;
}
.zoom-result {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  border-radius: 12px;
  overflow: hidden;
  border: 2px solid var(--cui-primary, #E88900);
  box-shadow: 0 4px 20px rgba(0,0,0,0.25);
  z-index: 20;
  background: #fff;
  pointer-events: none;
}
.zoom-result-img {
  position: absolute;
  top: 0;
  left: 0;
  min-width: 100%;
  min-height: 100%;
  object-fit: cover;
}
.zoom-controls {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin-top: 10px;
  position: relative;
  z-index: 21;
}
.zoom-btn {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border: 2px solid var(--cui-border-color, #dee2e6);
  background: var(--cui-body-bg, #fff);
  color: var(--cui-body-color, inherit);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 0.85rem;
}
.zoom-btn:hover:not(:disabled) {
  border-color: var(--cui-primary, #E88900);
  color: var(--cui-primary, #E88900);
}
.zoom-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}
.zoom-level {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--cui-body-color, inherit);
  min-width: 45px;
  text-align: center;
}
.variant-selector {
  padding: 12px 16px;
  background: var(--cui-tertiary-bg, #f8f9fa);
  border-radius: 10px;
  border: 1px solid var(--cui-border-color, rgba(0,0,0,0.08));
}
.variant-btn {
  padding: 8px 20px;
  border: 2px solid var(--cui-border-color, #dee2e6);
  border-radius: 8px;
  background: white;
  cursor: pointer;
  font-weight: 500;
  font-size: 0.9rem;
  transition: all 0.2s ease;
  color: var(--cui-body-color, inherit);
}
.variant-btn:hover {
  border-color: var(--cui-primary, #E88900);
  color: var(--cui-primary, #E88900);
}
.variant-btn.active {
  border-color: var(--cui-primary, #E88900);
  background: var(--cui-primary, #E88900);
  color: white;
}
.desc-list {
  padding-left: 1.25rem;
  margin-bottom: 0.5rem;
}
.desc-list li {
  margin-bottom: 0.25rem;
  line-height: 1.6;
}
.star-icon {
  color: #f9b115;
}
.star-icon-empty {
  color: var(--cui-border-color, rgba(0,0,0,0.15));
}
</style>
