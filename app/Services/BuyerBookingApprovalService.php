<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Buyer;
use App\Models\Unit;
use App\Models\User;
use App\Support\DecimalAmount;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Dua tahap: pembeli mengajukan, Accounting menyetujui dan membuat jadwal. */
final class BuyerBookingApprovalService
{
    public function submit(User $user, array $data): Booking
    {
        if (!$user->hasRole('Pembeli')) abort(403);

        return DB::transaction(function () use ($user, $data): Booking {
            // Unit selalu dikunci sebelum memeriksa status untuk menghindari double booking.
            $unit = Unit::query()->lockForUpdate()->findOrFail($data['unit_id']);
            if ($unit->status !== 'available' || $unit->bookings()
                ->whereIn('status', ['pending', 'confirmed', 'completed'])->exists()) {
                throw ValidationException::withMessages(['unit_id' => 'Unit tidak tersedia atau sedang diajukan pembeli lain.']);
            }
            $buyer = Buyer::query()->where('user_id', $user->id)->first();
            if (!$buyer) {
                throw ValidationException::withMessages(['unit_id' => 'Lengkapi Profil Saya terlebih dahulu.']);
            }
            if (!$buyer->screenings()->where('status', 'approved')->exists()) {
                throw ValidationException::withMessages(['unit_id' => 'Screening harus disetujui Accounting sebelum memesan unit.']);
            }

            $price = DecimalAmount::cents((string) $unit->sale_price);
            $dp = DecimalAmount::cents((string) $data['planned_dp']);
            $count = (int) $data['installment_count'];
            // Minimal 25% dari harga unit. Gunakan integer sen untuk menghindari pembulatan float.
            $minimumDp = intdiv($price + 3, 4);
            if ($dp < $minimumDp || $dp >= $price || $price - $dp < $count) {
                throw ValidationException::withMessages(['planned_dp' => 'DP minimal 25% dari harga unit (Rp'.number_format($minimumDp / 100, 2, ',', '.').'), harus lebih kecil dari harga unit, dan sisanya harus cukup untuk cicilan.']);
            }

            $booking = Booking::query()->create([
                'buyer_id' => $buyer->id,
                'unit_id' => $unit->id,
                'booking_number' => 'TMP-'.Str::uuid(),
                'booking_date' => now()->toDateString(),
                'agreed_price' => $unit->sale_price,
                'planned_dp' => $data['planned_dp'],
                'installment_count' => $count,
                'first_due_date' => $data['first_due_date'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);
            $booking->update(['booking_number' => sprintf('BOOK-%s-%06d', now()->format('Y'), $booking->id)]);
            $unit->update(['status' => 'reserved']);
            $this->audit($user, $booking, 'booking.submitted', ['status' => 'pending']);
            return $booking->refresh();
        }, 3);
    }

    public function approve(User $user, Booking $booking, InstallmentService $installments): Booking
    {
        if (!$user->hasRole('Departemen Accounting')) abort(403);
        return DB::transaction(function () use ($user, $booking, $installments): Booking {
            $unitId = $booking->unit_id;
            $unit = Unit::query()->lockForUpdate()->findOrFail($unitId);
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($booking->status !== 'pending' || $unit->status !== 'reserved') {
                throw ValidationException::withMessages(['booking' => 'Pengajuan sudah diproses atau status unit berubah.']);
            }
            if (Booking::query()->where('unit_id', $unitId)->where('id', '<>', $booking->id)
                ->whereIn('status', ['confirmed', 'completed'])->exists()) {
                throw ValidationException::withMessages(['booking' => 'Unit telah terikat transaksi lain.']);
            }
            if (!$booking->buyer?->screenings()->where('status', 'approved')->exists()) {
                throw ValidationException::withMessages(['booking' => 'Screening pembeli belum disetujui.']);
            }
            if (!$booking->installment_count || !$booking->first_due_date) {
                throw ValidationException::withMessages(['booking' => 'Rencana cicilan pada pengajuan belum lengkap.']);
            }

            $price = DecimalAmount::cents((string) $booking->agreed_price);
            $dp = DecimalAmount::cents((string) $booking->planned_dp);
            $remaining = $price - $dp;
            $count = (int) $booking->installment_count;
            $minimumDp = intdiv($price + 3, 4);
            if ($dp < $minimumDp || $dp >= $price || $remaining < $count || $count < 1 || $count > 36) {
                throw ValidationException::withMessages(['booking' => 'Rencana cicilan tidak valid: DP minimal 25% dari harga unit dan harus menyisakan nominal untuk cicilan.']);
            }

            $booking->update(['status' => 'confirmed']);
            $lines = [];
            if ($dp > 0) {
                $lines[] = ['installment_number' => 1, 'due_date' => now()->toDateString(), 'amount' => DecimalAmount::format($dp)];
            }
            $base = intdiv($remaining, $count);
            $first = CarbonImmutable::parse($booking->first_due_date);
            for ($i = 0; $i < $count; $i++) {
                $cents = $i === $count - 1 ? $remaining - $base * ($count - 1) : $base;
                $lines[] = [
                    'installment_number' => count($lines) + 1,
                    'due_date' => $first->addMonthsNoOverflow($i)->toDateString(),
                    'amount' => DecimalAmount::format($cents),
                ];
            }
            $installments->create($user, $booking, $lines);
            $this->audit($user, $booking, 'booking.approved', ['status' => 'confirmed']);
            return $booking->refresh();
        }, 3);
    }

    public function reject(User $user, Booking $booking, string $reason): Booking
    {
        if (!$user->hasRole('Departemen Accounting')) abort(403);
        return DB::transaction(function () use ($user, $booking, $reason): Booking {
            $unit = Unit::query()->lockForUpdate()->findOrFail($booking->unit_id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($booking->status !== 'pending') {
                throw ValidationException::withMessages(['booking' => 'Pengajuan sudah diproses.']);
            }
            $booking->update(['status' => 'rejected', 'notes' => trim(($booking->notes ? $booking->notes."\n" : '').'Alasan penolakan: '.$reason)]);
            // Jangan membuka unit jika ada transaksi lain yang masih aktif.
            $active = Booking::query()->where('unit_id', $unit->id)
                ->where('id', '<>', $booking->id)->whereIn('status', ['pending', 'confirmed', 'completed'])->exists();
            if (!$active && $unit->status === 'reserved') $unit->update(['status' => 'available']);
            $this->audit($user, $booking, 'booking.rejected', ['status' => 'rejected', 'reason' => $reason]);
            return $booking->refresh();
        }, 3);
    }

    private function audit(User $actor, Booking $booking, string $action, array $newValues): void
    {
        AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'entity_type' => Booking::class,
            'entity_id' => $booking->id,
            'new_values' => $newValues,
        ]);
    }
}
