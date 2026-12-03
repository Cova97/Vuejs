<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\StockAlertController;
use App\Http\Controllers\StockMovementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas PÚBLICAS (no piden token)
|--------------------------------------------------------------------------
*/

Route::get('/ping', function () {
    return [
        'pong' => true,
        'php' => PHP_VERSION,
        'time' => now()->toDateTimeString(),
    ];
});

// throttle:5,1 = máximo 5 intentos de login por minuto (frena a quien adivina contraseñas).
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

/*
|--------------------------------------------------------------------------
| Rutas PROTEGIDAS (piden token)
|--------------------------------------------------------------------------
| Todo lo que está dentro del grupo pasa primero por el middleware auth:sanctum.
| Si la petición no trae un token válido, Laravel responde 401 (Unauthenticated)
| y nunca llega al controlador.
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('parts', PartController::class);

    Route::apiResource('companies', CompanyController::class);

    // Stock de una pieza dentro de una empresa ("en la empresa X, la pieza Y").
    Route::put('companies/{company}/parts/{part}', [CompanyController::class, 'updateStock']);
    Route::delete('companies/{company}/parts/{part}', [CompanyController::class, 'removePart']);

    // Movimientos de inventario (entradas, salidas y ajustes) y su historial.
    Route::post('companies/{company}/parts/{part}/movements', [StockMovementController::class, 'store']);
    Route::get('companies/{company}/movements', [StockMovementController::class, 'forCompany']);
    Route::get('parts/{part}/movements', [StockMovementController::class, 'forPart']);

    // Alertas de bajo stock (piezas con stock menor que el mínimo de su empresa).
    Route::get('stock-alerts', [StockAlertController::class, 'index']);
    Route::get('stock-alerts/summary', [StockAlertController::class, 'summary']);
});
