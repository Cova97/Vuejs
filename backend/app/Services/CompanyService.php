<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Company;
use App\Models\Part;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompanyService
{
    public function __construct(
        private readonly StockMovementService $movements,
    ) {}

    /**
     * $status: 'active' (por defecto), 'inactive' o 'all'.
     */
    public function paginate(?string $search, ?string $status = null, int $perPage = 10): LengthAwarePaginator
    {
        return Company::query()
            ->byStatus($status)
            ->when($search, function (Builder $query, string $search) {
                $query->where(function (Builder $q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('rfc', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(Company $company): Company
    {
        return $company->load('parts');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Company
    {
        return Company::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Company $company, array $data): Company
    {
        $company->update($data);

        return $company;
    }

    /**
     * Solo se borra si no tiene stock ni historial, para no perder movimientos.
     */
    public function delete(Company $company): void
    {
        $hasStock = $company->parts()->wherePivot('stock', '>', 0)->exists();
        $hasHistory = $company->stockMovements()->exists();

        if ($hasStock || $hasHistory) {
            throw ValidationException::withMessages([
                'company' => 'No se puede borrar: la empresa tiene stock o movimientos en el historial. Mejor desactívala.',
            ]);
        }

        $company->delete();
    }

    public function setActive(Company $company, bool $active): Company
    {
        $company->update(['active' => $active]);

        return $company;
    }

    /**
     * Agrega la pieza a la empresa o cambia su stock. Si el stock cambia, se
     * anota como ajuste para que el historial siempre explique el stock actual.
     *
     * @param  array{stock: int, min_stock?: int}  $data
     */
    public function setStock(Company $company, Part $part, array $data, ?User $user = null): Company
    {
        $this->movements->ensureActive($company, $part);

        DB::transaction(function () use ($company, $part, $data, $user) {
            $before = (int) $this->movements->lockStock($company, $part);

            $company->parts()->syncWithoutDetaching([$part->id => $data]);

            $after = (int) $data['stock'];
            $change = $after - $before;

            if ($change !== 0) {
                $this->movements->log($company, $part, $user, StockMovementType::Ajuste, $change, $after, 'Editado en la tabla de stock');
            }
        });

        return $this->find($company);
    }

    /**
     * Quita la pieza de la empresa. Si aún tenía stock, se anota un ajuste a 0
     * para que el historial siga cuadrando.
     */
    public function removePart(Company $company, Part $part, ?User $user = null): void
    {
        DB::transaction(function () use ($company, $part, $user) {
            $before = (int) $this->movements->lockStock($company, $part);

            if ($before > 0) {
                $this->movements->log($company, $part, $user, StockMovementType::Ajuste, -$before, 0, 'Pieza quitada de la empresa');
            }

            $company->parts()->detach($part->id);
        });
    }
}
