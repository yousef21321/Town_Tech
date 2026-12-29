<template>
  <RouterLink class="cat-tile" :to="`/category/${category.slug}`">
    <span class="cat-tile__icon" :class="{ 'cat-tile__icon--logo': !category.image_thumb && !category.image }">
      <img
        v-if="category.image_thumb || category.image"
        :src="assetUrl(category.image_thumb || category.image)"
        alt=""
        width="44"
        height="44"
        loading="lazy"
      />
      <Icon v-else name="box" :size="20" />
    </span>
    <span class="cat-tile__body">
      <span class="cat-tile__name">{{ localized(category, 'name') }}</span>
      <span class="cat-tile__count">{{ Number(category.products_count) === 1 ? t('common.productCountOne') : t('common.productCount', { count: category.products_count ?? 0 }) }}</span>
    </span>
  </RouterLink>
</template>

<script setup>
import { localized, t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import Icon from './Icon.vue'

defineProps({
  category: { type: Object, required: true },
})
</script>
