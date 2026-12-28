const API_BASE = (import.meta.env.VITE_API_URL || '').replace(/\/$/, '')

export function imageUrl(path) {
  if (!path) return ''
  if (/^https?:\/\//i.test(path)) return path
  const clean = String(path).replace(/^\/+/, '')
  // Avoid double-prefix if path already includes storage/
  const storagePath = clean.startsWith('storage/') ? clean : `storage/${clean}`
  return API_BASE ? `${API_BASE}/${storagePath}` : `/${storagePath}`
}

export function thumbImageUrl(image) {
  if (!image) return ''
  const thumb = image.image_url_thumb || image.thumb_url
  if (thumb) return imageUrl(thumb)
  return imageUrl(image.image_url)
}

export function imageSrcSet(image, { thumb = 480, full = 1200 } = {}) {
  const fullUrl = imageUrl(image?.image_url)
  if (!fullUrl) return ''
  const thumbUrl = image?.image_url_thumb ? imageUrl(image.image_url_thumb) : null
  if (!thumbUrl || thumbUrl === fullUrl) return fullUrl
  return `${thumbUrl} ${thumb}w, ${fullUrl} ${full}w`
}
