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
        Schema::create('metodos_envio', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->enum('tipo', ['delivery', 'pickup'])->default('delivery');
            $table->decimal('costo_base', 10, 2)->default(0);
            $table->decimal('importe_envio_gratuito', 12, 2)->nullable();
            $table->unsignedTinyInteger('dias_minimos_estimados')->nullable();
            $table->unsignedTinyInteger('dias_maximos_estimados')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metodos_envio');
    }
};
