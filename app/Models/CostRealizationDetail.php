<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostRealizationDetail extends Model
{
    public const PAYMENT_METHODS = [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer',
        'kredit' => 'Kredit',
    ];

    protected $fillable = [
        'cost_realization_id',
        'budget_detail_id',
        'unit_id',
        'material_id',
        'material_purchase_detail_id',
        'cost_type',
        'payment_method',
        'item_name',
        'unit_name',
        'work_component',
        'additional_reason',
        'quantity',
        'unit_price',
        'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI TRANSAKSI
    |--------------------------------------------------------------------------
    */

    public function costRealization(): BelongsTo
    {
        return $this->belongsTo(CostRealization::class);
    }

    public function budgetDetail(): BelongsTo
    {
        return $this->belongsTo(BudgetDetail::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function materialPurchaseDetail(): BelongsTo
    {
        return $this->belongsTo(
            MaterialPurchaseDetail::class,
            'material_purchase_detail_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMASI KATEGORI BIAYA
    |--------------------------------------------------------------------------
    */

    public function getCostTypeLabelAttribute(): string
    {
        return BudgetDetail::COST_TYPES[$this->cost_type]
            ?? 'Tidak Diketahui';
    }

    public function getItemLabelAttribute(): string
    {
        return $this->item_name
            ?: $this->budgetDetail?->item_label
            ?: $this->material?->name
            ?: 'Komponen Biaya';
    }

    public function getUnitLabelAttribute(): string
    {
        return $this->unit_name
            ?: $this->budgetDetail?->unit_label
            ?: $this->material?->unit_name
            ?: '-';
    }

    public function getAllocationLabelAttribute(): string
    {
        if ($this->unit_id === null) {
            return 'Bersama Proyek';
        }

        return $this->unit?->code
            ?? 'Unit ID '.$this->unit_id;
    }

    public function getIsUnbudgetedAttribute(): bool
    {
        return $this->budget_detail_id === null;
    }

    public function getSourceLabelAttribute(): string
    {
        return $this->is_unbudgeted
            ? 'Di Luar RAB'
            : 'Komponen RAB';
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMASI SUMBER BIAYA DAN AKUNTANSI
    |--------------------------------------------------------------------------
    */

    public function getPaymentMethodLabelAttribute(): string
    {
        if ($this->cost_type === 'material') {

            return $this->material_purchase_detail_id
                ? 'Pemakaian Persediaan Material'
                : 'Belum Direkonsiliasi';
        }

        return self::PAYMENT_METHODS[$this->payment_method]
            ?? 'Belum Direkonsiliasi';
    }

    public function getPurchaseReferenceAttribute(): string
    {
        return $this->materialPurchaseDetail
            ?->materialPurchase
            ?->purchase_number
            ?? '-';
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER DATA
    |--------------------------------------------------------------------------
    */

    public function scopeWithCostType(
        Builder $query,
        string $costType
    ): Builder
    {
        return $query->where('cost_type', $costType);
    }

    public function scopeBudgeted(
        Builder $query
    ): Builder
    {
        return $query->whereNotNull('budget_detail_id');
    }

    public function scopeUnbudgeted(
        Builder $query
    ): Builder
    {
        return $query->whereNull('budget_detail_id');
    }
}