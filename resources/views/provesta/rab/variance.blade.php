@extends('provesta.layout')

@section('title', 'Detail Penyimpangan Anggaran')

@section('content')

@php
    $money = fn ($cents) =>
        \App\Support\DisplayMoney::idr(
            \App\Support\DecimalAmount::format(
                abs((int) $cents)
            )
        );

    $signedMoney = fn ($cents) =>
        ($cents < 0 ? '-' : '') . $money($cents);

    $number = fn ($value, $scale = 2) =>
        rtrim(
            rtrim(
                number_format(
                    (float) $value,
                    $scale,
                    ',',
                    '.'
                ),
                '0'
            ),
            ','
        );

    $periodFrom = !empty($filters['from'])
        ? \Carbon\Carbon::parse($filters['from'])
            ->locale('id')
            ->translatedFormat('d F Y')
        : null;

    $periodTo = !empty($filters['to'])
        ? \Carbon\Carbon::parse($filters['to'])
            ->locale('id')
            ->translatedFormat('d F Y')
        : null;

    $periodLabel = match (true) {
        $periodFrom && $periodTo =>
            $periodFrom.' s.d. '.$periodTo,

        $periodFrom !== null =>
            'Sejak '.$periodFrom,

        $periodTo !== null =>
            'Sampai '.$periodTo,

        default =>
            'Seluruh periode realisasi',
    };
@endphp

