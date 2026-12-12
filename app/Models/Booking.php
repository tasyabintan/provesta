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
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'first_due_date' => 'date',
            'installment_count' => 'integer',
            'agreed_price' => 'decimal:2',
            'planned_dp' => 'decimal:2',

            // Informasi serah terima properti
            'handover_date' => 'date',
            'revenue_recognized_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PEMBELI
    |--------------------------------------------------------------------------
    */

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(
            Buyer::class,
            'buyer_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI UNIT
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
    | RELASI JADWAL CICILAN
    |--------------------------------------------------------------------------
    */

    public function installments(): HasMany
    {
        return $this->hasMany(
            InstallmentSchedule::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI ALOKASI PEMBAYARAN
    |--------------------------------------------------------------------------
    */

    public function allocations(): HasMany
    {
        return $this->hasMany(
            PaymentAllocation::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PETUGAS SERAH TERIMA
    |--------------------------------------------------------------------------
    */

    public function handoverOfficer(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'handover_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS SERAH TERIMA
    |--------------------------------------------------------------------------
    */

    public function getIsHandedOverAttribute(): bool
    {
        return $this->handover_date !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS PENGAKUAN PENDAPATAN
    |--------------------------------------------------------------------------
    */

    public function getIsRevenueRecognizedAttribute(): bool
    {
        return $this->revenue_recognized_at !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER STATUS PEMESANAN
    |--------------------------------------------------------------------------
    */

    public function scopeWithStatus(
        Builder $query,
        string $status
    ): Builder
    {
        return $query->where(
            'status',
            $status
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER SERAH TERIMA
    |--------------------------------------------------------------------------
    */

    public function scopeHandedOver(
        Builder $query
    ): Builder
    {
        return $query->whereNotNull(
            'handover_date'
        );
    }

    public function scopeNotHandedOver(
        Builder $query
    ): Builder
    {
        return $query->whereNull(
            'handover_date'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER PENGAKUAN PENDAPATAN
    |--------------------------------------------------------------------------
    */

    public function scopeRevenueRecognized(
        Builder $query
    ): Builder
    {
        return $query->whereNotNull(
            'revenue_recognized_at'
        );
    }

    public function scopeRevenueNotRecognized(
        Builder $query
    ): Builder
    {
        return $query->whereNull(
            'revenue_recognized_at'
        );
    }
}