<template>
  <nav v-if="lastPage > 1" class="pagination" :aria-label="t('common.pagination')">
    <button
      type="button"
      class="page-link"
      :disabled="current <= 1"
      :aria-label="t('common.prev')"
      @click="go(current - 1)"
    >
      <Icon name="chevron-left" :size="18" flip />
    </button>
    <template v-for="(item, idx) in pages" :key="`${item}-${idx}`">
      <span v-if="item === '…'" class="muted text-sm" aria-hidden="true">…</span>
      <button
        v-else
        type="button"
        class="page-link num"
        :class="{ 'page-link--active': item === current }"
        :aria-current="item === current ? 'page' : undefined"
        @click="go(item)"
      >
        {{ item }}
      </button>
    </template>
    <button
      type="button"
      class="page-link"
      :disabled="current >= lastPage"
      :aria-label="t('common.next')"
      @click="go(current + 1)"
    >
      <Icon name="chevron-right" :size="18" flip />
    </button>
  </nav>
</template>

<script setup>
import { computed } from 'vue'
import { t } from '@/i18n'
import Icon from './Icon.vue'

const props = defineProps({
  meta: { type: Object, default: () => ({ current_page: 1, last_page: 1 }) },
})
const emit = defineEmits(['change'])

const current = computed(() => Number(props.meta?.current_page || 1))
const lastPage = computed(() => Number(props.meta?.last_page || 1))

const pages = computed(() => {
  const last = lastPage.value
  const cur = current.value
  const set = new Set([1, last, cur, cur - 1, cur + 1])
  if (cur <= 3) [2, 3, 4].forEach((n) => set.add(n))
  if (cur >= last - 2) [last - 1, last - 2, last - 3].forEach((n) => set.add(n))
  const sorted = [...set].filter((n) => n >= 1 && n <= last).sort((a, b) => a - b)
  const out = []
  let prev = 0
  for (const n of sorted) {
    if (n - prev > 1) out.push('…')
    out.push(n)
    prev = n
  }
  return out
})

function go(page) {
  if (page < 1 || page > lastPage.value || page === current.value) return
  emit('change', page)
}
</script>
