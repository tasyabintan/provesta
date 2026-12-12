<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyCostAllocation extends Model
{
    protected $fillable = [
        'project_id',
        'unit_id',
        'allocation_basis_points',
        'allocation_basis',
        'reference_number',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'allocation_basis_points' => 'integer',
            'allocated_amount' => 'decimal:2',
            'shared_cost_snapshot' => 'decimal:2',
            'approved_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PROYEK PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function project(): BelongsTo
    {
        return $this->belongsTo(
            ConstructionProject::class,
            'project_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI UNIT PROPERTI
    |--------------------------------------------------------------------------
    */

    public function unit(): BelongsTo
    {
        return $this->belongsTo(
            Unit::class,
            'unit_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PETUGAS PEMBUAT ALOKASI
    |--------------------------------------------------------------------------
    */

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PETUGAS PERSETUJUAN ALOKASI
    |--------------------------------------------------------------------------
    */

    public function approver(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'approved_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PERSENTASE ALOKASI
    |--------------------------------------------------------------------------
    */

    public function getAllocationPercentageAttribute(): string
    {
        return number_format(
            $this->allocation_basis_points / 100,
            2,
            '.',
            ''
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS PERSETUJUAN
    |--------------------------------------------------------------------------
    */

    public function getIsApprovedAttribute(): bool
    {
        return $this->approved_at !== null
            && $this->approved_by !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS FINALISASI
    |--------------------------------------------------------------------------
    */

    public function getIsFinalizedAttribute(): bool
    {
        return $this->is_approved
            && $this->finalized_at !== null
            && $this->allocated_amount !== null
            && $this->shared_cost_snapshot !== null;
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->is_finalized) {
            return 'Difinalisasi';
        }

        if ($this->is_approved) {
            return 'Disetujui';
        }

        return 'Menunggu Persetujuan';
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER ALOKASI
    |--------------------------------------------------------------------------
    */

    public function scopeForProject(
        Builder $query,
        int $projectId
    ): Builder
    {
        return $query->where(
            'project_id',
            $projectId
        );
    }

    public function scopeApproved(
        Builder $query
    ): Builder
    {
        return $query
            ->whereNotNull('approved_at')
            ->whereNotNull('approved_by');
    }
}