<style>

    .vr-page {
        --vr-navy: #162032;
        --vr-pink: #D5A6A5;
        --vr-muted: #64748b;
        --vr-border: #dbe2ea;
        --vr-red: #b91c1c;
        --vr-green: #15803d;
    }

    .vr-page * {
        box-sizing: border-box;
    }

    .vr-page .vr-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .vr-page .vr-back {
        color: #2855a2;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }

    .vr-page .vr-heading {
        font-size: 27px;
        font-weight: 750;
        color: var(--vr-navy);
        margin: 0 0 7px;
    }

    .vr-page .vr-lead {
        font-size: 13px;
        color: var(--vr-muted);
        line-height: 1.6;
        margin: 0 0 22px;
    }

    .vr-page .vr-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .vr-page .vr-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 1px solid var(--vr-border);
        background: #fff;
        color: var(--vr-navy);
        border-radius: 7px;
        padding: 11px 16px;
        font-size: 13px;
        font-family: inherit;
        font-weight: 650;
        cursor: pointer;
        text-decoration: none;
    }

    .vr-page .vr-btn-primary {
        background: var(--vr-navy);
        border-color: var(--vr-navy);
        color: #fff;
    }

    .vr-page .vr-btn svg {
        width: 17px;
        height: 17px;
        color: var(--vr-pink);
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER PERIODE REALISASI
    |--------------------------------------------------------------------------
    */

    .vr-page .vr-panel {
        background: #fff;
        border: 1px solid var(--vr-border);
        border-radius: 11px;
        overflow: hidden;
        margin-bottom: 22px;
    }

    .vr-page .vr-panel-head {
        background: var(--vr-navy);
        color: #fff;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 17px 21px;
    }

    .vr-page .vr-panel-head h2 {
        color: #fff;
        font-size: 16px;
        font-weight: 650;
        margin: 0;
    }

    .vr-page .vr-icon {
        background: rgba(255,255,255,.1);
        color: var(--vr-pink);
        border-radius: 8px;
        width: 37px;
        height: 37px;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .vr-page .vr-icon svg {
        width: 20px;
        height: 20px;
    }

    .vr-page .vr-body {
        padding: 21px;
    }

    .vr-page .vr-grid {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 16px;
    }

    .vr-page label {
        display: block;
        color: var(--vr-navy);
        font-size: 13px;
        font-weight: 600;
    }

    .vr-page input {
        width: 100%;
        min-width: 0;
        min-height: 42px;
        padding: 10px 12px;
        margin-top: 7px;
        border: 1px solid #d5dce5;
        border-radius: 7px;
        background: #fff;
        color: var(--vr-navy);
        font-size: 13px;
        font-family: inherit;
    }

    .vr-page input:focus {
        outline: none;
        border-color: var(--vr-pink);
        box-shadow: 0 0 0 3px rgba(213,166,165,.18);
    }

    .vr-page .vr-small {
        font-size: 12px;
        color: var(--vr-muted);
        line-height: 1.7;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN ANGGARAN
    |--------------------------------------------------------------------------
    */

    .vr-page .vr-stats {
        display: grid;
        grid-template-columns: repeat(4,minmax(0,1fr));
        gap: 15px;
        margin-bottom: 22px;
    }

    .vr-page .vr-stat {
        background: #fff;
        border: 1px solid var(--vr-border);
        border-radius: 10px;
        padding: 19px;
    }

    .vr-page .vr-stat-label {
        font-size: 12px;
        color: var(--vr-muted);
        margin-bottom: 9px;
    }

    .vr-page .vr-stat-value {
        color: var(--vr-navy);
        font-size: clamp(16px,1.5vw,23px);
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .vr-page .vr-stat-note {
        font-size: 11px;
        color: var(--vr-muted);
        margin-top: 7px;
    }

    .vr-page .vr-red {
        color: var(--vr-red) !important;
    }

    .vr-page .vr-green {
        color: var(--vr-green) !important;
    }

    .vr-page .vr-alert {
        border: 1px solid #fde68a;
        border-left: 4px solid #d97706;
        border-radius: 7px;
        background: #fffbeb;
        color: #92400e;
        font-size: 13px;
        line-height: 1.7;
        padding: 14px 16px;
        margin-bottom: 20px;
    }

    .vr-page .vr-alert-danger {
        border-color: #fecaca;
        border-left-color: #b91c1c;
        color: #991b1b;
        background: #fef2f2;
    }

    .vr-page .vr-alert-success {
        border-color: #bbf7d0;
        border-left-color: #15803d;
        background: #f0fdf4;
        color: #166534;
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN LAPORAN FORMAL
    |--------------------------------------------------------------------------
    */

    .vr-page .vr-document-area {
        background: #e9edf3;
        border: 1px solid var(--vr-border);
        border-radius: 12px;
        padding: 24px;
        overflow-x: auto;
    }

    .vr-page .vr-paper {
        background: #fff;
        color: #111;
        width: 100%;
        min-width: 920px;
        max-width: 1400px;
        margin: 0 auto;
        padding: 38px;
        font-family: "Times New Roman", Times, serif;
        font-size: 13px;
        line-height: 1.5;
        box-shadow: 0 3px 14px rgba(15,23,42,.07);
    }

    .vr-page .vr-paper * {
        font-family: "Times New Roman", Times, serif;
    }

    .vr-page .vr-letterhead {
        text-align: center;
        border-bottom: 4px double #111;
        padding-bottom: 15px;
        margin-bottom: 21px;
    }

    .vr-page .vr-company {
        color: #111;
        font-size: 32px;
        font-weight: bold;
        letter-spacing: 3px;
        line-height: 1.2;
        margin: 0;
    }

    .vr-page .vr-company-desc {
        font-size: 12px;
        font-weight: bold;
        letter-spacing: 1px;
        margin-top: 6px;
    }

    .vr-page .vr-document-title {
        color: #111;
        font-size: 19px;
        line-height: 1.4;
        text-align: center;
        font-weight: bold;
        margin: 0 0 5px;
    }

    .vr-page .vr-document-subtitle {
        text-align: center;
        font-size: 13px;
        margin-bottom: 23px;
    }

    .vr-page .vr-meta {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 8px 24px;
        margin: 20px 0;
    }

    .vr-page .vr-meta-row {
        display: grid;
        grid-template-columns: 135px 12px minmax(0,1fr);
        gap: 3px;
        align-items: start;
        overflow-wrap: anywhere;
    }

    .vr-page .vr-section-title {
        color: #111;
        font-size: 15px;
        font-weight: bold;
        margin: 26px 0 11px;
    }

    .vr-page .vr-document-note {
        color: #333;
        font-size: 12px;
        line-height: 1.7;
        margin: 9px 0 15px;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL LAPORAN
    |--------------------------------------------------------------------------
    */

    .vr-page .vr-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        color: #111;
        font-size: 11px;
        margin: 0 0 14px;
    }

    .vr-page .vr-table th,
    .vr-page .vr-table td {
        border: 1px solid #555;
        padding: 8px 6px;
        vertical-align: top;
        overflow-wrap: anywhere;
    }

    .vr-page .vr-table th {
        background: #e8ebef;
        color: #111;
        text-align: center;
        font-weight: bold;
        vertical-align: middle;
    }

    .vr-page .vr-table .vr-right {
        text-align: right;
    }

    .vr-page .vr-table .vr-center {
        text-align: center;
    }

    .vr-page .vr-total-row td {
        background: #e5e9ef;
        font-weight: bold;
        color: #111;
    }

    .vr-page .vr-empty {
        text-align: center;
        color: #666;
        font-style: italic;
        padding: 18px !important;
    }

    .vr-page .vr-item-name {
        font-weight: bold;
    }

    .vr-page .vr-item-desc {
        font-size: 10px;
        color: #444;
        margin-top: 3px;
    }

    .vr-page .vr-link {
        color: #2855a2;
        text-decoration: none;
        font-size: 11px;
        font-weight: bold;
    }

    .vr-page .vr-reason {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | EVALUASI AKHIR
    |--------------------------------------------------------------------------
    */

    .vr-page .vr-summary-table {
        width: 55%;
        margin: 20px 0 20px auto;
        border-collapse: collapse;
        font-size: 13px;
    }

    .vr-page .vr-summary-table td {
        padding: 6px 0;
        vertical-align: top;
    }

    .vr-page .vr-summary-table td:last-child {
        text-align: right;
        padding-left: 12px;
    }

    .vr-page .vr-final td {
        font-weight: bold;
        font-size: 15px;
        border-top: 2px solid #111;
        padding-top: 10px;
    }

    .vr-page .vr-conclusion {
        border: 1px solid #555;
        padding: 15px;
        margin-top: 16px;
        font-size: 13px;
        line-height: 1.8;
    }

    .vr-page .vr-signatures {
        display: flex;
        justify-content: space-between;
        gap: 40px;
        margin-top: 35px;
    }

    .vr-page .vr-signature {
        width: 240px;
        text-align: center;
    }

    .vr-page .vr-signature-space {
        height: 65px;
    }

    .vr-page .vr-signature-name {
        border-bottom: 1px solid #111;
        padding: 4px 0;
        font-weight: bold;
    }

    .vr-page .vr-footer {
        border-top: 1px solid #777;
        margin-top: 28px;
        padding-top: 12px;
        font-size: 10px;
        line-height: 1.7;
        color: #555;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media(max-width: 1100px) {

        .vr-page .vr-stats {
            grid-template-columns:
                repeat(2,minmax(0,1fr));
        }
    }

    @media(max-width: 700px) {

        .vr-page .vr-grid {
            grid-template-columns: 1fr;
        }

        .vr-page .vr-heading {
            font-size: 23px;
        }

        .vr-page .vr-document-area {
            padding: 12px;
        }

        .vr-page .vr-stat {
            padding: 13px;
        }

        .vr-page .vr-stats {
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

        body:has(#variance-paper)
            *:has(#variance-paper) {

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

        body:has(#variance-paper)
            *:not(#variance-paper):not(:has(#variance-paper)):not(#variance-paper *) {

                display: none !important;
            }

        #variance-paper,
        #variance-paper * {
            visibility: visible !important;
        }

        #variance-paper {
            display: block !important;
            position: static !important;
            width: 100% !important;
            min-width: 0 !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            background: #fff !important;
            font-size: 10pt;
        }

        .vr-page .vr-no-print {
            display: none !important;
        }

        .vr-page .vr-table {
            font-size: 8.5pt;
        }

        .vr-page .vr-table th,
        .vr-page .vr-table td {
            padding: 5px;
        }

        .vr-page .vr-table thead {
            display: table-header-group;
        }

        .vr-page .vr-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .vr-page .vr-section-title {
            break-after: avoid;
        }

        .vr-page .vr-meta,
        .vr-page .vr-letterhead,
        .vr-page .vr-conclusion,
        .vr-page .vr-signatures,
        .vr-page .vr-summary-table {
            break-inside: avoid;
        }

        .vr-page .vr-red,
        .vr-page .vr-green {
            color: #000 !important;
        }

        .vr-page .vr-table th,
        .vr-page .vr-total-row td {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    }

</style>

<div class="vr-page">

    {{-- NAVIGASI HALAMAN --}}

    <div class="vr-toolbar vr-no-print">

        <a
            class="vr-back"
            href="{{ route(
                'provesta.reports.exceptions',
                $filters
            ) }}"
        >
            ← Kembali ke Laporan Penyimpangan
        </a>

        <div class="vr-actions">

            <a
                class="vr-btn"
                href="{{ route(
                    'provesta.rab.show',
                    $budget
                ) }}"
            >
                Lihat RAB
            </a>

            <a
                class="vr-btn"
                href="{{ route(
                    'provesta.rab.realizations',
                    ['budget_id' => $budget->id]
                ) }}"
            >
                Lihat Realisasi
            </a>

            <button
                type="button"
                class="vr-btn vr-btn-primary"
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

    {{-- JUDUL HALAMAN --}}

    <div class="vr-no-print">

        <h1 class="vr-heading">

            Detail Penyimpangan Anggaran

        </h1>

        <p class="vr-lead">

            {{ $projectName }}

            ·

            {{ $budget->budget_number }}

        </p>

    </div>

    {{-- INFORMASI VERSI RAB --}}

    @if($isDifferentBudgetVersion)

        <div class="vr-alert vr-no-print">

            Laporan yang diminta berasal dari RAB

            <strong>
                {{ $requestedBudget->budget_number }}
            </strong>.

            Perbandingan menggunakan RAB Approved
            terbaru proyek, yaitu

            <strong>
                {{ $budget->budget_number }}
            </strong>.

        </div>

    @endif

    {{-- FILTER PERIODE --}}

    <section class="vr-panel vr-no-print">

        <div class="vr-panel-head">

            <div class="vr-icon">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8">

                    <path d="M4 5h16l-6 7v6l-4 2v-8z"/>

                </svg>

            </div>

            <h2>Filter Periode Realisasi</h2>

        </div>

        <div class="vr-body">

            <form
                method="GET"
                action="{{ route(
                    'provesta.rab.variance',
                    $budget
                ) }}"
            >

                <div class="vr-grid">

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

                </div>

                <div class="vr-actions"
                     style="margin-top:17px">

                    <a
                        class="vr-btn"
                        href="{{ route(
                            'provesta.rab.variance',
                            $budget
                        ) }}"
                    >
                        Reset
                    </a>

                    <button
                        type="submit"
                        class="vr-btn vr-btn-primary"
                    >
                        Terapkan Filter
                    </button>

                </div>

            </form>

            <div class="vr-small"
                 style="margin-top:12px">

                Filter tanggal hanya berlaku pada
                transaksi realisasi.

                Nilai RAB tetap merupakan anggaran
                keseluruhan proyek pembangunan.

            </div>

        </div>

    </section>

    @if($errors->any())

        <div class="vr-alert vr-alert-danger vr-no-print">

            @foreach($errors->all() as $error)

                <div>{{ $error }}</div>

            @endforeach

        </div>

    @endif

    {{-- RINGKASAN ANGGARAN --}}

    <div class="vr-stats vr-no-print">

        <div class="vr-stat">

            <div class="vr-stat-label">

                Total Anggaran RAB

            </div>

            <div class="vr-stat-value">

                {{ $money($budgetCents) }}

            </div>

            <div class="vr-stat-note">

                RAB Approved dan terkunci

            </div>

        </div>

        <div class="vr-stat">

            <div class="vr-stat-label">

                Total Realisasi

            </div>

            <div class="vr-stat-value">

                {{ $money($actualCents) }}

            </div>

            <div class="vr-stat-note">

                {{ $transactionCount }} transaksi

            </div>

        </div>

        <div class="vr-stat">

            <div class="vr-stat-label">

                {{ $isOverBudget
                    ? 'Kelebihan Biaya'
                    : 'Sisa Anggaran' }}

            </div>

            <div class="vr-stat-value
                {{ $isOverBudget
                    ? 'vr-red'
                    : 'vr-green' }}">

                {{ $money($varianceCents) }}

            </div>

        </div>

        <div class="vr-stat">

            <div class="vr-stat-label">

                Pemakaian Anggaran

            </div>

            <div class="vr-stat-value
                {{ $isOverBudget
                    ? 'vr-red'
                    : '' }}">

                {{ $usagePercentage === null
                    ? 'Tanpa anggaran'
                    : $number($usagePercentage).'%' }}

            </div>

        </div>

        <div class="vr-stat">

            <div class="vr-stat-label">

                Kategori Overbudget

            </div>

            <div class="vr-stat-value">

                {{ $overCategoryCount }}

            </div>

        </div>

        <div class="vr-stat">

            <div class="vr-stat-label">

                Komponen Overbudget

            </div>

            <div class="vr-stat-value">

                {{ $overComponentCount }}

            </div>

        </div>

        <div class="vr-stat">

            <div class="vr-stat-label">

                Biaya di Luar RAB

            </div>

            <div class="vr-stat-value">

                {{ $money($unbudgetedCents) }}

            </div>

            <div class="vr-stat-note">

                {{ $unbudgetedCount }} rincian

            </div>

        </div>

        <div class="vr-stat">

            <div class="vr-stat-label">

                Unit Pembangunan

            </div>

            <div class="vr-stat-value">

                {{ $projectUnitCount }} Unit

            </div>

        </div>

    </div>

    {{-- KONDISI ANGGARAN --}}

    @if($isOverBudget)

        <div class="vr-alert vr-alert-danger vr-no-print">

            <strong>
                Proyek melebihi anggaran.
            </strong>

            Total realisasi tercatat melebihi
            RAB sebesar

            {{ $money($overBudgetCents) }}.

            RAB tetap terkunci dan pencatatan biaya
            aktual bukan merupakan persetujuan
            tambahan anggaran.

        </div>

    @else

        <div class="vr-alert vr-alert-success vr-no-print">

            Total realisasi pada periode yang dipilih
            masih berada dalam batas anggaran RAB.

            Sisa anggaran belum dapat dianggap
            sebagai penghematan akhir proyek.

        </div>

    @endif

    {{-- PEMERIKSAAN KONSISTENSI DATA --}}

    @if(!$isBalanced)

        <div class="vr-alert vr-alert-danger vr-no-print">

            <strong>
                Peringatan ketidaksesuaian data.
            </strong>

            <div>

                Selisih header dan rincian RAB:

                {{ $signedMoney($budgetDifferenceCents) }}

            </div>

            <div>

                Selisih header dan rincian realisasi:

                {{ $signedMoney($dataDifferenceCents) }}

            </div>

            <div>

                Jumlah transaksi tidak sesuai:

                {{ $transactionMismatchCount }}

            </div>

            Mohon periksa data sebelum menggunakan laporan.

        </div>

    @endif

    {{-- DOKUMEN FORMAL --}}

    <div class="vr-document-area">

        <article class="vr-paper"
                 id="variance-paper">

            {{-- KOP PERUSAHAAN --}}

            <div class="vr-letterhead">

                <h2 class="vr-company">

                    PROVESTA

                </h2>

                <div class="vr-company-desc">

                    PROPERTY DEVELOPMENT &amp; INVESTMENT

                </div>

            </div>

            <h2 class="vr-document-title">

                LAPORAN DETAIL PENYIMPANGAN
                ANGGARAN PEMBANGUNAN

            </h2>

            <div class="vr-document-subtitle">

                {{ $budget->budget_number }}

            </div>

            {{-- IDENTITAS PROYEK --}}

            <div class="vr-meta">

                <div class="vr-meta-row">

                    <strong>Nama Proyek</strong>

                    <span>:</span>

                    <span>{{ $projectName }}</span>

                </div>

                <div class="vr-meta-row">

                    <strong>Nomor RAB</strong>

                    <span>:</span>

                    <span>{{ $budget->budget_number }}</span>

                </div>

                <div class="vr-meta-row">

                    <strong>Unit Pembangunan</strong>

                    <span>:</span>

                    <span>{{ $projectUnitCodes }}</span>

                </div>

                <div class="vr-meta-row">

                    <strong>Jumlah Unit</strong>

                    <span>:</span>

                    <span>{{ $projectUnitCount }} unit</span>

                </div>

                <div class="vr-meta-row">

                    <strong>Periode Proyek</strong>

                    <span>:</span>

                    <span>

                        @if(
                            $project?->start_date
                            && $project?->end_date
                        )

                            {{ $project->start_date
                                ->format('d/m/Y') }}

                            s.d.

                            {{ $project->end_date
                                ->format('d/m/Y') }}

                        @else

                            Belum ditentukan

                        @endif

                    </span>

                </div>

                <div class="vr-meta-row">

                    <strong>Periode Realisasi</strong>

                    <span>:</span>

                    <span>{{ $periodLabel }}</span>

                </div>

                <div class="vr-meta-row">

                    <strong>Status RAB</strong>

                    <span>:</span>

                    <span>Approved — Terkunci</span>

                </div>

                <div class="vr-meta-row">

                    <strong>Tanggal Laporan</strong>

                    <span>:</span>

                    <span>

                        {{ now()
                            ->locale('id')
                            ->translatedFormat('d F Y') }}

                    </span>

                </div>

            </div>

            @if($isDifferentBudgetVersion)

                <div class="vr-document-note">

                    Referensi yang diminta:

                    {{ $requestedBudget->budget_number }}.

                    Acuan laporan:

                    {{ $budget->budget_number }}

                    (RAB Approved terbaru proyek).

                </div>

            @endif

            {{-- A. RINGKASAN ANGGARAN --}}

            <h3 class="vr-section-title">

                A. Ringkasan Anggaran Pembangunan

            </h3>

            <table class="vr-table">

                <thead>

                    <tr>

                        <th>Total Anggaran</th>

                        <th>Total Realisasi</th>

                        <th>Selisih Anggaran</th>

                        <th>Pemakaian</th>

                        <th>Kondisi</th>

                    </tr>

                </thead>

                <tbody>

                    <tr>

                        <td class="vr-right">

                            {{ $money($budgetCents) }}

                        </td>

                        <td class="vr-right">

                            {{ $money($actualCents) }}

                        </td>

                        <td class="vr-right
                            {{ $isOverBudget
                                ? 'vr-red'
                                : 'vr-green' }}">

                            {{ $signedMoney($varianceCents) }}

                        </td>

                        <td class="vr-center">

                            {{ $usagePercentage === null
                                ? '-'
                                : $number(
                                    $usagePercentage
                                ).'%' }}

                        </td>

                        <td class="vr-center
                            {{ $isOverBudget
                                ? 'vr-red'
                                : 'vr-green' }}">

                            {{ $isOverBudget
                                ? 'Overbudget'
                                : 'Dalam anggaran' }}

                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- B. PENYIMPANGAN PER KATEGORI --}}

            <h3 class="vr-section-title">

                B. Penyimpangan Berdasarkan Kategori Biaya

            </h3>

            <table class="vr-table">

                <colgroup>

                    <col style="width:23%">

                    <col style="width:16%">

                    <col style="width:16%">

                    <col style="width:16%">

                    <col style="width:16%">

                    <col style="width:13%">

                </colgroup>

                <thead>

                    <tr>

                        <th>Kategori Biaya</th>

                        <th>Anggaran (Rp)</th>

                        <th>Realisasi (Rp)</th>

                        <th>Selisih (Rp)</th>

                        <th>Di Luar RAB (Rp)</th>

                        <th>Kondisi</th>

                    </tr>

                </thead>

                <tbody>

                    @foreach($categoryRows as $row)

                        <tr>

                            <td>{{ $row['label'] }}</td>

                            <td class="vr-right">

                                {{ $money(
                                    $row['budget_cents']
                                ) }}

                            </td>

                            <td class="vr-right">

                                {{ $money(
                                    $row['actual_cents']
                                ) }}

                            </td>

                            <td class="vr-right
                                {{ $row['over']
                                    ? 'vr-red'
                                    : 'vr-green' }}">

                                {{ $signedMoney(
                                    $row['variance_cents']
                                ) }}

                            </td>

                            <td class="vr-right">

                                {{ $money(
                                    $row['unbudgeted_cents']
                                ) }}

                            </td>

                            <td class="vr-center
                                {{ $row['over']
                                    ? 'vr-red'
                                    : 'vr-green' }}">

                                @if(
                                    $row['budget_cents'] === 0
                                    && $row['actual_cents'] === 0
                                )

                                    Nihil

                                @elseif($row['over'])

                                    Overbudget

                                @else

                                    Dalam anggaran

                                @endif

                            </td>

                        </tr>

                    @endforeach

                    <tr class="vr-total-row">

                        <td>TOTAL KATEGORI</td>

                        <td class="vr-right">

                            {{ $money(
                                collect($categoryRows)
                                    ->sum('budget_cents')
                            ) }}

                        </td>

                        <td class="vr-right">

                            {{ $money($totalDetailCents) }}

                        </td>

                        <td class="vr-right">

                            {{ $signedMoney(
                                collect($categoryRows)
                                    ->sum('variance_cents')
                            ) }}

                        </td>

                        <td class="vr-right">

                            {{ $money($unbudgetedCents) }}

                        </td>

                        <td></td>

                    </tr>

                </tbody>

            </table>

            <div class="vr-document-note">

                Biaya di luar RAB sudah termasuk
                dalam total realisasi kategori.

                Selisih dihitung dari anggaran dikurangi
                realisasi. Selisih negatif menunjukkan
                adanya kelebihan biaya.

            </div>

            {{-- C. VOLUME DAN HARGA --}}

            <h3 class="vr-section-title">

                C. Analisis Volume dan Harga Komponen RAB

            </h3>

            <table class="vr-table">

                <colgroup>

                    <col style="width:19%">

                    <col style="width:8%">

                    <col style="width:8%">

                    <col style="width:8%">

                    <col style="width:10%">

                    <col style="width:11%">

                    <col style="width:10%">

                    <col style="width:13%">

                    <col style="width:13%">

                </colgroup>

                <thead>

                    <tr>

                        <th rowspan="2">Komponen Biaya</th>

                        <th colspan="3">Volume</th>

                        <th colspan="3">Harga Satuan (Rp)</th>

                        <th colspan="2">Nominal (Rp)</th>

                    </tr>

                    <tr>

                        <th>RAB</th>

                        <th>Aktual</th>

                        <th>Selisih</th>

                        <th>RAB</th>

                        <th>Rata-rata Aktual</th>

                        <th>Selisih</th>

                        <th>RAB</th>

                        <th>Aktual</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($componentRows as $row)

                        <tr>

                            <td>

                                <div class="vr-item-name">

                                    {{ $row['item_name'] }}

                                </div>

                                <div class="vr-item-desc">

                                    {{ $row['work_component'] }}

                                </div>

                                <div class="vr-item-desc">

                                    {{ $row['cost_type'] }}

                                </div>

                                <div class="vr-item-desc">

                                    {{ $row['allocation'] }}

                                </div>

                                <div class="vr-item-desc">

                                    Satuan:
                                    {{ $row['unit_name'] }}

                                </div>

                            </td>

                            <td class="vr-right">

                                {{ $number(
                                    $row['planned_quantity'],
                                    3
                                ) }}

                            </td>

                            <td class="vr-right">

                                {{ $number(
                                    $row['actual_quantity'],
                                    3
                                ) }}

                            </td>

                            <td class="vr-right
                                {{ $row['quantity_over']
                                    ? 'vr-red'
                                    : '' }}">

                                {{ $number(
                                    $row['quantity_variance'],
                                    3
                                ) }}

                            </td>

                            <td class="vr-right">

                                {{ $number(
                                    $row['planned_unit_price']
                                ) }}

                            </td>

                            <td class="vr-right">

                                {{ $row['average_actual_price']
                                    === null
                                        ? '-'
                                        : $number(
                                            $row[
                                                'average_actual_price'
                                            ]
                                        ) }}

                            </td>

                            <td class="vr-right
                                {{ $row['price_over']
                                    ? 'vr-red'
                                    : '' }}">

                                {{ $row['price_variance']
                                    === null
                                        ? '-'
                                        : $number(
                                            $row['price_variance']
                                        ) }}

                            </td>

                            <td class="vr-right">

                                {{ $money(
                                    $row['budget_cents']
                                ) }}

                            </td>

                            <td class="vr-right
                                {{ $row['over']
                                    ? 'vr-red'
                                    : '' }}">

                                {{ $money(
                                    $row['actual_cents']
                                ) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="9"
                                class="vr-empty">

                                Tidak terdapat komponen RAB.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

            <div class="vr-document-note">

                Selisih volume = volume RAB dikurangi
                volume aktual.

                Selisih harga = harga satuan RAB dikurangi
                rata-rata harga aktual.

                Harga aktual dihitung berdasarkan
                total biaya dibagi total volume aktual.

                Selisih negatif menunjukkan volume
                atau harga aktual melebihi rencana.

            </div>

            {{-- D. PENYIMPANGAN NOMINAL --}}

            <h3 class="vr-section-title">

                D. Penyimpangan Nominal Komponen RAB

            </h3>

            <table class="vr-table">

                <colgroup>

                    <col style="width:29%">

                    <col style="width:16%">

                    <col style="width:16%">

                    <col style="width:16%">

                    <col style="width:12%">

                    <col style="width:11%">

                </colgroup>

                <thead>

                    <tr>

                        <th>Komponen Biaya</th>

                        <th>Anggaran (Rp)</th>

                        <th>Realisasi (Rp)</th>

                        <th>Selisih (Rp)</th>

                        <th>Pemakaian</th>

                        <th>Kondisi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($componentRows as $row)

                        <tr>

                            <td>

                                <strong>
                                    {{ $row['item_name'] }}
                                </strong>

                                <div class="vr-item-desc">

                                    {{ $row['work_component'] }}

                                </div>

                                <div class="vr-item-desc">

                                    {{ $row['allocation'] }}

                                </div>

                            </td>

                            <td class="vr-right">

                                {{ $money(
                                    $row['budget_cents']
                                ) }}

                            </td>

                            <td class="vr-right">

                                {{ $money(
                                    $row['actual_cents']
                                ) }}

                            </td>

                            <td class="vr-right
                                {{ $row['over']
                                    ? 'vr-red'
                                    : 'vr-green' }}">

                                {{ $signedMoney(
                                    $row['variance_cents']
                                ) }}

                            </td>

                            <td class="vr-center">

                                {{ $row['usage_percentage']
                                    === null
                                        ? '-'
                                        : $number(
                                            $row[
                                                'usage_percentage'
                                            ]
                                        ).'%' }}

                            </td>

                            <td class="vr-center
                                {{ $row['over']
                                    ? 'vr-red'
                                    : 'vr-green' }}">

                                {{ $row['over']
                                    ? 'Overbudget'
                                    : 'Dalam anggaran' }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="vr-empty">

                                Belum terdapat komponen
                                untuk dibandingkan.

                            </td>

                        </tr>

                    @endforelse

                    <tr class="vr-total-row">

                        <td>TOTAL KOMPONEN RAB</td>

                        <td class="vr-right">

                            {{ $money(
                                collect($componentRows)
                                    ->sum('budget_cents')
                            ) }}

                        </td>

                        <td class="vr-right">

                            {{ $money(
                                collect($componentRows)
                                    ->sum('actual_cents')
                            ) }}

                        </td>

                        <td class="vr-right">

                            {{ $signedMoney(
                                collect($componentRows)
                                    ->sum('variance_cents')
                            ) }}

                        </td>

                        <td colspan="2"></td>

                    </tr>

                </tbody>

            </table>

            <div class="vr-document-note">

                Tabel ini hanya membandingkan biaya
                yang terhubung langsung dengan
                komponen RAB acuan.

                Biaya di luar RAB dan realisasi historis
                dari versi berbeda ditampilkan terpisah.

            </div>

            {{-- E. BIAYA DI LUAR RAB --}}

            <h3 class="vr-section-title">

                E. Rincian Biaya di Luar RAB

            </h3>

            <table class="vr-table">

                <colgroup>

                    <col style="width:4%">

                    <col style="width:19%">

                    <col style="width:23%">

                    <col style="width:13%">

                    <col style="width:26%">

                    <col style="width:15%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Transaksi</th>

                        <th>Komponen Biaya</th>

                        <th>Pembebanan</th>

                        <th>Alasan Biaya Tambahan</th>

                        <th>Nominal (Rp)</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($unbudgetedRows as $row)

                        <tr>

                            <td class="vr-center">

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                {{ $row['realization_number'] }}

                                <div class="vr-item-desc">

                                    {{ $row['realization_date']
                                        ?->format('d/m/Y') }}

                                </div>

                                <div class="vr-item-desc">

                                    {{ $row['reference_number']
                                        ?: '-' }}

                                </div>

                            </td>

                            <td>

                                <strong>

                                    {{ $row['item_name'] }}

                                </strong>

                                <div class="vr-item-desc">

                                    {{ $row['cost_type'] }}

                                </div>

                                <div class="vr-item-desc">

                                    {{ $row['work_component'] }}

                                </div>

                                <div class="vr-item-desc">

                                    {{ $number(
                                        $row['quantity'],
                                        3
                                    ) }}

                                    {{ $row['unit_name'] }}

                                    ×

                                    {{ \App\Support\DisplayMoney::idr(
                                        $row['unit_price']
                                    ) }}

                                </div>

                            </td>

                            <td>

                                {{ $row['allocation'] }}

                            </td>

                            <td class="vr-reason">{{ $row['reason'] ?: '-' }}</td>

                            <td class="vr-right">

                                {{ $money(
                                    $row['actual_cents']
                                ) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="vr-empty">

                                Tidak terdapat biaya tambahan
                                di luar RAB pada periode ini.

                            </td>

                        </tr>

                    @endforelse

                    <tr class="vr-total-row">

                        <td colspan="5">

                            TOTAL BIAYA DI LUAR RAB

                        </td>

                        <td class="vr-right">

                            {{ $money($unbudgetedCents) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- REALISASI HISTORIS --}}

            @if(count($priorRevisionRows) > 0)

                <h3 class="vr-section-title">

                    F. Realisasi RAB Versi Sebelumnya

                </h3>

                <table class="vr-table">

                    <thead>

                        <tr>

                            <th>Nomor Realisasi</th>

                            <th>Kategori</th>

                            <th>Komponen</th>

                            <th>Pembebanan</th>

                            <th>Nominal (Rp)</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach($priorRevisionRows as $row)

                            <tr>

                                <td>

                                    {{ $row['realization_number'] }}

                                </td>

                                <td>

                                    {{ $row['cost_type'] }}

                                </td>

                                <td>

                                    {{ $row['item_name'] }}

                                </td>

                                <td>

                                    {{ $row['allocation'] }}

                                </td>

                                <td class="vr-right">

                                    {{ $money(
                                        $row['actual_cents']
                                    ) }}

                                </td>

                            </tr>

                        @endforeach

                        <tr class="vr-total-row">

                            <td colspan="4">

                                TOTAL REALISASI HISTORIS

                            </td>

                            <td class="vr-right">

                                {{ $money($priorRevisionCents) }}

                            </td>

                        </tr>

                    </tbody>

                </table>

                <div class="vr-document-note">

                    Realisasi historis sudah diperhitungkan
                    dalam total biaya proyek dan kategori.

                    Data tersebut tidak dipaksakan masuk
                    ke komponen RAB terbaru karena
                    referensi detailnya berbeda.

                </div>

            @endif

            {{-- RIWAYAT REALISASI --}}

            <h3 class="vr-section-title">

                {{ count($priorRevisionRows) > 0
                    ? 'G.'
                    : 'F.' }}

                Riwayat Realisasi Biaya Proyek

            </h3>

            <table class="vr-table">

                <colgroup>

                    <col style="width:4%">

                    <col style="width:19%">

                    <col style="width:11%">

                    <col style="width:18%">

                    <col style="width:14%">

                    <col style="width:16%">

                    <col style="width:18%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Nomor Realisasi</th>

                        <th>Tanggal</th>

                        <th>Referensi</th>

                        <th>Jumlah Rincian</th>

                        <th>Di Luar RAB (Rp)</th>

                        <th>Total (Rp)</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($historyRows as $row)

                        <tr>

                            <td class="vr-center">

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                <strong>

                                    {{ $row['realization_number'] }}

                                </strong>

                                <div class="vr-no-print">

                                    <a
                                        class="vr-link"
                                        href="{{ route(
                                            'provesta.rev7.realizations.show',
                                            $row['id']
                                        ) }}"
                                    >

                                        Lihat Detail →

                                    </a>

                                </div>

                                @if(!$row['is_balanced'])

                                    <div class="vr-red">

                                        Periksa total transaksi

                                    </div>

                                @endif

                            </td>

                            <td class="vr-center">

                                {{ $row['realization_date']
                                    ?->format('d/m/Y') }}

                            </td>

                            <td>

                                {{ $row['reference_number']
                                    ?: '-' }}

                            </td>

                            <td class="vr-center">

                                {{ $row['detail_count'] }}

                            </td>

                            <td class="vr-right">

                                {{ $money(
                                    $row['unbudgeted_cents']
                                ) }}

                            </td>

                            <td class="vr-right">

                                {{ $money(
                                    $row['actual_cents']
                                ) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7"
                                class="vr-empty">

                                Belum terdapat transaksi
                                realisasi pada periode ini.

                            </td>

                        </tr>

                    @endforelse

                    <tr class="vr-total-row">

                        <td colspan="5">

                            TOTAL REALISASI PROYEK

                        </td>

                        <td class="vr-right">

                            {{ $money($unbudgetedCents) }}

                        </td>

                        <td class="vr-right">

                            {{ $money($actualCents) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- RINGKASAN DAN EVALUASI --}}

            <h3 class="vr-section-title">

                {{ count($priorRevisionRows) > 0
                    ? 'H.'
                    : 'G.' }}

                Ringkasan dan Evaluasi Anggaran

            </h3>

            <table class="vr-summary-table">

                <tbody>

                    <tr>

                        <td>Total Anggaran RAB</td>

                        <td>

                            {{ $money($budgetCents) }}

                        </td>

                    </tr>

                    <tr>

                        <td>

                            Realisasi Komponen RAB Acuan

                        </td>

                        <td>

                            {{ $money(
                                collect($componentRows)
                                    ->sum('actual_cents')
                            ) }}

                        </td>

                    </tr>

                    <tr>

                        <td>Realisasi di Luar RAB</td>

                        <td>

                            {{ $money($unbudgetedCents) }}

                        </td>

                    </tr>

                    @if(count($priorRevisionRows) > 0)

                        <tr>

                            <td>

                                Realisasi Historis

                            </td>

                            <td>

                                {{ $money($priorRevisionCents) }}

                            </td>

                        </tr>

                    @endif

                    <tr>

                        <td>Total Realisasi Proyek</td>

                        <td>

                            {{ $money($actualCents) }}

                        </td>

                    </tr>

                    <tr class="vr-final">

                        <td>Selisih Anggaran</td>

                        <td class="
                            {{ $isOverBudget
                                ? 'vr-red'
                                : 'vr-green' }}
                        ">

                            {{ $signedMoney($varianceCents) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            <div class="vr-conclusion">

                <strong>

                    Kesimpulan Evaluasi

                </strong>

                <div>

                    Proyek {{ $projectName }}
                    memiliki anggaran sebesar

                    {{ $money($budgetCents) }}

                    dengan total realisasi tercatat

                    {{ $money($actualCents) }}

                    pada periode laporan.

                </div>

                @if($usagePercentage !== null)

                    <div>

                        Tingkat pemakaian anggaran mencapai

                        {{ $number($usagePercentage) }}%.

                    </div>

                @endif

                <div style="margin-top:9px">

                    @if($isOverBudget)

                        <strong class="vr-red">

                            Realisasi melebihi anggaran
                            sebesar

                            {{ $money($overBudgetCents) }}.

                        </strong>

                        Kelebihan biaya perlu dievaluasi
                        oleh Accounting dan Owner.

                    @elseif($varianceCents > 0)

                        Terdapat selisih anggaran positif
                        sebesar

                        <strong>

                            {{ $money($varianceCents) }}.

                        </strong>

                        Selisih tersebut belum dapat
                        dianggap sebagai penghematan
                        akhir pembangunan.

                    @else

                        Total realisasi tercatat sama
                        dengan total anggaran RAB.

                    @endif

                </div>

                <div style="margin-top:9px">

                    Terdapat

                    {{ $overCategoryCount }}

                    kategori biaya dan

                    {{ $overComponentCount }}

                    komponen RAB yang melebihi
                    anggaran masing-masing.

                </div>

                @if($unbudgetedCount > 0)

                    <div style="margin-top:9px">

                        Terdapat {{ $unbudgetedCount }}
                        rincian biaya di luar RAB dengan
                        total sebesar

                        <strong>

                            {{ $money($unbudgetedCents) }}.

                        </strong>

                        Biaya tersebut telah termasuk
                        dalam total realisasi proyek.

                    </div>

                @endif

                @if(!$isBalanced)

                    <div class="vr-red"
                         style="margin-top:9px">

                        PERHATIAN:

                        Ditemukan ketidaksesuaian data.

                        Selisih RAB:

                        {{ $signedMoney(
                            $budgetDifferenceCents
                        ) }}.

                        Selisih realisasi:

                        {{ $signedMoney(
                            $dataDifferenceCents
                        ) }}.

                        Transaksi tidak sesuai:

                        {{ $transactionMismatchCount }}.

                        Laporan memerlukan pemeriksaan.

                    </div>

                @endif

            </div>

            {{-- KOLOM PEMERIKSAAN DOKUMEN --}}

            <div class="vr-signatures">

                <div class="vr-signature">

                    <div>Disusun oleh,</div>

                    <div>Departemen Accounting</div>

                    <div class="vr-signature-space"></div>

                    <div class="vr-signature-name">

                        (________________________)

                    </div>

                </div>

                <div class="vr-signature">

                    <div>Diperiksa oleh,</div>

                    <div>Owner</div>

                    <div class="vr-signature-space"></div>

                    <div class="vr-signature-name">

                        (________________________)

                    </div>

                </div>

            </div>

            {{-- FOOTER LAPORAN --}}

            <div class="vr-footer">

                Laporan ini merupakan hasil evaluasi
                anggaran terhadap biaya aktual
                pembangunan pada sistem PROVESTA.

                Seluruh biaya di luar RAB telah
                diperhitungkan dalam total realisasi.

                RAB Approved tetap terkunci.

                Selisih positif belum memperhitungkan
                seluruh komitmen biaya yang belum
                direalisasikan.

                Kolom tanda tangan disediakan untuk
                pemeriksaan manual dan tidak menunjukkan
                persetujuan yang telah diberikan.

                Dokumen ini bukan persetujuan tambahan
                anggaran, bukti pembayaran, maupun
                bukti posting jurnal akuntansi.

            </div>

        </article>

    </div>

</div>

@endsection