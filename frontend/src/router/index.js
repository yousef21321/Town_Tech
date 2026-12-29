import { createRouter, createWebHistory } from 'vue-router'
import { locale, t } from '@/i18n'
import { initAuth, isLoggedIn, isAdmin, can, canAny, isSuperAdmin, permissions } from '@/stores/auth'
import { toastInfo, toastError } from '@/stores/ui'
import StoreLayout from '@/layouts/StoreLayout.vue'
import AdminLayout from '@/layouts/AdminLayout.vue'

const routes = [
  {
    path: '/',
    component: StoreLayout,
    children: [
      { path: '', name: 'home', component: () => import('@/pages/HomePage.vue') },
      { path: 'products', name: 'products', component: () => import('@/pages/CataloguePage.vue'), meta: { titleKey: 'nav.products' } },
      { path: 'category/:slug', name: 'category', component: () => import('@/pages/CataloguePage.vue') },
      { path: 'brand/:slug', name: 'brand', component: () => import('@/pages/CataloguePage.vue') },
      { path: 'product/:slug', name: 'product', component: () => import('@/pages/ProductPage.vue') },
      { path: 'builds', name: 'builds', component: () => import('@/pages/BuildsPage.vue'), meta: { titleKey: 'builds.title' } },
      { path: 'builds/:slug', name: 'build-detail', component: () => import('@/pages/BuildDetailPage.vue') },
      { path: 'build', name: 'builder', component: () => import('@/pages/BuilderPage.vue'), meta: { titleKey: 'build.title' } },
      { path: 'cart', name: 'cart', component: () => import('@/pages/CartPage.vue'), meta: { titleKey: 'cart.title' } },
      { path: 'checkout', name: 'checkout', component: () => import('@/pages/CheckoutPage.vue'), meta: { titleKey: 'checkout.title' } },
      { path: 'track', name: 'track-order', component: () => import('@/pages/TrackOrderPage.vue'), meta: { titleKey: 'track.title' } },
      { path: 'compare', name: 'compare', component: () => import('@/pages/ComparePage.vue'), meta: { titleKey: 'compare.title' } },
      { path: 'order-confirmation/:orderNumber', name: 'order-confirmation', component: () => import('@/pages/OrderConfirmationPage.vue'), meta: { titleKey: 'order.number' } },
      { path: 'login', name: 'login', component: () => import('@/pages/LoginPage.vue'), meta: { titleKey: 'auth.loginTitle' } },
      { path: 'forgot-password', name: 'forgot-password', component: () => import('@/pages/ForgotPasswordPage.vue'), meta: { titleKey: 'auth.resetRequestTitle' } },
      { path: 'reset-password', name: 'reset-password', component: () => import('@/pages/ResetPasswordPage.vue'), meta: { titleKey: 'auth.newPasswordTitle' } },
      { path: 'register', name: 'register', component: () => import('@/pages/RegisterPage.vue'), meta: { titleKey: 'auth.registerTitle' } },
      { path: 'account/orders', name: 'account-orders', component: () => import('@/pages/AccountOrdersPage.vue'), meta: { requiresAuth: true, titleKey: 'auth.ordersTitle' } },
      { path: 'account/orders/:id', name: 'account-order', component: () => import('@/pages/AccountOrderDetailPage.vue'), meta: { requiresAuth: true, titleKey: 'auth.orderDetails' } },
      { path: 'about', name: 'about', component: () => import('@/pages/StaticPage.vue'), meta: { staticKey: 'about', titleKey: 'static.aboutTitle' } },
      { path: 'contact', name: 'contact', component: () => import('@/pages/ContactPage.vue'), meta: { titleKey: 'static.contactTitle' } },
      { path: 'delivery-returns', name: 'delivery', component: () => import('@/pages/StaticPage.vue'), meta: { staticKey: 'delivery', titleKey: 'static.deliveryTitle' } },
      { path: 'warranty', name: 'warranty', component: () => import('@/pages/StaticPage.vue'), meta: { staticKey: 'warranty', titleKey: 'static.warrantyTitle' } },
      { path: ':pathMatch(.*)*', name: 'not-found', component: () => import('@/pages/NotFoundPage.vue'), meta: { titleKey: 'static.notFoundTitle' } },
    ],
  },
  {
    path: '/admin',
    component: AdminLayout,
    meta: { requiresAdmin: true },
    children: [
      { path: '', name: 'admin-dashboard', component: () => import('@/pages/admin/AdminDashboard.vue'), meta: { titleKey: 'admin.dashboard', requiresAdmin: true } },
      { path: 'products', name: 'admin-products', component: () => import('@/pages/admin/AdminProducts.vue'), meta: { titleKey: 'admin.products', requiresAdmin: true, permission: ['products.view', 'products.edit'] } },
      { path: 'products/new', name: 'admin-product-new', component: () => import('@/pages/admin/AdminProductForm.vue'), meta: { titleKey: 'admin.newProduct', requiresAdmin: true, permission: 'products.edit' } },
      { path: 'products/:id/edit', name: 'admin-product-edit', component: () => import('@/pages/admin/AdminProductForm.vue'), meta: { titleKey: 'admin.editProduct', requiresAdmin: true, permission: 'products.edit' } },
      { path: 'categories', name: 'admin-categories', component: () => import('@/pages/admin/AdminCategories.vue'), meta: { titleKey: 'admin.categories', requiresAdmin: true, permission: 'categories.manage' } },
      { path: 'brands', name: 'admin-brands', component: () => import('@/pages/admin/AdminBrands.vue'), meta: { titleKey: 'admin.brands', requiresAdmin: true, permission: 'brands.manage' } },
      { path: 'attributes', name: 'admin-attributes', component: () => import('@/pages/admin/AdminAttributes.vue'), meta: { titleKey: 'admin.attributes', requiresAdmin: true, permission: 'attributes.manage' } },
      { path: 'platforms', name: 'admin-platforms', component: () => import('@/pages/admin/AdminPlatforms.vue'), meta: { titleKey: 'admin.platforms', requiresAdmin: true, permission: 'platforms.manage' } },
      { path: 'builds', name: 'admin-builds', component: () => import('@/pages/admin/AdminBuilds.vue'), meta: { titleKey: 'admin.builds', requiresAdmin: true, permission: 'builds.manage' } },
      { path: 'builds/new', name: 'admin-build-new', component: () => import('@/pages/admin/AdminBuildEditor.vue'), meta: { titleKey: 'admin.newBuild', requiresAdmin: true, permission: 'builds.manage' } },
      { path: 'builds/:id/edit', name: 'admin-build-edit', component: () => import('@/pages/admin/AdminBuildEditor.vue'), meta: { titleKey: 'admin.editBuild', requiresAdmin: true, permission: 'builds.manage' } },
      { path: 'orders', name: 'admin-orders', component: () => import('@/pages/admin/AdminOrders.vue'), meta: { titleKey: 'admin.orders', requiresAdmin: true, permission: 'orders.view' } },
      { path: 'orders/:id', name: 'admin-order', component: () => import('@/pages/admin/AdminOrderDetail.vue'), meta: { titleKey: 'admin.orderDetail', requiresAdmin: true, permission: 'orders.view' } },
      { path: 'coupons', name: 'admin-coupons', component: () => import('@/pages/admin/AdminCoupons.vue'), meta: { titleKey: 'admin.coupons', requiresAdmin: true, permission: 'coupons.manage' } },
      { path: 'shipping-rates', name: 'admin-shipping', component: () => import('@/pages/admin/AdminShippingRates.vue'), meta: { titleKey: 'admin.shipping', requiresAdmin: true, permission: 'shipping.manage' } },
      { path: 'settings', name: 'admin-settings', component: () => import('@/pages/admin/AdminSettings.vue'), meta: { titleKey: 'admin.settings', requiresAdmin: true, permission: 'settings.manage' } },
      { path: 'back-in-stock', name: 'admin-back-in-stock', component: () => import('@/pages/admin/AdminBackInStock.vue'), meta: { titleKey: 'admin.stockRequests', requiresAdmin: true, permission: 'settings.manage' } },
      { path: 'users', name: 'admin-users', component: () => import('@/pages/admin/AdminUsers.vue'), meta: { titleKey: 'admin.users', requiresAdmin: true, permission: 'users.manage' } },
      { path: 'roles', name: 'admin-roles', component: () => import('@/pages/admin/AdminRoles.vue'), meta: { titleKey: 'admin.roles', requiresAdmin: true, permission: 'roles.manage' } },
    ],
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    if (to.hash) return { el: to.hash, behavior: 'smooth' }
    return { top: 0 }
  },
})

