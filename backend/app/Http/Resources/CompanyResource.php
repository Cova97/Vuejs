<?php

namespace App\Http\Resources;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Company
 */
class CompanyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'phone' => $this->phone,
            'rfc' => $this->rfc,
            'active' => $this->active,
            'parts' => $this->whenLoaded('parts', fn () => $this->parts->map(fn ($part) => [
                'id' => $part->id,
                'sku' => $part->sku,
                'name' => $part->name,
                'active' => $part->active,
                'stock' => $part->pivot->stock,
                'min_stock' => $part->pivot->min_stock,
            ])),
        ];
    }
}
