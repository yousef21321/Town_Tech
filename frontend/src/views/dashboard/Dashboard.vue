<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'
import { formatProductPrice } from '@/utils/price'
import { imageSrcSet, imageUrl, thumbImageUrl } from '@/utils/image'
import api from '@/api'
import StarRating from '@/components/StarRating.vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

const { t, locale } = useI18n()
const router = useRouter()
const cart = useCartStore()
const toast = useToastStore()
const authStore = useAuthStore()
const dashboardData = ref(null)
const loading = ref(true)
const error = ref('')
const featuredProducts = ref([])
const storeProducts = ref([])
const heroImages = ref([])
const mainCategories = ref([])
const roleRequest = ref(null)
const roleRequestLoaded = ref(false)
const roleRequestLoadFailed = ref(false)
const roleRequestOwnerId = ref(null)
const roleRequestChoice = ref('designer')
const roleRequestSaving = ref(false)

async function submitRoleRequest() {
  roleRequestSaving.value = true
  try {
    const { data } = await api.post('/api/role-change-requests', { requested_role: roleRequestChoice.value })
    roleRequest.value = data
    toast.success(t('role_requests.sent'))
  } catch (e) {
    toast.error(e.response?.data?.message || t('role_requests.send_error'))
  } finally { roleRequestSaving.value = false }
}

const featureKeys = {
  admin: ['dashboard.feature_user_mgmt', 'dashboard.feature_orders', 'dashboard.feature_revenue', 'dashboard.feature_settings'],
  user: ['dashboard.feature_my_orders', 'dashboard.feature_wishlist', 'dashboard.feature_downloads', 'dashboard.feature_profile'],
  tester: ['dashboard.feature_tests', 'dashboard.feature_reports', 'dashboard.feature_bugs', 'dashboard.feature_test_plans'],
  designer: ['dashboard.feature_projects', 'dashboard.feature_assets', 'dashboard.feature_pending_review', 'dashboard.feature_portfolio'],
  industor: ['dashboard.feature_factories', 'dashboard.feature_production', 'dashboard.feature_inventory', 'dashboard.feature_supply'],
}

const roleConfig = {
  admin: {
    color: 'danger',
    icon: 'cil-shield-alt',
    gradient: 'linear-gradient(135deg, #e55353, #c91e1e)',
  },
  user: {
    color: 'primary',
    icon: 'cil-user',
    gradient: 'linear-gradient(135deg, #E88900, #7a0d00)',
  },
  tester: {
    color: 'warning',
    icon: 'cil-bug',
    gradient: 'linear-gradient(135deg, #f9b115, #d4950c)',
  },
  designer: {
    color: 'info',
    icon: 'cil-color-border',
    gradient: 'linear-gradient(135deg, #39f, #1a6bcc)',
  },
  industor: {
    color: 'success',
    icon: 'cil-industry',
    gradient: 'linear-gradient(135deg, #2eb85c, #1a7a3d)',
  },
}

const role = computed(() => authStore.userRole || 'user')
let roleRequestFetchSequence = 0

async function loadRoleRequest() {
  const sequence = ++roleRequestFetchSequence
  roleRequestLoadFailed.value = false

  const userId = authStore.user?.id ?? null
  if (roleRequestOwnerId.value !== userId) {
    roleRequest.value = null
    roleRequestOwnerId.value = userId
  }

  if (!authStore.isAuthenticated || role.value !== 'user') {
    roleRequestLoaded.value = true
    return
  }

  try {
    const { data } = await api.get('/api/role-change-requests/me')
    if (sequence === roleRequestFetchSequence) roleRequest.value = data.request || null
  } catch (_) {
    if (sequence === roleRequestFetchSequence) roleRequestLoadFailed.value = true
  } finally {
    if (sequence === roleRequestFetchSequence) roleRequestLoaded.value = true
  }
}

const config = computed(() => roleConfig[role.value] || roleConfig.user)
const dashboardTitle = computed(() => `dashboard.role_${role.value}`)
const features = computed(() => (featureKeys[role.value] || featureKeys.user).map(k => t(k)))

const productImage = (product) => {
  const img = product.images?.[0]
  if (img && img.image_url) {
    return imageUrl(img.image_url)
  }
  return null
}

const formatPrice = formatProductPrice

function youtubeEmbedUrl(url) {
  if (!url) return null
  let match = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]{11})/)
  if (match) return `https://www.youtube.com/embed/${match[1]}?autoplay=1&mute=1&loop=1&playlist=${match[1]}&controls=0&showinfo=0&modestbranding=1&rel=0&iv_load_policy=3&fs=0&cc_load_policy=0&disablekb=1&playsinline=1&color=white&quality=hd`
  return null
}

function isDirectVideo(url) {
  return url && /\.(mp4|webm|ogg)(\?|$)/i.test(url)
}

