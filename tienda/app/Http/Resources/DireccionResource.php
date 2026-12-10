<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DireccionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'nombre_destinatario' => $this->nombre_destinatario,
            'telefono' => $this->telefono,
            'pais' => $this->pais,
            'departamento' => $this->departamento,
            'provincia' => $this->provincia,
            'distrito' => $this->distrito,
            'direccion' => $this->direccion,
            'referencia' => $this->referencia,
            'codigo_postal' => $this->codigo_postal,
            'is_default' => (bool) $this->is_default,
            'created_at' => $this->created_at,
        ];
    }
}
