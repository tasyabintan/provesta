<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Budget;
use App\Models\Buyer;
use App\Models\BuyerScreening;
use App\Models\CostRealization;
use App\Models\Journal;
use App\Models\Payment;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class ManagementDashboardService
{
    /**
     * Ringkasan transaksi, bukan laporan laba rugi atau pengakuan pendapatan.
     * Seluruh penjumlahan nominal dilakukan oleh MySQL pada kolom DECIMAL.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(5);
        $periods = [];

        for ($index = 0; $index < 6; $index++) {
            $month = $start->addMonths($index);
            $end = $month->endOfMonth();

            $periods[] = [
                'label' => $month->translatedFormat('M Y'),
                'bookings' => Booking::query()
                    ->where('status', 'confirmed')
                    ->whereBetween('booking_date', [$month->toDateString(), $end->toDateString()])
                    ->count(),
                'payments' => Payment::query()
                    ->where('status', 'verified')
                    ->whereBetween('payment_date', [$month->toDateString(), $end->toDateString()])
                    ->count(),
            ];
        }

        $maxCount = max(1, ...array_merge(
            array_column($periods, 'bookings'),
            array_column($periods, 'payments')
        ));

        foreach ($periods as &$period) {
            $period['booking_width'] = (int) round($period['bookings'] * 100 / $maxCount);
            $period['payment_width'] = (int) round($period['payments'] * 100 / $maxCount);
        }
        unset($period);

        return [
            'totalUnits' => Unit::query()->count(),
            'availableUnits' => Unit::query()->where('status', 'available')->count(),
            'reservedUnits' => Unit::query()->where('status', 'reserved')->count(),
            'soldUnits' => Unit::query()->where('status', 'sold')->count(),
            'buyerCount' => Buyer::query()->count(),
            'confirmedCount' => Booking::query()->where('status', 'confirmed')->count(),
            'confirmedValue' => (string) Booking::query()->where('status', 'confirmed')->sum('agreed_price'),
            'verifiedPaymentCount' => Payment::query()->where('status', 'verified')->count(),
            'verifiedPaymentValue' => (string) Payment::query()->where('status', 'verified')->sum('amount'),
            'pendingPaymentCount' => Payment::query()->where('status', 'pending')->count(),
            'pendingScreeningCount' => BuyerScreening::query()->where('status', 'pending')->count(),
            'approvedBudgetCount' => Budget::query()->where('status', 'approved')->count(),
            'approvedBudgetValue' => (string) Budget::query()->where('status', 'approved')->sum('total_amount'),
            'realizationValue' => (string) CostRealization::query()->sum('total_amount'),
            'postedJournalCount' => Journal::query()->where('status', 'posted')->count(),
            'latestBookings' => Booking::query()->with(['unit', 'buyer'])
                ->orderByDesc('booking_date')->orderByDesc('id')->limit(5)->get(),
            'latestPayments' => Payment::query()->with('allocations.booking.buyer')
                ->orderByDesc('payment_date')->orderByDesc('id')->limit(5)->get(),
            'periods' => $periods,
        ];
    }
}
