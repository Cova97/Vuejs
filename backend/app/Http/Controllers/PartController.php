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

class PartController extends Controller
{
    /**
     * Laravel crea el PartService y nos lo "inyecta" automáticamente.
     * Igual que en NestJS: constructor(private readonly partsService: PartsService) {}
     */
    public function __construct(
        private readonly PartService $parts,
    ) {}

    /**
     * GET /api/parts?page=2&search=tornillo   -> una página de piezas
     * GET /api/parts?all=1                    -> todas (para el selector de piezas)
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        if ($request->boolean('all')) {
            return PartResource::collection($this->parts->all());
        }

        // string('search')->trim(): lee ?search=... de la URL y le quita espacios.
        $search = $request->string('search')->trim()->value();

        // Al pasarle un paginador, el Resource agrega solo "links" y "meta"
        // (página actual, última página, total...) además de "data".
        return PartResource::collection($this->parts->paginate($search));
    }

    /**
     * POST /api/parts
     */
    public function store(StorePartRequest $request): PartResource
    {
        $part = $this->parts->create($request->validated());

        // Laravel detecta que la pieza es nueva y responde con 201 (Created).
        return new PartResource($part);
    }

    /**
     * GET /api/parts/{part}
     */
    public function show(Part $part): PartResource
    {
        return new PartResource($this->parts->withQuantity($part));
    }

    /**
     * PUT/PATCH /api/parts/{part}
     */
    public function update(UpdatePartRequest $request, Part $part): PartResource
    {
        $part = $this->parts->update($part, $request->validated());

        return new PartResource($part);
    }

    /**
     * DELETE /api/parts/{part}
     */
    public function destroy(Part $part): Response
    {
        $this->parts->delete($part);

        return response()->noContent();
    }
}
