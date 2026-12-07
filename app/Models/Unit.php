<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'type',
        'location',
        'sale_price',
        'status',
        'image_path',
        'description'
    ];

    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:2'
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function costRealizations(): HasMany
    {
        return $this->hasMany(CostRealization::class);
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeWithCode(Builder $query, string $code): Builder
    {
        return $query->where('code', $code);
    }
}
