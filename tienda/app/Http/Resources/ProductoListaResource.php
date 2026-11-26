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
        $image = $this->images->first();

        return [
            'id'                 => $this->id,
            'name'               => $this->name,
            'slug'               => $this->slug,
            'short_description'  => $this->short_description,
            'brand'              => $this->whenLoaded('brand', fn () => $this->brand ? [
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
            ] : null),
            'image'              => Media::url($image?->path),
            'price'              => (float) ($default?->price ?? $this->price_min),
            'compare_at_price'   => $default?->compare_at_price ? (float) $default->compare_at_price : null,
            'discount_percent'   => $default?->discount_percent,
            'price_min'          => (float) $this->price_min,
            'price_max'          => (float) $this->price_max,
            'has_variants'       => (int) $this->variants_count > 1,
            'default_variant_id' => $default?->id,
            'in_stock'           => (int) $this->stock_total > 0,
            'rating_avg'         => (float) $this->rating_avg,
            'rating_count'       => $this->rating_count,
            'is_featured'        => $this->is_featured,
        ];
    }
}
