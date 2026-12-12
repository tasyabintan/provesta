<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\AuditLog;
use App\Models\Buyer;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function create(User $actor, array $data): Booking
    {
        return DB::transaction(function () use ($actor, $data): Booking {
            $unit = Unit::query()->lockForUpdate()->findOrFail($data['unit_id']);
            if ($unit->status !== 'available') {
                throw ValidationException::withMessages(['unit_id' => 'Unit tidak tersedia untuk dipesan.']);
            }

            if ($actor->can('sales.manage')) {
                if (!isset($data['buyer_id'])) {
                    throw ValidationException::withMessages(['buyer_id' => 'Pilih pembeli.']);
                }
                $buyer = Buyer::query()->findOrFail($data['buyer_id']);
            } else {
                $buyer = Buyer::query()->where('user_id', $actor->id)->first();
                if (!$buyer) {
                    throw ValidationException::withMessages(['buyer_id' => 'Lengkapi data pembeli terlebih dahulu.']);
                }
            }

            if (!$buyer->screenings()->where('status', 'approved')->exists()) {
                throw ValidationException::withMessages(['buyer_id' => 'Screening pembeli harus disetujui sebelum pemesanan.']);
            }

            if ($unit->bookings()->whereIn('status', ['confirmed', 'completed'])->exists()) {
                throw ValidationException::withMessages(['unit_id' => 'Unit sudah memiliki transaksi aktif.']);
            }

            if (\App\Support\Money::compare((string) $data['planned_dp'], (string) $unit->sale_price) > 0) {
                throw ValidationException::withMessages(['planned_dp' => 'DP tidak boleh melebihi harga jual unit.']);
            }

            $booking = Booking::create([
                'buyer_id' => $buyer->id,
                'unit_id' => $unit->id,
                'booking_number' => 'TMP-'.(string) \Illuminate\Support\Str::uuid(),
                'booking_date' => now()->toDateString(),
                'agreed_price' => $unit->sale_price,
                'planned_dp' => $data['planned_dp'],
                'status' => 'confirmed',
                'notes' => $data['notes'] ?? null,
            ]);
            $booking->update(['booking_number' => sprintf('BOOK-%s-%06d', now()->format('Y'), $booking->id)]);
            $unit->update(['status' => 'reserved']);
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'booking.confirmed',
                'entity_type' => Booking::class,
                'entity_id' => $booking->id,
                'old_values' => null,
                'new_values' => ['status' => 'confirmed', 'unit_id' => $unit->id],
            ]);
            return $booking->refresh();
        }, 3);
    }

    public function cancel(User $actor, Booking $booking): Booking
    {
        return DB::transaction(function () use ($actor, $booking): Booking {
            $unit = Unit::query()->lockForUpdate()->findOrFail($booking->unit_id);
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($lockedBooking->status !== 'confirmed') {
                throw ValidationException::withMessages(['booking' => 'Hanya pemesanan terkonfirmasi yang dapat dibatalkan.']);
            }
            if ($lockedBooking->allocations()->whereHas('payment', fn ($query) => $query->where('status', 'verified'))->exists()) {
                throw ValidationException::withMessages(['booking' => 'Pemesanan yang sudah dibayar harus melalui proses pengembalian/koreksi berotorisasi.']);
            }
            if (
                $lockedBooking->handover_date !== null
                || $lockedBooking->revenue_recognized_at !== null
                || \App\Models\Journal::query()
                    ->where('source_type', Booking::class)
                    ->where('source_id', $lockedBooking->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'Properti yang sudah diserahkan tidak dapat dibatalkan langsung.',
                ]);
            }

            $lockedBooking->update(['status' => 'cancelled']);
            $unit->update(['status' => 'available']);
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'booking.cancelled',
                'entity_type' => Booking::class,
                'entity_id' => $lockedBooking->id,
                'old_values' => ['status' => 'confirmed'],
                'new_values' => ['status' => 'cancelled'],
            ]);
            return $lockedBooking->refresh();
        }, 3);
    }
}
