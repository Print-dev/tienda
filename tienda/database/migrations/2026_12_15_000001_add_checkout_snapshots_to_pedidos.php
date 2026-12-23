<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('metodo_envio_nombre', 100)->nullable();
            $table->string('metodo_envio_tipo', 20)->nullable();
            $table->string('comprador_nombre', 190)->nullable();
            $table->string('comprador_email', 190)->nullable();
            $table->string('comprador_telefono', 30)->nullable();
            $table->string('direccion_facturacion')->nullable();
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('envio_nombre', 150)->nullable()->change();
            $table->string('envio_telefono', 30)->nullable()->change();
            $table->string('envio_departamento', 80)->nullable()->change();
            $table->string('envio_provincia', 80)->nullable()->change();
            $table->string('envio_distrito', 80)->nullable()->change();
            $table->string('envio_direcciones')->nullable()->change();
        });

        Schema::table('pedido_items', function (Blueprint $table) {
            $table->string('imagen_alt')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pedido_items', function (Blueprint $table) {
            $table->dropColumn('imagen_alt');
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn([
                'metodo_envio_nombre',
                'metodo_envio_tipo',
                'comprador_nombre',
                'comprador_email',
                'comprador_telefono',
                'direccion_facturacion',
            ]);
        });
    }
};
