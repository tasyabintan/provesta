<?php

namespace App\Services;

use App\Models\Account;
use App\Models\BudgetDetail;
use App\Models\CostRealization;
use App\Models\CostRealizationDetail;
use App\Models\Journal;
use App\Models\MaterialPurchase;
use App\Models\MaterialPurchaseDetail;
use App\Models\User;
use App\Support\BudgetMath;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RealizationJournalService
{
    private const MAX_CENTS = 999999999999999999;

    /*
    |--------------------------------------------------------------------------
    | VALIDASI DAN PERSIAPAN RINCIAN BIAYA
    |--------------------------------------------------------------------------
    */

    public function prepareLine(
        array $input,
        ?int $materialId,
        string $costType,
        string $realizationDate,
        int $index,
        array &$reserved
    ): array
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Persiapan realisasi harus berada dalam database transaction.'
            );
        }

        if (!array_key_exists(
            $costType,
            BudgetDetail::COST_TYPES
        )) {
            throw ValidationException::withMessages([
                "details.$index.cost_type" =>
                    'Kategori biaya tidak valid.',
            ]);
        }

        $quantity = (string) ($input['quantity'] ?? '');

        /*
        |--------------------------------------------------------------------------
        | REALISASI MATERIAL
        |--------------------------------------------------------------------------
        */

        if ($costType === 'material') {

            return $this->prepareMaterial(
                $input,
                $materialId,
                $quantity,
                $realizationDate,
                $index,
                $reserved
            );
        }

        /*
        |--------------------------------------------------------------------------
        | REALISASI NONMATERIAL
        |--------------------------------------------------------------------------
        */

        $paymentMethod = $input['payment_method'] ?? null;

        if (!array_key_exists(
            $paymentMethod ?? '',
            CostRealizationDetail::PAYMENT_METHODS
        )) {
            throw ValidationException::withMessages([
                "details.$index.payment_method" =>
                    'Pilih metode pembayaran biaya pembangunan.',
            ]);
        }

        if (!empty($input['material_purchase_detail_id'])) {
            throw ValidationException::withMessages([
                "details.$index.material_purchase_detail_id" =>
                    'Biaya nonmaterial tidak menggunakan referensi pembelian material.',
            ]);
        }

        // Accounting memastikan biaya merupakan biaya
        // pembangunan yang memenuhi kriteria kapitalisasi.

        if (!in_array(
            $input['capitalization_confirmed'] ?? null,
            [true, 1, '1'],
            true
        )) {
            throw ValidationException::withMessages([
                "details.$index.capitalization_confirmed" =>
                    'Konfirmasi bahwa biaya ini dapat dikapitalisasi sebagai biaya pembangunan.',
            ]);
        }

        $unitPrice = (string) ($input['unit_price'] ?? '');

        $amount = $this->calculateAmount(
            $quantity,
            $unitPrice,
            $index
        );

        return [
            'material_purchase_detail_id' => null,
            'payment_method' => $paymentMethod,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_amount' => DecimalAmount::format($amount),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PEMAKAIAN PERSEDIAAN MATERIAL
    |--------------------------------------------------------------------------
    */

    private function prepareMaterial(
        array $input,
        ?int $materialId,
        string $quantity,
        string $realizationDate,
        int $index,
        array &$reserved
    ): array
    {
        $purchaseDetailId = filter_var(
            $input['material_purchase_detail_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$purchaseDetailId || $purchaseDetailId < 1) {
            throw ValidationException::withMessages([
                "details.$index.material_purchase_detail_id" =>
                    'Pilih sumber pembelian material yang digunakan.',
            ]);
        }

        $purchaseDetail = MaterialPurchaseDetail::query()
            ->lockForUpdate()
            ->find($purchaseDetailId);

        if (!$purchaseDetail) {
            throw ValidationException::withMessages([
                "details.$index.material_purchase_detail_id" =>
                    'Rincian pembelian material tidak ditemukan.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | KESESUAIAN MATERIAL
        |--------------------------------------------------------------------------
        */

        if (
            !$materialId
            || (int) $purchaseDetail->material_id !== $materialId
        ) {
            throw ValidationException::withMessages([
                "details.$index.material_purchase_detail_id" =>
                    'Material pembelian tidak sesuai dengan material realisasi.',
            ]);
        }

        $purchase = $purchaseDetail->materialPurchase;

        if (!$purchase) {
            throw ValidationException::withMessages([
                "details.$index.material_purchase_detail_id" =>
                    'Transaksi pembelian tidak ditemukan.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI JURNAL PEMBELIAN
        |--------------------------------------------------------------------------
        */

        $purchaseJournal = Journal::query()
            ->where('source_type', MaterialPurchase::class)
            ->where('source_id', $purchase->id)
            ->where('status', 'posted')
            ->first();

        if (!$purchaseJournal) {
            throw ValidationException::withMessages([
                "details.$index.material_purchase_detail_id" =>
                    'Pembelian material belum diposting ke Jurnal Umum.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI TANGGAL PEMAKAIAN
        |--------------------------------------------------------------------------
        */

        if (
            !$purchase->purchase_date
            || $purchase->purchase_date->format('Y-m-d')
                > $realizationDate
        ) {
            throw ValidationException::withMessages([
                "details.$index.material_purchase_detail_id" =>
                    'Material tidak dapat digunakan sebelum tanggal pembelian.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PERLINDUNGAN DATA HISTORIS
        |--------------------------------------------------------------------------
        */

        $hasUnreconciledUsage = CostRealizationDetail::query()
            ->where('material_id', $materialId)
            ->where('cost_type', 'material')
            ->whereNull('material_purchase_detail_id')
            ->exists();

        if ($hasUnreconciledUsage) {
            throw ValidationException::withMessages([
                "details.$index.material_purchase_detail_id" =>
                    'Terdapat pemakaian historis material ini yang belum direkonsiliasi.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI KUANTITAS MATERIAL
        |--------------------------------------------------------------------------
        */

        try {
            $requestedMills = BudgetMath::quantityMills($quantity);

            $purchasedMills = BudgetMath::quantityMills(
                (string) $purchaseDetail->quantity
            );

        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                "details.$index.quantity" =>
                    'Volume material tidak valid.',
            ]);
        }

        if ($requestedMills <= 0) {
            throw ValidationException::withMessages([
                "details.$index.quantity" =>
                    'Volume pemakaian harus lebih dari nol.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | HITUNG PEMAKAIAN MATERIAL SEBELUMNYA
        |--------------------------------------------------------------------------
        */

        $usedMills = 0;
        $usedCents = 0;

        $previousUsage = CostRealizationDetail::query()
            ->where(
                'material_purchase_detail_id',
                $purchaseDetail->id
            )
            ->lockForUpdate()
            ->get();

        foreach ($previousUsage as $usage) {

            $usedMills += BudgetMath::quantityMills(
                (string) $usage->quantity
            );

            $usedCents += DecimalAmount::cents(
                (string) $usage->total_amount
            );
        }

        /*
        |--------------------------------------------------------------------------
        | PEMAKAIAN DALAM TRANSAKSI YANG SAMA
        |--------------------------------------------------------------------------
        */

        $currentReservation = $reserved[$purchaseDetail->id] ?? [
            'quantity_mills' => 0,
            'amount_cents' => 0,
        ];

        $usedMills += $currentReservation['quantity_mills'];
        $usedCents += $currentReservation['amount_cents'];

        $availableMills = $purchasedMills - $usedMills;

        if (
            $availableMills <= 0
            || $requestedMills > $availableMills
        ) {
            throw ValidationException::withMessages([
                "details.$index.quantity" =>
                    'Volume pemakaian melebihi sisa material yang tersedia.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | HARGA PEROLEHAN MATERIAL
        |--------------------------------------------------------------------------
        */

        // Harga tidak mengikuti input pengguna atau
        // harga estimasi pada RAB.

        $unitPrice = (string) $purchaseDetail->unit_price;

        $purchaseCents = DecimalAmount::cents(
            (string) $purchaseDetail->total_amount
        );

        $remainingCents = $purchaseCents - $usedCents;

        if ($remainingCents <= 0) {
            throw ValidationException::withMessages([
                "details.$index.quantity" =>
                    'Nilai persediaan material tidak tersedia.',
            ]);
        }

        $amount = $this->calculateAmount(
            $quantity,
            $unitPrice,
            $index
        );

        /*
        |--------------------------------------------------------------------------
        | PENYESUAIAN PEMBULATAN
        |--------------------------------------------------------------------------
        |
        | Pemakaian terakhir menggunakan sisa nilai
        | persediaan agar tidak menyisakan selisih sen.
        |
        */

        if ($requestedMills === $availableMills) {

            $amount = $remainingCents;

        } elseif ($amount >= $remainingCents) {

            throw ValidationException::withMessages([
                "details.$index.quantity" =>
                    'Nilai pemakaian tidak sesuai dengan sisa nilai persediaan.',
            ]);
        }

        $reserved[$purchaseDetail->id] = [
            'quantity_mills' =>
                $currentReservation['quantity_mills']
                + $requestedMills,

            'amount_cents' =>
                $currentReservation['amount_cents']
                + $amount,
        ];

        return [
            'material_purchase_detail_id' =>
                $purchaseDetail->id,

            'payment_method' => null,

            'quantity' => $quantity,

            'unit_price' => $unitPrice,

            'total_amount' => DecimalAmount::format($amount),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PERHITUNGAN NOMINAL
    |--------------------------------------------------------------------------
    */

    private function calculateAmount(
        string $quantity,
        string $unitPrice,
        int $index
    ): int
    {
        try {

            $mills = BudgetMath::quantityMills($quantity);

            $cents = DecimalAmount::cents($unitPrice);

            if (
                $mills <= 0
                || $cents <= 0
                || $mills > intdiv(PHP_INT_MAX - 500, $cents)
            ) {
                throw new \InvalidArgumentException(
                    'Nominal tidak valid.'
                );
            }

            $amount = intdiv(
                ($mills * $cents) + 500,
                1000
            );

        } catch (\InvalidArgumentException | \OverflowException $e) {

            throw ValidationException::withMessages([
                "details.$index.quantity" =>
                    'Volume atau harga biaya tidak valid atau terlalu besar.',
            ]);
        }

        if ($amount <= 0 || $amount > self::MAX_CENTS) {
            throw ValidationException::withMessages([
                "details.$index.quantity" =>
                    'Nominal realisasi melebihi batas atau tidak valid.',
            ]);
        }

        return $amount;
    }

    /*
    |--------------------------------------------------------------------------
    | POSTING JURNAL REALISASI
    |--------------------------------------------------------------------------
    */

    public function post(
        User $actor,
        CostRealization $realization
    ): Journal
    {
        abort_unless(
            $actor->can('realizations.manage'),
            403
        );

        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Posting realisasi harus berada dalam database transaction.'
            );
        }

        $realization = CostRealization::query()
            ->lockForUpdate()
            ->findOrFail($realization->id);

        if (
            Journal::query()
                ->where('source_type', CostRealization::class)
                ->where('source_id', $realization->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'realization' =>
                    'Jurnal realisasi sudah tersedia.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | KELOMPOKKAN AKUN KREDIT
        |--------------------------------------------------------------------------
        */

        $credits = [
            '1103' => 0,
            '1101' => 0,
            '2102' => 0,
        ];

        $totalDebit = 0;

        $details = $realization->details()->get();

        if ($details->isEmpty()) {
            throw ValidationException::withMessages([
                'details' =>
                    'Realisasi tidak memiliki rincian biaya.',
            ]);
        }

        foreach ($details as $detail) {

            $amount = DecimalAmount::cents(
                (string) $detail->total_amount
            );

            if (
                $amount <= 0
                || $amount > self::MAX_CENTS - $totalDebit
            ) {
                throw ValidationException::withMessages([
                    'details' =>
                        'Nominal realisasi tidak valid.',
                ]);
            }

            if ($detail->cost_type === 'material') {

                if (!$detail->material_purchase_detail_id) {
                    throw ValidationException::withMessages([
                        'details' =>
                            'Pemakaian material belum memiliki referensi pembelian.',
                    ]);
                }

                $creditCode = '1103';

            } else {

                $creditCode = match ($detail->payment_method) {
                    'tunai', 'transfer' => '1101',
                    'kredit' => '2102',
                    default => null,
                };

                if (!$creditCode) {
                    throw ValidationException::withMessages([
                        'details' =>
                            'Metode pembayaran biaya belum ditentukan.',
                    ]);
                }
            }

            $credits[$creditCode] += $amount;

            $totalDebit += $amount;
        }

        /*
        |--------------------------------------------------------------------------
        | REKONSILIASI TOTAL
        |--------------------------------------------------------------------------
        */

        $headerTotal = DecimalAmount::cents(
            (string) $realization->total_amount
        );

        if (
            $totalDebit !== $headerTotal
            || $totalDebit !== array_sum($credits)
            || $totalDebit <= 0
        ) {
            throw ValidationException::withMessages([
                'details' =>
                    'Total rincian realisasi dan jurnal tidak seimbang.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI AKUN
        |--------------------------------------------------------------------------
        */

        $constructionAccount = $this->account(
            '1104',
            'asset'
        );

        $creditAccounts = [];

        foreach ($credits as $code => $amount) {

            if ($amount > 0) {

                $creditAccounts[$code] = $this->account(
                    (string) $code,
                    (string) $code === '2102'
                        ? 'liability'
                        : 'asset'
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | HEADER JURNAL
        |--------------------------------------------------------------------------
        */

        $journal = Journal::create([
            'journal_number' => 'TMP-'.Str::uuid(),

            'journal_date' =>
                $realization->realization_date,

            'source_type' =>
                CostRealization::class,

            'source_id' =>
                $realization->id,

            'status' => 'posted',

            'description' =>
                'Realisasi biaya pembangunan '.
                $realization->realization_number,

            'created_by' => $actor->id,

            'posted_at' => now(),
        ]);

        $journal->update([
            'journal_number' => sprintf(
                'JRN-%s-%06d',
                now()->format('Y'),
                $journal->id
            ),
        ]);

        /*
        |--------------------------------------------------------------------------
        | DEBIT PROPERTI DALAM PEMBANGUNAN
        |--------------------------------------------------------------------------
        */

        $journal->details()->create([
            'account_id' => $constructionAccount->id,

            'debit' => DecimalAmount::format($totalDebit),

            'credit' => '0.00',

            'description' =>
                'Kapitalisasi biaya pembangunan proyek',
        ]);

        /*
        |--------------------------------------------------------------------------
        | KREDIT PERSEDIAAN, KAS, DAN UTANG
        |--------------------------------------------------------------------------
        */

        foreach ($credits as $code => $amount) {

            if ($amount <= 0) {
                continue;
            }

            $description = match ((string) $code) {
                '1103' => 'Pemakaian persediaan material',
                '1101' => 'Pembayaran biaya pembangunan',
                '2102' => 'Utang biaya pembangunan',
            };

            $journal->details()->create([
                'account_id' =>
                    $creditAccounts[$code]->id,

                'debit' => '0.00',

                'credit' =>
                    DecimalAmount::format($amount),

                'description' =>
                    $description,
            ]);
        }

        return $journal->load('details.account');
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI CHART OF ACCOUNTS
    |--------------------------------------------------------------------------
    */

    private function account(
        string $code,
        string $type
    ): Account
    {
        $account = Account::query()
            ->where('code', $code)
            ->where('type', $type)
            ->where('is_active', true)
            ->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'accounts' =>
                    'Akun '.$code.
                    ' tidak tersedia, tidak aktif, atau memiliki tipe yang tidak sesuai.',
            ]);
        }

        return $account;
    }
}