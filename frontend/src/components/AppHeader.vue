<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import AppBreadcrumb from '@/components/AppBreadcrumb.vue'
import AppHeaderDropdownAccnt from '@/components/AppHeaderDropdownAccnt.vue'
import { useSidebarStore } from '@/stores/sidebar.js'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notifications'
import { useThemeStore } from '@/stores/theme.js'
import api from '@/api'
import nav from '@/_nav.js'

function timeAgo(date) {
  const diff = Date.now() - new Date(date).getTime()
  const mins = Math.floor(diff / 60000)
  if (mins < 1) return 'just now'
  if (mins < 60) return `${mins}m ago`
  const hours = Math.floor(mins / 60)
  if (hours < 24) return `${hours}h ago`
  const days = Math.floor(hours / 24)
  return `${days}d ago`
}

const headerClassNames = ref('mb-4 p-0')
const navMenuOpen = ref(false)
const themeStore = useThemeStore()
const colorMode = computed(() => themeStore.theme)
const logoSrc = '/logo.png'
const { locale } = useI18n()
const toggleLocale = () => {
  locale.value = locale.value === 'ar' ? 'en' : 'ar'
}
const sidebar = useSidebarStore()
const cart = useCartStore()
const auth = useAuthStore()
const notif = useNotificationStore()
const pendingRoleCount = computed(() => notif.pendingRoleRequestCount)
const route = useRoute()
const router = useRouter()

function navigateToItem(item) {
  if (!item) return
  if (item.href) {
    window.open(item.href, '_blank', 'noopener')
    return
  }
  if (item.to) {
    router.push(item.to)
  }
}

async function openNotification(notification) {
  await notif.markAsRead(notification.id)
  if (notification.type === 'role_change_request' && auth.userRole === 'admin') {
    router.push('/admin/role-requests')
  }
}

const testerPendingCount = ref(0)
const designerModificationCount = ref(0)
let roleRequestCountInterval = null

async function refreshRoleRequestCount() {
  if (auth.userRole === 'admin') await notif.fetchPendingRoleRequestCount()
}

async function fetchTesterCount() {
  try {
    const { data } = await api.get('/api/tester/products/pending-count')
    testerPendingCount.value = data.count
  } catch {}
}

async function fetchDesignerModificationCount() {
  try {
    const { data } = await api.get('/api/designer/products/modification-count')
    designerModificationCount.value = data.count
  } catch {}
}

async function exitImpersonation() {
  const ok = await auth.exitImpersonation()
  if (ok) {
    window.location.href = '/admin/users'
  }
}

const canSee = (item) => {
  const role = auth.userRole
  if (!role) return !item.roles || item.roles.length === 0
  if (role === 'admin') return true
  if (!item.roles || item.roles.length === 0) return true
  return item.roles.includes(role)
}

function setCurrency(currency) {
  if (auth.isAuthenticated) {
    auth.updateCurrency(currency).catch(() => {})
  } else {
    auth.detectedCurrency = currency
    localStorage.setItem('guest-currency', currency)
  }
}

const visibleNav = computed(() => {
  const result = []
  nav.forEach((item) => {
    if (!canSee(item)) return
    if (item.items) {
      const children = item.items.filter((child) => canSee(child))
      if (children.length === 0) return
      result.push({ ...item, items: children })
      return
    }
    result.push(item)
  })
  return result
})

const moreNav = computed(() => visibleNav.value.filter((item) => !['Cart', 'Notifications'].includes(item.name)))

