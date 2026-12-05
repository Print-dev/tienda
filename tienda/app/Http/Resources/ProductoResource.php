<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'descripcion' => $this->descripcion,
            'estado' => $this->estado,
            // marca viene de la relacion con la tabla marcas, y se carga condicionalmente usando whenLoaded para evitar consultas innecesarias si la relación no está cargada.
            'marca'              => $this->whenLoaded('marca', fn () => $this->marca ? [
                'nombre' => $this->marca->nombre,
                'slug' => $this->marca->slug,
            ] : null),
            'categoria' => $this->whenLoaded('categoria', fn () => $this->categoria ? [
                'nombre' => $this->categoria->nombre,
                'slug' => $this->categoria->slug,
            ]: null),
            'subcategoria' => $this->whenLoaded('categoria', fn () => $this->categoria && $this->categoria->categoriaPadre ? [
                'nombre' => $this->categoria->categoriaPadre->nombre,
                'slug' => $this->categoria->categoriaPadre->slug,
            ]: null),
            /* 'categoria' => $this->whenLoaded('categoria', fn () => $this->categoria ? [
                'nombre' => $this->categoria->nombre,
                'slug' => $this->categoria->slug,
            ]: null),
            'precio' => $this->precio,
            'precioAnterior' =>  */


            /* id: 'polo-esencial',
      name: 'Polo esencial de algodón',
      brand: 'Noma Studio',
      slug: 'polo-esencial-algodon',
      category: 'polos',
      subcategory: 'Básicos',
      createdAt: '2026-11-12',
      price: 39,
      previousPrice: 49, */
        ];
    }
}
