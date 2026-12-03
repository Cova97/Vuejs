<?php

namespace App\Http\Controllers;

use App\Http\Resources\StockAlertResource;
use App\Services\StockAlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockAlertController extends Controller
{
    public function __construct(
        private readonly StockAlertService $alerts,
    ) {}

    /**
     * GET /api/stock-alerts?page=1&company_id=3
     * Piezas con stock por debajo del mínimo, paginadas.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // Validamos el filtro: si mandan ?company_id=abc o una empresa que no existe -> 422.
        $request->validate([
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
        ]);

        $companyId = $request->integer('company_id') ?: null;

        return StockAlertResource::collection($this->alerts->paginate($companyId));
    }

    /**
     * GET /api/stock-alerts/summary
     * { "total": 5, "companies": [{ "id": 1, "name": "Bodega", "alerts": 3 }, ...] }
     * Lo usa el menú para el contador y la pantalla de alertas para el filtro.
     */
    public function summary(): JsonResponse
    {
        return response()->json($this->alerts->summary());
    }
}
