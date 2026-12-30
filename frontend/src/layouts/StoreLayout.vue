<template>
  <div class="store-shell" :class="{ 'store-shell--impersonating': impersonating }">
    <div v-if="impersonating" class="impersonation-bar" role="status" aria-live="polite">
      <div class="container impersonation-bar__inner">
        <span class="impersonation-bar__text">أنت داخل كـ <strong>{{ user?.name }}</strong></span>
        <button type="button" class="btn btn--sm btn--outline impersonation-bar__btn" @click="handleStopImpersonation">رجوع لحسابك</button>
      </div>
    </div>
    <header class="site-header">
      <div class="container">
        <div class="site-header__inner">
          <RouterLink to="/" class="brand" :aria-label="storeName">
            <img class="brand__logo brand__logo--mark" src="/images/logo-mark.png" :alt="storeName" width="40" height="40" />
            <span class="brand__wordmark">{{ storeName }}</span>
          </RouterLink>

          <nav class="nav" :aria-label="t('nav.menu')">
            <RouterLink class="nav__link" :class="{ 'nav__link--active': isActive('/') }" to="/">{{ t('nav.home') }}</RouterLink>
            <RouterLink class="nav__link" :class="{ 'nav__link--active': isUnder('/products') || isUnder('/category') || isUnder('/brand') || isUnder('/product/') }" to="/products">{{ t('nav.products') }}</RouterLink>
            <RouterLink class="nav__link" :class="{ 'nav__link--active': isUnder('/builds') }" to="/builds">{{ t('nav.builds') }}</RouterLink>
            <RouterLink class="nav__link" :class="{ 'nav__link--active': isUnder('/build') && !isUnder('/builds') }" to="/build">{{ t('nav.builder') }}</RouterLink>
            <RouterLink class="nav__link" :class="{ 'nav__link--active': isUnder('/about') }" to="/about">{{ t('nav.about') }}</RouterLink>
            <RouterLink class="nav__link" :class="{ 'nav__link--active': isUnder('/contact') }" to="/contact">{{ t('nav.contact') }}</RouterLink>
          </nav>

          <div class="site-header__actions">
            <form class="search header-search" role="search" @submit.prevent="submitSearch">
              <span class="search__icon"><Icon name="search" :size="18" /></span>
              <input
                v-model.trim="searchQuery"
                class="input"
                type="search"
                :placeholder="t('common.search')"
                :aria-label="t('nav.search')"
              />
            </form>

            <div class="lang" role="group" :aria-label="t('common.language')">
              <button type="button" class="lang__opt" :class="{ 'lang__opt--active': locale === 'ar' }" @click="setLocale('ar')">ع</button>
              <button type="button" class="lang__opt" :class="{ 'lang__opt--active': locale === 'en' }" @click="setLocale('en')">EN</button>
            </div>

            <button type="button" class="icon-btn" :aria-label="theme === 'dark' ? t('common.light') : t('common.dark')" :title="theme === 'dark' ? t('common.light') : t('common.dark')" @click="toggleTheme">
              <Icon :name="theme === 'dark' ? 'sun' : 'moon'" :size="20" />
            </button>

            <RouterLink class="icon-btn" :to="isLoggedIn ? '/account/orders' : '/login'" :aria-label="isLoggedIn ? t('nav.account') : t('nav.login')" :title="isLoggedIn ? t('nav.account') : t('nav.login')">
              <Icon name="user" :size="20" />
            </RouterLink>

            <RouterLink v-if="compareCount > 0" class="icon-btn" to="/compare" :aria-label="t('compare.title')" :title="t('compare.title')">
              <Icon name="compare" :size="20" />
              <span class="icon-btn__count">{{ compareCount }}</span>
            </RouterLink>

            <RouterLink class="icon-btn" to="/cart" :aria-label="t('nav.cart')" :title="t('nav.cart')">
              <Icon name="cart" :size="20" />
              <span v-if="cart.count > 0" class="icon-btn__count">{{ cart.count }}</span>
            </RouterLink>
          </div>
        </div>
      </div>
    </header>

    <div v-if="mobileSearchOpen" class="mobile-search-backdrop" @click.self="mobileSearchOpen = false">
      <form class="mobile-search-panel search" role="search" @submit.prevent="submitSearch">
        <span class="search__icon"><Icon name="search" :size="18" /></span>
        <input ref="mobileSearchInput" v-model.trim="searchQuery" class="input" type="search" :placeholder="t('common.search')" :aria-label="t('nav.search')" />
        <button type="button" class="btn btn--ghost btn--sm" @click="mobileSearchOpen = false">{{ t('common.close') }}</button>
      </form>
    </div>

    <main id="main">
      <RouterView />
    </main>

    <footer class="site-footer">
      <div class="container">
        <div class="site-footer__grid">
          <div>
            <RouterLink to="/" class="brand mb-4">
              <img class="brand__logo brand__logo--mark" src="/images/logo-mark.png" :alt="storeName" width="40" height="40" />
              <span>{{ storeName }}</span>
            </RouterLink>
            <p class="text-sm muted mb-0">{{ t('footer.blurb') }}</p>
          </div>
          <div>
            <div class="site-footer__title">{{ t('footer.categories') }}</div>
            <RouterLink
              v-for="cat in publicCategories.slice(0, 6)"
              :key="cat.id"
              class="site-footer__link"
              :to="`/category/${cat.slug}`"
            >
              {{ localized(cat, 'name') }}
            </RouterLink>
            <RouterLink class="site-footer__link" to="/products">{{ t('common.viewAll') }}</RouterLink>
          </div>
          <div>
            <div class="site-footer__title">{{ t('footer.quickLinks') }}</div>
            <RouterLink class="site-footer__link" to="/builds">{{ t('nav.builds') }}</RouterLink>
            <RouterLink class="site-footer__link" to="/build">{{ t('nav.builder') }}</RouterLink>
            <RouterLink class="site-footer__link" to="/about">{{ t('footer.about') }}</RouterLink>
            <RouterLink class="site-footer__link" to="/delivery-returns">{{ t('footer.deliveryReturns') }}</RouterLink>
            <RouterLink class="site-footer__link" to="/warranty">{{ t('footer.warranty') }}</RouterLink>
            <RouterLink class="site-footer__link" to="/track">{{ t('track.title') }}</RouterLink>
            <RouterLink class="site-footer__link" to="/contact">{{ t('footer.contactLink') }}</RouterLink>
          </div>
          <div>
            <div class="site-footer__title">{{ t('footer.contact') }}</div>
            <a v-if="settings.phone" class="site-footer__link" :href="`tel:${digitsPhone(settings.phone)}`" dir="ltr">
              <span class="num">{{ settings.phone }}</span>
            </a>
            <a v-if="whatsappUrl" class="site-footer__link" :href="whatsappUrl" target="_blank" rel="noopener">{{ t('nav.whatsapp') }}</a>
            <span v-if="settings.address" class="site-footer__link">{{ settings.address }}</span>
            <span class="site-footer__link">{{ t('contact.hoursValue') }}</span>
          </div>
        </div>
        <div class="site-footer__bottom">
          <span>© {{ year }} {{ t('footer.rights') }}</span>
          <span>{{ t('footer.paymentNote') }}</span>
        </div>
      </div>
    </footer>

    <FloatingWhatsApp />
    <CompareBar />
    <nav class="mobile-nav" :aria-label="t('nav.menu')">
      <RouterLink class="mobile-nav__item" :class="{ 'mobile-nav__item--active': isActive('/') }" to="/">
        <Icon name="home" :size="20" />
        <span>{{ t('nav.home') }}</span>
      </RouterLink>
      <RouterLink class="mobile-nav__item" :class="{ 'mobile-nav__item--active': isUnder('/products') || isUnder('/category') || isUnder('/brand') || isUnder('/product/') }" to="/products">
        <Icon name="grid" :size="20" />
        <span>{{ t('nav.products') }}</span>
      </RouterLink>
      <RouterLink class="mobile-nav__item" :class="{ 'mobile-nav__item--active': isUnder('/build') && !isUnder('/builds') }" to="/build">
        <Icon name="wrench" :size="20" />
        <span>{{ t('nav.builder') }}</span>
      </RouterLink>
      <RouterLink class="mobile-nav__item" :class="{ 'mobile-nav__item--active': isUnder('/builds') }" to="/builds">
        <Icon name="layers" :size="20" />
        <span>{{ t('nav.builds') }}</span>
      </RouterLink>
      <button class="mobile-nav__item" type="button" :aria-label="t('nav.search')" @click="openMobileSearch">
        <Icon name="search" :size="20" />
        <span>{{ t('nav.search') }}</span>
      </button>
    </nav>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { locale, localized, setLocale, t } from '@/i18n'
