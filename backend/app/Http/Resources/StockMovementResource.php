<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,               // 'entrada' | 'salida' | 'ajuste'
            'quantity' => $this->quantity,       // +5 o -3
            'stock_after' => $this->stock_after, // stock que quedó
            'note' => $this->note,
            'created_at' => $this->created_at,
            // whenLoaded: solo se incluye si la relación se cargó con with(...).
            'part' => $this->whenLoaded('part', fn () => [
                'id' => $this->part->id,
                'sku' => $this->part->sku,
                'name' => $this->part->name,
            ]),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name' => $this->company->name,
            ]),
            // El usuario puede ser null si lo borraron (nullOnDelete en la migración).
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null),
        ];
    }
}
