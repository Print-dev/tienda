<?php

namespace Database\Seeders;

use App\Models\ProductoImagen;
use App\Models\ProductoVariante;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductoImagenSeeder extends Seeder
{
    /**
     * Crea una imagen placeholder para cada variante de productos de ropa.
     */
    public function run(): void
    {
        $variantes = ProductoVariante::query()
            ->whereHas('producto', fn ($query) => $query->where('categoria_id', 2))
            ->with('producto:id,nombre,slug')
            ->orderBy('id')
            ->get();

        Model::unguarded(function () use ($variantes): void {
            foreach ($variantes as $variante) {
                $producto = $variante->producto;
                $esPredeterminada = (bool) $variante->is_default;
                $nombreImagen = Str::slug($producto->slug.'-'.$variante->sku).'.webp';

                ProductoImagen::query()->firstOrCreate(
                    ['producto_variante_id' => $variante->id],
                    [
                        'producto_id' => $variante->producto_id,
                        'url' => "productos/ropa/{$producto->slug}/{$nombreImagen}",
                        'alt' => "{$producto->nombre} - {$variante->sku}",
                        'orden' => $esPredeterminada ? 0 : 1,
                        'is_primary' => $esPredeterminada,
                    ]
                );
            }
        });
    }
}
