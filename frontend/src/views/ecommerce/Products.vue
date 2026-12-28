<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import api from '@/api'
import { useI18n } from 'vue-i18n'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { formatProductPrice } from '@/utils/price'
import { imageSrcSet, thumbImageUrl, imageUrl } from '@/utils/image'
import { flyToCart } from '@/utils/flyToCart'
import fbPixel from '@/utils/fbPixel'
import StarRating from '@/components/StarRating.vue'

const router = useRouter()
const route = useRoute()
const { t, locale } = useI18n()
const cart = useCartStore()
const auth = useAuthStore()
const toast = useToastStore()
const products = ref([])
const totalCount = ref(0)
const loading = ref(true)
const search = ref('')
const productType = ref('')
const mainCategoryId = ref('')
const material = ref('')
const manufacturingMethod = ref('')
const sizeFilter = ref('')
const fileFormat = ref('')
const licenseType = ref('')
const sortBy = ref('newest')
const mainCategories = ref([])
const materialsList = ref([])
const showMobileFilters = ref(false)
let searchTimer = null

const activeFiltersCount = computed(() => {
  let n = 0
  if (search.value.trim()) n++
  if (productType.value) n++
  if (mainCategoryId.value) n++
  if (material.value) n++
  if (manufacturingMethod.value) n++
  if (sizeFilter.value) n++
  if (fileFormat.value) n++
  if (licenseType.value) n++
  return n
})

function applyFilters() {
  clearTimeout(searchTimer)
  currentPage.value = 1
  fetchProducts()
}

function resetAllFilters() {
  clearTimeout(searchTimer)
  search.value = ''
  productType.value = ''
  mainCategoryId.value = ''
  material.value = ''
  manufacturingMethod.value = ''
  sizeFilter.value = ''
  fileFormat.value = ''
  licenseType.value = ''
  sortBy.value = 'newest'
  currentPage.value = 1
  fetchProducts()
}

function onSearchInput() {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    currentPage.value = 1
    fetchProducts()
  }, 350)
}

function setProductType(val) {
  productType.value = val
  if (val === 'physical') {
    fileFormat.value = ''
    licenseType.value = ''
  }
  applyFilters()
}

const sortedProducts = computed(() => products.value)
const currentPage = ref(1)
const lastPage = ref(1)
const addingId = ref(null)
const wishlistIds = ref(new Set())

async function fetchFilterOptions() {
  try {
    const { data } = await api.get('/api/main-categories')
    mainCategories.value = Array.isArray(data) ? data : (data?.data || [])
  } catch (_) {}
  try {
    const { data } = await api.get('/api/materials')
    materialsList.value = Array.isArray(data) ? data : (data?.data || [])
  } catch (_) {}
}

async function fetchProducts() {
  loading.value = true
  try {
    const params = { page: currentPage.value, sort: sortBy.value }
    if (search.value.trim()) params.search = search.value.trim()
    if (productType.value) params.product_type = productType.value
    if (mainCategoryId.value) params.main_category_id = mainCategoryId.value
    if (material.value) params.material = material.value
    if (manufacturingMethod.value) params.manufacturing_method = manufacturingMethod.value
    if (sizeFilter.value) params.size = sizeFilter.value
    if (fileFormat.value) params.file_format = fileFormat.value
    if (licenseType.value) params.license_type = licenseType.value

    const { data } = await api.get('/api/products', { params })
    products.value = data.data || []
    totalCount.value = data.total ?? products.value.length
    currentPage.value = data.current_page || 1
    lastPage.value = data.last_page || 1
    await fetchWishlistIds()
    if (search.value.trim()) {
      fbPixel.search({ search_string: search.value.trim() })
    }
  } catch (e) {
    toast.error('Failed to load products.')
  } finally {
    loading.value = false
  }
}

async function fetchWishlistIds() {
  if (!auth.isAuthenticated) return
  try {
    const { data } = await api.get('/api/wishlist')
    wishlistIds.value = new Set(data.map((w) => w.product_id))
  } catch (e) {
    wishlistIds.value = new Set()
  }
}

async function toggleWishlist(productId) {
  if (!auth.isAuthenticated) {
    toast.info('Please login to use wishlist.')
    return
  }
  try {
    const { data } = await api.post('/api/wishlist/toggle', { product_id: productId })
    if (data.wishlisted) {
      wishlistIds.value.add(productId)
      toast.success('Added to wishlist.')
    } else {
      wishlistIds.value.delete(productId)
      toast.info('Removed from wishlist.')
    }
    wishlistIds.value = new Set(wishlistIds.value)
  } catch (e) {
    toast.error('Failed to update wishlist.')
  }
}

