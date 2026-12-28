<template>
  <div class="container section">
    <EmptyState icon="search" :title="t('static.notFoundTitle')" :text="t('static.notFoundText')">
      <RouterLink class="btn btn--primary" to="/">{{ t('static.backHome') }}</RouterLink>
      <RouterLink class="btn btn--outline" to="/products">{{ t('nav.products') }}</RouterLink>
    </EmptyState>
  </div>
</template>

<script setup>
import { t } from '@/i18n'
import EmptyState from '@/components/EmptyState.vue'
</script>
