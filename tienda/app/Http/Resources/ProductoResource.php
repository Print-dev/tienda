<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Producto público para las tarjetas de catálogo. */
class ProductoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $defaultVariant = $this->relationLoaded('defaultVariant') ? $this->defaultVariant : null;
        $primaryImage = $this->relationLoaded('productoImagenes')
            ? $this->productoImagenes->sortByDesc('is_primary')->first()
            : null;

        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'descripcion_corta' => $this->descripcion_corta,
            'marca' => $this->whenLoaded('marca', fn () => $this->marca ? [
                'nombre' => $this->marca->nombre,
                'slug' => $this->marca->slug,
            ] : null),
            'categoria' => $this->whenLoaded('categoria', fn () => $this->categoria ? [
                'nombre' => $this->categoria->nombre,
                'slug' => $this->categoria->slug,
            ] : null),
            'subcategoria' => $this->whenLoaded('categoria', fn () => $this->categoria
                && $this->categoria->relationLoaded('parent')
                && $this->categoria->parent ? [
                    'nombre' => $this->categoria->parent->nombre,
                    'slug' => $this->categoria->parent->slug,
                ] : null),
            'imagen' => Media::url($primaryImage?->url),
            'alt' => $primaryImage?->alt,
            'precio_vigente' => $defaultVariant?->precio_vigente !== null
                ? (float) $defaultVariant->precio_vigente
                : ($this->precio_min !== null ? (float) $this->precio_min : null),
            'precio_anterior' => $defaultVariant?->precio_anterior !== null
                ? (float) $defaultVariant->precio_anterior
                : null,
            'calificacion' => (float) $this->calificacion,
            'valoracion' => (int) $this->valoracion,
            'imagePosition' => 'center 50%',
            'colores' => $this->whenLoaded('variantes', fn () => $this->buildColors()),
            'opciones' => $this->whenLoaded('variantes', fn () => $this->buildOptions()),
        ];
    }

    private function buildColors(): array
    {
        return $this->variantes
            ->map(function ($variant) {
                $color = $variant->opcionValores->first(
                    fn ($value) => $value->opcion?->slug === 'color'
                );

                if (! $color) {
                    return null;
                }

                $image = $variant->productoImagen->sortByDesc('is_primary')->first();

                return [
                    'nombre' => $color->valor,
                    'color_hex' => $color->color_hex,
                    'sku' => $variant->sku,
                    'imagen' => Media::url($image?->url),
                    'alt' => $image?->alt,
                ];
            })
            ->filter()
            ->groupBy('nombre')
            ->map(fn ($colors) => $colors->first(fn ($color) => $color['imagen'] !== null) ?? $colors->first())
            ->values()
            ->all();
    }

    private function buildOptions(): array
    {
        return $this->variantes
            ->flatMap(fn ($variant) => $variant->opcionValores)
            ->unique('id')
            ->sortBy('posicion')
            ->groupBy(fn ($value) => $value->opcion->nombre)
            ->map(fn ($values, $name) => [
                'nombre' => $name,
                'tipo' => $values->first()->opcion->tipo_display,
                'valores' => $values->map(fn ($value) => [
                    'id' => $value->id,
                    'valor' => $value->valor,
                    'color_hex' => $value->color_hex,
                ])->values(),
            ])
            ->values()
            ->all();
    }
}
