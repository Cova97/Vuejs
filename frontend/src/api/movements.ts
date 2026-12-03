import type { MovementInput, StockMovement } from '@/types/movement'
import { request, type ApiResponse, type Paginated } from './http'

export const movementsApi = {
  register: async (companyId: number, partId: number, data: MovementInput) =>
    (
      await request<ApiResponse<StockMovement>>(
        `/api/companies/${companyId}/parts/${partId}/movements`,
        { method: 'POST', body: JSON.stringify(data) },
      )
    ).data,

  forCompany: (companyId: number, page = 1) =>
    request<Paginated<StockMovement>>(`/api/companies/${companyId}/movements?page=${page}`),

  forPart: (partId: number, page = 1) =>
    request<Paginated<StockMovement>>(`/api/parts/${partId}/movements?page=${page}`),
}
