<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $now = now();
    $this->usuario = User::factory()->create();
    $vendedorId = DB::table('vendedores')->insertGetId([
        'user_id' => $this->usuario->id,
        'nombre_empresa' => 'Tienda de prueba',
        'slug' => 'tienda-carrito',
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $categoriaId = DB::table('categorias')->insertGetId([
        'nombre' => 'Ropa', 'slug' => 'ropa-carrito', 'estado' => 'activo',
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $marcaId = DB::table('marcas')->insertGetId([
        'nombre' => 'Noma', 'slug' => 'noma-carrito', 'estado' => 'activo',
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $productoId = DB::table('productos')->insertGetId([
        'vendedor_id' => $vendedorId,
        'categoria_id' => $categoriaId,
        'marca_id' => $marcaId,
        'nombre' => 'Polo de prueba',
        'slug' => 'polo-carrito',
        'descripcion' => 'Producto para pruebas de carrito',
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $this->varianteId = DB::table('producto_variantes')->insertGetId([
        'producto_id' => $productoId,
        'sku' => 'POLO-CARRITO-01',
        'precio_vigente' => 45.50,
        'precio_anterior' => 55,
        'precio_adquirido' => 20,
        'stock' => 4,
        'is_default' => true,
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
});

it('requires authentication for the persisted cart and allows an unauthenticated guest lookup', function () {
    $this->getJson('/api/v1/carrito')->assertUnauthorized();

    $this->postJson('/api/v1/carrito/consultar', [
        'items' => [['variante_id' => $this->varianteId, 'cantidad' => 2]],
    ])->assertOk()
        ->assertJsonPath('data.items.0.producto.nombre', 'Polo de prueba')
        ->assertJsonPath('data.items.0.precio_vigente', 45.5)
        ->assertJsonPath('data.total', 91);

    $this->postJson('/api/v1/carrito/consultar', [
        'items' => [['variante_id' => 999999, 'cantidad' => 1]],
    ])->assertOk()
        ->assertJsonPath('data.items.0.disponible', false)
        ->assertJsonPath('data.items.0.producto.nombre', 'Producto no disponible');
});

it('adds and merges a variant while taking the price from the database', function () {
    $this->actingAs($this->usuario, 'web');

    $this->postJson('/api/v1/carrito/items', [
        'variante_id' => $this->varianteId,
        'cantidad' => 1,
        'precio' => 0.01,
        'usuario_id' => User::factory()->create()->id,
    ])->assertCreated()
        ->assertJsonPath('data.items.0.precio_vigente', 45.5);

    $this->postJson('/api/v1/carrito/items', [
        'variante_id' => $this->varianteId,
        'cantidad' => 2,
    ])->assertOk()
        ->assertJsonPath('data.items.0.cantidad', 3)
        ->assertJsonPath('data.items.0.subtotal', 136.5);

    expect(DB::table('carrito_items')->count())->toBe(1);
});

it('rejects a quantity above stock and scopes item changes to the authenticated account', function () {
    $this->actingAs($this->usuario, 'web');
    $this->postJson('/api/v1/carrito/items', [
        'variante_id' => $this->varianteId,
        'cantidad' => 5,
    ])->assertUnprocessable();

    $otherUser = User::factory()->create();
    $this->actingAs($otherUser, 'web');
    $this->getJson('/api/v1/carrito')->assertOk();
    $this->patchJson('/api/v1/carrito/items/1', ['cantidad' => 1])->assertNotFound();
    $this->deleteJson('/api/v1/carrito/items/1')->assertNotFound();
});

it('rejects invalid variants and quantities and creates a cart for an authenticated user on first read', function () {
    $this->actingAs($this->usuario, 'web');

    $this->getJson('/api/v1/carrito')->assertOk()->assertJsonPath('data.items', []);
    expect(DB::table('carritos')->where('usuario_id', $this->usuario->id)->count())->toBe(1);

    $this->postJson('/api/v1/carrito/items', ['variante_id' => 999999, 'cantidad' => 1])->assertUnprocessable();
    $this->postJson('/api/v1/carrito/items', ['variante_id' => $this->varianteId, 'cantidad' => 0])->assertUnprocessable();
    $this->postJson('/api/v1/carrito/items', ['variante_id' => $this->varianteId, 'cantidad' => 11])->assertUnprocessable();

    DB::table('producto_variantes')->where('id', $this->varianteId)->update(['estado' => 'inactivo']);
    $this->postJson('/api/v1/carrito/items', ['variante_id' => $this->varianteId, 'cantidad' => 1])->assertUnprocessable();
    expect(DB::table('carrito_items')->count())->toBe(0);
});

it('updates absolute quantities and returns the whole cart after removing or clearing it', function () {
    $this->actingAs($this->usuario, 'web');
    $created = $this->postJson('/api/v1/carrito/items', [
        'variante_id' => $this->varianteId,
        'cantidad' => 1,
    ])->assertCreated();
    $itemId = $created->json('data.items.0.id');

    $this->patchJson("/api/v1/carrito/items/{$itemId}", ['cantidad' => 2])
        ->assertOk()
        ->assertJsonPath('data.items.0.cantidad', 2)
        ->assertJsonPath('data.total', 91);

    $this->deleteJson("/api/v1/carrito/items/{$itemId}")
        ->assertOk()
        ->assertJsonPath('data.items', []);

    $this->postJson('/api/v1/carrito/items', [
        'variante_id' => $this->varianteId,
        'cantidad' => 1,
    ])->assertCreated();
    $this->deleteJson('/api/v1/carrito')->assertOk()->assertJsonPath('data.items', []);
});

it('keeps unavailable guest lines visible and excludes them from totals', function () {
    $now = now();
    $productoId = DB::table('producto_variantes')->where('id', $this->varianteId)->value('producto_id');
    $agotadaId = DB::table('producto_variantes')->insertGetId([
        'producto_id' => $productoId,
        'sku' => 'POLO-CARRITO-AGOTADO',
        'precio_vigente' => 40,
        'precio_adquirido' => 20,
        'stock' => 0,
        'is_default' => false,
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $this->postJson('/api/v1/carrito/consultar', [
        'items' => [['variante_id' => $agotadaId, 'cantidad' => 1]],
    ])->assertOk()
        ->assertJsonPath('data.items.0.disponible', false)
        ->assertJsonPath('data.items.0.subtotal', 0)
        ->assertJsonPath('data.total', 0);

    $this->actingAs($this->usuario, 'web')
        ->postJson('/api/v1/carrito/items', ['variante_id' => $agotadaId, 'cantidad' => 1])
        ->assertUnprocessable();
});

it('synchronizes guest quantities once for an idempotency key and rejects overstock atomically', function () {
    $this->actingAs($this->usuario, 'web');
    $clave = (string) Str::uuid();
    $payload = [
        'clave' => $clave,
        'items' => [['variante_id' => $this->varianteId, 'cantidad' => 2]],
    ];

    $this->postJson('/api/v1/carrito/sincronizar', $payload)
        ->assertOk()->assertJsonPath('data.items.0.cantidad', 2);
    $this->postJson('/api/v1/carrito/sincronizar', $payload)
        ->assertOk()->assertJsonPath('data.items.0.cantidad', 2);

    $this->postJson('/api/v1/carrito/sincronizar', [
        'clave' => (string) Str::uuid(),
        'items' => [['variante_id' => $this->varianteId, 'cantidad' => 3]],
    ])->assertUnprocessable();

    expect(DB::table('carrito_items')->value('cantidad'))->toBe(2);
});

it('does not partially apply guest synchronization when a later variant conflicts', function () {
    $now = now();
    $productoId = DB::table('producto_variantes')->where('id', $this->varianteId)->value('producto_id');
    $agotadaId = DB::table('producto_variantes')->insertGetId([
        'producto_id' => $productoId,
        'sku' => 'POLO-CARRITO-SYNC-AGOTADO',
        'precio_vigente' => 40,
        'precio_adquirido' => 20,
        'stock' => 0,
        'is_default' => false,
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $this->actingAs($this->usuario, 'web')
        ->postJson('/api/v1/carrito/sincronizar', [
            'clave' => (string) Str::uuid(),
            'items' => [
                ['variante_id' => $this->varianteId, 'cantidad' => 1],
                ['variante_id' => $agotadaId, 'cantidad' => 1],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.items.0.variante_id', $agotadaId);

    expect(DB::table('carrito_items')->count())->toBe(0);
    expect(DB::table('carrito_sincronizaciones')->count())->toBe(0);
});
