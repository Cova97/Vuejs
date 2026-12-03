export type MovementType = 'entrada' | 'salida' | 'ajuste'

export interface StockMovement {
  id: number
  type: MovementType
  quantity: number // diferencia aplicada (+5, -3)
  stock_after: number
  note: string | null
  created_at: string
  // part viene en el historial de una empresa; company, en el de una pieza.
  part?: { id: number; sku: string; name: string }
  company?: { id: number; name: string }
  user?: { id: number; name: string } | null
}

export interface MovementInput {
  type: MovementType
  quantity: number // en un ajuste, el stock contado
  note: string
}
