<?php

use App\Models\Company;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
});

test('desactiva y reactiva una pieza', function () {
    $part = Part::factory()->create();

    $this->patchJson("/api/parts/{$part->id}/deactivate")
        ->assertOk()
        ->assertJsonPath('data.active', false);

    expect($part->fresh()->active)->toBeFalse();

    $this->patchJson("/api/parts/{$part->id}/activate")
        ->assertOk()
        ->assertJsonPath('data.active', true);
});

test('desactiva y reactiva una empresa', function () {
    $company = Company::factory()->create();

    $this->patchJson("/api/companies/{$company->id}/deactivate")
        ->assertOk()
        ->assertJsonPath('data.active', false);

    expect($company->fresh()->active)->toBeFalse();

    $this->patchJson("/api/companies/{$company->id}/activate")
        ->assertOk()
        ->assertJsonPath('data.active', true);
});

test('desactivar una pieza con historial conserva sus movimientos', function () {
    $movement = StockMovement::factory()->create();

    $this->patchJson("/api/parts/{$movement->part_id}/deactivate")->assertOk();

    $this->getJson("/api/parts/{$movement->part_id}/movements")
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('el listado de piezas muestra solo activas, salvo que se pida otro estado', function () {
    Part::factory()->count(2)->create();
    Part::factory()->inactive()->create(['sku' => 'VIEJA-1']);

    $this->getJson('/api/parts')->assertJsonPath('meta.total', 2);

    $this->getJson('/api/parts?status=inactive')
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.sku', 'VIEJA-1');

    $this->getJson('/api/parts?status=all')->assertJsonPath('meta.total', 3);
});

test('el listado de empresas muestra solo activas, salvo que se pida otro estado', function () {
    Company::factory()->count(2)->create();
    Company::factory()->inactive()->create(['name' => 'Sucursal cerrada']);

    $this->getJson('/api/companies')->assertJsonPath('meta.total', 2);

    $this->getJson('/api/companies?status=inactive')
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.name', 'Sucursal cerrada');

    $this->getJson('/api/companies?status=all')->assertJsonPath('meta.total', 3);
});

test('un estado desconocido en el filtro responde 422', function () {
    $this->getJson('/api/parts?status=borradas')->assertUnprocessable();
    $this->getJson('/api/companies?status=borradas')->assertUnprocessable();
});

test('?all=1 no ofrece piezas desactivadas para agregar al stock', function () {
    Part::factory()->count(3)->create();
    Part::factory()->inactive()->create();

    $this->getJson('/api/parts?all=1')->assertJsonCount(3, 'data');
});

test('no se mueve stock de una pieza desactivada (422)', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->inactive()->create();
    $company->parts()->attach($part->id, ['stock' => 5]);

    $this->postJson("/api/companies/{$company->id}/parts/{$part->id}/movements", [
        'type' => 'entrada',
        'quantity' => 1,
    ])->assertUnprocessable()->assertJsonValidationErrors('part');

    $this->putJson("/api/companies/{$company->id}/parts/{$part->id}", ['stock' => 9])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('part');

    expect($company->parts()->find($part->id)->pivot->stock)->toBe(5);
});

test('no se mueve stock en una empresa desactivada (422)', function () {
    $company = Company::factory()->inactive()->create();
    $part = Part::factory()->create();

    $this->putJson("/api/companies/{$company->id}/parts/{$part->id}", ['stock' => 9])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('company');

    expect(StockMovement::count())->toBe(0);
});

test('las piezas y empresas desactivadas no generan alertas', function () {
    $activa = Company::factory()->create();
    $cerrada = Company::factory()->inactive()->create();
    $part = Part::factory()->create();
    $vieja = Part::factory()->inactive()->create();

    $activa->parts()->attach([
        $part->id => ['stock' => 1, 'min_stock' => 10],
        $vieja->id => ['stock' => 1, 'min_stock' => 10],
    ]);
    $cerrada->parts()->attach($part->id, ['stock' => 1, 'min_stock' => 10]);

    $this->getJson('/api/stock-alerts')->assertJsonPath('meta.total', 1);
    $this->getJson('/api/stock-alerts/summary')->assertJsonPath('total', 1);
});

test('el detalle de la empresa dice si cada pieza está activa', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->inactive()->create();
    $company->parts()->attach($part->id, ['stock' => 2]);

    $this->getJson("/api/companies/{$company->id}")
        ->assertJsonPath('data.active', true)
        ->assertJsonPath('data.parts.0.active', false);
});
