<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('carritos')
            ->select('usuario_id')
            ->whereNotNull('usuario_id')
            ->groupBy('usuario_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicates) {
            throw new RuntimeException('No se puede agregar unicidad a carritos.usuario_id: existen usuarios con más de un carrito.');
        }

        Schema::table('carritos', function (Blueprint $table) {
            $table->unique('usuario_id', 'carritos_usuario_id_unique');
        });

        Schema::create('carrito_sincronizaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carrito_id')->constrained('carritos')->cascadeOnDelete();
            $table->uuid('clave');
            $table->char('payload_hash', 64);
            $table->timestamps();
            $table->unique(['carrito_id', 'clave'], 'carrito_sync_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrito_sincronizaciones');
        Schema::table('carritos', function (Blueprint $table) {
            $table->dropUnique('carritos_usuario_id_unique');
        });
    }
};
