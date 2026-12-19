<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\Material;
use App\Models\MaterialPurchase;
use App\Services\MaterialPurchaseService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProvestaSupplierPurchaseController extends Controller
{
    public function __construct(
        private readonly MaterialPurchaseService $purchaseService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | HAK AKSES
    |--------------------------------------------------------------------------
    */

    private function viewAllowed(Request $request): void
    {
        abort_unless(
            $request->user()?->hasAnyRole([
                'Owner',
                'Departemen Accounting',
            ]),
            403
        );
    }

    private function writeAllowed(Request $request): void
    {
        abort_unless(
            $request->user()?->hasRole(
                'Departemen Accounting'
            ),
            403
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR SUPPLIER
    |--------------------------------------------------------------------------
    */

    public function suppliers(Request $request)
    {
        $this->viewAllowed($request);

        return view(
            'provesta.rev7.suppliers',
            [
                'suppliers' => Supplier::orderBy(
                    'id',
                    'desc'
                )->paginate(15),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH SUPPLIER
    |--------------------------------------------------------------------------
    */

    public function storeSupplier(Request $request)
    {
        $this->writeAllowed($request);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/\A(?=(?:.*\p{L}){3,}).+\z/u',
            ],
            'address' => [
                'required',
                'string',
                'max:2000',
            ],
            'phone' => [
                'required',
                'string',
                'regex:/\A[0-9]{10,15}\z/',
            ],
        ], [
            'name.required' => 'Nama supplier wajib diisi.',
            'name.regex' => 'Nama supplier minimal harus mengandung 3 huruf.',
            'name.max' => 'Nama supplier maksimal 255 karakter.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Nomor telepon harus berisi 10 sampai 15 digit angka.',
            'address.required' => 'Alamat wajib diisi.',
            'address.max' => 'Alamat maksimal 2.000 karakter.',
        ]);

        $supplier = Supplier::create($data);

        if ($request->expectsJson()) {

            return response()->json([
                'message' => 'Supplier berhasil ditambahkan.',
                'supplier' => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'phone' => $supplier->phone,
                    'address' => $supplier->address,
                ],
            ], 201);
        }

        return back()->with(
            'success',
            'Supplier berhasil ditambahkan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORM EDIT SUPPLIER
    |--------------------------------------------------------------------------
    */

    public function editSupplier(
        Request $request,
        Supplier $supplier
    ) {
        $this->writeAllowed($request);

        return view(
            'provesta.rev7.supplier-edit',
            compact('supplier')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE SUPPLIER
    |--------------------------------------------------------------------------
    */

    public function updateSupplier(
        Request $request,
        Supplier $supplier
    ) {
        $this->writeAllowed($request);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/\A(?=(?:.*\p{L}){3,}).+\z/u',
            ],
            'address' => [
                'required',
                'string',
                'max:2000',
            ],
            'phone' => [
                'required',
                'string',
                'regex:/\A[0-9]{10,15}\z/',
            ],
        ], [
            'name.required' => 'Nama supplier wajib diisi.',
            'name.regex' => 'Nama supplier minimal harus mengandung 3 huruf.',
            'name.max' => 'Nama supplier maksimal 255 karakter.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Nomor telepon harus berisi 10 sampai 15 digit angka.',
            'address.required' => 'Alamat wajib diisi.',
            'address.max' => 'Alamat maksimal 2.000 karakter.',
        ]);

        $supplier->update($data);

        return redirect()
            ->route('provesta.rev7.suppliers')
            ->with(
                'success',
                'Supplier berhasil diperbarui.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR PEMBELIAN MATERIAL
    |--------------------------------------------------------------------------
    */

    public function purchases(Request $request)
    {
        $this->viewAllowed($request);

        $purchases = MaterialPurchase::query()
            ->with([
                'supplier',
                'details.material',
                'budget',
            ])
            ->latest('id')
            ->paginate(15);

        /*
        |--------------------------------------------------------------------------
        | INFORMASI STATUS JURNAL
        |--------------------------------------------------------------------------
        */

        $purchaseIds = $purchases
            ->getCollection()
            ->pluck('id');

        $journals = \App\Models\Journal::query()
            ->where(
                'source_type',
                MaterialPurchase::class
            )
            ->whereIn(
                'source_id',
                $purchaseIds
            )
            ->get()
            ->keyBy('source_id');

        return view(
            'provesta.rev7.purchases',
            [

                'purchases' =>
                    $purchases,

                'suppliers' =>
                    Supplier::orderBy('name')->get(),

                'materials' =>
                    Material::orderBy('name')->get(),

                'purchaseJournals' =>
                    $journals,

                'expenseAccounts' =>
                    \App\Models\Account::query()
                        ->whereIn(
                            'code',
                            \App\Models\OperatingExpense::ACCOUNT_CODES
                        )
                        ->where('type', 'expense')
                        ->where('is_active', true)
                        ->orderBy('code')
                        ->get(),

                'operatingExpenses' =>
                    \App\Models\OperatingExpense::with([
                        'account',
                        'journal',
                    ])->latest('id')
                        ->paginate(15, ['*'], 'operating_page')
                        ->appends(['tab' => 'operating']),

                'constructionExpenses' =>
                    \App\Models\CostRealization::query()
                        ->whereHas('details', fn ($query) =>
                            $query->where('cost_type', '!=', 'material')
                        )
                        ->with([
                            'budget.project',
                            'details',
                        ])
                        ->latest('id')
                        ->paginate(15, ['*'], 'construction_page')
                        ->appends(['tab' => 'construction']),

                'approvedBudgets' =>
                    app(\App\Services\PurchaseBudgetService::class)
                        ->availableBudgets(),

            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN PEMBELIAN MATERIAL
    |--------------------------------------------------------------------------
    */

    public function storePurchase(Request $request)
    {
        $this->writeAllowed($request);

        $data = $this->validatePurchase($request);

        /*
        |--------------------------------------------------------------------------
        | PENYIMPANAN DAN POSTING JURNAL
        |--------------------------------------------------------------------------
        |
        | Seluruh proses ditangani MaterialPurchaseService.
        | Pembelian, rincian, jurnal, dan audit log disimpan
        | dalam satu transaksi database.
        |
        */

        $purchase = $this->purchaseService->store(
            $request->user(),
            $data
        );

        return redirect()
            ->route(
                'provesta.rev7.purchases.show',
                $purchase
            )
            ->with(
                'success',
                'Pembelian material berhasil dicatat dan jurnal telah diposting.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | FORM EDIT PEMBELIAN
    |--------------------------------------------------------------------------
    */

    public function editPurchase(
        Request $request,
        MaterialPurchase $purchase
    ) {
        $this->writeAllowed($request);

        /*
        |--------------------------------------------------------------------------
        | PENGAMANAN TRANSAKSI
        |--------------------------------------------------------------------------
        */

        if ($this->purchaseService->hasJournal($purchase)) {

            return redirect()
                ->route(
                    'provesta.rev7.purchases.show',
                    $purchase
                )
                ->with(
                    'error',
                    'Pembelian telah memiliki jurnal dan tidak dapat diedit secara langsung.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | PEMBELIAN HISTORIS
        |--------------------------------------------------------------------------
        |
        | Pembelian lama belum boleh diedit sampai
        | proses rekonsiliasi selesai.
        |
        */

        return redirect()
            ->route(
                'provesta.rev7.purchases.show',
                $purchase
            )
            ->with(
                'error',
                'Pembelian historis belum direkonsiliasi dan sementara tidak dapat diedit.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PEMBELIAN MATERIAL
    |--------------------------------------------------------------------------
    */

    public function updatePurchase(
        Request $request,
        MaterialPurchase $purchase
    ) {
        $this->writeAllowed($request);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI PENGUNCIAN
        |--------------------------------------------------------------------------
        |
        | Pemeriksaan tetap dilakukan pada backend
        | agar pengeditan melalui request langsung
        | tidak dapat melewati pengamanan.
        |
        */

        $this->purchaseService->assertEditable(
            $purchase
        );

        $data = $this->validatePurchase($request);

        $purchase = $this->purchaseService->update(
            $request->user(),
            $purchase,
            $data
        );

        return redirect()
            ->route(
                'provesta.rev7.purchases.show',
                $purchase
            )
            ->with(
                'success',
                'Pembelian berhasil diperbarui.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL PEMBELIAN MATERIAL
    |--------------------------------------------------------------------------
    */

    public function purchaseDetail(
        Request $request,
        MaterialPurchase $purchase
    ) {
        $this->viewAllowed($request);

        $purchase->load([
            'supplier',
            'details.material',
        ]);

        /*
        |--------------------------------------------------------------------------
        | JURNAL TERKAIT PEMBELIAN
        |--------------------------------------------------------------------------
        */

        $journal = \App\Models\Journal::query()
            ->where(
                'source_type',
                MaterialPurchase::class
            )
            ->where(
                'source_id',
                $purchase->id
            )
            ->first();

        $hasJournal = $journal !== null;

        $isPosted =
            $journal?->status === 'posted';

        /*
        |--------------------------------------------------------------------------
        | STATUS TRANSAKSI
        |--------------------------------------------------------------------------
        */

        $journalStatus = match (true) {

            $isPosted =>
                'Posted',

            $hasJournal =>
                'Jurnal belum posted',

            default =>
                'Belum direkonsiliasi',

        };

        return view(
            'provesta.rev7.purchase-show',
            compact(
                'purchase',
                'journal',
                'hasJournal',
                'isPosted',
                'journalStatus'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI DATA PEMBELIAN
    |--------------------------------------------------------------------------
    */

    private function validatePurchase(
        Request $request
    ): array
    {
        /*
        |--------------------------------------------------------------------------
        | VALIDASI STRUKTUR INPUT
        |--------------------------------------------------------------------------
        */

        $request->validate([

            'items' => [
                'required',
                'array',
                'max:30',
            ],

            'items.*' => [
                'required',
                'array',
            ],

        ]);

        /*
        |--------------------------------------------------------------------------
        | HAPUS BARIS FORM YANG KOSONG
        |--------------------------------------------------------------------------
        */

        $items = collect(
            $request->input('items', [])
        )
            ->filter(
                fn ($item) =>
                    filled($item['material_id'] ?? null)
                    || filled($item['quantity'] ?? null)
                    || filled($item['unit_price'] ?? null)
            )
            ->values()
            ->all();

        $request->merge([
            'items' => $items,
        ]);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI PEMBELIAN
        |--------------------------------------------------------------------------
        */

        return $request->validate([

            'budget_id' => [
                'required',
                'integer',
                Rule::exists('budgets', 'id')
                    ->where('status', 'approved')
                    ->where('is_locked', true),
            ],

            'items.*.additional_reason' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'supplier_id' => [

                'required',

                'integer',

                Rule::exists(
                    'suppliers',
                    'id'
                )->whereNull('deleted_at'),

            ],

            'purchase_date' => [

                'required',

                'date_format:Y-m-d',

                'before_or_equal:today',

            ],

            'payment_method' => [

                'required',

                Rule::in([
                    'tunai',
                    'transfer',
                    'kredit',
                ]),

            ],

            'items' => [

                'required',

                'array',

                'min:1',

                'max:30',

            ],

            'items.*.material_id' => [

                'required',

                'integer',

                'distinct',

                Rule::exists(
                    'materials',
                    'id'
                )->whereNull('deleted_at'),

            ],

            'items.*.quantity' => [

                'required',

                'numeric',

                'gt:0',

                'regex:/^(0|[1-9][0-9]{0,8})(\.[0-9]{1,3})?$/',

            ],

            'items.*.unit_price' => [

                'required',

                'numeric',

                'gt:0',

                'regex:/^(0|[1-9][0-9]{0,13})(\.[0-9]{1,2})?$/',

            ],

        ], [

            'supplier_id.required' =>
                'Supplier wajib dipilih.',

            'supplier_id.exists' =>
                'Supplier tidak ditemukan.',

            'purchase_date.required' =>
                'Tanggal pembelian wajib diisi.',

            'purchase_date.date_format' =>
                'Format tanggal pembelian tidak valid.',

            'purchase_date.before_or_equal' =>
                'Tanggal pembelian tidak boleh melebihi hari ini.',

            'payment_method.required' =>
                'Metode pembayaran wajib dipilih.',

            'payment_method.in' =>
                'Metode pembayaran tidak valid.',

            'items.required' =>
                'Minimal satu material harus ditambahkan.',

            'items.min' =>
                'Minimal satu material harus ditambahkan.',

            'items.max' =>
                'Maksimal 30 rincian material per transaksi.',

            'items.*.material_id.required' =>
                'Material wajib dipilih.',

            'items.*.material_id.distinct' =>
                'Material yang sama tidak boleh dimasukkan dua kali.',

            'items.*.material_id.exists' =>
                'Material tidak ditemukan atau telah dihapus.',

            'items.*.quantity.required' =>
                'Volume pembelian wajib diisi.',

            'items.*.quantity.numeric' =>
                'Volume pembelian harus berupa angka.',

            'items.*.quantity.gt' =>
                'Volume pembelian harus lebih dari nol.',

            'items.*.quantity.regex' =>
                'Volume pembelian tidak valid atau melebihi tiga angka desimal.',

            'items.*.unit_price.required' =>
                'Harga satuan wajib diisi.',

            'items.*.unit_price.numeric' =>
                'Harga satuan harus berupa angka.',

            'items.*.unit_price.gt' =>
                'Harga satuan harus lebih dari nol.',

            'items.*.unit_price.regex' =>
                'Harga satuan tidak valid atau melebihi dua angka desimal.',

        ]);
    }
}