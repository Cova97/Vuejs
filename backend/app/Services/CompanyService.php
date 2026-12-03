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
     * Una página de empresas ordenadas por nombre, con buscador opcional
     * (por nombre o RFC). Igual que PartService::paginate().
     */
    public function paginate(?string $search, int $perPage = 10): LengthAwarePaginator
    {
        return Company::query()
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

    /**
     * Una empresa con sus piezas (y el stock de cada una) ya cargadas.
     */
    public function find(Company $company): Company
    {
        return $company->load('parts');
    }

    public function create(array $data): Company
    {
        return Company::create($data);
    }

    /**
     * Actualiza una empresa y la devuelve.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Company $company, array $data): Company
    {
        $company->update($data);

        return $company;
    }

    /**
     * Borra una empresa, pero SOLO si no tiene stock ni historial.
     * (Sus filas de company_part con stock 0 se borran solas por cascada).
     */
    public function delete(Company $company): void
    {
        $hasStock = $company->parts()->wherePivot('stock', '>', 0)->exists();
        $hasHistory = $company->stockMovements()->exists();

        if ($hasStock || $hasHistory) {
            throw ValidationException::withMessages([
                'company' => 'No se puede borrar: la empresa tiene stock o movimientos en el historial.',
            ]);
        }

        $company->delete();
    }

    /**
     * Pone o cambia el stock de una pieza en una empresa.
     * Si la pieza no estaba en la empresa, la agrega.
     *
     * Si el stock cambia, queda anotado en el historial como un "ajuste"
     * (así el historial siempre explica el stock, aunque lo edites en la tabla).
     *
     * @param  array<string, mixed>  $data  ['stock' => ..., 'min_stock' => ...]
     */
    public function setStock(Company $company, Part $part, array $data, ?User $user = null): Company
    {
        DB::transaction(function () use ($company, $part, $data, $user) {
            // Stock antes del cambio (null si la pieza todavía no estaba en la empresa).
            $before = DB::table('company_part')
                ->where('company_id', $company->id)
                ->where('part_id', $part->id)
                ->lockForUpdate()
                ->value('stock');

            $company->parts()->syncWithoutDetaching([$part->id => $data]);

            $after = (int) $data['stock'];
            $change = $after - (int) $before;

            if ($change !== 0) {
                $this->movements->log($company, $part, $user, StockMovementType::Ajuste, $change, $after, 'Editado en la tabla de stock');
            }
        });

        return $this->find($company);
    }

    /**
     * Quita una pieza de una empresa (borra su fila en company_part).
     *
     * Si la pieza todavía tenía stock, primero lo anotamos en el historial como
     * un "ajuste" a 0. Si no, ese stock desaparecería sin explicación y el
     * historial ya no cuadraría con la realidad.
     */
    public function removePart(Company $company, Part $part, ?User $user = null): void
    {
        DB::transaction(function () use ($company, $part, $user) {
            // Igual que en setStock: leemos el stock y "apartamos" la fila.
            $before = (int) DB::table('company_part')
                ->where('company_id', $company->id)
                ->where('part_id', $part->id)
                ->lockForUpdate()
                ->value('stock');

            if ($before > 0) {
                $this->movements->log($company, $part, $user, StockMovementType::Ajuste, -$before, 0, 'Pieza quitada de la empresa');
            }

            $company->parts()->detach($part->id);
        });
    }
}