const formatPrice = formatProductPrice

function productPriceLabel(product) {
  const hasBasePrice = parseFloat(product.price_egp) > 0 || parseFloat(product.price_usd) > 0
  if (hasBasePrice) return formatPrice(product)
  const variants = (product.variants || []).filter(v => v.is_active)
  if (variants.length === 0) return formatPrice(product)
  const prices = variants.map(v => parseFloat(v.price_egp || 0)).filter(p => p > 0)
  if (prices.length === 0) return formatPrice(product)
  const min = Math.min(...prices)
  const max = Math.max(...prices)
  const auth = useAuthStore()
  const currency = auth.userCurrency || 'EGP'
  const rate = auth.exchangeRate || 30
  if (currency === 'USD') {
    const minUsd = (min / rate).toFixed(2)
    const maxUsd = (max / rate).toFixed(2)
    return min === max ? `${minUsd} USD` : `From ${minUsd} USD`
  }
  return min === max ? `${min.toFixed(2)} EGP` : `From ${min.toFixed(2)} EGP`
}

function productFakePriceLabel(product) {
  const authStore = useAuthStore()
  const currency = authStore.userCurrency || 'EGP'
  const rate = authStore.exchangeRate || 30

  const hasBaseFake = parseFloat(product.fake_price_egp) > 0 || parseFloat(product.fake_price_usd) > 0
  if (!hasBaseFake) {
    const variants = (product.variants || []).filter(v => v.is_active)
    if (variants.length === 0) return null
    const fakePrices = variants.map(v => parseFloat(v.fake_price_egp || 0)).filter(p => p > 0)
    if (fakePrices.length === 0) return null
    const min = Math.min(...fakePrices)
    const max = Math.max(...fakePrices)
    if (currency === 'USD') {
      const minUsd = (min / rate).toFixed(2)
      const maxUsd = (max / rate).toFixed(2)
      return min === max ? `${minUsd} USD` : `From ${minUsd} USD`
    }
    return min === max ? `${min.toFixed(2)} EGP` : `From ${min.toFixed(2)} EGP`
  }

  if (currency === 'USD') {
    if (parseFloat(product.fake_price_usd) > 0) return `${parseFloat(product.fake_price_usd).toFixed(2)} USD`
    if (parseFloat(product.fake_price_egp) > 0) return `${(parseFloat(product.fake_price_egp) / rate).toFixed(2)} USD`
  }
  if (parseFloat(product.fake_price_egp) > 0) return `${parseFloat(product.fake_price_egp).toFixed(2)} EGP`
  if (parseFloat(product.fake_price_usd) > 0) return `${(parseFloat(product.fake_price_usd) * rate).toFixed(2)} EGP`
  return null
}

const productImage = (product) => {
  const img = product.images?.[0]
  if (img && img.image_url) {
    return imageUrl(img.image_url)
  }
  return null
}

async function addToCart(product, event) {
  const variants = (product.variants || []).filter(v => v.is_active)
  if (variants.length > 0) {
    viewProduct(product.slug)
    return
  }
  addingId.value = product.id
  try {
    await cart.addItem(product.id, 1)
    flyToCart({ from: event?.currentTarget || null, imageSrc: product.images?.[0]?.image_url ? imageUrl(product.images[0].image_url) : null })
    toast.success(`"${product.name}" added to cart.`)
  } catch (e) {
    toast.error(e.response?.data?.message || 'Failed to add to cart.')
  } finally {
    addingId.value = null
  }
}

function shareProduct(product) {
  const url = `${window.location.origin}/products/${product.slug}`
  if (navigator.share) {
    navigator.share({ title: product.name, url })
  } else {
    navigator.clipboard.writeText(url).then(() => {
      toast.success(t('products.link_copied'))
    })
  }
  viewProduct(product.slug)
}

function viewProduct(slug) {
  router.push(`/products/${slug}`)
}

function syncFromQuery() {
  if (typeof route.query.product_type === 'string') productType.value = route.query.product_type
  if (typeof route.query.search === 'string') search.value = route.query.search
  if (typeof route.query.main_category_id === 'string') mainCategoryId.value = route.query.main_category_id
  if (typeof route.query.material === 'string') material.value = route.query.material
  if (typeof route.query.manufacturing_method === 'string') manufacturingMethod.value = route.query.manufacturing_method
  if (typeof route.query.file_format === 'string') fileFormat.value = route.query.file_format
  if (typeof route.query.license_type === 'string') licenseType.value = route.query.license_type
  if (typeof route.query.size === 'string') sizeFilter.value = route.query.size
}

