<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
        'construction_status',
        'image_path',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:2',
            'final_cost' => 'decimal:2',
            'cost_finalized_at' => 'datetime',
            'construction_completed_date' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PEMESANAN
    |--------------------------------------------------------------------------
    */

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI ANGGARAN
    |--------------------------------------------------------------------------
    */

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PROYEK PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function constructionProjects(): BelongsToMany
    {
        return $this->belongsToMany(
            ConstructionProject::class,
            'construction_project_units',
            'unit_id',
            'project_id'
        )->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI REALISASI BIAYA
    |--------------------------------------------------------------------------
    */

    public function costRealizations(): HasMany
    {
        return $this->hasMany(CostRealization::class);
    }

    public function costRealizationDetails(): HasMany
    {
        return $this->hasMany(
            CostRealizationDetail::class,
            'unit_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PETUGAS FINALISASI BIAYA
    |--------------------------------------------------------------------------
    */

    public function propertyCostAllocations(): HasMany
    {
        return $this->hasMany(
            PropertyCostAllocation::class,
            'unit_id'
        );
    }


    public function costFinalizer(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'cost_finalized_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function getIsConstructionCompletedAttribute(): bool
    {
        return $this->construction_status === 'completed';
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS FINALISASI BIAYA
    |--------------------------------------------------------------------------
    */

    public function getIsCostFinalizedAttribute(): bool
    {
        return $this->final_cost !== null
            && $this->cost_finalized_at !== null
            && $this->cost_finalized_by !== null
            && $this->construction_completed_date !== null
            && filled($this->completion_reference);
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS KESIAPAN PROPERTI
    |--------------------------------------------------------------------------
    */

    public function getIsReadyForHandoverAttribute(): bool
    {
        return $this->is_construction_completed
            && $this->is_cost_finalized
            && $this->status === 'reserved';
    }

    /*
    |--------------------------------------------------------------------------
    | LABEL STATUS PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function getConstructionStatusLabelAttribute(): string
    {
        return match ($this->construction_status) {
            'not_started' => 'Belum Dibangun',
            'in_progress' => 'Dalam Pembangunan',
            'completed' => 'Selesai Dibangun',
            default => 'Belum Diatur',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | LABEL STATUS FINALISASI
    |--------------------------------------------------------------------------
    */

    public function getCostFinalizationLabelAttribute(): string
    {
        return $this->is_cost_finalized
            ? 'Biaya Perolehan Final'
            : 'Belum Difinalisasi';
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER STATUS PENJUALAN
    |--------------------------------------------------------------------------
    */

    public function scopeWithStatus(
        Builder $query,
        string $status
    ): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeWithCode(
        Builder $query,
        string $code
    ): Builder
    {
        return $query->where('code', $code);
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER STATUS PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function scopeConstructionCompleted(
        Builder $query
    ): Builder
    {
        return $query->where(
            'construction_status',
            'completed'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER FINALISASI BIAYA
    |--------------------------------------------------------------------------
    */

    public function scopeCostFinalized(
        Builder $query
    ): Builder
    {
        return $query
            ->whereNotNull('final_cost')
            ->whereNotNull('cost_finalized_at')
            ->whereNotNull('cost_finalized_by')
            ->whereNotNull('construction_completed_date')
            ->whereNotNull('completion_reference')
            ->where('completion_reference', '<>', '');
    }

    public function scopeCostNotFinalized(
        Builder $query
    ): Builder
    {
        return $query->where(function ($q) {

            $q->whereNull('final_cost')
                ->orWhereNull('cost_finalized_at')
                ->orWhereNull('cost_finalized_by')
                ->orWhereNull('construction_completed_date')
                ->orWhereNull('completion_reference')
                ->orWhere('completion_reference', '');
        });
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER UNIT YANG MEMENUHI SYARAT RAB
    |--------------------------------------------------------------------------
    */

    public function scopeEligibleForBudget(
        Builder $query
    ): Builder
    {
        return $query
            ->whereIn('construction_status', [
                'not_started',
                'in_progress',
            ])
            ->whereNull('cost_finalized_at')
            ->whereDoesntHave('constructionProjects')
            ->whereDoesntHave('budgets');
    }
}