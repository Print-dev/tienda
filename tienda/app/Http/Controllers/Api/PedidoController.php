<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrearPedidoRequest;
use App\Http\Resources\DireccionResource;
use App\Http\Resources\PedidoResource;
use App\Http\Resources\PedidoResumenResource;
use App\Models\Direccion;
use App\Models\ProductoVariante;
use App\Models\User;
use App\Support\CarritoPresenter;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PedidoController extends Controller
{
    public function checkout(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'direccion_id' => ['sometimes', 'nullable', 'integer'],
            'metodo_envio_id' => ['sometimes', 'nullable', 'integer'],
        ]);

        $usuario = $request->user();
        $carrito = $usuario->carrito()->with(array_map(
            fn (string $relacion) => 'items.variante.'.$relacion,
            CarritoPresenter::relacionesVariante(),
        ))->first();
        $resumenCarrito = $carrito
            ? CarritoPresenter::carrito($carrito)
            : CarritoPresenter::resumen(collect());

        $metodos = DB::table('metodos_envio')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn ($metodo) => [
                'id' => (int) $metodo->id,
                'nombre' => $metodo->nombre,
                'tipo' => $metodo->tipo,
                'costo_base' => (float) $metodo->costo_base,
                'importe_envio_gratuito' => $metodo->importe_envio_gratuito === null
                    ? null
                    : (float) $metodo->importe_envio_gratuito,
                'dias_minimos_estimados' => $metodo->dias_minimos_estimados,
                'dias_maximos_estimados' => $metodo->dias_maximos_estimados,
            ]);

        $envio = null;
        if (! empty($datos['metodo_envio_id'])) {
            $metodo = $metodos->firstWhere('id', (int) $datos['metodo_envio_id']);
            if (! $metodo) {
                throw ValidationException::withMessages([
                    'metodo_envio_id' => ['El método de entrega no está disponible.'],
                ]);
            }

            $direccion = null;
            if ($metodo['tipo'] === 'delivery') {
                if (empty($datos['direccion_id'])) {
                    throw ValidationException::withMessages([
                        'direccion_id' => ['Selecciona una dirección para la entrega.'],
                    ]);
                }
                $direccion = $usuario->direcciones()->findOrFail($datos['direccion_id']);
            }

            $envio = [
                'metodo_envio_id' => $metodo['id'],
                'costo' => $this->costoEnvio($metodo, $direccion, (float) $resumenCarrito['subtotal']),
            ];
        }

        return response()->json([
            'data' => [
                'carrito' => $resumenCarrito,
                'direcciones' => $usuario->direcciones()
                    ->orderByDesc('is_default')
                    ->latest()
                    ->get()
                    ->map(fn (Direccion $direccion) => (new DireccionResource($direccion))->resolve($request)),
                'metodos_envio' => $metodos,
                'envio_seleccionado' => $envio,
                'importes' => [
                    'subtotal' => (float) $resumenCarrito['subtotal'],
                    'descuento' => 0,
                    'envio' => $envio['costo'] ?? null,
                    'impuesto' => 0,
                    'total' => $envio === null ? null : round((float) $resumenCarrito['subtotal'] + $envio['costo'], 2),
                    'moneda' => 'PEN',
                ],
            ],
        ]);
    }

    public function store(CrearPedidoRequest $request): JsonResponse
    {
        $pedido = DB::transaction(function () use ($request) {
            $usuario = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $carrito = $usuario->carrito()->lockForUpdate()->first();
            $items = $carrito?->items()->orderBy('id')->lockForUpdate()->get() ?? collect();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'carrito' => ['Agrega productos disponibles antes de confirmar el pedido.'],
                ]);
            }

            $metodo = DB::table('metodos_envio')
                ->where('id', $request->integer('metodo_envio_id'))
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $metodo) {
                throw ValidationException::withMessages([
                    'metodo_envio_id' => ['El método de entrega no está disponible.'],
                ]);
            }

            $direccion = null;
            if ($metodo->tipo === 'delivery') {
                if (! $request->filled('direccion_id')) {
                    throw ValidationException::withMessages([
                        'direccion_id' => ['Selecciona una dirección para la entrega.'],
                    ]);
                }
                $direccion = $usuario->direcciones()
                    ->whereKey($request->integer('direccion_id'))
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $lineas = [];
            $subtotal = 0;
            foreach ($items as $item) {
                $variante = ProductoVariante::query()
                    ->with(['producto.productoImagenes', 'productoImagen', 'opcionValores.opcion'])
                    ->lockForUpdate()
                    ->find($item->producto_variante_id);

                if (! $variante || $variante->estado !== 'activo' || $variante->producto?->estado !== 'activo') {
                    throw ValidationException::withMessages([
                        'carrito' => ['El carrito contiene un producto o variante no disponible.'],
                    ]);
                }

                $cantidad = (int) $item->cantidad;
                $maximo = min(10, max(0, (int) $variante->stock));
                if ($cantidad < 1 || $cantidad > $maximo) {
                    throw ValidationException::withMessages([
                        'carrito' => ['La cantidad de uno de los productos supera el stock disponible.'],
                    ]);
                }

                $precio = (float) $variante->precio_vigente;
                $totalLinea = round($precio * $cantidad, 2);
                $subtotal += $totalLinea;
                $opciones = $variante->opcionValores
                    ->sortBy(fn ($valor) => $valor->opcion?->posicion ?? $valor->posicion ?? 0)
                    ->pluck('valor')
                    ->filter()
                    ->implode(' / ');
                $imagen = $variante->productoImagen->sortByDesc('is_primary')->first()
                    ?? $variante->producto->productoImagenes->sortByDesc('is_primary')->first();

                $lineas[] = [
                    'producto_variante_id' => $variante->id,
                    'vendedor_id' => $variante->producto->vendedor_id,
                    'producto_nombre' => $variante->producto->nombre,
                    'variante_label' => $opciones ?: 'Única',
                    'sku' => $variante->sku,
                    'imagen' => Media::url($imagen?->url),
                    'imagen_alt' => $imagen?->alt,
                    'precio_unitario' => $precio,
                    'cantidad' => $cantidad,
                    'descuento' => 0,
                    'total' => $totalLinea,
                    'created_at' => now(),
                ];
            }

            $comprador = $request->input('comprador');
            $facturacion = $request->input('facturacion');
            $nombreComprador = trim($comprador['nombres'].' '.$comprador['apellidos']);
            $nombreEntrega = $direccion?->nombre_destinatario ?? $nombreComprador;
            $telefonoEntrega = $direccion?->telefono ?? $comprador['telefono'];
            $subtotal = round($subtotal, 2);
            $costoEnvio = $this->costoEnvio($metodo, $direccion, $subtotal);
            $numeroOrden = 'PED-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));

            $pedido = $usuario->pedidos()->create([
                'numero_orden' => $numeroOrden,
                'estado' => 'pending',
                'pago_estado' => 'pending',
                'subtotal' => $subtotal,
                'descuento_total' => 0,
                'pago_envio_total' => $costoEnvio,
                'impuesto_total' => 0,
                'gran_total' => round($subtotal + $costoEnvio, 2),
                'moneda' => 'PEN',
                'metodo_envio_id' => $metodo->id,
                'metodo_envio_nombre' => $metodo->nombre,
                'metodo_envio_tipo' => $metodo->tipo,
                'comprador_nombre' => $nombreComprador,
                'comprador_email' => $comprador['email'],
                'comprador_telefono' => $comprador['telefono'],
                'envio_nombre' => $nombreEntrega,
                'envio_telefono' => $telefonoEntrega,
                'envio_departamento' => $direccion?->departamento,
                'envio_provincia' => $direccion?->provincia,
                'envio_distrito' => $direccion?->distrito,
                'envio_direcciones' => $direccion?->direccion,
                'envio_referencia' => $direccion?->referencia,
                'tipo_factura' => $facturacion['tipo'],
                'documento_facturacion' => $facturacion['documento'],
                'nombre_facturacion' => $facturacion['nombre'],
                'direccion_facturacion' => $facturacion['direccion'] ?? null,
                'placed_at' => now(),
            ]);

            $pedido->items()->createMany($lineas);
            $carrito->items()->delete();

            return $pedido;
        });

        return (new PedidoResource($pedido->load('items')))
            ->response()
            ->setStatusCode(201);
    }

    public function index(Request $request): JsonResponse
    {
        $pedidos = $request->user()->pedidos()
            ->withCount('items')
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => PedidoResumenResource::collection($pedidos->items()),
            'meta' => [
                'current_page' => $pedidos->currentPage(),
                'last_page' => $pedidos->lastPage(),
                'per_page' => $pedidos->perPage(),
                'total' => $pedidos->total(),
            ],
        ]);
    }

    public function show(Request $request, string $numeroOrden): PedidoResource
    {
        $pedido = $request->user()->pedidos()
            ->with('items')
            ->where('numero_orden', $numeroOrden)
            ->firstOrFail();

        return new PedidoResource($pedido);
    }

    private function costoEnvio(object|array $metodo, ?Direccion $direccion, float $subtotal): float
    {
        $metodo = (array) $metodo;
        $costo = (float) $metodo['costo_base'];

        if ($metodo['tipo'] === 'delivery' && $direccion) {
            $zonas = DB::table('zonas_envio')
                ->where('metodo_envio_id', $metodo['id'])
                ->where('pais', $direccion->pais)
                ->where('departamento', $direccion->departamento)
                ->where(fn ($query) => $query->whereNull('provincia')->orWhere('provincia', $direccion->provincia))
                ->where(fn ($query) => $query->whereNull('distrito')->orWhere('distrito', $direccion->distrito))
                ->get();

            $zona = $zonas->sortByDesc(fn ($zona) => (int) ($zona->provincia !== null) + (int) ($zona->distrito !== null))->first();
            if ($zona) {
                $costo = (float) $zona->costo;
            }
        }

        $umbralGratis = $metodo['importe_envio_gratuito'];
        if ($umbralGratis !== null && $subtotal >= (float) $umbralGratis) {
            return 0;
        }

        return round($costo, 2);
    }
}
