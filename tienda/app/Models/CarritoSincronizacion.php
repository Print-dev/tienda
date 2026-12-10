<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarritoSincronizacion extends Model
{
    protected $table = 'carrito_sincronizaciones';

    protected $fillable = ['clave', 'payload_hash'];

    public function carrito(): BelongsTo
    {
        return $this->belongsTo(Carrito::class, 'carrito_id');
    }
}
