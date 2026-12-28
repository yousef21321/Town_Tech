import axios from 'axios'
import { getGuestToken } from './utils/guest'

export const TOKEN_KEY = 'tt_token'

function serializeParams(params, prefix) {
  const parts = []
  for (const [key, value] of Object.entries(params || {})) {
    if (value === null || value === undefined || value === '') continue
    const name = prefix ? `${prefix}[${key}]` : key
    if (Array.isArray(value)) {
      for (const item of value) {
        if (item === null || item === undefined || item === '') continue
        parts.push(`${encodeURIComponent(name)}[]=${encodeURIComponent(item)}`)
      }
    } else if (typeof value === 'object') {
      const nested = serializeParams(value, name)
      if (nested) parts.push(nested)
    } else {
      parts.push(`${encodeURIComponent(name)}=${encodeURIComponent(value)}`)
    }
  }
  return parts.join('&')
}

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '',
  headers: { Accept: 'application/json' },
  paramsSerializer: { serialize: (params) => serializeParams(params) },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)
  if (token) {
    config.headers = config.headers || {}
    config.headers.Authorization = `Bearer ${token}`
  }
  const guest = getGuestToken()
  if (guest) {
    config.headers = config.headers || {}
    if (!config.headers['X-Guest-Token']) config.headers['X-Guest-Token'] = guest
  }
  if (typeof FormData !== 'undefined' && config.data instanceof FormData) {
    // Let the browser set multipart/form-data + boundary itself.
    if (config.headers && 'Content-Type' in config.headers) {
      delete config.headers['Content-Type']
    }
    if (config.headers && typeof config.headers.delete === 'function') {
      config.headers.delete('Content-Type')
    }
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error?.response?.status
    const url = String(error?.config?.url || '')
    if (status === 401 && !url.includes('/auth/login') && !url.includes('/auth/register')) {
      window.dispatchEvent(new CustomEvent('tt:unauthorized'))
    }
    return Promise.reject(error)
  },
)

export default api

export function extractErrors(error) {
  const data = error?.response?.data
  const map = {}
  if (data && data.errors && typeof data.errors === 'object') {
    for (const [key, value] of Object.entries(data.errors)) {
      map[key] = Array.isArray(value) ? value[0] : String(value)
    }
  }
  return map
}

export function apiError(error, fallback) {
  const data = error?.response?.data
  if (data) {
    if (data.errors && typeof data.errors === 'object') {
      const first = Object.values(data.errors)[0]
      if (first) return Array.isArray(first) ? first[0] : String(first)
    }
    if (data.message) return data.message
  }
  if (error?.code === 'ERR_NETWORK') return fallback || 'تعذر الاتصال بالسيرفر. تأكد من الإنترنت وحاول تاني.'
  return error?.message || fallback || 'حصل خطأ غير متوقع.'
}

export function statusOf(error) {
  return error?.response?.status || 0
}
