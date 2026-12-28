<script setup>
import { computed, ref, onMounted } from 'vue'
import { useRouter, useRoute, RouterLink } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useThemeStore } from '@/stores/theme.js'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import api from '@/api'

const authStore = useAuthStore()
const toast = useToastStore()
const themeStore = useThemeStore()
const colorMode = computed(() => themeStore.theme)
const logoSrc = '/logo.png'
const router = useRouter()
const route = useRoute()
const { t } = useI18n()

async function afterAuth() {
  if (['industor', 'designer'].includes(requestedRole.value)) {
    if (authStore.userRole === 'user') {
      try {
        await api.post('/api/role-change-requests', { requested_role: requestedRole.value })
      } catch (e) {
        toast.error(e.response?.data?.message || t('role_requests.send_error'))
      }
    }
    router.push('/dashboard')
    return
  }

  const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : ''
  router.push(redirect && redirect.startsWith('/') ? redirect : '/products')
}

const requestedRole = computed(() => (typeof route.query.role === 'string' ? route.query.role : ''))
const name = ref('')
const email = ref('')
const password = ref('')
const confirmPassword = ref('')
const showPassword = ref(false)
const showConfirmPassword = ref(false)
const currency = ref('EGP')
const error = ref('')
const loading = ref(false)

function initGoogleSignIn() {
  if (window.google?.accounts?.id) {
    window.google.accounts.id.initialize({
      client_id: import.meta.env.VITE_GOOGLE_CLIENT_ID,
      callback: handleGoogleCredential,
    })
    window.google.accounts.id.renderButton(
      document.getElementById('google-signin-btn-register'),
      { theme: 'outline', size: 'large', width: '100%', text: 'continue_with' }
    )
  }
}

onMounted(() => {
  initGoogleSignIn()
  if (!window.google?.accounts?.id) {
    const interval = setInterval(() => {
      initGoogleSignIn()
      if (window.google?.accounts?.id) clearInterval(interval)
    }, 200)
  }
})

