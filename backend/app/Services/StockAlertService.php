<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Alertas de bajo stock.
 *
 * Una "alerta" es una fila de company_part (la tabla pivote que une empresas
 * con piezas) donde el stock es MENOR que el mínimo de esa empresa.
 *
 * Aquí no usamos los modelos (Company::parts()...) sino el Query Builder
 * directo sobre la tabla pivote: lo que queremos es una lista plana de
 * "empresa + pieza + stock", y con joins sale en UNA sola consulta.
 */
class StockAlertService
{
    /**
     * Consulta base: todas las filas con stock por debajo del mínimo.
     *
     * whereColumn() compara DOS COLUMNAS entre sí:
     *     where('stock', '<', 10)                  -> stock < 10 (un valor fijo)
     *     whereColumn('stock', '<', 'min_stock')   -> stock < min_stock (de la misma fila)
     * Cada fila tiene su propio mínimo, por eso necesitamos whereColumn.
     */
    private function query(?int $companyId = null): Builder
    {
        return DB::table('company_part')
            ->whereColumn('company_part.stock', '<', 'company_part.min_stock')
            // when(): solo agrega el filtro si $companyId tiene valor.
            ->when($companyId, fn (Builder $q) => $q->where('company_part.company_id', $companyId));
    }

    /**
     * Una página de alertas, la que más le falta primero.
     *
     * SQL que genera (más o menos):
     *   select ..., (min_stock - stock) as missing
     *   from company_part
     *   join companies on companies.id = company_part.company_id
     *   join parts     on parts.id     = company_part.part_id
     *   where company_part.stock < company_part.min_stock
     *   order by missing desc, companies.name, parts.name
     *   limit 10 offset 0
     */
    public function paginate(?int $companyId = null, int $perPage = 10): LengthAwarePaginator
    {
        return $this->query($companyId)
            // join = "pega" a cada fila de company_part su empresa y su pieza.
            ->join('companies', 'companies.id', '=', 'company_part.company_id')
            ->join('parts', 'parts.id', '=', 'company_part.part_id')
            ->select([
                'company_part.company_id',
                'companies.name as company_name',
                'company_part.part_id',
                'parts.sku as part_sku',
                'parts.name as part_name',
                'company_part.stock',
                'company_part.min_stock',
            ])
            // selectRaw: una columna calculada por la base de datos (cuánto falta para el mínimo).
            ->selectRaw('company_part.min_stock - company_part.stock as missing')
            ->orderByDesc('missing')
            ->orderBy('companies.name')
            ->orderBy('parts.name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Resumen para el menú y el filtro: el total de alertas y cuántas
     * tiene cada empresa (solo las empresas que tienen al menos una).
     *
     * groupBy + count(*) = "cuenta las filas de cada empresa".
     *
     * @return array{total: int, companies: Collection<int, object>}
     */
    public function summary(): array
    {
        $companies = $this->query()
            ->join('companies', 'companies.id', '=', 'company_part.company_id')
            ->groupBy('companies.id', 'companies.name')
            ->orderBy('companies.name')
            ->get([
                'companies.id',
                'companies.name',
                DB::raw('count(*) as alerts'),
            ])
            // La base de datos puede devolver el count como texto: lo pasamos a número.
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
