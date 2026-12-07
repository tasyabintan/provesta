<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\InstallmentSchedule;
use App\Models\User;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InstallmentService
{
    public function create(User $user, Booking $booking, array $lines): array
    {
        return DB::transaction(function () use ($user, $booking, $lines): array {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($locked->status !== 'confirmed') {
                throw ValidationException::withMessages(['booking' => 'Pemesanan harus berstatus confirmed.']);
            }
            if ($locked->installments()->exists() || $locked->allocations()->exists()) {
                throw ValidationException::withMessages(['installments' => 'Jadwal sudah dibuat atau pembayaran telah dimulai.']);
            }
            $sum = 0;
            foreach ($lines as $line) {
                $value = DecimalAmount::cents((string) $line['amount']);
                if ($value <= 0) {
                    throw ValidationException::withMessages(['installments' => 'Semua nilai cicilan harus lebih dari nol.']);
                }
                $sum += $value;
            }
            if ($sum !== DecimalAmount::cents((string) $locked->agreed_price)) {
                throw ValidationException::withMessages(['installments' => 'Jumlah semua termin harus sama dengan harga yang disepakati.']);
            }
            $created = [];
            foreach ($lines as $line) {
                $created[] = InstallmentSchedule::create([
                    'booking_id' => $locked->id,
                    'created_by' => $user->id,
                    'installment_number' => $line['installment_number'],
                    'due_date' => $line['due_date'],
                    'amount' => DecimalAmount::format(DecimalAmount::cents((string) $line['amount'])),
                    'status' => 'unpaid',
                ])->toArray();
            }
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'installments.created',
                'entity_type' => Booking::class,
                'entity_id' => $locked->id,
                'old_values' => null,
                'new_values' => ['schedule' => $created],
            ]);
            return $created;
        }, 3);
    }
}
