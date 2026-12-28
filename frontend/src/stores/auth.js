import { computed, ref } from 'vue'
import api, { TOKEN_KEY } from '@/api'
import { getGuestToken } from '@/utils/guest'

export const token = ref(localStorage.getItem(TOKEN_KEY) || '')
export const user = ref(null)
export const authReady = ref(false)

let initPromise = null

function setToken(value) {
  token.value = value || ''
  if (value) localStorage.setItem(TOKEN_KEY, value)
  else localStorage.removeItem(TOKEN_KEY)
}

export function clearAuth() {
  setToken('')
  user.value = null
}

export function initAuth() {
  if (initPromise) return initPromise
  initPromise = (async () => {
    if (token.value) {
      try {
        const { data } = await api.get('/api/auth/me')
        user.value = data.user
      } catch (e) {
        clearAuth()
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

export const isLoggedIn = computed(() => !!user.value && !!token.value)
export const isAdmin = computed(() => user.value?.role === 'admin')
