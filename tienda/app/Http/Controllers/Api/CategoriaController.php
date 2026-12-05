<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index()
    {
        $categories = Categoria::active()->roots()
        // SOLAMENTE CON WITH PONEMOS EL NOMBRE DE LAS RELACIONES ELOQUET DEL MODELO Y NO DE LAS CLAVES JSON DEL RESOURCE
            ->with([
                'parent',
                // cargamos childre para ver las subcategorias hijas
                'children' => fn ($q) => $q->where('estado', 'activo')->orderBy('posicion'),
                'children.parent',
                'children.children' => fn ($q) => $q->where('estado', 'activo')->orderBy('posicion'),
                'children.children.parent.parent',
            ])
            ->orderBy('posicion')
            ->get();

        return CategoriaResource::collection($categories);
    }
}
