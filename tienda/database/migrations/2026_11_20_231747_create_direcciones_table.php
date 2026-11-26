<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('direcciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendedor_id')->constrained('vendedores')->onDelete('cascade');
            $table->string('label',50)->nullable();
            $table->string('nombre_destinatario', 150);
            $table->string('telefono', 30);
            $table->string('pais', 80);
            $table->string('departamento', 80);
            $table->string('provincia', 80);
            $table->string('distrito', 80);
            $table->string('direccion');
            $table->string('referencia')->nullable();
            $table->string('codigo_postal', 15)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('direcciones');
    }
};
