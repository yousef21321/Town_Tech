<template>
  <div>
    <section class="hero">
      <div class="container">
        <div class="hero__inner">
          <div class="hero__copy">
            <p class="eyebrow">{{ t('home.badge') }}</p>
            <h1 class="hero__title">{{ t('home.title') }}</h1>
            <p class="hero__lead">{{ t('home.subtitle') }}</p>
            <div class="hero__actions">
              <RouterLink class="btn btn--primary btn--lg" to="/build">
                <Icon name="wrench" :size="18" />
                {{ t('home.ctaBuild') }}
              </RouterLink>
              <RouterLink class="hero__link" to="/products">{{ t('home.ctaShop') }}</RouterLink>
            </div>
          </div>
          <div class="hero__media hero__media--visual" aria-hidden="true">
            <div class="hero__visual">
              <div class="hero__visual-ring">
                <img class="hero__visual-logo" src="/images/brand-logo.jpeg" alt="" width="120" height="120" loading="eager" />
              </div>
              <div class="hero__visual-grid">
                <div class="hero__spec"><span class="hero__spec-label">CPU</span><strong>Ryzen / Intel</strong></div>
                <div class="hero__spec"><span class="hero__spec-label">GPU</span><strong>RTX / RX</strong></div>
                <div class="hero__spec"><span class="hero__spec-label">RAM</span><strong>DDR4 / DDR5</strong></div>
                <div class="hero__spec"><span class="hero__spec-label">SSD</span><strong>NVMe Gen4</strong></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <div class="container">
      <ul class="assurances">
        <li>{{ t('home.trustWarranty') }}</li>
        <li>{{ t('home.trustDelivery') }}</li>
        <li>{{ t('home.trustCompat') }}</li>
      </ul>
    </div>

    <section class="section section--tight">
      <div class="container">
        <div class="section-head">
          <div>
            <h2>{{ t('home.categoriesTitle') }}</h2>
            <p>{{ t('home.categoriesSub') }}</p>
          </div>
          <RouterLink class="section-head__link" to="/products">{{ t('common.viewAll') }}</RouterLink>
        </div>
        <div v-if="loading" class="grid grid--4">
          <div v-for="n in 8" :key="n" class="skeleton" style="block-size: 84px; border-radius: var(--r-lg)"></div>
        </div>
        <div v-else class="grid grid--4">
          <CategoryTile v-for="cat in data.categories" :key="cat.id" :category="cat" />
        </div>
      </div>
    </section>

    <section v-if="data.featured_builds.length || loading" class="section section--tight">
      <div class="container">
        <div class="section-head">
          <div>
            <h2>{{ t('home.buildsTitle') }}</h2>
            <p>{{ t('home.buildsSub') }}</p>
          </div>
          <RouterLink class="section-head__link" to="/builds">{{ t('common.viewAll') }}</RouterLink>
        </div>
        <div v-if="loading" class="grid grid--3">
          <div v-for="n in 3" :key="n" class="skeleton" style="block-size: 360px; border-radius: var(--r-lg)"></div>
        </div>
        <div v-else class="grid grid--3">
          <BuildCard v-for="build in data.featured_builds" :key="build.id" :build="build" />
        </div>
        <div class="hero__actions mt-6">
          <RouterLink class="btn btn--soft" to="/build">
            <Icon name="wrench" :size="18" />
            {{ t('builds.customCtaButton') }}
          </RouterLink>
        </div>
      </div>
    </section>

    <section class="section section--tight">
      <div class="container">
        <div class="section-head">
          <div>
            <h2>{{ t('home.latestTitle') }}</h2>
            <p>{{ t('home.latestSub') }}</p>
          </div>
          <RouterLink class="section-head__link" to="/products">{{ t('common.viewAll') }}</RouterLink>
        </div>
        <div v-if="loading" class="grid grid--products">
          <SkeletonCard v-for="n in 4" :key="n" />
        </div>
        <div v-else class="grid grid--products">
          <ProductCard v-for="product in data.latest_products" :key="product.id" :product="product" />
        </div>
      </div>
    </section>

    <section v-if="data.brands.length" class="section section--tight">
      <div class="container">
        <div class="section-head">
          <div>
            <h2>{{ t('home.brandsTitle') }}</h2>
          </div>
          <RouterLink class="section-head__link" to="/products">{{ t('common.viewAll') }}</RouterLink>
        </div>
        <div class="grid brands-grid">
          <RouterLink
            v-for="brand in data.brands"
            :key="brand.id"
            class="brand-card"
            :to="`/brand/${brand.slug}`"
            :aria-label="brand.name"
          >
            <img v-if="brand.logo" :src="assetUrl(brand.logo)" :alt="brand.name" width="120" height="48" loading="lazy" />
            <span v-else class="lat" style="font-weight: 600">{{ brand.name }}</span>
          </RouterLink>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <h2>{{ t('home.serviceTitle') }}</h2>
          </div>
        </div>
        <div class="grid grid--3">
          <article class="card">
            <div class="card__body stack stack--sm">
              <span class="compat__icon"><Icon name="wrench" :size="22" /></span>
              <h3 class="h4">{{ t('home.serviceBuildTitle') }}</h3>
              <p class="text-sm muted mb-0">{{ t('home.serviceBuildText') }}</p>
              <RouterLink class="link text-sm" to="/build">{{ t('home.serviceBuildCta') }}</RouterLink>
            </div>
          </article>
          <article class="card">
            <div class="card__body stack stack--sm">
              <span class="compat__icon"><Icon name="truck" :size="22" /></span>
              <h3 class="h4">{{ t('home.serviceDeliveryTitle') }}</h3>
              <p class="text-sm muted mb-0">{{ t('home.serviceDeliveryText') }}</p>
              <RouterLink class="link text-sm" to="/delivery-returns">{{ t('footer.deliveryReturns') }}</RouterLink>
            </div>
          </article>
          <article class="card">
            <div class="card__body stack stack--sm">
              <span class="compat__icon"><Icon name="shield" :size="22" /></span>
              <h3 class="h4">{{ t('home.serviceWarrantyTitle') }}</h3>
              <p class="text-sm muted mb-0">{{ t('home.serviceWarrantyText') }}</p>
              <RouterLink class="link text-sm" to="/warranty">{{ t('footer.warranty') }}</RouterLink>
            </div>
          </article>
        </div>
      </div>
    </section>

    <section class="section section--tight">
      <div class="container">
        <div class="card">
          <div class="card__body row row--between">
            <div>
              <h2 class="h3">{{ t('home.browseTitle') }}</h2>
              <p class="text-sm muted mb-0">{{ t('home.browseText') }}</p>
            </div>
            <div class="row">
              <RouterLink class="btn btn--primary" to="/products">{{ t('home.searchAll') }}</RouterLink>
              <a v-if="whatsappUrl" class="btn btn--outline" :href="whatsappUrl" target="_blank" rel="noopener">
                <Icon name="phone" :size="18" />
                {{ t('home.contactUs') }}
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api from '@/api'
import { t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { settings, whatsappUrl, loadSettings } from '@/stores/settings'
import CategoryTile from '@/components/CategoryTile.vue'
import BuildCard from '@/components/BuildCard.vue'
import ProductCard from '@/components/ProductCard.vue'
import SkeletonCard from '@/components/SkeletonCard.vue'
import Icon from '@/components/Icon.vue'

const loading = ref(true)
const data = reactive({ categories: [], featured_builds: [], latest_products: [], brands: [], hero: null })

const heroImage = computed(() => {
  const path = data.hero?.image || settings.hero_image
  return assetUrl(path) || '/images/hero-banner.jpeg'
})

onMounted(async () => {
  loadSettings()
  try {
    const res = await api.get('/api/home')
    Object.assign(data, res.data)
    if (res.data.hero) Object.assign(settings, res.data.hero)
  } catch (e) { /* home stays with empty sections */ } finally {
    loading.value = false
  }
})
</script>
