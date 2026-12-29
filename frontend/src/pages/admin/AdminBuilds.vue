<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ t('admin.builds') }}</h1>
        <p>{{ t('admin.buildsSub') }}</p>
      </div>
      <RouterLink class="btn btn--primary btn--sm" to="/admin/builds/new">
        <Icon name="plus" :size="18" />
        {{ t('admin.newBuild') }}
      </RouterLink>
    </div>

    <div class="tabs" role="tablist">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        type="button"
        role="tab"
        class="tab"
        :class="{ 'tab--active': filters.tab === tab.key }"
        :aria-selected="filters.tab === tab.key"
        @click="setTab(tab.key)"
      >
        {{ t(tab.label) }}
        <span class="tab__count num">{{ tab.count }}</span>
      </button>
    </div>

    <div class="card">
      <div class="card__body stack stack--sm">
        <div class="admin-filters">
          <form class="search" role="search" @submit.prevent="applyFilters">
            <span class="search__icon"><Icon name="search" :size="18" /></span>
            <input
              v-model.trim="filters.q"
              class="input"
              type="search"
              :placeholder="filters.tab === 'requests' ? t('admin.searchUsers') : t('admin.searchBuilds')"
              :aria-label="t('common.search')"
            />
          </form>
          <select v-if="filters.tab !== 'requests'" v-model="filters.use_case" class="select" :aria-label="t('admin.useCase')" @change="applyFilters">
            <option value="">{{ t('admin.useCase') }}</option>
            <option v-for="u in useCases" :key="u" :value="u">{{ t(`useCase.${u}`) }}</option>
          </select>
          <select v-if="filters.tab !== 'requests'" v-model="filters.platform" class="select" :aria-label="t('admin.platform')" @change="applyFilters">
            <option value="">{{ t('admin.allPlatforms') }}</option>
            <option value="amd">Ryzen (AMD)</option>
            <option value="intel">Intel</option>
          </select>
          <select v-if="filters.tab === 'requests'" v-model="filters.request_status" class="select" :aria-label="t('admin.requestStatus')" @change="applyFilters">
            <option value="">{{ t('admin.requestStatus') }}</option>
            <option value="new">{{ t('status.requestNew') }}</option>
            <option value="contacted">{{ t('status.requestContacted') }}</option>
            <option value="converted">{{ t('status.requestConverted') }}</option>
            <option value="closed">{{ t('status.requestClosed') }}</option>
          </select>
          <button type="button" class="btn btn--ghost btn--sm" @click="resetFilters">{{ t('common.reset') }}</button>
        </div>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="card__body stack" aria-hidden="true">
        <div v-for="n in 5" :key="n" class="skeleton" style="block-size: 52px"></div>
      </div>
      <div v-else-if="error" class="card__body alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ error }}</span>
        <button type="button" class="btn btn--ghost btn--sm" @click="load">{{ t('common.retry') }}</button>
      </div>
      <EmptyState
        v-else-if="!rows.length"
        :icon="filters.tab === 'requests' ? 'wrench' : 'layers'"
        :title="filters.tab === 'requests' ? t('admin.noRequestsTitle') : t('common.noData')"
        :text="filters.tab === 'requests' ? t('admin.requestEmpty') : t('admin.buildsSub')"
      >
        <RouterLink v-if="filters.tab !== 'requests'" class="btn btn--primary" to="/admin/builds/new">{{ t('admin.newBuild') }}</RouterLink>
      </EmptyState>

      <template v-else-if="filters.tab === 'requests'">
        <div class="table-wrap">
          <table class="table table--dense">
            <thead>
              <tr>
                <th>{{ t('admin.requestCustomer') }}</th>
                <th>{{ t('admin.orderTotal') }}</th>
                <th>{{ t('admin.parts') }}</th>
                <th>{{ t('admin.requestStatus') }}</th>
                <th>{{ t('common.date') }}</th>
                <th class="text-end">{{ t('common.actions') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="b in rows" :key="b.id">
                <td>
                  <div class="cell-main">
                    <span>
                      <span class="cell-main__title">
                        {{ b.customer_name || t('admin.requestNoCustomer') }}
                        <span v-if="b.request_status === 'new'" class="badge badge--accent">{{ t('admin.requestNewBadge') }}</span>
                        <span v-if="b.converted_order_id" class="badge badge--ok">{{ t('status.requestConverted') }}</span>
                      </span>
                      <span class="cell-main__meta">
                        <span v-if="b.customer_phone" class="num" dir="ltr">{{ b.customer_phone }}</span>
                        <template v-if="b.customer_phone"> · </template>
                        {{ b.name }}
                      </span>
                    </span>
                  </div>
                </td>
                <td><Price :value="b.total_egp" size="sm" /></td>
                <td><span class="num">{{ b.parts_count }}</span></td>
                <td><StatusBadge kind="request" :value="b.request_status || 'new'" /></td>
                <td class="text-xs muted">{{ formatDate(b.created_at, locale) }}</td>
                <td>
                  <div class="inline-actions inline-actions--end">
                    <button type="button" class="btn btn--outline btn--sm" @click="openRequest(b)">
                      <Icon name="eye" :size="16" />
                      {{ t('common.details') }}
                    </button>
                    <button
                      type="button"
                      class="btn btn--primary btn--sm"
                      :disabled="!!b.converted_order_id"
                      :title="b.converted_order_id ? t('status.requestConverted') : ''"
                      @click="openConvertOrder(b)"
                    >
                      <Icon name="receipt" :size="16" />
                      {{ t('admin.requestConvertOrder') }}
                    </button>
                    <button type="button" class="btn btn--outline btn--sm" @click="openConvertBuild(b)">
                      <Icon name="layers" :size="16" />
                      {{ t('admin.requestConvertBuild') }}
                    </button>
                    <button type="button" class="btn btn--danger btn--sm" :disabled="deletingId === b.id" :aria-label="`${t('common.delete')} ${b.name}`" @click="remove(b)">
                      <Icon name="trash" :size="16" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>

      <template v-else>
        <div class="table-wrap">
          <table class="table table--dense">
            <thead>
              <tr>
                <th>{{ t('admin.build') }}</th>
                <th>{{ t('admin.platform') }}</th>
                <th>{{ t('admin.useCase') }}</th>
                <th>{{ t('admin.parts') }}</th>
                <th>{{ t('admin.orderTotal') }}</th>
                <th>{{ t('common.status') }}</th>
                <th class="text-end">{{ t('common.actions') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="b in rows" :key="b.id">
                <td>
                  <div class="cell-main">
                    <span class="thumb thumb--sm">
                      <img v-if="b.image_thumb || b.image" :src="assetUrl(b.image_thumb || b.image)" alt="" width="40" height="40" loading="lazy" />
                      <Icon v-else name="layers" :size="18" />
                    </span>
                    <span>
                      <span class="cell-main__title">{{ b.name }}</span>
                      <span class="cell-main__meta"><span class="mono">{{ b.slug || '—' }}</span></span>
                    </span>
                  </div>
                </td>
                <td><span class="badge">{{ t(`useCase.${b.use_case}`) }}</span></td>
                <td><span class="num">{{ b.parts_count }}</span></td>
                <td><Price :value="b.total_egp" size="sm" /></td>
                <td>
                  <div class="row" style="gap: var(--s-1)">
                    <StatusBadge kind="build" :value="b.status" />
                    <span v-if="b.is_featured" class="badge badge--accent">{{ t('admin.featured') }}</span>
                  </div>
                </td>
                <td>
                  <div class="inline-actions inline-actions--end">
                    <button
                      type="button"
                      class="icon-btn icon-btn--sm"
                      :class="{ 'text-accent': b.is_featured }"
                      :disabled="busyId === b.id"
                      :aria-label="t('admin.featured')"
                      :title="t('admin.featured')"
                      @click="toggleFeatured(b)"
                    >
                      <Icon name="star" :size="16" />
                    </button>
                    <RouterLink v-if="b.status === 'published'" class="icon-btn icon-btn--sm" :to="`/builds/${b.slug}`" target="_blank" :aria-label="t('admin.viewStore')" :title="t('admin.viewStore')">
                      <Icon name="external" :size="16" />
                    </RouterLink>
                    <RouterLink class="btn btn--outline btn--sm" :to="`/admin/builds/${b.id}/edit`">
                      <Icon name="edit" :size="16" />
                      {{ t('common.edit') }}
                    </RouterLink>
                    <button v-if="b.status === 'draft'" type="button" class="btn btn--primary btn--sm" :disabled="busyId === b.id" @click="publish(b)">
                      <Icon name="check" :size="16" />
                      {{ t('admin.publish') }}
                    </button>
                    <button v-else type="button" class="btn btn--outline btn--sm" :disabled="busyId === b.id" @click="unpublish(b)">
                      {{ t('admin.unpublish') }}
                    </button>
                    <button type="button" class="btn btn--outline btn--sm" :disabled="busyId === b.id" :aria-label="`${t('admin.duplicate')} ${b.name}`" :title="t('admin.duplicate')" @click="duplicate(b)">
                      <Icon name="copy" :size="16" />
                    </button>
                    <button type="button" class="btn btn--danger btn--sm" :disabled="deletingId === b.id" :aria-label="`${t('common.delete')} ${b.name}`" @click="remove(b)">
                      <Icon name="trash" :size="16" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
    </div>

    <Pagination :meta="pagination" @change="setPage" />

    <AppModal :open="requestModal.open" :title="t('admin.requestStatus')" size="lg" @close="requestModal.open = false">
      <div v-if="requestModal.loading" class="stack" aria-hidden="true">
        <div v-for="n in 4" :key="n" class="skeleton" style="block-size: 44px"></div>
      </div>
      <template v-else-if="requestModal.detail">
        <div class="stack stack--lg">
          <div class="form-grid">
            <div>
              <div class="text-xs muted">{{ t('admin.requestCustomer') }}</div>
              <div>{{ requestModal.detail.customer_name || t('admin.requestNoCustomer') }}</div>
              <div v-if="requestModal.detail.customer_phone" class="num" dir="ltr">{{ requestModal.detail.customer_phone }}</div>
            </div>
            <div>
              <div class="text-xs muted">{{ t('common.date') }}</div>
              <div>{{ formatDate(requestModal.detail.created_at, locale) }}</div>
              <StatusBadge kind="request" :value="requestModal.detail.request_status || 'new'" />
            </div>
            <div v-if="requestModal.detail.notes" class="field--full">
              <div class="text-xs muted">{{ t('admin.requestNotes') }}</div>
              <div class="text-sm">{{ requestModal.detail.notes }}</div>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table table--dense">
              <thead>
                <tr>
                  <th>{{ t('build.slot') }}</th>
                  <th>{{ t('admin.product') }}</th>
                  <th>{{ t('admin.buildPartQty') }}</th>
                  <th>{{ t('admin.priceCol') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in requestModal.detail.items" :key="item.id">
                  <td>{{ localized({ label_ar: item.slot_label_ar, label_en: item.slot_label_en }, 'label') }}</td>
                  <td>
                    {{ localized(item, 'name') }}
                    <span v-if="item.brand" class="muted text-xs"> · {{ typeof item.brand === 'object' ? item.brand.name : item.brand }}</span>
                    <span v-if="item.sku" class="cell-main__meta mono">{{ item.sku }}</span>
                  </td>
                  <td><span class="num">{{ item.quantity }}</span></td>
                  <td><Price :value="item.line_total_egp" size="sm" /></td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="card">
            <div class="card__body stack">
              <div class="summary__row">
                <span>{{ t('build.partsSubtotal') }}</span>
                <span class="summary__value"><Price :value="requestModal.detail.summary?.parts_subtotal_egp || '0.00'" /></span>
              </div>
              <div class="summary__row">
                <span>{{ t('build.assemblyFee') }}</span>
                <span class="summary__value"><Price :value="requestModal.detail.summary?.assembly_fee_egp || '0.00'" /></span>
              </div>
              <div class="summary__row summary__row--total">
                <span>{{ t('build.total') }}</span>
                <span class="summary__value"><Price :value="requestModal.detail.total_egp" size="lg" /></span>
              </div>
            </div>
          </div>

          <div v-if="requestModal.detail.converted_order_id" class="compat">
            <Icon name="check" :size="20" />
            <div class="compat__body">
              <strong>{{ t('status.requestConverted') }}</strong>
              <RouterLink class="link text-sm" :to="`/admin/orders/${requestModal.detail.converted_order_id}`">
                {{ requestModal.detail.converted_order_number || `#${requestModal.detail.converted_order_id}` }}
              </RouterLink>
            </div>
          </div>
          <div v-if="(requestModal.detail.hard_issues || []).length || (requestModal.detail.missing_required_slots || []).length" class="compat compat--warn">
            <Icon name="warning" :size="20" />
            <div class="compat__body">
              <strong>{{ t('admin.buildCompat') }}</strong>
              <ul class="warn-list text-sm">
                <li v-if="(requestModal.detail.missing_required_slots || []).length">
                {{ t('build.missingRequired', { slots: requestModal.detail.missing_required_slots.join(', ') }) }}
                </li>
                <li v-for="(issue, idx) in requestModal.detail.hard_issues || []" :key="idx">{{ localized(issue, 'message') }}</li>
              </ul>
            </div>
          </div>

          <div class="field">
            <label class="label" for="req-status-select">{{ t('admin.requestStatus') }}</label>
            <div class="row">
              <select id="req-status-select" v-model="requestModal.status" class="select">
                <option value="new">{{ t('status.requestNew') }}</option>
                <option value="contacted">{{ t('status.requestContacted') }}</option>
                <option value="converted">{{ t('status.requestConverted') }}</option>
                <option value="closed">{{ t('status.requestClosed') }}</option>
              </select>
              <button type="button" class="btn btn--primary btn--sm" :disabled="requestModal.saving" @click="saveRequestStatus">
                {{ requestModal.saving ? t('common.saving') : t('admin.requestUpdateStatus') }}
              </button>
            </div>
          </div>
        </div>
      </template>
      <template #foot>
        <button type="button" class="btn btn--ghost" @click="requestModal.open = false">{{ t('common.close') }}</button>
        <template v-if="requestModal.detail && !(requestModal.detail.converted_order_id)">
          <button type="button" class="btn btn--primary" @click="openConvertOrder(requestModal.detail, true)">{{ t('admin.requestConvertOrder') }}</button>
        </template>
        <button v-if="requestModal.detail" type="button" class="btn btn--outline" @click="openConvertBuild(requestModal.detail, true)">{{ t('admin.requestConvertBuild') }}</button>
      </template>
    </AppModal>

    <AppModal :open="convertOrder.open" :title="t('admin.convertOrderTitle')" @close="closeConvertOrder">
      <div v-if="convertOrder.general" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ convertOrder.general }}</span>
      </div>
      <div class="form-grid">
        <div class="field">
          <label class="label" for="co-customer">{{ t('checkout.name') }} <span class="text-danger">*</span></label>
          <input id="co-customer" v-model.trim="convertOrder.customer_name" class="input" :class="{ 'input--error': convertOrder.errors.customer_name }" type="text" />
          <span v-if="convertOrder.errors.customer_name" class="help help--error">{{ convertOrder.errors.customer_name }}</span>
        </div>
        <div class="field">
          <label class="label" for="co-phone">{{ t('checkout.phone') }} <span class="text-danger">*</span></label>
          <input id="co-phone" v-model.trim="convertOrder.phone" class="input" :class="{ 'input--error': convertOrder.errors.phone }" type="tel" inputmode="tel" dir="ltr" placeholder="01xxxxxxxxx" />
          <span v-if="convertOrder.errors.phone" class="help help--error">{{ convertOrder.errors.phone }}</span>
        </div>
        <div class="field">
          <label class="label" for="co-email">{{ t('checkout.email') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <input id="co-email" v-model.trim="convertOrder.email" class="input" :class="{ 'input--error': convertOrder.errors.email }" type="email" dir="ltr" />
          <span v-if="convertOrder.errors.email" class="help help--error">{{ convertOrder.errors.email }}</span>
        </div>
        <div class="field">
          <label class="label" for="co-gov">{{ t('checkout.governorate') }} <span class="text-danger">*</span></label>
          <select id="co-gov" v-model="convertOrder.governorate" class="select" :class="{ 'input--error': convertOrder.errors.governorate }">
            <option value="">{{ t('checkout.governoratePlaceholder') }}</option>
            <option v-for="g in governorates" :key="g.governorate" :value="g.governorate">{{ g.governorate }}</option>
          </select>
          <span v-if="convertOrder.errors.governorate" class="help help--error">{{ convertOrder.errors.governorate }}</span>
        </div>
        <div class="field field--full">
          <label class="label" for="co-address">{{ t('checkout.address') }} <span class="text-danger">*</span></label>
          <textarea id="co-address" v-model.trim="convertOrder.address" class="textarea" :class="{ 'input--error': convertOrder.errors.address }" rows="2"></textarea>
          <span v-if="convertOrder.errors.address" class="help help--error">{{ convertOrder.errors.address }}</span>
        </div>
        <div class="field field--full">
          <label class="label" for="co-notes">{{ t('checkout.notes') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <textarea id="co-notes" v-model.trim="convertOrder.notes" class="textarea" rows="2"></textarea>
        </div>
        <div class="field field--full">
          <label class="label">{{ t('order.paymentMethod') }}</label>
          <div class="text-sm">{{ t('checkout.cod') }}</div>
        </div>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" :disabled="convertOrder.saving" @click="closeConvertOrder">{{ t('common.cancel') }}</button>
        <button type="button" class="btn btn--primary" :disabled="convertOrder.saving" @click="submitConvertOrder">
          {{ convertOrder.saving ? t('common.saving') : t('admin.convertOrderSubmit') }}
        </button>
      </template>
    </AppModal>

    <AppModal :open="convertBuild.open" :title="t('admin.convertBuildTitle')" @close="closeConvertBuild">
      <div v-if="convertBuild.general" class="alert alert--error" role="alert">
        <Icon name="warning" :size="18" /><span>{{ convertBuild.general }}</span>
      </div>
      <div class="form-grid">
        <div class="field">
          <label class="label" for="cb-name">{{ t('admin.buildName') }} <span class="text-danger">*</span></label>
          <input id="cb-name" v-model.trim="convertBuild.name" class="input" :class="{ 'input--error': convertBuild.errors.name }" type="text" />
          <span v-if="convertBuild.errors.name" class="help help--error">{{ convertBuild.errors.name }}</span>
        </div>
        <div class="field">
          <label class="label" for="cb-use">{{ t('admin.useCase') }} <span class="text-danger">*</span></label>
          <select id="cb-use" v-model="convertBuild.use_case" class="select" :class="{ 'input--error': convertBuild.errors.use_case }">
            <option v-for="u in useCases" :key="u" :value="u">{{ t(`useCase.${u}`) }}</option>
          </select>
          <span v-if="convertBuild.errors.use_case" class="help help--error">{{ convertBuild.errors.use_case }}</span>
        </div>
        <div class="field field--full">
          <label class="label" for="cb-desc">{{ t('admin.buildDescription') }} <span class="label__opt">{{ t('common.optional') }}</span></label>
          <textarea id="cb-desc" v-model.trim="convertBuild.description" class="textarea" rows="3"></textarea>
        </div>
        <div class="field">
          <label class="label" for="cb-fee">{{ t('admin.assemblyFee') }}</label>
          <input id="cb-fee" v-model.trim="convertBuild.assembly_fee_egp" class="input num" type="number" min="0" step="0.01" dir="ltr" />
          <span v-if="convertBuild.errors.assembly_fee_egp" class="help help--error">{{ convertBuild.errors.assembly_fee_egp }}</span>
        </div>
        <div class="field">
          <label class="label" for="cb-discount">{{ t('admin.discount') }}</label>
          <input id="cb-discount" v-model.trim="convertBuild.discount_egp" class="input num" type="number" min="0" step="0.01" dir="ltr" />
          <span v-if="convertBuild.errors.discount_egp" class="help help--error">{{ convertBuild.errors.discount_egp }}</span>
        </div>
        <label class="check-row field--full">
          <input v-model="convertBuild.is_featured" type="checkbox" />
          <span class="text-sm">{{ t('admin.featured') }}</span>
        </label>
      </div>
      <template #foot>
        <button type="button" class="btn btn--ghost" :disabled="convertBuild.saving" @click="closeConvertBuild">{{ t('common.cancel') }}</button>
        <button type="button" class="btn btn--primary" :disabled="convertBuild.saving" @click="submitConvertBuild">
          {{ convertBuild.saving ? t('common.saving') : t('admin.convertBuildSubmit') }}
        </button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { apiError, extractErrors } from '@/api'
import { localized, t, locale } from '@/i18n'
import { assetUrl } from '@/utils/assetUrl'
import { formatDate } from '@/utils/format'
import { loadGovernorates, governorates } from '@/stores/settings'
import { toastOk, toastError, confirmDialog } from '@/stores/ui'
import Price from '@/components/Price.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Pagination from '@/components/Pagination.vue'
import EmptyState from '@/components/EmptyState.vue'
import AppModal from '@/components/AppModal.vue'
import Icon from '@/components/Icon.vue'

const route = useRoute()
const router = useRouter()

const useCases = ['gaming', 'office', 'design', 'streaming', 'other']

const loading = ref(true)
const error = ref('')
const rows = ref([])
const counts = reactive({ all: 0, published: 0, draft: 0, requests: 0, new_requests: 0 })
const pagination = reactive({ current_page: 1, last_page: 1 })
const busyId = ref(null)
const deletingId = ref(null)

const filters = reactive({
  tab: ['all', 'published', 'draft', 'requests'].includes(route.query.tab) ? route.query.tab : 'all',
  q: String(route.query.q || ''),
  use_case: String(route.query.use_case || ''),
  request_status: String(route.query.request_status || ''),
  platform: String(route.query.platform || ''),
  page: Number(route.query.page || 1) || 1,
})

const tabs = computed(() => [
  { key: 'all', label: 'admin.tabAll', count: counts.all },
  { key: 'published', label: 'admin.tabPublished', count: counts.published },
  { key: 'draft', label: 'admin.tabDraft', count: counts.draft },
  { key: 'requests', label: 'admin.tabRequests', count: counts.requests },
])

const requestModal = reactive({ open: false, loading: false, saving: false, id: null, status: 'new', detail: null })

const convertOrder = reactive({
  open: false, saving: false, id: null, general: '',
  customer_name: '', phone: '', email: '', governorate: '', address: '', notes: '',
  errors: {},
})
const convertBuild = reactive({
  open: false, saving: false, id: null, general: '',
  name: '', use_case: 'gaming', description: '', assembly_fee_egp: '0', discount_egp: '0', is_featured: false,
  errors: {},
})

function queryParams() {
  const p = { page: filters.page, per_page: 15 }
  if (filters.q) p.q = filters.q
  if (filters.tab === 'requests') {
    p.tab = 'requests'
    if (filters.request_status) p.request_status = filters.request_status
  } else {
    if (filters.tab === 'published' || filters.tab === 'draft') p.status = filters.tab
    if (filters.use_case) p.use_case = filters.use_case
    if (filters.platform) p.platform = filters.platform
  }
  return p
}

function syncUrl() {
  const q = { tab: filters.tab }
  if (filters.q) q.q = filters.q
  if (filters.use_case && filters.tab !== 'requests') q.use_case = filters.use_case
  if (filters.request_status && filters.tab === 'requests') q.request_status = filters.request_status
  if (filters.page > 1) q.page = filters.page
  router.replace({ path: '/admin/builds', query: q }).catch(() => {})
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/admin/builds', { params: queryParams() })
    rows.value = data.data || []
    pagination.current_page = data.current_page || 1
    pagination.last_page = data.last_page || 1
    if (data.counts) Object.assign(counts, data.counts)
  } catch (e) {
    error.value = apiError(e, t('admin.errorGeneric'))
  } finally {
    loading.value = false
  }
}

function setTab(key) {
  filters.tab = key
  filters.page = 1
  syncUrl()
  load()
}
function applyFilters() {
  filters.page = 1
  syncUrl()
  load()
}
function setPage(page) {
  filters.page = page
  syncUrl()
  load()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
function resetFilters() {
  filters.q = ''
  filters.use_case = ''
  filters.request_status = ''
  filters.page = 1
  syncUrl()
  load()
}

async function toggleFeatured(b) {
  if (busyId.value) return
  busyId.value = b.id
  try {
    await api.post(`/api/admin/builds/${b.id}/featured`)
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busyId.value = null
  }
}

async function publish(b) {
  if (busyId.value) return
  busyId.value = b.id
  try {
    await api.post(`/api/admin/builds/${b.id}/publish`)
    toastOk(t('admin.buildPublished'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busyId.value = null
  }
}

async function unpublish(b) {
  if (busyId.value) return
  busyId.value = b.id
  try {
    await api.post(`/api/admin/builds/${b.id}/unpublish`)
    toastOk(t('admin.buildUnpublished'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busyId.value = null
  }
}

async function duplicate(b) {
  if (busyId.value) return
  busyId.value = b.id
  try {
    const { data } = await api.post(`/api/admin/builds/${b.id}/duplicate`)
    toastOk(t('admin.buildDuplicated'))
    await load()
    if (data?.id) router.push(`/admin/builds/${data.id}/edit`)
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    busyId.value = null
  }
}

async function remove(b) {
  const ok = await confirmDialog({
    title: t('admin.deleteBuildTitle'),
    message: t('admin.deleteBuildText', { name: b.name }),
    confirmLabel: t('common.delete'),
    cancelLabel: t('common.cancel'),
    danger: true,
  })
  if (!ok) return
  deletingId.value = b.id
  try {
    await api.delete(`/api/admin/builds/${b.id}`)
    toastOk(t('admin.buildDeleted'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    deletingId.value = null
  }
}

async function fetchDetail(id) {
  const { data } = await api.get(`/api/admin/builds/${id}`)
  return data
}

async function openRequest(b) {
  requestModal.open = true
  requestModal.loading = true
  requestModal.detail = null
  requestModal.id = b.id
  try {
    const detail = await fetchDetail(b.id)
    requestModal.detail = detail
    requestModal.status = detail.request_status || 'new'
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
    requestModal.open = false
  } finally {
    requestModal.loading = false
  }
}

async function saveRequestStatus() {
  if (requestModal.saving || !requestModal.id) return
  requestModal.saving = true
  try {
    const detail = await api.post(`/api/admin/builds/${requestModal.id}/request-status`, { request_status: requestModal.status })
    requestModal.detail = detail.data
    toastOk(t('admin.requestStatusUpdated'))
    await load()
  } catch (e) {
    toastError(apiError(e, t('admin.errorGeneric')))
  } finally {
    requestModal.saving = false
  }
}

function resetConvertOrderErrors() {
  convertOrder.errors = {}
  convertOrder.general = ''
}

async function openConvertOrder(b, withFetch = false) {
  requestModal.open = false
  resetConvertOrderErrors()
  let detail = b
  if (withFetch) {
    try {
      detail = await fetchDetail(b.id)
      requestModal.detail = detail
    } catch (e) {
      toastError(apiError(e, t('admin.errorGeneric')))
      return
    }
  }
  convertOrder.id = detail.id
  convertOrder.customer_name = detail.customer_name || ''
  convertOrder.phone = detail.customer_phone || ''
  convertOrder.email = ''
  convertOrder.governorate = ''
  convertOrder.address = ''
  convertOrder.notes = detail.notes || ''
  convertOrder.open = true
}

function closeConvertOrder() {
  if (convertOrder.saving) return
  convertOrder.open = false
}

async function submitConvertOrder() {
  if (convertOrder.saving) return
  resetConvertOrderErrors()
  convertOrder.saving = true
  try {
    const { data } = await api.post(`/api/admin/builds/${convertOrder.id}/convert-order`, {
      customer_name: convertOrder.customer_name,
      phone: convertOrder.phone,
      email: convertOrder.email || null,
      governorate: convertOrder.governorate,
      address: convertOrder.address,
      notes: convertOrder.notes || null,
      payment_method: 'cash_on_delivery',
    })
    convertOrder.open = false
    toastOk(t('admin.convertOrderDone', { number: data.order?.order_number || '' }))
    router.push(`/admin/orders/${data.order.id}`)
  } catch (e) {
    const map = extractErrors(e)
    convertOrder.errors = map
    convertOrder.general = apiError(e, t('admin.errorGeneric'))
  } finally {
    convertOrder.saving = false
  }
}

function resetConvertBuildErrors() {
  convertBuild.errors = {}
  convertBuild.general = ''
}

async function openConvertBuild(b, withFetch = false) {
  requestModal.open = false
  resetConvertBuildErrors()
  let detail = b
  if (withFetch) {
    try {
      detail = await fetchDetail(b.id)
      requestModal.detail = detail
    } catch (e) {
      toastError(apiError(e, t('admin.errorGeneric')))
      return
    }
  }
  convertBuild.id = detail.id
  convertBuild.name = detail.name || ''
  convertBuild.use_case = ['gaming', 'office', 'design', 'streaming', 'other'].includes(detail.use_case) ? detail.use_case : 'gaming'
  convertBuild.description = detail.description || ''
  convertBuild.assembly_fee_egp = String(Number(detail.assembly_fee_egp ?? 0))
  convertBuild.discount_egp = String(Number(detail.discount_egp ?? 0))
  convertBuild.is_featured = false
  convertBuild.open = true
}

function closeConvertBuild() {
  if (convertBuild.saving) return
  convertBuild.open = false
}

async function submitConvertBuild() {
  if (convertBuild.saving) return
  resetConvertBuildErrors()
  convertBuild.saving = true
  try {
    await api.post(`/api/admin/builds/${convertBuild.id}/convert-build`, {
      name: convertBuild.name,
      use_case: convertBuild.use_case,
      description: convertBuild.description || null,
      assembly_fee_egp: convertBuild.assembly_fee_egp === '' ? null : convertBuild.assembly_fee_egp,
      discount_egp: convertBuild.discount_egp === '' ? null : convertBuild.discount_egp,
      is_featured: !!convertBuild.is_featured,
    })
    convertBuild.open = false
    toastOk(t('admin.convertBuildDone'))
    await load()
    router.push(`/admin/builds/${convertBuild.id}/edit`)
  } catch (e) {
    const map = extractErrors(e)
    convertBuild.errors = map
    convertBuild.general = apiError(e, t('admin.errorGeneric'))
  } finally {
    convertBuild.saving = false
  }
}

onMounted(() => {
  loadGovernorates().catch(() => {})
  load()
})
</script>
