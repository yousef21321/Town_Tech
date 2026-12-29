<template>
  <article class="card b-card">
    <RouterLink class="p-card__media" :to="`/builds/${build.slug}`" :aria-label="build.name">
      <img
        v-if="image"
        :src="image"
        :alt="build.name"
        width="600"
        height="400"
        loading="lazy"
      />
      <Icon v-else name="layers" :size="56" />
    </RouterLink>
    <div class="card__body stack stack--sm">
      <div class="row row--between">
        <div class="row p-card__meta">
          <span v-if="build.platform" class="p-card__brand">{{ build.platform === 'amd' ? 'Ryzen' : 'Intel' }}</span>
          <span class="p-card__brand">{{ useCaseLabel }}</span>
        </div>
        <span class="text-xs muted">{{ t('builds.partsCount', { count: build.parts_count ?? 0 }) }}</span>
      </div>
      <h3 class="h4"><RouterLink :to="`/builds/${build.slug}`">{{ localized(build, 'name') }}</RouterLink></h3>
      <p v-if="localized(build, 'description')" class="text-sm muted mb-0 b-card__desc">{{ localized(build, 'description') }}</p>
    </div>
    <div class="card__foot row row--between">
      <Price :value="build.total_egp" />
      <RouterLink class="btn btn--outline btn--sm" :to="`/builds/${build.slug}`">{{ t('common.details') }}</RouterLink>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue'
import { t, localized } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import Price from './Price.vue'
import Icon from './Icon.vue'

const props = defineProps({
  build: { type: Object, required: true },
})
const image = computed(() => assetUrl(props.build.image_thumb || props.build.image))
const useCaseLabel = computed(() => {
  const key = `useCase.${props.build.use_case}`
  const label = t(key)
  return label === key ? (props.build.use_case || '') : label
})
</script>
