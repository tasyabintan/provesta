<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialPurchaseDetail extends Model
{
    protected $fillable = [
        'material_purchase_id',
        'material_id',
        'budget_status',
        'additional_reason',
        'budget_quantity',
        'budget_amount',
        'price_variance',
        'quantity',
        'unit_price',
        'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'budget_quantity' => 'decimal:3',
            'budget_amount' => 'decimal:2',
            'price_variance' => 'decimal:2',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PEMBELIAN
    |--------------------------------------------------------------------------
    */

    public function materialPurchase(): BelongsTo
    {
        return $this->belongsTo(
            MaterialPurchase::class,
            'material_purchase_id'
        );
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(
            Material::class,
            'material_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PEMAKAIAN MATERIAL
    |--------------------------------------------------------------------------
    */

    public function realizationDetails(): HasMany
    {
        return $this->hasMany(
            CostRealizationDetail::class,
            'material_purchase_detail_id'
        );
    }
}