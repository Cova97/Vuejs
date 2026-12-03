<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Http\Requests\UpdateStockRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Models\Part;
use App\Services\CompanyService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyService $companies,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $request->string('search')->trim()->value();

        return CompanyResource::collection($this->companies->paginate($search));
    }

    public function store(StoreCompanyRequest $request): CompanyResource
    {
        return new CompanyResource($this->companies->create($request->validated()));
    }

    public function show(Company $company): CompanyResource
    {
        return new CompanyResource($this->companies->find($company));
    }

    public function update(UpdateCompanyRequest $request, Company $company): CompanyResource
    {
        return new CompanyResource($this->companies->update($company, $request->validated()));
    }

    public function destroy(Company $company): Response
    {
        $this->companies->delete($company);

        return response()->noContent();
    }

    public function updateStock(UpdateStockRequest $request, Company $company, Part $part): CompanyResource
    {
        $company = $this->companies->setStock($company, $part, $request->validated(), $request->user());

        return new CompanyResource($company);
    }

    public function removePart(Request $request, Company $company, Part $part): Response
    {
        $this->companies->removePart($company, $part, $request->user());

        return response()->noContent();
    }
}
