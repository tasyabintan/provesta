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
        'reference_number',
        'total_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'realization_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * Relasi unit historis.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * RAB yang menjadi dasar realisasi.
     */
    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class, 'budget_id');
    }

    /**
     * Pengguna yang mencatat realisasi.
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Seluruh rincian biaya aktual.
     */
    public function details(): HasMany
    {
        return $this->hasMany(CostRealizationDetail::class);
    }

    /**
     * Nama proyek pembangunan.
     */
    public function getProjectNameAttribute(): string
    {
        return $this->budget?->project?->project_name
            ?? (
                'Pembangunan '
                . ($this->unit?->code ?? '-')
            );
    }

    /**
     * Daftar unit dalam proyek pembangunan.
     */
    public function getProjectUnitCodesAttribute(): string
    {
        $project = $this->budget?->project;

        if ($project) {
            return $project->units
                ->pluck('code')
                ->implode(', ') ?: '-';
        }

        return $this->unit?->code ?? '-';
    }

    /**
     * Pemeriksaan komponen tambahan di luar RAB.
     */
    public function getHasUnbudgetedCostsAttribute(): bool
    {
        return $this->details
            ->contains(
                fn ($detail) =>
                    $detail->budget_detail_id === null
            );
    }

    /**
     * Filter realisasi berdasarkan proyek.
     */
    public function scopeForProject(
        Builder $query,
        int $projectId
    ): Builder
    {
        return $query->whereHas(
            'budget',
            fn ($budgetQuery) =>
                $budgetQuery->where(
                    'project_id',
                    $projectId
                )
        );
    }

    /**
     * Filter realisasi berdasarkan RAB.
     */
    public function scopeForBudget(
        Builder $query,
        int $budgetId
    ): Builder
    {
        return $query->where('budget_id', $budgetId);
    }
}