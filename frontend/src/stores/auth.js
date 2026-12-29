import { computed, ref } from 'vue'
import api, { TOKEN_KEY } from '@/api'
import { getGuestToken } from '@/utils/guest'

const ADMIN_TOKEN_KEY = 'tt_admin_token'
const IMPERSONATING_KEY = 'tt_impersonating'

export const token = ref(localStorage.getItem(TOKEN_KEY) || '')
export const user = ref(null)
export const authReady = ref(false)
export const impersonating = ref(localStorage.getItem(IMPERSONATING_KEY) === '1')

let initPromise = null

function setToken(value) {
  token.value = value || ''
  if (value) localStorage.setItem(TOKEN_KEY, value)
  else localStorage.removeItem(TOKEN_KEY)
}

export function clearAuth() {
  setToken('')
  user.value = null
  impersonating.value = false
  localStorage.removeItem(IMPERSONATING_KEY)
  localStorage.removeItem(ADMIN_TOKEN_KEY)
}

export function initAuth() {
  if (initPromise) return initPromise
  initPromise = (async () => {
    if (token.value) {
      try {
        const { data } = await api.get('/api/auth/me')
        user.value = data.user
        // If server says not impersonating but local flag is set, clear it.
        if (impersonating.value && !data.user?.is_impersonating) {
          // keep local state; restore will handle
        }
      } catch (e) {
        // If impersonation token died, try to restore admin token
        const adminToken = localStorage.getItem(ADMIN_TOKEN_KEY)
        if (impersonating.value && adminToken) {
          localStorage.setItem(TOKEN_KEY, adminToken)
          token.value = adminToken
          localStorage.removeItem(ADMIN_TOKEN_KEY)
          localStorage.removeItem(IMPERSONATING_KEY)
          impersonating.value = false
          try {
            const { data } = await api.get('/api/auth/me')
            user.value = data.user
          } catch (e2) {
            clearAuth()
          }
        } else {
          clearAuth()
        }
      }
    }
    authReady.value = true
  })()
  return initPromise
}

export async function login(phone, password) {
  const { data } = await api.post('/api/auth/login', {
    phone,
    password,
    guest_token: getGuestToken(),
  })
  setToken(data.token)
  user.value = data.user
  authReady.value = true
  localStorage.removeItem(ADMIN_TOKEN_KEY)
  localStorage.removeItem(IMPERSONATING_KEY)
  impersonating.value = false
  return data.user
}

export async function register(payload) {
  const { data } = await api.post('/api/auth/register', {
    ...payload,
    guest_token: getGuestToken(),
  })
  setToken(data.token)
  user.value = data.user
  authReady.value = true
  return data.user
}

export async function logout() {
  try {
    await api.post('/api/auth/logout')
  } catch (e) { /* token may already be gone */ }
  clearAuth()
}

export async function refreshMe() {
  if (!token.value) return null
  const { data } = await api.get('/api/auth/me')
  user.value = data.user
  return data.user
}

export async function updateProfile(payload) {
  const { data } = await api.put('/api/auth/profile', payload)
  user.value = data.user
  return data.user
}

export async function impersonateUser(userId) {
  const { data } = await api.post(`/api/admin/users/${userId}/impersonate`)
  // Save current admin token for restore
  const current = localStorage.getItem(TOKEN_KEY)
  if (current) localStorage.setItem(ADMIN_TOKEN_KEY, current)
  localStorage.setItem(IMPERSONATING_KEY, '1')
  impersonating.value = true
  setToken(data.token)
  user.value = data.user
  return data
}

export async function stopImpersonation() {
  const adminToken = localStorage.getItem(ADMIN_TOKEN_KEY)
  try {
    await api.post('/api/auth/stop-impersonation')
  } catch (e) {
    // ignore; we'll still try to restore
  }
  if (adminToken) {
    localStorage.setItem(TOKEN_KEY, adminToken)
    token.value = adminToken
  } else {
    clearAuth()
    return null
  }
  localStorage.removeItem(ADMIN_TOKEN_KEY)
  localStorage.removeItem(IMPERSONATING_KEY)
  impersonating.value = false
  try {
    const { data } = await api.get('/api/auth/me')
    user.value = data.user
    return data.user
  } catch (e) {
    clearAuth()
    return null
  }
}

export const isLoggedIn = computed(() => !!user.value && !!token.value)
export const isAdmin = computed(() => {
  if (!user.value) return false
  if (user.value.role === 'admin') return true
  return !!user.value.role_id || (Array.isArray(user.value.permissions) && user.value.permissions.length > 0)
})
export const isSuperAdmin = computed(() => !!user.value?.is_super_admin)
export const permissions = computed(() => user.value?.permissions || [])

export function can(permission) {
  if (!user.value) return false
  if (user.value.is_super_admin) return true
  const perms = user.value.permissions || []
  if (perms.includes(permission)) return true
  // legacy admin without explicit permissions
  if (user.value.role === 'admin' && !user.value.role_id) return true
  return false
}

export function canAny(...perms) {
  return perms.some((p) => can(p))
}