onMounted(() => {
  syncFromQuery()
  fetchFilterOptions()
  fetchProducts()
})
</script>

<template>
  <div class="products-page">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h3 class="mb-1 fw-bold">
          <CIcon icon="cil-grid" class="me-2 text-primary" />{{ $t('products.title') }}
        </h3>
        <p class="text-body-secondary mb-0">{{ $t('products.desc') }}</p>
      </div>
    </div>

    <CCard class="mb-4 search-card sahl-advanced-filter-card">
      <CCardBody>
        <CRow class="g-3 align-items-center">
          <CCol lg="5">
            <div class="sahl-search-box">
              <svg class="sahl-search-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
              <input
                v-model="search"
                class="form-control sahl-search-input"
                :placeholder="locale === 'ar' ? 'ابحث بالاسم، الخامة (خشب/أكريليك)، ليزر، CNC، صيغة الملف...' : 'Search by name, material, laser, CNC, file format...'"
                @input="onSearchInput"
                @keydown.enter.prevent="applyFilters"
              />
              <button v-if="search" type="button" class="sahl-search-clear" aria-label="Clear" @click="search = ''; applyFilters()">×</button>
            </div>
          </CCol>
          <CCol lg="7">
            <div class="filter-buttons d-flex align-items-center gap-2 flex-wrap">
              <span class="filter-label small text-body-secondary fw-semibold me-1">{{ $t('products.type') }}</span>
              <button
                type="button"
                class="filter-btn"
                :class="{ active: productType === '' }"
                @click="setProductType('')"
              >
                <CIcon icon="cil-grid" class="me-1" />{{ $t('products.all') }}
              </button>
              <button
                type="button"
                class="filter-btn"
                :class="{ active: productType === 'physical' }"
                @click="setProductType('physical')"
              >
                <CIcon icon="cil-box" class="me-1" />{{ $t('products.physical') }}
              </button>
              <button
                type="button"
                class="filter-btn"
                :class="{ active: productType === 'digital' }"
                @click="setProductType('digital')"
              >
                <CIcon icon="cil-cloud-download" class="me-1" />{{ $t('products.digital') }}
              </button>
              <select v-model="sortBy" class="form-select form-select-sm sahl-sort-select" :aria-label="locale === 'ar' ? 'ترتيب حسب' : 'Sort by'" @change="applyFilters">
                <option value="newest">{{ locale === 'ar' ? 'الأحدث' : 'Newest' }}</option>
                <option value="bestselling">{{ locale === 'ar' ? 'الأكثر مبيعاً' : 'Bestselling' }}</option>
                <option value="price_asc">{{ locale === 'ar' ? 'السعر: الأقل للأعلى' : 'Price: Low to High' }}</option>
                <option value="price_desc">{{ locale === 'ar' ? 'السعر: الأعلى للأقل' : 'Price: High to Low' }}</option>
                <option value="rating">{{ locale === 'ar' ? 'الأعلى تقييماً' : 'Top Rated' }}</option>
              </select>
              <button
                type="button"
                class="filter-btn d-md-none ms-auto"
                @click="showMobileFilters = !showMobileFilters"
              >
                <CIcon icon="cil-filter" class="me-1" />
                {{ locale === 'ar' ? 'فلاتر متقدمة' : 'Filters' }}
                <CBadge v-if="activeFiltersCount" color="danger" shape="rounded-pill" class="ms-1">{{ activeFiltersCount }}</CBadge>
              </button>
            </div>
          </CCol>
        </CRow>

        <!-- Advanced Filters Row -->
        <div class="sahl-adv-filters-row mt-3 pt-3 border-top" :class="{ 'd-none d-md-block': !showMobileFilters }">
          <CRow class="g-2">
            <CCol sm="6" md="4" class="col-lg">
              <label class="sahl-filter-mini-label">{{ locale === 'ar' ? 'القسم' : 'Category' }}</label>
              <select v-model="mainCategoryId" class="form-select form-select-sm sahl-adv-select" @change="applyFilters">
                <option value="">{{ locale === 'ar' ? 'كل الأقسام' : 'All Categories' }}</option>
                <option v-for="cat in mainCategories" :key="cat.id" :value="String(cat.id)">{{ cat.name }}</option>
              </select>
            </CCol>
            <CCol sm="6" md="4" class="col-lg">
              <label class="sahl-filter-mini-label">{{ locale === 'ar' ? 'الخامة' : 'Material' }}</label>
              <select v-model="material" class="form-select form-select-sm sahl-adv-select" @change="applyFilters">
                <option value="">{{ locale === 'ar' ? 'كل الخامات' : 'All Materials' }}</option>
                <option value="wood">{{ locale === 'ar' ? 'خشب (Wood)' : 'Wood' }}</option>
                <option value="acrylic">{{ locale === 'ar' ? 'أكريليك (Acrylic)' : 'Acrylic' }}</option>
                <option value="wood_acrylic">{{ locale === 'ar' ? 'خشب وأكريليك' : 'Wood & Acrylic' }}</option>
                <option
                  v-for="m in materialsList.filter(x => !['wood', 'acrylic', 'wood_acrylic'].includes((x.slug || x.name || '').toLowerCase()))"
                  :key="m.id"
                  :value="m.slug || m.name"
                >
                  {{ m.name }}
                </option>
              </select>
            </CCol>
            <CCol sm="6" md="4" class="col-lg">
              <label class="sahl-filter-mini-label">{{ locale === 'ar' ? 'طريقة التصنيع' : 'Manufacturing' }}</label>
              <select v-model="manufacturingMethod" class="form-select form-select-sm sahl-adv-select" @change="applyFilters">
                <option value="">{{ locale === 'ar' ? 'كل الطرق' : 'All Methods' }}</option>
                <option value="cnc">{{ locale === 'ar' ? 'حفر وقص CNC' : 'CNC Router' }}</option>
                <option value="laser_cut">{{ locale === 'ar' ? 'قص ليزر (Laser Cut)' : 'Laser Cut' }}</option>
              </select>
            </CCol>
            <CCol sm="6" md="4" class="col-lg">
              <label class="sahl-filter-mini-label">{{ locale === 'ar' ? 'المقاس' : 'Size' }}</label>
              <select v-model="sizeFilter" class="form-select form-select-sm sahl-adv-select" @change="applyFilters">
                <option value="">{{ locale === 'ar' ? 'كل المقاسات' : 'All Sizes' }}</option>
                <option value="small">{{ locale === 'ar' ? 'صغير (حتى 50 سم)' : 'Small (≤ 50 cm)' }}</option>
                <option value="medium">{{ locale === 'ar' ? 'متوسط (51 – 100 سم)' : 'Medium (51 – 100 cm)' }}</option>
                <option value="large">{{ locale === 'ar' ? 'كبير (أكبر من 100 سم)' : 'Large (> 100 cm)' }}</option>
              </select>
            </CCol>
            <CCol sm="6" md="4" class="col-lg">
              <label class="sahl-filter-mini-label">{{ locale === 'ar' ? 'صيغة الملف الرقمي' : 'File Format' }}</label>
              <select v-model="fileFormat" class="form-select form-select-sm sahl-adv-select" @change="if (fileFormat && productType === 'physical') productType = 'digital'; applyFilters()">
                <option value="">{{ locale === 'ar' ? 'كل الصيغ' : 'All Formats' }}</option>
                <option value="dxf">DXF</option>
                <option value="svg">SVG</option>
                <option value="ai">AI</option>
                <option value="pdf">PDF</option>
                <option value="eps">EPS</option>
                <option value="zip">ZIP</option>
              </select>
            </CCol>

          </CRow>
        </div>

        <!-- Results Counter & Reset Strip -->
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 pt-2 border-top small">
          <span class="text-body-secondary">
            {{
              locale === 'ar'
                ? `تم العثور على ${totalCount} منتج`
                : `Showing ${totalCount} product${totalCount === 1 ? '' : 's'}`
            }}
          </span>
          <button
            v-if="activeFiltersCount > 0"
            type="button"
            class="btn btn-sm btn-link text-danger text-decoration-none p-0 fw-semibold"
            @click="resetAllFilters"
          >
            <CIcon icon="cil-x" class="me-1" />
            {{ locale === 'ar' ? `مسح كل الفلاتر (${activeFiltersCount})` : `Reset Filters (${activeFiltersCount})` }}
          </button>
        </div>
      </CCardBody>
    </CCard>

    <div v-if="loading" class="text-center py-5">
      <div class="loading-spinner">
        <CSpinner color="primary" />
      </div>
    </div>

    <div v-else-if="!products.length" class="text-center py-5 empty-state">
      <div class="empty-icon-wrapper mb-3">
        <CIcon icon="cil-cart" size="3xl" />
      </div>
      <h4 class="fw-semibold">{{ $t('products.no_results') }}</h4>
      <p class="text-body-secondary">{{ $t('products.no_results_desc') }}</p>
    </div>

    <CRow v-else class="g-4 products-grid">
      <CCol v-for="product in sortedProducts" :key="product.id" sm="6" lg="4" xl="3" class="product-col">
        <CCard class="product-card h-100">
          <div class="product-img-wrapper" @click="viewProduct(product.slug)">
            <img
              v-if="productImage(product)"
              :src="thumbImageUrl(product.images?.[0])"
              :srcset="imageSrcSet(product.images?.[0])"
              sizes="(max-width: 575px) 92vw, (max-width: 991px) 46vw, (max-width: 1199px) 31vw, 24vw"
              :alt="product.name"
              class="product-img"
              loading="lazy"
              width="400"
              height="240"
            />
            <div v-else class="product-img-fallback">
              <CIcon :icon="product.product_type === 'digital' ? 'cil-cloud-download' : 'cil-box'" size="3xl" class="text-body-secondary" />
              <span class="small text-body-secondary mt-2">{{ $t('products.' + product.product_type) }}</span>
            </div>
            <div class="product-badges">
              <span v-if="product.product_type === 'digital'" class="badge-type badge-digital">
                <CIcon icon="cil-cloud-download" size="sm" class="me-1" />{{ $t('products.digital') }}
              </span>
              <span v-else class="badge-type badge-physical">
                <CIcon icon="cil-box" size="sm" class="me-1" />{{ $t('products.physical') }}
              </span>
            </div>
            <div class="product-actions-overlay">
              <CButton
                color="light"
                size="sm"
                class="action-btn action-wishlist"
                :class="{ liked: wishlistIds.has(product.id) }"
                @click.stop="toggleWishlist(product.id)"
              >
                <CIcon :icon="wishlistIds.has(product.id) ? 'cil-heart' : 'cil-heart'" />
              </CButton>
              <CButton
                color="primary"
                size="sm"
                class="action-btn action-cart"
                :disabled="addingId === product.id"
                @click.stop="addToCart(product, $event)"
              >
                <CSpinner v-if="addingId === product.id" size="sm" />
                <CIcon v-else icon="cil-cart" />
              </CButton>
            </div>
          </div>
          <CCardBody class="d-flex flex-column">
            <div class="product-type-row d-flex align-items-center gap-2 mb-1">
              <span class="type-dot" :class="product.product_type"></span>
              <span class="small text-body-secondary text-capitalize">{{ product.product_type || 'physical' }}</span>
              <span v-if="product.type_sample" class="badge bg-info ms-1">{{ product.type_sample }}</span>
            </div>
            <CCardTitle class="product-name mb-1" @click="viewProduct(product.slug)">{{ product.name }}</CCardTitle>
            <div class="product-rating d-flex align-items-center gap-1 mb-1">
              <StarRating :rating="product.star_rating || 0" :size="15" />
              <span class="small text-body-secondary ms-1">({{ product.star_rating || 0 }})</span>
            </div>
            <p class="product-desc text-body-secondary small flex-grow-1">
              {{ product.description?.slice(0, 70) || $t('products.no_description') }}{{ product.description?.length > 70 ? '...' : '' }}
            </p>
            <div class="d-flex justify-content-between align-items-center mt-auto pt-2">
              <div class="product-price-row">
                <h4 class="product-price mb-0 fs-5">{{ productPriceLabel(product) }}</h4>
                <small v-if="productFakePriceLabel(product)" class="fake-price text-decoration-line-through text-body-secondary ms-1">{{ productFakePriceLabel(product) }}</small>
              </div>
              <CButton
                color="light"
                size="sm"
                class="btn-share-product"
                :title="$t('products.share')"
                @click.stop="shareProduct(product)"
              >
                <svg class="sahl-share-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
              </CButton>
            </div>
          </CCardBody>
        </CCard>
      </CCol>
    </CRow>

    <div v-if="lastPage > 1" class="mt-4">
      <CPagination align="center" class="products-pagination">
        <CPaginationItem :disabled="currentPage === 1" @click="currentPage--; fetchProducts()">{{ $t('products.previous') }}</CPaginationItem>
        <CPaginationItem v-for="page in lastPage" :key="page" :active="page === currentPage" @click="currentPage = page; fetchProducts()">{{ page }}</CPaginationItem>
        <CPaginationItem :disabled="currentPage === lastPage" @click="currentPage++; fetchProducts()">{{ $t('products.next') }}</CPaginationItem>
      </CPagination>
    </div>
  </div>
</template>

<style scoped>
.star-icon {
  color: #f9b115;
}
.star-icon-empty {
  color: var(--cui-border-color, rgba(0,0,0,0.15));
}
</style>
