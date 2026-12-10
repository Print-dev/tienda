<?php

namespace App\Support;

use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\ProductoVariante;
use Illuminate\Support\Collection;

class CarritoPresenter
{
    public static function lineaNoEncontrada(int $varianteId, int $cantidad): array
    {
        return [
            'id' => null,
            'variante_id' => $varianteId,
            'cantidad' => $cantidad,
            'producto' => ['id' => null, 'nombre' => 'Producto no disponible', 'slug' => null, 'marca' => null, 'imagen' => null, 'alt' => null],
            'variante' => ['sku' => null, 'etiqueta' => 'Variante no disponible', 'opciones' => []],
            'precio_vigente' => 0,
            'precio_anterior' => null,
            'subtotal_anterior' => null,
            'subtotal' => 0,
            'disponible' => false,
            'variante_activa' => false,
            'stock' => 0,
            'max_cantidad' => 0,
        ];
    }

    public static function relacionesVariante(): array
    {
        return [
            'producto.marca',
            'producto.productoImagenes',
            'productoImagen',
            'opcionValores.opcion',
        ];
    }

    public static function carrito(Carrito $carrito): array
    {
        $carrito->loadMissing(array_merge(
            ['items'],
            array_map(fn (string $relacion) => 'items.variante.'.$relacion, self::relacionesVariante()),
        ));
        $items = $carrito->items->map(fn (CarritoItem $item) => self::linea(
            $item->variante,
            (int) $item->cantidad,
            (int) $item->id,
        ));

        return self::resumen($items);
    }

    public static function linea(ProductoVariante $variante, int $cantidad, ?int $itemId = null): array
    {
        $producto = $variante->producto;
        $opciones = $variante->opcionValores
            ->sortBy(fn ($valor) => $valor->opcion?->posicion ?? $valor->posicion ?? 0)
            ->map(fn ($valor) => [
                'nombre' => $valor->opcion?->nombre,
                'valor' => $valor->valor,
            ])->values();
        $imagen = $variante->productoImagen->sortByDesc('is_primary')->first()
            ?? $producto->productoImagenes->sortByDesc('is_primary')->first();
        $precio = (float) $variante->precio_vigente;
        $anterior = $variante->precio_anterior !== null ? (float) $variante->precio_anterior : null;
        $maximo = max(0, min(10, (int) $variante->stock));
        $varianteActiva = $producto->estado === 'activo' && $variante->estado === 'activo';
        $disponible = $varianteActiva && $maximo > 0 && $cantidad <= $maximo;

        return [
            'id' => $itemId,
            'variante_id' => (int) $variante->id,
            'cantidad' => $cantidad,
            'producto' => [
                'id' => (int) $producto->id,
                'nombre' => $producto->nombre,
                'slug' => $producto->slug,
                'marca' => $producto->marca?->nombre,
                'imagen' => Media::url($imagen?->url),
                'alt' => $imagen?->alt,
            ],
            'variante' => [
                'sku' => $variante->sku,
                'etiqueta' => $opciones->pluck('valor')->filter()->implode(' / ') ?: 'Única',
                'opciones' => $opciones,
            ],
            'precio_vigente' => $precio,
            'precio_anterior' => $anterior,
            'subtotal_anterior' => $anterior !== null ? $anterior * $cantidad : null,
            'subtotal' => $disponible ? $precio * $cantidad : 0,
            'disponible' => $disponible,
            'variante_activa' => $varianteActiva,
            'stock' => (int) $variante->stock,
            'max_cantidad' => $maximo,
        ];
    }

    public static function resumen(Collection $items): array
    {
        $disponibles = $items->filter(fn (array $item) => $item['disponible']);
        $subtotal = (float) $disponibles->sum('subtotal');
        $descuento = (float) $disponibles->sum(function (array $item) {
            $anterior = $item['precio_anterior'];
            return $anterior !== null && $anterior > $item['precio_vigente']
                ? ($anterior - $item['precio_vigente']) * $item['cantidad']
                : 0;
        });

        return [
            'items' => $items->values(),
            'cantidad_items' => (int) $items->sum('cantidad'),
            'subtotal' => $subtotal,
            'descuento' => $descuento,
            'subtotal_anterior' => $subtotal + $descuento,
            'total' => $subtotal,
        ];
    }
}
