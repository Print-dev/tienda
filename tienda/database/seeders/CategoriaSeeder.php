<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categorias = [
            ['nombre' => 'Electrónica','slug' => 'electronica','imagen' => 'categorias/electro.webp'],
            ['nombre' => 'Ropa','slug' => 'ropa', 'imagen' => 'categorias/ropa.webp'],
            ['nombre' => 'Hogar','slug' => 'hogar', 'imagen' => 'categorias/hogar.webp'],
            ['nombre' => 'Deportes','slug' => 'deportes', 'imagen' => 'categorias/deporte.webp'],
            ['nombre' => 'Juguetes','slug' => 'juguetes', 'imagen' => 'categorias/juguete.webp'],
        ];
        foreach ($categorias as $categoria) {
            Categoria::create($categoria);
        }
    }
}
