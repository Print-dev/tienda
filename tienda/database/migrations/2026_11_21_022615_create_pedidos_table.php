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
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('numero_orden', 30)->unique();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email_invitado', 190)->nullable();
            $table->enum('estado', ['pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'])->default('pending');
            $table->enum('pago_estado', ['pending', 'paid', 'failed', 'refunded', 'partially_refunded'])->default('pending');

            $table->decimal('subtotal', 12, 2);
            $table->decimal('descuento_total', 12, 2)->default(0);
            $table->decimal('pago_envio_total', 12, 2)->default(0);
            $table->decimal('impuesto_total', 12, 2)->default(0);
            $table->decimal('gran_total', 12, 2);
            $table->char('moneda', 3)->default('PEN');

            $table->foreignId('cupon_id')->nullable()->constrained('cupones')->nullOnDelete();
            $table->string('codigo_cupon', 40)->nullable();
            $table->foreignId('metodo_envio_id')->nullable()->constrained('metodos_envio')->nullOnDelete();

            // Snapshot de la dirección de envío
            $table->string('envio_nombre', 150);
            $table->string('envio_telefono', 30);
            $table->string('envio_departamento', 80);
            $table->string('envio_provincia', 80);
            $table->string('envio_distrito', 80);
            $table->string('envio_direcciones');
            $table->string('envio_referencia')->nullable();

            // Comprobante
            $table->enum('tipo_factura', ['boleta', 'factura'])->default('boleta');
            $table->string('documento_facturacion', 20)->nullable();
            $table->string('nombre_facturacion', 190)->nullable();

            $table->text('comentario')->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
