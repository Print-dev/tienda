<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

function datosDireccion(array $sobrescritura = []): array
{
    return array_merge([
        'label' => 'Casa',
        'nombre_destinatario' => 'María Pérez',
        'telefono' => '987654321',
        'departamento' => 'Lima',
        'provincia' => 'Lima',
        'distrito' => 'Miraflores',
        'direccion' => 'Av. Central 123',
        'referencia' => 'Frente al parque',
    ], $sobrescritura);
}

it('requires an authenticated session to manage addresses', function () {
    $this->getJson('/api/v1/direcciones')->assertUnauthorized();
    $this->postJson('/api/v1/direcciones', datosDireccion())->assertUnauthorized();
});

it('creates the first address as default and maintains the default when changing or deleting addresses', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'web');

    $first = $this->postJson('/api/v1/direcciones', datosDireccion(['user_id' => User::factory()->create()->id]))
        ->assertCreated()
        ->assertJsonPath('data.0.is_default', true)
        ->assertJsonPath('data.0.pais', 'Perú');
    $firstId = $first->json('data.0.id');

    expect(DB::table('direcciones')->where('id', $firstId)->value('user_id'))->toBe($user->id);

    $second = $this->postJson('/api/v1/direcciones', datosDireccion([
        'label' => 'Trabajo',
        'is_default' => true,
    ]))->assertCreated();
    $secondId = $second->json('data.0.id');

    expect(DB::table('direcciones')->where('id', $firstId)->value('is_default'))->toBe(0);
    expect(DB::table('direcciones')->where('id', $secondId)->value('is_default'))->toBe(1);

    $this->postJson('/api/v1/direcciones', datosDireccion([
        'label' => 'Familia',
        'is_default' => false,
    ]))->assertCreated();
    $thirdId = DB::table('direcciones')->where('user_id', $user->id)->where('label', 'Familia')->value('id');

    $this->putJson("/api/v1/direcciones/{$secondId}", datosDireccion([
        'label' => 'Oficina',
        'is_default' => false,
    ]))->assertOk()->assertJsonFragment(['id' => $secondId, 'label' => 'Oficina']);

    $this->patchJson("/api/v1/direcciones/{$firstId}/predeterminada")
        ->assertOk()
        ->assertJsonPath('data.0.id', $firstId)
        ->assertJsonPath('data.0.is_default', true);

    $this->deleteJson("/api/v1/direcciones/{$firstId}")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $thirdId)
        ->assertJsonPath('data.0.is_default', true);
});

it('validates address fields and enforces the ten address limit', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'web');

    $this->postJson('/api/v1/direcciones', datosDireccion(['telefono' => '123456789']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('telefono');

    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/v1/direcciones', datosDireccion(['label' => "Casa {$i}"]))->assertCreated();
    }

    $this->postJson('/api/v1/direcciones', datosDireccion())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('direcciones');

    expect(DB::table('direcciones')->where('user_id', $user->id)->count())->toBe(10);
});

it('does not expose or modify another user address', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $addressId = $owner->direcciones()->create([
        ...datosDireccion(),
        'pais' => 'Perú',
        'is_default' => true,
    ])->id;

    $this->actingAs($other, 'web');
    $this->getJson('/api/v1/direcciones')->assertOk()->assertJsonCount(0, 'data');
    $this->putJson("/api/v1/direcciones/{$addressId}", datosDireccion())->assertNotFound();
    $this->patchJson("/api/v1/direcciones/{$addressId}/predeterminada")->assertNotFound();
    $this->deleteJson("/api/v1/direcciones/{$addressId}")->assertNotFound();

    expect(DB::table('direcciones')->where('id', $addressId)->exists())->toBeTrue();
});
