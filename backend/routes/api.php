<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\StockAlertController;
use App\Http\Controllers\StockMovementController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return [
        'pong' => true,
        'php' => PHP_VERSION,
        'time' => now()->toDateTimeString(),
    ];
});

// Máximo 5 intentos por minuto contra fuerza bruta.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('parts', PartController::class);
    Route::apiResource('companies', CompanyController::class);

    Route::put('companies/{company}/parts/{part}', [CompanyController::class, 'updateStock']);
    Route::delete('companies/{company}/parts/{part}', [CompanyController::class, 'removePart']);

    Route::post('companies/{company}/parts/{part}/movements', [StockMovementController::class, 'store']);
    Route::get('companies/{company}/movements', [StockMovementController::class, 'forCompany']);
    Route::get('parts/{part}/movements', [StockMovementController::class, 'forPart']);

    Route::get('stock-alerts', [StockAlertController::class, 'index']);
    Route::get('stock-alerts/summary', [StockAlertController::class, 'summary']);
});
