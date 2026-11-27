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
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendedor_id')->constrained('vendedores')->onDelete('cascade');
            $table->foreignId('categoria_id')->constrained('categorias')->onDelete('cascade');
            $table->foreignId('marca_id')->constrained('marcas')->onDelete('cascade');
            $table->string('nombre');
            $table->string('slug')->unique();

            $table->string('descripcion_corta', 500)->nullable();
            $table->text('descripcion');
            $table->string('estado')->default('activo');

            $table->boolean('es_destacado')->default(false);
            $table->unsignedSmallInteger('meses_garantia')->nullable();
            $table->decimal('calificacion', 3, 2)->default(0);
            $table->unsignedInteger('valoracion')->default(0);
            $table->string('meta_titulo', 190)->nullable();
            $table->string('meta_descripcion',200)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
