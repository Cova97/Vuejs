<?php

/*
|--------------------------------------------------------------------------
| Tests de la API de Piezas (/api/parts)
|--------------------------------------------------------------------------
|
| Cada test sigue la misma receta de 3 pasos:
|   1) Preparar  -> crear los datos que necesito (con factories).
|   2) Actuar    -> hacer la petición HTTP a la API, como lo haría el frontend.
|   3) Comprobar -> revisar el código de respuesta (200, 201, 422...) y el JSON.
|
| Gracias a RefreshDatabase (activado en tests/Pest.php) cada test empieza
| con la base de pruebas VACÍA, así que un test nunca afecta a otro.
|
*/

use App\Models\Company;
use App\Models\Part;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// La API ahora pide login. Antes de CADA test de este archivo "entramos"
// con un usuario de prueba: Sanctum::actingAs hace como si ya tuviéramos token.
beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
});

// ---------------------------------------------------------------- Listar

test('lista las piezas paginadas de 10 en 10', function () {
    Part::factory()->count(15)->create();

    $response = $this->getJson('/api/parts');

    $response->assertOk()                    // 200
        ->assertJsonCount(10, 'data')        // la página 1 trae 10 piezas
        ->assertJsonPath('meta.total', 15)   // pero en total hay 15
        ->assertJsonPath('meta.last_page', 2);
});

test('la página 2 trae las piezas que faltan', function () {
    Part::factory()->count(15)->create();

    $this->getJson('/api/parts?page=2')
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.current_page', 2);
});

test('busca piezas por nombre o por SKU', function () {
    Part::factory()->create(['sku' => 'TOR-001', 'name' => 'Tornillo']);
    Part::factory()->create(['sku' => 'TUE-001', 'name' => 'Tuerca']);
    Part::factory()->create(['sku' => 'ARA-777', 'name' => 'Arandela']);

    // Por nombre
    $this->getJson('/api/parts?search=tornillo')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Tornillo');

    // Por SKU
    $this->getJson('/api/parts?search=ARA-777')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.sku', 'ARA-777');
});

test('con ?all=1 devuelve todas las piezas sin paginar', function () {
    Part::factory()->count(15)->create();

    $this->getJson('/api/parts?all=1')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonMissingPath('meta');     // sin paginación no hay "meta"
});

// ---------------------------------------------------------------- Crear

test('crea una pieza', function () {
    $datos = [
        'sku' => 'PZ-0001',
        'name' => 'Balero',
        'description' => 'Balero de acero',
        'price' => 150.5,
        'active' => true,
    ];

    $response = $this->postJson('/api/parts', $datos);

    $response->assertCreated()               // 201 = "creado"
        ->assertJsonPath('data.sku', 'PZ-0001')
        ->assertJsonPath('data.name', 'Balero')
        ->assertJsonPath('data.quantity', 0); // pieza nueva: no está en ninguna empresa

    // Además de la respuesta, revisamos que de verdad se guardó en la base.
    $this->assertDatabaseHas('parts', ['sku' => 'PZ-0001', 'name' => 'Balero']);
});

test('no crea una pieza si faltan datos obligatorios (422)', function () {
    $this->postJson('/api/parts', [])
        ->assertUnprocessable()              // 422 = "tus datos no son válidos"
        ->assertJsonValidationErrors(['sku', 'name', 'price']);

    $this->assertDatabaseCount('parts', 0);
});

test('no crea una pieza con un SKU repetido ni con precio negativo (422)', function () {
    Part::factory()->create(['sku' => 'PZ-0001']);

    $this->postJson('/api/parts', ['sku' => 'PZ-0001', 'name' => 'Otra', 'price' => -5])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sku', 'price']);
});

// ---------------------------------------------------------------- Ver

test('muestra una pieza', function () {
    $part = Part::factory()->create(['name' => 'Engrane']);

    $this->getJson("/api/parts/{$part->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $part->id)
        ->assertJsonPath('data.name', 'Engrane');
});

test('responde 404 si la pieza no existe', function () {
    $this->getJson('/api/parts/9999')->assertNotFound();   // 404
});

// ---------------------------------------------------------------- Actualizar

test('actualiza una pieza', function () {
    $part = Part::factory()->create(['name' => 'Nombre viejo']);

    $this->putJson("/api/parts/{$part->id}", ['name' => 'Nombre nuevo'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nombre nuevo');

    $this->assertDatabaseHas('parts', ['id' => $part->id, 'name' => 'Nombre nuevo']);
});

test('al actualizar puede conservar su propio SKU, pero no usar el de otra pieza', function () {
    $part = Part::factory()->create(['sku' => 'PZ-0001']);
    Part::factory()->create(['sku' => 'PZ-0002']);

    // Su mismo SKU: permitido
    $this->putJson("/api/parts/{$part->id}", ['sku' => 'PZ-0001'])->assertOk();

    // El SKU de otra pieza: no permitido
    $this->putJson("/api/parts/{$part->id}", ['sku' => 'PZ-0002'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sku']);
});

// ---------------------------------------------------------------- Borrar

test('borra una pieza (204)', function () {
    $part = Part::factory()->create();

    $this->deleteJson("/api/parts/{$part->id}")
        ->assertNoContent();                 // 204 = "listo, sin nada que mostrar"

    $this->assertDatabaseMissing('parts', ['id' => $part->id]);
});

test('no borra una pieza que tiene stock en alguna empresa (422)', function () {
    $part = Part::factory()->create();
    Company::factory()->create()->parts()->attach($part->id, ['stock' => 5]);

    $this->deleteJson("/api/parts/{$part->id}")
        ->assertStatus(422)
        ->assertJsonValidationErrors('part');

    $this->assertDatabaseHas('parts', ['id' => $part->id]);
});

test('no borra una pieza que tiene historial de movimientos (422)', function () {
    $part = Part::factory()->create();
    $company = Company::factory()->create();

    $this->postJson("/api/companies/{$company->id}/parts/{$part->id}/movements", ['type' => 'entrada', 'quantity' => 3]);
    $this->postJson("/api/companies/{$company->id}/parts/{$part->id}/movements", ['type' => 'salida', 'quantity' => 3]);

    $this->deleteJson("/api/parts/{$part->id}")
        ->assertStatus(422)
        ->assertJsonValidationErrors('part');

    $this->assertDatabaseHas('parts', ['id' => $part->id]);
});

test('borrar una pieza que no existe responde 404', function () {
    $this->deleteJson('/api/parts/9999')->assertNotFound();
});

// ---------------------------------------------------------------- quantity

test('quantity es la suma del stock de la pieza en todas las empresas', function () {
    $part = Part::factory()->create();
    $bodega = Company::factory()->create();
    $tienda = Company::factory()->create();

    // 30 en la bodega + 12 en la tienda = 42
    $bodega->parts()->attach($part->id, ['stock' => 30]);
    $tienda->parts()->attach($part->id, ['stock' => 12]);

    $this->getJson("/api/parts/{$part->id}")
        ->assertOk()
        ->assertJsonPath('data.quantity', 42);

    // En el listado también debe salir 42
    $this->getJson('/api/parts')
        ->assertJsonPath('data.0.quantity', 42);
});