const horizontalNav = computed(() => {
  const items = visibleNav.value
  if (items.length <= 8) return items

  const byTo = new Map(items.filter(i => i.to).map(i => [i.to, i]))
  const used = new Set()
  const take = (paths) => {
    const picked = []
    for (const p of paths) {
      const found = byTo.get(p)
      if (found) {
        picked.push(found)
        used.add(p)
      }
    }
    return picked
  }

  const result = []
  for (const p of ['/dashboard', '/products', '/main-categories', '/space-preview']) {
    const found = byTo.get(p)
    if (found) {
      result.push(found)
      used.add(p)
    }
  }

  const groupDefs = [
    {
      name: 'StoreGroup',
      labelAr: 'إدارة المتجر',
      labelEn: 'Store',
      icon: 'cil-briefcase',
      paths: ['/admin/products', '/admin/space-preview', '/admin/main-categories', '/admin/materials', '/admin/shipping-rates', '/admin/orders', '/admin/coupons', '/admin/hero-images'],
    },
    {
      name: 'AdminGroup',
      labelAr: 'إدارة النظام',
      labelEn: 'Admin',
      icon: 'cil-shield-alt',
      paths: ['/admin/users', '/admin/approvals', '/admin/role-requests', '/admin/domain-verification', '/plans', '/notifications'],
    },
    {
      name: 'WorkflowGroup',
      labelAr: 'التذاكر والمصمم',
      labelEn: 'Workflow',
      icon: 'cil-color-border',
      paths: ['/tickets', '/tickets/create', '/tickets/negotiations', '/tester/products', '/tickets/available', '/tickets/qa-queue', '/designer/products', '/designer/products/create'],
    },
    {
      name: 'AccountGroup',
      labelAr: 'التسوق وحسابي',
      labelEn: 'Shopping',
      icon: 'cil-basket',
      paths: ['/cart', '/orders', '/wishlist', '/saved-cards'],
    },
  ]

  for (const g of groupDefs) {
    const children = take(g.paths)
    if (children.length > 0) {
      result.push({
        name: g.name,
        customLabel: locale.value === 'ar' ? g.labelAr : g.labelEn,
        icon: g.icon,
        items: children,
      })
    }
  }

  // Keep any remaining uncategorized items so nothing is ever lost
  for (const item of items) {
    if (!item.to || !used.has(item.to)) {
      result.push(item)
    }
  }
  return result
})

const isGroupActive = (group) => {
  if (!group?.items) return false
  return group.items.some((child) => child.to && route.path === child.to)
}

onMounted(() => {
  document.addEventListener('scroll', () => {
    if (document.documentElement.scrollTop > 0) {
      headerClassNames.value = 'mb-4 p-0 shadow-sm'
    } else {
      headerClassNames.value = 'mb-4 p-0'
    }
  }, { passive: true })

  if (auth.isAuthenticated) {
    notif.startPolling(30000)
    if (auth.userRole === 'admin') {
      refreshRoleRequestCount()
      roleRequestCountInterval = setInterval(refreshRoleRequestCount, 30000)
    }
    if (['tester', 'admin'].includes(auth.userRole)) {
      fetchTesterCount()
      setInterval(fetchTesterCount, 30000)
    }
    if (['designer', 'admin'].includes(auth.userRole)) {
      fetchDesignerModificationCount()
      setInterval(fetchDesignerModificationCount, 30000)
    }
  }
})

onUnmounted(() => {
  if (roleRequestCountInterval) clearInterval(roleRequestCountInterval)
})
</script>

