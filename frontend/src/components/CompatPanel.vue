<template>
  <div class="compat" :class="panelClass" role="status">
    <Icon :name="icon" :size="20" />
    <div class="compat__body">
      <strong>{{ title }}</strong>
      <span v-if="!hasSelection" class="text-sm">{{ t('build.needBuildText') }}</span>
      <template v-else>
        <span v-if="missingLabels.length" class="text-sm">
          {{ t('build.missingRequired', { slots: missingLabels.join('، ') }) }}
        </span>
        <span v-if="preview?.stock_problem" class="text-sm">{{ preview.stock_problem }}</span>
        <span v-if="state === 'ok'" class="text-sm">{{ t('build.compatOkText') }}</span>
        <ul v-if="issues.length" class="warn-list text-sm">
          <li v-for="(issue, idx) in issues.slice(0, 4)" :key="idx">
            {{ localized(issue, 'message') }}
          </li>
        </ul>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { localized, t } from '@/i18n'
import { buildConfig, selection } from '@/stores/build'
import Icon from './Icon.vue'

const props = defineProps({
  preview: { type: Object, default: null },
})

const hasSelection = computed(() => Object.keys(selection.value).length > 0)
const missingLabels = computed(() => {
  const slots = buildConfig.value.slots || []
  const missing = slots.filter((s) => s.required && !selection.value[s.key])
  if (missing.length) return missing.map((s) => localized(s, 'label'))
  return []
})
const hard = computed(() => props.preview?.hard_issues || [])
const soft = computed(() => props.preview?.soft_issues || [])
const issues = computed(() => [...hard.value, ...soft.value])
const missing = computed(() => missingLabels.value.length > 0 || (props.preview?.missing_required_slots || []).length > 0)

const state = computed(() => {
  if (!hasSelection.value) return 'idle'
  if (hard.value.length || props.preview?.stock_problem || props.preview?.can_add_to_cart === false) return 'bad'
  if (missing.value || soft.value.length) return 'warn'
  return 'ok'
})
const panelClass = computed(() => {
  if (state.value === 'idle') return 'compat--idle'
  if (state.value === 'bad') return 'compat--bad'
  if (state.value === 'warn') return 'compat--warn'
  return ''
})
const icon = computed(() => {
  if (state.value === 'ok') return 'check'
  if (state.value === 'bad' || state.value === 'warn') return 'warning'
  return 'info'
})
const title = computed(() => {
  if (!hasSelection.value) return t('build.needBuild')
  if (state.value === 'ok') return t('build.compatOk')
  if (state.value === 'bad') return t('build.compatBad')
  return t('build.compatWarn')
})
</script>
