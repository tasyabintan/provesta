<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\InstallmentSchedule;
use App\Models\Journal;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    private function paidCents(Booking $booking, ?int $scheduleId = null): int
    {
        $query = PaymentAllocation::query()
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->where('payment_allocations.booking_id', $booking->id)
            ->where('payments.status', 'verified');
        if ($scheduleId !== null) {
            $query->where('payment_allocations.installment_schedule_id', $scheduleId);
        }
        return DecimalAmount::cents((string) ($query->sum('payment_allocations.allocated_amount') ?? '0'));
    }

    public function submit(User $actor, array $data): Payment
    {
        return DB::transaction(function () use ($actor, $data): Payment {
            $booking = Booking::query()->lockForUpdate()->findOrFail($data['booking_id']);
            if ($booking->status !== 'confirmed') {
                throw ValidationException::withMessages(['booking_id' => 'Pemesanan belum terkonfirmasi.']);
            }
            $schedule = InstallmentSchedule::query()->where('booking_id', $booking->id)
                ->lockForUpdate()->findOrFail($data['installment_schedule_id']);
            $amount = DecimalAmount::cents((string) $data['amount']);
            if ($amount <= 0 || $amount > DecimalAmount::cents((string) $schedule->amount) - $this->paidCents($booking, $schedule->id)) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa termin atau tidak valid.']);
            }
            if ($amount > DecimalAmount::cents((string) $booking->agreed_price) - $this->paidCents($booking)) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa tagihan.']);
            }
            $payment = Payment::create([
                'payment_number' => 'TMP-'.Str::uuid(),
                'payment_date' => $data['payment_date'],
                'amount' => DecimalAmount::format($amount),
                'payment_type' => $data['payment_type'],
                'payment_method' => $data['payment_method'],
                'reference_number' => $data['reference_number'] ?? null,
                'status' => 'pending',
            ]);
            $payment->update(['payment_number' => sprintf('PAY-%s-%06d', now()->format('Y'), $payment->id)]);
            PaymentAllocation::create([
                'booking_id' => $booking->id,
                'payment_id' => $payment->id,
                'installment_schedule_id' => $schedule->id,
                'allocated_amount' => DecimalAmount::format($amount),
            ]);
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'payment.submitted',
                'entity_type' => Payment::class,
                'entity_id' => $payment->id,
                'old_values' => null,
                'new_values' => ['status' => 'pending', 'amount' => $payment->amount],
            ]);
            return $payment->load('allocations');
        }, 3);
    }

    public function reject(User $actor, Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($actor, $payment, $reason): Payment {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'Pembayaran sudah diproses sebelumnya.']);
            }
            $locked->update(['status' => 'rejected']);
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'payment.rejected',
                'entity_type' => Payment::class,
                'entity_id' => $locked->id,
                'old_values' => ['status' => 'pending'],
                'new_values' => ['status' => 'rejected', 'reason' => $reason],
            ]);
            return $locked;
        }, 3);
    }

    public function verify(User $actor, Payment $payment): Payment
    {
        return DB::transaction(function () use ($actor, $payment): Payment {
            $ref = PaymentAllocation::query()->where('payment_id', $payment->id)->firstOrFail();
            $booking = Booking::query()->lockForUpdate()->findOrFail($ref->booking_id);
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'Pembayaran sudah diproses sebelumnya.']);
            }
            $allocations = $locked->allocations()->get();
            if ($allocations->count() !== 1 || $booking->status !== 'confirmed') {
                throw ValidationException::withMessages(['payment' => 'Alokasi atau status pemesanan tidak valid.']);
            }
            $allocation = $allocations->first();
            $schedule = InstallmentSchedule::query()->where('booking_id', $booking->id)
                ->lockForUpdate()->findOrFail($allocation->installment_schedule_id);
            $amount = DecimalAmount::cents((string) $locked->amount);
            if ($amount !== DecimalAmount::cents((string) $allocation->allocated_amount)
                || $amount > DecimalAmount::cents((string) $schedule->amount) - $this->paidCents($booking, $schedule->id)
                || $amount > DecimalAmount::cents((string) $booking->agreed_price) - $this->paidCents($booking)) {
                throw ValidationException::withMessages(['payment' => 'Nominal terverifikasi akan melampaui tagihan.']);
            }
            $cash = Account::query()->where('code', '1101')->where('is_active', true)->first();
            $recognized = $booking->revenue_recognized_at !== null;

            if (
                $recognized !== ($booking->handover_date !== null)
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'Status pengakuan pendapatan tidak konsisten.',
                ]);
            }

            if ($recognized) {

                if (
                    $locked->payment_date->format('Y-m-d')
                        < $booking->handover_date->format('Y-m-d')
                    || !Journal::query()
                        ->where('source_type', Booking::class)
                        ->where('source_id', $booking->id)
                        ->where('status', 'posted')
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'payment' => 'Tanggal pembayaran atau jurnal serah terima tidak valid.',
                    ]);
                }
            }

            $creditCode = $recognized ? '1102' : '2101';

            $advance = Account::query()
                ->where('code', $creditCode)
                ->where('type', $recognized ? 'asset' : 'liability')
                ->where('is_active', true)
                ->first();
            if (!$cash || !$advance) {
                throw ValidationException::withMessages(['accounts' => 'Akun kas atau akun kredit pembayaran belum tersedia atau tidak aktif.']);
            }
            if (Journal::query()->where('source_type', Payment::class)->where('source_id', $locked->id)->exists()) {
                throw ValidationException::withMessages(['payment' => 'Jurnal transaksi ini sudah ada.']);
            }
            $journal = Journal::create([
                'journal_number' => 'TMP-'.Str::uuid(),
                'journal_date' => $locked->payment_date,
                'source_type' => Payment::class,
                'source_id' => $locked->id,
                'status' => 'posted',
                'description' => 'Penerimaan pembayaran untuk pemesanan '.$booking->booking_number,
                'created_by' => $actor->id,
                'posted_at' => now(),
            ]);
            $journal->update(['journal_number' => sprintf('JRN-%s-%06d', now()->format('Y'), $journal->id)]);
            $journal->details()->create([
                'account_id' => $cash->id, 'debit' => DecimalAmount::format($amount),
                'credit' => '0.00', 'description' => 'Penerimaan kas',
            ]);
            $journal->details()->create([
                'account_id' => $advance->id, 'debit' => '0.00',
                'credit' => DecimalAmount::format($amount), 'description' => $recognized
                    ? 'Pelunasan piutang usaha'
                    : 'Titipan pembayaran pembeli',
            ]);
            $locked->update(['status' => 'verified', 'verified_by' => $actor->id, 'verified_at' => now()]);
            if ($this->paidCents($booking, $schedule->id) === DecimalAmount::cents((string) $schedule->amount)) {
                $schedule->update(['status' => 'paid']);
            }
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'payment.verified',
                'entity_type' => Payment::class,
                'entity_id' => $locked->id,
                'old_values' => ['status' => 'pending'],
                'new_values' => ['status' => 'verified', 'journal_id' => $journal->id],
            ]);
            return $locked->load('allocations');
        }, 3);
    }
}
