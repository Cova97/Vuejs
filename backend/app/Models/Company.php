<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'phone',
        'rfc',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Company>  $query
     */
    #[Scope]
    protected function byStatus(Builder $query, ?string $status): void
    {
        match ($status) {
            'inactive' => $query->where('active', false),
            'all' => null,
            default => $query->where('active', true),
        };
    }

    public function parts(): BelongsToMany
    {
        return $this->belongsToMany(Part::class)
            ->withPivot('stock', 'min_stock')
            ->withTimestamps();
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
