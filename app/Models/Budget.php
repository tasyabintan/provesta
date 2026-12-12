<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Budget extends Model
{
    protected $fillable = [
        'project_id',
        'unit_id',
        'created_by',
        'approved_by',
        'budget_number',
        'revision_number',
        'status',
        'total_amount',
        'notes',
        'approved_at',
        'is_locked'
    ];

    protected function casts(): array
    {
        return [
            'revision_number' => 'integer',
            'total_amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'is_locked' => 'boolean'
        ];
    }

    // Relasi baru dengan proyek pembangunan.
    public function project(): BelongsTo
    {
        return $this->belongsTo(
            ConstructionProject::class,
            'project_id'
        );
    }

    // Relasi lama untuk kompatibilitas fitur sebelumnya.
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(BudgetDetail::class);
    }

    public function estimates(): HasMany
    {
        return $this->hasMany(AiEstimateHistory::class);
    }

    public function costRealizations(): HasMany
    {
        return $this->hasMany(CostRealization::class);
    }

    public function scopeWithStatus(
        Builder $query,
        string $status
    ): Builder
    {
        return $query->where('status', $status);
    }
}