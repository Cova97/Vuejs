<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    /** @use HasFactory<\Database\Factories\CompanyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'phone',
        'rfc',
    ];

    public function parts(): BelongsToMany
    {
        return $this->belongsToMany(Part::class)
            ->withPivot('stock', 'min_stock')
            ->withTimestamps();
    }

    /**
     * Historial de movimientos de inventario de esta empresa.
     * hasMany = "tiene muchos": Laravel busca en stock_movements las filas
     * cuyo company_id sea el id de esta empresa.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
