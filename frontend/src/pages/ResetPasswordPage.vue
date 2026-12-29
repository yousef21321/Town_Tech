<template>
  <div class="container section">
    <div class="auth-card card"><div class="card__body stack">
      <div><h1 class="h2">{{ t('auth.newPasswordTitle') }}</h1><p class="muted text-sm mb-0 mt-4">{{ t('auth.newPasswordText') }}</p></div>
      <div v-if="message" class="alert" :class="done ? 'alert--success' : 'alert--error'" role="status">{{ message }}</div>
      <form v-if="!done && token && email" class="stack" @submit.prevent="submit">
        <div class="field"><label class="label" for="new-password">{{ t('auth.password') }}</label><input id="new-password" v-model="form.password" class="input" type="password" autocomplete="new-password" minlength="8" required /></div>
        <div class="field"><label class="label" for="confirm-password">{{ t('auth.confirmPassword') }}</label><input id="confirm-password" v-model="form.password_confirmation" class="input" type="password" autocomplete="new-password" minlength="8" required /></div>
        <button class="btn btn--primary btn--lg btn--block" type="submit" :disabled="busy || !token || !email">{{ busy ? t('common.loading') : t('auth.setNewPassword') }}</button>
      </form>
      <RouterLink class="link text-sm text-center" to="/login">{{ t('auth.backToLogin') }}</RouterLink>
    </div></div>
  </div>
</template>
<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/api'
import { t } from '@/i18n'

const route = useRoute()
const token = String(route.query.token || '')
const email = String(route.query.email || '')
const form = ref({ password: '', password_confirmation: '' })
const busy = ref(false)
const done = ref(false)
const message = ref(!token || !email ? t('auth.resetLinkInvalid') : '')
async function submit() {
  busy.value = true; message.value = ''
  try {
    await api.post('/api/auth/password/reset', { token, email, ...form.value })
    done.value = true; message.value = t('auth.passwordResetDone')
  } catch (error) {
    message.value = error?.response?.data?.status === 'passwords.token' ? t('auth.resetLinkInvalid') : error?.response?.status === 422 ? t('auth.resetLinkInvalid') : t('errors.generic')
  } finally { busy.value = false }
}
</script>
