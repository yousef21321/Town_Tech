/** Format a money value (string from API, e.g. "24900.00") with Latin digits + thousands separators. */
export function formatMoney(value) {
  const num = Number(value ?? 0)
  if (!Number.isFinite(num)) return '0'
  const hasFraction = Math.abs(num - Math.round(num)) > 0.004
  return num.toLocaleString('en-US', {
    minimumFractionDigits: hasFraction ? 2 : 0,
    maximumFractionDigits: 2,
  })
}

export function formatNumber(value) {
  const num = Number(value ?? 0)
  if (!Number.isFinite(num)) return '0'
  return num.toLocaleString('en-US')
}

/** Money in piasters for "100.50" -> 10050 (integer math only, display purposes). */
export function toPiasters(value) {
  return Math.round(Number(value ?? 0) * 100)
}

export function formatDate(iso, lang = 'ar', withTime = true) {
  if (!iso) return '—'
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return '—'
  const locale = lang === 'en' ? 'en-GB' : 'ar-EG-u-nu-latn'
  try {
    return new Intl.DateTimeFormat(locale, withTime
      ? { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }
      : { year: 'numeric', month: 'short', day: 'numeric' }).format(d)
  } catch (e) {
    return d.toISOString().slice(0, withTime ? 16 : 10).replace('T', ' ')
  }
}

export function discountPercent(price, compareAt) {
  const p = Number(price)
  const c = Number(compareAt)
  if (!c || c <= p) return 0
  return Math.round(((c - p) / c) * 100)
}

export function clamp(value, min, max) {
  return Math.max(min, Math.min(max, value))
}
