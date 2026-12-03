import type { AlertSummary, StockAlert } from '@/types/alert'
import { request, type Paginated } from './http'

export const alertsApi = {
  list: (page = 1, companyId: number | null = null) => {
    const params = new URLSearchParams({ page: String(page) })
    if (companyId !== null) params.set('company_id', String(companyId))
    return request<Paginated<StockAlert>>(`/api/stock-alerts?${params}`)
  },

  summary: () => request<AlertSummary>('/api/stock-alerts/summary'),
}