async function addToCart(product) {
  try {
    await cart.addItem(product.id, 1)
    toast.success(t('dashboard.added_to_cart', { name: product.name }))
  } catch (e) {
    toast.error(e.response?.data?.message || t('dashboard.add_to_cart_failed'))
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
  router.push(`/products/${product.slug}`)
}

onMounted(async () => {
  if (authStore.isAuthenticated) {
    try {
      const { data: currentUser } = await api.get('/api/me')
      authStore.persistUser(currentUser)
    } catch (_) {}
    await loadRoleRequest()
  }

  try {
    const { data } = await api.get('/api/products', { params: { page: 1 } })
    const items = data.data || []
    storeProducts.value = items
    featuredProducts.value = items.slice(0, 4)
  } catch (_) {}
  try {
    const { data } = await api.get('/api/hero-images')
    heroImages.value = data
  } catch (_) {}
  try {
    const { data } = await api.get('/api/main-categories')
    mainCategories.value = (Array.isArray(data) ? data : (data?.data || [])).slice(0, 6)
  } catch (_) {}
  notifInitialTimer = setTimeout(() => {
    addDummyPurchase()
    notifInterval = setInterval(addDummyPurchase, 25000)
  }, 8000)

  if (!authStore.isAuthenticated) {
    loading.value = false
    return
  }
  try {
    const endpoint = `/api/${role.value}/dashboard`
    const { data } = await api.get(endpoint)
    dashboardData.value = data
  } catch (e) {
    error.value = t('dashboard.load_error')
  } finally {
    loading.value = false
  }
})

onUnmounted(() => {
  clearTimeout(notifInitialTimer)
  clearInterval(notifInterval)
  notifTimers.forEach(clearTimeout)
  notifTimers.clear()
})

const dummyUsers = ['Ahmed', 'Mariam', 'Omar', 'Nour', 'Khaled', 'Laila', 'Youssef', 'Sara', 'Adam', 'Huda', 'Ali', 'Rana']
const fallbackProducts = [
  { name: 'Tribal Symmetry Digital', price_egp: 299 },
  { name: 'Fluid Contours Digital', price_egp: 399 },
  { name: 'Islamic Trio Digital', price_egp: 499 },
  { name: 'Timber River', price_egp: 550 },
  { name: 'Islamic Trio', price_egp: 599 },
  { name: 'Sunrise Ridge', price_egp: 699 },
  { name: 'Kaaba Sanctuary', price_egp: 799 },
  { name: 'Tribal Symmetry', price_egp: 899 },
  { name: 'Monstera Deliciosa', price_egp: 999 },
]
const notifications = ref([])
let notifId = 0
let lastProductName = ''
let notifInitialTimer
let notifInterval
const notifTimers = new Set()

function formatNotifPrice(egp) {
  const rounded = Math.round(Number(egp) || 0)
  return locale.value === 'ar' ? `${rounded} ج.م` : `${rounded} EGP`
}

function addDummyPurchase() {
  const user = dummyUsers[Math.floor(Math.random() * dummyUsers.length)]
  const priced = storeProducts.value.filter(p => parseFloat(p.price_egp) > 0)
  const affordable = priced.filter(p => parseFloat(p.price_egp) <= 1200)
  const pool = affordable.length ? affordable : (priced.length ? priced : fallbackProducts)
  const candidates = pool.length > 1 ? pool.filter(p => p.name !== lastProductName) : pool
  const picked = candidates[Math.floor(Math.random() * candidates.length)]
  lastProductName = picked.name

  const id = ++notifId
  const amount = parseFloat(picked.price_egp)
  notifications.value = [{ id, user, product: picked.name, amount }]
  const timer = setTimeout(() => {
    notifications.value = notifications.value.filter(n => n.id !== id)
    notifTimers.delete(timer)
  }, 8000)
  notifTimers.add(timer)
}
</script>

<template>
  <div class="dashboard-page">
    <!-- Guest welcome -->
    <div v-if="!authStore.isAuthenticated" class="guest-welcome">
      <div class="hero-section text-center">
        <div class="hero-bg-shapes">
          <template v-for="(media, mediaIdx) in heroImages" :key="media.id">
            <iframe
              v-if="media.media_type === 'video' && youtubeEmbedUrl(media.video_url)"
              :src="youtubeEmbedUrl(media.video_url)"
              class="hero-bg-img hero-bg-video"
              frameborder="0"
              allow="autoplay; encrypted-media"
              allowfullscreen
            ></iframe>
            <video
              v-else-if="media.media_type === 'video' && isDirectVideo(media.video_url)"
              :src="media.video_url"
              class="hero-bg-img"
              autoplay
              loop
              muted
              playsinline
            ></video>
            <img
              v-else-if="media.media_type === 'image'"
              :src="thumbImageUrl(media)"
              :srcset="imageSrcSet(media)"
              sizes="(max-width: 992px) 100vw, 1200px"
              class="hero-bg-img"
              :loading="mediaIdx === 0 ? 'eager' : 'lazy'"
              :fetchpriority="mediaIdx === 0 ? 'high' : 'auto'"
              :alt="media.alt_text || ''"
            />
          </template>
          <div class="hero-overlay"></div>
          <span class="shape shape-1"></span>
          <span class="shape shape-2"></span>
          <span class="shape shape-3"></span>
        </div>
        <div class="hero-content">
          <div class="hero-icon-wrapper mb-4">
            <!-- <CIcon icon="cil-industry" size="5xl" class="hero-icon" /> -->
          </div>
          <h1 class="hero-title display-4 fw-bold mb-2">
            {{ $t('dashboard.welcome') }}
          </h1>
          <p class="hero-subtitle-pill mx-auto mb-4">
            {{
              locale === 'ar'
                ? 'أثاث خشب وحديد مصنوع بعناية للمنازل والمكاتب — تصميمات عصرية، خامات قوية، وتشطيب يليق بمساحتك.'
                : 'Wood and metal furniture crafted for homes and offices — modern designs, durable materials, and finishes that elevate your space.'
            }}
          </p>
          <div class="hero-actions d-flex justify-content-center gap-3 mb-4 flex-wrap">
            <RouterLink to="/products">
              <CButton color="primary" size="lg" class="btn-hero-primary">
                <CIcon icon="cil-grid" class="me-2" />{{ $t('dashboard.browse_products') }}
              </CButton>
            </RouterLink>
            <RouterLink to="/space-preview">
              <CButton color="success" size="lg" class="btn-hero-space">
                <CIcon icon="cil-3d" class="me-2" />{{ locale === 'ar' ? 'عاين الأثاث في مساحتك' : 'Preview Furniture In Your Space' }}
              </CButton>
            </RouterLink>
            <RouterLink :to="{ path: '/pages/register', query: { role: 'industor', redirect: '/tickets/create' } }">
              <CButton color="outline-primary" size="lg" class="btn-hero-outline">
                <CIcon icon="cil-industry" class="me-2" />{{ locale === 'ar' ? 'اطلب أثاث مخصص' : 'Request Custom Furniture' }}
              </CButton>
            </RouterLink>
            <RouterLink :to="{ path: '/pages/register', query: { role: 'designer', redirect: '/designer/products/create' } }">
              <CButton color="outline-primary" size="lg" class="btn-hero-designer">
                <CIcon icon="cil-color-border" class="me-2" />{{ locale === 'ar' ? 'اعرض منتجاتك' : 'Sell Your Products' }}
              </CButton>
            </RouterLink>
          </div>
        </div>
      </div>

      <!-- Store Trust Strip -->
      <div class="sahl-trust-strip mt-4">
        <div class="sahl-trust-item">
          <div class="sahl-trust-icon"><CIcon icon="cil-layers" /></div>
          <div>
            <strong>{{ locale === 'ar' ? 'خامات خشب وحديد مختارة' : 'Selected Wood & Metal' }}</strong>
            <span>{{ locale === 'ar' ? 'جودة تصنيع تدوم لسنوات' : 'Built to last with quality materials' }}</span>
          </div>
        </div>
        <div class="sahl-trust-item">
          <div class="sahl-trust-icon"><CIcon icon="cil-truck" /></div>
          <div>
            <strong>{{ locale === 'ar' ? 'توصيل آمن وسريع' : 'Safe & Fast Delivery' }}</strong>
            <span>{{ locale === 'ar' ? 'شحن وتغليف يحمي الأثاث حتى بابك' : 'Protected shipping to your doorstep' }}</span>
          </div>
        </div>
        <div class="sahl-trust-item">
          <div class="sahl-trust-icon"><CIcon icon="cil-shield-alt" /></div>
          <div>
            <strong>{{ locale === 'ar' ? 'دفع آمن 100%' : '100% Secure Checkout' }}</strong>
            <span>{{ locale === 'ar' ? 'وسائل دفع إلكترونية موثّقة' : 'Trusted payment gateways' }}</span>
          </div>
        </div>
        <div class="sahl-trust-item">
          <div class="sahl-trust-icon"><CIcon icon="cil-speech" /></div>
          <div>
            <strong>{{ locale === 'ar' ? 'دعم ومساعدة مباشرة' : 'Direct Support' }}</strong>
            <span>{{ locale === 'ar' ? 'نساعدك في اختيار الأثاث المناسب' : 'Help choosing the right furniture' }}</span>
          </div>
        </div>
      </div>

      <!-- Categories Showcase -->
      <!-- Furniture Collections -->
      <section class="sahl-pathways-section mt-5">
        <div class="text-center mb-4">
          <span class="sahl-section-eyebrow">
            {{ locale === 'ar' ? 'حلول أثاث لكل مساحة' : 'FURNITURE FOR EVERY SPACE' }}
          </span>
          <h2 class="sahl-section-heading mt-2 mb-2">
            {{ locale === 'ar' ? 'اختر ما يناسب مساحتك' : 'Find the Right Furniture for Your Space' }}
          </h2>
          <p class="text-body-secondary mx-auto mb-0" style="max-width: 660px;">
            {{
              locale === 'ar'
                ? 'سواء كنت تجهز منزلك، مكتبك، أو مشروعك — نوفر لك أثاث خشب وحديد عملي بتصميم عصري وجودة عالية.'
                : 'Whether you are furnishing a home, office, or business project — we offer practical wood and metal furniture with modern design and solid quality.'
            }}
          </p>
        </div>
        <CRow class="g-4">
          <CCol md="4">
            <div class="sahl-path-card sahl-path-factory h-100">
              <div class="sahl-path-icon-wrap">
                <CIcon icon="cil-layers" size="xl" />
              </div>
              <span class="sahl-path-badge">{{ locale === 'ar' ? 'أثاث منزلي' : 'Home Furniture' }}</span>
              <h4 class="sahl-path-title mt-2">
                {{ locale === 'ar' ? 'خشب دافئ ولمسة عصرية لمنزلك' : 'Warm Wood with a Modern Touch' }}
              </h4>
              <p class="sahl-path-desc">
                {{
                  locale === 'ar'
                    ? 'قطع أثاث خشبية عملية وأنيقة لغرف المعيشة، السفرة، وغرف النوم — مصممة لتمنح بيتك راحة وشخصية.'
                    : 'Practical and elegant wooden pieces for living rooms, dining areas, and bedrooms — designed to bring comfort and character to your home.'
                }}
              </p>
              <ul class="sahl-path-points">
                <li>{{ locale === 'ar' ? 'خشب طبيعي وMDF بتشطيبات متعددة' : 'Natural wood and MDF with multiple finishes' }}</li>
                <li>{{ locale === 'ar' ? 'تصميمات عصرية تناسب المساحات المختلفة' : 'Modern designs for different spaces' }}</li>
                <li>{{ locale === 'ar' ? 'تفاصيل عملية للاستخدام اليومي' : 'Practical details for everyday use' }}</li>
              </ul>
              <div class="sahl-path-actions mt-auto pt-3 d-flex flex-wrap gap-2">
                <RouterLink to="/products" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                  {{ locale === 'ar' ? 'تسوق الأثاث المنزلي' : 'Shop Home Furniture' }}
                </RouterLink>
              </div>
            </div>
          </CCol>

          <CCol md="4">
            <div class="sahl-path-card sahl-path-designer h-100">
              <div class="sahl-path-icon-wrap">
                <CIcon icon="cil-briefcase" size="xl" />
              </div>
              <span class="sahl-path-badge">{{ locale === 'ar' ? 'أثاث مكتبي' : 'Office Furniture' }}</span>
              <h4 class="sahl-path-title mt-2">
                {{ locale === 'ar' ? 'مكاتب ومساحات عمل عملية' : 'Practical Desks & Workspaces' }}
              </h4>
              <p class="sahl-path-desc">
                {{
                  locale === 'ar'
                    ? 'أثاث مكتبي يجمع بين المتانة والشكل الاحترافي — مكاتب، وحدات تخزين، ومحطات عمل تناسب الشركات والمكاتب المنزلية.'
                    : 'Office furniture that combines durability and a professional look — desks, storage units, and workstations for companies and home offices.'
                }}
              </p>
              <ul class="sahl-path-points">
                <li>{{ locale === 'ar' ? 'حلول مناسبة للمكاتب والشركات' : 'Solutions for offices and businesses' }}</li>
                <li>{{ locale === 'ar' ? 'تصميمات عملية تزيد الإنتاجية' : 'Functional designs that boost productivity' }}</li>
                <li>{{ locale === 'ar' ? 'خامات قوية تتحمل الاستخدام المكثف' : 'Strong materials for heavy daily use' }}</li>
              </ul>
              <div class="sahl-path-actions mt-auto pt-3 d-flex flex-wrap gap-2">
                <RouterLink to="/products" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                  {{ locale === 'ar' ? 'تسوق الأثاث المكتبي' : 'Shop Office Furniture' }}
                </RouterLink>
              </div>
            </div>
          </CCol>

          <CCol md="4">
            <div class="sahl-path-card sahl-path-shop h-100">
              <div class="sahl-path-icon-wrap">
                <CIcon icon="cil-industry" size="xl" />
              </div>
              <span class="sahl-path-badge">{{ locale === 'ar' ? 'خشب وحديد' : 'Wood & Metal' }}</span>
              <h4 class="sahl-path-title mt-2">
                {{ locale === 'ar' ? 'قطع مميزة بدمج الخشب والحديد' : 'Distinctive Wood & Iron Pieces' }}
              </h4>
              <p class="sahl-path-desc">
                {{
                  locale === 'ar'
                    ? 'تصميمات تجمع بين جمال الخشب وقوة الحديد — مثالية للديكور الصناعي العصري، والمساحات التي تحتاج شخصية واضحة.'
                    : 'Designs that combine the warmth of wood with the strength of iron — perfect for modern industrial style and spaces that need a bold character.'
                }}
              </p>
              <ul class="sahl-path-points">
                <li>{{ locale === 'ar' ? 'هياكل حديد متينة مع أسطح خشبية' : 'Sturdy iron frames with wooden tops' }}</li>
                <li>{{ locale === 'ar' ? 'مناسب للمنازل والكافيهات والمكاتب' : 'Great for homes, cafes, and offices' }}</li>
                <li>{{ locale === 'ar' ? 'تصنيع حسب المقاس والطلب' : 'Made to order in custom sizes' }}</li>
              </ul>
              <div class="sahl-path-actions mt-auto pt-3 d-flex flex-wrap gap-2">
                <RouterLink :to="{ path: '/pages/register', query: { role: 'industor', redirect: '/tickets/create' } }" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                  {{ locale === 'ar' ? 'اطلب قطعة مخصصة' : 'Request Custom Piece' }}
                </RouterLink>
              </div>
            </div>
          </CCol>
        </CRow>
      </section>

      <div v-if="mainCategories.length" class="sahl-home-categories mt-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h3 class="h4 fw-bold mb-0">{{ locale === 'ar' ? 'تصفح حسب القسم' : 'Shop by Category' }}</h3>
          <RouterLink to="/main-categories" class="text-decoration-none fw-semibold small">
            {{ $t('dashboard.view_all') }}
          </RouterLink>
        </div>
        <CRow class="g-3">
          <CCol v-for="cat in mainCategories" :key="cat.id" xs="6" md="4" lg="2">
            <RouterLink :to="`/main-categories/${cat.slug}`" class="sahl-cat-tile text-decoration-none">
              <div class="sahl-cat-tile-img">
                <img v-if="cat.image_url" :src="imageUrl(cat.image_url)" :alt="cat.name" loading="lazy" />
                <div v-else class="sahl-cat-tile-placeholder"><CIcon icon="cil-applications" size="xl" /></div>
              </div>
              <div class="sahl-cat-tile-name">{{ cat.name }}</div>
            </RouterLink>
          </CCol>
        </CRow>
      </div>

      <div class="featured-products-container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h2 class="fw-bold mb-0 fs-5">
            <CIcon icon="cil-star" class="me-2 text-primary" />{{ $t('dashboard.featured_products') }}
          </h2>
          <RouterLink to="/products">
            <CButton color="primary" variant="outline" size="sm" class="rounded-pill">
              {{ $t('dashboard.view_all') }} <CIcon icon="cil-arrow-right" class="ms-1" />
            </CButton>
          </RouterLink>
        </div>
        <CRow v-if="featuredProducts.length" class="g-3">
          <CCol v-for="product in featuredProducts" :key="product.id" sm="6" lg="3">
            <CCard class="featured-product-card h-100">
              <RouterLink to="/products">
                <div class="product-img-wrapper">
                  <img
                    v-if="productImage(product)"
                    :src="thumbImageUrl(product.images?.[0])"
                    :srcset="imageSrcSet(product.images?.[0])"
                    sizes="(max-width: 575px) 92vw, (max-width: 991px) 46vw, 23vw"
                    :alt="product.name"
                    class="product-img"
                    loading="lazy"
                    width="320"
                    height="160"
                  />
                  <div v-else class="product-img-fallback">
                    <CIcon :icon="product.product_type === 'digital' ? 'cil-cloud-download' : 'cil-box'" size="2xl" class="text-body-secondary" />
                  </div>
                  <div class="product-badges">
                    <span class="badge-type" :class="'badge-' + (product.product_type || 'physical')">
                      {{ $t('products.' + (product.product_type || 'physical')) }}
                    </span>
                  </div>
                  <div class="product-overlay">
                    <CButton color="light" size="sm" class="overlay-btn">
                      <svg class="sahl-action-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg> {{ $t('products.view') }}
                    </CButton>
                    <CButton color="light" size="sm" class="overlay-btn" :title="$t('products.share')" @click.stop="shareProduct(product)">
                      <svg class="sahl-share-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                    </CButton>
                    <CButton color="primary" size="sm" class="overlay-btn" @click.stop="addToCart(product)">
                      <CIcon icon="cil-cart" class="me-1" />{{ $t('products.add_to_cart') }}
                    </CButton>
                  </div>
                </div>
              </RouterLink>
              <CCardBody class="d-flex flex-column">
                <RouterLink to="/products">
                  <h3 class="product-name mb-1 fs-6">{{ product.name }}</h3>
                </RouterLink>
                <p class="product-desc text-body-secondary small flex-grow-1 mb-2">
                  {{ product.description?.slice(0, 60) || '' }}{{ product.description?.length > 60 ? '...' : '' }}
                </p>
                <div class="d-flex align-items-center justify-content-between mt-auto">
                  <span class="product-price fw-bold">{{ formatPrice(product) }}</span>
                  <div class="d-flex align-items-center gap-2">
                    <span class="type-dot-sm" :class="product.product_type || 'physical'"></span>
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
                </div>
              </CCardBody>
            </CCard>
          </CCol>
        </CRow>
        <CRow v-else class="g-3">
          <CCol v-for="n in 4" :key="'skeleton-' + n" sm="6" lg="3">
            <CCard class="featured-product-card h-100 skeleton-card">
              <div class="skeleton-img"></div>
              <CCardBody>
                <div class="skeleton-line skeleton-line-title"></div>
                <div class="skeleton-line skeleton-line-text"></div>
                <div class="skeleton-line skeleton-line-short"></div>
              </CCardBody>
            </CCard>
          </CCol>
        </CRow>
      </div>
      <!-- How it works -->
      <section class="sahl-how-section mt-5 mb-4">
        <div class="text-center mb-4">
          <span class="sahl-section-eyebrow">
            {{ locale === 'ar' ? 'خطوات بسيطة وواضحة' : 'SIMPLE & CLEAR' }}
          </span>
          <h2 class="sahl-section-heading mt-2 mb-0">
            {{ locale === 'ar' ? 'كيف تطلب أثاثك من Sahl Space؟' : 'How to Order Your Furniture' }}
          </h2>
        </div>
        <CRow class="g-3">
          <CCol sm="6" lg="3">
            <div class="sahl-how-step h-100">
              <div class="sahl-how-num">01</div>
              <h5 class="fw-bold mb-2">{{ locale === 'ar' ? 'اختر القطعة المناسبة' : 'Choose Your Piece' }}</h5>
              <p class="small text-body-secondary mb-0">
                {{ locale === 'ar' ? 'تصفح أثاث المنزل والمكتب والقطع المصنوعة من الخشب والحديد، أو اطلب قطعة مخصصة حسب مقاسك.' : 'Browse home and office furniture made from wood and metal, or request a custom piece to your size.' }}
              </p>
            </div>
          </CCol>
          <CCol sm="6" lg="3">
            <div class="sahl-how-step h-100">
              <div class="sahl-how-num">02</div>
              <h5 class="fw-bold mb-2">{{ locale === 'ar' ? 'راجع الخامة والمقاس' : 'Review Material & Size' }}</h5>
              <p class="small text-body-secondary mb-0">
                {{ locale === 'ar' ? 'اطلع على تفاصيل الخشب أو الحديد، المقاسات، والتشطيب لتختار ما يناسب مساحتك واحتياجك.' : 'Check wood or metal details, dimensions, and finish to pick what fits your space and needs.' }}
              </p>
            </div>
          </CCol>
          <CCol sm="6" lg="3">
            <div class="sahl-how-step h-100">
              <div class="sahl-how-num">03</div>
              <h5 class="fw-bold mb-2">{{ locale === 'ar' ? 'أكّد الطلب والدفع' : 'Confirm & Pay Securely' }}</h5>
              <p class="small text-body-secondary mb-0">
                {{ locale === 'ar' ? 'أضف القطعة للسلة وأكمل الطلب بوسيلة دفع آمنة مع متابعة واضحة لحالة طلبك.' : 'Add the piece to your cart and checkout securely with clear order tracking.' }}
              </p>
            </div>
          </CCol>
          <CCol sm="6" lg="3">
            <div class="sahl-how-step h-100">
              <div class="sahl-how-num">04</div>
              <h5 class="fw-bold mb-2">{{ locale === 'ar' ? 'استلم أثاثك بأمان' : 'Receive Your Furniture' }}</h5>
              <p class="small text-body-secondary mb-0">
                {{ locale === 'ar' ? 'نجهّز طلبك بتغليف آمن ونوصله حتى بابك، جاهز للاستخدام في منزلك أو مكتبك.' : 'We pack your order safely and deliver it to your door, ready for your home or office.' }}
              </p>
            </div>
          </CCol>
        </CRow>
      </section>
    </div>

    <!-- Authenticated dashboard -->
    <template v-if="authStore.isAuthenticated">
      <div class="auth-dashboard-header mb-4">
        <div class="d-flex align-items-center gap-3 mb-2">
          <div class="role-icon-wrapper" :style="{ background: config.gradient }">
            <CIcon :icon="config.icon" size="xl" />
          </div>
          <div>
            <h2 class="mb-1 fw-bold fs-5">{{ $t(dashboardTitle) }}</h2>
            <p class="text-body-secondary mb-0">
              {{ $t('dashboard.welcome_back') }}, <strong>{{ authStore.userName }}</strong>
              <span class="mx-2">|</span>
              <span class="small">{{ authStore.userEmail }}</span>
            </p>
          </div>
        </div>
      </div>

      <CCard v-if="role === 'user' && roleRequestLoaded && (!roleRequest || roleRequest.status === 'pending')" class="role-upgrade-card mb-4 border-0 shadow-sm">
        <CCardBody class="role-upgrade-body p-4 p-lg-5">
          <div class="role-upgrade-layout">
            <div class="role-upgrade-copy">
              <div class="role-upgrade-eyebrow"><span class="role-upgrade-eyebrow-icon"><CIcon icon="cil-star" /></span>{{ $t('role_requests.eyebrow') }}</div>
              <h3 class="role-upgrade-title">{{ $t('role_requests.dashboard_title') }}</h3>
              <p class="role-upgrade-description">{{ $t('role_requests.dashboard_desc') }}</p>
              <div class="role-upgrade-trust"><CIcon icon="cil-shield-alt" />{{ $t('role_requests.review_note') }}</div>
            </div>
            <div class="role-upgrade-action">
              <template v-if="!roleRequest || roleRequest.status !== 'pending'">
                <div v-if="roleRequest" class="role-result-note" :class="`is-${roleRequest.status}`">
                  <CBadge :color="roleRequest.status === 'approved' ? 'success' : 'danger'">{{ $t(`role_requests.${roleRequest.status}`) }}</CBadge>
                  <span>{{ roleRequest.status === 'approved' ? $t('role_requests.approved_message') : (roleRequest.review_note || $t('role_requests.rejected_message')) }}</span>
                </div>
                <div class="role-choice-grid">
                  <button type="button" class="role-choice" :class="{ selected: roleRequestChoice === 'designer' }" :aria-pressed="roleRequestChoice === 'designer'" @click="roleRequestChoice = 'designer'">
                    <span class="role-choice-icon designer"><CIcon icon="cil-color-border" /></span>
                    <span class="role-choice-copy"><strong>{{ $t('role_requests.designer') }}</strong><small>{{ $t('role_requests.designer_desc') }}</small></span>
                    <CIcon :icon="roleRequestChoice === 'designer' ? 'cil-check-circle' : 'cil-circle'" class="role-choice-check" />
                  </button>
                  <button type="button" class="role-choice" :class="{ selected: roleRequestChoice === 'industor' }" :aria-pressed="roleRequestChoice === 'industor'" @click="roleRequestChoice = 'industor'">
                    <span class="role-choice-icon industor"><CIcon icon="cil-industry" /></span>
                    <span class="role-choice-copy"><strong>{{ $t('role_requests.industor') }}</strong><small>{{ $t('role_requests.industor_desc') }}</small></span>
                    <CIcon :icon="roleRequestChoice === 'industor' ? 'cil-check-circle' : 'cil-circle'" class="role-choice-check" />
                  </button>
                </div>
                <CButton color="primary" class="role-upgrade-submit w-100" :disabled="roleRequestSaving" @click="submitRoleRequest"><CSpinner v-if="roleRequestSaving" size="sm" class="me-2" /><CIcon v-else icon="cil-send" class="me-2" />{{ $t('role_requests.request_button') }}</CButton>
              </template>
              <div v-else class="role-pending-panel">
                <span class="role-pending-icon"><CIcon icon="cil-clock" /></span>
                <div><div class="role-pending-heading">{{ $t('role_requests.pending') }}</div><div class="role-pending-copy">{{ $t('role_requests.pending_message', { role: roleRequest.requested_role === 'designer' ? $t('role_requests.designer') : $t('role_requests.industor') }) }}</div></div>
              </div>
            </div>
          </div>
        </CCardBody>
      </CCard>
      <CAlert v-else-if="role === 'user' && roleRequestLoadFailed" color="warning" class="mb-4 rounded-3">
        {{ $t('role_requests.status_error') }}
      </CAlert>

      <CRow class="g-4 mb-4">
        <CCol v-for="(feature, idx) in features" :key="idx" sm="6" lg="3">
          <CCard class="feature-card h-100" :style="{ '--card-delay': idx * 100 + 'ms' }">
            <CCardBody class="text-center d-flex flex-column align-items-center justify-content-center py-4">
              <div class="feature-icon-wrapper mb-3" :style="{ background: config.gradient }">
                <CIcon icon="cil-star" size="lg" />
              </div>
              <h3 class="fw-semibold fs-6">{{ feature }}</h3>
              <p class="small text-body-secondary mb-0 text-capitalize">{{ $t('dashboard.role_label', { role }) }}</p>
            </CCardBody>
          </CCard>
        </CCol>
      </CRow>

      <CCard v-if="dashboardData" class="dashboard-stats-card mb-4">
        <CCardHeader class="fw-semibold">
          <CIcon icon="cil-graph" class="me-2" />{{ dashboardData.message }}
        </CCardHeader>
        <CCardBody>
          <CRow class="g-3">
            <CCol v-for="(value, key) in dashboardData.stats" :key="key" sm="6" md="4" lg="3">
              <div class="stat-item" :style="{ '--stat-color': config.gradient }">
                <div class="stat-label text-body-secondary small text-capitalize">{{ key.replace(/_/g, ' ') }}</div>
                <div class="stat-value fw-bold">{{ value }}</div>
              </div>
            </CCol>
          </CRow>
        </CCardBody>
      </CCard>

      <CCard v-else-if="!loading" class="mb-4">
        <CCardBody>
          <p class="text-body-secondary mb-0">{{ error || $t('dashboard.no_data') }}</p>
        </CCardBody>
      </CCard>

      <div v-if="loading" class="text-center dashboard-loading-placeholder py-5">
        <CSpinner color="primary" />
        <p class="mt-2 text-body-secondary">{{ $t('dashboard.loading') }}</p>
      </div>
    </template>



    <!-- Purchase notifications -->
    <Teleport to="body">
    <div class="notification-stack">
      <TransitionGroup name="notif">
        <div
          v-for="n in notifications"
          :key="n.id"
          class="purchase-notif sahl-purchase-toast"
        >
          <div class="notif-avatar">
            <span>{{ n.user[0] }}</span>
            <span class="notif-live-dot" aria-hidden="true"></span>
          </div>
          <div class="notif-body">
            <p class="notif-text">
              <strong>{{ n.user }}</strong>
              <span class="notif-action">{{ $t('dashboard.purchased') }}</span>
              <strong class="notif-product-name">{{ n.product }}</strong>
            </p>
            <div class="notif-meta-row">
              <span class="notif-price">
                <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                {{ formatNotifPrice(n.amount) }}
              </span>
              <span class="notif-time">{{ locale === 'ar' ? 'منذ لحظات' : 'Just now' }}</span>
            </div>
          </div>
          <span class="notif-progress" aria-hidden="true"></span>
        </div>
      </TransitionGroup>
    </div>
    </Teleport>
  </div>
</template>

<style scoped>
.role-upgrade-card {
  position: relative;
  overflow: hidden;
  border-radius: 22px;
  background: var(--cui-card-bg, #fff);
  box-shadow: 0 14px 40px rgba(58, 38, 32, .08) !important;
}
.role-upgrade-card::before {
  position: absolute;
  inset: 0 auto 0 0;
  width: 5px;
  background: linear-gradient(180deg, #d52b19, #761000);
  content: '';
}
:dir(rtl) .role-upgrade-card::before { inset: 0 0 0 auto; }
.role-upgrade-body { position: relative; z-index: 1; }
.role-upgrade-layout { display: grid; grid-template-columns: minmax(0, 1fr) minmax(320px, .92fr); align-items: center; gap: clamp(28px, 5vw, 72px); }
.role-upgrade-copy { max-width: 580px; }
.role-upgrade-eyebrow { display: inline-flex; align-items: center; gap: 9px; margin-bottom: 15px; color: #a91a0b; font-size: .73rem; font-weight: 800; letter-spacing: .075em; text-transform: uppercase; }
.role-upgrade-eyebrow-icon { display: grid; width: 28px; height: 28px; place-items: center; border: 1px solid rgba(232, 137, 0, .13); border-radius: 9px; background: rgba(232, 137, 0, .07); }
.role-upgrade-title { max-width: 540px; margin: 0 0 12px; font-size: clamp(1.45rem, 2.5vw, 2rem); font-weight: 750; letter-spacing: -.035em; line-height: 1.2; }
.role-upgrade-description { max-width: 540px; margin: 0; color: var(--cui-secondary-color); font-size: .98rem; line-height: 1.7; }
.role-upgrade-trust { display: flex; align-items: center; gap: 7px; margin-top: 21px; color: var(--cui-secondary-color); font-size: .78rem; }
.role-upgrade-trust :deep(svg) { color: #2a8b59; }
.role-upgrade-action { min-width: 0; }
.role-choice-grid { display: grid; gap: 10px; }
.role-choice { display: flex; width: 100%; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid var(--cui-border-color, #e8e5e3); border-radius: 13px; background: var(--cui-body-bg, #fff); color: var(--cui-body-color); text-align: start; transition: border-color .18s ease, box-shadow .18s ease, background .18s ease, transform .18s ease; }
.role-choice:hover { transform: translateY(-1px); border-color: rgba(232, 137, 0, .38); }
.role-choice.selected { border-color: #E88900; background: rgba(232, 137, 0, .035); box-shadow: 0 0 0 3px rgba(232, 137, 0, .07); }
.role-choice-icon { display: grid; width: 40px; height: 40px; flex: 0 0 auto; place-items: center; border-radius: 12px; font-size: 1.08rem; }
.role-choice-icon.designer { background: #eaf3ff; color: #2676ca; }
.role-choice-icon.industor { background: #eaf7ef; color: #278650; }
.role-choice-copy { display: grid; flex: 1; gap: 2px; }
.role-choice-copy strong { font-size: .91rem; font-weight: 700; }
.role-choice-copy small { color: var(--cui-secondary-color); font-size: .75rem; line-height: 1.45; }
.role-choice-check { color: var(--cui-secondary-color); font-size: 1rem; }
.role-choice.selected .role-choice-check { color: #E88900; }
.role-upgrade-submit { min-height: 44px; margin-top: 13px; border: 0; border-radius: 11px; background: linear-gradient(105deg, #bd1d0d, #8e1305); box-shadow: 0 6px 15px rgba(151, 24, 10, .2); font-weight: 700; }
.role-upgrade-submit:hover { background: linear-gradient(105deg, #a7190b, #761000); }
.role-result-note { display: flex; align-items: flex-start; gap: 9px; margin-bottom: 12px; color: var(--cui-secondary-color); font-size: .78rem; line-height: 1.5; }
.role-result-note :deep(.badge) { flex: 0 0 auto; }
.role-pending-panel { display: flex; align-items: flex-start; gap: 13px; padding: 18px; border: 1px solid rgba(211, 148, 18, .2); border-radius: 15px; background: linear-gradient(135deg, rgba(255, 193, 7, .11), rgba(255, 193, 7, .035)); }
.role-pending-icon { display: grid; width: 40px; height: 40px; flex: 0 0 auto; place-items: center; border-radius: 12px; background: rgba(211, 148, 18, .15); color: #a87506; font-size: 1.15rem; }
.role-pending-heading { margin: 1px 0 3px; font-size: .94rem; font-weight: 750; }
.role-pending-copy { color: var(--cui-secondary-color); font-size: .82rem; line-height: 1.55; }
@media (max-width: 991.98px) { .role-upgrade-layout { grid-template-columns: 1fr; gap: 25px; } .role-upgrade-copy { max-width: none; } }
@media (max-width: 575.98px) { .role-upgrade-card { border-radius: 17px; } .role-upgrade-body { padding: 22px !important; } .role-upgrade-description { font-size: .9rem; } .role-choice { gap: 10px; padding: 10px; } }
</style>
