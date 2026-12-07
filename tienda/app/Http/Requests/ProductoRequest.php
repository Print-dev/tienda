<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:categorias,slug'],
            'subcategory' => ['nullable', 'string', 'exists:categorias,slug'],
            'brand' => ['nullable', 'array'],
            'brand.*' => ['string', 'exists:marcas,slug'],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0', Rule::when($this->filled('price_min'), ['gte:price_min'])],
            'attr' => ['nullable', 'array'],
            'attr.*' => ['array'],
            'attr.*.*' => ['string', 'max:190'],
            'sort' => ['nullable', Rule::in(['relevance', 'price_asc', 'price_desc', 'newest'])],
            'per_page' => ['nullable', 'integer', 'between:1,48'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
