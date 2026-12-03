<?php

namespace App\Services;

use App\Models\Part;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Lógica de negocio de las piezas.
 *
 * El controlador solo recibe la petición y devuelve la respuesta;
 * todo lo que es "qué hacer con las piezas" vive aquí.
 * (Es el equivalente a un @Injectable() PartsService en NestJS).
 */
class PartService
{
    /**
     * Una "página" de piezas ordenadas por nombre, con buscador opcional.
     *
     * paginate() en lugar de get(): en vez de traer TODAS las filas,
     * Laravel trae solo las de la página pedida (?page=2 en la URL)
     * y además cuenta cuántas hay en total para saber cuántas páginas existen.
     */
    public function paginate(?string $search, int $perPage = 10): LengthAwarePaginator
    {
        return $this->query($search)
            ->paginate($perPage)
            // withQueryString(): los enlaces "siguiente/anterior" conservan ?search=...
            ->withQueryString();
    }

    /**
     * Todas las piezas (sin paginar). La usa el selector de piezas
     * en el stock de una empresa, que necesita verlas todas.
     *
     * @return Collection<int, Part>
     */
    public function all(): Collection
    {
        return $this->query(null)->get();
    }

    /**
     * La consulta base que comparten paginate() y all().
     *
     * @return Builder<Part>
     */
    private function query(?string $search): Builder
    {
        // withSum agrega a cada pieza un campo "quantity" con la suma
        // del stock que tiene en todas las empresas (tabla company_part).
        return Part::withSum('companies as quantity', 'company_part.stock')
            // when(): solo agrega el filtro si $search trae texto.
            ->when($search, function (Builder $query, string $search) {
                // El where va dentro de una función para que SQL lo agrupe así:
                // WHERE (sku LIKE '%x%' OR name LIKE '%x%')
                $query->where(function (Builder $q) use ($search) {
                    $q->where('sku', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            // Desempate por id: si dos piezas se llaman igual, siempre salen
            // en el mismo orden y ninguna "brinca" de una página a otra.
            ->orderBy('id');
    }

    /**
     * Calcula el total (quantity) de una sola pieza ya cargada.
     */
    public function withQuantity(Part $part): Part
    {
        return $part->loadSum('companies as quantity', 'company_part.stock');
    }

    /**
     * Crea una pieza con datos ya validados.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Part
    {
        return $this->withQuantity(Part::create($data));
    }

    /**
     * Actualiza una pieza existente y la devuelve.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Part $part, array $data): Part
    {
        $part->update($data);

        return $this->withQuantity($part);
    }

    /**
     * Borra una pieza, pero SOLO si no tiene stock ni historial.
     *
     * Si la borráramos, se perdería su historial de movimientos (y su stock).
     * En ese caso respondemos 422 y sugerimos marcarla como inactiva.
     */
    public function delete(Part $part): void
    {
        // wherePivot filtra por una columna de la tabla pivote (company_part).
        $hasStock = $part->companies()->wherePivot('stock', '>', 0)->exists();
        $hasHistory = $part->stockMovements()->exists();

        if ($hasStock || $hasHistory) {
            throw ValidationException::withMessages([
                'part' => 'No se puede borrar: la pieza tiene stock o movimientos en el historial. Mejor márcala como inactiva.',
            ]);
        }

        $part->delete();
    }
}
