<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrearPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $esBoleta = $this->input('facturacion.tipo') === 'boleta';
        $esFactura = $this->input('facturacion.tipo') === 'factura';

        return [
            'direccion_id' => ['nullable', 'integer'],
            'metodo_envio_id' => ['required', 'integer', 'exists:metodos_envio,id'],
            'comprador' => ['required', 'array'],
            'comprador.nombres' => ['required', 'string', 'max:100'],
            'comprador.apellidos' => ['required', 'string', 'max:100'],
            'comprador.email' => ['required', 'email', 'max:190'],
            'comprador.telefono' => ['required', 'regex:/^9[0-9]{8}$/'],
            'facturacion' => ['required', 'array'],
            'facturacion.tipo' => ['required', Rule::in(['boleta', 'factura'])],
            'facturacion.documento' => [
                'required',
                'digits:'.($esBoleta ? '8' : '11'),
            ],
            'facturacion.nombre' => ['required', 'string', 'max:190'],
            'facturacion.direccion' => [$esFactura ? 'required' : 'nullable', 'string', 'max:255'],
        ];
    }
}
