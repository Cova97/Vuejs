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
    public const MAX_STOCK = 1_000_000;

    /**
     * Cambia el stock y anota el movimiento en una sola transacción.
     *
     * @param  array{type: string, quantity: int, note?: string|null}  $data
     */
    public function register(Company $company, Part $part, ?User $user, array $data): StockMovement
    {
        $type = StockMovementType::from($data['type']);
        $amount = (int) $data['quantity'];

        $this->ensureActive($company, $part);

        return DB::transaction(function () use ($company, $part, $user, $type, $amount, $data) {
            $current = (int) $this->lockStock($company, $part);

            $new = match ($type) {
                StockMovementType::Entrada => $current + $amount,
                StockMovementType::Salida => $current - $amount,
                StockMovementType::Ajuste => $amount,
            };

            if ($new < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuficiente: solo hay {$current} en esta empresa.",
                ]);
            }

            if ($new > self::MAX_STOCK) {
                throw ValidationException::withMessages([
                    'quantity' => 'El stock no puede pasar de '.number_format(self::MAX_STOCK).'; ahora hay '.number_format($current).'.',
                ]);
            }

            if ($new === $current && $type === StockMovementType::Ajuste) {
                throw ValidationException::withMessages([
                    'quantity' => "El stock ya es {$current}; no hay nada que ajustar.",
                ]);
            }

            $company->parts()->syncWithoutDetaching([$part->id => ['stock' => $new]]);

            return $this->log($company, $part, $user, $type, $new - $current, $new, $data['note'] ?? null);
        });
    }

    /**
     * Una pieza o empresa desactivada conserva su historial, pero ya no recibe
     * movimientos; hay que reactivarla primero.
     */
    public function ensureActive(Company $company, Part $part): void
    {
        if (! $company->active) {
            throw ValidationException::withMessages([
                'company' => "La empresa {$company->name} está desactivada. Reactívala para mover su stock.",
            ]);
        }

        if (! $part->active) {
            throw ValidationException::withMessages([
                'part' => "La pieza {$part->sku} está desactivada. Reactívala para mover su stock.",
            ]);
        }
    }

    /**
     * Lee el stock de la pieza en la empresa (null si no está) y bloquea la fila
     * hasta que termine la transacción, para que dos movimientos simultáneos
     * no partan del mismo stock.
     */
    public function lockStock(Company $company, Part $part): ?int
    {
        $stock = DB::table('company_part')
            ->where('company_id', $company->id)
            ->where('part_id', $part->id)
            ->lockForUpdate()
            ->value('stock');

        return $stock === null ? null : (int) $stock;
    }

    public function log(
        Company $company,
        Part $part,
        ?User $user,
        StockMovementType $type,
        int $change,
        int $stockAfter,
        ?string $note = null,
    ): StockMovement {
        return $company->stockMovements()->create([
            'part_id' => $part->id,
            'user_id' => $user?->id,
            'type' => $type,
            'quantity' => $change,
            'stock_after' => $stockAfter,
            'note' => $note,
        ]);
    }

    public function forCompany(Company $company, ?int $partId = null, int $perPage = 10): LengthAwarePaginator
    {
        return $company->stockMovements()
            ->with(['part:id,sku,name', 'user:id,name'])
            ->when($partId, fn ($query) => $query->where('part_id', $partId))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function forPart(Part $part, int $perPage = 10): LengthAwarePaginator
    {
        return $part->stockMovements()
            ->with(['company:id,name', 'user:id,name'])
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
