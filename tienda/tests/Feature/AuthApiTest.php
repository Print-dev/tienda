<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
});

it('issues a readable csrf cookie for the SPA and an http-only session cookie', function () {
    $response = $this->get('/sanctum/csrf-cookie');

    $response->assertNoContent();

    $cookies = $response->headers->all('Set-Cookie');
    $sessionCookie = collect($cookies)->first(fn (string $cookie) => str_starts_with($cookie, config('session.cookie').'='));
    $csrfCookie = collect($cookies)->first(fn (string $cookie) => str_starts_with($cookie, 'XSRF-TOKEN='));

    expect($sessionCookie)->not->toBeNull()
        ->and(strtolower($sessionCookie))->toContain('httponly')
        ->and($csrfCookie)->not->toBeNull()
        ->and(strtolower($csrfCookie))->not->toContain('httponly');
});

it('registers a user, starts a session and returns only public user fields', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'María Pérez',
        'email' => 'maria@example.test',
        'numerocel' => '987654321',
        'tipodocumento' => 'DNI',
        'numdocumento' => '00123456',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'acceptTerms' => true,
        'rol' => 'admin',
        'estado' => 'inactivo',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'María Pérez')
        ->assertJsonPath('data.numdocumento', '00123456')
        ->assertJsonMissingPath('data.password')
        ->assertJsonMissingPath('data.rol')
        ->assertJsonMissingPath('data.estado');

    $user = User::query()->where('email', 'maria@example.test')->firstOrFail();
    expect($user->rol)->toBe('cliente')
        ->and($user->estado)->toBe('activo')
        ->and(Hash::check('StrongPass123!', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user, 'web');

    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', 'maria@example.test');
});

it('logs in, keeps the session for subsequent requests and logs out', function () {
    $user = User::factory()->create([
        'email' => 'buyer@example.test',
        'password' => Hash::make('StrongPass123!'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'BUYER@example.test',
        'password' => 'StrongPass123!',
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);

    $this->assertAuthenticatedAs($user, 'web');
    $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);

    $this->postJson('/api/v1/auth/logout')->assertNoContent();
    $this->assertGuest('web');
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});

it('returns a generic validation response for incorrect login credentials', function () {
    User::factory()->create(['email' => 'buyer@example.test']);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'buyer@example.test',
        'password' => 'incorrect-password',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'El correo o la contraseña no son correctos.')
        ->assertJsonMissingPath('errors.email');

    $this->assertGuest('web');
});

it('updates only allowed profile fields and preserves document numbers as strings', function () {
    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['rol' => 'cliente', 'estado' => 'activo']);

    $this->actingAs($user, 'web')
        ->putJson('/api/v1/perfil', [
            'name' => 'Nombre actualizado',
            'email' => 'updated@example.test',
            'numerocel' => '912345678',
            'tipodocumento' => 'DNI',
            'numdocumento' => '00123456',
            'rol' => 'admin',
            'estado' => 'inactivo',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nombre actualizado')
        ->assertJsonPath('data.numdocumento', '00123456')
        ->assertJsonMissingPath('data.rol')
        ->assertJsonMissingPath('data.estado');

    expect($user->fresh()->rol)->toBe('cliente')
        ->and($user->fresh()->estado)->toBe('activo')
        ->and($user->fresh()->numdocumento)->toBe('00123456');
});

it('requires a session to read or update the profile', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
    $this->putJson('/api/v1/perfil', [])->assertUnauthorized();
});
