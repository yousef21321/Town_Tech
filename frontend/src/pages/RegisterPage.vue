<template>
  <div class="container section">
    <div class="auth-card card">
      <div class="card__body stack">
        <div>
          <h1 class="h2">{{ t('auth.registerTitle') }}</h1>
          <p class="muted text-sm mb-0 mt-4">{{ t('auth.registerSub') }}</p>
        </div>

        <div v-if="generalError" class="alert alert--error" role="alert">
          <Icon name="warning" :size="18" />
          <span>{{ generalError }}</span>
        </div>

        <form class="stack" novalidate @submit.prevent="submit">
          <div class="field">
            <label class="label" for="reg-name">{{ t('auth.name') }} <span class="text-danger">*</span></label>
            <input id="reg-name" v-model.trim="form.name" class="input" :class="{ 'input--error': errors.name }" type="text" autocomplete="name" />
            <span v-if="errors.name" class="help help--error">{{ errors.name }}</span>
          </div>
          <div class="field">
            <label class="label" for="reg-phone">{{ t('auth.phone') }} <span class="text-danger">*</span></label>
            <input id="reg-phone" v-model.trim="form.phone" class="input" :class="{ 'input--error': errors.phone }" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="01xxxxxxxxx" />
            <span v-if="errors.phone" class="help help--error">{{ errors.phone }}</span>
            <span v-else class="help">{{ t('auth.phoneHelp') }}</span>
          </div>
          <div class="field">
            <label class="label" for="reg-email">{{ t('auth.email') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
            <input id="reg-email" v-model.trim="form.email" class="input" :class="{ 'input--error': errors.email }" type="email" autocomplete="email" dir="ltr" />
            <span v-if="errors.email" class="help help--error">{{ errors.email }}</span>
          </div>
          <div class="field">
            <label class="label" for="reg-password">{{ t('auth.password') }} <span class="text-danger">*</span></label>
            <input id="reg-password" v-model="form.password" class="input" :class="{ 'input--error': errors.password }" type="password" autocomplete="new-password" />
            <span v-if="errors.password" class="help help--error">{{ errors.password }}</span>
            <span v-else class="help">{{ t('auth.passwordHelp') }}</span>
          </div>
          <div class="field">
            <label class="label" for="reg-password2">{{ t('auth.passwordConfirm') }} <span class="text-danger">*</span></label>
            <input id="reg-password2" v-model="form.password_confirmation" class="input" :class="{ 'input--error': errors.password_confirmation }" type="password" autocomplete="new-password" />
            <span v-if="errors.password_confirmation" class="help help--error">{{ errors.password_confirmation }}</span>
          </div>
          <button type="submit" class="btn btn--primary btn--lg btn--block" :disabled="submitting">
            {{ submitting ? t('auth.registering') : t('auth.register') }}
          </button>
        </form>

        <p class="text-sm muted mb-0 text-center">
          {{ t('auth.haveAccount') }}
          <RouterLink class="link" :to="{ path: '/login', query: route.query.redirect ? { redirect: route.query.redirect } : {} }">{{ t('auth.loginNow') }}</RouterLink>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { t } from '@/i18n'
import { register, isLoggedIn } from '@/stores/auth'
import { refreshCart } from '@/stores/cart'
import { extractErrors, apiError } from '@/api'
import { toastOk } from '@/stores/ui'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()
const form = reactive({ name: '', phone: '', email: '', password: '', password_confirmation: '' })
const errors = reactive({})
const generalError = ref('')
const submitting = ref(false)

function safeRedirect() {
  const r = String(route.query.redirect || '')
  if (r.startsWith('/') && !r.startsWith('//')) return r
  return null
}

async function submit() {
  for (const k of Object.keys(errors)) delete errors[k]
  generalError.value = ''
  submitting.value = true
  try {
    const payload = { ...form }
    if (!payload.email) delete payload.email
    const created = await register(payload)
    toastOk(t('auth.welcome', { name: created.name }))
    refreshCart().catch(() => {})
    router.push(safeRedirect() || '/')
  } catch (e) {
    const map = extractErrors(e)
    Object.assign(errors, map)
    if (!Object.keys(map).length) generalError.value = apiError(e, t('errors.generic'))
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  if (isLoggedIn.value) router.replace(safeRedirect() || '/')
})
</script>
