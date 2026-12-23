<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $fillable = [
        'numero_orden',
        'usuario_id',
        'estado',
        'pago_estado',
        'subtotal',
        'descuento_total',
        'pago_envio_total',
        'impuesto_total',
        'gran_total',
        'moneda',
        'metodo_envio_id',
        'metodo_envio_nombre',
        'metodo_envio_tipo',
        'comprador_nombre',
        'comprador_email',
        'comprador_telefono',
        'envio_nombre',
        'envio_telefono',
        'envio_departamento',
        'envio_provincia',
        'envio_distrito',
        'envio_direcciones',
        'envio_referencia',
        'tipo_factura',
        'documento_facturacion',
        'nombre_facturacion',
        'direccion_facturacion',
        'placed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'descuento_total' => 'decimal:2',
            'pago_envio_total' => 'decimal:2',
            'impuesto_total' => 'decimal:2',
            'gran_total' => 'decimal:2',
            'placed_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class, 'pedido_id');
    }
}
