<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Envuelve una fila plana de StockAlertService (no un modelo).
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
            'missing' => (int) $this->missing,
        ];
    }
}
