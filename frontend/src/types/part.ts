export interface Part {
  id: number
  sku: string
  name: string
  description: string | null
  quantity: number // suma del stock en todas las empresas
  price: string // decimal serializado como texto, p. ej. "12.50"
  active: boolean
  created_at: string | null
  updated_at: string | null
}

export interface PartInput {
  sku: string
  name: string
  description: string
  price: number
  active: boolean
}
