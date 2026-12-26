<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'numero_orden' => $this->numero_orden,
            'created_at' => $this->created_at,
            'estado' => $this->estado,
            'pago_estado' => $this->pago_estado,
            'moneda' => $this->moneda,
            'comprador' => [
                'nombre' => $this->usuario?->name,
                'email' => $this->usuario?->email,
                'telefono' => $this->usuario?->numerocel,
            ],
            'facturacion' => [
                'tipo' => $this->tipo_factura,
                'documento' => $this->documento_facturacion,
                'nombre' => $this->nombre_facturacion,
                'direccion' => $this->direccion_facturacion,
            ],
            'entrega' => [
                'metodo' => [
                    'id' => $this->metodo_envio_id,
                    'nombre' => $this->metodoEnvio?->nombre,
                    'tipo' => $this->metodoEnvio?->tipo,
                ],
                'direccion' => $this->envio_direcciones === null ? null : [
                    'nombre_destinatario' => $this->envio_nombre,
                    'telefono' => $this->envio_telefono,
                    'departamento' => $this->envio_departamento,
                    'provincia' => $this->envio_provincia,
                    'distrito' => $this->envio_distrito,
                    'direccion' => $this->envio_direcciones,
                    'referencia' => $this->envio_referencia,
                ],
            ],
            'importes' => [
                'subtotal' => (float) $this->subtotal,
                'descuento' => (float) $this->descuento_total,
                'envio' => (float) $this->pago_envio_total,
                'impuesto' => (float) $this->impuesto_total,
                'total' => (float) $this->gran_total,
            ],
            'items' => PedidoItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
