<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductoFavoritoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'producto' => (new ProductoResource($this->resource))->resolve($request),
            'disponible' => $this->variantes->contains(fn ($variante) => (int) $variante->stock > 0),
        ];
    }
}
