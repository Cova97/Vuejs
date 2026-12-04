<?php

namespace App\Http\Requests;

use App\Services\StockMovementService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'stock' => ['required', 'integer', 'min:0', 'max:'.StockMovementService::MAX_STOCK],
            'min_stock' => ['sometimes', 'integer', 'min:0', 'max:'.StockMovementService::MAX_STOCK],
        ];
    }
}
