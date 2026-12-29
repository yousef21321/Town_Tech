<template>
  <div class="container section">
    <div class="auth-card card">
      <div class="card__body stack">
        <div>
          <h1 class="h2">{{ t('auth.loginTitle') }}</h1>
          <p class="muted text-sm mb-0 mt-4">{{ t('auth.loginSub') }}</p>
        </div>

        <div v-if="generalError" class="alert alert--error" role="alert">
          <Icon name="warning" :size="18" />
          <span>{{ generalError }}</span>
        </div>

        <form class="stack" novalidate @submit.prevent="submit">
          <div class="field">
            <label class="label" for="login-phone">{{ t('auth.phone') }}</label>
            <input id="login-phone" v-model.trim="form.phone" class="input" :class="{ 'input--error': errors.phone }" type="tel" inputmode="tel" autocomplete="username" dir="ltr" placeholder="01xxxxxxxxx" />
            <span v-if="errors.phone" class="help help--error">{{ errors.phone }}</span>
          </div>
          <div class="field">
            <label class="label" for="login-password">{{ t('auth.password') }}</label>
            <input id="login-password" v-model="form.password" class="input" :class="{ 'input--error': errors.password }" type="password" autocomplete="current-password" />
            <span v-if="errors.password" class="help help--error">{{ errors.password }}</span>
          </div>
          <button type="submit" class="btn btn--primary btn--lg btn--block" :disabled="submitting">
            {{ submitting ? t('auth.loggingIn') : t('auth.login') }}
          </button>
        </form>

        <p class="text-sm muted mb-0 text-center">
          {{ t('auth.noAccount') }}
          <RouterLink class="link" :to="{ path: '/register', query: route.query.redirect ? { redirect: route.query.redirect } : {} }">{{ t('auth.createOne') }}</RouterLink>
        </p>
        <p class="text-xs muted mb-0 text-center"><RouterLink class="link" to="/forgot-password">{{ t('auth.forgot') }}</RouterLink></p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { t } from '@/i18n'
import { login, isLoggedIn, user } from '@/stores/auth'
import { refreshCart } from '@/stores/cart'
import { extractErrors, apiError } from '@/api'
import { toastOk } from '@/stores/ui'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()
const form = reactive({ phone: '', password: '' })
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
  if (!form.phone || !form.password) {
    if (!form.phone) errors.phone = t('errors.required')
    if (!form.password) errors.password = t('errors.required')
    return
  }
  submitting.value = true
  try {
    const logged = await login(form.phone, form.password)
    toastOk(t('auth.welcome', { name: logged.name }))
    refreshCart().catch(() => {})
    const redirect = safeRedirect()
    if (redirect) router.push(redirect)
    else if (logged.role === 'admin') router.push('/admin')
    else router.push('/')
  } catch (e) {
    const map = extractErrors(e)
    Object.assign(errors, map)
    if (!Object.keys(map).length) generalError.value = apiError(e, t('errors.generic'))
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  if (isLoggedIn.value) {
    const redirect = safeRedirect()
    router.replace(redirect || (user.value?.role === 'admin' ? '/admin' : '/'))
  }
})
</script>
