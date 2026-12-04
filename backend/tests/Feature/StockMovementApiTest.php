<?php

/*
|--------------------------------------------------------------------------
| Tests de movimientos de inventario (entradas, salidas, ajustes)
|--------------------------------------------------------------------------
|
| Misma receta de siempre: Preparar -> Actuar -> Comprobar.
|
*/

use App\Models\Company;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockMovementService;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create(['name' => 'Cova']);
    Sanctum::actingAs($this->user);

    $this->company = Company::factory()->create();
    $this->part = Part::factory()->create();
});

// Atajo: stock actual de la pieza en la empresa (null si no está asignada).
function stockOf(Company $company, Part $part): ?int
{
    return $company->parts()->find($part->id)?->pivot->stock;
}

function movementUrl(Company $company, Part $part): string
{
    return "/api/companies/{$company->id}/parts/{$part->id}/movements";
}

test('una entrada suma al stock y guarda quién la hizo', function () {
    $this->company->parts()->attach($this->part->id, ['stock' => 10]);

    $this->postJson(movementUrl($this->company, $this->part), [
        'type' => 'entrada',
        'quantity' => 5,
        'note' => 'Factura 123',
    ])
        ->assertCreated()
        ->assertJsonPath('data.type', 'entrada')
        ->assertJsonPath('data.quantity', 5)
        ->assertJsonPath('data.stock_after', 15)
        ->assertJsonPath('data.user.name', 'Cova');

    expect(stockOf($this->company, $this->part))->toBe(15);

    $this->assertDatabaseHas('stock_movements', [
        'company_id' => $this->company->id,
        'part_id' => $this->part->id,
        'user_id' => $this->user->id,
        'type' => 'entrada',
        'quantity' => 5,
        'note' => 'Factura 123',
    ]);
});

test('una entrada de una pieza que la empresa no tenía la agrega', function () {
    $this->postJson(movementUrl($this->company, $this->part), ['type' => 'entrada', 'quantity' => 7])
        ->assertCreated();

    expect(stockOf($this->company, $this->part))->toBe(7);
});

test('una salida resta del stock (y se guarda en negativo)', function () {
    $this->company->parts()->attach($this->part->id, ['stock' => 10]);

    $this->postJson(movementUrl($this->company, $this->part), ['type' => 'salida', 'quantity' => 4])
        ->assertCreated()
        ->assertJsonPath('data.quantity', -4)
        ->assertJsonPath('data.stock_after', 6);

    expect(stockOf($this->company, $this->part))->toBe(6);
});

test('una salida puede dejar el stock exactamente en 0', function () {
    $this->company->parts()->attach($this->part->id, ['stock' => 3]);

    $this->postJson(movementUrl($this->company, $this->part), ['type' => 'salida', 'quantity' => 3])
        ->assertCreated();

    expect(stockOf($this->company, $this->part))->toBe(0);
});

test('no deja sacar más piezas de las que hay (422) y no cambia nada', function () {
    $this->company->parts()->attach($this->part->id, ['stock' => 2]);

    $this->postJson(movementUrl($this->company, $this->part), ['type' => 'salida', 'quantity' => 5])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['quantity']);

    // La transacción no guardó nada: el stock sigue igual y no hay movimiento.
    expect(stockOf($this->company, $this->part))->toBe(2);
    expect(StockMovement::count())->toBe(0);
});

test('una entrada no puede dejar el stock arriba del máximo (422)', function () {
    $max = StockMovementService::MAX_STOCK;
    $this->company->parts()->attach($this->part->id, ['stock' => $max - 1]);

    $this->postJson(movementUrl($this->company, $this->part), ['type' => 'entrada', 'quantity' => 2])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['quantity']);

    expect(stockOf($this->company, $this->part))->toBe($max - 1);
    expect(StockMovement::count())->toBe(0);
});

