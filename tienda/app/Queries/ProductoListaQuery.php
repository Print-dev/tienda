<?php

namespace App\Queries;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;

class ProductoListaQuery
{
    /**
     * Consulta base para tarjetas de producto (listados, home, relacionados).
     * Trae precio mínimo/máximo y stock total ya calculados para evitar N+1.
     */
    //Builder es el tipo de objeto que representa una consulta que se está armando y aún no se ejecutó. Lo importamos porque el método declara que devuelve uno.
    public static function base(): Builder
    //indica que devuelve una consulta pendiente. Por eso, quien lo llama puede seguir añadiendo condiciones
    {
        $active = fn ($q) => $q->where('estado', 'activo');
    
        return Producto::query()
            ->activo()
            ->with([
                'marca:id,nombre,slug',
                'categoria:id,nombre,slug',
                'defaultVariant',
                'productoImagenes',
                'variantes' => fn ($q) => $q->where('estado', 'activo')
                    ->orderByDesc('is_default')
                    ->orderBy('id')
                    ->with([
                        'opcionValores.opcion',
                        'productoImagen' => fn ($imagenes) => $imagenes
                            ->orderByDesc('is_primary')
                            ->orderBy('orden'),
                    ]),
                //'images' => fn ($q) => $q->where('is_primary', true),
            ])
            ->withCount(['variantes as variantes_count' => $active])
            ->withMin(['variantes as precio_min' => $active], 'precio_vigente')
            ->withMax(['variantes as precio_max' => $active], 'precio_vigente')
            ->withSum(['variantes as stock_total' => $active], 'stock');
    }
}
