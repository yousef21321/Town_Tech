<script setup>
import { computed } from 'vue'
import { useThemeStore } from '@/stores/theme.js'

const themeStore = useThemeStore()
const logoSrc = '/logo.png'
const year = new Date().getFullYear()
</script>

<template>
  <CFooter class="sahl-footer mt-4">
    <div class="sahl-footer-accent" aria-hidden="true"></div>
    <div class="sahl-footer-bar">
      <div class="sahl-footer-brand">
        <RouterLink to="/" class="sahl-footer-logo-link" aria-label="Sahl Space">
          <img :src="logoSrc" alt="Sahl Space" class="sahl-footer-logo" loading="lazy" />
        </RouterLink>
        <span class="sahl-footer-copy">
          <strong class="sahl-footer-brand-name">Sahl Space</strong> &copy; {{ year }} {{ $t('footer.all_rights') }}
        </span>
      </div>

      <nav class="sahl-footer-links">
        <RouterLink to="/pages/privacy-policy" class="sahl-footer-link">{{ $t('footer.privacy_policy') }}</RouterLink>
        <RouterLink to="/pages/refund-policy" class="sahl-footer-link">{{ $t('footer.refund_policy') }}</RouterLink>
        <RouterLink to="/pages/shipping-policy" class="sahl-footer-link">{{ $t('footer.shipping_policy') }}</RouterLink>
        <RouterLink to="/pages/contact" class="sahl-footer-link">{{ $t('footer.contact_us') }}</RouterLink>
      </nav>

      <div class="sahl-footer-socials">
        <a href="https://www.youtube.com/@SahlSpace" target="_blank" rel="noopener" class="social-link" aria-label="YouTube" title="YouTube">
          <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
        </a>
        <a href="https://www.facebook.com/profile.php?id=61580459966371" target="_blank" rel="noopener" class="social-link" aria-label="Facebook" title="Facebook">
          <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
        </a>
        <a href="https://www.instagram.com/sahldesign/?hl=en" target="_blank" rel="noopener" class="social-link" aria-label="Instagram" title="Instagram">
          <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/></svg>
        </a>
        <a href="https://www.tiktok.com/@sahldesign" target="_blank" rel="noopener" class="social-link" aria-label="TikTok" title="TikTok">
          <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
        </a>
      </div>
    </div>
  </CFooter>
</template>

<style scoped>
.sahl-footer {
  position: relative;
  display: block !important;
  padding: 0 !important;
  min-height: auto !important;
  background: var(--sahl-surface, #fff) !important;
  border-top: 1px solid var(--sahl-border, rgba(24, 19, 18, 0.08)) !important;
}

.sahl-footer-accent {
  height: 2px;
  width: 100%;
  background: linear-gradient(90deg, transparent 0%, #E88900 25%, #EB9B26 50%, #EDA133 75%, transparent 100%);
  opacity: 0.78;
}

.sahl-footer-bar {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem 1.25rem;
  padding: 0.7rem clamp(1rem, 3vw, 2.25rem);
  padding-inline-end: max(clamp(1rem, 3vw, 2.25rem), 88px);
}

.sahl-footer-brand {
  display: inline-flex;
  align-items: center;
  gap: 0.65rem;
}

.sahl-footer-logo-link {
  display: inline-flex;
  transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.25s ease;
}

.sahl-footer-logo-link:hover {
  transform: scale(1.08);
  filter: drop-shadow(0 3px 10px rgba(235, 155, 38, 0.35));
}

.sahl-footer-logo {
  height: 40px;
  width: auto;
  object-fit: contain;
  border-radius: 8px;
}

.sahl-footer-copy {
  font-size: 0.8rem;
  color: var(--sahl-muted, #6b6260);
}

.sahl-footer-brand-name {
  color: var(--sahl-crimson, #E88900);
  font-weight: 700;
}

.sahl-footer-links {
  display: inline-flex;
  align-items: center;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.35rem 1rem;
}

.sahl-footer-link {
  font-size: 0.81rem;
  font-weight: 600;
  color: var(--sahl-muted, #6b6260);
  text-decoration: none;
  padding: 0.2rem 0.45rem;
  border-radius: 8px;
  transition: color 0.2s ease, background-color 0.2s ease;
}

.sahl-footer-link:hover {
  color: var(--sahl-crimson, #E88900);
  background: var(--sahl-brand-soft, rgba(232, 137, 0, 0.08));
}

.sahl-footer-socials {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.social-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 10px;
  background: var(--sahl-surface-soft, #faf7f5);
  border: 1px solid var(--sahl-border-strong, rgba(24, 19, 18, 0.12));
  color: var(--sahl-ink, #080A0C);
  transition:
    transform 0.24s cubic-bezier(0.34, 1.56, 0.64, 1),
    background 0.2s ease,
    color 0.2s ease,
    border-color 0.2s ease,
    box-shadow 0.2s ease;
}

.social-link:hover {
  background: var(--gradient-primary, linear-gradient(135deg, #E88900, #EDA133));
  border-color: transparent;
  color: #fff;
  transform: translateY(-2px) scale(1.06);
  box-shadow: 0 5px 14px rgba(232, 137, 0, 0.28);
}

@media (max-width: 767.98px) {
  .sahl-footer-bar {
    flex-direction: column;
    justify-content: center;
    text-align: center;
    padding: 0.85rem 1rem 4.8rem;
  }
}
</style>
