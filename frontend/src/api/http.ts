import type { ValidationErrors } from '@/types/part'
import { useAuth } from '@/stores/auth'
import router from '@/router'

// Código compartido por todas las APIs (piezas, empresas...).
// Antes vivía en api/parts.ts; lo movimos aquí para no repetirlo en api/companies.ts.

// Error especial para cuando Laravel responde 422 (datos inválidos).
export class ValidationError extends Error {
  constructor(public errors: ValidationErrors) {
    super('Datos inválidos')
  }
}

// Error para cuando el registro no existe (404).
export class NotFoundError extends Error {}

// Error para cuando no hay sesión o el token ya no sirve (401).
export class UnauthorizedError extends Error {}

// Función única que hace todas las llamadas a la API.
// Así los headers y el manejo de errores viven en un solo lugar.
export async function request<T>(url: string, options: RequestInit = {}): Promise<T> {
  const auth = useAuth()

  const res = await fetch(url, {
    ...options,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      // Si hay sesión, mandamos el token. Así Laravel (auth:sanctum) sabe quién pide.
      // El "..." con && es un truco: si no hay token no agrega nada.
      ...(auth.token.value && { Authorization: `Bearer ${auth.token.value}` }),
      ...options.headers,
    },
  })

  // 401 = Laravel no reconoce el token (se cerró la sesión, se borró el token...).
  // Limpiamos la sesión y mandamos al login, recordando a qué página quería ir.
  if (res.status === 401) {
    auth.clearSession()
    const current = router.currentRoute.value
    if (current.name !== 'login') {
      router.push({ name: 'login', query: { redirect: current.fullPath } })
    }
    throw new UnauthorizedError('Sesión expirada')
  }
  if (res.status === 422) throw new ValidationError((await res.json()).errors)
  if (res.status === 404) throw new NotFoundError('No encontrado')
  if (!res.ok) throw new Error(`HTTP ${res.status}`)

  // 204 No Content (por ejemplo al borrar) no trae cuerpo.
  return res.status === 204 ? (undefined as T) : res.json()
}

// Laravel (con los Resources) envuelve las respuestas en { "data": ... }.
// Este tipo describe esa "caja" y en cada API sacamos lo que viene dentro con .data
export interface ApiResponse<T> {
  data: T
}

// Cuando Laravel pagina (paginate()), además de "data" manda "meta" con la info de la página.
// Solo declaramos los campos que usamos; Laravel manda algunos más (links, path...).
export interface Paginated<T> {
  data: T[]
  meta: PageMeta
}

export interface PageMeta {
  current_page: number // página que estamos viendo (empieza en 1)
  last_page: number // número de la última página
  per_page: number // cuántos registros por página
  total: number // total de registros (con el filtro de búsqueda aplicado)
  from: number | null // número del primer registro de esta página (null si no hay)
  to: number | null // número del último registro de esta página
}

// Arma la parte "?page=2&search=x" de la URL.
// URLSearchParams se encarga de escapar espacios y acentos.
export function pageQuery(page: number, search: string): string {
  const params = new URLSearchParams({ page: String(page) })
  if (search.trim()) params.set('search', search.trim())
  return params.toString()
}
