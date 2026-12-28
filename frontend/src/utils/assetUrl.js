const BASE = String(import.meta.env.VITE_ASSET_URL ?? import.meta.env.VITE_API_URL ?? '').replace(/\/+$/, '')

/**
 * Single place that turns a relative storage path from the API into a usable URL.
 * API returns paths relative to the backend public disk, e.g. "products/1/main.webp".
 */
export function assetUrl(path) {
  if (!path) return null
  const value = String(path)
  if (/^(https?:|data:|blob:)/i.test(value)) return value
  return `${BASE}/storage/${value.replace(/^\/+/, '')}`
}
