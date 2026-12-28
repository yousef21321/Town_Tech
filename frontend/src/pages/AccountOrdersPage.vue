<template>
  <div class="container section">
    <div class="page-head">
      <div>
        <h1>{{ t('auth.ordersTitle') }}</h1>
        <p>{{ t('auth.ordersSub') }}</p>
      </div>
    </div>

    <div class="with-summary">
      <div>
        <div v-if="loading" class="stack" aria-hidden="true">
          <div v-for="n in 3" :key="n" class="skeleton" style="block-size: 96px; border-radius: var(--r-md)"></div>
        </div>
        <div v-else-if="error" class="alert alert--error" role="alert">
          <Icon name="warning" :size="18" />
          <span>{{ error }}</span>
          <button type="button" class="btn btn--ghost btn--sm" @click="loadOrders">{{ t('common.retry') }}</button>
        </div>
        <EmptyState v-else-if="!orders.length" icon="receipt" :title="t('auth.ordersEmptyTitle')" :text="t('auth.ordersEmptyText')">
          <RouterLink class="btn btn--primary" to="/products">{{ t('cart.startShopping') }}</RouterLink>
        </EmptyState>
        <div v-else class="stack">
          <article v-for="order in orders" :key="order.id" class="card">
            <div class="card__body row row--between">
              <div class="stack stack--xs">
                <div class="row">
                  <span class="mono">{{ order.order_number }}</span>
                  <StatusBadge kind="order" :value="order.status" />
                </div>
                <span class="text-xs muted">{{ formatDate(order.created_at, locale) }} · {{ t('cart.itemCount', { count: order.items_count ?? order.items?.length ?? 0 }) }}</span>
              </div>
              <div class="row">
                <Price :value="order.total_egp" />
                <RouterLink class="btn btn--outline btn--sm" :to="`/account/orders/${order.id}`">
                  {{ t('auth.viewOrder') }}
                  <Icon name="chevron-left" :size="16" flip />
                </RouterLink>
              </div>
            </div>
          </article>
        </div>
      </div>

      <aside class="summary">
        <div class="card">
          <div class="card__body stack">
            <h2 class="h4 mb-0">{{ t('auth.profile') }}</h2>
            <div v-if="profileError" class="alert alert--error" role="alert">
              <Icon name="warning" :size="18" />
              <span>{{ profileError }}</span>
            </div>
            <form class="stack stack--sm" novalidate @submit.prevent="saveProfile">
              <div class="field">
                <label class="label" for="acc-name">{{ t('auth.name') }}</label>
                <input id="acc-name" v-model.trim="profile.name" class="input" :class="{ 'input--error': profileErrors.name }" type="text" autocomplete="name" />
                <span v-if="profileErrors.name" class="help help--error">{{ profileErrors.name }}</span>
              </div>
              <div class="field">
                <label class="label" for="acc-phone">{{ t('auth.phone') }}</label>
                <input id="acc-phone" :value="user?.phone" class="input" type="tel" dir="ltr" disabled />
              </div>
              <div class="field">
                <label class="label" for="acc-email">{{ t('auth.email') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
                <input id="acc-email" v-model.trim="profile.email" class="input" :class="{ 'input--error': profileErrors.email }" type="email" autocomplete="email" dir="ltr" />
                <span v-if="profileErrors.email" class="help help--error">{{ profileErrors.email }}</span>
              </div>
              <button type="submit" class="btn btn--primary btn--block" :disabled="savingProfile">
                {{ savingProfile ? t('common.saving') : t('common.save') }}
              </button>
            </form>
            <div class="divider"></div>
            <button type="button" class="btn btn--ghost btn--block" @click="doLogout">
              <Icon name="logout" :size="18" />
              {{ t('nav.logout') }}
            </button>
          </div>
        </div>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { apiError, extractErrors } from '@/api'
import { locale, t } from '@/i18n'
import { formatDate } from '@/utils/format'
import { user, logout, updateProfile } from '@/stores/auth'
import { toastOk, toastError } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Icon from '@/components/Icon.vue'

const router = useRouter()
const loading = ref(true)
const error = ref('')
const orders = ref([])
const savingProfile = ref(false)
const profileError = ref('')
const profileErrors = reactive({})
const profile = reactive({ name: user.value?.name || '', email: user.value?.email || '' })

async function loadOrders() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/account/orders')
    orders.value = Array.isArray(data) ? data : (data.data || [])
  } catch (e) {
    error.value = apiError(e, t('errors.generic'))
  } finally {
    loading.value = false
  }
}

async function saveProfile() {
  for (const k of Object.keys(profileErrors)) delete profileErrors[k]
  profileError.value = ''
  savingProfile.value = true
  try {
    const payload = { name: profile.name, email: profile.email || null }
    const updated = await updateProfile(payload)
    profile.name = updated.name || ''
    profile.email = updated.email || ''
    toastOk(t('auth.saved'))
  } catch (e) {
    const map = extractErrors(e)
    Object.assign(profileErrors, map)
    if (!Object.keys(map).length) profileError.value = apiError(e, t('errors.generic'))
  } finally {
    savingProfile.value = false
  }
}

async function doLogout() {
  await logout()
  toastOk(t('auth.loggedOut'))
  router.push('/')
}

onMounted(loadOrders)
</script>
