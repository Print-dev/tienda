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
        Schema::create('resena', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pedido_item_id')->nullable()->constrained('pedidos')->nullOnDelete(); // compra verificada
            $table->unsignedTinyInteger('clasificacion'); // 1 a 5
            $table->string('titulo', 150)->nullable();
            $table->text('comentario')->nullable();
            $table->boolean('is_approved')->default(false);
            $table->timestamps();
            $table->unique(['producto_id', 'usuario_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
