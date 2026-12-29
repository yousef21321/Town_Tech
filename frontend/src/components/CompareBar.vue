<template>
  <div v-if="compareCount" class="compare-bar" role="region" :aria-label="t('compare.title')">
    <div class="compare-bar__items"><span>{{ t('compare.selected', { count: compareCount }) }}</span><span class="compare-bar__ids">{{ itemNames }}</span></div>
    <div class="row"><button type="button" class="btn btn--ghost btn--sm" @click="clearCompare">{{ t('compare.clear') }}</button><RouterLink v-if="compareCount >= 2" class="btn btn--primary btn--sm" :to="`/compare?ids=${compareIds.join(',')}`">{{ t('compare.action') }}</RouterLink><button v-else type="button" class="btn btn--primary btn--sm" disabled>{{ t('compare.action') }}</button></div>
  </div>
</template>
<script setup>
import { computed } from 'vue'
import { compareIds, compareItems, compareCount, clearCompare } from '@/stores/compare'
import { localized, t } from '@/i18n'
const itemNames = computed(() => compareItems.value.map((item) => localized(item, 'name') || `#${item.id}`).join(' · '))
</script>
