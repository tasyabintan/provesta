<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Journal;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Unit;
use App\Models\User;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PropertyHandoverService
{
    public function handover(
        User $actor,
        Booking $booking,
        string $date,
        string $reference,
        bool $confirmed
    ): Journal {

        abort_unless(
            $actor->hasRole('Departemen Accounting')
            && $actor->can('sales.manage'),
            403
        );

        validator([
            'date' => $date,
            'reference' => $reference,
            'confirmed' => $confirmed,
        ], [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reference' => ['required', 'string', 'max:255'],
            'confirmed' => ['accepted'],
        ])->validate();

        return DB::transaction(function () use (
            $actor, $booking, $date, $reference
        ): Journal {

            $unit = Unit::query()
                ->lockForUpdate()
                ->findOrFail($booking->unit_id);

            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (
                $booking->unit_id !== $unit->id
                || $booking->status !== 'confirmed'
                || $booking->handover_date !== null
                || $booking->revenue_recognized_at !== null
            ) {
                $this->fail('Pemesanan tidak memenuhi syarat serah terima.');
            }

            if (
                !$unit->is_ready_for_handover
                || $unit->construction_status !== 'completed'
            ) {
                $this->fail('Pembangunan dan finalisasi biaya unit belum selesai.');
            }

            if (
                $date < $unit->construction_completed_date->format('Y-m-d')
                || $date < $booking->booking_date->format('Y-m-d')
            ) {
                $this->fail('Tanggal serah terima tidak valid.');
            }

            if ($unit->bookings()
                ->where('id', '<>', $booking->id)
                ->where(function ($q) {
                    $q->whereNotNull('handover_date')
                        ->orWhereNotNull('revenue_recognized_at');
                })->exists()) {
                $this->fail('Unit sudah diserahkan melalui pemesanan lain.');
            }

            if (Journal::query()
                ->where('source_type', Booking::class)
                ->where('source_id', $booking->id)
                ->exists()) {
                $this->fail('Jurnal pendapatan pemesanan sudah tersedia.');
            }

            $price = DecimalAmount::cents(
                (string) $booking->agreed_price
            );

            $cost = DecimalAmount::cents(
                (string) $unit->final_cost
            );

            if ($price <= 0 || $cost <= 0) {
                $this->fail('Harga jual atau biaya perolehan tidak valid.');
            }

            // Validasi jurnal penyelesaian pembangunan.

            $completion = Journal::query()
                ->where('source_type', Unit::class)
                ->where('source_id', $unit->id)
                ->with('details.account')
                ->first();

            $this->assertJournal(
                $completion,
                ['1105' => $cost, '1104' => -$cost],
                $unit->construction_completed_date->format('Y-m-d')
            );

            // Pemeriksaan seluruh pembayaran pemesanan.

            $allocations = PaymentAllocation::query()
                ->where('booking_id', $booking->id)
                ->with('payment')
                ->get();

            $paid = 0;
            $seen = [];

            foreach ($allocations as $allocation) {

                $payment = $allocation->payment;

                if (!$payment) {
                    $this->fail('Sumber pembayaran tidak ditemukan.');
                }

                if ($payment->status === 'pending') {
                    $this->fail('Selesaikan verifikasi pembayaran sebelum serah terima.');
                }

                if ($payment->status === 'rejected') {
                    continue;
                }

                if (
                    $payment->status !== 'verified'
                    || isset($seen[$payment->id])
                    || $payment->allocations()->count() !== 1
                ) {
                    $this->fail('Alokasi pembayaran tidak valid.');
                }

                $seen[$payment->id] = true;

                $amount = DecimalAmount::cents(
                    (string) $allocation->allocated_amount
                );

                $paymentDate = $payment->payment_date->format('Y-m-d');

                if (
                    $amount <= 0
                    || $amount !== DecimalAmount::cents((string) $payment->amount)
                    || $paymentDate > $date
                    || $amount > $price - $paid
                ) {
                    $this->fail('Nominal atau tanggal pembayaran tidak konsisten.');
                }

                $paymentJournal = Journal::query()
                    ->where('source_type', Payment::class)
                    ->where('source_id', $payment->id)
                    ->with('details.account')
                    ->first();

                $this->assertJournal(
                    $paymentJournal,
                    ['1101' => $amount, '2101' => -$amount],
                    $paymentDate
                );

                $paid += $amount;
            }

            $receivable = $price - $paid;

            $accountTypes = [
                '2101' => 'liability',
                '1102' => 'asset',
                '4101' => 'revenue',
                '5101' => 'expense',
                '1105' => 'asset',
            ];

            $accounts = [];

            foreach ($accountTypes as $code => $type) {

                $account = Account::query()
                    ->where('code', $code)
                    ->where('type', $type)
                    ->where('is_active', true)
                    ->first();

                if (!$account) {
                    $this->fail('Akun '.$code.' tidak tersedia atau tidak aktif.');
                }

                $accounts[$code] = $account;
            }

            $journal = Journal::create([
                'journal_number' => 'TMP-'.Str::uuid(),
                'journal_date' => $date,
                'source_type' => Booking::class,
                'source_id' => $booking->id,
                'status' => 'posted',
                'description' => 'Serah terima dan pengakuan pendapatan '.$unit->code,
                'created_by' => $actor->id,
                'posted_at' => now(),
            ]);

            $journal->update([
                'journal_number' => sprintf(
                    'JRN-%s-%06d',
                    substr($date, 0, 4),
                    $journal->id
                ),
            ]);

            if ($paid > 0) {
                $this->line(
                    $journal, $accounts['2101'], $paid, 0,
                    'Pengakuan uang muka pelanggan'
                );
            }

            if ($receivable > 0) {
                $this->line(
                    $journal, $accounts['1102'], $receivable, 0,
                    'Sisa piutang penjualan properti'
                );
            }

            $this->line(
                $journal, $accounts['4101'], 0, $price,
                'Pendapatan penjualan properti'
            );

            $this->line(
                $journal, $accounts['5101'], $cost, 0,
                'Harga pokok penjualan properti'
            );

            $this->line(
                $journal, $accounts['1105'], 0, $cost,
                'Pengeluaran persediaan properti'
            );

            $booking->forceFill([
                'handover_date' => $date,
                'handover_reference' => trim($reference),
                'handover_by' => $actor->id,
                'revenue_recognized_at' => now(),
            ])->save();

            $unit->update(['status' => 'sold']);

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'property.handed_over',
                'entity_type' => Booking::class,
                'entity_id' => $booking->id,
                'old_values' => [
                    'handover_date' => null,
                    'unit_status' => 'reserved',
                ],
                'new_values' => [
                    'handover_date' => $date,
                    'reference' => $reference,
                    'revenue' => DecimalAmount::format($price),
                    'hpp' => DecimalAmount::format($cost),
                    'advance' => DecimalAmount::format($paid),
                    'receivable' => DecimalAmount::format($receivable),
                    'journal_id' => $journal->id,
                    'unit_status' => 'sold',
                ],
            ]);

            return $journal->load('details.account');

        }, 3);
    }

    private function assertJournal(
        ?Journal $journal,
        array $expected,
        string $date
    ): void {

        if (
            !$journal
            || $journal->status !== 'posted'
            || $journal->journal_date?->format('Y-m-d') !== $date
        ) {
            $this->fail('Jurnal sumber belum tersedia atau tidak valid.');
        }

        $actual = [];

        foreach ($journal->details as $line) {

            $debit = DecimalAmount::cents((string) $line->debit);
            $credit = DecimalAmount::cents((string) $line->credit);

            if (
                !$line->account
                || $debit < 0
                || $credit < 0
                || ($debit > 0 && $credit > 0)
                || ($debit === 0 && $credit === 0)
            ) {
                $this->fail('Rincian jurnal sumber tidak valid.');
            }

            $code = $line->account->code;
            $signed = $debit - $credit;

            if (
                !isset($expected[$code])
                || ($signed > 0) !== ($expected[$code] > 0)
                || abs($signed) > abs($expected[$code]) - abs($actual[$code] ?? 0)
            ) {
                $this->fail('Akun atau nominal jurnal sumber tidak sesuai.');
            }

            $actual[$code] = ($actual[$code] ?? 0) + $signed;
        }

        ksort($actual);
        ksort($expected);

        if ($actual !== $expected) {
            $this->fail('Jurnal sumber tidak sesuai dengan transaksi.');
        }
    }

    private function line(
        Journal $journal,
        Account $account,
        int $debit,
        int $credit,
        string $description
    ): void {

        $journal->details()->create([
            'account_id' => $account->id,
            'debit' => DecimalAmount::format($debit),
            'credit' => DecimalAmount::format($credit),
            'description' => $description,
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'handover' => $message,
        ]);
    }
}