<template>
  <CHeader position="sticky" :class="['modern-header', headerClassNames]">
    <div v-if="auth.impersonating" class="impersonation-banner w-100 d-flex align-items-center justify-content-between px-4 py-1">
      <span class="impersonation-text">
        <CIcon icon="cil-account-login" class="me-1" />
        {{ $t('header.impersonating') }} <strong>{{ auth.userName }}</strong>
      </span>
      <CButton color="light" size="sm" class="impersonation-back" @click="exitImpersonation">
        <CIcon icon="cil-arrow-left" class="me-1" /> {{ $t('header.back_to_admin') }}
      </CButton>
    </div>
    <CContainer class="border-bottom px-3 px-md-4 header-top-container" fluid>
      <div class="header-actions d-flex align-items-center">
        <button
          type="button"
          class="btn-animated-glow header-menu-btn"
          @click="sidebar.toggleVisible()"
          aria-label="Toggle sidebar"
        >
          <CIcon icon="cil-menu" size="lg" />
        </button>
      </div>
      <div class="header-brand d-flex align-items-center">
        <RouterLink to="/" class="header-logo-link" aria-label="Sahl Space Home">
          <img :src="logoSrc" alt="Sahl Space" class="header-logo" />
        </RouterLink>
      </div>
      <div
        v-if="!auth.isAuthenticated || ['industor', 'admin'].includes(auth.userRole)"
        class="d-none d-lg-flex align-items-center ms-3"
      >
        <RouterLink
          :to="auth.isAuthenticated ? '/tickets/create' : { path: '/pages/register', query: { role: 'industor', redirect: '/tickets/create' } }"
          class="header-custom-cta"
        >
          <CIcon icon="cil-industry" class="me-1" />
          <span>{{ locale === 'ar' ? 'اطلب تصميم مخصص' : 'Custom Design' }}</span>
        </RouterLink>
      </div>
      <CHeaderNav class="ms-auto header-utility-nav">
        <CNavItem class="cart-fly-zone">
          <RouterLink custom to="/cart" v-slot="{ href, navigate, isActive }">
            <CNavLink :href="href" @click="navigate" :active="isActive" class="cart-fly-link position-relative" :aria-label="$t('header.cart')">
              <CIcon icon="cil-basket" size="lg" />
              <CBadge
                v-if="cart.count > 0"
                color="danger"
                shape="rounded-pill"
                class="header-icon-badge"
                style="font-size: 0.65rem"
              >
                {{ cart.count }}
              </CBadge>
            </CNavLink>
          </RouterLink>
        </CNavItem>
        <CNavItem v-if="auth.isAuthenticated">
          <CDropdown :placement="locale === 'ar' ? 'bottom-start' : 'bottom-end'" variant="nav-item" @show="notif.fetchNotifications()">
            <CDropdownToggle :caret="false" class="position-relative py-0" :aria-label="$t('header.notifications')">
              <CIcon icon="cil-bell" size="lg" />
              <CBadge
                v-if="notif.unreadCount > 0"
                color="danger"
                shape="pill"
                class="header-icon-badge"
                style="font-size: 0.65rem"
              >
                {{ notif.unreadCount > 99 ? '99+' : notif.unreadCount }}
              </CBadge>
            </CDropdownToggle>
            <CDropdownMenu class="notif-dropdown-menu p-0">
              <CDropdownHeader class="notif-header fw-bold small py-2 px-3 d-flex justify-content-between align-items-center">
                <span>{{ $t('header.notifications') }}</span>
                <CButton
                  v-if="notif.unreadCount > 0"
                  color="link"
                  size="sm"
                  class="p-0 text-decoration-none"
                  @click="notif.markAllAsRead()"
                >
                  {{ $t('header.mark_all_read') }}
                </CButton>
              </CDropdownHeader>
              <div style="max-height: 300px; overflow-y: auto">
                <CDropdownItem
                  v-for="n in notif.notifications.slice(0, 5)"
                  :key="n.id"
                  :class="!n.read_at ? 'notif-item-unread' : 'notif-item-read'"
                  class="d-flex flex-column align-items-start py-2 px-3 border-bottom"
                  style="cursor: pointer"
                  @click="openNotification(n)"
                >
                  <div class="d-flex justify-content-between w-100">
                    <small class="fw-semibold">{{ n.title }}</small>
                    <small class="text-body-secondary ms-2 text-nowrap">{{ timeAgo(n.created_at) }}</small>
                  </div>
                  <small class="text-body-secondary mt-1">{{ n.body || n.data?.message || '' }}</small>
                </CDropdownItem>
                <div v-if="notif.notifications.length === 0" class="text-center py-4 notif-empty small">
                  {{ $t('header.no_notifications') }}
                </div>
              </div>
              <CDropdownItem
                class="notif-view-all text-center small py-2 fw-semibold"
                style="cursor: pointer"
                @click="router.push('/notifications')"
              >
                {{ $t('header.view_all') }}
              </CDropdownItem>
            </CDropdownMenu>
          </CDropdown>
        </CNavItem>
      </CHeaderNav>
      <CHeaderNav class="header-utility-nav header-utility-end">
        <CNavItem class="py-1">
          <div class="vr h-100 mx-2 text-body text-opacity-25"></div>
        </CNavItem>
        <CDropdown variant="nav-item" :placement="locale === 'ar' ? 'bottom-start' : 'bottom-end'">
          <CDropdownToggle :caret="false">
            <CIcon v-if="colorMode === 'dark'" icon="cil-moon" size="lg" />
            <CIcon v-else-if="colorMode === 'light'" icon="cil-sun" size="lg" />
            <CIcon v-else icon="cil-contrast" size="lg" />
          </CDropdownToggle>
          <CDropdownMenu>
            <CDropdownItem :class="['d-flex', 'align-items-center', 'theme-dropdown-item', { active: colorMode === 'light' }]">
              <button type="button" class="theme-toggle-btn d-flex align-items-center w-100 border-0 bg-transparent p-0" @click.stop="themeStore.toggleTheme('light')">
                <CIcon class="me-2" icon="cil-sun" size="lg" />{{ $t('header.light') }}
              </button>
            </CDropdownItem>
            <CDropdownItem :class="['d-flex', 'align-items-center', 'theme-dropdown-item', { active: colorMode === 'dark' }]">
              <button type="button" class="theme-toggle-btn d-flex align-items-center w-100 border-0 bg-transparent p-0" @click.stop="themeStore.toggleTheme('dark')">
                <CIcon class="me-2" icon="cil-moon" size="lg" />{{ $t('header.dark') }}
              </button>
            </CDropdownItem>
            <CDropdownItem :class="['d-flex', 'align-items-center', 'theme-dropdown-item', { active: colorMode === 'auto' }]">
              <button type="button" class="theme-toggle-btn d-flex align-items-center w-100 border-0 bg-transparent p-0" @click.stop="themeStore.toggleTheme('auto')">
                <CIcon class="me-2" icon="cil-contrast" size="lg" />{{ $t('header.auto') }}
              </button>
            </CDropdownItem>
          </CDropdownMenu>
        </CDropdown>
        <CNavItem>
          <CNavLink class="lang-switcher-btn" @click="toggleLocale">
            {{ locale === 'ar' ? 'EN' : 'AR' }}
          </CNavLink>
        </CNavItem>
        <CNavItem class="currency-switcher">
          <CButtonGroup size="sm" class="currency-group-header">
            <CButton
              :color="auth.userCurrency === 'EGP' ? 'primary' : 'outline-primary'"
              @click="setCurrency('EGP')"
              class="px-2"
            >
              EGP
            </CButton>
            <CButton
              :color="auth.userCurrency === 'USD' ? 'primary' : 'outline-primary'"
              @click="setCurrency('USD')"
              class="px-2"
            >
              USD
            </CButton>
          </CButtonGroup>
        </CNavItem>
        <CNavItem class="py-1">
          <div class="vr h-100 mx-2 text-body text-opacity-25"></div>
        </CNavItem>
        <template v-if="auth.isAuthenticated">
          <AppHeaderDropdownAccnt />
        </template>
        <template v-else>
          <CNavItem>
            <RouterLink to="/pages/login" custom v-slot="{ href, navigate }">
              <CNavLink :href="href" @click="navigate" class="fw-semibold">
                <CIcon icon="cil-account-login" class="me-1" />{{ $t('header.login') }}
              </CNavLink>
            </RouterLink>
          </CNavItem>
          <CNavItem>
            <RouterLink to="/pages/register" custom v-slot="{ href, navigate }">
              <CButton color="primary" size="sm" :href="href" @click="navigate" class="my-1">
                {{ $t('header.sign_up') }}
              </CButton>
            </RouterLink>
          </CNavItem>
        </template>
      </CHeaderNav>
    </CContainer>
    <CContainer class="px-4 header-nav-row" fluid :class="{ 'nav-menu-open': navMenuOpen }">
      <button
        class="header-nav-mobile-toggle"
        type="button"
        :aria-expanded="navMenuOpen"
        aria-label="Menu"
        @click="navMenuOpen = !navMenuOpen"
      >
        <CIcon :icon="navMenuOpen ? 'cil-x' : 'cil-menu'" size="lg" />
        <span>{{ $t('header.menu') }}</span>
      </button>
      <CNav variant="underline-border" class="header-nav-horizontal">
          <template v-for="item in horizontalNav" :key="item.name">
            <template v-if="item.component === 'CNavTitle'">
              <CNavItem class="header-nav-title">
                <span class="nav-link disabled">{{ $t(item.translationKey || item.name) }}</span>
              </CNavItem>
            </template>
            <template v-else-if="item.items">
              <CDropdown variant="nav-item" placement="bottom-start">
                <CDropdownToggle :caret="true" :class="{ active: isGroupActive(item) }">
                  <CIcon v-if="item.icon" :icon="item.icon" class="me-1" />
                  {{ item.customLabel || $t(item.translationKey || item.name) }}
                  <CBadge v-if="item.name === 'AdminGroup' && pendingRoleCount > 0" color="danger" shape="pill" class="ms-1 role-request-nav-badge">{{ pendingRoleCount > 99 ? '99+' : pendingRoleCount }}</CBadge>
                </CDropdownToggle>
                <CDropdownMenu>
                  <CDropdownItem
                    v-for="child in item.items"
                    :key="child.name"
                    :active="child.to && route.path === child.to"
                    style="cursor: pointer"
                    @click="navigateToItem(child)"
                  >
                    <CIcon v-if="child.icon" :icon="child.icon" class="me-2" />
                    {{ $t(child.translationKey || child.name) }}
                    <CBadge v-if="child.to === '/admin/role-requests' && pendingRoleCount > 0" color="danger" shape="pill" class="ms-2">{{ pendingRoleCount > 99 ? '99+' : pendingRoleCount }}</CBadge>
                  </CDropdownItem>
                </CDropdownMenu>
              </CDropdown>
            </template>
            <template v-else>
              <CNavItem>
                <RouterLink
                  custom
                  :to="item.to"
                  v-slot="{ href, navigate, isActive }"
                >
                  <CNavLink
                    :href="href"
                    @click="navigate"
                    :active="isActive"
                  >
                    <CIcon v-if="item.icon" :icon="item.icon" class="me-1" />
                    {{ $t(item.translationKey || item.name) }}

                  </CNavLink>
                </RouterLink>
              </CNavItem>
            </template>
          </template>
      </CNav>
      <AppBreadcrumb />
    </CContainer>
  </CHeader>
