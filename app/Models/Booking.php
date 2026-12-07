<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'buyer_id',
        'unit_id',
        'booking_number',
        'booking_date',
        'agreed_price',
        'planned_dp',
        'installment_count',
        'first_due_date',
        'status',
        'notes'
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'first_due_date' => 'date',
            'installment_count' => 'integer',
            'agreed_price' => 'decimal:2',
            'planned_dp' => 'decimal:2'
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class, 'buyer_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(InstallmentSchedule::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
