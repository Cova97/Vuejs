import type { MovementInput, StockMovement } from '@/types/movement'
import { request, type ApiResponse, type Paginated } from './http'

export const movementsApi = {
  // Registra una entrada, salida o ajuste. Laravel actualiza el stock y devuelve el movimiento.
  register: async (companyId: number, partId: number, data: MovementInput) =>
    (
      await request<ApiResponse<StockMovement>>(
        `/api/companies/${companyId}/parts/${partId}/movements`,
        { method: 'POST', body: JSON.stringify(data) },
      )
    ).data,

  // Historial de una empresa (todas sus piezas), página por página.
  forCompany: (companyId: number, page = 1) =>
    request<Paginated<StockMovement>>(`/api/companies/${companyId}/movements?page=${page}`),

  // Historial de una pieza (en todas las empresas).
  forPart: (partId: number, page = 1) =>
    request<Paginated<StockMovement>>(`/api/parts/${partId}/movements?page=${page}`),
}
