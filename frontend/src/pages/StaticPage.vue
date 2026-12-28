<template>
  <div>
    <div class="page-banner">
      <div class="container">
        <nav class="breadcrumb" style="padding-block-start: 0" :aria-label="t('nav.menu')">
          <RouterLink to="/">{{ t('nav.home') }}</RouterLink>
          <span class="breadcrumb__sep">/</span>
          <span>{{ t(prefix + 'Title') }}</span>
        </nav>
        <h1>{{ t(prefix + 'Title') }}</h1>
        <p class="muted mb-0 mt-4">{{ t(prefix + 'Lead') }}</p>
      </div>
    </div>

    <div class="container section section--tight">
      <article class="prose">
        <h2>{{ t(prefix + 'H1') }}</h2>
        <p>{{ t(prefix + 'P1') }}</p>
        <h2>{{ t(prefix + 'H2') }}</h2>
        <p>{{ t(prefix + 'P2') }}</p>
        <h2>{{ t(prefix + 'H3') }}</h2>
        <p>{{ t(prefix + 'P3') }}</p>
      </article>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { t } from '@/i18n'

const route = useRoute()
const MAP = {
  about: 'static.about',
  delivery: 'static.delivery',
  warranty: 'static.warranty',
}
const prefix = computed(() => MAP[route.meta.staticKey] || 'static.about')
</script>
