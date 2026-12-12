
@extends('provesta.layout')
@section('title','Pengeluaran')

@section('content')

<style>
    .pm-page {
        --navy: #162032;
        --pink: #D5A6A5;
        --muted: #64748b;
        --border: #e2e8f0;
    }

    .pm-page * {
        box-sizing: border-box;
    }

    .pm-heading {
        font-size: 27px;
        font-weight: 750;
        color: var(--navy);
        margin: 0 0 7px;
    }

    .pm-lead {
        color: var(--muted);
        font-size: 14px;
        line-height: 1.6;
        margin: 0 0 24px;
    }

    .pm-panel {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 24px;
    }

    .pm-header {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 20px 24px;
        background: var(--navy);
        color: #fff;
    }

    .pm-header h2 {
        color: #fff;
        font-size: 17px;
        font-weight: 650;
        margin: 0;
    }

    .pm-header p {
        color: #cbd5e1;
        font-size: 12px;
        line-height: 1.6;
        margin: 4px 0 0;
    }

    .pm-icon {
        background: rgba(255,255,255,.1);
        color: var(--pink);
        width: 43px;
        height: 43px;
        flex-shrink: 0;
        display: grid;
        place-items: center;
        border-radius: 9px;
    }

    .pm-body {
        padding: 24px;
    }

    .pm-grid {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 18px;
    }

    .pm-full {
        grid-column: 1 / -1;
    }

    .pm-page label {
        display: block;
        color: var(--navy);
        font-size: 13px;
        font-weight: 600;
        margin: 0;
    }

    .pm-page input,
    .pm-page select,
    .pm-page textarea {
        width: 100%;
        min-width: 0;
        min-height: 42px;
        padding: 10px 12px;
        margin-top: 7px;
        border: 1px solid #d5dce5;
        border-radius: 7px;
        background: #fff;
        color: var(--navy);
        font-size: 13px;
        font-family: inherit;
    }

    .pm-page input:focus,
    .pm-page select:focus,
    .pm-page textarea:focus {
        outline: none;
        border-color: var(--pink);
        box-shadow: 0 0 0 3px rgba(213,166,165,.18);
    }

    .pm-page textarea {
        resize: vertical;
        min-height: 90px;
    }

    .pm-required {
        color: #b45353;
    }

    .pm-section {
        font-size: 11px;
        color: var(--muted);
        letter-spacing: 1.1px;
        font-weight: 750;
        margin-bottom: 18px;
    }

    .pm-info {
        background: #f8f5f5;
        border-left: 4px solid var(--pink);
        padding: 14px 16px;
        border-radius: 6px;
        font-size: 13px;
        color: #475569;
        line-height: 1.7;
        margin-bottom: 22px;
    }

    .pm-alert {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
        border-radius: 7px;
        padding: 14px;
        margin-bottom: 16px;
        font-size: 13px;
        line-height: 1.6;
    }

    .pm-success {
        background: #f0fdf4;
        color: #166534;
        padding: 12px 14px;
        border: 1px solid #bbf7d0;
        border-radius: 7px;
        margin-top: 12px;
        font-size: 13px;
    }

    .pm-page [hidden] {
        display: none !important;
    }

    .pm-supplier-row {
        display: flex;
        gap: 10px;
        align-items: flex-end;
    }

    .pm-supplier-row label {
        flex: 1;
        min-width: 0;
    }

    .pm-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 11px 15px;
        min-height: 42px;
        border: 0;
        border-radius: 7px;
        cursor: pointer;
        font-family: inherit;
        font-weight: 650;
        font-size: 13px;
        white-space: nowrap;
        text-decoration: none;
    }

    .pm-btn-primary {
        color: #fff;
        background: var(--navy);
    }

    .pm-btn-secondary {
        color: var(--navy);
        border: 1px solid #d5dce5;
        background: #fff;
    }

    .pm-btn-add {
        width: 100%;
        background: #f8fafc;
        color: var(--navy);
        border: 1px dashed #94a3b8;
        margin-top: 5px;
    }

    .pm-btn-remove {
        background: #fff1f2;
        color: #b91c1c;
        padding: 8px 12px;
        min-height: 34px;
    }

    .pm-btn:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .pm-divider {
        border: 0;
        border-top: 1px solid var(--border);
        margin: 25px 0;
    }

    .pm-line {
        padding: 18px;
        border: 1px solid var(--border);
        border-radius: 9px;
        margin-bottom: 14px;
    }

    .pm-line-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 14px;
        margin-bottom: 15px;
        border-bottom: 1px solid #edf0f4;
    }

    .pm-line-title {
        font-size: 14px;
        font-weight: 700;
        color: var(--navy);
    }

    .pm-line-grid {
        display: grid;
        grid-template-columns: 2fr 1fr 1.2fr;
        gap: 16px;
        align-items: start;
    }

    .pm-reference {
        font-size: 12px;
        color: var(--muted);
        line-height: 1.6;
        margin-top: 7px;
    }

    .pm-reference strong {
        color: var(--navy);
    }

    .pm-line-total {
        border-top: 1px solid var(--border);
        padding-top: 14px;
        margin-top: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        color: var(--muted);
    }

    .pm-line-total strong {
        font-size: 17px;
        color: var(--navy);
    }

    .pm-total {
        background: #f3f5f8;
        padding: 20px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin: 20px 0;
        font-size: 14px;
        color: var(--navy);
        font-weight: 600;
    }

    .pm-total strong {
        font-size: 25px;
        font-weight: 750;
    }

    .pm-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        flex-wrap: wrap;
    }

    .pm-table {
        border-collapse: collapse;
        width: 100%;
        font-size: 13px;
    }

    .pm-table th {
        background: #f1f4f8;
        color: var(--navy);
        text-align: left;
        padding: 14px;
        white-space: nowrap;
    }

    .pm-table td {
        padding: 14px;
        vertical-align: middle;
        border-bottom: 1px solid #edf0f4;
    }

    .pm-status {
        display: inline-block;
        padding: 5px 9px;
        font-size: 11px;
        font-weight: 650;
        border-radius: 6px;
        white-space: nowrap;
    }

    .pm-status.posted {
        background: #dcfce7;
        color: #166534;
    }

    .pm-status.historical {
        background: #fef3c7;
        color: #92400e;
    }

    .pm-status.pending {
        background: #e5e7eb;
        color: #374151;
    }

    .pm-link {
        color: #2855a2;
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
        white-space: nowrap;
    }

    .pm-modal {
        width: min(530px, calc(100% - 30px));
        max-height: 90vh;
        border: 0;
        padding: 0;
        border-radius: 12px;
        box-shadow: 0 24px 80px rgba(0,0,0,.25);
        overflow: auto;
    }

    .pm-modal::backdrop {
        background: rgba(15,23,42,.6);
    }

    .pm-modal-close {
        margin-left: auto;
        color: #fff;
        background: transparent;
        border: 0;
        cursor: pointer;
        font-size: 25px;
        line-height: 1;
    }

    @media(max-width:900px) {
        .pm-line-grid {
            grid-template-columns: 1fr 1fr;
        }

        .pm-material-field {
            grid-column: 1 / -1;
        }
    }

    @media(max-width:640px) {
        .pm-body {
            padding: 16px;
        }

        .pm-header {
            padding: 16px;
        }

        .pm-grid,
        .pm-line-grid {
            grid-template-columns: 1fr;
        }

        .pm-supplier-row {
            flex-wrap: wrap;
        }

        .pm-supplier-row label {
            flex-basis: 100%;
        }

        .pm-total strong {
            font-size: 20px;
        }
    }
