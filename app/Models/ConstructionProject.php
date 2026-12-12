<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConstructionProject extends Model
{
    protected $fillable = [
        'project_name',
        'start_date',
        'end_date',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    // Pembuat proyek pembangunan.
    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    // Satu proyek dapat mencakup banyak unit.
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(
            Unit::class,
            'construction_project_units',
            'project_id',
            'unit_id'
        )->withTimestamps();
    }

    // Satu proyek dapat mempunyai beberapa revisi RAB.
    public function propertyCostAllocations(): HasMany
    {
        return $this->hasMany(
            PropertyCostAllocation::class,
            'project_id'
        );
    }


    public function budgets(): HasMany
    {
        return $this->hasMany(
            Budget::class,
            'project_id'
        );
    }
}