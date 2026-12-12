@extends('provesta.layout')

@section('title', 'Laporan Realisasi Biaya')

@section('content')

@php
    $money = fn ($cents) =>
        \App\Support\DisplayMoney::idr(
            \App\Support\DecimalAmount::format(
                abs((int) $cents)
            )
        );

    $signedMoney = fn ($cents) =>
        ($cents < 0 ? '-' : '').$money($cents);

    $quantity = fn ($value) =>
        rtrim(
            rtrim(
                number_format((float) $value, 3, ',', '.'),
                '0'
            ),
            ','
        );

    $periodLabel = match (true) {
        !empty($filters['from']) && !empty($filters['to']) =>
            \Carbon\Carbon::parse($filters['from'])->format('d/m/Y')
            .' s.d. '.
            \Carbon\Carbon::parse($filters['to'])->format('d/m/Y'),

        !empty($filters['from']) =>
            'Sejak '.
            \Carbon\Carbon::parse($filters['from'])->format('d/m/Y'),

        !empty($filters['to']) =>
            'Sampai '.
            \Carbon\Carbon::parse($filters['to'])->format('d/m/Y'),

        default => 'Seluruh periode realisasi',
    };

    $selectedUnit = $units->firstWhere(
        'id',
        (int) ($filters['unit_id'] ?? 0)
    );

    $detailsByTransaction = collect($detailRows)
        ->groupBy('realization_id');
@endphp

