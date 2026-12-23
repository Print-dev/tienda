<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoItem extends Model
{
    protected $table = 'pedido_items';

    public $timestamps = false;

    protected $fillable = [
        'pedido_id',
        'producto_variante_id',
        'vendedor_id',
        'producto_nombre',
        'variante_label',
        'sku',
        'imagen',
        'imagen_alt',
        'precio_unitario',
        'cantidad',
        'descuento',
        'total',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'precio_unitario' => 'decimal:2',
            'descuento' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
