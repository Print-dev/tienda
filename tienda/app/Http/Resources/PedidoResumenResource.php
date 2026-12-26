<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoResumenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'numero_orden' => $this->numero_orden,
            'created_at' => $this->created_at,
            'estado' => $this->estado,
            'pago_estado' => $this->pago_estado,
            'moneda' => $this->moneda,
            'total' => (float) $this->gran_total,
            'cantidad_items' => (int) $this->items_count,
            'metodo_envio' => $this->metodoEnvio?->nombre,
        ];
    }
}
