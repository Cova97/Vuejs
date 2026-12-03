<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockMovementRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Company;
use App\Models\Part;
use App\Services\StockMovementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockMovementController extends Controller
{
    public function __construct(
        private readonly StockMovementService $movements,
    ) {}

    /**
     * POST /api/companies/{company}/parts/{part}/movements
     * Body: { "type": "entrada", "quantity": 5, "note": "Factura 123" }
     */
    public function store(StoreStockMovementRequest $request, Company $company, Part $part): JsonResponse
    {
        // $request->user() es el usuario dueño del token (gracias a auth:sanctum).
        $movement = $this->movements->register($company, $part, $request->user(), $request->validated());

        // 201 Created, con la pieza y el usuario para que el frontend lo pinte de una vez.
        return (new StockMovementResource($movement->load(['part:id,sku,name', 'user:id,name'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/companies/{company}/movements?page=1&part_id=3
     */
    public function forCompany(Request $request, Company $company): AnonymousResourceCollection
    {
        $partId = $request->integer('part_id') ?: null;

        return StockMovementResource::collection($this->movements->forCompany($company, $partId));
    }

    /**
     * GET /api/parts/{part}/movements?page=1
     */
    public function forPart(Part $part): AnonymousResourceCollection
    {
        return StockMovementResource::collection($this->movements->forPart($part));
    }
}
