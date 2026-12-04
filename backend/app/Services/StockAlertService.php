<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Una alerta es una fila de company_part con stock menor que su min_stock,
 * de una pieza y una empresa activas.
 */
class StockAlertService
{
    private function query(?int $companyId = null): Builder
    {
        return DB::table('company_part')
            ->join('companies', 'companies.id', '=', 'company_part.company_id')
            ->join('parts', 'parts.id', '=', 'company_part.part_id')
            ->where('companies.active', true)
            ->where('parts.active', true)
            ->whereColumn('company_part.stock', '<', 'company_part.min_stock')
            ->when($companyId, fn (Builder $q) => $q->where('company_part.company_id', $companyId));
    }

    /**
     * Primero las alertas a las que más les falta.
     */
    public function paginate(?int $companyId = null, int $perPage = 10): LengthAwarePaginator
    {
        return $this->query($companyId)
            ->select([
                'company_part.company_id',
                'companies.name as company_name',
                'company_part.part_id',
                'parts.sku as part_sku',
                'parts.name as part_name',
                'company_part.stock',
                'company_part.min_stock',
            ])
            ->selectRaw('company_part.min_stock - company_part.stock as missing')
            ->orderByDesc('missing')
            ->orderBy('companies.name')
            ->orderBy('parts.name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Total de alertas y cuántas tiene cada empresa (solo las que tienen alguna).
     *
     * @return array{total: int, companies: Collection<int, object>}
     */
    public function summary(): array
    {
        $companies = $this->query()
            ->groupBy('companies.id', 'companies.name')
            ->orderBy('companies.name')
            ->get([
                'companies.id',
                'companies.name',
                DB::raw('count(*) as alerts'),
            ])
            // Algunos drivers devuelven el count como texto.
            ->map(fn (object $row) => (object) [
                'id' => (int) $row->id,
                'name' => $row->name,
                'alerts' => (int) $row->alerts,
            ]);

        return [
            'total' => (int) $companies->sum('alerts'),
            'companies' => $companies,
        ];
    }
}
