<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Company;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    /**
     * Registra un movimiento y actualiza el stock de la pieza en la empresa.
     *
     * Todo pasa dentro de DB::transaction(): o se guardan LAS DOS cosas
     * (el nuevo stock y la fila del historial) o no se guarda NINGUNA.
     * Si algo falla a la mitad, MySQL deshace lo que ya se había escrito.
     *
     * @param  array{type: string, quantity: int, note?: string|null}  $data
     */
    public function register(Company $company, Part $part, ?User $user, array $data): StockMovement
    {
        $type = StockMovementType::from($data['type']);
        $amount = (int) $data['quantity'];

        return DB::transaction(function () use ($company, $part, $user, $type, $amount, $data) {
            // Leemos el stock actual. lockForUpdate() "aparta" la fila: si dos personas
            // registran una salida al mismo tiempo, la segunda espera a que termine
            // la primera, y así no se pueden sacar más piezas de las que hay.
            $row = DB::table('company_part')
                ->where('company_id', $company->id)
                ->where('part_id', $part->id)
                ->lockForUpdate()
                ->first();

            $current = $row ? (int) $row->stock : 0;

            // Calculamos el stock nuevo según el tipo de movimiento.
            $new = match ($type) {
                StockMovementType::Entrada => $current + $amount,
                StockMovementType::Salida => $current - $amount,
                StockMovementType::Ajuste => $amount, // en un ajuste, "quantity" es el stock contado
            };

            // Regla de negocio: el stock nunca puede quedar negativo.
            // ValidationException hace que Laravel responda 422, igual que un Form Request.
            if ($new < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuficiente: solo hay {$current} en esta empresa.",
                ]);
            }

            if ($new === $current && $type === StockMovementType::Ajuste) {
                throw ValidationException::withMessages([
                    'quantity' => "El stock ya es {$current}; no hay nada que ajustar.",
                ]);
            }

            // Guardamos el stock nuevo en company_part.
            // syncWithoutDetaching: si la pieza no estaba en la empresa la agrega,
            // y si ya estaba solo cambia el stock (no toca min_stock).
            $company->parts()->syncWithoutDetaching([$part->id => ['stock' => $new]]);

            // Y anotamos el movimiento en el historial.
            return $this->log($company, $part, $user, $type, $new - $current, $new, $data['note'] ?? null);
        });
    }

    /**
     * Escribe una fila en stock_movements. También la usa CompanyService
     * cuando alguien cambia el stock "a mano" en la tabla (cuenta como ajuste).
     */
    public function log(
        Company $company,
        Part $part,
        ?User $user,
        StockMovementType $type,
        int $change,
        int $stockAfter,
        ?string $note = null,
    ): StockMovement {
        // Crear el movimiento "a través" de la relación llena solo company_id.
        return $company->stockMovements()->create([
            'part_id' => $part->id,
            'user_id' => $user?->id,
            'type' => $type,
            'quantity' => $change,
            'stock_after' => $stockAfter,
            'note' => $note,
        ]);
    }

    /**
     * Historial de una empresa (lo más nuevo primero), opcionalmente de una sola pieza.
     *
     * with('part', 'user') = "eager loading": trae las piezas y usuarios de TODA
     * la página en 2 consultas extra, en vez de 1 consulta por cada fila (problema N+1).
     */
    public function forCompany(Company $company, ?int $partId = null, int $perPage = 10): LengthAwarePaginator
    {
        return $company->stockMovements()
            ->with(['part:id,sku,name', 'user:id,name'])
            ->when($partId, fn ($query) => $query->where('part_id', $partId))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Historial de una pieza en todas las empresas.
     */
    public function forPart(Part $part, int $perPage = 10): LengthAwarePaginator
    {
        return $part->stockMovements()
            ->with(['company:id,name', 'user:id,name'])
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
