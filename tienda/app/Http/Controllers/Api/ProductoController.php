<?php

namespace App\Http\Controllers\Api;

use App\Filters\ProductFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductoRequest;
use App\Http\Resources\ProductoDetalleResource;
use App\Http\Resources\ProductoListaResource;
use App\Http\Resources\ProductoResource;
use App\Models\Categoria;
use App\Models\Producto;
use App\Queries\ProductoListaQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProductoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    //ProductIndexRequest: comprueba que los filtros enviados sean válidos.
    // - ProductFilter: utiliza esos filtros para construir la consulta a MySQL.
    public function index(ProductoRequest $request, ProductFilter $filter)
    {
        //Quiero comenzar a construir una consulta para obtener productos, pero todavía no quiero ejecutarla.
        // Producto::query();//inicia la consulta.
        $query = ProductoListaQuery::base();
        $products = $filter->apply($query)
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();
        return ProductoResource::collection($products);
        //withQueryString() en Laravel sirve para conservar los parámetros de la URL cuando navegas entre las páginas de una paginación.
    }

    /**
     * Store a newly created resource in storage.
     */
    /* public function store()
    {
        //
    } */

    /**
     * Display the specified resource.
     */
    public function show(string $slug)
    {
        $producto = Producto::activo()
            ->where('slug', $slug)
            // cargar anticipadamente las relaciones variantes, varianteOpcionValores y opcion para evitar consultas adicionales a la base de datos cuando se acceda a estas relaciones más adelante.
            //eager loading anidado
            // al usar with evitamos el problema de N+1 queries, que ocurre cuando se realizan múltiples consultas a la base de datos para obtener relaciones de un modelo.
            ->with([
                'marca',
                //eager loading anidado
                'categoria.parent.parent',
                'productoImagenes',
                'especificaciones',
                'variantes' => fn ($q) => $q->where('estado', 'activo')->orderBy('precio_vigente'),
                'variantes.opcionValores.opcion',
            ])
            ->firstOrFail();
        return new ProductoDetalleResource($producto);
    }

    /** GET /api/v1/productos/{slug}/related — misma familia de categorías, sin incluir el actual. */
    public function related(string $slug)
    {
        $producto = Producto::activo()->where('slug', $slug)->firstOrFail();
        $categories = Categoria::query()->get(['id', 'parent_id', 'slug']);
        $categoryIds = $this->categoryFamilyIds($categories, (int) $producto->categoria_id);

        $related = ProductoListaQuery::base()
            ->whereIn('categoria_id', $categoryIds)
            ->whereKeyNot($producto->id)
            ->orderByDesc('calificacion')
            ->limit(8)  
            ->get();

        return ProductoListaResource::collection($related);
    }

    /** GET /api/v1/productos/recomendados — ropa y sus subcategorías mejor calificadas. */
    public function recomendados()
    {
        $categories = Categoria::query()->get(['id', 'parent_id', 'slug']); // esto es como hacer: SELECT id, parent_id, slug FROM categorias; y nos devuelve una colección de categorías con esos campos.
        $ropa = $categories->firstWhere('slug', 'ropa');
        $categoryIds = $ropa
            ? $this->categoryFamilyIds($categories, (int) $ropa->id)
            : [];

        $recomendados = ProductoListaQuery::base()
            ->where('valoracion', '>', 0)
            ->whereIn('categoria_id', $categoryIds)
            ->orderByDesc('calificacion')
            ->orderByDesc('valoracion')
            ->limit(8)
            ->get();

        return ProductoListaResource::collection($recomendados);
    }

    /** Devuelve los IDs de la categoría raíz y todos sus descendientes. */
    private function categoryFamilyIds(Collection $categories, int $categoryId): array
    {
        $categoriesById = $categories->keyBy('id');
        $root = $categoriesById->get($categoryId);
        if (! $root) {
            return [];
        }

        $visited = [];
        while ($root->parent_id !== null && ! isset($visited[$root->id])) {
            $visited[$root->id] = true;
            $parent = $categoriesById->get($root->parent_id);
            if (! $parent) {
                break;
            }
            $root = $parent;
        }

        $childrenByParent = $categories->groupBy('parent_id');
        $categoryIds = [];
        $pending = [$root->id];
        $visited = [];

        while ($pending) {
            $currentId = array_pop($pending);
            if (isset($visited[$currentId])) {
                continue;
            }
            $visited[$currentId] = true;
            $categoryIds[] = $currentId;

            foreach ($childrenByParent->get($currentId, collect()) as $child) {
                $pending[] = $child->id;
            }
        }

        return $categoryIds;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
