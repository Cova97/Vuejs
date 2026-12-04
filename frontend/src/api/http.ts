import { useAuth } from '@/stores/auth'
import router from '@/router'

export type ValidationErrors = Record<string, string[]>

export class ValidationError extends Error {
  constructor(public errors: ValidationErrors) {
    super('Datos inválidos')
  }
}

export class NotFoundError extends Error {}

export class UnauthorizedError extends Error {}

const CONNECTION_ERROR = 'No se pudo conectar con el servidor. Revisa que la API esté corriendo.'

export async function request<T>(url: string, options: RequestInit = {}): Promise<T> {
  const auth = useAuth()

  let res: Response
  try {
    res = await fetch(url, {
      ...options,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(auth.token.value && { Authorization: `Bearer ${auth.token.value}` }),
        ...options.headers,
      },
    })
  } catch {
    // fetch solo falla así cuando no hubo respuesta (servidor apagado o sin red).
    throw new Error(CONNECTION_ERROR)
  }

  // Token vencido o borrado: cerrar sesión y volver al login recordando la página.
  if (res.status === 401) {
    auth.clearSession()
    const current = router.currentRoute.value
    if (current.name !== 'login') {
      router.push({ name: 'login', query: { redirect: current.fullPath } })
    }
    throw new UnauthorizedError('Sesión expirada')
  }
  if (res.status === 422) throw new ValidationError((await res.json()).errors)
  if (res.status === 404) throw new NotFoundError('No se encontró lo que buscas.')
  if (res.status === 429) {
    throw new Error('Demasiados intentos. Espera un minuto y vuelve a probar.')
  }
  if (res.status === 403) throw new Error('No tienes permiso para hacer esto.')
  // 502/503/504 los responde el proxy (Vite o nginx) cuando Laravel no contesta.
  if ([502, 503, 504].includes(res.status)) throw new Error(CONNECTION_ERROR)
  if (res.status >= 500) {
    throw new Error('Algo falló en el servidor. Intenta de nuevo en un momento.')
  }
  if (!res.ok) throw new Error(`La petición falló (código ${res.status}).`)

  return res.status === 204 ? (undefined as T) : res.json()
}

export function errorMessage(e: unknown): string {
  return e instanceof Error ? e.message : 'Ocurrió un error inesperado.'
}

export function firstError(errors: ValidationErrors, fallback = 'Datos inválidos'): string {
  return Object.values(errors)[0]?.[0] ?? fallback
}

export interface ApiResponse<T> {
  data: T
}

export interface Paginated<T> {
  data: T[]
  meta: PageMeta
}

export interface PageMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export type StatusFilter = 'active' | 'inactive' | 'all'

export function pageQuery(page: number, search: string, status: StatusFilter = 'active'): string {
  const params = new URLSearchParams({ page: String(page) })
  if (search.trim()) params.set('search', search.trim())
  if (status !== 'active') params.set('status', status)
  return params.toString()
}
