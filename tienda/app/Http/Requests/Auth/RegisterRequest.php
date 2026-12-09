<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $documentLength = $this->input('tipodocumento') === 'RUC' ? 11 : 8;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'numerocel' => ['required', 'digits:9', 'regex:/^9/'],
            'tipodocumento' => ['required', Rule::in(['DNI', 'RUC'])],
            'numdocumento' => ['required', 'string', "digits:{$documentLength}"],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'acceptTerms' => ['accepted'],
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
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe una cuenta con este correo.',
            'numerocel.required' => 'Ingresa tu celular.',
            'numerocel.digits' => 'El celular debe tener 9 dígitos.',
            'numerocel.regex' => 'El celular debe comenzar con 9.',
            'tipodocumento.required' => 'Selecciona tu tipo de documento.',
            'numdocumento.required' => 'Ingresa tu número de documento.',
            'numdocumento.digits' => 'El número de documento no tiene la longitud correcta.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'acceptTerms.accepted' => 'Debes aceptar los términos y condiciones.',
        ];
    }
}
