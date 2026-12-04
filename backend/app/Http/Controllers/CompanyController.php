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
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyService $companies,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['nullable', Rule::in(['active', 'inactive', 'all'])]]);

        $search = $request->string('search')->trim()->value();

        return CompanyResource::collection($this->companies->paginate($search, $request->query('status')));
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

    public function deactivate(Company $company): CompanyResource
    {
        return new CompanyResource($this->companies->setActive($company, false));
    }

    public function activate(Company $company): CompanyResource
    {
        return new CompanyResource($this->companies->setActive($company, true));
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
