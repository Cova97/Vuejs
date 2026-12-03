import type { Part, PartInput } from '@/types/part'
import { request, pageQuery, type ApiResponse, type Paginated } from './http'

// Para que los imports viejos (`from '@/api/parts'`) sigan funcionando.
export { ValidationError, NotFoundError } from './http'

export const partsApi = {
  // Una página de piezas. Devolvemos todo (data + meta) porque la lista necesita meta.
  list: (page = 1, search = '') =>
    request<Paginated<Part>>(`/api/parts?${pageQuery(page, search)}`),
  // Todas las piezas, sin paginar (para el selector en el stock de una empresa).
  all: async () => (await request<ApiResponse<Part[]>>('/api/parts?all=1')).data,
  get: async (id: number | string) =>
    (await request<ApiResponse<Part>>(`/api/parts/${id}`)).data,
  create: async (data: PartInput) =>
    (
      await request<ApiResponse<Part>>('/api/parts', {
        method: 'POST',
        body: JSON.stringify(data),
      })
    ).data,
  update: async (id: number | string, data: PartInput) =>
    (
      await request<ApiResponse<Part>>(`/api/parts/${id}`, {
        method: 'PUT',
        body: JSON.stringify(data),
      })
    ).data,
  remove: (id: number | string) => request<void>(`/api/parts/${id}`, { method: 'DELETE' }),
}
