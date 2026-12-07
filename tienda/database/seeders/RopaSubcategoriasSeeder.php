<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class RopaSubcategoriasSeeder extends Seeder
{
    public function run(): void
    {
        // Buscar o crear la categoría padre
        $ropa = Categoria::firstOrCreate(
            ['slug' => 'ropa'],
            [
                'nombre' => 'Ropa',
                'parent_id' => null,
            ]
        );

        // Categorías hijas
        $subcategorias = [
            [
                'nombre' => 'Polos',
                'slug' => 'polos',
                'imagen' => 'categorias/subpolos.webp'
            ],
            [
                'nombre' => 'Pantalones',
                'slug' => 'pantalones',
            ],
            [
                'nombre' => 'Zapatillas',
                'slug' => 'zapatillas',
            ],
            [
                'nombre' => 'Casacas',
                'slug' => 'casacas',
            ],
            [
                'nombre' => 'Blusas',
                'slug' => 'blusas',
            ],
            [
                'nombre' => 'Camisas',
                'slug' => 'camisas',
            ],
            [
                'nombre' => 'Shorts',
                'slug' => 'shorts',
            ],
            [
                'nombre' => 'Faldas',
                'slug' => 'faldas',
            ],
            [
                'nombre' => 'Vestidos',
                'slug' => 'vestidos',
            ],
        ];

        foreach ($subcategorias as $subcategoria) {

            Categoria::firstOrCreate(
                [
                    'slug' => $subcategoria['slug'],
                ],
                [
                    'nombre' => $subcategoria['nombre'],
                    'parent_id' => $ropa->id,
                ]
            );
        }
    }
}