</style>

<div class="pm-page">

    <h1 class="pm-heading">Pengeluaran</h1>

    <p class="pm-lead">
        Pencatatan pembelian material, biaya pembangunan,
        dan beban operasional perusahaan.
    </p>

    @php
        $expenseTab = old('expense_tab', request('tab', 'material'));

        if (!in_array($expenseTab, ['material', 'construction', 'operating'], true)) {
            $expenseTab = 'material';
        }
    @endphp

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px">

        @foreach([
            'material' => 'Pembelian Material',
            'construction' => 'Biaya Pembangunan',
            'operating' => 'Beban Operasional Kantor',
        ] as $key => $label)

            <a href="{{ route('provesta.rev7.purchases', ['tab' => $key]) }}"
                style="padding:13px 18px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:650;border:1px solid #e2e8f0;background:{{ $expenseTab === $key ? '#162032' : '#fff' }};color:{{ $expenseTab === $key ? '#fff' : '#162032' }}">
                {{ $label }}
            </a>

        @endforeach

    </div>

    @if(session('success'))
        <div class="pm-success" style="margin-bottom:18px">
            {{ session('success') }}
        </div>
    @endif

    @if($expenseTab === 'material')

        <details class="pm-panel" style="padding:18px">

            <summary style="cursor:pointer;font-weight:650;color:#162032">
                Monitoring Anggaran Pembelian Kumulatif
            </summary>

            <p class="pm-reference" style="margin:14px 0">
                Akumulasi pembelian berdasarkan proyek dan seluruh revisi RAB.
                Pembelian historis tanpa hubungan RAB tidak termasuk.
                Selisih harga dibandingkan harga acuan RAB approved terbaru.
            </p>

            @foreach($approvedBudgets as $budget)

                <h3 style="margin-top:24px">
                    {{ $budget->budget_number }}
                    — {{ $budget->project?->project_name }}
                </h3>

                <div class="tablewrap">

                    <table>

                        <thead>

                            <tr>
                                <th>Material</th>
                                <th>Volume RAB</th>
                                <th>Sudah Dibeli</th>
                                <th>Sisa Volume</th>
                                <th>Anggaran</th>
                                <th>Aktual Pembelian</th>
                                <th>Selisih Harga</th>
                            </tr>

                        </thead>

                        <tbody>

                            @foreach(
                                app(\App\Services\PurchaseBudgetService::class)
                                    ->cumulativeSummary($budget)
                                as $row
                            )

                                <tr>

                                    <td>{{ $row['name'] }}</td>

                                    <td>
                                        {{ $row['budget_quantity'] }}
                                        {{ $row['unit'] }}
                                    </td>

                                    <td>
                                        {{ $row['purchased_quantity'] }}
                                    </td>

                                    <td style="color:{{ $row['remaining_quantity'] < 0 ? '#b91c1c' : '#162032' }}">

                                        {{ $row['remaining_quantity'] }}

                                        @if($row['remaining_quantity'] < 0)

                                            <div class="pm-reference">
                                                Melebihi volume RAB
                                            </div>

                                        @endif

                                    </td>

                                    <td>
                                        Rp{{ number_format($row['budget_amount'], 0, ',', '.') }}
                                    </td>

                                    <td>
                                        Rp{{ number_format($row['purchased_amount'], 0, ',', '.') }}
                                    </td>

                                    <td style="color:{{ $row['price_variance'] > 0 ? '#b91c1c' : '#15803d' }}">

                                        {{ $row['price_variance'] > 0 ? '+' : '' }}
                                        {{ number_format($row['price_variance'], 0, ',', '.') }}

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @endforeach

        </details>

    @endif

    @if($expenseTab === 'construction')

        @include('provesta.rev7.expense-construction')

    @elseif($expenseTab === 'operating')

        @include('provesta.rev7.expense-operating')

    @else

    @if(auth()->user()->hasRole('Departemen Accounting'))

    <section class="pm-panel">

        <div class="pm-header">

            <span class="pm-icon">
                <svg width="23" height="23"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <path d="M3 3h2l3 12h11l3-9H6"/>
                    <circle cx="9" cy="20" r="1.5"/>
                    <circle cx="19" cy="20" r="1.5"/>
                </svg>
            </span>

            <div>
                <h2>Catat Pembelian Material</h2>

                <p>
                    Masukkan rincian pengadaan sesuai transaksi supplier.
                </p>
            </div>

        </div>

        <div class="pm-body">

            <div class="pm-info">
                Pembelian material baru dicatat otomatis sebagai
                persediaan material. Pembelian tunai dan transfer
                dianggap telah dibayar, sedangkan pembelian kredit
                dicatat sebagai utang usaha.
                Transaksi yang telah diposting tidak dapat diedit langsung.
            </div>

            @if($errors->any())

                <div class="pm-alert">

                    <strong>Pembelian belum berhasil disimpan.</strong>

                    <ul style="margin:8px 0 0;padding-left:20px">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>

                </div>

            @endif

            <form
                id="pm-form"
                method="POST"
                action="{{ route('provesta.rev7.purchases.store') }}"
            >

                @csrf

                <div class="pm-section">
                    INFORMASI TRANSAKSI
                </div>

                <label style="display:block;margin-bottom:14px">
                    RAB / Proyek Pembangunan *

                    <select name="budget_id"
                            id="pm-budget"
                            required>

                        <option value="">Pilih RAB approved</option>

                        @foreach($approvedBudgets as $budget)
                            <option value="{{ $budget->id }}"
                                @selected(old('budget_id') == $budget->id)>
                                {{ $budget->budget_number }}
                                —
                                {{ $budget->project->project_name }}
                            </option>
                        @endforeach

                    </select>

                    <small class="pm-reference">
                        Material mengikuti RAB terpilih.
                        Harga aktual boleh berbeda dari harga anggaran.
                    </small>
                </label>

                <div class="pm-grid">

                    <div class="pm-full">

                        <div class="pm-supplier-row">

                            <label>
                                Supplier
                                <span class="pm-required">*</span>

                                <select
                                    name="supplier_id"
                                    id="pm-supplier"
                                    required
                                >

                                    <option value="">
                                        Pilih supplier
                                    </option>

                                    @foreach($suppliers as $s)

                                        <option
                                            value="{{ $s->id }}"
                                            @selected(old('supplier_id') == $s->id)
                                        >
                                            {{ $s->name }}
                                        </option>

                                    @endforeach

                                </select>

                            </label>

                            <button
                                type="button"
                                class="pm-btn pm-btn-secondary"
                                id="pm-add-supplier"
                            >
                                + Tambah Supplier
                            </button>

                        </div>

                        <div
                            id="pm-supplier-success"
                            class="pm-success"
                            role="status"
                            hidden
                        ></div>

                    </div>

                    <label>
                        Tanggal Pembelian
                        <span class="pm-required">*</span>

                        <input
                            type="date"
                            name="purchase_date"
                            value="{{ old('purchase_date', now()->toDateString()) }}"
                            max="{{ now()->toDateString() }}"
                            required
                        >
                    </label>

                    <label>
                        Metode Pembayaran
                        <span class="pm-required">*</span>

                        <select name="payment_method" required>

                            <option value="tunai"
                                @selected(old('payment_method') === 'tunai')>
                                Tunai
                            </option>

                            <option value="transfer"
                                @selected(old('payment_method') === 'transfer')>
                                Transfer
                            </option>

                            <option value="kredit"
                                @selected(old('payment_method') === 'kredit')>
                                Kredit / Belum Dibayar
                            </option>

                        </select>

                    </label>

                </div>

                <hr class="pm-divider">

                <div class="pm-section">
                    RINCIAN PEMBELIAN MATERIAL
                </div>

                <div id="pm-lines"></div>

                <button
                    type="button"
                    id="pm-add-line"
                    class="pm-btn pm-btn-add"
                >
                    + Tambah Rincian Material
                </button>

                <div class="pm-total">

                    <span>Total Pembelian</span>

                    <strong id="pm-grand-total">
                        Rp0
                    </strong>

                </div>

                <div id="pm-form-error" class="pm-alert" hidden></div>

                <div class="pm-actions">

                    <button
                        type="submit"
                        class="pm-btn pm-btn-primary"
                        id="pm-submit"
                    >
                        Simpan Pembelian &amp; Posting Jurnal
                    </button>

                </div>

            </form>

        </div>

    </section>

    {{-- MODAL TAMBAH SUPPLIER --}}

    <dialog
        class="pm-modal"
        id="pm-supplier-modal"
        aria-labelledby="pm-modal-title"
    >

        <div class="pm-header">

            <span class="pm-icon">

                <svg width="23" height="23"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7">
                    <path d="M3 5h12v13H3zM15 9h4l3 4v5h-7"/>
                    <circle cx="7" cy="18" r="2"/>
                    <circle cx="18" cy="18" r="2"/>
                </svg>

            </span>

            <div>

                <h2 id="pm-modal-title">
                    Tambah Supplier Baru
                </h2>

                <p>
                    Daftarkan supplier tanpa meninggalkan transaksi.
                </p>

            </div>

            <button
                type="button"
                class="pm-modal-close"
                id="pm-modal-close"
                aria-label="Tutup modal"
            >
                &times;
            </button>

        </div>

        <div class="pm-body">

            <div class="pm-alert"
                 id="pm-modal-error"
                 role="alert"
                 hidden></div>

            <div class="pm-grid">

                <label class="pm-full">

                    Nama Supplier
                    <span class="pm-required">*</span>

                    <input
                        type="text"
                        id="pm-new-name"
                        maxlength="255"
                        placeholder="Contoh: Toko Bangunan Jakbar"
                        required
                    >

                </label>

                <label class="pm-full">

                    Nomor Telepon
                    <span class="pm-required">*</span>

                    <input
                        type="tel"
                        id="pm-new-phone"
                        maxlength="30"
                        placeholder="08xxxxxxxxxx"
                        required
                    >

                </label>

                <label class="pm-full">

                    Alamat Supplier
                    <span class="pm-required">*</span>

                    <textarea
                        id="pm-new-address"
                        maxlength="2000"
                        placeholder="Alamat lengkap supplier"
                        required
                    ></textarea>

                </label>

            </div>

            <p class="pm-reference">
                Supplier yang disimpan akan langsung ditambahkan
                ke Master Data Supplier dan dipilih pada transaksi ini.
            </p>

            <hr class="pm-divider">

            <div class="pm-actions">

                <button
                    type="button"
                    class="pm-btn pm-btn-secondary"
                    id="pm-modal-cancel"
                >
                    Batal
                </button>

                <button
                    type="button"
                    class="pm-btn pm-btn-primary"
                    id="pm-save-supplier"
                >
                    Simpan Supplier
                </button>

            </div>

        </div>

    </dialog>

    <script>
    (() => {

        const materials = {{ \Illuminate\Support\Js::from(
            $materials->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'unit_name' => $m->unit_name,
                'reference_price' => (string) $m->reference_price,
            ])->values()
        ) }};

        const budgetMap = {{ \Illuminate\Support\Js::from(
            $approvedBudgets->mapWithKeys(fn ($budget) => [
                $budget->id => $budget->details
                    ->where('cost_type', 'material')
                    ->whereNotNull('material_id')
                    ->groupBy('material_id')
                    ->map(fn ($rows) => [
                        'quantity' => $rows->sum('quantity'),
                        'amount' => $rows->sum('total_amount'),
                    ]),
            ])
        ) }};

        const budgetSelect = document.getElementById('pm-budget');

        const oldItems = {{ \Illuminate\Support\Js::from(
            array_values(old('items', []))
        ) }};

        const supplierUrl = {{ \Illuminate\Support\Js::from(
            route('provesta.rev7.suppliers.store')
        ) }};

        const form = document.getElementById('pm-form');

        const container = document.getElementById('pm-lines');

        const addButton = document.getElementById('pm-add-line');

        const submitButton = document.getElementById('pm-submit');

        const grandTotal = document.getElementById('pm-grand-total');

        const formError = document.getElementById('pm-form-error');

        const supplierSelect = document.getElementById('pm-supplier');

        let nextIndex = 0;

        /*
        |--------------------------------------------------------------------------
        | FORMAT NOMINAL
        |--------------------------------------------------------------------------
        */

        function decimalInteger(value, scale) {

            const raw = String(value ?? '').trim();

            if (!/^\d+(\.\d+)?$/.test(raw)) {
                return 0n;
            }

            const parts = raw.split('.');

            const fraction = parts[1] || '';

            if (fraction.length > scale) {
                return 0n;
            }

            return BigInt(parts[0]) * (10n ** BigInt(scale))
                + BigInt(fraction.padEnd(scale, '0') || '0');
        }

        function formatCents(cents) {

            const whole = cents / 100n;

            const fraction = cents % 100n;

            return 'Rp' + whole.toLocaleString('id-ID')
                + (
                    fraction > 0n
                        ? ',' + String(fraction).padStart(2, '0')
                        : ''
                );
        }

        function field(row, name) {

            return row.querySelector(
                `[data-field="${name}"]`
            );
        }

        /*
        |--------------------------------------------------------------------------
        | HARGA ACUAN MATERIAL
        |--------------------------------------------------------------------------
        */

        function refreshMaterial(row, autofill = false) {

            const selected = field(row, 'material_id').value;

            const material = materials.find(item =>
                String(item.id) === selected
            );

            const reference = row.querySelector(
                '[data-role="reference"]'
            );

            const unit = row.querySelector(
                '[data-role="unit"]'
            );

            const price = field(row, 'unit_price');

            reference.replaceChildren();

            if (!material) {

                reference.textContent =
                    'Pilih material untuk melihat harga acuan.';

                unit.textContent = '';

                if (autofill) {
                    price.value = '';
                }

                return;
            }

            unit.textContent =
                '(' + material.unit_name + ')';

            const referenceCents =
                decimalInteger(material.reference_price, 2);

            if (referenceCents <= 0n) {

                reference.textContent =
                    'Harga acuan belum tersedia. Isi harga aktual.';

                if (autofill) {
                    price.value = '';
                }

                return;
            }

            reference.append('Harga acuan: ');

            const strong = document.createElement('strong');

            strong.textContent =
                formatCents(referenceCents)
                + ' / '
                + material.unit_name;

            reference.append(strong);

            if (autofill) {

                price.value =
                    material.reference_price;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | RINCIAN MATERIAL DINAMIS
        |--------------------------------------------------------------------------
        */

        function refreshBudgetOptions(row) {

            const mode = field(row, 'budget_mode');

            const select = field(row, 'material_id');

            const previous = select.value;

            const current = budgetMap[budgetSelect.value] || {};

            const reason = field(row, 'additional_reason');

            select.replaceChildren(
                new Option('Pilih material', '')
            );

            if (budgetSelect.value) {

                materials.filter(material => {

                    const included = Object.prototype
                        .hasOwnProperty.call(
                            current,
                            String(material.id)
                        );

                    return included;

                }).forEach(material => {

                    select.add(new Option(
                        material.name + ' (' + material.unit_name + ')',
                        String(material.id)
                    ));
                });
            }

            select.value = previous;

            reason.required = false;

            refreshMaterial(row, false);
        }

        function addLine(initial = {}) {

            if (
                container.querySelectorAll('.pm-line').length >= 30
            ) {
                return;
            }

            const index = nextIndex++;

            const row = document.createElement('div');

            row.className = 'pm-line';

            row.innerHTML = `

                <div class="pm-line-head">

                    <span class="pm-line-title"
                          data-role="title">
                        Rincian Material
                    </span>

                    <button
                        type="button"
                        class="pm-btn pm-btn-remove"
                        data-role="remove"
                    >
                        Hapus
                    </button>

                </div>

                <input type="hidden"
                       data-field="budget_mode"
                       value="budgeted">

                <div class="pm-line-grid">

                    <label class="pm-material-field">

                        Material
                        <span class="pm-required">*</span>

                        <select
                            data-field="material_id"
                            required
                        ></select>

                        <div class="pm-reference"
                             data-role="reference"></div>

                    </label>

                    <label>

                        Jumlah
                        <span data-role="unit"></span>
                        <span class="pm-required">*</span>

                        <input
                            type="number"
                            data-field="quantity"
                            min="0.001"
                            max="999999999.999"
                            step="0.001"
                            placeholder="0"
                            required
                        >

                    </label>

                    <label>

                        Harga Satuan Aktual (Rp)
                        <span class="pm-required">*</span>

                        <input
                            type="number"
                            data-field="unit_price"
                            min="0.01"
                            max="99999999999999.99"
                            step="0.01"
                            placeholder="0"
                            required
                        >

                        <div class="pm-reference">
                            Sesuaikan dengan invoice supplier.
                        </div>

                    </label>

                </div>

                <label style="display:block;margin-top:12px">
                    Alasan / Catatan Penyimpangan
                    <textarea data-field="additional_reason"
                              maxlength="2000"
                              placeholder="Contoh: kenaikan harga dari supplier"></textarea>
                </label>

                <div class="pm-reference"
                     data-role="budget-info"
                     style="margin-top:8px"></div>

                <div class="pm-line-total">

                    <span>Subtotal Material</span>

                    <strong data-role="subtotal">
                        Rp0
                    </strong>

                </div>

            `;

            row.querySelectorAll('[data-field]')
                .forEach(element => {

                    element.name =
                        `items[${index}][${element.dataset.field}]`;

                });

            const select = field(row, 'material_id');

            select.add(
                new Option('Pilih material', '')
            );

            materials.forEach(material => {

                select.add(
                    new Option(
                        material.name
                            + ' ('
                            + material.unit_name
                            + ')',
                        String(material.id)
                    )
                );
            });

            select.value =
                String(initial.material_id ?? '');

            field(row, 'quantity').value =
                initial.quantity ?? '';

            field(row, 'unit_price').value =
                initial.unit_price ?? '';

            select.addEventListener('change', () => {

                refreshMaterial(row, true);

                updateTotals();
            });

            row.querySelectorAll('input')
                .forEach(input => {

                    input.addEventListener(
                        'input',
                        updateTotals
                    );

                });

            row.querySelector('[data-role="remove"]')
                .addEventListener('click', () => {

                    if (
                        container.querySelectorAll('.pm-line').length <= 1
                    ) {
                        return;
                    }

                    row.remove();

                    updateTotals();

                });

            container.append(row);

            const current = budgetMap[budgetSelect.value] || {};

            field(row, 'budget_mode').value = 'budgeted';

            field(row, 'additional_reason').value =
                initial.additional_reason || '';

            refreshBudgetOptions(row);

            select.value =
                String(initial.material_id ?? '');

            field(row, 'budget_mode')
                .addEventListener('change', () => {
                    refreshBudgetOptions(row);
                    updateTotals();
                });

            field(row, 'additional_reason')
                .addEventListener('input', updateTotals);

            refreshMaterial(
                row,
                !initial.unit_price
            );

            updateTotals();
        }

        /*
        |--------------------------------------------------------------------------
        | TOTAL DAN VALIDASI MATERIAL DUPLIKAT
        |--------------------------------------------------------------------------
        */

        function updateTotals() {

            const rows = Array.from(
                container.querySelectorAll('.pm-line')
            );

            const selected = rows.map(row =>
                field(row, 'material_id').value
            ).filter(Boolean);

            const duplicated =
                new Set(selected).size !== selected.length;

            let total = 0n;

            let validRows = true;

            rows.forEach((row, index) => {

                row.querySelector('[data-role="title"]')
                    .textContent =
                        'Rincian Material ' + (index + 1);

                row.querySelector('[data-role="remove"]')
                    .disabled = rows.length <= 1;

                const select = field(row, 'material_id');

                Array.from(select.options).forEach(option => {

                    option.disabled = Boolean(option.value)
                        && option.value !== select.value
                        && selected.includes(option.value);
                });

                const quantity =
                    decimalInteger(
                        field(row, 'quantity').value,
                        3
                    );

                const price =
                    decimalInteger(
                        field(row, 'unit_price').value,
                        2
                    );

                const subtotal =
                    (quantity * price + 500n) / 1000n;

                row.querySelector('[data-role="subtotal"]')
                    .textContent = formatCents(subtotal);

                if (
                    !select.value
                    || quantity <= 0n
                    || price <= 0n
                    || subtotal <= 0n
                ) {
                    validRows = false;
                }

                const budgetItem =
                    (budgetMap[budgetSelect.value] || {})[select.value];

                const budgetInfo =
                    row.querySelector('[data-role="budget-info"]');

                if (select.value && budgetItem) {

                    const plannedQuantity =
                        Number(budgetItem.quantity);

                    const plannedPrice =
                        Number(budgetItem.amount) / plannedQuantity;

                    const actualQuantity =
                        Number(field(row, 'quantity').value);

                    const actualPrice =
                        Number(field(row, 'unit_price').value);

                    const messages = [
                        'Kuantitas RAB: ' + plannedQuantity,
                        'Harga acuan RAB: Rp' +
                            plannedPrice.toLocaleString('id-ID'),
                    ];

                    if (actualQuantity > plannedQuantity) {
                        messages.push('Kuantitas transaksi melebihi RAB');
                    }

                    const priceDifference =
                        (actualPrice - plannedPrice) * actualQuantity;

                    if (priceDifference > 0) {

                        messages.push(
                            'OVER BUDGET (harga): Rp' +
                            priceDifference.toLocaleString('id-ID', {
                                maximumFractionDigits: 2
                            })
                        );

                        budgetInfo.style.color = '#b45309';

                    } else if (priceDifference < 0) {

                        messages.push(
                            'UNDER BUDGET (harga): Rp' +
                            Math.abs(priceDifference).toLocaleString('id-ID', {
                                maximumFractionDigits: 2
                            })
                        );

                        budgetInfo.style.color = '#15803d';

                    } else {

                        messages.push('Harga sesuai RAB');

                        budgetInfo.style.color = '#657084';
                    }

                    budgetInfo.textContent =
                        messages.join(' | ');

                } else if (select.value) {

                    budgetInfo.textContent =
                        'Material tidak terdaftar dalam RAB.';

                    validRows = false;

                } else {
                    budgetInfo.textContent = '';
                }

                total += subtotal;
            });

            addButton.disabled = rows.length >= 30;

            grandTotal.textContent =
                formatCents(total);

            formError.hidden = true;

            formError.textContent = '';

            if (duplicated) {

                formError.hidden = false;

                formError.textContent =
                    'Material yang sama tidak boleh dimasukkan dua kali.';

            } else if (total > 999999999999999999n) {

                formError.hidden = false;

                formError.textContent =
                    'Total pembelian melebihi batas penyimpanan.';
            }

            submitButton.disabled =
                !budgetSelect.value
                || !validRows
                || duplicated
                || total <= 0n
                || total > 999999999999999999n;
        }

        budgetSelect.addEventListener('change', () => {

            container.querySelectorAll('.pm-line')
                .forEach(row => {
                    refreshBudgetOptions(row);
                });

            updateTotals();
        });

        addButton.addEventListener('click', () => {

            addLine();

        });

        /*
        |--------------------------------------------------------------------------
        | MODAL SUPPLIER
        |--------------------------------------------------------------------------
        */

        const modal =
            document.getElementById('pm-supplier-modal');

        const modalError =
            document.getElementById('pm-modal-error');

        const supplierSuccess =
            document.getElementById('pm-supplier-success');

        const nameInput =
            document.getElementById('pm-new-name');

        const phoneInput =
            document.getElementById('pm-new-phone');

        const addressInput =
            document.getElementById('pm-new-address');

        const saveSupplier =
            document.getElementById('pm-save-supplier');

        const closeButton =
            document.getElementById('pm-modal-close');

        const cancelButton =
            document.getElementById('pm-modal-cancel');

        let savingSupplier = false;

        function closeModal() {

            if (!savingSupplier) {
                modal.close();
            }
        }

        document.getElementById('pm-add-supplier')
            .addEventListener('click', () => {

                modalError.hidden = true;

                modalError.textContent = '';

                modal.showModal();

                nameInput.focus();
            });

        closeButton.addEventListener(
            'click',
            closeModal
        );

        cancelButton.addEventListener(
            'click',
            closeModal
        );

        modal.addEventListener('cancel', event => {

            if (savingSupplier) {

                event.preventDefault();
            }
        });

        /*
        |--------------------------------------------------------------------------
        | SIMPAN SUPPLIER TANPA RELOAD HALAMAN
        |--------------------------------------------------------------------------
        */

        saveSupplier.addEventListener('click', async () => {

            if (savingSupplier) {
                return;
            }

            const inputs = [
                nameInput,
                phoneInput,
                addressInput
            ];

            for (const input of inputs) {

                input.value = input.value.trim();

                if (!input.reportValidity()) {
                    return;
                }
            }

            modalError.hidden = true;

            modalError.textContent = '';

            savingSupplier = true;

            saveSupplier.disabled = true;

            closeButton.disabled = true;

            cancelButton.disabled = true;

            saveSupplier.textContent = 'Menyimpan...';

            try {

                const response = await fetch(supplierUrl, {

                    method: 'POST',

                    credentials: 'same-origin',

                    headers: {

                        'Accept': 'application/json',

                        'Content-Type': 'application/json',

                        'X-CSRF-TOKEN':
                            form.querySelector('[name="_token"]').value,

                        'X-Requested-With': 'XMLHttpRequest',
                    },

                    body: JSON.stringify({

                        name: nameInput.value,

                        phone: phoneInput.value,

                        address: addressInput.value,
                    }),
                });

                const result = await response.json()
                    .catch(() => ({}));

                if (!response.ok) {

                    const validationErrors = result.errors
                        ? Object.values(result.errors).flat()
                        : [];

                    throw new Error(

                        validationErrors.length
                            ? validationErrors.join('\n')
                            : result.message
                                || 'Supplier belum berhasil disimpan. Periksa sesi login dan koneksi.'
                    );
                }

                if (!result.supplier?.id) {

                    throw new Error(
                        'Respons supplier tidak lengkap. Periksa Master Data Supplier sebelum mencoba kembali.'
                    );
                }

                const supplier = result.supplier;

                supplierSelect.add(
                    new Option(
                        supplier.name,
                        String(supplier.id)
                    )
                );

                supplierSelect.value =
                    String(supplier.id);

                supplierSuccess.textContent =
                    supplier.name
                    + ' berhasil ditambahkan dan dipilih.';

                supplierSuccess.hidden = false;

                nameInput.value = '';

                phoneInput.value = '';

                addressInput.value = '';

                modal.close();

            } catch (error) {

                modalError.textContent = error.message;

                modalError.style.whiteSpace = 'pre-line';

                modalError.hidden = false;

            } finally {

                savingSupplier = false;

                saveSupplier.disabled = false;

                closeButton.disabled = false;

                cancelButton.disabled = false;

                saveSupplier.textContent =
                    'Simpan Supplier';
            }
        });

        /*
        |--------------------------------------------------------------------------
        | INISIALISASI FORM
        |--------------------------------------------------------------------------
        */

        if (oldItems.length > 0) {

            oldItems.forEach(item => addLine(item));

        } else {

            addLine();
        }

    })();
    </script>

    @endif

    {{-- RIWAYAT PEMBELIAN --}}

    <section class="pm-panel">

        <div class="pm-header">

            <span class="pm-icon">

                <svg width="23" height="23"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7">
                    <rect x="3" y="4" width="18" height="16" rx="2"/>
                    <path d="M3 9h18M9 9v11M3 14h18"/>
                </svg>

            </span>

            <div>

                <h2>Riwayat Pembelian Material</h2>

                <p>
                    Daftar transaksi pengadaan dan status jurnal terkait.
                </p>

            </div>

        </div>

        <div class="pm-body">

            <div class="tablewrap">

                <table class="pm-table">

                    <thead>

                        <tr>
                            <th>ID Pembelian</th>
                            <th>Tanggal</th>
                            <th>Supplier</th>
                            <th>Metode</th>
                            <th>Total</th>
                            <th>Status Jurnal</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse($purchases as $p)

                            @php
                                $purchaseJournal =
                                    $purchaseJournals->get($p->id);
                            @endphp

                            <tr>

                                <td>
                                    <strong>
                                        {{ $p->purchase_number }}
                                    </strong>

                                    <div class="pm-reference">
                                        {{ $p->budget?->budget_number
                                            ?? 'Historis / tanpa RAB' }}
                                    </div>

                                    @if($p->details->contains(
                                        'budget_status',
                                        'unbudgeted'
                                    ))
                                        <div class="pm-reference"
                                             style="color:#b45309">
                                            Memiliki item Out of Budget
                                        </div>
                                    @endif
                                </td>

                                <td style="white-space:nowrap">
                                    {{ $p->purchase_date?->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ $p->supplier?->name ?? '-' }}
                                </td>

                                <td>
                                    {{ ucfirst($p->payment_method) }}
                                </td>

                                <td style="white-space:nowrap">

                                    <strong>
                                        {{ \App\Support\DisplayMoney::idr(
                                            $p->total_amount
                                        ) }}
                                    </strong>

                                </td>

                                <td>

                                    @if($purchaseJournal?->status === 'posted')

                                        <span class="pm-status posted">
                                            Posted
                                        </span>

                                        <div class="pm-reference">
                                            {{ $purchaseJournal->journal_number }}
                                        </div>

                                    @elseif($purchaseJournal)

                                        <span class="pm-status pending">
                                            Belum Posted
                                        </span>

                                    @else

                                        <span class="pm-status historical">
                                            Belum Direkonsiliasi
                                        </span>

                                    @endif

                                </td>

                                <td>

                                    <a
                                        href="{{ route(
                                            'provesta.rev7.purchases.show',
                                            $p
                                        ) }}"
                                        class="pm-link"
                                    >
                                        Lihat Detail
                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="7"
                                    style="text-align:center;padding:24px;color:#64748b">
                                    Belum ada pembelian material.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div style="margin-top:20px">
                {{ $purchases->links() }}
            </div>

        </div>

    </section>

    @endif

</div>

@endsection
