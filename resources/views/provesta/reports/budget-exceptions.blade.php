@extends('provesta.layout')

@section('title', 'Laporan Penyimpangan Anggaran')

@section('content')

@php
    $money = fn ($cents) =>
        \App\Support\DisplayMoney::idr(
            \App\Support\DecimalAmount::format(
                abs((int) $cents)
            )
        );

    $signedMoney = fn ($cents) =>
        ($cents < 0 ? '-' : '')
        . $money($cents);

    $number = function ($value, $scale = 2) {
        return rtrim(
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
    };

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

    $unitFilterLabel = isset($filters['unit_id'])
        ? (
            $units->firstWhere(
                'id',
                (int) $filters['unit_id']
            )?->code ?? '-'
        )
        : 'Semua unit pembangunan';

    $dataMismatchCount = collect($projectRows)
        ->filter(fn ($row) => !$row['is_balanced'])
        ->count();
@endphp

<style>

    .ex-page {
        --ex-navy: #162032;
        --ex-pink: #D5A6A5;
        --ex-muted: #64748b;
        --ex-border: #dbe2ea;
        --ex-green: #15803d;
        --ex-red: #b91c1c;
    }

    .ex-page * {
        box-sizing: border-box;
    }

    .ex-page .ex-heading {
        color: var(--ex-navy);
        font-size: 27px;
        font-weight: 750;
        margin: 0 0 7px;
    }

    .ex-page .ex-lead {
        color: var(--ex-muted);
        font-size: 13px;
        line-height: 1.7;
        margin: 0 0 22px;
    }

    .ex-page .ex-panel {
        background: #fff;
        border: 1px solid var(--ex-border);
        border-radius: 11px;
        margin: 20px 0;
        overflow: hidden;
    }

    .ex-page .ex-panel-head {
        display: flex;
        align-items: center;
        gap: 12px;
        background: var(--ex-navy);
        color: #fff;
        padding: 17px 20px;
    }

    .ex-page .ex-panel-head h2 {
        color: #fff;
        font-size: 16px;
        font-weight: 650;
        margin: 0;
    }

    .ex-page .ex-icon {
        width: 37px;
        height: 37px;
        border-radius: 8px;
        display: grid;
        place-items: center;
        background: rgba(255,255,255,.10);
        color: var(--ex-pink);
        flex-shrink: 0;
    }

    .ex-page .ex-icon svg {
        width: 20px;
        height: 20px;
    }

    .ex-page .ex-body {
        padding: 21px;
    }

    .ex-page .ex-filter-grid {
        display: grid;
        grid-template-columns:
            repeat(3,minmax(0,1fr));
        gap: 16px;
    }

    .ex-page label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: var(--ex-navy);
    }

    .ex-page input,
    .ex-page select {
        display: block;
        width: 100%;
        min-width: 0;
        min-height: 42px;
        margin-top: 7px;
        padding: 10px 12px;
        border: 1px solid #d5dce5;
        border-radius: 7px;
        color: var(--ex-navy);
        background: #fff;
        font-family: inherit;
        font-size: 13px;
    }

    .ex-page input:focus,
    .ex-page select:focus {
        outline: none;
        border-color: var(--ex-pink);
        box-shadow:
            0 0 0 3px rgba(213,166,165,.18);
    }

    .ex-page .ex-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 10px 16px;
        border: 1px solid var(--ex-border);
        border-radius: 7px;
        color: var(--ex-navy);
        background: #fff;
        font-family: inherit;
        font-size: 13px;
        font-weight: 650;
        text-decoration: none;
        cursor: pointer;
    }

    .ex-page .ex-btn-primary {
        background: var(--ex-navy);
        border-color: var(--ex-navy);
        color: #fff;
    }

    .ex-page .ex-btn svg {
        width: 16px;
        height: 16px;
    }

    .ex-page .ex-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 17px;
    }

    .ex-page .ex-stats {
        display: grid;
        grid-template-columns:
            repeat(4,minmax(0,1fr));
        gap: 15px;
        margin: 22px 0;
    }

    .ex-page .ex-stat {
        background: #fff;
        border: 1px solid var(--ex-border);
        border-radius: 10px;
        padding: 19px;
    }

    .ex-page .ex-stat-label {
        font-size: 12px;
        color: var(--ex-muted);
        margin-bottom: 8px;
    }

    .ex-page .ex-stat-value {
        color: var(--ex-navy);
        font-size: clamp(17px,1.5vw,23px);
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .ex-page .ex-stat-note {
        font-size: 11px;
        color: var(--ex-muted);
        margin-top: 7px;
    }

    .ex-page .ex-red {
        color: var(--ex-red) !important;
    }

    .ex-page .ex-green {
        color: var(--ex-green) !important;
    }

    .ex-page .ex-muted {
        color: var(--ex-muted);
    }

    .ex-page .ex-alert {
        border: 1px solid #fde68a;
        border-left: 4px solid #d97706;
        background: #fffbeb;
        border-radius: 7px;
        color: #92400e;
        font-size: 13px;
        line-height: 1.7;
        padding: 13px 16px;
        margin: 16px 0;
    }

    .ex-page .ex-alert-danger {
        border-color: #fecaca;
        border-left-color: #b91c1c;
        color: #991b1b;
        background: #fef2f2;
    }

    .ex-page .ex-small {
        font-size: 11px;
        color: #64748b;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN FORMAL
    |--------------------------------------------------------------------------
    */

    .ex-page .ex-document-area {
        background: #e9edf3;
        border: 1px solid var(--ex-border);
        border-radius: 12px;
        padding: 24px;
        overflow-x: auto;
        margin-top: 20px;
    }

    .ex-page .ex-paper {
        width: 100%;
        min-width: 930px;
        max-width: 1400px;
        margin: 0 auto;
        padding: 38px;
        background: #fff;
        color: #111;
        box-shadow:
            0 3px 14px rgba(15,23,42,.07);
        font-family:
            "Times New Roman", Times, serif;
        font-size: 13px;
        line-height: 1.5;
    }

    .ex-page .ex-paper * {
        font-family:
            "Times New Roman", Times, serif;
    }

    .ex-page .ex-letterhead {
        text-align: center;
        padding-bottom: 15px;
        margin-bottom: 20px;
        border-bottom: 4px double #111;
    }

    .ex-page .ex-company {
        font-size: 32px;
        font-weight: bold;
        letter-spacing: 3px;
        color: #111;
        margin: 0;
        line-height: 1.2;
    }

    .ex-page .ex-company-desc {
        font-size: 12px;
        font-weight: bold;
        letter-spacing: 1px;
        margin-top: 6px;
    }

    .ex-page .ex-document-title {
        font-size: 19px;
        font-weight: bold;
        text-align: center;
        line-height: 1.4;
        color: #111;
        margin: 0 0 8px;
    }

    .ex-page .ex-document-subtitle {
        text-align: center;
        font-size: 13px;
        margin-bottom: 20px;
    }

    .ex-page .ex-meta {
        display: grid;
        grid-template-columns:
            repeat(2,minmax(0,1fr));
        gap: 8px 24px;
        margin: 20px 0;
    }

    .ex-page .ex-meta-row {
        display: grid;
        grid-template-columns:
            130px 12px minmax(0,1fr);
        gap: 4px;
        overflow-wrap: anywhere;
    }

    .ex-page .ex-section-title {
        color: #111;
        font-size: 15px;
        font-weight: bold;
        margin: 25px 0 10px;
    }

    .ex-page .ex-document-note {
        font-size: 12px;
        color: #333;
        margin: 8px 0 12px;
        line-height: 1.6;
    }

    .ex-page .ex-project-heading {
        font-size: 13px;
        font-weight: bold;
        margin: 17px 0 8px;
    }

    .ex-page .ex-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 11px;
        margin: 0 0 13px;
        color: #111;
    }

    .ex-page .ex-table th,
    .ex-page .ex-table td {
        border: 1px solid #555;
        padding: 8px 6px;
        vertical-align: top;
        overflow-wrap: anywhere;
    }

    .ex-page .ex-table th {
        background: #e8ebef;
        text-align: center;
        font-weight: bold;
        color: #111;
        vertical-align: middle;
    }

    .ex-page .ex-table .ex-right {
        text-align: right;
    }

    .ex-page .ex-table .ex-center {
        text-align: center;
    }

    .ex-page .ex-table .ex-total-row td {
        background: #e5e9ef;
        color: #111;
        font-weight: bold;
    }

    .ex-page .ex-detail-link {
        display: inline-block;
        color: #2855a2;
        font-size: 11px;
        font-weight: bold;
        text-decoration: none;
        margin-top: 5px;
    }

    .ex-page .ex-empty {
        text-align: center;
        font-style: italic;
        color: #666;
        padding: 18px !important;
    }

    .ex-page .ex-reason {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .ex-page .ex-conclusion {
        border: 1px solid #555;
        padding: 15px;
        margin-top: 13px;
        line-height: 1.8;
    }

    .ex-page .ex-summary-table {
        width: 60%;
        margin: 20px 0 20px auto;
        border-collapse: collapse;
    }

    .ex-page .ex-summary-table td {
        padding: 6px 0;
        vertical-align: top;
    }

    .ex-page .ex-summary-table td:last-child {
        text-align: right;
        padding-left: 12px;
    }

    .ex-page .ex-summary-table .ex-final td {
        border-top: 2px solid #111;
        font-weight: bold;
        font-size: 14px;
        padding-top: 10px;
    }

    .ex-page .ex-footer {
        margin-top: 28px;
        border-top: 1px solid #777;
        padding-top: 11px;
        font-size: 10px;
        color: #555;
        line-height: 1.7;
    }

    @media(max-width: 1100px) {

        .ex-page .ex-stats {
            grid-template-columns:
                repeat(2,minmax(0,1fr));
        }
    }

    @media(max-width: 700px) {

        .ex-page .ex-filter-grid {
            grid-template-columns: 1fr;
        }

        .ex-page .ex-document-area {
            padding: 12px;
        }

        .ex-page .ex-stat {
            padding: 13px;
        }

        .ex-page .ex-stats {
            gap: 10px;
        }

        .ex-page .ex-heading {
            font-size: 23px;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CETAK DOKUMEN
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

        body:has(#exception-paper)
            *:has(#exception-paper) {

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

        body:has(#exception-paper)
            *:not(#exception-paper):not(:has(#exception-paper)):not(#exception-paper *) {

                display: none !important;
            }

        #exception-paper,
        #exception-paper * {
            visibility: visible !important;
        }

        #exception-paper {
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

        .ex-page .ex-no-print {
            display: none !important;
        }

        .ex-page .ex-table {
            font-size: 8.5pt;
        }

        .ex-page .ex-table th,
        .ex-page .ex-table td {
            padding: 5px;
        }

        .ex-page .ex-table thead {
            display: table-header-group;
        }

        .ex-page .ex-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .ex-page .ex-section-title,
        .ex-page .ex-project-heading {
            break-after: avoid;
        }

        .ex-page .ex-letterhead,
        .ex-page .ex-meta,
        .ex-page .ex-conclusion,
        .ex-page .ex-summary-table {
            break-inside: avoid;
        }

        .ex-page .ex-red,
        .ex-page .ex-green {
            color: #000 !important;
        }

        .ex-page .ex-table th,
        .ex-page .ex-total-row td {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    }

</style>

<div class="ex-page">

    {{-- JUDUL DAN NAVIGASI --}}

    <div class="ex-no-print">

        <h1 class="ex-heading">
            Laporan Penyimpangan Anggaran
        </h1>

        <p class="ex-lead">
            Evaluasi penggunaan anggaran dan
            penyimpangan biaya aktual setiap
            proyek pembangunan.
        </p>

        @include('provesta.reports.budget-nav')

    </div>

    {{-- FILTER LAPORAN --}}

    <section class="ex-panel ex-no-print">

        <div class="ex-panel-head">

            <div class="ex-icon">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8">

                    <path d="M4 5h16l-6 7v6l-4 2v-8z"/>

                </svg>

            </div>

            <h2>Filter Laporan</h2>

        </div>

        <div class="ex-body">

            <form
                method="GET"
                action="{{ route(
                    'provesta.reports.exceptions'
                ) }}"
            >

                <div class="ex-filter-grid">

                    <label>

                        Dari Tanggal Realisasi

                        <input
                            type="date"
                            name="from"
                            value="{{ $filters['from'] ?? '' }}"
                        >

                    </label>

                    <label>

                        Sampai Tanggal Realisasi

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
                                Semua unit
                            </option>

                            @foreach($units as $unit)

                                <option
                                    value="{{ $unit->id }}"
                                    @selected(
                                        ($filters['unit_id'] ?? '')
                                        == $unit->id
                                    )
                                >

                                    {{ $unit->code }}

                                </option>

                            @endforeach

                        </select>

                    </label>

                </div>

                <div class="ex-actions">

                    <a
                        class="ex-btn"
                        href="{{ route(
                            'provesta.reports.exceptions'
                        ) }}"
                    >
                        Reset
                    </a>

                    <button
                        type="submit"
                        class="ex-btn ex-btn-primary"
                    >
                        Terapkan Filter
                    </button>

                </div>

            </form>

            <div class="ex-small"
                 style="margin-top:13px">

                Filter tanggal berlaku untuk realisasi.
                Anggaran RAB tetap menggunakan nominal
                keseluruhan proyek.

                Filter unit menampilkan seluruh proyek
                yang mencakup unit tersebut.

            </div>

        </div>

    </section>

    {{-- VALIDASI --}}

    @if($errors->any())

        <div class="ex-alert ex-alert-danger ex-no-print">

            @foreach($errors->all() as $error)

                <div>{{ $error }}</div>

            @endforeach

        </div>

    @endif

    {{-- KARTU RINGKASAN --}}

    <div class="ex-stats ex-no-print">

        <div class="ex-stat">

            <div class="ex-stat-label">
                Proyek Approved
            </div>

            <div class="ex-stat-value">
                {{ $projectCount }} Proyek
            </div>

            <div class="ex-stat-note">
                Satu RAB aktif per proyek
            </div>

        </div>

        <div class="ex-stat">

            <div class="ex-stat-label">
                Proyek Overbudget
            </div>

            <div class="ex-stat-value
                {{ $overProjectCount > 0
                    ? 'ex-red'
                    : '' }}">

                {{ $overProjectCount }} Proyek

            </div>

            <div class="ex-stat-note">

                {{ $overCategoryCount }}
                kategori melebihi anggaran

            </div>

        </div>

        <div class="ex-stat">

            <div class="ex-stat-label">
                Total Anggaran
            </div>

            <div class="ex-stat-value">

                {{ $money($budgetTotal) }}

            </div>

        </div>

        <div class="ex-stat">

            <div class="ex-stat-label">
                Total Realisasi
            </div>

            <div class="ex-stat-value">

                {{ $money($actualTotal) }}

            </div>

            <div class="ex-stat-note">

                Pemakaian:

                {{ $usagePercentage === null
                    ? 'Tanpa anggaran'
                    : $number($usagePercentage).'%' }}

            </div>

        </div>

        <div class="ex-stat">

            <div class="ex-stat-label">
                Selisih Anggaran
            </div>

            <div class="ex-stat-value
                {{ $varianceTotal < 0
                    ? 'ex-red'
                    : 'ex-green' }}">

                {{ $signedMoney($varianceTotal) }}

            </div>

        </div>

        <div class="ex-stat">

            <div class="ex-stat-label">
                Komponen RAB Overbudget
            </div>

            <div class="ex-stat-value">

                {{ $overCount }}

            </div>

        </div>

        <div class="ex-stat">

            <div class="ex-stat-label">
                Biaya di Luar RAB
            </div>

            <div class="ex-stat-value">

                {{ $money($unbudgetedTotal) }}

            </div>

            <div class="ex-stat-note">

                {{ $unbudgetedCount }} rincian

            </div>

        </div>

        <div class="ex-stat">

            <div class="ex-stat-label">
                Proyek Dalam Anggaran
            </div>

            <div class="ex-stat-value ex-green">

                {{ $withinBudgetProjectCount }} Proyek

            </div>

        </div>

    </div>

    @if($overProjectCount > 0)

        <div class="ex-alert ex-alert-danger ex-no-print">

            <strong>

                {{ $overProjectCount }}
                proyek melebihi anggaran RAB.

            </strong>

            Periksa rincian setiap proyek.
            Selisih positif pada proyek lain
            tidak otomatis menutup kelebihan
            anggaran proyek tersebut.

        </div>

    @endif

    @if($dataMismatchCount > 0)

        <div class="ex-alert ex-alert-danger ex-no-print">

            Terdapat {{ $dataMismatchCount }} proyek
            dengan ketidaksesuaian antara total
            transaksi dan total rincian realisasi.

            Mohon periksa data sebelum menggunakan
            laporan ini.

        </div>

    @endif

    {{-- TOMBOL CETAK --}}

    <div class="ex-actions ex-no-print">

        <button
            type="button"
            class="ex-btn ex-btn-primary"
            onclick="window.print()"
        >

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.8">

                <path d="M6 8V3h12v5"/>

                <rect x="3" y="8"
                      width="18" height="9"
                      rx="2"/>

                <path d="M6 14h12v8H6z"/>

            </svg>

            Cetak Laporan

        </button>

    </div>

    {{-- DOKUMEN LAPORAN --}}

    <div class="ex-document-area">

        <article
            class="ex-paper"
            id="exception-paper"
        >

            {{-- KOP PERUSAHAAN --}}

            <div class="ex-letterhead">

                <h2 class="ex-company">
                    PROVESTA
                </h2>

                <div class="ex-company-desc">

                    PROPERTY DEVELOPMENT &amp; INVESTMENT

                </div>

            </div>

            <h2 class="ex-document-title">

                LAPORAN PENYIMPANGAN ANGGARAN
                PEMBANGUNAN

            </h2>

            <div class="ex-document-subtitle">

                {{ $periodLabel }}

            </div>

            {{-- IDENTITAS LAPORAN --}}

            <div class="ex-meta">

                <div class="ex-meta-row">

                    <strong>Periode Realisasi</strong>

                    <span>:</span>

                    <span>{{ $periodLabel }}</span>

                </div>

                <div class="ex-meta-row">

                    <strong>Jumlah Proyek</strong>

                    <span>:</span>

                    <span>{{ $projectCount }} proyek</span>

                </div>

                <div class="ex-meta-row">

                    <strong>Filter Unit</strong>

                    <span>:</span>

                    <span>{{ $unitFilterLabel }}</span>

                </div>

                <div class="ex-meta-row">

                    <strong>Tanggal Laporan</strong>

                    <span>:</span>

                    <span>

                        {{ now()
                            ->locale('id')
                            ->translatedFormat('d F Y') }}

                    </span>

                </div>

                <div class="ex-meta-row">

                    <strong>Dasar Anggaran</strong>

                    <span>:</span>

                    <span>RAB Approved per proyek</span>

                </div>

                <div class="ex-meta-row">

                    <strong>Proyek Overbudget</strong>

                    <span>:</span>

                    <span>{{ $overProjectCount }} proyek</span>

                </div>

            </div>

            {{-- A. RINGKASAN PROYEK --}}

            <h3 class="ex-section-title">

                A. Ringkasan Penyimpangan Proyek

            </h3>

            <table class="ex-table">

                <colgroup>

                    <col style="width:4%">

                    <col style="width:26%">

                    <col style="width:16%">

                    <col style="width:16%">

                    <col style="width:16%">

                    <col style="width:9%">

                    <col style="width:13%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Proyek / Nomor RAB</th>

                        <th>Anggaran (Rp)</th>

                        <th>Realisasi (Rp)</th>

                        <th>Selisih (Rp)</th>

                        <th>Pemakaian</th>

                        <th>Kondisi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($projectRows as $row)

                        <tr>

                            <td class="ex-center">

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                <strong>

                                    {{ $row['project_name'] }}

                                </strong>

                                <div>

                                    {{ $row['budget']->budget_number }}

                                </div>

                                <div>

                                    {{ $row['unit_codes'] }}

                                </div>

                                <div>

                                    {{ $row['unit_count'] }} unit

                                </div>

                                <a
                                    class="ex-detail-link ex-no-print"
                                    href="{{ route(
                                        'provesta.rab.variance',
                                        $row['budget']
                                    ) }}"
                                >

                                    Detail Penyimpangan →

                                </a>

                            </td>

                            <td class="ex-right">

                                {{ $money(
                                    $row['budget_cents']
                                ) }}

                            </td>

                            <td class="ex-right">

                                {{ $money(
                                    $row['actual_cents']
                                ) }}

                            </td>

                            <td class="ex-right
                                {{ $row['over']
                                    ? 'ex-red'
                                    : 'ex-green' }}">

                                {{ $signedMoney(
                                    $row['variance_cents']
                                ) }}

                            </td>

                            <td class="ex-center">

                                {{ $row['usage_percentage']
                                    === null
                                        ? '-'
                                        : $number(
                                            $row['usage_percentage']
                                        ).'%' }}

                            </td>

                            <td class="ex-center
                                {{ $row['over']
                                    ? 'ex-red'
                                    : 'ex-green' }}">

                                {{ $row['over']
                                    ? 'Overbudget'
                                    : 'Dalam anggaran' }}

                                @if(!$row['is_balanced'])

                                    <div class="ex-red">

                                        Periksa data

                                    </div>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7" class="ex-empty">

                                Tidak terdapat RAB Approved
                                pada filter ini.

                            </td>

                        </tr>

                    @endforelse

                    <tr class="ex-total-row">

                        <td colspan="2">

                            TOTAL

                        </td>

                        <td class="ex-right">

                            {{ $money($budgetTotal) }}

                        </td>

                        <td class="ex-right">

                            {{ $money($actualTotal) }}

                        </td>

                        <td class="ex-right">

                            {{ $signedMoney($varianceTotal) }}

                        </td>

                        <td class="ex-center">

                            {{ $usagePercentage === null
                                ? '-'
                                : $number(
                                    $usagePercentage
                                ).'%' }}

                        </td>

                        <td class="ex-center">

                            {{ $overProjectCount }}
                            overbudget

                        </td>

                    </tr>

                </tbody>

            </table>

            <div class="ex-document-note">

                Selisih dihitung dari anggaran dikurangi
                biaya aktual. Selisih negatif menunjukkan
                realisasi melebihi anggaran.

                Selisih total antarproyek tidak menjadi
                persetujuan pemindahan anggaran.

            </div>

            {{-- B. KATEGORI BIAYA --}}

            <h3 class="ex-section-title">

                B. Penyimpangan Berdasarkan Kategori Biaya

            </h3>

            @forelse($projectRows as $projectRow)

                @php
                    $projectCategories =
                        collect($categoryRows)
                            ->filter(
                                fn ($row) =>
                                    $row['budget']->id
                                    === $projectRow['budget']->id
                            );
                @endphp

                <div class="ex-project-heading">

                    {{ $projectRow['project_name'] }}

                    —

                    {{ $projectRow['budget']->budget_number }}

                </div>

                <table class="ex-table">

                    <colgroup>

                        <col style="width:25%">

                        <col style="width:16%">

                        <col style="width:16%">

                        <col style="width:16%">

                        <col style="width:15%">

                        <col style="width:12%">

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

                        @foreach($projectCategories as $row)

                            <tr>

                                <td>{{ $row['label'] }}</td>

                                <td class="ex-right">

                                    {{ $money(
                                        $row['budget_cents']
                                    ) }}

                                </td>

                                <td class="ex-right">

                                    {{ $money(
                                        $row['actual_cents']
                                    ) }}

                                </td>

                                <td class="ex-right
                                    {{ $row['over']
                                        ? 'ex-red'
                                        : 'ex-green' }}">

                                    {{ $signedMoney(
                                        $row['variance_cents']
                                    ) }}

                                </td>

                                <td class="ex-right">

                                    {{ $money(
                                        $row['unbudgeted_cents']
                                    ) }}

                                </td>

                                <td class="ex-center
                                    {{ $row['over']
                                        ? 'ex-red'
                                        : 'ex-green' }}">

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

                        <tr class="ex-total-row">

                            <td>TOTAL KATEGORI</td>

                            <td class="ex-right">

                                {{ $money(
                                    $projectCategories
                                        ->sum('budget_cents')
                                ) }}

                            </td>

                            <td class="ex-right">

                                {{ $money(
                                    $projectCategories
                                        ->sum('actual_cents')
                                ) }}

                            </td>

                            <td class="ex-right">

                                {{ $signedMoney(
                                    $projectCategories
                                        ->sum('variance_cents')
                                ) }}

                            </td>

                            <td class="ex-right">

                                {{ $money(
                                    $projectRow[
                                        'unbudgeted_cents'
                                    ]
                                ) }}

                            </td>

                            <td></td>

                        </tr>

                    </tbody>

                </table>

                @if(!$projectRow['is_balanced'])

                    <div class="ex-document-note ex-red">

                        PERHATIAN:

                        Total rincian kategori berbeda
                        dengan total transaksi sebesar

                        {{ $money(
                            $projectRow[
                                'data_difference_cents'
                            ]
                        ) }}.

                    </div>

                @endif

            @empty

                <div class="ex-document-note">

                    Belum tersedia kategori biaya
                    untuk ditampilkan.

                </div>

            @endforelse

            <div class="ex-document-note">

                Biaya di luar RAB sudah termasuk dalam
                kolom realisasi. Nominal tersebut
                tidak dijumlahkan kembali.

            </div>

            {{-- C. VOLUME DAN HARGA --}}

            <h3 class="ex-section-title">

                C. Perbandingan Volume dan Harga Komponen RAB

            </h3>

            @forelse($projectRows as $projectRow)

                @php
                    $projectComponents =
                        collect($rows)
                            ->filter(
                                fn ($row) =>
                                    $row['budget']->id
                                    === $projectRow['budget']->id
                            );
                @endphp

                <div class="ex-project-heading">

                    {{ $projectRow['project_name'] }}

                </div>

                <table class="ex-table">

                    <colgroup>

                        <col style="width:21%">

                        <col style="width:9%">

                        <col style="width:9%">

                        <col style="width:11%">

                        <col style="width:12%">

                        <col style="width:13%">

                        <col style="width:13%">

                        <col style="width:12%">

                    </colgroup>

                    <thead>

                        <tr>

                            <th rowspan="2">

                                Komponen Biaya

                            </th>

                            <th colspan="2">

                                Volume

                            </th>

                            <th colspan="2">

                                Harga Satuan (Rp)

                            </th>

                            <th colspan="3">

                                Nominal (Rp)

                            </th>

                        </tr>

                        <tr>

                            <th>RAB</th>

                            <th>Aktual</th>

                            <th>RAB</th>

                            <th>Rata-rata Aktual</th>

                            <th>RAB</th>

                            <th>Aktual</th>

                            <th>Selisih</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($projectComponents as $row)

                            <tr>

                                <td>

                                    <strong>

                                        {{ $row['item_name'] }}

                                    </strong>

                                    <div>

                                        {{ $row['detail']->work_component }}

                                    </div>

                                    <div>

                                        {{ $row['cost_type'] }}

                                    </div>

                                    <div>

                                        {{ $row['allocation'] }}

                                    </div>

                                </td>

                                <td class="ex-right">

                                    {{ $number(
                                        $row['planned_quantity'],
                                        3
                                    ) }}

                                    {{ $row['unit_name'] }}

                                </td>

                                <td class="ex-right
                                    {{ $row['quantity_variance'] < 0
                                        ? 'ex-red'
                                        : '' }}">

                                    {{ $number(
                                        $row['actual_quantity'],
                                        3
                                    ) }}

                                    {{ $row['unit_name'] }}

                                </td>

                                <td class="ex-right">

                                    {{ $number(
                                        $row['planned_unit_price']
                                    ) }}

                                </td>

                                <td class="ex-right
                                    {{
                                        $row['average_actual_price']
                                            !== null
                                        &&
                                        $row['average_actual_price']
                                            > $row['planned_unit_price']

                                            ? 'ex-red'
                                            : ''
                                    }}">

                                    {{ $row['average_actual_price']
                                        === null
                                            ? '-'
                                            : $number(
                                                $row[
                                                    'average_actual_price'
                                                ]
                                            ) }}

                                </td>

                                <td class="ex-right">

                                    {{ $money(
                                        $row['budget_cents']
                                    ) }}

                                </td>

                                <td class="ex-right">

                                    {{ $money(
                                        $row['actual_cents']
                                    ) }}

                                </td>

                                <td class="ex-right
                                    {{ $row['over']
                                        ? 'ex-red'
                                        : 'ex-green' }}">

                                    {{ $signedMoney(
                                        $row['variance_cents']
                                    ) }}

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="8"
                                    class="ex-empty">

                                    Tidak terdapat komponen RAB.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            @empty

                <div class="ex-document-note">

                    Tidak terdapat komponen
                    untuk dibandingkan.

                </div>

            @endforelse

            <div class="ex-document-note">

                Harga aktual merupakan rata-rata
                tertimbang berdasarkan total biaya
                dan volume aktual yang tercatat
                dalam periode laporan.

                Volume yang belum digunakan bukan
                berarti penghematan akhir proyek.

            </div>

            {{-- D. BIAYA TAMBAHAN --}}

            <h3 class="ex-section-title">

                D. Biaya Tambahan di Luar RAB

            </h3>

            <table class="ex-table">

                <colgroup>

                    <col style="width:4%">

                    <col style="width:21%">

                    <col style="width:22%">

                    <col style="width:13%">

                    <col style="width:25%">

                    <col style="width:15%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Proyek / Transaksi</th>

                        <th>Komponen Biaya</th>

                        <th>Pembebanan</th>

                        <th>Alasan Biaya Tambahan</th>

                        <th>Nominal (Rp)</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($unbudgetedRows as $row)

                        <tr>

                            <td class="ex-center">

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                <strong>

                                    {{ $row['project_name'] }}

                                </strong>

                                <div>

                                    {{ $row['realization_number'] }}

                                </div>

                                <div>

                                    {{ $row['realization_date']
                                        ?->format('d/m/Y') }}

                                </div>

                            </td>

                            <td>

                                <strong>

                                    {{ $row['item_name'] }}

                                </strong>

                                <div>

                                    {{ $row['cost_type'] }}

                                </div>

                            </td>

                            <td>

                                {{ $row['allocation'] }}

                            </td>

                            <td class="ex-reason">{{ $row['reason'] ?: '-' }}</td>

                            <td class="ex-right">

                                {{ $money(
                                    $row['actual_cents']
                                ) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="ex-empty">

                                Tidak terdapat biaya tambahan
                                di luar RAB pada periode ini.

                            </td>

                        </tr>

                    @endforelse

                    <tr class="ex-total-row">

                        <td colspan="5">

                            TOTAL BIAYA DI LUAR RAB

                        </td>

                        <td class="ex-right">

                            {{ $money($unbudgetedTotal) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- DATA HISTORIS VERSI SEBELUMNYA --}}

            @if(count($priorRevisionRows) > 0)

                <h3 class="ex-section-title">

                    E. Realisasi dari RAB Versi Sebelumnya

                </h3>

                <table class="ex-table">

                    <thead>

                        <tr>

                            <th>Proyek</th>

                            <th>Nomor Realisasi</th>

                            <th>Kategori</th>

                            <th>Komponen</th>

                            <th>Nominal (Rp)</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach($priorRevisionRows as $row)

                            <tr>

                                <td>

                                    {{ $row['project_name'] }}

                                </td>

                                <td>

                                    {{ $row['realization_number'] }}

                                </td>

                                <td>

                                    {{ $row['cost_type'] }}

                                </td>

                                <td>

                                    {{ $row['item_name'] }}

                                </td>

                                <td class="ex-right">

                                    {{ $money(
                                        $row['actual_cents']
                                    ) }}

                                </td>

                            </tr>

                        @endforeach

                        <tr class="ex-total-row">

                            <td colspan="4">

                                TOTAL REALISASI HISTORIS

                            </td>

                            <td class="ex-right">

                                {{ $money(
                                    $priorRevisionTotal
                                ) }}

                            </td>

                        </tr>

                    </tbody>

                </table>

                <div class="ex-document-note">

                    Biaya historis sudah termasuk
                    dalam total proyek dan kategori.

                    Rincian tersebut tidak dipaksakan
                    masuk ke komponen RAB aktif karena
                    referensi komponennya berbeda.

                </div>

            @endif

            {{-- RINGKASAN AKHIR --}}

            <h3 class="ex-section-title">

                {{ count($priorRevisionRows) > 0
                    ? 'F.'
                    : 'E.' }}

                Ringkasan dan Evaluasi

            </h3>

            <table class="ex-summary-table">

                <tbody>

                    <tr>

                        <td>Total Anggaran Proyek</td>

                        <td>{{ $money($budgetTotal) }}</td>

                    </tr>

                    <tr>

                        <td>Total Realisasi Proyek</td>

                        <td>{{ $money($actualTotal) }}</td>

                    </tr>

                    <tr>

                        <td>

                            Termasuk Biaya di Luar RAB

                        </td>

                        <td>

                            {{ $money($unbudgetedTotal) }}

                        </td>

                    </tr>

                    <tr class="ex-final">

                        <td>Total Selisih Anggaran</td>

                        <td class="
                            {{ $varianceTotal < 0
                                ? 'ex-red'
                                : 'ex-green' }}
                        ">

                            {{ $signedMoney($varianceTotal) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            <div class="ex-conclusion">

                <strong>Evaluasi Laporan</strong>

                @if($projectCount === 0)

                    <div>

                        Belum tersedia proyek dengan
                        RAB Approved pada filter ini.

                    </div>

                @else

                    <div>

                        Berdasarkan {{ $projectCount }}
                        proyek pembangunan yang dianalisis,

                        terdapat {{ $overProjectCount }}
                        proyek dengan realisasi tercatat
                        melebihi anggaran dan

                        {{ $withinBudgetProjectCount }}
                        proyek dengan realisasi tercatat
                        masih dalam batas anggaran.

                    </div>

                    <div style="margin-top:9px">

                        @if($varianceTotal < 0)

                            Secara agregat, total realisasi
                            melebihi anggaran sebesar

                            <strong>

                                {{ $money(
                                    $varianceTotal
                                ) }}

                            </strong>.

                        @elseif($varianceTotal > 0)

                            Secara agregat, terdapat selisih
                            anggaran positif sebesar

                            <strong>

                                {{ $money(
                                    $varianceTotal
                                ) }}

                            </strong>.

                        @else

                            Secara agregat, total realisasi
                            sama dengan total anggaran.

                        @endif

                        Selisih agregat tidak menggantikan
                        evaluasi masing-masing proyek.

                    </div>

                @endif

                @if($dataMismatchCount > 0)

                    <div
                        style="margin-top:10px"
                        class="ex-red"
                    >

                        PERHATIAN:

                        Terdapat {{ $dataMismatchCount }}
                        proyek dengan ketidaksesuaian
                        total transaksi dan rincian.

                        Laporan memerlukan pemeriksaan.

                    </div>

                @endif

            </div>

            {{-- FOOTER LAPORAN --}}

            <div class="ex-footer">

                Laporan ini disusun berdasarkan RAB
                Approved dan pencatatan biaya aktual
                pada sistem PROVESTA.

                RAB awal tidak diubah oleh pencatatan
                realisasi.

                Selisih positif belum memperhitungkan
                seluruh komitmen biaya yang belum
                direalisasikan dan bukan penghematan
                final proyek.

                Laporan ini bukan persetujuan tambahan
                anggaran, bukti pembayaran, atau bukti
                posting jurnal akuntansi.

            </div>

        </article>

    </div>

</div>

@endsection