<?php

/*
|--------------------------------------------------------------------------
| Tests de la API de Empresas (/api/companies) y su stock
|--------------------------------------------------------------------------
|
| Misma receta que en PartApiTest: Preparar -> Actuar -> Comprobar.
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

test('lista las empresas paginadas de 10 en 10', function () {
    Company::factory()->count(12)->create();

    $this->getJson('/api/companies')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.last_page', 2);
});

test('busca empresas por nombre o por RFC', function () {
    Company::factory()->create(['name' => 'Bodega Norte', 'rfc' => 'BNO010101AAA']);
    Company::factory()->create(['name' => 'Taller Sur', 'rfc' => 'TSU020202BBB']);

    $this->getJson('/api/companies?search=bodega')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Bodega Norte');

    $this->getJson('/api/companies?search=TSU020202')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Taller Sur');
});

// ---------------------------------------------------------------- Crear

test('crea una empresa', function () {
    $this->postJson('/api/companies', [
        'name' => 'Refacciones Cova',
        'address' => 'Av. Siempre Viva 123',
        'phone' => '5555555555',
        'rfc' => 'REC010101ABC',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Refacciones Cova')
        ->assertJsonPath('data.rfc', 'REC010101ABC');

    $this->assertDatabaseHas('companies', ['rfc' => 'REC010101ABC']);
});

test('no crea una empresa sin nombre ni RFC (422)', function () {
    $this->postJson('/api/companies', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'rfc']);
});

test('no crea una empresa con RFC repetido o de largo incorrecto (422)', function () {
    Company::factory()->create(['rfc' => 'REC010101ABC']);

    // RFC repetido
    $this->postJson('/api/companies', ['name' => 'Otra', 'rfc' => 'REC010101ABC'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['rfc']);

    // RFC muy corto (debe tener 12 o 13 caracteres)
    $this->postJson('/api/companies', ['name' => 'Otra', 'rfc' => 'ABC'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['rfc']);
});

// ---------------------------------------------------------------- Ver

test('muestra una empresa con sus piezas y su stock', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create(['sku' => 'PZ-0001']);
    $company->parts()->attach($part->id, ['stock' => 7, 'min_stock' => 3]);

    $this->getJson("/api/companies/{$company->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $company->id)
        ->assertJsonCount(1, 'data.parts')
        ->assertJsonPath('data.parts.0.sku', 'PZ-0001')
        ->assertJsonPath('data.parts.0.stock', 7)
        ->assertJsonPath('data.parts.0.min_stock', 3);
});

test('responde 404 si la empresa no existe', function () {
    $this->getJson('/api/companies/9999')->assertNotFound();
});

// ---------------------------------------------------------------- Actualizar

test('actualiza una empresa', function () {
    $company = Company::factory()->create(['name' => 'Nombre viejo']);

    $this->putJson("/api/companies/{$company->id}", ['name' => 'Nombre nuevo'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nombre nuevo');

    $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'Nombre nuevo']);
});

// ---------------------------------------------------------------- Borrar

test('borra una empresa sin stock ni historial, y también sus filas de stock (204)', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create();
    $company->parts()->attach($part->id, ['stock' => 0]);

    $this->deleteJson("/api/companies/{$company->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    // "cascade": al borrar la empresa se borra su stock...
    $this->assertDatabaseMissing('company_part', ['company_id' => $company->id]);
    // ...pero la pieza sigue existiendo.
    $this->assertDatabaseHas('parts', ['id' => $part->id]);
});

test('no borra una empresa que tiene stock (422)', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create();
    $company->parts()->attach($part->id, ['stock' => 5]);

    $this->deleteJson("/api/companies/{$company->id}")
        ->assertStatus(422)
        ->assertJsonValidationErrors('company');

    $this->assertDatabaseHas('companies', ['id' => $company->id]);
});

test('no borra una empresa que tiene historial de movimientos (422)', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create();

    // Una entrada y luego una salida: el stock queda en 0, pero hay historial.
    $this->postJson("/api/companies/{$company->id}/parts/{$part->id}/movements", ['type' => 'entrada', 'quantity' => 3]);
    $this->postJson("/api/companies/{$company->id}/parts/{$part->id}/movements", ['type' => 'salida', 'quantity' => 3]);

    $this->deleteJson("/api/companies/{$company->id}")
        ->assertStatus(422)
        ->assertJsonValidationErrors('company');

    $this->assertDatabaseCount('stock_movements', 2);
});

// ---------------------------------------------------------------- Stock

test('asigna stock de una pieza a una empresa', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create();

    $this->putJson("/api/companies/{$company->id}/parts/{$part->id}", [
        'stock' => 25,
        'min_stock' => 5,
    ])
        ->assertOk()
        ->assertJsonPath('data.parts.0.id', $part->id)
        ->assertJsonPath('data.parts.0.stock', 25);

    $this->assertDatabaseHas('company_part', [
        'company_id' => $company->id,
        'part_id' => $part->id,
        'stock' => 25,
        'min_stock' => 5,
    ]);
});

test('cambiar el stock de una pieza no la duplica', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create();

    $this->putJson("/api/companies/{$company->id}/parts/{$part->id}", ['stock' => 10])->assertOk();
    $this->putJson("/api/companies/{$company->id}/parts/{$part->id}", ['stock' => 3])->assertOk();

    // Sigue habiendo UNA sola fila, con el valor nuevo
    $this->assertDatabaseCount('company_part', 1);
    $this->assertDatabaseHas('company_part', ['part_id' => $part->id, 'stock' => 3]);
});

test('no acepta stock negativo ni vacío (422)', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create();

    $this->putJson("/api/companies/{$company->id}/parts/{$part->id}", ['stock' => -1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['stock']);

    $this->putJson("/api/companies/{$company->id}/parts/{$part->id}", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['stock']);
});

test('asignar stock a una pieza o empresa que no existe responde 404', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create();

    $this->putJson("/api/companies/{$company->id}/parts/9999", ['stock' => 1])->assertNotFound();
    $this->putJson("/api/companies/9999/parts/{$part->id}", ['stock' => 1])->assertNotFound();
});

test('quita una pieza de una empresa sin borrar la pieza (204)', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create();
    $company->parts()->attach($part->id, ['stock' => 5]);

    $this->deleteJson("/api/companies/{$company->id}/parts/{$part->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('company_part', ['company_id' => $company->id, 'part_id' => $part->id]);
    $this->assertDatabaseHas('parts', ['id' => $part->id]);
});

// ---------------------------------------------------------------- quantity = suma del stock

test('la quantity de la pieza se recalcula al asignar y quitar stock', function () {
    $part = Part::factory()->create();
    $bodega = Company::factory()->create();
    $tienda = Company::factory()->create();

    // Sin stock en ninguna empresa: 0
    $this->getJson("/api/parts/{$part->id}")->assertJsonPath('data.quantity', 0);

    // 20 en la bodega + 15 en la tienda = 35
    $this->putJson("/api/companies/{$bodega->id}/parts/{$part->id}", ['stock' => 20]);
    $this->putJson("/api/companies/{$tienda->id}/parts/{$part->id}", ['stock' => 15]);
    $this->getJson("/api/parts/{$part->id}")->assertJsonPath('data.quantity', 35);

    // Quitamos la pieza de la tienda: queda solo lo de la bodega
    $this->deleteJson("/api/companies/{$tienda->id}/parts/{$part->id}");
    $this->getJson("/api/parts/{$part->id}")->assertJsonPath('data.quantity', 20);
});
