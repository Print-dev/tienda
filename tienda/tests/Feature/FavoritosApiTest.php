<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

function crearProductoFavorito(string $estado = 'activo', int $stock = 2, string $sufijo = 'uno'): int
{
    $now = now();
    $sellerUser = User::factory()->create();
    $sellerId = DB::table('vendedores')->insertGetId([
        'user_id' => $sellerUser->id,
        'nombre_empresa' => "Tienda {$sufijo}",
        'slug' => "tienda-favorito-{$sufijo}",
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $categoryId = DB::table('categorias')->insertGetId([
        'nombre' => "Categoría {$sufijo}",
        'slug' => "categoria-favorito-{$sufijo}",
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $brandId = DB::table('marcas')->insertGetId([
        'nombre' => "Marca {$sufijo}",
        'slug' => "marca-favorito-{$sufijo}",
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $productId = DB::table('productos')->insertGetId([
        'vendedor_id' => $sellerId,
        'categoria_id' => $categoryId,
        'marca_id' => $brandId,
        'nombre' => "Producto {$sufijo}",
        'slug' => "producto-favorito-{$sufijo}",
        'descripcion' => 'Producto para pruebas de favoritos',
        'estado' => $estado,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('producto_variantes')->insert([
        'producto_id' => $productId,
        'sku' => "SKU-FAVORITO-{$sufijo}",
        'precio_vigente' => 25,
        'precio_adquirido' => 10,
        'stock' => $stock,
        'is_default' => true,
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return $productId;
}

it('requires an authenticated session to manage favorites', function () {
    $this->getJson('/api/v1/favoritos')->assertUnauthorized();
    $this->postJson('/api/v1/favoritos', ['producto_id' => 1])->assertUnauthorized();
    $this->postJson('/api/v1/favoritos/sincronizar', ['ids' => []])->assertUnauthorized();
});

it('adds a product idempotently and removes it idempotently', function () {
    $user = User::factory()->create();
    $productId = crearProductoFavorito();
    $this->actingAs($user, 'web');

    $this->postJson('/api/v1/favoritos', ['producto_id' => $productId])
        ->assertCreated()
        ->assertJsonPath('data.ids.0', $productId)
        ->assertJsonPath('data.productos.0.producto.nombre', 'Producto uno')
        ->assertJsonPath('data.productos.0.disponible', true);

    $this->postJson('/api/v1/favoritos', ['producto_id' => $productId])->assertOk();
    expect(DB::table('lista_deseos')->where('usuario_id', $user->id)->count())->toBe(1);

    $this->deleteJson('/api/v1/favoritos/999999')->assertOk();
    $this->deleteJson("/api/v1/favoritos/{$productId}")
        ->assertOk()
        ->assertJsonPath('data.ids', []);
});

it('synchronizes valid products without duplicates and reports nonexistent ids', function () {
    $user = User::factory()->create();
    $existing = crearProductoFavorito('activo', 2, 'existente');
    $incoming = crearProductoFavorito('activo', 2, 'nuevo');
    $this->actingAs($user, 'web');
    $this->postJson('/api/v1/favoritos', ['producto_id' => $existing])->assertCreated();

    $this->postJson('/api/v1/favoritos/sincronizar', ['ids' => [$incoming, $existing, 999999]])
        ->assertOk()
        ->assertJsonPath('data.ids', [$existing, $incoming])
        ->assertJsonPath('data.descartados', [999999]);

    expect(DB::table('lista_deseos')->where('usuario_id', $user->id)->count())->toBe(2);
});

it('validates unique integer sync ids and the 100 product limit', function () {
    $this->actingAs(User::factory()->create(), 'web');

    $this->postJson('/api/v1/favoritos/sincronizar', ['ids' => [1, 1]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ids.1');

    $this->postJson('/api/v1/favoritos/sincronizar', ['ids' => [1, '1']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ids.1');

    $this->postJson('/api/v1/favoritos/sincronizar', ['ids' => range(1, 101)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ids');

    $this->postJson('/api/v1/favoritos/sincronizar', ['ids' => ['no-es-un-id']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ids.0');
});

it('keeps unavailable favorites but hides inactive products from the visible list', function () {
    $user = User::factory()->create();
    $outOfStock = crearProductoFavorito('activo', 0, 'agotado');
    $inactive = crearProductoFavorito('inactivo', 5, 'inactivo');
    $this->actingAs($user, 'web');

    $this->postJson('/api/v1/favoritos/sincronizar', ['ids' => [$outOfStock, $inactive]])
        ->assertOk()
        ->assertJsonPath('data.ids', [$outOfStock, $inactive])
        ->assertJsonCount(1, 'data.productos')
        ->assertJsonPath('data.productos.0.producto.id', $outOfStock)
        ->assertJsonPath('data.productos.0.disponible', false);
});

it('keeps favorite records isolated between users', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $productId = crearProductoFavorito();
    Sanctum::actingAs($owner);
    $this->postJson('/api/v1/favoritos', ['producto_id' => $productId])->assertCreated();

    Sanctum::actingAs($other);

    $this
        ->getJson('/api/v1/favoritos')
        ->assertOk()
        ->assertJsonPath('data.ids', []);

    expect(DB::table('lista_deseos')->where('usuario_id', $owner->id)->count())->toBe(1);
    expect(DB::table('lista_deseos')->where('usuario_id', $other->id)->count())->toBe(0);
});
