<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
use App\Services\StockMovementService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMovementRequest extends FormRequest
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
        // Un ajuste puede dejar el stock en 0; entradas y salidas mueven al menos 1.
        $min = $this->input('type') === StockMovementType::Ajuste->value ? 0 : 1;

        return [
            'type' => ['required', Rule::enum(StockMovementType::class)],
            'quantity' => ['required', 'integer', "min:{$min}", 'max:'.StockMovementService::MAX_STOCK],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
