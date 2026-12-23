<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'variante_id' => $this->producto_variante_id,
            'nombre' => $this->producto_nombre,
            'etiqueta_variante' => $this->variante_label,
            'sku' => $this->sku,
            'imagen' => $this->imagen,
            'imagen_alt' => $this->imagen_alt,
            'precio_unitario' => (float) $this->precio_unitario,
            'cantidad' => (int) $this->cantidad,
            'descuento' => (float) $this->descuento,
            'subtotal' => (float) $this->total,
        ];
    }
}
