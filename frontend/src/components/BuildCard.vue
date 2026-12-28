<template>
  <article class="card b-card">
    <RouterLink class="b-card__media" :to="`/builds/${build.slug}`" :aria-label="build.name">
      <img
        :src="assetUrl(build.image_thumb || build.image) || placeholder"
        :alt="build.name"
        width="600"
        height="400"
        loading="lazy"
      />
    </RouterLink>
    <div class="card__body stack stack--sm">
      <div class="row row--between">
        <div class="row" style="gap:6px">
          <span v-if="build.platform" class="badge badge--accent">{{ build.platform === 'amd' ? 'Ryzen' : 'Intel' }}</span>
          <span class="badge">{{ useCaseLabel }}</span>
        </div>
        <span class="text-xs muted">{{ t('builds.partsCount', { count: build.parts_count ?? 0 }) }}</span>
      </div>
      <h3 class="h4"><RouterLink :to="`/builds/${build.slug}`">{{ build.name }}</RouterLink></h3>
      <p v-if="build.description" class="text-sm muted mb-0 b-card__desc">{{ build.description }}</p>
    </div>
    <div class="card__foot row row--between">
      <Price :value="build.total_egp" />
      <RouterLink class="btn btn--outline btn--sm" :to="`/builds/${build.slug}`">{{ t('common.details') }}</RouterLink>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue'
import { t } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import Price from './Price.vue'

const props = defineProps({
  build: { type: Object, required: true },
})
const placeholder = '/favicon.svg'
const useCaseLabel = computed(() => {
  const key = `useCase.${props.build.use_case}`
  const label = t(key)
  return label === key ? (props.build.use_case || '') : label
})
</script>