test('no deja sacar de una pieza que la empresa no tiene (422)', function () {
    $this->postJson(movementUrl($this->company, $this->part), ['type' => 'salida', 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['quantity']);

    expect(stockOf($this->company, $this->part))->toBeNull();
});

test('un ajuste deja el stock en el número contado', function () {
    $this->company->parts()->attach($this->part->id, ['stock' => 10]);

    $this->postJson(movementUrl($this->company, $this->part), [
        'type' => 'ajuste',
        'quantity' => 8,
        'note' => 'Conteo físico',
    ])
        ->assertCreated()
        ->assertJsonPath('data.quantity', -2)
        ->assertJsonPath('data.stock_after', 8);

    expect(stockOf($this->company, $this->part))->toBe(8);
});

test('valida tipo, cantidad y nota (422)', function () {
    $url = movementUrl($this->company, $this->part);

    $this->postJson($url, [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type', 'quantity']);

    $this->postJson($url, ['type' => 'regalo', 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type']);

    // Entrada/salida: mínimo 1
    $this->postJson($url, ['type' => 'entrada', 'quantity' => 0])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['quantity']);

    $this->postJson($url, ['type' => 'entrada', 'quantity' => 1, 'note' => str_repeat('a', 256)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['note']);
});

test('responde 404 si la empresa o la pieza no existen', function () {
    $this->postJson("/api/companies/999/parts/{$this->part->id}/movements", ['type' => 'entrada', 'quantity' => 1])
        ->assertNotFound();

    $this->postJson("/api/companies/{$this->company->id}/parts/999/movements", ['type' => 'entrada', 'quantity' => 1])
        ->assertNotFound();
});

test('cambiar el stock en la tabla (PUT) también queda como ajuste', function () {
    $this->company->parts()->attach($this->part->id, ['stock' => 10]);

    $this->putJson("/api/companies/{$this->company->id}/parts/{$this->part->id}", ['stock' => 25])
        ->assertOk();

    $this->assertDatabaseHas('stock_movements', [
        'type' => 'ajuste',
        'quantity' => 15,
        'stock_after' => 25,
        'user_id' => $this->user->id,
    ]);

    // Si solo cambias el mínimo (el stock queda igual), no se anota nada nuevo.
    $this->putJson("/api/companies/{$this->company->id}/parts/{$this->part->id}", ['stock' => 25, 'min_stock' => 3])
        ->assertOk();

    expect(StockMovement::count())->toBe(1);
});

test('el historial de una empresa viene paginado, lo más nuevo primero', function () {
    StockMovement::factory()->count(12)->create([
        'company_id' => $this->company->id,
        'part_id' => $this->part->id,
        'user_id' => $this->user->id,
    ]);
    // Un movimiento de OTRA empresa no debe aparecer.
    StockMovement::factory()->create();

    $last = StockMovement::where('company_id', $this->company->id)->max('id');

    $this->getJson("/api/companies/{$this->company->id}/movements")
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('data.0.id', $last)
        ->assertJsonPath('data.0.part.sku', $this->part->sku)
        ->assertJsonPath('data.0.user.name', 'Cova');
});

test('el historial de una empresa se puede filtrar por pieza', function () {
    $otra = Part::factory()->create();
    StockMovement::factory()->count(2)->create(['company_id' => $this->company->id, 'part_id' => $this->part->id]);
    StockMovement::factory()->create(['company_id' => $this->company->id, 'part_id' => $otra->id]);

    $this->getJson("/api/companies/{$this->company->id}/movements?part_id={$otra->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.part.id', $otra->id);
});

test('el historial de una pieza muestra todas sus empresas', function () {
    $otraEmpresa = Company::factory()->create(['name' => 'Bodega Sur']);
    StockMovement::factory()->create(['company_id' => $this->company->id, 'part_id' => $this->part->id]);
    StockMovement::factory()->create(['company_id' => $otraEmpresa->id, 'part_id' => $this->part->id]);
    StockMovement::factory()->create(); // de otra pieza

    $this->getJson("/api/parts/{$this->part->id}/movements")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.company.name', 'Bodega Sur');
});

test('los movimientos piden login (401)', function () {
    app('auth')->forgetGuards();

    $this->getJson("/api/companies/{$this->company->id}/movements")->assertUnauthorized();
    $this->postJson(movementUrl($this->company, $this->part), ['type' => 'entrada', 'quantity' => 1])
        ->assertUnauthorized();
});

test('quitar una pieza con stock lo anota como ajuste a 0', function () {
    $this->company->parts()->attach($this->part->id, ['stock' => 50]);

    $this->deleteJson("/api/companies/{$this->company->id}/parts/{$this->part->id}")
        ->assertNoContent();

    $this->assertDatabaseHas('stock_movements', [
        'company_id' => $this->company->id,
        'part_id' => $this->part->id,
        'user_id' => $this->user->id,
        'type' => 'ajuste',
        'quantity' => -50,
        'stock_after' => 0,
        'note' => 'Pieza quitada de la empresa',
    ]);
});

test('quitar una pieza sin stock no anota ningún movimiento', function () {
    $this->company->parts()->attach($this->part->id, ['stock' => 0]);

    $this->deleteJson("/api/companies/{$this->company->id}/parts/{$this->part->id}")
        ->assertNoContent();

    expect(StockMovement::count())->toBe(0);
});
