<?php

namespace App\Services;

use App\Models\Part;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PartService
{
    /**
     * $status: 'active' (por defecto), 'inactive' o 'all'.
     */
    public function paginate(?string $search, ?string $status = null, int $perPage = 10): LengthAwarePaginator
    {
        return $this->query($search)
            ->byStatus($status)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Solo las activas: es la lista para agregar piezas al stock de una empresa.
     *
     * @return Collection<int, Part>
     */
    public function all(): Collection
    {
        return $this->query(null)->byStatus('active')->get();
    }

    /**
     * "quantity" es la suma del stock de la pieza en todas las empresas.
     *
     * @return Builder<Part>
     */
    private function query(?string $search): Builder
    {
        return Part::withSum('companies as quantity', 'company_part.stock')
            ->when($search, function (Builder $query, string $search) {
                $query->where(function (Builder $q) use ($search) {
                    $q->where('sku', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            // Desempate estable para que ninguna pieza salte de página.
            ->orderBy('id');
    }

    public function withQuantity(Part $part): Part
    {
        return $part->loadSum('companies as quantity', 'company_part.stock');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Part
    {
        return $this->withQuantity(Part::create($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Part $part, array $data): Part
    {
        $part->update($data);

        return $this->withQuantity($part);
    }

    /**
     * Solo se borra si no tiene stock ni historial, para no perder movimientos.
     */
    public function delete(Part $part): void
    {
        $hasStock = $part->companies()->wherePivot('stock', '>', 0)->exists();
        $hasHistory = $part->stockMovements()->exists();

        if ($hasStock || $hasHistory) {
            throw ValidationException::withMessages([
                'part' => 'No se puede borrar: la pieza tiene stock o movimientos en el historial. Mejor desactívala.',
            ]);
        }

        $part->delete();
    }

    public function setActive(Part $part, bool $active): Part
    {
        $part->update(['active' => $active]);

        return $this->withQuantity($part);
    }
}
