<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un movimiento de inventario (una fila de stock_movements).
 *
 * Relaciones "belongsTo" (pertenece a): la fila tiene la columna part_id,
 * company_id y user_id, así que cada movimiento PERTENECE A una pieza,
 * una empresa y un usuario. Del otro lado, Part/Company/User usan "hasMany"
 * (tiene muchos) para llegar a sus movimientos.
 */
class StockMovement extends Model
{
    /** @use HasFactory<\Database\Factories\StockMovementFactory> */
    use HasFactory;

    protected $fillable = [
        'part_id',
        'company_id',
        'user_id',
        'type',
        'quantity',
        'stock_after',
        'note',
    ];

    protected function casts(): array
    {
        return [
            // Al leer 'type' de la BD, Laravel lo convierte en el enum (y al revés al guardar).
            'type' => StockMovementType::class,
            'quantity' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    // $movement->part  -> la pieza del movimiento
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    // $movement->company  -> la empresa donde se movió el stock
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    // $movement->user  -> quién lo hizo
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