<style>

    .rl-page {
        --rl-navy: #162032;
        --rl-pink: #D5A6A5;
        --rl-muted: #64748b;
        --rl-border: #dbe2ea;
    }

    .rl-page * {
        box-sizing: border-box;
    }

    .rl-heading {
        color: var(--rl-navy);
        font-size: 27px;
        font-weight: 750;
        margin: 0 0 7px;
    }

    .rl-lead {
        color: var(--rl-muted);
        font-size: 13px;
        line-height: 1.6;
    }

    .rl-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 22px;
    }

    .rl-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
    }

    .rl-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 11px 16px;
        background: #fff;
        border: 1px solid var(--rl-border);
        border-radius: 7px;
        color: var(--rl-navy);
        font-size: 13px;
        font-weight: 650;
        font-family: inherit;
        text-decoration: none;
        cursor: pointer;
    }

    .rl-btn-primary {
        background: var(--rl-navy);
        border-color: var(--rl-navy);
        color: #fff;
    }

    .rl-btn svg {
        width: 17px;
        height: 17px;
        color: var(--rl-pink);
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER LAPORAN
    |--------------------------------------------------------------------------
    */

    .rl-panel {
        background: #fff;
        border: 1px solid var(--rl-border);
        border-radius: 11px;
        overflow: hidden;
        margin-bottom: 22px;
    }

    .rl-panel-head {
        display: flex;
        align-items: center;
        gap: 12px;
        background: var(--rl-navy);
        padding: 17px 21px;
        color: #fff;
    }

    .rl-panel-head h2 {
        margin: 0;
        font-size: 16px;
        font-weight: 650;
        color: #fff;
    }

    .rl-icon {
        display: grid;
        place-items: center;
        width: 37px;
        height: 37px;
        background: rgba(255,255,255,.1);
        color: var(--rl-pink);
        border-radius: 8px;
        flex-shrink: 0;
    }

    .rl-icon svg {
        width: 20px;
        height: 20px;
    }

    .rl-panel-body {
        padding: 21px;
    }

    .rl-filter-grid {
        display: grid;
        grid-template-columns: repeat(3,minmax(0,1fr));
        gap: 16px;
    }

    .rl-page label {
        display: block;
        color: var(--rl-navy);
        font-size: 13px;
        font-weight: 600;
    }

    .rl-page input,
    .rl-page select {
        width: 100%;
        min-width: 0;
        min-height: 42px;
        padding: 10px 12px;
        margin-top: 7px;
        border: 1px solid #d5dce5;
        border-radius: 7px;
        background: #fff;
        color: var(--rl-navy);
        font-size: 13px;
        font-family: inherit;
    }

    .rl-page input:focus,
    .rl-page select:focus {
        outline: none;
        border-color: var(--rl-pink);
        box-shadow: 0 0 0 3px rgba(213,166,165,.18);
    }

    .rl-note {
        color: var(--rl-muted);
        font-size: 12px;
        line-height: 1.7;
        margin-top: 12px;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN REALISASI
    |--------------------------------------------------------------------------
    */

    .rl-stats {
        display: grid;
        grid-template-columns: repeat(4,minmax(0,1fr));
        gap: 15px;
        margin-bottom: 22px;
    }

    .rl-stat {
        background: #fff;
        border: 1px solid var(--rl-border);
        border-radius: 10px;
        padding: 19px;
    }

    .rl-stat-label {
        color: var(--rl-muted);
        font-size: 12px;
        margin-bottom: 9px;
    }

    .rl-stat-value {
        color: var(--rl-navy);
        font-size: clamp(16px,1.5vw,24px);
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .rl-stat-note {
        color: var(--rl-muted);
        font-size: 11px;
        margin-top: 7px;
        line-height: 1.5;
    }

    .rl-alert {
        padding: 14px 16px;
        border: 1px solid #fecaca;
        border-left: 4px solid #b91c1c;
        border-radius: 7px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN LAPORAN FORMAL
    |--------------------------------------------------------------------------
    */

    .rl-document-area {
        background: #e9edf3;
        border: 1px solid var(--rl-border);
        border-radius: 12px;
        padding: 24px;
        overflow-x: auto;
    }

    .rl-paper {
        width: 100%;
        min-width: 1000px;
        max-width: 1450px;
        padding: 38px;
        margin: 0 auto;
        background: #fff;
        color: #111;
        font-family: "Times New Roman", Times, serif;
        font-size: 13px;
        line-height: 1.5;
        box-shadow: 0 3px 14px rgba(15,23,42,.07);
    }

    .rl-paper * {
        font-family: "Times New Roman", Times, serif;
    }

    .rl-letterhead {
        text-align: center;
        border-bottom: 4px double #111;
        padding-bottom: 15px;
        margin-bottom: 21px;
    }

    .rl-company {
        color: #111;
        font-size: 32px;
        font-weight: bold;
        letter-spacing: 3px;
        line-height: 1.2;
        margin: 0;
    }

    .rl-company-desc {
        font-size: 12px;
        font-weight: bold;
        letter-spacing: 1px;
        margin-top: 6px;
    }

    .rl-document-title {
        color: #111;
        text-align: center;
        font-size: 19px;
        font-weight: bold;
        margin: 0 0 5px;
    }

    .rl-document-subtitle {
        text-align: center;
        margin-bottom: 24px;
    }

    .rl-meta {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 8px 25px;
        margin: 20px 0;
    }

    .rl-meta-row {
        display: grid;
        grid-template-columns: 135px 12px minmax(0,1fr);
        gap: 4px;
        align-items: start;
    }

    .rl-section-title {
        color: #111;
        font-size: 15px;
        font-weight: bold;
        margin: 27px 0 11px;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL LAPORAN
    |--------------------------------------------------------------------------
    */

    .rl-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        color: #111;
        font-size: 11px;
        margin-bottom: 15px;
    }

    .rl-table th,
    .rl-table td {
        border: 1px solid #555;
        padding: 8px 6px;
        vertical-align: top;
        overflow-wrap: anywhere;
    }

    .rl-table th {
        background: #e8ebef;
        color: #111;
        text-align: center;
        font-weight: bold;
        vertical-align: middle;
    }

    .rl-right {
        text-align: right;
    }

    .rl-center {
        text-align: center;
    }

    .rl-item-name {
        font-weight: bold;
    }

    .rl-item-note {
        color: #555;
        font-size: 10px;
        line-height: 1.5;
        margin-top: 4px;
    }

    .rl-transaction-head td {
        background: #f1f3f6;
        font-weight: bold;
    }

    .rl-subtotal td {
        background: #f8fafc;
        font-weight: bold;
    }

    .rl-total td {
        background: #e5e9ef;
        font-weight: bold;
    }

    .rl-empty {
        color: #666;
        text-align: center;
        font-style: italic;
        padding: 20px !important;
    }

    .rl-link {
        color: #2855a2;
        text-decoration: none;
        font-weight: bold;
        font-size: 11px;
    }

    .rl-reason {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .rl-document-note {
        color: #333;
        font-size: 12px;
        line-height: 1.7;
        margin: 10px 0 16px;
    }

    .rl-warning {
        color: #b91c1c;
    }

    .rl-category-bar {
        height: 6px;
        background: #e5e7eb;
        border-radius: 5px;
        overflow: hidden;
        margin-top: 7px;
    }

    .rl-category-fill {
        height: 100%;
        background: #D5A6A5;
        border-radius: 5px;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN AKHIR
    |--------------------------------------------------------------------------
    */

    .rl-summary {
        width: 58%;
        margin: 20px 0 20px auto;
        border-collapse: collapse;
        font-size: 13px;
    }

    .rl-summary td {
        padding: 7px 0;
        vertical-align: top;
    }

    .rl-summary td:last-child {
        text-align: right;
        padding-left: 12px;
    }

    .rl-summary-final td {
        border-top: 2px solid #111;
        font-size: 16px;
        font-weight: bold;
        padding-top: 11px;
    }

    .rl-conclusion {
        border: 1px solid #555;
        padding: 15px;
        margin-top: 16px;
        font-size: 13px;
        line-height: 1.8;
    }

    /*
    |--------------------------------------------------------------------------
    | TANDA TANGAN PEMERIKSAAN
    |--------------------------------------------------------------------------
    */

    .rl-signatures {
        display: flex;
        justify-content: space-between;
        gap: 40px;
        margin-top: 35px;
    }

    .rl-signature {
        width: 240px;
        text-align: center;
    }

    .rl-signature-space {
        height: 65px;
    }

    .rl-signature-name {
        border-bottom: 1px solid #111;
        font-weight: bold;
        padding: 4px 0;
    }

    .rl-footer {
        color: #555;
        border-top: 1px solid #777;
        font-size: 10px;
        line-height: 1.7;
        margin-top: 28px;
        padding-top: 12px;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media(max-width: 1100px) {

        .rl-stats {
            grid-template-columns:
                repeat(2,minmax(0,1fr));
        }
    }

    @media(max-width: 700px) {

        .rl-filter-grid {
            grid-template-columns: 1fr;
        }

        .rl-document-area {
            padding: 12px;
        }

        .rl-heading {
            font-size: 23px;
        }

        .rl-stat {
            padding: 13px;
        }

        .rl-stats {
            gap: 10px;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CETAK A4 LANDSCAPE
    |--------------------------------------------------------------------------
    */

    @page {
        size: A4 landscape;
        margin: 12mm;
    }

    @media print {

        html,
        body {
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
            width: auto !important;
            height: auto !important;
            overflow: visible !important;
        }

        body * {
            visibility: hidden !important;
        }

        body:has(#actual-report-paper)
            *:has(#actual-report-paper) {

                display: block !important;
                position: static !important;
                width: auto !important;
                min-width: 0 !important;
                max-width: none !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                background: #fff !important;
                border: 0 !important;
                box-shadow: none !important;
                transform: none !important;
            }

        body:has(#actual-report-paper)
            *:not(#actual-report-paper):not(:has(#actual-report-paper)):not(#actual-report-paper *) {

                display: none !important;
            }

        #actual-report-paper,
        #actual-report-paper * {
            visibility: visible !important;
        }

        #actual-report-paper {
            display: block !important;
            position: static !important;
            width: 100% !important;
            min-width: 0 !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            box-shadow: none !important;
            font-size: 10pt;
        }

        .rl-no-print {
            display: none !important;
        }

        .rl-table {
            font-size: 8.5pt;
        }

        .rl-table th,
        .rl-table td {
            padding: 5px;
        }

        .rl-table thead {
            display: table-header-group;
        }

        .rl-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rl-transaction-head {
            break-after: avoid;
        }

        .rl-section-title {
            break-after: avoid;
        }

        .rl-meta,
        .rl-letterhead,
        .rl-summary,
        .rl-signatures,
        .rl-conclusion {
            break-inside: avoid;
        }

        .rl-warning {
            color: #111 !important;
        }

        .rl-table th,
        .rl-transaction-head td,
        .rl-subtotal td,
        .rl-total td,
        .rl-category-fill {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    }

</style>

<div class="rl-page">

    {{-- JUDUL HALAMAN --}}

    <div class="rl-toolbar rl-no-print">

        <div>

            <h1 class="rl-heading">

                Laporan Realisasi Biaya

            </h1>

            <div class="rl-lead">

                Rekapitulasi seluruh biaya aktual pembangunan
                berdasarkan periode transaksi.

            </div>

        </div>

        <div class="rl-actions">

            <a
                class="rl-btn"
                href="{{ route('provesta.rab.realizations') }}"
            >

                Pencatatan Realisasi

            </a>

            <button
                type="button"
                class="rl-btn rl-btn-primary"
                onclick="window.print()"
            >

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path d="M6 8V3h12v5"/>
                    <rect x="3" y="8"
                          width="18" height="9"
                          rx="2"/>
                    <path d="M6 14h12v8H6z"/>
                    <path d="M17 11h1"/>
                </svg>

                Cetak Laporan

            </button>

        </div>

    </div>

    {{-- FILTER LAPORAN --}}

    <section class="rl-panel rl-no-print">

        <div class="rl-panel-head">

            <div class="rl-icon">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path d="M4 5h16l-6 7v6l-4 2v-8z"/>
                </svg>

            </div>

            <h2>Filter Periode Realisasi</h2>

        </div>

        <div class="rl-panel-body">

            <form
                method="GET"
                action="{{ url()->current() }}"
            >

                <div class="rl-filter-grid">

                    <label>

                        Dari Tanggal

                        <input
                            type="date"
                            name="from"
                            value="{{ $filters['from'] ?? '' }}"
                        >

                    </label>

                    <label>

                        Sampai Tanggal

                        <input
                            type="date"
                            name="to"
                            value="{{ $filters['to'] ?? '' }}"
                        >

                    </label>

                    <label>

                        Unit Pembangunan

                        <select name="unit_id">

                            <option value="">

                                Semua Unit

                            </option>

                            @foreach($units as $unit)

                                <option
                                    value="{{ $unit->id }}"
                                    @selected(
                                        (int) ($filters['unit_id'] ?? 0)
                                        === (int) $unit->id
                                    )
                                >

                                    {{ $unit->code }}

                                </option>

                            @endforeach

                        </select>

                    </label>

                </div>

                <div
                    class="rl-actions"
                    style="margin-top:17px"
                >

                    <a
                        href="{{ url()->current() }}"
                        class="rl-btn"
                    >

                        Reset

                    </a>

                    <button
                        type="submit"
                        class="rl-btn rl-btn-primary"
                    >

                        Terapkan Filter

                    </button>

                </div>

            </form>

            <div class="rl-note">

                Pilih periode untuk mengetahui seluruh biaya
                pembangunan yang direalisasikan selama periode
                tersebut.

                Filter unit mencakup seluruh transaksi proyek
                yang berhubungan dengan unit terpilih.

            </div>

        </div>

    </section>

    @if($errors->any())

        <div class="rl-alert rl-no-print">

            @foreach($errors->all() as $error)

                <div>{{ $error }}</div>

            @endforeach

        </div>

    @endif

    {{-- RINGKASAN REALISASI --}}

    <div class="rl-stats rl-no-print">

        <div class="rl-stat">

            <div class="rl-stat-label">

                Total Realisasi Periode

            </div>

            <div class="rl-stat-value">

                {{ $money($realizationTotalCents) }}

            </div>

            <div class="rl-stat-note">

                Total biaya aktual tercatat

            </div>

        </div>

        <div class="rl-stat">

            <div class="rl-stat-label">

                Jumlah Transaksi

            </div>

            <div class="rl-stat-value">

                {{ $realizationCount }}

            </div>

            <div class="rl-stat-note">

                Dokumen realisasi biaya

            </div>

        </div>

        <div class="rl-stat">

            <div class="rl-stat-label">

                Proyek dengan Realisasi

            </div>

            <div class="rl-stat-value">

                {{ $realizedProjectCount }} Proyek

            </div>

            <div class="rl-stat-note">

                Berdasarkan periode terpilih

            </div>

        </div>

        <div class="rl-stat">

            <div class="rl-stat-label">

                Jumlah Rincian Biaya

            </div>

            <div class="rl-stat-value">

                {{ $realizationDetailCount }}

            </div>

            <div class="rl-stat-note">

                Seluruh item biaya aktual

            </div>

        </div>

    </div>

    {{-- PEMERIKSAAN DATA --}}

    @if(!$realizationIsBalanced)

        <div class="rl-alert rl-no-print">

            <strong>

                Terdapat ketidaksesuaian data realisasi.

            </strong>

            <div>

                Jumlah transaksi yang perlu diperiksa:

                {{ $realizationMismatchCount }}.

            </div>

            <div>

                Selisih total transaksi dan rincian:

                {{ $signedMoney($realizationDifferenceCents) }}.

            </div>

            Mohon lakukan pemeriksaan sebelum menggunakan laporan.

        </div>

    @endif

    {{-- DOKUMEN FORMAL --}}

    <div class="rl-document-area">

        <article
            class="rl-paper"
            id="actual-report-paper"
        >

            {{-- KOP PERUSAHAAN --}}

            <div class="rl-letterhead">

                <h2 class="rl-company">

                    PROVESTA

                </h2>

                <div class="rl-company-desc">

                    PROPERTY DEVELOPMENT &amp; INVESTMENT

                </div>

            </div>

            <h2 class="rl-document-title">

                LAPORAN REALISASI BIAYA PEMBANGUNAN

            </h2>

            <div class="rl-document-subtitle">

                {{ $periodLabel }}

            </div>

            {{-- IDENTITAS LAPORAN --}}

            <div class="rl-meta">

                <div class="rl-meta-row">

                    <strong>Periode Realisasi</strong>

                    <span>:</span>

                    <span>{{ $periodLabel }}</span>

                </div>

                <div class="rl-meta-row">

                    <strong>Tanggal Cetak</strong>

                    <span>:</span>

                    <span>

                        {{ now()
                            ->locale('id')
                            ->translatedFormat('d F Y') }}

                    </span>

                </div>

                <div class="rl-meta-row">

                    <strong>Filter Unit</strong>

                    <span>:</span>

                    <span>

                        {{ $selectedUnit?->code ?? 'Semua Unit' }}

                    </span>

                </div>

                <div class="rl-meta-row">

                    <strong>Departemen</strong>

                    <span>:</span>

                    <span>Accounting</span>

                </div>

                <div class="rl-meta-row">

                    <strong>Jumlah Proyek</strong>

                    <span>:</span>

                    <span>

                        {{ $realizedProjectCount }} proyek

                    </span>

                </div>

                <div class="rl-meta-row">

                    <strong>Jumlah Transaksi</strong>

                    <span>:</span>

                    <span>

                        {{ $realizationCount }} transaksi

                    </span>

                </div>

            </div>

            {{-- A. RINGKASAN REALISASI --}}

            <h3 class="rl-section-title">

                A. Ringkasan Realisasi Biaya

            </h3>

            <table class="rl-table">

                <thead>

                    <tr>

                        <th>Jumlah Proyek</th>

                        <th>Jumlah Transaksi</th>

                        <th>Jumlah Rincian</th>

                        <th>Total Realisasi (Rp)</th>

                    </tr>

                </thead>

                <tbody>

                    <tr>

                        <td class="rl-center">

                            {{ $realizedProjectCount }}

                        </td>

                        <td class="rl-center">

                            {{ $realizationCount }}

                        </td>

                        <td class="rl-center">

                            {{ $realizationDetailCount }}

                        </td>

                        <td class="rl-right">

                            <strong>

                                {{ $money($realizationTotalCents) }}

                            </strong>

                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- B. RINCIAN TRANSAKSI --}}

            <h3 class="rl-section-title">

                B. Rincian Realisasi Biaya Pembangunan

            </h3>

            <table class="rl-table">

                <colgroup>

                    <col style="width:4%">

                    <col style="width:14%">

                    <col style="width:26%">

                    <col style="width:13%">

                    <col style="width:9%">

                    <col style="width:8%">

                    <col style="width:12%">

                    <col style="width:14%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Kategori Biaya</th>

                        <th>Uraian Biaya</th>

                        <th>Pembebanan</th>

                        <th>Volume</th>

                        <th>Satuan</th>

                        <th>Harga Satuan (Rp)</th>

                        <th>Jumlah (Rp)</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($transactionRows as $transaction)

                        {{-- IDENTITAS TRANSAKSI --}}

                        <tr class="rl-transaction-head">

                            <td colspan="8">

                                {{ $transaction['realization_date']
                                    ?->format('d/m/Y') ?? '-' }}

                                &nbsp; | &nbsp;

                                {{ $transaction['realization_number'] }}

                                &nbsp; | &nbsp;

                                {{ $transaction['project_name'] }}

                                <div class="rl-item-note">

                                    RAB:

                                    {{ $transaction['budget_number'] }}

                                    &nbsp; | &nbsp;

                                    Unit:

                                    {{ $transaction['unit_codes'] }}

                                    &nbsp; | &nbsp;

                                    Referensi:

                                    {{ $transaction['reference_number']
                                        ?: '-' }}

                                </div>

                                <div class="rl-item-note">

                                    Dicatat oleh:

                                    {{ $transaction['recorded_by'] }}

                                </div>

                                @if($transaction['notes'])

                                    <div class="rl-item-note">

                                        Catatan:

                                        {{ $transaction['notes'] }}

                                    </div>

                                @endif

                                <div class="rl-no-print"
                                     style="margin-top:5px">

                                    <a
                                        class="rl-link"
                                        href="{{ route(
                                            'provesta.rev7.realizations.show',
                                            $transaction['id']
                                        ) }}"
                                    >

                                        Lihat Bukti Pencatatan →

                                    </a>

                                </div>

                            </td>

                        </tr>

                        {{-- ITEM BIAYA TRANSAKSI --}}

                        @forelse(
                            $detailsByTransaction->get(
                                $transaction['id'],
                                collect()
                            )
                            as $row
                        )

                            <tr>

                                <td class="rl-center">

                                    {{ $loop->iteration }}

                                </td>

                                <td>

                                    {{ $row['cost_type'] }}

                                </td>

                                <td>

                                    <div class="rl-item-name">

                                        {{ $row['item_name'] }}

                                    </div>

                                    <div class="rl-item-note">

                                        {{ $row['work_component'] }}

                                    </div>

                                    @if($row['is_unbudgeted'])

                                        <div class="rl-item-note">

                                            Biaya di luar RAB

                                        </div>

                                        @if($row['reason'])

                                            <div class="rl-item-note rl-reason">Alasan: {{ $row['reason'] }}</div>

                                        @endif

                                    @endif

                                </td>

                                <td>

                                    {{ $row['allocation'] }}

                                </td>

                                <td class="rl-right">

                                    {{ $quantity($row['quantity']) }}

                                </td>

                                <td class="rl-center">

                                    {{ $row['unit_name'] }}

                                </td>

                                <td class="rl-right">

                                    {{ \App\Support\DisplayMoney::idr(
                                        $row['unit_price']
                                    ) }}

                                </td>

                                <td class="rl-right">

                                    {{ $money($row['actual_cents']) }}

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="8"
                                    class="rl-empty"
                                >

                                    Tidak terdapat rincian transaksi.

                                </td>

                            </tr>

                        @endforelse

                        {{-- SUBTOTAL TRANSAKSI --}}

                        <tr class="rl-subtotal">

                            <td
                                colspan="7"
                                class="rl-right"
                            >

                                Subtotal Rincian

                                {{ $transaction['realization_number'] }}

                            </td>

                            <td class="rl-right">

                                {{ $money(
                                    $transaction['detail_cents']
                                ) }}

                            </td>

                        </tr>

                        @if(!$transaction['is_balanced'])

                            <tr>

                                <td
                                    colspan="7"
                                    class="rl-warning"
                                >

                                    Total tercatat pada header:

                                    {{ $money(
                                        $transaction['actual_cents']
                                    ) }}.

                                    Selisih memerlukan pemeriksaan.

                                </td>

                                <td class="rl-right rl-warning">

                                    {{ $signedMoney(
                                        $transaction['difference_cents']
                                    ) }}

                                </td>

                            </tr>

                        @endif

                    @empty

                        <tr>

                            <td
                                colspan="8"
                                class="rl-empty"
                            >

                                Tidak terdapat transaksi realisasi
                                pada periode yang dipilih.

                            </td>

                        </tr>

                    @endforelse

                    <tr class="rl-total">

                        <td colspan="7">

                            TOTAL SELURUH RINCIAN BIAYA

                        </td>

                        <td class="rl-right">

                            {{ $money(
                                $realizationDetailTotalCents
                            ) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            <div class="rl-document-note">

                Rincian transaksi disusun berdasarkan tanggal
                realisasi secara kronologis.

                Biaya di luar RAB tetap dicantumkan karena
                merupakan bagian dari biaya aktual yang tercatat.

            </div>

            {{-- C. REKAPITULASI KATEGORI --}}

            <h3 class="rl-section-title">

                C. Rekapitulasi Berdasarkan Kategori Biaya

            </h3>

            <table class="rl-table">

                <colgroup>

                    <col style="width:5%">

                    <col style="width:35%">

                    <col style="width:15%">

                    <col style="width:25%">

                    <col style="width:20%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Kategori Biaya</th>

                        <th>Jumlah Rincian</th>

                        <th>Total Realisasi (Rp)</th>

                        <th>Proporsi Biaya</th>

                    </tr>

                </thead>

                <tbody>

                    @foreach($realizedCategoryRows as $row)

                        @php
                            $share =
                                $realizationDetailTotalCents > 0
                                    ? (
                                        $row['actual_cents']
                                        / $realizationDetailTotalCents
                                        * 100
                                    )
                                    : 0;
                        @endphp

                        <tr>

                            <td class="rl-center">

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                {{ $row['label'] }}

                            </td>

                            <td class="rl-center">

                                {{ $row['detail_count'] }}

                            </td>

                            <td class="rl-right">

                                {{ $money($row['actual_cents']) }}

                            </td>

                            <td class="rl-right">

                                {{ number_format(
                                    $share,
                                    2,
                                    ',',
                                    '.'
                                ) }}%

                                <div class="rl-category-bar">

                                    <div
                                        class="rl-category-fill"
                                        style="width:{{ max(
                                            0,
                                            min(100, $share)
                                        ) }}%"
                                    ></div>

                                </div>

                            </td>

                        </tr>

                    @endforeach

                    <tr class="rl-total">

                        <td colspan="2">

                            TOTAL KATEGORI BIAYA

                        </td>

                        <td class="rl-center">

                            {{ $realizationDetailCount }}

                        </td>

                        <td class="rl-right">

                            {{ $money(
                                $realizationDetailTotalCents
                            ) }}

                        </td>

                        <td class="rl-right">

                            {{ $realizationDetailTotalCents > 0
                                ? '100%'
                                : '0%' }}

                        </td>

                    </tr>

                </tbody>

            </table>

            <div class="rl-document-note">

                Proporsi biaya menunjukkan persentase
                masing-masing kategori terhadap keseluruhan
                rincian biaya aktual pada periode laporan.

                Persentase setiap kategori dapat mengalami
                pembulatan.

            </div>

            {{-- D. REKAPITULASI PROYEK --}}

            <h3 class="rl-section-title">

                D. Rekapitulasi Realisasi per Proyek

            </h3>

            <table class="rl-table">

                <colgroup>

                    <col style="width:5%">

                    <col style="width:23%">

                    <col style="width:23%">

                    <col style="width:12%">

                    <col style="width:12%">

                    <col style="width:25%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Nama Proyek / RAB</th>

                        <th>Unit Pembangunan</th>

                        <th>Transaksi</th>

                        <th>Rincian</th>

                        <th>Total Realisasi (Rp)</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($realizedProjectRows as $row)

                        <tr>

                            <td class="rl-center">

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                <div class="rl-item-name">

                                    {{ $row['project_name'] }}

                                </div>

                                <div class="rl-item-note">

                                    {{ $row['budget_numbers'] }}

                                </div>

                            </td>

                            <td>

                                {{ $row['unit_codes'] }}

                                <div class="rl-item-note">

                                    {{ $row['unit_count'] }} unit

                                </div>

                            </td>

                            <td class="rl-center">

                                {{ $row['transaction_count'] }}

                            </td>

                            <td class="rl-center">

                                {{ $row['detail_count'] }}

                            </td>

                            <td class="rl-right">

                                {{ $money(
                                    $row['actual_cents']
                                ) }}

                                @if(
                                    $row['actual_cents']
                                    !== $row['detail_cents']
                                )

                                    <div class="rl-item-note rl-warning">

                                        Rincian perlu direkonsiliasi.

                                    </div>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="6"
                                class="rl-empty"
                            >

                                Belum terdapat proyek dengan
                                realisasi pada periode ini.

                            </td>

                        </tr>

                    @endforelse

                    <tr class="rl-total">

                        <td colspan="3">

                            TOTAL REALISASI PROYEK

                        </td>

                        <td class="rl-center">

                            {{ $realizationCount }}

                        </td>

                        <td class="rl-center">

                            {{ $realizationDetailCount }}

                        </td>

                        <td class="rl-right">

                            {{ $money($realizationTotalCents) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            <div class="rl-document-note">

                Satu proyek dapat mencakup beberapa unit
                pembangunan. Setiap transaksi dihitung satu kali
                pada proyek terkait.

                Rekapitulasi proyek menggunakan total transaksi
                realisasi yang tercatat.

            </div>

            {{-- E. REKAPITULASI BULANAN --}}

            <h3 class="rl-section-title">

                E. Rekapitulasi Realisasi Bulanan

            </h3>

            <table class="rl-table">

                <colgroup>

                    <col style="width:5%">

                    <col style="width:30%">

                    <col style="width:20%">

                    <col style="width:20%">

                    <col style="width:25%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Bulan</th>

                        <th>Jumlah Transaksi</th>

                        <th>Jumlah Rincian</th>

                        <th>Total Realisasi (Rp)</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($monthlyRows as $row)

                        <tr>

                            <td class="rl-center">

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                {{ $row['label'] }}

                            </td>

                            <td class="rl-center">

                                {{ $row['transaction_count'] }}

                            </td>

                            <td class="rl-center">

                                {{ $row['detail_count'] }}

                            </td>

                            <td class="rl-right">

                                {{ $money(
                                    $row['actual_cents']
                                ) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="5"
                                class="rl-empty"
                            >

                                Tidak terdapat realisasi bulanan
                                pada periode ini.

                            </td>

                        </tr>

                    @endforelse

                    <tr class="rl-total">

                        <td colspan="2">

                            TOTAL REALISASI PERIODE

                        </td>

                        <td class="rl-center">

                            {{ $realizationCount }}

                        </td>

                        <td class="rl-center">

                            {{ $realizationDetailCount }}

                        </td>

                        <td class="rl-right">

                            {{ $money($realizationTotalCents) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            <div class="rl-document-note">

                Rekapitulasi bulanan menampilkan bulan-bulan
                yang memiliki transaksi realisasi sesuai
                filter periode.

            </div>

            {{-- F. RINGKASAN AKHIR --}}

            <h3 class="rl-section-title">

                F. Ringkasan Akhir Realisasi Biaya

            </h3>

            <table class="rl-summary">

                <tbody>

                    <tr>

                        <td>Jumlah Proyek Pembangunan</td>

                        <td>

                            {{ $realizedProjectCount }} proyek

                        </td>

                    </tr>

                    <tr>

                        <td>Jumlah Transaksi Realisasi</td>

                        <td>

                            {{ $realizationCount }} transaksi

                        </td>

                    </tr>

                    <tr>

                        <td>Jumlah Rincian Biaya</td>

                        <td>

                            {{ $realizationDetailCount }} rincian

                        </td>

                    </tr>

                    <tr>

                        <td>Rincian Biaya Terhubung RAB</td>

                        <td>

                            {{ $money(
                                $realizationDetailTotalCents
                                - $realizationUnbudgetedCents
                            ) }}

                        </td>

                    </tr>

                    <tr>

                        <td>

                            Rincian Biaya di Luar RAB

                            ({{ $realizationUnbudgetedCount }} item)

                        </td>

                        <td>

                            {{ $money(
                                $realizationUnbudgetedCents
                            ) }}

                        </td>

                    </tr>

                    <tr>

                        <td>Total Rincian Biaya</td>

                        <td>

                            {{ $money(
                                $realizationDetailTotalCents
                            ) }}

                        </td>

                    </tr>

                    @if(!$realizationIsBalanced)

                        <tr class="rl-warning">

                            <td>Selisih Data Belum Direkonsiliasi</td>

                            <td>

                                {{ $signedMoney(
                                    $realizationDifferenceCents
                                ) }}

                            </td>

                        </tr>

                    @endif

                    <tr class="rl-summary-final">

                        <td>

                            TOTAL REALISASI PERIODE

                        </td>

                        <td>

                            {{ $money(
                                $realizationTotalCents
                            ) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- KETERANGAN LAPORAN --}}

            <div class="rl-conclusion">

                <strong>

                    Keterangan Laporan

                </strong>

                <div>

                    Selama periode {{ $periodLabel }},
                    terdapat {{ $realizationCount }}
                    transaksi realisasi dengan
                    {{ $realizationDetailCount }}
                    rincian biaya pada
                    {{ $realizedProjectCount }}
                    proyek pembangunan.

                </div>

                <div style="margin-top:8px">

                    Total realisasi biaya yang tercatat
                    pada periode tersebut adalah

                    <strong>

                        {{ $money(
                            $realizationTotalCents
                        ) }}.

                    </strong>

                </div>

                @if(!$realizationIsBalanced)

                    <div
                        class="rl-warning"
                        style="margin-top:8px"
                    >

                        PERHATIAN:

                        Terdapat {{ $realizationMismatchCount }}
                        transaksi dengan ketidaksesuaian antara
                        nominal header dan rincian transaksi.

                        Laporan memerlukan pemeriksaan lebih lanjut
                        sebelum digunakan sebagai laporan final.

                    </div>

                @endif

                <div style="margin-top:8px">

                    Analisis perbandingan biaya terhadap RAB,
                    penyimpangan volume dan harga, serta
                    kelebihan anggaran disajikan secara
                    terpisah pada Laporan Penyimpangan Anggaran.

                </div>

                <div
                    class="rl-no-print"
                    style="margin-top:8px"
                >

                    <a
                        class="rl-link"
                        href="{{ route(
                            'provesta.reports.exceptions',
                            $filters
                        ) }}"
                    >

                        Buka Laporan Penyimpangan →

                    </a>

                </div>

            </div>

            {{-- TANDA TANGAN --}}

            <div class="rl-signatures">

                <div class="rl-signature">

                    <div>Disusun oleh,</div>

                    <div>Departemen Accounting</div>

                    <div class="rl-signature-space"></div>

                    <div class="rl-signature-name">

                        (________________________)

                    </div>

                </div>

                <div class="rl-signature">

                    <div>Diperiksa oleh,</div>

                    <div>Owner</div>

                    <div class="rl-signature-space"></div>

                    <div class="rl-signature-name">

                        (________________________)

                    </div>

                </div>

            </div>

            {{-- FOOTER --}}

            <div class="rl-footer">

                Laporan ini merupakan rekapitulasi seluruh
                biaya aktual pembangunan yang tercatat pada
                sistem PROVESTA sesuai periode dan filter
                yang dipilih.

                Nilai realisasi tidak secara otomatis
                menunjukkan bahwa pembayaran telah dilakukan
                atau jurnal akuntansi telah diposting.

                Kolom tanda tangan disediakan untuk
                pemeriksaan manual.

            </div>

        </article>

    </div>

</div>

@endsection