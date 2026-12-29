<template>
  <div>
    <div class="page-banner">
      <div class="container">
        <nav class="breadcrumb" style="padding-block-start: 0" :aria-label="t('nav.menu')">
          <RouterLink to="/">{{ t('nav.home') }}</RouterLink>
          <span class="breadcrumb__sep">/</span>
          <span>{{ t('static.contactTitle') }}</span>
        </nav>
        <h1>{{ t('static.contactTitle') }}</h1>
        <p class="muted mb-0 mt-4">{{ t('static.contactLead') }}</p>
      </div>
    </div>

    <div class="container section section--tight">
      <div class="grid grid--3">
        <article class="card">
          <div class="card__body stack stack--sm">
            <span class="compat__icon"><Icon name="phone" :size="22" /></span>
            <h2 class="h4 mb-0">{{ t('contact.phone') }}</h2>
            <a v-if="settings.phone" class="link num" dir="ltr" :href="`tel:${digitsPhone(settings.phone)}`">{{ settings.phone }}</a>
            <p class="text-xs muted mb-0">{{ t('contact.hoursValue') }}</p>
          </div>
        </article>
        <article class="card">
          <div class="card__body stack stack--sm">
            <span class="compat__icon"><Icon name="phone" :size="22" /></span>
            <h2 class="h4 mb-0">{{ t('contact.whatsapp') }}</h2>
            <a v-if="whatsappUrl" class="btn btn--outline btn--sm" :href="whatsappUrl" target="_blank" rel="noopener">
              {{ t('contact.whatsappCta') }}
            </a>
            <p class="text-xs muted mb-0">{{ t('contact.formNote') }}</p>
          </div>
        </article>
        <article class="card">
          <div class="card__body stack stack--sm">
            <span class="compat__icon"><Icon name="map-pin" :size="22" /></span>
            <h2 class="h4 mb-0">{{ t('contact.address') }}</h2>
            <p class="text-sm muted mb-0">{{ locale === 'en' ? (settings.address_en || '—') : (settings.address || '—') }}</p>
            <a v-if="settings.phone" class="btn btn--primary btn--sm" :href="`tel:${digitsPhone(settings.phone)}`">
              <Icon name="phone" :size="18" />
              {{ t('contact.callCta') }}
            </a>
          </div>
        </article>
      </div>

      <div class="card mt-6">
        <div class="card__body row row--between">
          <div>
            <h2 class="h3 mb-0">{{ t('contact.hours') }}</h2>
            <p class="text-sm muted mb-0 mt-4">{{ t('contact.hoursValue') }}</p>
          </div>
          <a v-if="whatsappUrl" class="btn btn--primary" :href="whatsappUrl" target="_blank" rel="noopener">
            <Icon name="phone" :size="18" />
            {{ t('contact.whatsappCta') }}
          </a>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { locale } from '@/i18n'
import { t } from '@/i18n'
import { settings, whatsappUrl, digitsPhone, loadSettings } from '@/stores/settings'
import Icon from '@/components/Icon.vue'

onMounted(() => { loadSettings() })
</script>
