<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DireccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:50'],
            'nombre_destinatario' => ['required', 'string', 'max:150'],
            'telefono' => ['required', 'regex:/^9[0-9]{8}$/'],
            'departamento' => ['required', 'string', 'max:80'],
            'provincia' => ['required', 'string', 'max:80'],
            'distrito' => ['required', 'string', 'max:80'],
            'direccion' => ['required', 'string', 'max:255'],
            'referencia' => ['nullable', 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
