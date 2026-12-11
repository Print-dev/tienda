<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrito;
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
        [$carrito, $ajustes] = DB::transaction(function () use ($request) {
            $carrito = $this->obtenerOCrearCarrito($request->user());
            $ajustes = $this->ajustarPorStock($carrito);

            return [$carrito, $ajustes];
        });

        return response()->json([
            'data' => CarritoPresenter::carrito($carrito),
            'ajustes' => $ajustes,
        ]);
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
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variante_id' => ['required', 'integer', 'distinct'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        [$carrito, $excedidos] = DB::transaction(function () use ($request, $datos) {
            $carrito = $this->obtenerOCrearCarrito($request->user());
            $excedidos = [];

            foreach ($datos['items'] as $linea) {
                $variante = ProductoVariante::query()->with('producto')->find($linea['variante_id']);
                if (! $variante || $variante->estado !== 'activo' || $variante->producto?->estado !== 'activo') {
                    $excedidos[] = [
                        'variante_id' => (int) $linea['variante_id'],
                        'cantidad_solicitada' => (int) $linea['cantidad'],
                        'cantidad_aplicada' => 0,
                        'maximo_permitido' => 0,
                        'motivo' => 'no_disponible',
                    ];
                    continue;
                }

                $item = $carrito->items()->where('producto_variante_id', $variante->id)->first();
                $solicitada = (int) $linea['cantidad'] + (int) ($item?->cantidad ?? 0);
                $maximo = min(10, max(0, (int) $variante->stock));
                if ($maximo === 0) {
                    $excedidos[] = [
                        'variante_id' => (int) $variante->id,
                        'cantidad_solicitada' => $solicitada,
                        'cantidad_aplicada' => 0,
                        'maximo_permitido' => 0,
                        'motivo' => 'no_disponible',
                    ];
                    continue;
                }

                $cantidad = min($solicitada, $maximo);
                if ($cantidad < $solicitada) {
                    $excedidos[] = [
                        'variante_id' => (int) $variante->id,
                        'cantidad_solicitada' => $solicitada,
                        'cantidad_aplicada' => $cantidad,
                        'maximo_permitido' => $maximo,
                        'motivo' => 'limite_stock',
                    ];
                }

                if ($item) {
                    $item->update(['cantidad' => $cantidad]);
                } else {
                    $carrito->items()->create([
                        'producto_variante_id' => $variante->id,
                        'cantidad' => $cantidad,
                    ]);
                }
            }

            return [$carrito, $excedidos];
        });

        return response()->json([
            'data' => CarritoPresenter::carrito($carrito),
            'excedidos' => $excedidos,
        ]);
    }

    private function ajustarPorStock(Carrito $carrito): array
    {
        $ajustes = [];
        $items = $carrito->items()->with('variante.producto')->get();

        foreach ($items as $item) {
            $variante = $item->variante;
            $disponible = $variante
                && $variante->estado === 'activo'
                && $variante->producto?->estado === 'activo';

            if (! $disponible) {
                $ajustes[] = [
                    'variante_id' => (int) $item->producto_variante_id,
                    'cantidad_anterior' => (int) $item->cantidad,
                    'cantidad_actual' => 0,
                    'motivo' => 'no_disponible',
                ];
                $item->delete();
                continue;
            }

            $maximo = min(10, max(0, (int) $variante->stock));
            if ($maximo === 0) {
                $ajustes[] = [
                    'variante_id' => (int) $variante->id,
                    'cantidad_anterior' => (int) $item->cantidad,
                    'cantidad_actual' => 0,
                    'motivo' => 'sin_stock',
                ];
                $item->delete();
                continue;
            }

            if ((int) $item->cantidad > $maximo) {
                $ajustes[] = [
                    'variante_id' => (int) $variante->id,
                    'cantidad_anterior' => (int) $item->cantidad,
                    'cantidad_actual' => $maximo,
                    'motivo' => 'stock_reducido',
                ];
                $item->update(['cantidad' => $maximo]);
            }
        }

        return $ajustes;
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
