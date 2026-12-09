<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('sanctum') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $documentLength = $this->input('tipodocumento') === 'RUC' ? 11 : 8;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user('sanctum')->id),
            ],
            'numerocel' => ['nullable', 'digits:9', 'regex:/^9/'],
            'tipodocumento' => ['nullable', Rule::in(['DNI', 'RUC']), 'required_with:numdocumento'],
            'numdocumento' => [
                'nullable',
                'string',
                Rule::when($this->filled('numdocumento'), ["digits:{$documentLength}"]),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa tu nombre completo.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ese correo ya está asociado a otra cuenta.',
            'numerocel.digits' => 'El celular debe tener 9 dígitos.',
            'numerocel.regex' => 'El celular debe comenzar con 9.',
            'tipodocumento.required_with' => 'Selecciona el tipo de documento.',
            'numdocumento.digits' => 'El número de documento no tiene la longitud correcta.',
        ];
    }
}
