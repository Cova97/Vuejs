<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePartRequest;
use App\Http\Requests\UpdatePartRequest;
use App\Http\Resources\PartResource;
use App\Models\Part;
use App\Services\PartService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PartController extends Controller
{
    public function __construct(
        private readonly PartService $parts,
    ) {}

    /**
     * ?all=1 devuelve todas las piezas sin paginar (selector de piezas del stock).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        if ($request->boolean('all')) {
            return PartResource::collection($this->parts->all());
        }

        $request->validate(['status' => ['nullable', Rule::in(['active', 'inactive', 'all'])]]);

        $search = $request->string('search')->trim()->value();

        return PartResource::collection($this->parts->paginate($search, $request->query('status')));
    }

    public function store(StorePartRequest $request): PartResource
    {
        return new PartResource($this->parts->create($request->validated()));
    }

    public function show(Part $part): PartResource
    {
        return new PartResource($this->parts->withQuantity($part));
    }

    public function update(UpdatePartRequest $request, Part $part): PartResource
    {
        return new PartResource($this->parts->update($part, $request->validated()));
    }

    public function deactivate(Part $part): PartResource
    {
        return new PartResource($this->parts->setActive($part, false));
    }

    public function activate(Part $part): PartResource
    {
        return new PartResource($this->parts->setActive($part, true));
    }

    public function destroy(Part $part): Response
    {
        $this->parts->delete($part);

        return response()->noContent();
    }
}
