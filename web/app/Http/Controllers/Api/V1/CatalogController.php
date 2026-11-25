<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use App\Support\CatalogSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    /**
     * Catálogo completo (categorías activas con sus servicios). La app lo guarda y funciona sin conexión.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::active()->ordered()
            ->with(['services' => fn ($query) => $query->orderBy('sort_order')->orderBy('name'), 'services.category'])
            ->get();

        return CategoryResource::collection($categories)->additional([
            'meta' => ['total_services' => $categories->sum(fn (Category $category): int => $category->services->count())],
        ]);
    }

    /**
     * Misma búsqueda que la web (sin tildes y con sinónimos): devuelve los IDs que coinciden.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:80']]);

        return response()->json(['data' => CatalogSearch::run($validated['q'])]);
    }
}
