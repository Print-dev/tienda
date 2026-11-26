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
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->string('proveedor', 40); // culqi, mercadopago, stripe, yape...
            $table->string('metodo', 40)->nullable();
            $table->string('transaccion_id', 120)->nullable();
            $table->decimal('cantidad', 12, 2);
            $table->char('moneda', 3)->default('PEN');
            $table->enum('estado', ['pending', 'authorized', 'paid', 'failed', 'refunded'])->default('pending');
            $table->json('cargautil')->nullable();
            $table->timestamp('pagado_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
