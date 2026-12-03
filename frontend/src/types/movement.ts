// Los 3 tipos de movimiento (igual que el enum StockMovementType de Laravel).
export type MovementType = 'entrada' | 'salida' | 'ajuste'

// Un movimiento tal como lo devuelve la API (StockMovementResource).
export interface StockMovement {
  id: number
  type: MovementType
  quantity: number // cuánto cambió el stock: +5 o -3
  stock_after: number // stock que quedó después
  note: string | null
  created_at: string // fecha ISO
  // Según desde dónde pidas el historial viene "part" (historial de una empresa)
  // o "company" (historial de una pieza).
  part?: { id: number; sku: string; name: string }
  company?: { id: number; name: string }
  user?: { id: number; name: string } | null // null si el usuario ya no existe
}

// Lo que enviamos a POST /api/companies/{company}/parts/{part}/movements
export interface MovementInput {
  type: MovementType
  quantity: number // en un ajuste: el stock contado
  note: string
}
