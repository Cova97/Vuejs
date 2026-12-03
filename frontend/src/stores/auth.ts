import { computed, ref } from 'vue'
import type { User } from '@/types/user'

// La sesión se guarda en localStorage para sobrevivir a recargar la página.
const TOKEN_KEY = 'auth_token'
const USER_KEY = 'auth_user'

const token = ref<string | null>(localStorage.getItem(TOKEN_KEY))
const user = ref<User | null>(readUser())

function readUser(): User | null {
  try {
    return JSON.parse(localStorage.getItem(USER_KEY) ?? 'null')
  } catch {
    return null
  }
}

const isLoggedIn = computed(() => token.value !== null)

function setSession(newToken: string, newUser: User) {
  token.value = newToken
  user.value = newUser
  localStorage.setItem(TOKEN_KEY, newToken)
  localStorage.setItem(USER_KEY, JSON.stringify(newUser))
}

function clearSession() {
  token.value = null
  user.value = null
  localStorage.removeItem(TOKEN_KEY)
  localStorage.removeItem(USER_KEY)
}

export function useAuth() {
  return { token, user, isLoggedIn, setSession, clearSession }
}
