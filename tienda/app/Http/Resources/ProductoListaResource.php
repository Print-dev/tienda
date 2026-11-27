<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Tarjeta de producto para listados. Requiere ProductListQuery::base(). */
class ProductoListaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $default = $this->defaultVariant;
        $imagen = $this->productoImagenes->first();

        return [
            'id'                 => $this->id,
            'nombre'               => $this->nombre,
            'slug'               => $this->slug,
            'descripcion_corta'  => $this->descripcion_corta,
            'marca'              => $this->whenLoaded('marca', fn () => $this->marca ? [
                'nombre' => $this->marca->nombre,
                'slug' => $this->marca->slug,
            ] : null),
            'categoria' => $this->whenLoaded('categoria', fn () => $this->categoria ? [
                'nombre' => $this->categoria->nombre,
                'slug' => $this->categoria->slug,
            ] : null),
            'imagen'              => Media::url($imagen?->url),
            'alt' => $imagen?->alt,
            'precio_vigente' => (float) ($default?->precio_vigente ?? $this->precio_min ?? 0),
            'precio_anterior' => $default?->precio_anterior === null
                ? null
                : (float) $default->precio_anterior,
            'calificacion'       => (float) $this->calificacion,
            'valoracion'         => (int) $this->valoracion,
            'imagePosition' => 'center 50%',
            'colores' => $this->whenLoaded('variantes', function () {
                return $this->variantes
                    ->flatMap(function ($variante) {
                        $opcionColor = $variante->opcionValores->first(
                            fn ($opcionValor) => $opcionValor->opcion?->slug === 'color'
                        );

                        if (! $opcionColor) {
                            return [];
                        }

                        $imagen = $variante->productoImagen->first();

                        return [[
                            'nombre' => $opcionColor->valor,
                            'color_hex' => $opcionColor->color_hex,
                            'sku' => $variante->sku,
                            'imagen' => Media::url($imagen?->url),
                            'alt' => $imagen?->alt,
                        ]];
                    })
                    ->groupBy('nombre')
                    ->map(fn ($variantesColor) => $variantesColor->first(
                        fn ($color) => $color['imagen'] !== null
                    ) ?? $variantesColor->first())
                    ->values();
            }),
            //ME QUEDE ACAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA FALTA CAMBIAR TODOS LOS CAMPOS DE ACUERDO A LOS QUE TENGO REALMENTE APARTIR DESDE ABAJO
            //LUEGO HACER QUE FUNCIONE EL METODO DE RELATED EN PRODUCTOCONTROLLER.
            /* 'precio_vigente'              => (float) ($default?->precio ?? $this->precio_min),
            'compare_at_price'   => $default?->compare_at_price ? (float) $default->compare_at_price : null,
            'discount_percent'   => $default?->discount_percent,
            'price_min'          => (float) $this->price_min,
            'price_max'          => (float) $this->price_max,
            'has_variants'       => (int) $this->variants_count > 1,
            'default_variant_id' => $default?->id,
            'in_stock'           => (int) $this->stock_total > 0,
            'rating_avg'         => (float) $this->rating_avg,
            'rating_count'       => $this->rating_count,
            'is_featured'        => $this->is_featured, */
        ];
    }
}
