<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Journal;
use App\Models\Material;
use App\Models\MaterialPurchase;
use App\Models\User;
use App\Support\BudgetMath;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MaterialPurchaseService
{
    /*
    |--------------------------------------------------------------------------
    | BATAS NOMINAL DATABASE
    |--------------------------------------------------------------------------
    */

    private const MAX_CENTS = 999999999999999999;

    /*
    |--------------------------------------------------------------------------
    | PENCATATAN PEMBELIAN MATERIAL
    |--------------------------------------------------------------------------
    */

    public function store(
        User $actor,
        array $data
    ): MaterialPurchase
    {
        $this->authorizeActor($actor);

        return DB::transaction(function () use ($actor, $data) {

            $this->validatePurchase($data);

            $budget = app(PurchaseBudgetService::class)
                ->lockBudget($data);

            $purchase = MaterialPurchase::create([

                'budget_id' => $budget->id,

                'supplier_id' =>
                    $data['supplier_id'],

                'recorded_by' =>
                    $actor->id,

                'purchase_number' =>
                    'TMP-'.Str::uuid(),

                'purchase_date' =>
                    $data['purchase_date'],

                'payment_method' =>
                    $data['payment_method'],

                'total_amount' =>
                    '0.00',

            ]);

            $purchase->update([

                'purchase_number' => sprintf(
                    'PM-%s-%06d',
                    now()->format('Y'),
                    $purchase->id
                ),

            ]);

            /*
            |--------------------------------------------------------------------------
            | SIMPAN RINCIAN PEMBELIAN
            |--------------------------------------------------------------------------
            */

            $totalCents = $this->saveDetails(
                $purchase,
                $data['items']
            );

            $purchase->update([

                'total_amount' =>
                    DecimalAmount::format(
                        $totalCents
                    ),

            ]);

            /*
            |--------------------------------------------------------------------------
            | POSTING JURNAL OTOMATIS
            |--------------------------------------------------------------------------
            */

            $journal = $this->createJournal(
                $actor,
                $purchase,
                $totalCents
            );

            /*
            |--------------------------------------------------------------------------
            | AUDIT LOG
            |--------------------------------------------------------------------------
            */

            AuditLog::create([

                'user_id' =>
                    $actor->id,

                'action' =>
                    'material_purchase.created',

                'entity_type' =>
                    MaterialPurchase::class,

                'entity_id' =>
                    $purchase->id,

                'old_values' =>
                    null,

                'new_values' => [

                    'purchase_number' =>
                        $purchase->purchase_number,

                    'payment_method' =>
                        $purchase->payment_method,

                    'total_amount' =>
                        $purchase->total_amount,

                    'journal_id' =>
                        $journal->id,

                    'journal_number' =>
                        $journal->journal_number,

                    'budget_id' => $purchase->budget_id,

                    'details' => $purchase->details()
                        ->get()->toArray(),

                ],

            ]);

            return $purchase->refresh()->load([
                'supplier',
                'details.material',
            ]);

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PEMBELIAN LAMA YANG BELUM DIPOSTING
    |--------------------------------------------------------------------------
    */

    public function update(
        User $actor,
        MaterialPurchase $purchase,
        array $data
    ): MaterialPurchase
    {
        $this->authorizeActor($actor);

        return DB::transaction(
            function () use ($actor, $purchase, $data) {

                $locked = MaterialPurchase::query()
                    ->lockForUpdate()
                    ->findOrFail($purchase->id);

                $this->assertEditable($locked);

                $this->validatePurchase($data);

                $oldValues = [

                    'supplier_id' =>
                        $locked->supplier_id,

                    'purchase_date' =>
                        $locked->purchase_date
                            ?->format('Y-m-d'),

                    'payment_method' =>
                        $locked->payment_method,

                    'total_amount' =>
                        $locked->total_amount,

                    'details' =>
                        $locked->details()
                            ->get()
                            ->toArray(),

                ];

                /*
                |--------------------------------------------------------------------------
                | PEMBELIAN HISTORIS BELUM DIPOSTING
                |--------------------------------------------------------------------------
                |
                | Pembelian lama dapat diperbarui jika belum
                | memiliki jurnal dan belum terkait pemakaian.
                |
                | Tidak dilakukan posting otomatis karena
                | transaksi historis memerlukan rekonsiliasi.
                |
                */

                $locked->details()->delete();

                $totalCents = $this->saveDetails(
                    $locked,
                    $data['items']
                );

                $locked->update([

                    'supplier_id' =>
                        $data['supplier_id'],

                    'purchase_date' =>
                        $data['purchase_date'],

                    'payment_method' =>
                        $data['payment_method'],

                    'total_amount' =>
                        DecimalAmount::format(
                            $totalCents
                        ),

                ]);

                AuditLog::create([

                    'user_id' =>
                        $actor->id,

                    'action' =>
                        'material_purchase.updated',

                    'entity_type' =>
                        MaterialPurchase::class,

                    'entity_id' =>
                        $locked->id,

                    'old_values' =>
                        $oldValues,

                    'new_values' => [

                        'supplier_id' =>
                            $locked->supplier_id,

                        'purchase_date' =>
                            $locked->purchase_date
                                ?->format('Y-m-d'),

                        'payment_method' =>
                            $locked->payment_method,

                        'total_amount' =>
                            $locked->total_amount,

                        'journal_posted' =>
                            false,

                        'details' =>
                            $locked->details()
                                ->get()
                                ->toArray(),

                    ],

                ]);

                return $locked->refresh()->load([
                    'supplier',
                    'details.material',
                ]);

            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI PEMBELIAN
    |--------------------------------------------------------------------------
    */

    private function validatePurchase(
        array $data
    ): void
    {
        if (
            !in_array(
                $data['payment_method'] ?? null,
                ['tunai', 'transfer', 'kredit'],
                true
            )
        ) {

            throw ValidationException::withMessages([

                'payment_method' =>
                    'Metode pembayaran tidak valid.',

            ]);
        }

        $purchaseDate =
            $data['purchase_date'] ?? '';

        $date = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $purchaseDate
        );

        if (
            !$date
            || $date->format('Y-m-d') !== $purchaseDate
            || $purchaseDate > now()->toDateString()
        ) {

            throw ValidationException::withMessages([

                'purchase_date' =>
                    'Tanggal pembelian tidak valid atau melebihi hari ini.',

            ]);
        }

        $items = $data['items'] ?? [];

        if (
            !is_array($items)
            || count($items) < 1
            || count($items) > 30
        ) {

            throw ValidationException::withMessages([

                'items' =>
                    'Pembelian harus memiliki 1 sampai 30 rincian material.',

            ]);
        }

        $materialIds = [];

        foreach ($items as $item) {

            $materialId =
                (int) ($item['material_id'] ?? 0);

            if (
                $materialId <= 0
                || in_array(
                    $materialId,
                    $materialIds,
                    true
                )
            ) {

                throw ValidationException::withMessages([

                    'items' =>
                        'Material tidak valid atau tercatat lebih dari satu kali.',

                ]);
            }

            $materialIds[] = $materialId;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN RINCIAN DAN HITUNG TOTAL PEMBELIAN
    |--------------------------------------------------------------------------
    */

    private function saveDetails(
        MaterialPurchase $purchase,
        array $items
    ): int
    {
        $totalCents = 0;

        foreach ($items as $index => $item) {

            $material = Material::query()
                ->find($item['material_id']);

            if (!$material) {

                throw ValidationException::withMessages([

                    "items.$index.material_id" =>
                        'Material tidak tersedia atau telah dihapus.',

                ]);
            }

            $quantity =
                (string) ($item['quantity'] ?? '');

            $unitPrice =
                (string) ($item['unit_price'] ?? '');

            /*
            |--------------------------------------------------------------------------
            | VALIDASI PRESISI VOLUME DAN HARGA
            |--------------------------------------------------------------------------
            */

            if (
                !preg_match(
                    '/^(0|[1-9][0-9]{0,8})(\.[0-9]{1,3})?$/',
                    $quantity
                )
                || (float) $quantity <= 0
            ) {

                throw ValidationException::withMessages([

                    "items.$index.quantity" =>
                        'Volume harus lebih dari nol dengan maksimal tiga angka desimal.',

                ]);
            }

            if (
                !preg_match(
                    '/^(0|[1-9][0-9]{0,13})(\.[0-9]{1,2})?$/',
                    $unitPrice
                )
                || (float) $unitPrice <= 0
            ) {

                throw ValidationException::withMessages([

                    "items.$index.unit_price" =>
                        'Harga satuan harus lebih dari nol dengan maksimal dua angka desimal.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | PERHITUNGAN NOMINAL
            |--------------------------------------------------------------------------
            */

            try {

                $lineCents = BudgetMath::lineCents(
                    $quantity,
                    $unitPrice
                );

            } catch (\OverflowException | \InvalidArgumentException $e) {

                throw ValidationException::withMessages([

                    "items.$index.unit_price" =>
                        'Nominal pembelian melebihi batas perhitungan.',

                ]);
            }

            if (
                $lineCents <= 0
                || $lineCents > self::MAX_CENTS
                || $totalCents >
                    self::MAX_CENTS - $lineCents
            ) {

                throw ValidationException::withMessages([

                    'items' =>
                        'Total pembelian tidak valid atau melebihi kapasitas database.',

                ]);
            }

            $totalCents += $lineCents;

            $metadata = app(PurchaseBudgetService::class)
                ->classify(
                    $purchase->budget,
                    $item,
                    $index,
                    $lineCents
                );

            $purchase->details()->create(array_merge($metadata, [

                'material_id' =>
                    $material->id,

                'quantity' =>
                    $quantity,

                'unit_price' =>
                    DecimalAmount::format(
                        DecimalAmount::cents(
                            $unitPrice
                        )
                    ),

                'total_amount' =>
                    DecimalAmount::format(
                        $lineCents
                    ),

            ]));
        }

        if ($totalCents <= 0) {

            throw ValidationException::withMessages([

                'items' =>
                    'Total pembelian harus lebih dari nol.',

            ]);
        }

        return $totalCents;
    }

    /*
    |--------------------------------------------------------------------------
    | PEMBENTUKAN JURNAL PEMBELIAN
    |--------------------------------------------------------------------------
    */

    private function createJournal(
        User $actor,
        MaterialPurchase $purchase,
        int $totalCents
    ): Journal
    {
        /*
        |--------------------------------------------------------------------------
        | PENCEGAHAN JURNAL GANDA
        |--------------------------------------------------------------------------
        */

        if (
            Journal::query()
                ->where(
                    'source_type',
                    MaterialPurchase::class
                )
                ->where(
                    'source_id',
                    $purchase->id
                )
                ->exists()
        ) {

            throw ValidationException::withMessages([

                'purchase' =>
                    'Jurnal pembelian ini sudah tersedia.',

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | AKUN DEBIT
        |--------------------------------------------------------------------------
        */

        $inventory = $this->account(
            '1103',
            'asset'
        );

        /*
        |--------------------------------------------------------------------------
        | AKUN KREDIT BERDASARKAN METODE PEMBAYARAN
        |--------------------------------------------------------------------------
        */

        if ($purchase->payment_method === 'kredit') {

            $creditAccount = $this->account(
                '2102',
                'liability'
            );

            $creditDescription =
                'Utang pembelian material kepada supplier';

        } else {

            $creditAccount = $this->account(
                '1101',
                'asset'
            );

            $creditDescription =
                'Pembayaran pembelian material';
        }

        $amount = DecimalAmount::format(
            $totalCents
        );

        /*
        |--------------------------------------------------------------------------
        | HEADER JURNAL
        |--------------------------------------------------------------------------
        */

        $journal = Journal::create([

            'journal_number' =>
                'TMP-'.Str::uuid(),

            'journal_date' =>
                $purchase->purchase_date,

            'source_type' =>
                MaterialPurchase::class,

            'source_id' =>
                $purchase->id,

            'status' =>
                'posted',

            'description' =>
                'Pembelian material '.
                $purchase->purchase_number,

            'created_by' =>
                $actor->id,

            'posted_at' =>
                now(),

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
        | DEBIT PERSEDIAAN MATERIAL
        |--------------------------------------------------------------------------
        */

        $journal->details()->create([

            'account_id' =>
                $inventory->id,

            'debit' =>
                $amount,

            'credit' =>
                '0.00',

            'description' =>
                'Penambahan persediaan material',

        ]);

        /*
        |--------------------------------------------------------------------------
        | KREDIT KAS ATAU UTANG USAHA
        |--------------------------------------------------------------------------
        */

        $journal->details()->create([

            'account_id' =>
                $creditAccount->id,

            'debit' =>
                '0.00',

            'credit' =>
                $amount,

            'description' =>
                $creditDescription,

        ]);

        return $journal;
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
            ->whereNull('deleted_at')
            ->first();

        if (!$account) {

            throw ValidationException::withMessages([

                'accounts' =>
                    'Akun '.$code.
                    ' belum tersedia, tidak aktif, atau memiliki tipe yang tidak sesuai.',

            ]);
        }

        return $account;
    }

    /*
    |--------------------------------------------------------------------------
    | PEMERIKSAAN STATUS JURNAL PEMBELIAN
    |--------------------------------------------------------------------------
    */

    public function hasJournal(
        MaterialPurchase $purchase
    ): bool
    {
        return Journal::query()
            ->where(
                'source_type',
                MaterialPurchase::class
            )
            ->where(
                'source_id',
                $purchase->id
            )
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUNCIAN PEMBELIAN
    |--------------------------------------------------------------------------
    */

    public function assertEditable(
        MaterialPurchase $purchase
    ): void
    {
        if ($this->hasJournal($purchase)) {

            throw ValidationException::withMessages([

                'purchase' =>
                    'Pembelian telah memiliki jurnal dan tidak dapat diedit secara langsung.',

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PERLINDUNGAN TRANSAKSI HISTORIS
        |--------------------------------------------------------------------------
        |
        | Sementara seluruh pembelian yang belum memiliki
        | jurnal juga dikunci sampai rekonsiliasi selesai.
        |
        | Hubungan pembelian dengan pemakaian material
        | belum tersedia pada database saat ini.
        |
        */

        throw ValidationException::withMessages([

            'purchase' =>
                'Pembelian historis belum direkonsiliasi dan sementara tidak dapat diedit.',

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | OTORISASI
    |--------------------------------------------------------------------------
    */

    private function authorizeActor(
        User $actor
    ): void
    {
        abort_unless(
            $actor->hasRole('Departemen Accounting'),
            403
        );
    }
}