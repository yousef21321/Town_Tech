import { computed, ref } from 'vue'
import ar from './ar'
import en from './en'

const LANG_KEY = 'tt_lang'
const dicts = { ar, en }

function initialLocale() {
  const saved = typeof localStorage !== 'undefined' ? localStorage.getItem(LANG_KEY) : null
  return saved === 'en' ? 'en' : 'ar'
}

export const locale = ref(initialLocale())

export function applyLocale(next) {
  locale.value = next === 'en' ? 'en' : 'ar'
  try {
    localStorage.setItem(LANG_KEY, locale.value)
  } catch (e) { /* ignore */ }
  if (typeof document !== 'undefined') {
    document.documentElement.lang = locale.value
    document.documentElement.dir = locale.value === 'ar' ? 'rtl' : 'ltr'
  }
}

export function setLocale(next) {
  applyLocale(next)
}

export function toggleLocale() {
  applyLocale(locale.value === 'ar' ? 'en' : 'ar')
}

export function t(key, params) {
  const lang = locale.value
  let value = dicts[lang]?.[key]
  if (value === undefined) value = dicts.ar[key]
  if (value === undefined) return key
  if (params && typeof value === 'string') {
    value = value.replace(/\{(\w+)\}/g, (_, name) => (params[name] !== undefined && params[name] !== null ? String(params[name]) : ''))
  }
  return value
}

export function hasKey(key) {
  return dicts.ar[key] !== undefined || dicts.en[key] !== undefined
}

/** Pick the localized field of a bilingual API object: localizedField(category, 'name'). */
export function localized(obj, field = 'name') {
  if (!obj) return ''
  const enValue = obj[`${field}_en`]
  const arValue = obj[`${field}_ar`]
  const baseValue = obj[field]
  if (locale.value === 'en') {
    if (enValue !== null && enValue !== undefined && String(enValue).trim() !== '') return enValue
    if (baseValue !== null && baseValue !== undefined && String(baseValue).trim() !== '') return baseValue
    return arValue ?? ''
  }
  if (arValue !== null && arValue !== undefined && String(arValue).trim() !== '') return arValue
  if (baseValue !== null && baseValue !== undefined && String(baseValue).trim() !== '') return baseValue
  return enValue ?? ''
}

export function useI18n() {
  return { locale, t, setLocale, toggleLocale, localized, isRtl: computed(() => locale.value === 'ar') }
}
