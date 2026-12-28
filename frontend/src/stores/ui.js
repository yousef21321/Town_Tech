import { reactive, ref } from 'vue'

const THEME_KEY = 'tt_theme'

export const theme = ref(
  typeof document !== 'undefined' && document.documentElement.dataset.theme === 'light' ? 'light' : 'dark',
)

export function setTheme(next) {
  theme.value = next === 'light' ? 'light' : 'dark'
  if (typeof document !== 'undefined') {
    document.documentElement.dataset.theme = theme.value
  }
  try {
    localStorage.setItem(THEME_KEY, theme.value)
  } catch (e) { /* ignore */ }
}

export function toggleTheme() {
  setTheme(theme.value === 'dark' ? 'light' : 'dark')
}

let toastId = 0
export const toasts = ref([])

export function dismissToast(id) {
  toasts.value = toasts.value.filter((x) => x.id !== id)
}

export function toast(message, type = 'ok', timeout = 3600) {
  if (!message) return
  const id = ++toastId
  toasts.value = [...toasts.value.slice(-3), { id, message: String(message), type }]
  if (timeout > 0) {
    setTimeout(() => dismissToast(id), timeout)
  }
  return id
}

export function toastOk(message) { return toast(message, 'ok') }
export function toastError(message) { return toast(message, 'error', 4500) }
export function toastInfo(message) { return toast(message, 'info') }

export const confirmState = reactive({
  open: false,
  title: '',
  message: '',
  confirmLabel: '',
  cancelLabel: '',
  danger: false,
  resolve: null,
})

/**
 * Promise-based confirmation dialog. Usage:
 *   if (!(await confirmDialog({ title, message, danger: true }))) return
 */
export function confirmDialog({ title, message, confirmLabel = '', cancelLabel = '', danger = false }) {
  return new Promise((resolve) => {
    confirmState.open = true
    confirmState.title = title || ''
    confirmState.message = message || ''
    confirmState.confirmLabel = confirmLabel
    confirmState.cancelLabel = cancelLabel
    confirmState.danger = !!danger
    confirmState.resolve = resolve
  })
}

export function answerConfirm(value) {
  const resolve = confirmState.resolve
  confirmState.open = false
  confirmState.resolve = null
  if (resolve) resolve(!!value)
}

export const ui = {
  theme,
  setTheme,
  toggleTheme,
  toast,
  toastOk,
  toastError,
  toastInfo,
  toasts,
  dismissToast,
  confirmState,
  confirm: confirmDialog,
  answerConfirm,
}
