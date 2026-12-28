const KEY = 'tt_guest_token'

export function getGuestToken() {
  let token = localStorage.getItem(KEY)
  if (!token) {
    token = typeof crypto !== 'undefined' && crypto.randomUUID
      ? crypto.randomUUID()
      : 'g-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12)
    localStorage.setItem(KEY, token)
  }
  return token
}
