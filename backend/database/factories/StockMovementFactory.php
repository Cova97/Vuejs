<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Company;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 50);

        return [
            // Si no le pasas una pieza/empresa/usuario, la factory crea uno nuevo.
            'part_id' => Part::factory(),
            'company_id' => Company::factory(),
            'user_id' => User::factory(),
            'type' => StockMovementType::Entrada,
            'quantity' => $quantity,
            'stock_after' => $quantity,
            'note' => null,
        ];
    }
}
