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

    public function store(StoreStockMovementRequest $request, Company $company, Part $part): JsonResponse
    {
        $movement = $this->movements->register($company, $part, $request->user(), $request->validated());

        return (new StockMovementResource($movement->load(['part:id,sku,name', 'user:id,name'])))
            ->response()
            ->setStatusCode(201);
    }

    public function forCompany(Request $request, Company $company): AnonymousResourceCollection
    {
        $partId = $request->integer('part_id') ?: null;

        return StockMovementResource::collection($this->movements->forCompany($company, $partId));
    }

    public function forPart(Part $part): AnonymousResourceCollection
    {
        return StockMovementResource::collection($this->movements->forPart($part));
    }
}
