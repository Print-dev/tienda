<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrito;
use App\Models\CarritoSincronizacion;
use App\Models\ProductoVariante;
use App\Models\User;
use App\Support\CarritoPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CarritoController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $carrito = DB::transaction(fn () => $this->obtenerOCrearCarrito($request->user()));

        return $this->respuesta($carrito);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'variante_id' => ['required', 'integer', 'exists:producto_variantes,id'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        [$carrito, $creado] = DB::transaction(function () use ($request, $datos) {
            $carrito = $this->obtenerOCrearCarrito($request->user());
            $variante = ProductoVariante::query()
                ->with('producto')
                ->lockForUpdate()
                ->findOrFail($datos['variante_id']);
            $this->validarDisponible($variante);

            $item = $carrito->items()->where('producto_variante_id', $variante->id)->lockForUpdate()->first();
            $cantidad = (int) $datos['cantidad'] + (int) ($item?->cantidad ?? 0);
            $this->validarCantidad($cantidad, $variante);

            if ($item) {
                $item->update(['cantidad' => $cantidad]);
                return [$carrito, false];
            }

            $carrito->items()->create([
                'producto_variante_id' => $variante->id,
                'cantidad' => $cantidad,
            ]);

            return [$carrito, true];
        });

        return $this->respuesta($carrito, $creado ? 201 : 200);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $carrito = DB::transaction(function () use ($request, $id, $datos) {
            $carrito = $this->obtenerOCrearCarrito($request->user());
            $item = $carrito->items()
                ->with('variante.producto')
                ->lockForUpdate()
                ->findOrFail($id);
            $variante = ProductoVariante::query()->with('producto')->lockForUpdate()->findOrFail($item->producto_variante_id);
            $this->validarDisponible($variante);
            $this->validarCantidad((int) $datos['cantidad'], $variante);
            $item->update(['cantidad' => (int) $datos['cantidad']]);

            return $carrito;
        });

        return $this->respuesta($carrito);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $carrito = DB::transaction(function () use ($request, $id) {
            $carrito = $this->obtenerOCrearCarrito($request->user());
            $carrito->items()->whereKey($id)->firstOrFail()->delete();
            return $carrito;
        });

        return $this->respuesta($carrito);
    }

    public function clear(Request $request): JsonResponse
    {
        $carrito = DB::transaction(function () use ($request) {
            $carrito = $this->obtenerOCrearCarrito($request->user());
            $carrito->items()->delete();
            return $carrito;
        });

        return $this->respuesta($carrito);
    }

    public function inspectGuest(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variante_id' => ['required', 'integer', 'distinct'],
            'items.*.cantidad' => ['required', 'integer', 'min:1'],
        ]);

        $variantes = ProductoVariante::query()
            ->with(CarritoPresenter::relacionesVariante())
            ->whereIn('id', collect($datos['items'])->pluck('variante_id'))
            ->get()
            ->keyBy('id');

        $items = collect($datos['items'])->map(function (array $linea) use ($variantes) {
            $variante = $variantes->get($linea['variante_id']);
            if (! $variante) {
                return CarritoPresenter::lineaNoEncontrada((int) $linea['variante_id'], (int) $linea['cantidad']);
            }
            return CarritoPresenter::linea($variante, (int) $linea['cantidad']);
        });

        return response()->json(['data' => CarritoPresenter::resumen($items)]);
    }

    public function synchronize(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'clave' => ['required', 'uuid'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variante_id' => ['required', 'integer', 'distinct'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:10'],
        ]);
        $items = collect($datos['items'])->sortBy('variante_id')->values();
        $hash = hash('sha256', $items->toJson());

        $carrito = DB::transaction(function () use ($request, $datos, $items, $hash) {
            $carrito = $this->obtenerOCrearCarrito($request->user());
            $sync = $carrito->sincronizaciones()->where('clave', $datos['clave'])->first();

            if ($sync) {
                if (! hash_equals($sync->payload_hash, $hash)) {
                    throw ValidationException::withMessages([
                        'clave' => ['Esta clave de sincronización ya fue utilizada con otros artículos.'],
                    ]);
                }
                return $carrito;
            }

            $variantes = ProductoVariante::query()
                ->with('producto')
                ->whereIn('id', $items->pluck('variante_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $itemsExistentes = $carrito->items()
                ->whereIn('producto_variante_id', $items->pluck('variante_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('producto_variante_id');

            $conflictos = [];
            foreach ($items as $linea) {
                $variante = $variantes->get($linea['variante_id']);
                if (! $variante) {
                    $conflictos[] = [
                        'variante_id' => (int) $linea['variante_id'],
                        'cantidad_solicitada' => (int) $linea['cantidad'],
                        'maximo_permitido' => 0,
                        'motivo' => 'variante_no_encontrada',
                    ];
                    continue;
                }
                $existente = $itemsExistentes->get($variante->id);
                $cantidad = (int) $linea['cantidad'] + (int) ($existente?->cantidad ?? 0);
                $maximo = min(10, max(0, (int) $variante->stock));
                if ($variante->estado !== 'activo' || $variante->producto->estado !== 'activo' || $cantidad > $maximo) {
                    $conflictos[] = [
                        'variante_id' => (int) $variante->id,
                        'cantidad_solicitada' => $cantidad,
                        'maximo_permitido' => $maximo,
                        'motivo' => $variante->estado !== 'activo' || $variante->producto->estado !== 'activo'
                            ? 'no_disponible'
                            : 'cantidad_superior_al_stock_o_limite',
                    ];
                }
            }

            if ($conflictos) {
                return ['conflictos' => $conflictos];
            }

            foreach ($items as $linea) {
                $item = $itemsExistentes->get($linea['variante_id']);
                $cantidad = (int) $linea['cantidad'] + (int) ($item?->cantidad ?? 0);
                if ($item) {
                    $item->update(['cantidad' => $cantidad]);
                } else {
                    $item = $carrito->items()->create([
                        'producto_variante_id' => $linea['variante_id'],
                        'cantidad' => $cantidad,
                    ]);
                    $itemsExistentes->put($linea['variante_id'], $item);
                }
            }

            $carrito->sincronizaciones()->create(['clave' => $datos['clave'], 'payload_hash' => $hash]);
            return $carrito;
        });

        if (is_array($carrito) && isset($carrito['conflictos'])) {
            return response()->json([
                'message' => 'No se pudo sincronizar el carrito porque algunos artículos ya no están disponibles.',
                'errors' => ['items' => $carrito['conflictos']],
            ], 422);
        }

        return $this->respuesta($carrito);
    }

    private function obtenerOCrearCarrito(User $usuario): Carrito
    {
        $usuario = User::query()->lockForUpdate()->findOrFail($usuario->id);
        return $usuario->carrito()->firstOrCreate([]);
    }

    private function validarDisponible(ProductoVariante $variante): void
    {
        if ($variante->estado !== 'activo' || $variante->producto?->estado !== 'activo' || (int) $variante->stock < 1) {
            throw ValidationException::withMessages([
                'variante_id' => ['La variante no está disponible para agregar al carrito.'],
            ]);
        }
    }

    private function validarCantidad(int $cantidad, ProductoVariante $variante): void
    {
        $maximo = min(10, max(0, (int) $variante->stock));
        if ($cantidad > $maximo) {
            throw ValidationException::withMessages([
                'cantidad' => ["La cantidad máxima disponible para esta variante es {$maximo} unidades."],
            ]);
        }
    }

    private function respuesta(Carrito $carrito, int $status = 200): JsonResponse
    {
        return response()->json(['data' => CarritoPresenter::carrito($carrito)], $status);
    }
}
