<?php

/*
|--------------------------------------------------------------------------
| Tests del login (/api/login, /api/user, /api/logout)
|--------------------------------------------------------------------------
|
| Aquí NO usamos Sanctum::actingAs: queremos probar el login de verdad,
| con correo, contraseña y el token que regresa la API.
|
*/

use App\Models\User;
use Database\Seeders\UserSeeder;

beforeEach(function () {
    $this->user = User::factory()->create([
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ]);
});

test('hace login con correo y contraseña correctos y regresa un token', function () {
    $response = $this->postJson('/api/login', [
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']])
        ->assertJsonPath('user.email', 'cova@example.com')
        ->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.created_at');

    $this->assertDatabaseCount('personal_access_tokens', 1);
});

test('no hace login con la contraseña equivocada (422)', function () {
    $this->postJson('/api/login', [
        'email' => 'cova@example.com',
        'password' => 'otra-cosa',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('no hace login con un correo que no existe (422)', function () {
    $this->postJson('/api/login', [
        'email' => 'nadie@example.com',
        'password' => 'secreto123',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('pide correo y contraseña (422)', function () {
    $this->postJson('/api/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});

test('con el token se puede saber quién es el usuario', function () {
    $token = $this->postJson('/api/login', [
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ])->json('token');

    $this->withToken($token)
        ->getJson('/api/user')
        ->assertOk()
        ->assertExactJson(['data' => [
            'id' => $this->user->id,
            'name' => $this->user->name,
            'email' => 'cova@example.com',
        ]]);
});

test('sin token la API responde 401', function () {
    $this->getJson('/api/user')->assertUnauthorized();
    $this->getJson('/api/parts')->assertUnauthorized();
    $this->getJson('/api/companies')->assertUnauthorized();
    $this->postJson('/api/parts', [])->assertUnauthorized();
});

test('con un token inventado la API responde 401', function () {
    $this->withToken('esto-no-es-un-token')
        ->getJson('/api/parts')
        ->assertUnauthorized();
});

test('el logout borra el token y ya no sirve', function () {
    $token = $this->postJson('/api/login', [
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ])->json('token');

    $this->withToken($token)->postJson('/api/logout')->assertNoContent();
    $this->assertDatabaseCount('personal_access_tokens', 0);

    // forgetGuards() evita que reuse el usuario ya autenticado y vuelva a revisar el token.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)->getJson('/api/parts')->assertUnauthorized();
});

test('el token caduca a las 8 horas', function () {
    $token = $this->postJson('/api/login', [
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ])->json('token');

    $this->withToken($token)->getJson('/api/user')->assertOk();

    // Pasada la caducidad (8 h) el token deja de servir.
    $this->travel(8 * 60 + 1)->minutes();
    $this->app['auth']->forgetGuards();

    $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
});

test('el usuario de prueba no se crea fuera de local', function () {
    app()->detectEnvironment(fn () => 'production');

    app(UserSeeder::class)->run();

    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});