router.beforeEach(async (to) => {
  await initAuth()
  if (to.meta.requiresAuth && !isLoggedIn.value) {
    toastInfo(t('auth.loginRequired'))
    return { path: '/login', query: { redirect: to.fullPath } }
  }
  if (to.matched.some((r) => r.meta.requiresAdmin)) {
    if (!isLoggedIn.value) {
      toastInfo(t('auth.adminRequired'))
      return { path: '/login', query: { redirect: to.fullPath } }
    }
    if (!isAdmin.value) {
      toastError(t('auth.adminRequired'))
      return { path: '/' }
    }
  }
  if (to.name === 'admin-dashboard' && isAdmin.value && !isSuperAdmin.value) {
    const perms = permissions.value || []
    if (perms.length === 1) {
      const map = {
        'products.view': '/admin/products', 'products.edit': '/admin/products',
        'orders.view': '/admin/orders', 'orders.edit': '/admin/orders',
        'builds.manage': '/admin/builds', 'coupons.manage': '/admin/coupons',
        'users.manage': '/admin/users', 'roles.manage': '/admin/roles',
        'settings.manage': '/admin/settings', 'shipping.manage': '/admin/shipping-rates',
        'categories.manage': '/admin/categories', 'brands.manage': '/admin/brands',
        'attributes.manage': '/admin/attributes', 'platforms.manage': '/admin/platforms',
      }
      const dest = map[perms[0]]
      if (dest) return { path: dest }
    }
  }
  const perm = to.meta.permission
  if (perm) {
    const allowed = Array.isArray(perm) ? canAny(...perm) : can(perm)
    if (!allowed) {
      toastError('ليس لديك صلاحية للوصول لهذه الصفحة.')
      const perms = permissions.value || []
      const map = {
        'products.view': '/admin/products', 'products.edit': '/admin/products',
        'orders.view': '/admin/orders', 'orders.edit': '/admin/orders',
        'builds.manage': '/admin/builds', 'coupons.manage': '/admin/coupons',
        'users.manage': '/admin/users', 'roles.manage': '/admin/roles',
        'settings.manage': '/admin/settings', 'shipping.manage': '/admin/shipping-rates',
        'categories.manage': '/admin/categories', 'brands.manage': '/admin/brands',
        'attributes.manage': '/admin/attributes', 'platforms.manage': '/admin/platforms',
      }
      const fallback = perms.map(p => map[p]).find(Boolean)
      return { path: fallback || '/' }
    }
  }
  return true
})

router.afterEach((to) => {
  if (typeof document === 'undefined') return
  const brand = locale.value === 'en' ? 'Town Tech' : 'تاون تك'
  const key = to.meta.titleKey
  document.title = key ? `${t(key)} | ${brand}` : (to.meta.title ? `${to.meta.title} | ${brand}` : `${brand} | Town Tech`)
})

export default router
