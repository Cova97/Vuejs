// Una alerta de bajo stock tal como la devuelve la API (StockAlertResource):
// "en la empresa X, la pieza Y tiene menos stock que su mínimo".
export interface StockAlert {
  company: { id: number; name: string }
  part: { id: number; sku: string; name: string }
  stock: number
  min_stock: number
  missing: number // cuántas faltan para llegar al mínimo (min_stock - stock)
}

// Respuesta de GET /api/stock-alerts/summary
export interface AlertSummary {
  total: number
  companies: { id: number; name: string; alerts: number }[]
}
