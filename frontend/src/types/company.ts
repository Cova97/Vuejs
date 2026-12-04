export interface Company {
  id: number
  name: string
  address: string | null
  phone: string | null
  rfc: string
  active: boolean
  // Solo viene en el detalle, no en el listado.
  parts?: CompanyPart[]
}

export interface CompanyPart {
  id: number // id de la pieza, no de la fila de company_part
  sku: string
  name: string
  active: boolean
  stock: number
  min_stock: number
}

export interface CompanyInput {
  name: string
  address: string
  phone: string
  rfc: string
}

export interface StockInput {
  stock: number
  min_stock?: number
}
