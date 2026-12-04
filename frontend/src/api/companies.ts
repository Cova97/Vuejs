import type { Company, CompanyInput, StockInput } from '@/types/company'
import { request, pageQuery, type ApiResponse, type Paginated, type StatusFilter } from './http'

export const companiesApi = {
  list: (page = 1, search = '', status: StatusFilter = 'active') =>
    request<Paginated<Company>>(`/api/companies?${pageQuery(page, search, status)}`),
  get: async (id: number | string) =>
    (await request<ApiResponse<Company>>(`/api/companies/${id}`)).data,
  create: async (data: CompanyInput) =>
    (
      await request<ApiResponse<Company>>('/api/companies', {
        method: 'POST',
        body: JSON.stringify(data),
      })
    ).data,
  update: async (id: number | string, data: CompanyInput) =>
    (
      await request<ApiResponse<Company>>(`/api/companies/${id}`, {
        method: 'PUT',
        body: JSON.stringify(data),
      })
    ).data,
  setActive: async (id: number | string, active: boolean) =>
    (
      await request<ApiResponse<Company>>(
        `/api/companies/${id}/${active ? 'activate' : 'deactivate'}`,
        { method: 'PATCH' },
      )
    ).data,
  remove: (id: number | string) => request<void>(`/api/companies/${id}`, { method: 'DELETE' }),
  setStock: async (companyId: number, partId: number, data: StockInput) =>
    (
      await request<ApiResponse<Company>>(`/api/companies/${companyId}/parts/${partId}`, {
        method: 'PUT',
        body: JSON.stringify(data),
      })
    ).data,
  removePart: (companyId: number, partId: number) =>
    request<void>(`/api/companies/${companyId}/parts/${partId}`, { method: 'DELETE' }),
}
