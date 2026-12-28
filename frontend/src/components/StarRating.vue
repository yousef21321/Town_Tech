<script setup>
import { computed } from 'vue'

const props = defineProps({
  rating: {
    type: [Number, String],
    default: 0,
  },
  size: {
    type: Number,
    default: 15,
  },
})

const numericRating = computed(() => {
  const n = parseFloat(props.rating)
  return Number.isFinite(n) ? Math.max(0, Math.min(5, n)) : 0
})

function starFillPercent(index) {
  const diff = numericRating.value - (index - 1)
  return Math.max(0, Math.min(100, Math.round(diff * 100)))
}
</script>

<template>
  <span class="sahl-stars" dir="ltr" :aria-label="`${numericRating.toFixed(1)} out of 5 stars`">
    <span
      v-for="i in 5"
      :key="i"
      class="sahl-star-item"
      :style="{ '--star-i': i - 1, width: size + 'px', height: size + 'px' }"
    >
      <svg class="sahl-star-base" viewBox="0 0 24 24" :width="size" :height="size" aria-hidden="true">
        <path d="M12 2.4l2.92 5.92 6.53.95-4.72 4.6 1.11 6.51L12 17.3l-5.84 3.08 1.11-6.51-4.72-4.6 6.53-.95L12 2.4z" />
      </svg>
      <span
        v-if="starFillPercent(i) > 0"
        class="sahl-star-fill-wrap"
        :style="{ width: starFillPercent(i) + '%' }"
      >
        <svg class="sahl-star-fill" viewBox="0 0 24 24" :width="size" :height="size" aria-hidden="true">
          <path d="M12 2.4l2.92 5.92 6.53.95-4.72 4.6 1.11 6.51L12 17.3l-5.84 3.08 1.11-6.51-4.72-4.6 6.53-.95L12 2.4z" />
        </svg>
      </span>
    </span>
  </span>
</template>
