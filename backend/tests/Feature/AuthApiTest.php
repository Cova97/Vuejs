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

// Crea el usuario con el que vamos a entrar en cada test.
beforeEach(function () {
    $this->user = User::factory()->create([
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ]);
});

// ---------------------------------------------------------------- Login

test('hace login con correo y contraseña correctos y regresa un token', function () {
    $response = $this->postJson('/api/login', [
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']])
        ->assertJsonPath('user.email', 'cova@example.com')
        ->assertJsonMissingPath('user.password'); // la contraseña nunca debe salir

    // El token quedó guardado en la base de datos.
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

// ---------------------------------------------------------------- Usar el token

test('con el token se puede saber quién es el usuario', function () {
    $token = $this->postJson('/api/login', [
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ])->json('token');

    // withToken agrega el header  Authorization: Bearer <token>  (como hace el frontend).
    $this->withToken($token)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('email', 'cova@example.com');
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

// ---------------------------------------------------------------- Logout

test('el logout borra el token y ya no sirve', function () {
    $token = $this->postJson('/api/login', [
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ])->json('token');

    $this->withToken($token)->postJson('/api/logout')->assertNoContent(); // 204
    $this->assertDatabaseCount('personal_access_tokens', 0);

    // Laravel recuerda al usuario durante el test (como si fuera la misma petición).
    // forgetGuards() le borra esa "memoria" para que vuelva a revisar el token.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)->getJson('/api/parts')->assertUnauthorized();
});

test('el token caduca a las 8 horas', function () {
    $token = $this->postJson('/api/login', [
        'email' => 'cova@example.com',
        'password' => 'secreto123',
    ])->json('token');

    // Recién creado sí sirve.
    $this->withToken($token)->getJson('/api/user')->assertOk();

    // travel() "adelanta el reloj" dentro del test: 8 horas y 1 minuto después...
    $this->travel(8 * 60 + 1)->minutes();
    $this->app['auth']->forgetGuards();

    // ...el token ya no sirve.
    $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
});