async function handleGoogleCredential(response) {
  error.value = ''
  loading.value = true
  try {
    await authStore.googleLogin(response.credential)
    await afterAuth()
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

async function handleRegister() {
  error.value = ''
  if (password.value !== confirmPassword.value) {
    error.value = 'Passwords do not match.'
    return
  }
  loading.value = true
  try {
    await authStore.register(name.value, email.value, password.value, confirmPassword.value, currency.value)
    await afterAuth()
  } catch (e) {
    error.value = e.response?.data?.message || e.message
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="auth-page register-page" :class="{ 'register-dark': colorMode === 'dark' }">
    <div class="auth-bg-shapes">
      <div class="shape shape-1"></div>
      <div class="shape shape-2"></div>
      <div class="shape shape-3"></div>
    </div>

    <CContainer>
      <CRow class="justify-content-center align-items-center min-vh-100">
        <CCol :md="10" :lg="8" :xl="7">
          <CCard class="auth-card border-0 overflow-hidden">
            <CRow class="g-0">
              <CCol md="5" class="auth-brand-panel d-none d-md-flex flex-column align-items-center justify-content-center">
                <div class="auth-brand-content">
                  <RouterLink to="/">
                    <img :src="logoSrc" alt="Sahl Space" class="auth-logo mb-3" />
                  </RouterLink>
                  <h3 class="auth-brand-title">Sahl Space</h3>
                  <p class="auth-brand-desc">{{ $t('register.platform_desc') }}</p>
                  <div class="register-brand-highlights">
                    <div><span class="register-highlight-icon"><CIcon icon="cil-shield-alt" /></span><span>{{ $t('register.benefit_secure') }}</span></div>
                    <div><span class="register-highlight-icon"><CIcon icon="cil-people" /></span><span>{{ $t('register.benefit_community') }}</span></div>
                  </div>
                  <div class="auth-brand-divider"></div>
                  <p class="auth-brand-question">{{ $t('register.has_account') }}</p>
                  <CButton color="light" variant="outline" class="auth-brand-btn" @click="router.push({ path: '/pages/login', query: route.query })">
                    {{ $t('register.login') }}
                  </CButton>
                </div>
              </CCol>
              <CCol md="7">
                <CCardBody class="auth-form-body p-4 p-lg-5">
                  <div class="text-center d-md-none mb-4">
                    <RouterLink to="/">
                      <img :src="logoSrc" alt="Sahl Space" class="auth-logo-sm mb-2" />
                    </RouterLink>
                  </div>
                  <div class="auth-form-header">
                    <div class="register-kicker">{{ $t('register.kicker') }}</div>
                    <h3 class="fw-bold mb-1 auth-form-title">{{ $t('register.title') }}</h3>
                    <p class="mb-0 register-subtitle">{{ $t('register.subtitle') }}</p>
                  </div>

                  <div v-if="requestedRole === 'industor'" class="register-role-banner industor mb-3">
                    <span class="register-role-icon"><CIcon icon="cil-industry" /></span>
                    <span><strong>{{ $t('register.industor_title') }}</strong><small>{{ $t('register.industor_desc') }}</small></span>
                  </div>
                  <div v-else-if="requestedRole === 'designer'" class="register-role-banner designer mb-3">
                    <span class="register-role-icon"><CIcon icon="cil-color-border" /></span>
                    <span><strong>{{ $t('register.designer_title') }}</strong><small>{{ $t('register.designer_desc') }}</small></span>
                  </div>

                  <CAlert v-show="error" color="danger" class="py-2 auth-alert">{{ error }}</CAlert>

                  <CForm @submit.prevent="handleRegister" class="auth-form">
                    <div class="mb-3">
                      <label class="form-label small fw-semibold">{{ $t('register.full_name') }}</label>
                      <CInputGroup class="auth-input-group">
                        <CInputGroupText><CIcon icon="cil-user" /></CInputGroupText>
                        <CFormInput v-model="name" :placeholder="$t('register.full_name_placeholder')" autocomplete="name" required />
                      </CInputGroup>
                    </div>

                    <div class="mb-3">
                      <label class="form-label small fw-semibold">{{ $t('register.email') }}</label>
                      <CInputGroup class="auth-input-group">
                        <CInputGroupText><CIcon icon="cil-envelope" /></CInputGroupText>
                        <CFormInput v-model="email" type="email" :placeholder="$t('register.email_placeholder')" autocomplete="email" required />
                      </CInputGroup>
                    </div>

                    <div class="register-password-fields">
                      <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ $t('register.password') }}</label>
                        <CInputGroup class="auth-input-group">
                          <CInputGroupText><CIcon icon="cil-lock-locked" /></CInputGroupText>
                          <CFormInput v-model="password" :type="showPassword ? 'text' : 'password'" :placeholder="$t('register.password_placeholder')" autocomplete="new-password" required />
                          <button type="button" class="sahl-pw-toggle" aria-label="Toggle password" @click="showPassword = !showPassword">
                            <svg v-if="!showPassword" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg v-else viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                          </button>
                        </CInputGroup>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ $t('register.confirm_password') }}</label>
                        <CInputGroup class="auth-input-group">
                          <CInputGroupText><CIcon icon="cil-lock-locked" /></CInputGroupText>
                          <CFormInput v-model="confirmPassword" :type="showConfirmPassword ? 'text' : 'password'" :placeholder="$t('register.confirm_password_placeholder')" autocomplete="new-password" required />
                          <button type="button" class="sahl-pw-toggle" aria-label="Toggle confirm password" @click="showConfirmPassword = !showConfirmPassword">
                            <svg v-if="!showConfirmPassword" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg v-else viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                          </button>
                        </CInputGroup>
                      </div>
                    </div>

                    <div class="mb-4">
                      <label class="form-label small fw-semibold">{{ $t('register.currency') }}</label>
                      <div class="register-currency-note">
                        <span class="register-currency-icon"><CIcon icon="cil-globe-alt" /></span>
                        <span>{{ $t('register.auto_currency', { currency }) }}</span>
                      </div>
                    </div>

                    <div class="d-grid">
                      <CButton type="submit" color="primary" size="lg" class="auth-submit-btn" :disabled="loading">
                        <CSpinner v-if="loading" size="sm" class="me-2" />
                        <template v-else><CIcon icon="cil-user-plus" class="me-2" /></template>
                        {{ loading ? $t('register.creating_account') : $t('register.create_account') }}
                      </CButton>
                    </div>

                    <div class="text-center mt-3 mb-2">
                      <div class="divider-text mb-3">
                        <span>{{ $t('register.or') }}</span>
                      </div>
                      <div id="google-signin-btn-register" class="d-flex justify-content-center"></div>
                    </div>

                    <div class="text-center mt-3 d-md-none">
                      <span class="small register-mobile-login-label">{{ $t('register.has_account') }} </span>
                      <CButton color="link" class="auth-link p-0" @click="router.push({ path: '/pages/login', query: route.query })">
                        {{ $t('register.login') }}
                      </CButton>
                    </div>
                  </CForm>
                </CCardBody>
              </CCol>
            </CRow>
          </CCard>
        </CCol>
      </CRow>
    </CContainer>
  </div>
