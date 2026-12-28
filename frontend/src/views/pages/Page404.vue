<script setup>
import { useI18n } from 'vue-i18n'
const { locale } = useI18n()
</script>

<template>
  <div class="sahl-404-wrap min-vh-100 d-flex align-items-center justify-content-center px-3">
    <div class="sahl-404-card text-center">
      <div class="sahl-404-code">404</div>
      <h1 class="h3 fw-bold mb-2">
        {{ locale === 'ar' ? 'الصفحة غير موجودة' : 'Page Not Found' }}
      </h1>
      <p class="text-body-secondary mb-4">
        {{
          locale === 'ar'
            ? 'عذراً، الرابط الذي تحاول الوصول إليه غير متاح أو تم نقله.'
            : 'Sorry, the page you are looking for does not exist or has been moved.'
        }}
      </p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <RouterLink to="/dashboard">
          <CButton color="primary" size="lg">
            {{ locale === 'ar' ? 'العودة للرئيسية' : 'Back to Home' }}
          </CButton>
        </RouterLink>
        <RouterLink to="/products">
          <CButton color="outline-primary" size="lg">
            {{ locale === 'ar' ? 'تصفح المنتجات' : 'Browse Products' }}
          </CButton>
        </RouterLink>
      </div>
    </div>
  </div>
</template>

<style scoped>
.sahl-404-card {
  max-width: 520px;
  width: 100%;
  padding: 3rem 2rem;
  border-radius: 24px;
  background: var(--sahl-surface, #fff);
  border: 1px solid var(--sahl-border, rgba(24, 19, 18, 0.08));
  box-shadow: var(--sahl-shadow-md, 0 14px 36px rgba(24, 19, 18, 0.09));
}

.sahl-404-code {
  font-size: clamp(4.5rem, 12vw, 6.5rem);
  font-weight: 800;
  line-height: 1;
  margin-bottom: 0.75rem;
  background: var(--gradient-primary, linear-gradient(135deg, #E88900, #EDA133));
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}
</style>
