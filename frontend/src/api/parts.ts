import type { Part, PartInput } from '@/types/part'
import { request, pageQuery, type ApiResponse, type Paginated, type StatusFilter } from './http'

export const partsApi = {
  list: (page = 1, search = '', status: StatusFilter = 'active') =>
    request<Paginated<Part>>(`/api/parts?${pageQuery(page, search, status)}`),
  all: async () => (await request<ApiResponse<Part[]>>('/api/parts?all=1')).data,
  get: async (id: number | string) => (await request<ApiResponse<Part>>(`/api/parts/${id}`)).data,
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
  setActive: async (id: number | string, active: boolean) =>
    (
      await request<ApiResponse<Part>>(`/api/parts/${id}/${active ? 'activate' : 'deactivate'}`, {
        method: 'PATCH',
      })
    ).data,
  remove: (id: number | string) => request<void>(`/api/parts/${id}`, { method: 'DELETE' }),
}
