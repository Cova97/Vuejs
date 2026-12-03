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

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
        ]);

        $companyId = $request->integer('company_id') ?: null;

        return StockAlertResource::collection($this->alerts->paginate($companyId));
    }

    public function summary(): JsonResponse
    {
        return response()->json($this->alerts->summary());
    }
}