</template>

<style scoped>
.impersonation-banner {
  background: linear-gradient(90deg, #E88900, #8f0e00);
  color: #fff;
}

.impersonation-text {
  font-size: 0.85rem;
}

.impersonation-back {
  font-weight: 600;
  font-size: 0.75rem;
}

.notif-dropdown-menu {
  min-width: 320px;
}

.notif-header {
  background: var(--cui-body-bg, #fff);
  border-bottom: 1px solid var(--cui-border-color, rgba(0,0,0,.125));
}

.notif-item-unread {
  background: var(--cui-tertiary-bg, #f8f9fa);
}

.notif-item-read {
  background: transparent;
}

.notif-item-unread:hover,
.notif-item-read:hover {
  background: var(--cui-tertiary-bg, #e9ecef);
}

.notif-empty {
  color: var(--cui-secondary-color, #6c757d);
}

.notif-view-all {
  border-top: 1px solid var(--cui-border-color, rgba(0,0,0,.125));
  color: var(--cui-primary, #E88900);
}

.currency-group-header {
  display: flex;
  align-items: center;
  gap: 0;
  border-radius: 6px;
  overflow: hidden;
}
.currency-group-header .btn {
  font-size: 0.72rem;
  font-weight: 600;
  padding: 0.2rem 0.5rem;
  border: 1px solid var(--cui-border-color, rgba(0,0,0,.125));
}
.currency-group-header .btn:first-child {
  border-radius: 6px 0 0 6px;
}
.currency-group-header .btn:last-child {
  border-radius: 0 6px 6px 0;
}
</style>