import { theme, toggleTheme } from '@/stores/ui'
import {
  settings, publicCategories, storeName, whatsappUrl, digitsPhone,
  loadSettings, loadPublicCategories,
} from '@/stores/settings'
import { initAuth, isLoggedIn, clearAuth, user, impersonating, stopImpersonation } from '@/stores/auth'
import { cart, refreshCart, cartLoaded } from '@/stores/cart'
import { compareCount } from '@/stores/compare'
import Icon from '@/components/Icon.vue'
import CompareBar from '@/components/CompareBar.vue'
import FloatingWhatsApp from '@/components/FloatingWhatsApp.vue'

const route = useRoute()
const router = useRouter()
const searchQuery = ref(typeof route.query.q === 'string' ? route.query.q : '')
const mobileSearchOpen = ref(false)
const mobileSearchInput = ref(null)
const year = new Date().getFullYear()

function isActive(path) {
  return route.path === path
}
function isUnder(prefix) {
  return route.path === prefix || route.path.startsWith(prefix)
}
function submitSearch() {
  mobileSearchOpen.value = false
  router.push({ path: '/products', query: searchQuery.value ? { q: searchQuery.value } : {} })
}
async function openMobileSearch() {
  searchQuery.value = typeof route.query.q === 'string' ? route.query.q : ''
  mobileSearchOpen.value = true
  await nextTick()
  mobileSearchInput.value?.focus()
}
watch(() => route.fullPath, () => { searchQuery.value = typeof route.query.q === 'string' ? route.query.q : '' })

async function handleStopImpersonation() {
  await stopImpersonation()
  router.push('/admin/users')
}

function onUnauthorized() {
  if (clearAuth) {
    clearAuth()
  }
}

onMounted(async () => {
  window.addEventListener('tt:unauthorized', onUnauthorized)
  loadSettings()
  loadPublicCategories()
  await initAuth()
  if (!cartLoaded.value) {
    refreshCart().catch(() => {})
  }
})

onBeforeUnmount(() => {
  window.removeEventListener('tt:unauthorized', onUnauthorized)
})
</script>
