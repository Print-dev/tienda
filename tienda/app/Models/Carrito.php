<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrito extends Model
{
    protected $table = 'carritos';

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CarritoItem::class, 'carrito_id');
    }

    public function sincronizaciones(): HasMany
    {
        return $this->hasMany(CarritoSincronizacion::class, 'carrito_id');
    }
}
