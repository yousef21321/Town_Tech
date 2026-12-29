<template>
  <div class="container section">
    <div class="auth-card card"><div class="card__body stack">
      <div><h1 class="h2">{{ t('auth.resetRequestTitle') }}</h1><p class="muted text-sm mb-0 mt-4">{{ t('auth.resetRequestText') }}</p></div>
      <div v-if="message" class="alert" :class="sent ? 'alert--success' : 'alert--error'" role="status">{{ message }}</div>
      <form class="stack" @submit.prevent="submit">
        <div class="field"><label class="label" for="reset-email">{{ t('common.email') }}</label><input id="reset-email" v-model.trim="email" class="input" type="email" autocomplete="email" required dir="ltr" /></div>
        <p class="help mb-0">{{ t('auth.resetEmailRequired') }}</p>
        <button class="btn btn--primary btn--lg btn--block" type="submit" :disabled="busy">{{ busy ? t('common.loading') : t('auth.sendResetLink') }}</button>
      </form>
      <RouterLink class="link text-sm text-center" to="/login">{{ t('auth.backToLogin') }}</RouterLink>
    </div></div>
  </div>
</template>
<script setup>
import { ref } from 'vue'
import api from '@/api'
import { t } from '@/i18n'

const email = ref('')
const busy = ref(false)
const sent = ref(false)
const message = ref('')
async function submit() {
  busy.value = true; message.value = ''; sent.value = false
  try {
    await api.post('/api/auth/password/email', { email: email.value })
    sent.value = true
    message.value = t('auth.resetIfAccountExists')
  } catch (error) {
    message.value = ['password_reset_mail_failed', 'password_reset_mail_unconfigured'].includes(error?.response?.data?.code) ? t('auth.resetMailFailed') : error?.response?.status === 429 ? t('auth.resetRateLimited') : t('errors.generic')
  } finally { busy.value = false }
}
</script>
