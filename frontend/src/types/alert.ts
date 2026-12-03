export interface StockAlert {
  company: { id: number; name: string }
  part: { id: number; sku: string; name: string }
  stock: number
  min_stock: number
  missing: number
}

export interface AlertSummary {
  total: number
  companies: { id: number; name: string; alerts: number }[]
}
