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
        Schema::create('envios', function (Blueprint $table) {
            $table->id();
             $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->string('transportador', 80)->nullable();
            $table->string('numero_rastreo', 100)->nullable();
            $table->enum('estado', ['pending', 'in_transit', 'delivered', 'failed', 'returned'])->default('pending');
            $table->timestamp('fecha_envio')->nullable();
            $table->timestamp('entregado_el')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('envios');
    }
};
