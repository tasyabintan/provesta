<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Buyer;
use App\Models\PaymentAllocation;
use App\Support\DecimalAmount;

/** Satu sumber data untuk kartu pengingat dan form bukti transfer. */
final class BuyerDueTermService
{
    public function available(Buyer $buyer): array
    {
        $bookings = Booking::query()
            ->with(['unit', 'installments'])
            ->where('buyer_id', $buyer->id)
            ->where('status', 'confirmed')
            ->get();

        $rows = [];
        foreach ($bookings as $booking) {
            foreach ($booking->installments as $term) {
                $verified = PaymentAllocation::query()
                    ->where('booking_id', $booking->id)
                    ->where('installment_schedule_id', $term->id)
                    ->whereHas('payment', fn ($query) => $query->where('status', 'verified'))
                    ->sum('allocated_amount');
                $pending = PaymentAllocation::query()
                    ->where('booking_id', $booking->id)
                    ->where('installment_schedule_id', $term->id)
                    ->whereHas('payment', fn ($query) => $query->where('status', 'pending'))
                    ->exists();
                $remaining = DecimalAmount::cents((string) $term->amount)
                    - DecimalAmount::cents((string) $verified);

                // Pembayaran pending belum melunasi, tetapi tidak boleh diajukan dua kali.
                if ($remaining <= 0 || $pending) {
                    continue;
                }
                $rows[] = [
                    'booking_id' => (int) $booking->id,
                    'booking_number' => $booking->booking_number,
                    'unit' => $booking->unit?->code ?? '-',
                    'schedule_id' => (int) $term->id,
                    'number' => (int) $term->installment_number,
                    'remaining' => DecimalAmount::format($remaining),
                    'due_date' => $term->due_date?->format('d/m/Y'),
                    'due_sort' => $term->due_date?->format('Y-m-d') ?? '9999-12-31',
                ];
            }
        }
        usort($rows, static fn (array $a, array $b): int =>
            strcmp($a['due_sort'], $b['due_sort']) ?: ($a['schedule_id'] <=> $b['schedule_id']));
        return $rows;
    }

    public function nearest(Buyer $buyer): ?array
    {
        return $this->available($buyer)[0] ?? null;
    }
}
