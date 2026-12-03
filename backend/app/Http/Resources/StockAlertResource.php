<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una alerta de bajo stock. Aquí $this es una fila "plana" que armó
 * StockAlertService con joins (no un modelo), pero el Resource funciona igual:
 * $this->stock lee la columna "stock" de esa fila.
 */
class StockAlertResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'company' => [
                'id' => (int) $this->company_id,
                'name' => $this->company_name,
            ],
            'part' => [
                'id' => (int) $this->part_id,
                'sku' => $this->part_sku,
                'name' => $this->part_name,
            ],
            'stock' => (int) $this->stock,
            'min_stock' => (int) $this->min_stock,
            'missing' => (int) $this->missing, // cuánto falta para llegar al mínimo
        ];
    }
}
