<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'unit_name',
        'reference_price'
    ];

    protected function casts(): array
    {
        return [
            'reference_price' => 'decimal:2'
        ];
    }

    public function budgetDetails(): HasMany
    {
        return $this->hasMany(BudgetDetail::class);
    }

    public function purchaseDetails(): HasMany
    {
        return $this->hasMany(MaterialPurchaseDetail::class);
    }

    public function realizationDetails(): HasMany
    {
        return $this->hasMany(CostRealizationDetail::class);
    }
}
