<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostRealizationDetail extends Model
{
    protected $fillable = [
        'cost_realization_id',
        'budget_detail_id',
        'material_id',
        'quantity',
        'unit_price',
        'total_amount'
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2'
        ];
    }

    public function costRealization(): BelongsTo
    {
        return $this->belongsTo(CostRealization::class, 'cost_realization_id');
    }

    public function budgetDetail(): BelongsTo
    {
        return $this->belongsTo(BudgetDetail::class, 'budget_detail_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
}
