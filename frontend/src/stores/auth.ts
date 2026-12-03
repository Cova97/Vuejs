import { computed, ref } from 'vue'
import type { User } from '@/types/user'

// "Store" (almacén) de la sesión: un solo lugar donde vive quién está conectado.
// Como estas variables se crean UNA vez (fuera de cualquier componente),
// todos los componentes que importen este archivo comparten los mismos valores.
//
// Guardamos el token y el usuario en localStorage para que la sesión
// sobreviva a recargar la página (F5). localStorage solo acepta texto,
// por eso el usuario se guarda con JSON.stringify y se lee con JSON.parse.

const TOKEN_KEY = 'auth_token'
const USER_KEY = 'auth_user'

const token = ref<string | null>(localStorage.getItem(TOKEN_KEY))
const user = ref<User | null>(readUser())

function readUser(): User | null {
  try {
    return JSON.parse(localStorage.getItem(USER_KEY) ?? 'null')
  } catch {
    return null // si alguien dejó basura en localStorage, lo ignoramos
  }
}

// computed: se recalcula solo cuando cambia el token.
const isLoggedIn = computed(() => token.value !== null)

// Se llama después de un login correcto.
function setSession(newToken: string, newUser: User) {
  token.value = newToken
  user.value = newUser
  localStorage.setItem(TOKEN_KEY, newToken)
  localStorage.setItem(USER_KEY, JSON.stringify(newUser))
}

// Se llama al cerrar sesión o cuando la API dice 401 (token vencido o borrado).
function clearSession() {
  token.value = null
  user.value = null
  localStorage.removeItem(TOKEN_KEY)
  localStorage.removeItem(USER_KEY)
}

// Los componentes usan:  const auth = useAuth()  y luego auth.user, auth.isLoggedIn...
export function useAuth() {
  return { token, user, isLoggedIn, setSession, clearSession }
}
