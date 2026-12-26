<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetodoEnvio extends Model
{
    protected $table = 'metodos_envio';

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'metodo_envio_id');
    }
}
