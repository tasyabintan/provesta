<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetDetail extends Model
{
    public const COST_TYPES = [
        'land_acquisition' => 'Perolehan Tanah',
        'material' => 'Material',
        'labor' => 'Jasa / Tenaga Kerja',
        'transportation' => 'Transportasi',
        'equipment_rental' => 'Sewa Peralatan',
        'other' => 'Biaya Lain-lain',
    ];

    protected $fillable = [
        'budget_id',
        'unit_id',
        'material_id',
        'cost_type',
        'item_name',
        'unit_name',
        'work_component',
        'period',
        'quantity',
        'unit_price',
        'total_amount'
    ];

    protected function casts(): array
    {
        return [
            'period' => 'date:Y-m-d',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2'
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(
            Budget::class,
            'budget_id'
        );
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(
            Material::class,
            'material_id'
        );
    }

    // Unit tujuan pembebanan biaya.
    // NULL berarti biaya bersama proyek.
    public function unit(): BelongsTo
    {
        return $this->belongsTo(
            Unit::class,
            'unit_id'
        );
    }

    public function realizationDetails(): HasMany
    {
        return $this->hasMany(
            CostRealizationDetail::class
        );
    }

    // Nama kategori biaya untuk tampilan.
    public function getCostTypeLabelAttribute(): string
    {
        return self::COST_TYPES[$this->cost_type]
            ?? 'Tidak Diketahui';
    }

    // Nama item berdasarkan snapshot anggaran.
    public function getItemLabelAttribute(): string
    {
        return $this->item_name
            ?: $this->material?->name
            ?: 'Komponen Biaya';
    }

    // Satuan berdasarkan snapshot anggaran.
    public function getUnitLabelAttribute(): string
    {
        return $this->unit_name
            ?: $this->material?->unit_name
            ?: '-';
    }

    // Label pembebanan biaya pembangunan.
    public function getAllocationLabelAttribute(): string
    {
        if ($this->unit_id === null) {
            return 'Bersama Proyek';
        }

        return $this->unit?->code
            ?? ('Unit ID ' . $this->unit_id);
    }

    // Filter berdasarkan kategori biaya.
    public function scopeWithCostType(
        Builder $query,
        string $costType
    ): Builder
    {
        return $query->where(
            'cost_type',
            $costType
        );
    }
}