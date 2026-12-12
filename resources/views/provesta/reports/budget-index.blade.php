@extends('provesta.layout')

@section('title', 'Laporan RAB Pembangunan')

@section('content')

@php
    $money = fn ($value) =>
        \App\Support\DisplayMoney::idr($value);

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

        default => 'Seluruh periode',
    };

    $selectedUnit = $units->firstWhere(
        'id',
        (int) ($filters['unit_id'] ?? 0)
    );
@endphp

<style>

    .br-page {
        --br-navy: #162032;
        --br-pink: #D5A6A5;
        --br-muted: #64748b;
        --br-border: #dbe2ea;
    }

    .br-page * {
        box-sizing: border-box;
    }

    .br-heading {
        color: var(--br-navy);
        font-size: 27px;
        font-weight: 750;
        margin: 0 0 8px;
    }

    .br-lead {
        color: var(--br-muted);
        font-size: 13px;
        line-height: 1.6;
        margin: 0 0 22px;
    }

    .br-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
    }

    .br-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
    }

    .br-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 11px 16px;
        border: 1px solid var(--br-border);
        border-radius: 7px;
        background: #fff;
        color: var(--br-navy);
        font-family: inherit;
        font-size: 13px;
        font-weight: 650;
        text-decoration: none;
        cursor: pointer;
    }

    .br-btn-primary {
        background: var(--br-navy);
        border-color: var(--br-navy);
        color: #fff;
    }

    .br-btn svg {
        width: 17px;
        height: 17px;
        color: var(--br-pink);
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER LAPORAN
    |--------------------------------------------------------------------------
    */

    .br-panel {
        background: #fff;
        border: 1px solid var(--br-border);
        border-radius: 11px;
        overflow: hidden;
        margin: 20px 0;
    }

    .br-panel-head {
        display: flex;
        align-items: center;
        gap: 12px;
        background: var(--br-navy);
        padding: 17px 21px;
        color: #fff;
    }

    .br-panel-head h2 {
        font-size: 16px;
        font-weight: 650;
        color: #fff;
        margin: 0;
    }

    .br-icon {
        width: 37px;
        height: 37px;
        display: grid;
        place-items: center;
        border-radius: 8px;
        background: rgba(255,255,255,.1);
        color: var(--br-pink);
    }

    .br-icon svg {
        width: 20px;
        height: 20px;
    }

    .br-panel-body {
        padding: 21px;
    }

    .br-filter-grid {
        display: grid;
        grid-template-columns: repeat(3,minmax(0,1fr));
        gap: 16px;
    }

    .br-page label {
        display: block;
        color: var(--br-navy);
        font-size: 13px;
        font-weight: 600;
    }

    .br-page input,
    .br-page select {
        width: 100%;
        min-width: 0;
        min-height: 42px;
        padding: 10px 12px;
        margin-top: 7px;
        border: 1px solid #d5dce5;
        border-radius: 7px;
        font-size: 13px;
        font-family: inherit;
        color: var(--br-navy);
        background: #fff;
    }

    .br-page input:focus,
    .br-page select:focus {
        outline: none;
        border-color: var(--br-pink);
        box-shadow: 0 0 0 3px rgba(213,166,165,.18);
    }

    .br-note {
        font-size: 12px;
        color: var(--br-muted);
        line-height: 1.7;
        margin-top: 12px;
    }

    .br-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 7px;
        color: #991b1b;
        font-size: 13px;
        padding: 15px;
        margin-bottom: 20px;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN RAB
    |--------------------------------------------------------------------------
    */

    .br-stats {
        display: grid;
        grid-template-columns: repeat(4,minmax(0,1fr));
        gap: 15px;
        margin-bottom: 22px;
    }

    .br-stat {
        background: #fff;
        border: 1px solid var(--br-border);
        border-radius: 10px;
        padding: 19px;
    }

    .br-stat-label {
        color: var(--br-muted);
        font-size: 12px;
        margin-bottom: 9px;
    }

    .br-stat-value {
        color: var(--br-navy);
        font-size: clamp(17px,1.6vw,24px);
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .br-stat-note {
        color: var(--br-muted);
        font-size: 11px;
        margin-top: 7px;
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN FORMAL
    |--------------------------------------------------------------------------
    */

    .br-document-area {
        background: #e9edf3;
        border: 1px solid var(--br-border);
        border-radius: 12px;
        padding: 24px;
        overflow-x: auto;
    }

    .br-paper {
        width: 100%;
        min-width: 900px;
        max-width: 1400px;
        margin: 0 auto;
        padding: 38px;
        background: #fff;
        color: #111;
        font-family: "Times New Roman", Times, serif;
        font-size: 13px;
        line-height: 1.5;
        box-shadow: 0 3px 14px rgba(15,23,42,.07);
    }

    .br-paper * {
        font-family: "Times New Roman", Times, serif;
    }

    .br-letterhead {
        text-align: center;
        border-bottom: 4px double #111;
        padding-bottom: 15px;
        margin-bottom: 21px;
    }

    .br-company {
        color: #111;
        font-size: 32px;
        font-weight: bold;
        letter-spacing: 3px;
        line-height: 1.2;
        margin: 0;
    }

    .br-company-desc {
        font-size: 12px;
        font-weight: bold;
        letter-spacing: 1px;
        margin-top: 6px;
    }

    .br-document-title {
        color: #111;
        text-align: center;
        font-weight: bold;
        font-size: 19px;
        margin: 0 0 5px;
    }

    .br-document-subtitle {
        text-align: center;
        margin-bottom: 24px;
    }

    .br-meta {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 8px 25px;
        margin: 20px 0;
    }

    .br-meta-row {
        display: grid;
        grid-template-columns: 120px 12px minmax(0,1fr);
        gap: 4px;
        align-items: start;
    }

    .br-section-title {
        color: #111;
        font-size: 15px;
        font-weight: bold;
        margin: 25px 0 11px;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL LAPORAN
    |--------------------------------------------------------------------------
    */

    .br-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 11px;
        margin-bottom: 15px;
        color: #111;
    }

    .br-table th,
    .br-table td {
        border: 1px solid #555;
        padding: 9px 7px;
        vertical-align: top;
        overflow-wrap: anywhere;
    }

    .br-table th {
        background: #e8ebef;
        color: #111;
        text-align: center;
        vertical-align: middle;
        font-weight: bold;
    }

    .br-table .br-right {
        text-align: right;
    }

    .br-table .br-center {
        text-align: center;
    }

    .br-total td {
        background: #e8ebef;
        font-weight: bold;
    }

    .br-item {
        font-weight: bold;
    }

    .br-item-note {
        font-size: 10px;
        color: #555;
        margin-top: 4px;
    }

    .br-status-approved {
        color: #166534;
        font-weight: bold;
    }

    .br-status-submitted {
        color: #92400e;
        font-weight: bold;
    }

    .br-link {
        color: #2855a2;
        text-decoration: none;
        font-size: 11px;
        font-weight: bold;
    }

    .br-empty {
        text-align: center;
        color: #666;
        font-style: italic;
        padding: 18px !important;
    }

    .br-document-note {
        color: #333;
        font-size: 12px;
        line-height: 1.7;
        margin: 10px 0 16px;
    }

    .br-summary {
        width: 52%;
        margin: 20px 0 20px auto;
        border-collapse: collapse;
        font-size: 13px;
    }

    .br-summary td {
        padding: 7px 0;
        vertical-align: top;
    }

    .br-summary td:last-child {
        text-align: right;
        padding-left: 12px;
    }

    .br-summary-final td {
        border-top: 2px solid #111;
        font-weight: bold;
        font-size: 15px;
        padding-top: 10px;
    }

    /*
    |--------------------------------------------------------------------------
    | PEMERIKSAAN DOKUMEN
    |--------------------------------------------------------------------------
    */

    .br-signatures {
        display: flex;
        justify-content: space-between;
        gap: 40px;
        margin-top: 35px;
    }

    .br-signature {
        width: 240px;
        text-align: center;
    }

    .br-signature-space {
        height: 65px;
    }

    .br-signature-name {
        border-bottom: 1px solid #111;
        padding: 4px 0;
        font-weight: bold;
    }

    .br-footer {
        border-top: 1px solid #777;
        padding-top: 12px;
        margin-top: 28px;
        font-size: 10px;
        line-height: 1.7;
        color: #555;
    }

    .br-pagination {
        margin-top: 20px;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media(max-width: 1100px) {

        .br-stats {
            grid-template-columns: repeat(2,minmax(0,1fr));
        }
    }

    @media(max-width: 700px) {

        .br-filter-grid {
            grid-template-columns: 1fr;
        }

        .br-document-area {
            padding: 12px;
        }

        .br-heading {
            font-size: 23px;
        }

        .br-stat {
            padding: 13px;
        }

        .br-stats {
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

        body:has(#budget-report-paper)
            *:has(#budget-report-paper) {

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

        body:has(#budget-report-paper)
            *:not(#budget-report-paper):not(:has(#budget-report-paper)):not(#budget-report-paper *) {

                display: none !important;
            }

        #budget-report-paper,
        #budget-report-paper * {
            visibility: visible !important;
        }

        #budget-report-paper {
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

        .br-no-print {
            display: none !important;
        }

        .br-table {
            font-size: 8.5pt;
        }

        .br-table th,
        .br-table td {
            padding: 6px;
        }

        .br-table thead {
            display: table-header-group;
        }

        .br-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .br-section-title {
            break-after: avoid;
        }

        .br-meta,
        .br-letterhead,
        .br-signatures,
        .br-summary {
            break-inside: avoid;
        }

        .br-status-approved,
        .br-status-submitted {
            color: #111 !important;
        }

        .br-table th,
        .br-total td {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    }

</style>

<div class="br-page">

    {{-- JUDUL DAN NAVIGASI --}}

    <div class="br-toolbar br-no-print">

        <div>

            <h1 class="br-heading">

                Laporan RAB Pembangunan

            </h1>

            <div class="br-lead">

                Rekapitulasi anggaran berdasarkan
                proyek dan periode pembangunan.

            </div>

        </div>

        <div class="br-actions">

            <a
                class="br-btn"
                href="{{ route('provesta.rab.index') }}"
            >

                Daftar RAB

            </a>

            <button
                type="button"
                class="br-btn br-btn-primary"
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

    <section class="br-panel br-no-print">

        <div class="br-panel-head">

            <div class="br-icon">

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path d="M4 5h16l-6 7v6l-4 2v-8z"/>
                </svg>

            </div>

            <h2>Filter Laporan RAB</h2>

        </div>

        <div class="br-panel-body">

            <form
                method="GET"
                action="{{ url()->current() }}"
            >

                <div class="br-filter-grid">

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

                <div class="br-actions"
                     style="margin-top:17px">

                    <a
                        href="{{ url()->current() }}"
                        class="br-btn"
                    >

                        Reset

                    </a>

                    <button
                        type="submit"
                        class="br-btn br-btn-primary"
                    >

                        Terapkan Filter

                    </button>

                </div>

            </form>

            <div class="br-note">

                Filter tanggal berdasarkan tanggal
                pembuatan RAB.

                Filter unit menampilkan seluruh proyek
                yang mencakup unit tersebut, bukan
                hanya sebagian anggarannya.

            </div>

        </div>

    </section>

    @if($errors->any())

        <div class="br-error br-no-print">

            @foreach($errors->all() as $error)

                <div>{{ $error }}</div>

            @endforeach

        </div>

    @endif

    {{-- RINGKASAN --}}

    <div class="br-stats br-no-print">

        <div class="br-stat">

            <div class="br-stat-label">

                Total Proyek Pembangunan

            </div>

            <div class="br-stat-value">

                {{ $projectCount }} Proyek

            </div>

            <div class="br-stat-note">

                {{ $count }} dokumen RAB

            </div>

        </div>

        <div class="br-stat">

            <div class="br-stat-label">

                RAB Menunggu Persetujuan

            </div>

            <div class="br-stat-value">

                {{ $submittedCount }}

            </div>

            <div class="br-stat-note">

                Dokumen belum disetujui

            </div>

        </div>

        <div class="br-stat">

            <div class="br-stat-label">

                Proyek dengan RAB Approved

            </div>

            <div class="br-stat-value">

                {{ $approvedCount }}

            </div>

            <div class="br-stat-note">

                RAB Approved terkunci terbaru

            </div>

        </div>

        <div class="br-stat">

            <div class="br-stat-label">

                Total Anggaran Disetujui

            </div>

            <div class="br-stat-value">

                {{ $money($approvedTotal) }}

            </div>

            <div class="br-stat-note">

                Tidak dihitung berulang per unit

            </div>

        </div>

    </div>

    {{-- DOKUMEN LAPORAN --}}

    <div class="br-document-area">

        <article
            class="br-paper"
            id="budget-report-paper"
        >

            {{-- KOP PERUSAHAAN --}}

            <div class="br-letterhead">

                <h2 class="br-company">

                    PROVESTA

                </h2>

                <div class="br-company-desc">

                    PROPERTY DEVELOPMENT &amp; INVESTMENT

                </div>

            </div>

            <h2 class="br-document-title">

                LAPORAN RENCANA ANGGARAN BIAYA
                PEMBANGUNAN

            </h2>

            <div class="br-document-subtitle">

                Periode {{ $periodLabel }}

            </div>

            {{-- INFORMASI LAPORAN --}}

            <div class="br-meta">

                <div class="br-meta-row">

                    <strong>Periode Laporan</strong>

                    <span>:</span>

                    <span>{{ $periodLabel }}</span>

                </div>

                <div class="br-meta-row">

                    <strong>Tanggal Cetak</strong>

                    <span>:</span>

                    <span>

                        {{ now()
                            ->locale('id')
                            ->translatedFormat('d F Y') }}

                    </span>

                </div>

                <div class="br-meta-row">

                    <strong>Filter Unit</strong>

                    <span>:</span>

                    <span>

                        {{ $selectedUnit?->code ?? 'Semua Unit' }}

                    </span>

                </div>

                <div class="br-meta-row">

                    <strong>Departemen</strong>

                    <span>:</span>

                    <span>Accounting</span>

                </div>

                <div class="br-meta-row">

                    <strong>Jumlah Proyek</strong>

                    <span>:</span>

                    <span>{{ $projectCount }} proyek</span>

                </div>

                <div class="br-meta-row">

                    <strong>Jumlah Dokumen</strong>

                    <span>:</span>

                    <span>{{ $count }} RAB</span>

                </div>

            </div>

            {{-- A. RINGKASAN RAB --}}

            <h3 class="br-section-title">

                A. Ringkasan Anggaran Pembangunan

            </h3>

            <table class="br-table">

                <thead>

                    <tr>

                        <th>Total Proyek</th>

                        <th>Dokumen RAB</th>

                        <th>Menunggu Persetujuan</th>

                        <th>Proyek Approved</th>

                        <th>Total Anggaran Approved</th>

                    </tr>

                </thead>

                <tbody>

                    <tr>

                        <td class="br-center">

                            {{ $projectCount }}

                        </td>

                        <td class="br-center">

                            {{ $count }}

                        </td>

                        <td class="br-center">

                            {{ $submittedCount }}

                        </td>

                        <td class="br-center">

                            {{ $approvedCount }}

                        </td>

                        <td class="br-right">

                            {{ $money($approvedTotal) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- B. DAFTAR RAB --}}

            <h3 class="br-section-title">

                B. Daftar RAB Proyek Pembangunan

            </h3>

            <table class="br-table">

                <colgroup>

                    <col style="width:4%">

                    <col style="width:13%">

                    <col style="width:17%">

                    <col style="width:15%">

                    <col style="width:14%">

                    <col style="width:10%">

                    <col style="width:15%">

                    <col style="width:12%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Nomor RAB</th>

                        <th>Nama Proyek</th>

                        <th>Unit Pembangunan</th>

                        <th>Periode Pembangunan</th>

                        <th>Tanggal Dibuat</th>

                        <th>Anggaran (Rp)</th>

                        <th>Status</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($rows as $row)

                        @php
                            $projectName =
                                $row->project?->project_name
                                ?? (
                                    'Pembangunan '.
                                    ($row->unit?->code ?? '-')
                                );

                            $projectUnits = $row->project
                                ? $row->project->units
                                    ->pluck('code')
                                    ->implode(', ')
                                : ($row->unit?->code ?? '-');

                            $unitCount = $row->project
                                ? $row->project->units->count()
                                : ($row->unit_id ? 1 : 0);

                            $isApproved =
                                $row->status === 'approved';

                            $isSubmitted =
                                in_array(
                                    $row->status,
                                    ['submitted', 'draft'],
                                    true
                                );

                            $isCurrentApproved =
                                $approvedBudgets->contains(
                                    fn ($approved) =>
                                        (int) $approved->id
                                        === (int) $row->id
                                );
                        @endphp

                        <tr>

                            <td class="br-center">

                                {{ $rows->firstItem() + $loop->index }}

                            </td>

                            <td>

                                <div class="br-item">

                                    {{ $row->budget_number }}

                                </div>

                                <div class="br-item-note br-no-print">

                                    <a
                                        class="br-link"
                                        href="{{ route(
                                            'provesta.rab.show',
                                            $row
                                        ) }}"
                                    >

                                        Lihat Detail →

                                    </a>

                                </div>

                            </td>

                            <td>

                                <div class="br-item">

                                    {{ $projectName }}

                                </div>

                                <div class="br-item-note">

                                    Penyusun:

                                    {{ $row->creator?->name ?? '-' }}

                                </div>

                            </td>

                            <td>

                                {{ $projectUnits ?: '-' }}

                                <div class="br-item-note">

                                    {{ $unitCount }} unit

                                </div>

                            </td>

                            <td class="br-center">

                                @if(
                                    $row->project?->start_date
                                    && $row->project?->end_date
                                )

                                    {{ $row->project->start_date
                                        ->format('d/m/Y') }}

                                    <div>s.d.</div>

                                    {{ $row->project->end_date
                                        ->format('d/m/Y') }}

                                @else

                                    Belum ditentukan

                                @endif

                            </td>

                            <td class="br-center">

                                {{ $row->created_at
                                    ?->format('d/m/Y') ?? '-' }}

                            </td>

                            <td class="br-right">

                                {{ $money($row->total_amount) }}

                            </td>

                            <td class="br-center">

                                @if($isApproved)

                                    <div class="br-status-approved">

                                        Approved

                                    </div>

                                    <div class="br-item-note">

                                        {{ $row->is_locked
                                            ? 'Terkunci'
                                            : 'Belum terkunci' }}

                                    </div>

                                    @if($isCurrentApproved)

                                        <div class="br-item-note">

                                            RAB Acuan

                                        </div>

                                    @endif

                                    @if($row->approved_at)

                                        <div class="br-item-note">

                                            {{ $row->approved_at
                                                ->format('d/m/Y') }}

                                        </div>

                                    @endif

                                @elseif($isSubmitted)

                                    <div class="br-status-submitted">

                                        Submitted

                                    </div>

                                    <div class="br-item-note">

                                        Menunggu persetujuan

                                    </div>

                                @else

                                    {{ ucfirst($row->status) }}

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="8"
                                class="br-empty">

                                Tidak terdapat data RAB
                                sesuai filter laporan.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

            <div class="br-document-note">

                Menampilkan {{ $rows->firstItem() ?? 0 }}
                sampai {{ $rows->lastItem() ?? 0 }}
                dari {{ $rows->total() }} dokumen RAB.

                Tabel daftar RAB mengikuti halaman aktif.

                Ringkasan dan total anggaran mencakup
                seluruh data yang memenuhi filter.

            </div>

            {{-- C. ANGGARAN DISETUJUI --}}

            <h3 class="br-section-title">

                C. Rekapitulasi Anggaran Disetujui per Proyek

            </h3>

            <table class="br-table">

                <colgroup>

                    <col style="width:5%">

                    <col style="width:17%">

                    <col style="width:24%">

                    <col style="width:23%">

                    <col style="width:10%">

                    <col style="width:21%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Nomor RAB Acuan</th>

                        <th>Nama Proyek</th>

                        <th>Unit Pembangunan</th>

                        <th>Jumlah Unit</th>

                        <th>Anggaran Approved (Rp)</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($approvedBudgets as $approved)

                        @php
                            $approvedUnits =
                                $approved->project
                                ? $approved->project->units
                                    ->pluck('code')
                                    ->implode(', ')
                                : (
                                    $approved->unit?->code
                                    ?? '-'
                                );

                            $approvedUnitCount =
                                $approved->project
                                ? $approved->project->units
                                    ->count()
                                : (
                                    $approved->unit_id
                                        ? 1
                                        : 0
                                );
                        @endphp

                        <tr>

                            <td class="br-center">

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                {{ $approved->budget_number }}

                            </td>

                            <td>

                                {{ $approved->project?->project_name
                                    ?? (
                                        'Pembangunan '.
                                        ($approved->unit?->code ?? '-')
                                    ) }}

                            </td>

                            <td>

                                {{ $approvedUnits ?: '-' }}

                            </td>

                            <td class="br-center">

                                {{ $approvedUnitCount }}

                            </td>

                            <td class="br-right">

                                {{ $money($approved->total_amount) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="br-empty">

                                Belum terdapat RAB Approved
                                sesuai filter laporan.

                            </td>

                        </tr>

                    @endforelse

                    <tr class="br-total">

                        <td colspan="5">

                            TOTAL ANGGARAN DISETUJUI

                        </td>

                        <td class="br-right">

                            {{ $money($approvedTotal) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            <div class="br-document-note">

                Rekapitulasi hanya menggunakan RAB Approved
                terkunci terbaru dari masing-masing proyek
                yang memenuhi filter tanggal pembuatan.

                Satu RAB dapat mencakup beberapa unit
                pembangunan. Total anggaran proyek tidak
                dikalikan berdasarkan jumlah unit.

                Dokumen yang belum memperoleh persetujuan
                tidak dimasukkan ke total anggaran disetujui.

            </div>

            {{-- D. RINGKASAN AKHIR --}}

            <h3 class="br-section-title">

                D. Ringkasan Akhir Anggaran

            </h3>

            <table class="br-summary">

                <tbody>

                    <tr>

                        <td>Total Proyek Pembangunan</td>

                        <td>{{ $projectCount }} proyek</td>

                    </tr>

                    <tr>

                        <td>Jumlah Dokumen RAB</td>

                        <td>{{ $count }} dokumen</td>

                    </tr>

                    <tr>

                        <td>Dokumen Menunggu Persetujuan</td>

                        <td>{{ $submittedCount }} dokumen</td>

                    </tr>

                    <tr>

                        <td>Proyek dengan Anggaran Disetujui</td>

                        <td>{{ $approvedCount }} proyek</td>

                    </tr>

                    <tr class="br-summary-final">

                        <td>Total Anggaran Disetujui</td>

                        <td>{{ $money($approvedTotal) }}</td>

                    </tr>

                </tbody>

            </table>

            {{-- TANDA TANGAN --}}

            <div class="br-signatures">

                <div class="br-signature">

                    <div>Disusun oleh,</div>

                    <div>Departemen Accounting</div>

                    <div class="br-signature-space"></div>

                    <div class="br-signature-name">

                        (________________________)

                    </div>

                </div>

                <div class="br-signature">

                    <div>Diperiksa oleh,</div>

                    <div>Owner</div>

                    <div class="br-signature-space"></div>

                    <div class="br-signature-name">

                        (________________________)

                    </div>

                </div>

            </div>

            {{-- FOOTER --}}

            <div class="br-footer">

                Dokumen ini merupakan rekapitulasi
                Rencana Anggaran Biaya pembangunan
                pada sistem PROVESTA.

                Nilai anggaran tidak menunjukkan
                pengeluaran aktual, pembayaran,
                maupun transaksi jurnal akuntansi.

                Persetujuan setiap RAB mengikuti
                status yang tercatat dalam sistem.

                Kolom tanda tangan laporan disediakan
                untuk pemeriksaan manual.

            </div>

        </article>

    </div>

    {{-- PAGINATION --}}

    <div class="br-pagination br-no-print">

        {{ $rows->links() }}

    </div>

</div>

@endsection