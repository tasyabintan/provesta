<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\InstallmentSchedule;
use App\Models\PaymentAllocation;
use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ManagementReportService
{
    public function units()
    {
        return Unit::query()->orderBy('code')->get(['id', 'code']);
    }

    public function sales(array $filters): array
    {
        $query = Booking::query()->with(['unit', 'buyer']);
        $this->dateFilter($query, 'booking_date', $filters);
        if (isset($filters['unit_id'])) {
            $query->where('unit_id', $filters['unit_id']);
        }

        return [
            'rows' => (clone $query)->orderByDesc('booking_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'count' => (clone $query)->count(),
            'confirmed_count' => (clone $query)->where('status', 'confirmed')->count(),
            'confirmed_value' => (string) (clone $query)->where('status', 'confirmed')->sum('agreed_price'),
        ];
    }

    public function receipts(array $filters): array
    {
        // Satu baris per alokasi: pembayaran yang terbagi ke banyak termin tidak dihitung berulang.
        $query = PaymentAllocation::query()
            ->with(['payment', 'booking.unit', 'booking.buyer', 'installmentSchedule'])
            ->whereHas('payment', function (Builder $q) use ($filters): void {
                $q->where('status', 'verified');
                if (isset($filters['from'])) {
                    $q->whereDate('payment_date', '>=', $filters['from']);
                }
                if (isset($filters['to'])) {
                    $q->whereDate('payment_date', '<=', $filters['to']);
                }
            });
        if (isset($filters['unit_id'])) {
            $query->whereHas('booking', fn (Builder $q) => $q->where('unit_id', $filters['unit_id']));
        }

        return [
            'rows' => (clone $query)->orderByDesc('id')->paginate(15)->withQueryString(),
            'allocations_count' => (clone $query)->count(),
            'verified_allocated_total' => (string) (clone $query)->sum('allocated_amount'),
        ];
    }

    public function installments(array $filters): array
    {
        $query = InstallmentSchedule::query()->with(['booking.unit', 'booking.buyer']);
        $this->dateFilter($query, 'due_date', $filters);
        if (isset($filters['unit_id'])) {
            $query->whereHas('booking', fn (Builder $q) => $q->where('unit_id', $filters['unit_id']));
        }

        return [
            'rows' => (clone $query)->orderBy('due_date')->orderBy('id')->paginate(15)->withQueryString(),
            'scheduled_total' => (string) (clone $query)->sum('amount'),
            'unpaid_count' => (clone $query)->where('status', 'unpaid')->count(),
            'total_count' => (clone $query)->count(),
        ];
    }

    private function dateFilter(Builder $query, string $column, array $filters): void
    {
        if (isset($filters['from'])) {
            $query->whereDate($column, '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->whereDate($column, '<=', $filters['to']);
        }
    }
}
