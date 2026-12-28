<template>
  <RouterView />
  <ToastHost />
  <AppModal
    :open="confirmState.open"
    :title="confirmState.title || t('common.confirm')"
    @close="answerConfirm(false)"
  >
    <p class="mb-0">{{ confirmState.message }}</p>
    <template #foot>
      <button type="button" class="btn btn--ghost" @click="answerConfirm(false)">
        {{ confirmState.cancelLabel || t('common.cancel') }}
      </button>
      <button
        type="button"
        class="btn"
        :class="confirmState.danger ? 'btn--danger' : 'btn--primary'"
        @click="answerConfirm(true)"
      >
        {{ confirmState.confirmLabel || t('common.confirm') }}
      </button>
    </template>
  </AppModal>
</template>

<script setup>
import { t } from '@/i18n'
import { confirmState, answerConfirm } from '@/stores/ui'
import ToastHost from '@/components/ToastHost.vue'
import AppModal from '@/components/AppModal.vue'
</script>
