<template>
  <div class="admin-shell">
    <aside class="admin-sidebar" :class="{ 'admin-sidebar--open': menuOpen }">
      <RouterLink to="/admin" class="admin-brand">
        <img class="brand__logo brand__logo--mark" src="/images/logo-mark.png" :alt="storeName" width="40" height="40" />
        <span class="admin-brand__text">
          <span class="admin-brand__name">{{ storeName }}</span>
          <span class="admin-brand__sub">{{ t('admin.panel') }}</span>
        </span>
      </RouterLink>

      <nav class="admin-nav" :aria-label="t('admin.panel')">
        <RouterLink
          v-for="item in visibleItems"
          :key="item.to"
          :to="item.to"
          class="admin-nav__link"
          :class="{ 'admin-nav__link--active': isActive(item) }"
          @click="menuOpen = false"
        >
          <Icon :name="item.icon" :size="18" />
          <span>{{ item.labelText || t(item.label) }}</span>
          <span v-if="item.to === '/admin/builds' && newRequests > 0" class="admin-nav__badge">{{ newRequests }}</span>
        </RouterLink>
      </nav>

      <div class="admin-sidebar__foot">
        <RouterLink class="admin-nav__link" to="/">
          <Icon name="external" :size="18" />
          <span>{{ t('admin.viewStore') }}</span>
        </RouterLink>
        <button type="button" class="admin-nav__link" @click="doLogout">
          <Icon name="logout" :size="18" />
          <span>{{ t('nav.logout') }}</span>
        </button>
      </div>
    </aside>

    <div v-if="menuOpen" class="admin-scrim" @click="menuOpen = false"></div>

    <div class="admin-main">
      <header class="admin-topbar">
        <button type="button" class="icon-btn admin-menu-btn" :aria-label="t('nav.menu')" @click="menuOpen = true">
          <Icon name="menu" :size="20" />
        </button>
        <div class="admin-topbar__title">{{ pageTitle }}</div>
        <div class="admin-topbar__actions">
          <div class="lang" role="group" :aria-label="t('common.language')">
            <button type="button" class="lang__opt" :class="{ 'lang__opt--active': locale === 'ar' }" @click="setLocale('ar')">ع</button>
            <button type="button" class="lang__opt" :class="{ 'lang__opt--active': locale === 'en' }" @click="setLocale('en')">EN</button>
          </div>
          <button type="button" class="icon-btn" :aria-label="theme === 'dark' ? t('common.light') : t('common.dark')" @click="toggleTheme">
            <Icon :name="theme === 'dark' ? 'sun' : 'moon'" :size="20" />
          </button>
          <span class="text-sm muted admin-user-name">{{ user?.name }}</span>
          <button type="button" class="icon-btn" :aria-label="t('nav.logout')" :title="t('nav.logout')" @click="doLogout">
            <Icon name="logout" :size="20" />
          </button>
        </div>
      </header>

      <main class="admin-content">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api'
import { locale, setLocale, t } from '@/i18n'
import { theme, toggleTheme, toastInfo } from '@/stores/ui'
import { settings, storeName, loadSettings } from '@/stores/settings'
import { user, logout, can, isSuperAdmin, permissions } from '@/stores/auth'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()
const menuOpen = ref(false)
const newRequests = ref(0)

const items = [
  { to: '/admin', icon: 'home', label: 'admin.dashboard', exact: true, perm: '__dashboard__' },
  { to: '/admin/products', icon: 'box', label: 'admin.products', perm: ['products.view', 'products.edit'] },
  { to: '/admin/categories', icon: 'grid', label: 'admin.categories', perm: 'categories.manage' },
  { to: '/admin/brands', icon: 'tag', label: 'admin.brands', perm: 'brands.manage' },
  { to: '/admin/attributes', icon: 'list', label: 'admin.attributes', perm: 'attributes.manage' },
  { to: '/admin/platforms', icon: 'cpu', label: 'admin.platforms', perm: 'platforms.manage' },
  { to: '/admin/builds', icon: 'layers', label: 'admin.builds', perm: 'builds.manage' },
  { to: '/admin/orders', icon: 'receipt', label: 'admin.orders', perm: 'orders.view' },
  { to: '/admin/coupons', icon: 'tag', label: 'admin.coupons', perm: 'coupons.manage' },
  { to: '/admin/shipping-rates', icon: 'truck', label: 'admin.shipping', perm: 'shipping.manage' },
  { to: '/admin/settings', icon: 'settings', label: 'admin.settings', perm: 'settings.manage' },
  { to: '/admin/back-in-stock', icon: 'box', label: 'admin.stockRequests', perm: 'settings.manage' },
  { to: '/admin/users', icon: 'user', label: 'admin.users', perm: 'users.manage' },
  { to: '/admin/roles', icon: 'shield', label: 'admin.roles', perm: 'roles.manage' },
]

const visibleItems = computed(() => {
  const perms = permissions.value || []
  const showDashboard = isSuperAdmin.value || perms.length !== 1
  return items.filter((item) => {
    if (item.perm === '__dashboard__') return showDashboard
    if (Array.isArray(item.perm)) return item.perm.some((p) => can(p))
    return can(item.perm)
  })
})

const pageTitle = computed(() => {
  if (route.meta.titleKey) return t(route.meta.titleKey)
  return route.meta.title || t('admin.dashboard')
})

function isActive(item) {
  if (item.exact) return route.path === item.to
  return route.path === item.to || route.path.startsWith(item.to + '/')
}

async function loadCounts() {
  if (!can('builds.manage')) return
  try {
    const { data } = await api.get('/api/admin/builds', { params: { tab: 'requests', per_page: 1 } })
    newRequests.value = Number(data?.counts?.new_requests || 0)
  } catch (e) { /* non-blocking */ }
}

async function doLogout() {
  await logout()
  toastInfo(t('auth.loggedOut'))
  router.push('/login')
}

onMounted(() => {
  if (!settings.store_name) loadSettings()
  loadCounts()
})
</script>
