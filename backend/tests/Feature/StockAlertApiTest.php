<?php

/*
|--------------------------------------------------------------------------
| Tests de alertas de bajo stock
|--------------------------------------------------------------------------
|
| Una alerta = una pieza cuyo stock en una empresa es MENOR que el mínimo
| de esa empresa (company_part.stock < company_part.min_stock).
|
*/

use App\Models\Company;
use App\Models\Part;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
});

// ---------------------------------------------------------------- Listado

test('lista solo las piezas con stock por debajo del mínimo', function () {
    $company = Company::factory()->create(['name' => 'Taller Norte']);
    $baja = Part::factory()->create(['sku' => 'BAJA-1', 'name' => 'Balata']);
    $ok = Part::factory()->create(['sku' => 'OK-1']);
    $justa = Part::factory()->create(['sku' => 'JUSTA-1']);

    $company->parts()->attach([
        $baja->id => ['stock' => 3, 'min_stock' => 10],  // falta 7 -> alerta
        $ok->id => ['stock' => 50, 'min_stock' => 10],   // de sobra -> no
        $justa->id => ['stock' => 10, 'min_stock' => 10], // justo en el mínimo -> no
    ]);

    $this->getJson('/api/stock-alerts')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.company.name', 'Taller Norte')
        ->assertJsonPath('data.0.part.sku', 'BAJA-1')
        ->assertJsonPath('data.0.part.name', 'Balata')
        ->assertJsonPath('data.0.stock', 3)
        ->assertJsonPath('data.0.min_stock', 10)
        ->assertJsonPath('data.0.missing', 7);
});

test('la misma pieza puede tener alerta en una empresa y en otra no', function () {
    $norte = Company::factory()->create();
    $sur = Company::factory()->create();
    $part = Part::factory()->create();

    $norte->parts()->attach($part->id, ['stock' => 1, 'min_stock' => 5]); // alerta
    $sur->parts()->attach($part->id, ['stock' => 20, 'min_stock' => 5]); // bien

    $this->getJson('/api/stock-alerts')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.company.id', $norte->id);
});

test('con mínimo 0 nunca hay alerta, aunque el stock sea 0', function () {
    $company = Company::factory()->create();
    $company->parts()->attach(Part::factory()->create()->id, ['stock' => 0, 'min_stock' => 0]);

    $this->getJson('/api/stock-alerts')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('ordena primero las que más les falta', function () {
    $company = Company::factory()->create();
    $poco = Part::factory()->create(['sku' => 'POCO']);
    $mucho = Part::factory()->create(['sku' => 'MUCHO']);

    $company->parts()->attach([
        $poco->id => ['stock' => 8, 'min_stock' => 10],  // falta 2
        $mucho->id => ['stock' => 0, 'min_stock' => 25], // falta 25
    ]);

    $this->getJson('/api/stock-alerts')
        ->assertOk()
        ->assertJsonPath('data.0.part.sku', 'MUCHO')
        ->assertJsonPath('data.0.missing', 25)
        ->assertJsonPath('data.1.part.sku', 'POCO');
});

test('pagina de 10 en 10', function () {
    $company = Company::factory()->create();
    foreach (Part::factory()->count(12)->create() as $part) {
        $company->parts()->attach($part->id, ['stock' => 0, 'min_stock' => 5]);
    }

    $this->getJson('/api/stock-alerts?page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 12)
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.last_page', 2);
});

// ---------------------------------------------------------------- Filtro por empresa

test('filtra por empresa con company_id', function () {
    $norte = Company::factory()->create();
    $sur = Company::factory()->create();
    $norte->parts()->attach(Part::factory()->create()->id, ['stock' => 1, 'min_stock' => 5]);
    $sur->parts()->attach(Part::factory()->create()->id, ['stock' => 1, 'min_stock' => 5]);

    $this->getJson("/api/stock-alerts?company_id={$sur->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.company.id', $sur->id);
});

test('responde 422 si la empresa del filtro no existe', function () {
    $this->getJson('/api/stock-alerts?company_id=999')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('company_id');
});

// ---------------------------------------------------------------- Resumen (contador)

test('el resumen cuenta las alertas en total y por empresa', function () {
    $norte = Company::factory()->create(['name' => 'Norte']);
    $sur = Company::factory()->create(['name' => 'Sur']);
    Company::factory()->create(['name' => 'Sin alertas']);
    [$a, $b, $c] = Part::factory()->count(3)->create();

    $norte->parts()->attach([
        $a->id => ['stock' => 0, 'min_stock' => 5],
        $b->id => ['stock' => 1, 'min_stock' => 5],
        $c->id => ['stock' => 99, 'min_stock' => 5], // no cuenta
    ]);
    $sur->parts()->attach($a->id, ['stock' => 2, 'min_stock' => 3]);

    $this->getJson('/api/stock-alerts/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'companies' => [
                ['id' => $norte->id, 'name' => 'Norte', 'alerts' => 2],
                ['id' => $sur->id, 'name' => 'Sur', 'alerts' => 1],
            ],
        ]);
});

test('registrar una entrada que llega al mínimo quita la alerta', function () {
    $company = Company::factory()->create();
    $part = Part::factory()->create();
    $company->parts()->attach($part->id, ['stock' => 2, 'min_stock' => 10]);

    $this->getJson('/api/stock-alerts/summary')->assertJsonPath('total', 1);

    $this->postJson("/api/companies/{$company->id}/parts/{$part->id}/movements", [
        'type' => 'entrada',
        'quantity' => 8,
    ])->assertCreated();

    $this->getJson('/api/stock-alerts/summary')->assertJsonPath('total', 0);
});

// ---------------------------------------------------------------- Seguridad

test('sin token responde 401', function () {
    // Olvidamos al usuario de beforeEach para simular que no hay sesión.
    app('auth')->forgetGuards();

    $this->getJson('/api/stock-alerts')->assertUnauthorized();
    $this->getJson('/api/stock-alerts/summary')->assertUnauthorized();
});
