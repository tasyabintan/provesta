<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class OperatingExpense extends Model
{
    public const ACCOUNT_CODES = [
        '6101',
        '6102',
        '6103',
        '6104',
        '6105',
    ];

    protected $fillable = [
        'expense_number',
        'expense_date',
        'account_id',
        'amount',
        'payment_method',
        'reference_number',
        'description',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'recorded_by'
        );
    }

    public function journal(): MorphOne
    {
        return $this->morphOne(
            Journal::class,
            'source'
        );
    }
}