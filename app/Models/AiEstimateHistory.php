<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiEstimateHistory extends Model
{
    protected $fillable = [
        'budget_id',
        'requested_by',
        'status',
        'input_parameters',
        'estimate_result',
        'error_message',
        'reviewed_at'
    ];

    protected function casts(): array
    {
        return [
            'input_parameters' => 'array',
            'estimate_result' => 'array',
            'reviewed_at' => 'datetime'
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class, 'budget_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
