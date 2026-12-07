<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostRealization extends Model
{
    protected $fillable = [
        'unit_id',
        'budget_id',
        'recorded_by',
        'realization_number',
        'realization_date',
        'total_amount',
        'notes'
    ];

    protected function casts(): array
    {
        return [
            'realization_date' => 'date',
            'total_amount' => 'decimal:2'
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class, 'budget_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(CostRealizationDetail::class);
    }
}
