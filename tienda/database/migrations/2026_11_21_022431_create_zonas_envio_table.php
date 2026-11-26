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
        Schema::create('zonas_envio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metodo_envio_id')->constrained('metodos_envio')->cascadeOnDelete();
            $table->string('pais', 80);
            $table->string('departamento', 80);
            $table->string('provincia', 80)->nullable();
            $table->string('distrito', 80)->nullable();
            $table->decimal('costo', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zonas_envio');
    }
};
