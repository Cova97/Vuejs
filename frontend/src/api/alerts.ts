import type { AlertSummary, StockAlert } from '@/types/alert'
import { request, type Paginated } from './http'

export const alertsApi = {
  // Una página de alertas. companyId = null -> de todas las empresas.
  list: (page = 1, companyId: number | null = null) => {
    const params = new URLSearchParams({ page: String(page) })
    if (companyId !== null) params.set('company_id', String(companyId))
    return request<Paginated<StockAlert>>(`/api/stock-alerts?${params}`)
  },

  // Total de alertas y cuántas tiene cada empresa (no viene envuelto en "data").
  summary: () => request<AlertSummary>('/api/stock-alerts/summary'),
}
