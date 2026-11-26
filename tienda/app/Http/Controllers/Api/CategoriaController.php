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
            ->with(['children' => fn ($q) => $q->where('estado', 'activo')->orderBy('posicion')])
            ->orderBy('posicion')
            ->get();

        return CategoriaResource::collection($categories);
    }
}
