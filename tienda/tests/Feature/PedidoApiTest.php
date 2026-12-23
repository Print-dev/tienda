<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $now = now();
    $this->usuario = User::factory()->create();
    $vendedorId = DB::table('vendedores')->insertGetId([
        'user_id' => $this->usuario->id,
        'nombre_empresa' => 'Tienda de pedidos',
        'slug' => 'tienda-pedidos',
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $categoriaId = DB::table('categorias')->insertGetId([
        'nombre' => 'Ropa', 'slug' => 'ropa-pedidos', 'estado' => 'activo',
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $marcaId = DB::table('marcas')->insertGetId([
        'nombre' => 'Noma', 'slug' => 'noma-pedidos',
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $productoId = DB::table('productos')->insertGetId([
        'vendedor_id' => $vendedorId,
        'categoria_id' => $categoriaId,
        'marca_id' => $marcaId,
        'nombre' => 'Polo histórico',
        'slug' => 'polo-historico',
        'descripcion' => 'Producto para probar pedidos',
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $this->varianteId = DB::table('producto_variantes')->insertGetId([
        'producto_id' => $productoId,
        'sku' => 'POLO-PEDIDO-01',
        'precio_vigente' => 45.50,
        'precio_anterior' => 55,
        'precio_adquirido' => 20,
        'stock' => 4,
        'is_default' => true,
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $this->direccionId = $this->usuario->direcciones()->create([
        'nombre_destinatario' => 'Persona destinataria',
        'telefono' => '987654321',
        'pais' => 'Perú',
        'departamento' => 'Lima',
        'provincia' => 'Lima',
        'distrito' => 'Miraflores',
        'direccion' => 'Av. Principal 123',
        'referencia' => 'Frente al parque',
    ])->id;
    $this->metodoId = DB::table('metodos_envio')->insertGetId([
        'nombre' => 'Envío local',
        'tipo' => 'delivery',
        'costo_base' => 12,
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $carrito = $this->usuario->carrito()->create();
    $carrito->items()->create(['producto_variante_id' => $this->varianteId, 'cantidad' => 2]);
    $this->datosPedido = [
        'direccion_id' => $this->direccionId,
        'metodo_envio_id' => $this->metodoId,
        'comprador' => [
            'nombres' => 'Ana',
            'apellidos' => 'Compradora',
            'email' => 'ana@example.test',
            'telefono' => '987654321',
        ],
        'facturacion' => [
            'tipo' => 'boleta',
            'documento' => '12345678',
            'nombre' => 'Ana Compradora',
        ],
    ];
});

it('requires an authenticated account to create an order', function () {
    $this->postJson('/api/v1/pedidos', $this->datosPedido)->assertUnauthorized();
    $this->getJson('/api/v1/checkout')->assertUnauthorized();
    expect(DB::table('pedidos')->count())->toBe(0);
});

it('returns the authenticated checkout summary and calculates delivery from configured zones', function () {
    $this->actingAs($this->usuario, 'web');
    DB::table('zonas_envio')->insert([
        'metodo_envio_id' => $this->metodoId,
        'pais' => 'Perú',
        'departamento' => 'Lima',
        'provincia' => 'Lima',
        'distrito' => 'Miraflores',
        'costo' => 7.5,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->getJson('/api/v1/checkout?direccion_id='.$this->direccionId.'&metodo_envio_id='.$this->metodoId)
        ->assertOk()
        ->assertJsonPath('data.carrito.subtotal', 91)
        ->assertJsonPath('data.direcciones.0.id', $this->direccionId)
        ->assertJsonPath('data.metodos_envio.0.id', $this->metodoId)
        ->assertJsonPath('data.envio_seleccionado.costo', 7.5)
        ->assertJsonPath('data.importes.total', 98.5);
});

it('creates a pending order with historical snapshots and clears only its cart items', function () {
    $this->actingAs($this->usuario, 'web');

    $this->postJson('/api/v1/pedidos', array_replace_recursive($this->datosPedido, [
        'precio' => 0.01,
        'total' => 0.01,
    ]))->assertCreated()
        ->assertJsonPath('data.estado', 'pending')
        ->assertJsonPath('data.pago_estado', 'pending')
        ->assertJsonPath('data.importes.subtotal', 91)
        ->assertJsonPath('data.importes.envio', 12)
        ->assertJsonPath('data.importes.total', 103)
        ->assertJsonPath('data.items.0.nombre', 'Polo histórico')
        ->assertJsonPath('data.items.0.sku', 'POLO-PEDIDO-01')
        ->assertJsonPath('data.items.0.precio_unitario', 45.5)
        ->assertJsonPath('data.items.0.cantidad', 2)
        ->assertJsonPath('data.entrega.direccion.direccion', 'Av. Principal 123');

    $pedido = DB::table('pedidos')->first();
    expect($pedido->usuario_id)->toBe($this->usuario->id)
        ->and((float) $pedido->gran_total)->toBe(103.0)
        ->and(DB::table('pedido_items')->count())->toBe(1)
        ->and(DB::table('carritos')->where('usuario_id', $this->usuario->id)->count())->toBe(1)
        ->and(DB::table('carrito_items')->count())->toBe(0)
        ->and(DB::table('producto_variantes')->where('id', $this->varianteId)->value('stock'))->toBe(4)
        ->and(DB::table('pagos')->count())->toBe(0)
        ->and(DB::table('envios')->count())->toBe(0);

    $this->postJson('/api/v1/pedidos', $this->datosPedido)->assertUnprocessable();
    expect(DB::table('pedidos')->count())->toBe(1);
});

it('rejects an empty cart and preserves its contents when validation fails', function () {
    $this->actingAs($this->usuario, 'web');
    DB::table('carrito_items')->delete();

    $this->postJson('/api/v1/pedidos', $this->datosPedido)->assertUnprocessable();
    expect(DB::table('pedidos')->count())->toBe(0);

    DB::table('carrito_items')->insert([
        'carrito_id' => DB::table('carritos')->where('usuario_id', $this->usuario->id)->value('id'),
        'producto_variante_id' => $this->varianteId,
        'cantidad' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('producto_variantes')->where('id', $this->varianteId)->update(['stock' => 1]);

    $this->postJson('/api/v1/pedidos', $this->datosPedido)->assertUnprocessable();
    expect(DB::table('pedidos')->count())->toBe(0)
        ->and(DB::table('carrito_items')->count())->toBe(1);
});

it('does not allow another account address or an unavailable shipping method', function () {
    $this->actingAs($this->usuario, 'web');
    $otraDireccion = User::factory()->create()->direcciones()->create([
        'nombre_destinatario' => 'Otra persona',
        'telefono' => '987654321',
        'pais' => 'Perú',
        'departamento' => 'Lima',
        'provincia' => 'Lima',
        'distrito' => 'Lima',
        'direccion' => 'Otra dirección',
    ]);

    $this->postJson('/api/v1/pedidos', array_replace($this->datosPedido, ['direccion_id' => $otraDireccion->id]))
        ->assertNotFound();

    DB::table('metodos_envio')->where('id', $this->metodoId)->update(['is_active' => false]);
    $this->postJson('/api/v1/pedidos', $this->datosPedido)->assertUnprocessable();

    expect(DB::table('pedidos')->count())->toBe(0)
        ->and(DB::table('carrito_items')->count())->toBe(1);
});

it('supports pickup without a delivery address and validates invoice fields by type', function () {
    $this->actingAs($this->usuario, 'web');
    $pickupId = DB::table('metodos_envio')->insertGetId([
        'nombre' => 'Recojo',
        'tipo' => 'pickup',
        'costo_base' => 0,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->postJson('/api/v1/pedidos', array_replace_recursive($this->datosPedido, [
        'direccion_id' => null,
        'metodo_envio_id' => $pickupId,
        'facturacion' => [
            'tipo' => 'factura',
            'documento' => '12345678901',
            'nombre' => 'Empresa de prueba',
            'direccion' => 'Dirección fiscal 456',
        ],
    ]))->assertCreated()
        ->assertJsonPath('data.entrega.direccion', null)
        ->assertJsonPath('data.facturacion.tipo', 'factura')
        ->assertJsonPath('data.facturacion.direccion', 'Dirección fiscal 456');

    expect(DB::table('pedidos')->first()->estado)->toBe('pending');
});

it('lists only the authenticated user orders and returns 404 for another user order', function () {
    $this->actingAs($this->usuario, 'web');
    $this->postJson('/api/v1/pedidos', $this->datosPedido)->assertCreated();
    $numero = DB::table('pedidos')->value('numero_orden');

    $this->getJson('/api/v1/pedidos')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.numero_orden', $numero);

    $otraCuenta = User::factory()->create();
    $this->app['auth']->forgetGuards();
    $this->actingAs($otraCuenta, 'web');
    $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.id', $otraCuenta->id);
    $this->getJson('/api/v1/pedidos/'.$numero)->assertNotFound();
    $this->getJson('/api/v1/pedidos')->assertJsonCount(0, 'data');
});
