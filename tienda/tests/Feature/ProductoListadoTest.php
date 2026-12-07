<?php

use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $now = now();
    $userId = DB::table('users')->insertGetId([
        'name' => 'Seller',
        'email' => 'seller@example.test',
        'password' => bcrypt('password'),
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $sellerId = DB::table('vendedores')->insertGetId([
        'user_id' => $userId,
        'nombre_empresa' => 'Tienda de prueba',
        'slug' => 'tienda-prueba',
        'estado' => 'activo',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $this->brandIds = [];
    foreach ([['Marca Noma', 'noma'], ['Marca Sur', 'sur']] as [$name, $slug]) {
        $this->brandIds[$slug] = DB::table('marcas')->insertGetId([
            'nombre' => $name,
            'slug' => $slug,
            'estado' => 'activo',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $rootId = DB::table('categorias')->insertGetId([
        'nombre' => 'Ropa', 'slug' => 'ropa', 'estado' => 'activo', 'posicion' => '1',
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $this->categoryIds = ['ropa' => $rootId];
    foreach ([['Polos', 'polos'], ['Pantalones', 'pantalones']] as [$name, $slug]) {
        $this->categoryIds[$slug] = DB::table('categorias')->insertGetId([
            'parent_id' => $rootId,
            'nombre' => $name,
            'slug' => $slug,
            'estado' => 'activo',
            'posicion' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    foreach ([['Color', 'color', 'color'], ['Talla', 'talla', 'text']] as [$name, $slug, $display]) {
        DB::table('opciones')->insert([
            'nombre' => $name,
            'slug' => $slug,
            'tipo_display' => $display,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $this->makeProduct = function (string $name, string $slug, string $brand, string $category, array $variants) use ($sellerId) {
        $now = now();
        $productId = DB::table('productos')->insertGetId([
            'vendedor_id' => $sellerId,
            'categoria_id' => $this->categoryIds[$category],
            'marca_id' => $this->brandIds[$brand],
            'nombre' => $name,
            'slug' => $slug,
            'descripcion_corta' => "Descripción de {$name}",
            'descripcion' => "Detalles de {$name}",
            'estado' => 'activo',
            'es_destacado' => false,
            'calificacion' => 4.5,
            'valoracion' => 10,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($variants as $index => $variant) {
            $variantId = DB::table('producto_variantes')->insertGetId([
                'producto_id' => $productId,
                'sku' => strtoupper($slug) . '-' . $index,
                'precio_vigente' => $variant['price'],
                'precio_anterior' => $variant['previous'] ?? null,
                'precio_adquirido' => $variant['price'] / 2,
                'stock' => $variant['stock'] ?? 5,
                'is_default' => $index === 0,
                'estado' => $variant['state'] ?? 'activo',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (['color' => $variant['color'], 'talla' => $variant['size']] as $optionSlug => $value) {
                $optionId = DB::table('opciones')->where('slug', $optionSlug)->value('id');
                $optionValue = DB::table('opcion_valores')
                    ->where('opcion_id', $optionId)
                    ->where('valor', $value)
                    ->first();
                $optionValueId = $optionValue?->id ?? DB::table('opcion_valores')->insertGetId([
                    'opcion_id' => $optionId,
                    'valor' => $value,
                    'color_hex' => $optionSlug === 'color' ? '#222222' : null,
                    'posicion' => 0,
                ]);
                DB::table('variante_opcion_valores')->insert([
                    'producto_variante_id' => $variantId,
                    'opcion_valor_id' => $optionValueId,
                ]);
            }

            DB::table('producto_imagenes')->insert([
                'producto_id' => $productId,
                'producto_variante_id' => $variantId,
                'url' => "products/{$slug}-{$index}.jpg",
                'alt' => $name,
                'orden' => $index,
                'is_primary' => $index === 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $productId;
    };
});

it('returns list card data and pagination from the product resource', function () {
    ($this->makeProduct)('Polo básico', 'polo-basico', 'noma', 'polos', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50, 'previous' => 60],
    ]);

    $this->getJson('/api/v1/productos')
        ->assertOk()
        ->assertJsonPath('data.0.nombre', 'Polo básico')
        ->assertJsonPath('data.0.marca.slug', 'noma')
        ->assertJsonPath('data.0.categoria.slug', 'polos')
        ->assertJsonPath('data.0.precio_vigente', 50)
        ->assertJsonPath('data.0.precio_anterior', 60)
        ->assertJsonPath('data.0.opciones.0.valores.0.valor', 'Negro')
        ->assertJsonPath('meta.total', 1);
});

it('applies search, category, brand, price and option filters individually', function () {
    ($this->makeProduct)('Polo de diario', 'polo-diario', 'noma', 'polos', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
    ]);
    ($this->makeProduct)('Pantalón recto', 'pantalon-recto', 'sur', 'pantalones', [
        ['color' => 'Azul', 'size' => 'L', 'price' => 100],
    ]);

    $this->getJson('/api/v1/productos?q=Pantalón')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/productos?category=polos')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/productos?subcategory=polos')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/productos?brand%5B%5D=noma')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/productos?price_min=80')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/productos?price_max=80')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/productos?' . http_build_query(['attr' => ['talla' => ['L']]]))
        ->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/productos?' . http_build_query(['attr' => ['color' => ['Negro']]]))
        ->assertOk()->assertJsonPath('meta.total', 1);
});

it('combines filters against the same active variant and includes category descendants', function () {
    ($this->makeProduct)('Polo de diario', 'polo-diario', 'noma', 'polos', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
        ['color' => 'Blanco', 'size' => 'L', 'price' => 100],
    ]);
    ($this->makeProduct)('Pantalón recto', 'pantalon-recto', 'sur', 'pantalones', [
        ['color' => 'Azul', 'size' => 'L', 'price' => 100],
    ]);

    $params = http_build_query([
        'q' => 'Polo',
        'category' => 'ropa',
        'brand' => ['noma'],
        'price_min' => 40,
        'price_max' => 60,
        'attr' => ['color' => ['Negro'], 'talla' => ['M']],
    ]);
    $this->getJson('/api/v1/productos?' . $params)
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.slug', 'polo-diario');

    $noMatchingVariant = http_build_query([
        'attr' => ['color' => ['Negro'], 'talla' => ['L']],
    ]);
    $this->getJson('/api/v1/productos?' . $noMatchingVariant)
        ->assertOk()
        ->assertJsonPath('meta.total', 0);
});

it('returns related products from the full category family', function () {
    $now = now();
    $this->categoryIds['polos-ninos'] = DB::table('categorias')->insertGetId([
        'parent_id' => $this->categoryIds['polos'],
        'nombre' => 'Polos de niño',
        'slug' => 'polos-ninos',
        'estado' => 'activo',
        'posicion' => '1',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('categorias')->insert([
        'nombre' => 'Accesorios',
        'slug' => 'accesorios',
        'estado' => 'activo',
        'posicion' => '1',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    ($this->makeProduct)('Prenda base', 'prenda-base', 'noma', 'ropa', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
    ]);
    ($this->makeProduct)('Polo diario', 'polo-diario', 'noma', 'polos', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
    ]);
    ($this->makeProduct)('Pantalón recto', 'pantalon-recto', 'noma', 'pantalones', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
    ]);
    ($this->makeProduct)('Polo infantil', 'polo-infantil', 'noma', 'polos-ninos', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
    ]);

    $this->getJson('/api/v1/productos/prenda-base/related')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonFragment(['slug' => 'polo-diario'])
        ->assertJsonFragment(['slug' => 'pantalon-recto'])
        ->assertJsonFragment(['slug' => 'polo-infantil']);

    $this->getJson('/api/v1/productos/polo-diario/related')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonFragment(['slug' => 'prenda-base'])
        ->assertJsonFragment(['slug' => 'pantalon-recto'])
        ->assertJsonFragment(['slug' => 'polo-infantil']);
});

it('includes clothing subcategories in product recommendations', function () {
    $now = now();
    $this->categoryIds['polos-ninos'] = DB::table('categorias')->insertGetId([
        'parent_id' => $this->categoryIds['polos'],
        'nombre' => 'Polos de niño',
        'slug' => 'polos-ninos',
        'estado' => 'activo',
        'posicion' => '1',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $this->categoryIds['accesorios'] = DB::table('categorias')->insertGetId([
        'nombre' => 'Accesorios',
        'slug' => 'accesorios',
        'estado' => 'activo',
        'posicion' => '1',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    ($this->makeProduct)('Prenda base', 'prenda-base', 'noma', 'ropa', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
    ]);
    ($this->makeProduct)('Polo diario', 'polo-diario', 'noma', 'polos', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
    ]);
    ($this->makeProduct)('Polo infantil', 'polo-infantil', 'noma', 'polos-ninos', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
    ]);
    ($this->makeProduct)('Bolso diario', 'bolso-diario', 'noma', 'accesorios', [
        ['color' => 'Negro', 'size' => 'M', 'price' => 50],
    ]);

    $this->getJson('/api/v1/productos/recomendados')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonFragment(['slug' => 'prenda-base'])
        ->assertJsonFragment(['slug' => 'polo-diario'])
        ->assertJsonFragment(['slug' => 'polo-infantil'])
        ->assertJsonMissing(['slug' => 'bolso-diario']);
});

it('rejects invalid ranges and sort values', function () {
    $this->getJson('/api/v1/productos?price_min=100&price_max=50')->assertUnprocessable();
    $this->getJson('/api/v1/productos?sort=unknown')->assertUnprocessable();
});
