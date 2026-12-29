<template>
  <div>
    <div class="page-head"><div><h1>{{ t('admin.stockRequests') }}</h1><p>{{ t('admin.stockRequestsSub') }}</p></div><button type="button" class="btn btn--outline btn--sm" @click="load">{{ t('common.refresh') }}</button></div>
    <div v-if="loading" class="skeleton" style="block-size: 300px" aria-hidden="true"></div>
    <div v-else-if="error" class="alert alert--error" role="alert">{{ error }} <button type="button" class="link" @click="load">{{ t('common.retry') }}</button></div>
    <EmptyState v-else-if="!rows.length" icon="check" :title="t('admin.stockRequestsEmpty')" :text="t('admin.stockRequestsEmptyText')" />
    <div v-else class="table-wrap card"><table class="table"><thead><tr><th>{{ t('admin.product') }}</th><th>{{ t('admin.contact') }}</th><th>{{ t('common.date') }}</th><th>{{ t('admin.requestHandled') }}</th><th></th></tr></thead><tbody><tr v-for="row in rows" :key="row.id"><td><RouterLink class="link" :to="`/product/${row.product?.slug}`">{{ row.product?.name || '—' }}</RouterLink></td><td><span :dir="row.contact_type === 'email' ? 'ltr' : 'auto'">{{ row.contact }}</span></td><td>{{ formatDate(row.created_at, locale) }}</td><td><span class="badge" :class="row.is_handled ? 'badge--ok' : 'badge--warn'">{{ t(row.is_handled ? 'admin.handled' : 'admin.unhandled') }}</span></td><td><button type="button" class="btn btn--outline btn--sm" :disabled="busy === row.id" @click="toggle(row)">{{ t(row.is_handled ? 'admin.markUnhandled' : 'admin.markHandled') }}</button></td></tr></tbody></table></div>
  </div>
</template>
<script setup>
import { onMounted, ref } from 'vue'
import api, { apiError } from '@/api'
import { locale, t } from '@/i18n'
import { formatDate } from '@/utils/format'
import EmptyState from '@/components/EmptyState.vue'

const rows = ref([])
const loading = ref(true)
const error = ref('')
const busy = ref(null)
async function load() {
  loading.value = true; error.value = ''
  try { rows.value = (await api.get('/api/admin/back-in-stock')).data.data || [] }
  catch (e) { error.value = apiError(e, t('admin.errorGeneric')) }
  finally { loading.value = false }
}
async function toggle(row) {
  busy.value = row.id
  try { const { data } = await api.patch(`/api/admin/back-in-stock/${row.id}`, { is_handled: !row.is_handled }); row.is_handled = data.is_handled }
  catch (e) { error.value = apiError(e, t('admin.errorGeneric')) }
  finally { busy.value = null }
}
onMounted(load)
</script>