</template>

<style scoped>
.auth-page {
  position: relative;
  min-height: 100vh;
  display: flex;
  align-items: center;
  overflow: hidden;
  background: var(--cui-tertiary-bg);
}

.auth-bg-shapes {
  position: absolute;
  inset: 0;
  overflow: hidden;
  pointer-events: none;
  z-index: 0;
}
.auth-bg-shapes .shape {
  position: absolute;
  border-radius: 50%;
  filter: blur(80px);
  opacity: 0.1;
  animation: float-shape 8s ease-in-out infinite;
}
.auth-bg-shapes .shape-1 {
  width: 400px; height: 400px;
  background: var(--cui-primary, #E88900);
  top: -120px; left: -80px;
  animation-delay: 0s;
}
.auth-bg-shapes .shape-2 {
  width: 320px; height: 320px;
  background: var(--cui-info, #39f);
  bottom: -100px; right: -60px;
  animation-delay: -3s;
}
.auth-bg-shapes .shape-3 {
  width: 240px; height: 240px;
  background: var(--cui-success, #2eb85c);
  top: 30%; left: 60%;
  animation-delay: -6s;
}

@keyframes float-shape {
  0%, 100% { transform: translate(0, 0) scale(1); }
  33% { transform: translate(30px, -30px) scale(1.05); }
  66% { transform: translate(-20px, 20px) scale(0.95); }
}

.auth-card {
  border-radius: 20px;
  background: #1a1e2a;
  box-shadow: 0 24px 80px rgba(0, 0, 0, 0.25);
  animation: fade-up 0.6s ease-out;
  position: relative;
  z-index: 1;
}

.auth-brand-panel {
  background: linear-gradient(135deg, #fff8f0, #fff0e0);
  padding: 2rem;
  position: relative;
  overflow: hidden;
}
.auth-brand-panel::before {
  content: '';
  position: absolute;
  inset: 0;
  background: radial-gradient(ellipse at 30% 20%, rgba(232, 137, 0, 0.04) 0%, transparent 60%);
}
.auth-brand-panel::after {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 1px;
  background: linear-gradient(90deg, transparent, rgba(232, 137, 0, 0.1), transparent);
}

.auth-brand-content {
  text-align: center;
  color: #E88900;
  position: relative;
  z-index: 1;
  animation: fade-up 0.6s ease-out 0.15s both;
}

.auth-logo {
  height: 64px;
  width: auto;
  filter: drop-shadow(0 2px 8px rgba(232, 137, 0, 0.15));
}

.auth-brand-title {
  font-weight: 800;
  font-size: 1.5rem;
  margin-bottom: 0.4rem;
  color: #E88900;
}

.auth-brand-desc {
  font-size: 0.82rem;
  opacity: 0.7;
  line-height: 1.5;
  margin-bottom: 1rem;
  color: #6b5a4a;
}

.auth-brand-divider {
  width: 60px;
  height: 2px;
  background: rgba(232, 137, 0, 0.2);
  border-radius: 2px;
  margin: 0 auto 1rem;
}

.auth-brand-question {
  font-size: 0.82rem;
  opacity: 0.7;
  margin-bottom: 0.6rem;
  color: #6b5a4a;
}

.auth-brand-btn {
  border-radius: 50px;
  font-weight: 600;
  font-size: 0.85rem;
  padding: 0.4rem 1.6rem;
  border: 2px solid #E88900;
  color: #E88900;
  transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
  background: transparent;
}
.auth-brand-btn:hover {
  background: #E88900;
  color: #fff;
  transform: translateY(-2px);
  box-shadow: 0 4px 16px rgba(232, 137, 0, 0.25);
}

.auth-form-body {
  animation: fade-up 0.6s ease-out 0.25s both;
  background: #1a1e2a;
  color: rgba(255,255,255,0.85);
}

.auth-logo-sm {
  height: 48px;
  width: auto;
}

.auth-form-title {
  background: linear-gradient(135deg, #ff8c42, #EB9B26);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  color: #ff8c42;
}

.auth-alert {
  animation: slide-down 0.3s ease-out;
}

.auth-form {
  margin-top: 1rem;
}

.auth-input-group {
  border-radius: 10px;
  overflow: hidden;
  border: 1px solid rgba(255,255,255,0.08);
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
  background: rgba(255,255,255,0.04);
}
.auth-input-group:focus-within {
  border-color: #ff8c42;
  box-shadow: 0 0 0 3px rgba(255, 140, 66, 0.12);
}
.auth-input-group .input-group-text {
  background: transparent;
  border: none;
  color: rgba(255,255,255,0.4);
}
.auth-input-group .form-control {
  border: none;
  background: transparent;
  color: rgba(255,255,255,0.85);
}
.auth-input-group .form-control::placeholder {
  color: rgba(255,255,255,0.3);
}
.auth-input-group .form-control:focus {
  box-shadow: none;
}

.currency-group {
  flex-wrap: wrap;
}
.currency-option .btn {
  border-radius: 10px !important;
  font-weight: 500;
  font-size: 0.82rem;
  padding: 0.4rem 1rem;
  transition: all 0.2s ease;
  color: rgba(255,255,255,0.7);
  border-color: rgba(255,255,255,0.12);
}
.currency-option .btn:hover {
  transform: translateY(-1px);
  border-color: #ff8c42;
}

.auth-submit-btn {
  border-radius: 12px;
  font-weight: 600;
  padding: 0.65rem 1rem;
  transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
  box-shadow: 0 4px 20px rgba(232, 137, 0, 0.25);
  border: none;
}
.auth-submit-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 30px rgba(232, 137, 0, 0.4);
}
.auth-submit-btn:active {
  transform: translateY(0);
}

.auth-link {
  text-decoration: none;
  font-weight: 500;
  color: #ff8c42;
  transition: all 0.2s ease;
}
.auth-link:hover {
  color: #EB9B26;
  text-decoration: underline;
}

.divider-text {
  display: flex;
  align-items: center;
  gap: 12px;
  color: rgba(255,255,255,0.3);
  font-size: 0.82rem;
}
.divider-text::before,
.divider-text::after {
  content: '';
  flex: 1;
  height: 1px;
  background: rgba(255,255,255,0.08);
}

.register-page {
  min-height: 100svh;
  overflow-x: hidden;
  overflow-y: auto;
  align-items: flex-start;
  padding: clamp(18px, 4vh, 42px) 0;
  background:
    radial-gradient(ellipse at 12% 12%, rgba(190, 39, 20, .09), transparent 34%),
    radial-gradient(ellipse at 86% 82%, rgba(214, 154, 89, .11), transparent 32%),
    #f6f5f3;
}
.register-page :deep(.container) { position: relative; z-index: 1; }
.register-page .auth-card {
  border-radius: 24px;
  background: #fff;
  box-shadow: 0 28px 80px rgba(43, 29, 24, .14);
}
.register-page .auth-brand-panel {
  min-height: 680px;
  background: linear-gradient(155deg, #fff8f1 0%, #fbefe4 55%, #f6e8df 100%);
}
.register-page .auth-brand-panel::before {
  background: radial-gradient(ellipse at 15% 13%, rgba(232, 137, 0, .1), transparent 57%), radial-gradient(ellipse at 90% 85%, rgba(209, 147, 84, .12), transparent 48%);
}
.register-brand-highlights { display: grid; gap: 12px; margin: 28px 0 26px; text-align: start; }
.register-brand-highlights > div { display: flex; align-items: center; gap: 11px; color: #695b54; font-size: .8rem; font-weight: 600; }
.register-highlight-icon { display: grid; width: 34px; height: 34px; flex: 0 0 auto; place-items: center; border: 1px solid rgba(232, 137, 0, .1); border-radius: 11px; background: rgba(232, 137, 0, .065); color: #a71a0b; }
.register-page .auth-form-body { min-height: 680px; background: #fff; color: #292b31; }
.register-page .auth-form-header { margin-bottom: 25px; }
.register-kicker { margin-bottom: 7px; color: #b31b0c; font-size: .72rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
.register-page .auth-form-title { margin-bottom: 8px !important; background: linear-gradient(115deg, #a7190b, #d34b26); -webkit-background-clip: text; background-clip: text; }
.register-subtitle { max-width: 440px; color: #777780; font-size: .88rem; line-height: 1.65; }
.register-page .auth-form { margin-top: 0; }
.register-page .auth-form :deep(.form-label) { margin-bottom: 7px; color: #44444d !important; font-size: .79rem; }
.register-page .auth-input-group { min-height: 47px; border-color: #e6e5e7; border-radius: 12px; background: #fbfbfc; }
.register-page .auth-input-group:focus-within { border-color: #bd3826; background: #fff; box-shadow: 0 0 0 3px rgba(232, 137, 0, .09); }
.register-page .auth-input-group :deep(.input-group-text) { min-width: 44px; justify-content: center; color: #a49da0; }
.register-page .auth-input-group :deep(.form-control) { min-height: 45px; color: #292b31; }
.register-page .auth-input-group :deep(.form-control::placeholder) { color: #aaa7ac; opacity: 1; }
.register-page .auth-input-group :deep(.form-control:focus) { background: transparent; }
.register-page .sahl-pw-toggle { display: grid; width: 40px; place-items: center; border: 0; background: transparent; color: #8d8990; }
.register-page .sahl-pw-toggle:hover { color: #b31b0c; }
.register-role-banner { display: flex; align-items: center; gap: 12px; padding: 13px 15px; border: 1px solid; border-radius: 13px; }
.register-role-banner > span:last-child { display: grid; gap: 3px; }
.register-role-banner strong { font-size: .8rem; }
.register-role-banner small { font-size: .74rem; line-height: 1.5; }
.register-role-banner.industor { border-color: #f0d7c8; background: #fff6f0; color: #78402d; }
.register-role-banner.designer { border-color: #d7e5f7; background: #f2f7ff; color: #345579; }
.register-role-icon { display: grid; width: 38px; height: 38px; flex: 0 0 auto; place-items: center; border-radius: 11px; background: rgba(255,255,255,.8); font-size: 1.05rem; }
.register-currency-note { display: flex; align-items: center; gap: 10px; min-height: 47px; padding: 0 12px; border: 1px solid #eeecee; border-radius: 12px; background: #fbfbfc; color: #777780; font-size: .8rem; }
.register-currency-icon { display: grid; width: 30px; height: 30px; place-items: center; border-radius: 9px; background: rgba(232, 137, 0, .07); color: #b31b0c; }
.register-page .auth-submit-btn { min-height: 49px; border-radius: 12px; background: linear-gradient(110deg, #ba2111, #921707); font-weight: 700; box-shadow: 0 9px 22px rgba(151, 24, 10, .2); }
.register-page .auth-submit-btn:hover { background: linear-gradient(110deg, #a51d10, #7d1306); box-shadow: 0 12px 26px rgba(151, 24, 10, .26); }
.register-page .divider-text { color: #9c989d; }
.register-page .divider-text::before, .register-page .divider-text::after { background: #ebe9eb; }
.register-page .auth-link { color: #ad1c0c; }
.register-mobile-login-label { color: #777780; }
.register-page.register-dark {
  background: radial-gradient(ellipse at 12% 12%, rgba(190, 39, 20, .12), transparent 34%), #11141b;
}
.register-page.register-dark .auth-card, .register-page.register-dark .auth-form-body { background: #1b1e27; color: #f0eff2; }
.register-page.register-dark .auth-brand-panel { background: linear-gradient(155deg, #28232a, #211d24); }
.register-page.register-dark .auth-brand-title, .register-page.register-dark .register-kicker { color: #ff9879; }
.register-page.register-dark .auth-brand-desc, .register-page.register-dark .auth-brand-question, .register-page.register-dark .register-brand-highlights > div { color: #b7afb5; }
.register-page.register-dark .register-highlight-icon { border-color: rgba(255, 152, 121, .16); background: rgba(255, 152, 121, .09); color: #ff9879; }
.register-page.register-dark .register-subtitle { color: #a7a5ae; }
.register-page.register-dark .auth-form :deep(.form-label) { color: #d7d4da !important; }
.register-page.register-dark .auth-input-group, .register-page.register-dark .register-currency-note { border-color: #393943; background: #22252f; }
.register-page.register-dark .auth-input-group:focus-within { border-color: #ff8c70; background: #22252f; box-shadow: 0 0 0 3px rgba(255, 140, 112, .11); }
.register-page.register-dark .auth-input-group :deep(.form-control) { color: #f3f1f5; }
.register-page.register-dark .auth-input-group :deep(.form-control::placeholder) { color: #85838d; }
.register-page.register-dark .register-role-banner.industor { border-color: rgba(235, 141, 98, .25); background: rgba(184, 67, 24, .12); color: #ffc1a2; }
.register-page.register-dark .register-role-banner.designer { border-color: rgba(104, 159, 219, .25); background: rgba(43, 105, 169, .14); color: #b9d8fa; }
.register-page.register-dark .register-currency-note { color: #aaa7b0; }
.register-page.register-dark .divider-text { color: #85828b; }
.register-page.register-dark .divider-text::before, .register-page.register-dark .divider-text::after { background: #383740; }
.register-page.register-dark .register-mobile-login-label { color: #aaa7b0; }
@media (max-width: 767.98px) {
  .register-page { padding: 12px 0 22px; }
  .register-page .auth-card, .register-page .auth-form-body { min-height: 0; }
  .register-page .auth-form-body { padding: 26px 22px !important; }
  .register-page .auth-form-header { margin-bottom: 21px; }
}

@keyframes fade-up {
  from { opacity: 0; transform: translateY(24px); }
  to { opacity: 1; transform: translateY(0); }
}

@keyframes slide-down {
  from { opacity: 0; transform: translateY(-12px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>
