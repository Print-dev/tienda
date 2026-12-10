<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AgregarFavoritoRequest;
use App\Http\Requests\SincronizarFavoritosRequest;
use App\Http\Resources\ProductoFavoritoResource;
use App\Models\Producto;
use App\Models\User;
use App\Queries\ProductoListaQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoritoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return $this->respuesta($request->user());
    }

    public function store(AgregarFavoritoRequest $request): JsonResponse
    {
        $insertados = DB::table('lista_deseos')->insertOrIgnore([
            'usuario_id' => $request->user()->id,
            'producto_id' => $request->integer('producto_id'),
            'created_at' => now(),
        ]);

        return $this->respuesta($request->user(), $insertados ? 201 : 200);
    }

    public function destroy(Request $request, int $productoId): JsonResponse
    {
        $request->user()->productosFavoritos()->detach($productoId);

        return $this->respuesta($request->user());
    }

    public function synchronize(SincronizarFavoritosRequest $request): JsonResponse
    {
        $ids = array_map('intval', $request->validated('ids'));
        $validos = Producto::query()->whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $descartados = array_values(array_diff($ids, $validos));

        if ($validos) {
            $ahora = now();
            $filas = array_map(fn (int $id) => [
                'usuario_id' => $request->user()->id,
                'producto_id' => $id,
                'created_at' => $ahora,
            ], $validos);

            DB::table('lista_deseos')->insertOrIgnore($filas);
        }

        return $this->respuesta($request->user(), 200, $descartados);
    }

    private function respuesta(User $user, int $status = 200, array $descartados = []): JsonResponse
    {
        $ids = $user->productosFavoritos()
            ->orderBy('lista_deseos.created_at')
            ->pluck('productos.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $productos = $ids
            ? ProductoListaQuery::base()->whereIn('productos.id', $ids)->get()->keyBy('id')
            : collect();

        $ordenados = collect($ids)->map(fn (int $id) => $productos->get($id))->filter()->values();
        $data = $ordenados
            ->map(fn (Producto $producto) => (new ProductoFavoritoResource($producto))->resolve(request()))
            ->values();

        return response()->json([
            'data' => [
                'ids' => $ids,
                'productos' => $data,
                'descartados' => $descartados,
            ],
        ], $status);
    }
}
