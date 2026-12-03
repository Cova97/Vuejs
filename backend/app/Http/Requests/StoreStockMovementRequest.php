<?php

namespace App\Http\Requests;

use App\Enums\StockMovementType;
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
        // En un ajuste puedes contar 0 piezas; en entrada/salida tiene que ser al menos 1.
        $min = $this->input('type') === StockMovementType::Ajuste->value ? 0 : 1;

        return [
            // Rule::enum: solo acepta 'entrada', 'salida' o 'ajuste'.
            'type' => ['required', Rule::enum(StockMovementType::class)],
            'quantity' => ['required', 'integer', "min:{$min}", 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
