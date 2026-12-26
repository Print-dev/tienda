<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EnvioSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('metodos_envio')->updateOrInsert(
            ['nombre' => 'Entrega a domicilio', 'tipo' => 'delivery'],
            [
                'costo_base' => 25.00,
                'importe_envio_gratuito' => null,
                'dias_minimos_estimados' => 3,
                'dias_maximos_estimados' => 7,
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
        DB::table('metodos_envio')->updateOrInsert(
            ['nombre' => 'Recogo', 'tipo' => 'pickup'],
            [
                'costo_base' => 0.00,
                'importe_envio_gratuito' => null,
                'dias_minimos_estimados' => null,
                'dias_maximos_estimados' => null,
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
        $metodoId = DB::table('metodos_envio')
            ->where('nombre', 'Entrega a domicilio')
            ->where('tipo', 'delivery')
            ->value('id');

        $zonas = [
            ['departamento' => 'Lima', 'provincia' => 'Lima', 'costo' => 12.00],
            ['departamento' => 'Callao', 'provincia' => 'Callao', 'costo' => 15.00],
        ];

        foreach ($zonas as $zona) {
            DB::table('zonas_envio')->updateOrInsert(
                [
                    'metodo_envio_id' => $metodoId,
                    'pais' => 'Perú',
                    'departamento' => $zona['departamento'],
                    'provincia' => $zona['provincia'],
                    'distrito' => null,
                ],
                ['costo' => $zona['costo'], 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }
}
