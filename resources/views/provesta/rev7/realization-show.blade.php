@extends('provesta.layout')

@section('title', 'Detail Realisasi Biaya')

@section('content')

@php
    $money = fn ($cents) =>
        \App\Support\DisplayMoney::idr(
            \App\Support\DecimalAmount::format(
                abs((int) $cents)
            )
        );

    $idr = fn ($amount) =>
        \App\Support\DisplayMoney::idr($amount);

    $quantity = fn ($value) =>
        rtrim(
            rtrim(
                number_format((float) $value, 3, ',', '.'),
                '0'
            ),
            ','
        );
@endphp

<style>

    .rs-page {
        --rs-navy: #162032;
        --rs-pink: #D5A6A5;
        --rs-border: #dbe1e8;
        --rs-muted: #64748b;
    }

    .rs-page * {
        box-sizing: border-box;
    }

    .rs-page .rs-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 22px;
    }

    .rs-page .rs-back {
        color: #2855a2;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
    }

    .rs-page .rs-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .rs-page .rs-btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        padding: 11px 17px;
        border-radius: 7px;
        border: 1px solid var(--rs-border);
        background: #fff;
        color: var(--rs-navy);
        font-family: inherit;
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
        text-decoration: none;
    }

    .rs-page .rs-btn-primary {
        background: var(--rs-navy);
        color: #fff;
        border-color: var(--rs-navy);
    }

    .rs-page .rs-btn svg {
        width: 17px;
        height: 17px;
        color: var(--rs-pink);
    }

    .rs-page .rs-heading {
        color: var(--rs-navy);
        font-size: 26px;
        font-weight: 750;
        margin: 0 0 7px;
    }

    .rs-page .rs-lead {
        color: var(--rs-muted);
        font-size: 13px;
        line-height: 1.6;
        margin: 0 0 22px;
    }

    .rs-page .rs-summary {
        display: grid;
        grid-template-columns: repeat(3,minmax(0,1fr));
        gap: 16px;
        margin-bottom: 22px;
    }

    .rs-page .rs-stat {
        background: #fff;
        border: 1px solid var(--rs-border);
        border-radius: 10px;
        padding: 19px;
    }

    .rs-page .rs-stat-label {
        font-size: 12px;
        color: var(--rs-muted);
        margin-bottom: 8px;
    }

    .rs-page .rs-stat-value {
        color: var(--rs-navy);
        font-weight: 750;
        font-size: clamp(16px,1.6vw,23px);
        overflow-wrap: anywhere;
    }

    .rs-page .rs-stat-note {
        font-size: 11px;
        color: var(--rs-muted);
        margin-top: 7px;
    }

    .rs-page .rs-alert {
        border: 1px solid #fecaca;
        border-left: 4px solid #b91c1c;
        border-radius: 7px;
        background: #fef2f2;
        color: #991b1b;
        padding: 15px;
        margin-bottom: 22px;
        font-size: 13px;
        line-height: 1.7;
    }

    .rs-page .rs-document-area {
        background: #e9edf3;
        border: 1px solid var(--rs-border);
        border-radius: 12px;
        padding: 25px;
        overflow-x: auto;
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN FORMAL
    |--------------------------------------------------------------------------
    */

    .rs-page .rs-paper {
        width: 100%;
        max-width: 1123px;
        min-width: 850px;
        min-height: 700px;
        padding: 38px 42px;
        margin: 0 auto;
        background: #fff;
        color: #111;
        box-shadow: 0 3px 14px rgba(15,23,42,.07);
        font-family: "Times New Roman", Times, serif;
        font-size: 13px;
        line-height: 1.5;
    }

    .rs-page .rs-paper * {
        font-family: "Times New Roman", Times, serif;
    }

    .rs-page .rs-letterhead {
        text-align: center;
        padding-bottom: 15px;
        margin-bottom: 21px;
        border-bottom: 4px double #111;
    }

    .rs-page .rs-company {
        color: #111;
        font-size: 32px;
        font-weight: bold;
        letter-spacing: 3px;
        line-height: 1.2;
        margin: 0;
    }

    .rs-page .rs-company-description {
        font-size: 12px;
        font-weight: bold;
        letter-spacing: 1px;
        margin-top: 6px;
    }

    .rs-page .rs-document-title {
        text-align: center;
        font-size: 19px;
        font-weight: bold;
        color: #111;
        line-height: 1.4;
        margin: 0 0 5px;
    }

    .rs-page .rs-document-number {
        text-align: center;
        font-size: 13px;
        margin-bottom: 24px;
    }

    .rs-page .rs-meta {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 8px 26px;
        margin-bottom: 22px;
    }

    .rs-page .rs-meta-row {
        display: grid;
        grid-template-columns: 127px 12px minmax(0,1fr);
        align-items: start;
        overflow-wrap: anywhere;
    }

    .rs-page .rs-meta-label {
        font-weight: bold;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL REALISASI
    |--------------------------------------------------------------------------
    */

    .rs-page .rs-table {
        border-collapse: collapse;
        table-layout: fixed;
        width: 100%;
        font-size: 12px;
        color: #111;
        margin: 0;
    }

    .rs-page .rs-table th,
    .rs-page .rs-table td {
        border: 1px solid #555;
        padding: 9px 7px;
        vertical-align: top;
        overflow-wrap: anywhere;
    }

    .rs-page .rs-table thead th {
        background: #e8ebef;
        color: #111;
        text-align: center;
        font-weight: bold;
        vertical-align: middle;
    }

    .rs-page .rs-category-row td {
        background: #e8ebef;
        color: #111;
        font-weight: bold;
        padding: 8px;
    }

    .rs-page .rs-table .rs-center {
        text-align: center;
    }

    .rs-page .rs-table .rs-right {
        text-align: right;
    }

    .rs-page .rs-item-name {
        font-weight: bold;
        line-height: 1.5;
    }

    .rs-page .rs-item-note {
        font-size: 11px;
        color: #444;
        margin-top: 3px;
    }

    .rs-page .rs-source {
        display: inline-block;
        font-size: 11px;
        font-weight: bold;
        margin-top: 4px;
    }

    .rs-page .rs-source-extra {
        color: #9a3412;
    }

    .rs-page .rs-subtotal td {
        background: #f4f5f7;
        font-weight: bold;
    }

    .rs-page .rs-grand-total td {
        background: #dfe4eb;
        color: #111;
        font-weight: bold;
        font-size: 13px;
    }

    .rs-page .rs-empty {
        text-align: center;
        color: #666;
        font-style: italic;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN DAN CATATAN
    |--------------------------------------------------------------------------
    */

    .rs-page .rs-total-summary {
        width: 46%;
        margin: 24px 0 24px auto;
        border-collapse: collapse;
        font-size: 13px;
    }

    .rs-page .rs-total-summary td {
        padding: 6px 0;
        vertical-align: top;
    }

    .rs-page .rs-total-summary td:last-child {
        text-align: right;
        padding-left: 10px;
    }

    .rs-page .rs-total-summary .rs-final td {
        font-size: 15px;
        font-weight: bold;
        border-top: 2px solid #111;
        padding-top: 10px;
    }

    .rs-page .rs-notes {
        margin-top: 15px;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .rs-page .rs-notes-content {
        white-space: pre-wrap;
        margin-top: 5px;
    }

    .rs-page .rs-extra-notes {
        margin-top: 20px;
    }

    .rs-page .rs-extra-note {
        border-bottom: 1px solid #ddd;
        padding: 8px 0;
        line-height: 1.6;
    }

    .rs-page .rs-extra-reason {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | PETUGAS PENCATATAN
    |--------------------------------------------------------------------------
    */

    .rs-page .rs-signatures {
        display: flex;
        justify-content: flex-end;
        margin-top: 35px;
    }

    .rs-page .rs-signature {
        text-align: center;
        width: 240px;
        max-width: 100%;
        font-size: 13px;
    }

    .rs-page .rs-signature-space {
        height: 65px;
    }

    .rs-page .rs-signature-name {
        font-weight: bold;
        border-bottom: 1px solid #111;
        padding: 4px 0;
        overflow-wrap: anywhere;
    }

    .rs-page .rs-footer {
        border-top: 1px solid #777;
        margin-top: 30px;
        padding-top: 11px;
        color: #555;
        font-size: 10px;
        line-height: 1.6;
    }

    .rs-page .rs-paper-warning {
        border: 1px solid #555;
        padding: 10px;
        margin-top: 15px;
        font-size: 12px;
        font-weight: bold;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media (max-width: 800px) {

        .rs-page .rs-summary {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .rs-page .rs-document-area {
            padding: 12px;
        }

        .rs-page .rs-heading {
            font-size: 23px;
        }

        .rs-page .rs-toolbar {
            align-items: flex-start;
        }

        .rs-page .rs-paper {
            padding: 25px;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PENGATURAN CETAK A4 LANDSCAPE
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
            width: auto !important;
            height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: visible !important;
        }

        body * {
            visibility: hidden !important;
        }

        body:has(#realization-paper)
            *:not(#realization-paper)
            :not(script):not(style) {
                box-shadow: none !important;
        }

        body:has(#realization-paper)
            *:has(#realization-paper) {
                display: block !important;
                position: static !important;
                margin: 0 !important;
                padding: 0 !important;
                width: auto !important;
                height: auto !important;
                max-width: none !important;
                min-width: 0 !important;
                overflow: visible !important;
                background: #fff !important;
                border: 0 !important;
                transform: none !important;
        }

        body:has(#realization-paper)
            *:not(#realization-paper)
            :not(:has(#realization-paper))
            :not(#realization-paper *) {
                display: none !important;
        }

        #realization-paper,
        #realization-paper * {
            visibility: visible !important;
        }

        #realization-paper {
            display: block !important;
            position: static !important;
            width: 100% !important;
            max-width: none !important;
            min-width: 0 !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            box-shadow: none !important;
            color: #000 !important;
            background: #fff !important;
            font-size: 11pt;
        }

        .rs-page .rs-no-print {
            display: none !important;
        }

        .rs-page .rs-table {
            font-size: 9pt;
        }

        .rs-page .rs-table th,
        .rs-page .rs-table td {
            padding: 6px 5px;
        }

        .rs-page .rs-table thead {
            display: table-header-group;
        }

        .rs-page .rs-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rs-page .rs-category-row {
            break-after: avoid;
        }

        .rs-page .rs-letterhead,
        .rs-page .rs-meta,
        .rs-page .rs-total-summary,
        .rs-page .rs-signatures {
            break-inside: avoid;
        }

        .rs-page .rs-source-extra {
            color: #000 !important;
        }

        .rs-page .rs-table th,
        .rs-page .rs-category-row td,
        .rs-page .rs-subtotal td,
        .rs-page .rs-grand-total td {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    }

</style>

<div class="rs-page">

    {{-- TOOLBAR --}}

    <div class="rs-toolbar rs-no-print">

        <a
            class="rs-back"
            href="{{ route('provesta.rab.realizations', [
                'budget_id' => $realization->budget_id
            ]) }}"
        >
            ← Kembali ke Realisasi Biaya
        </a>

        <div class="rs-actions">

            <a
                class="rs-btn"
                href="{{ route(
                    'provesta.rab.variance',
                    $realization->budget_id
                ) }}"
            >
                Lihat Perbandingan
            </a>

            <button
                type="button"
                class="rs-btn rs-btn-primary"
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

                Cetak Dokumen

            </button>

        </div>

    </div>

    {{-- JUDUL HALAMAN --}}

    <div class="rs-no-print">

        <h1 class="rs-heading">
            Detail Realisasi Biaya
        </h1>

        <p class="rs-lead">

            {{ $realization->realization_number }}

            ·

            {{ $projectName }}

        </p>

    </div>

    {{-- RINGKASAN TRANSAKSI --}}

    <div class="rs-summary rs-no-print">

        <div class="rs-stat">

            <div class="rs-stat-label">
                Biaya Sesuai RAB
            </div>

            <div class="rs-stat-value">
                {{ $money($budgetedCents) }}
            </div>

            <div class="rs-stat-note">
                Komponen yang tercantum dalam RAB
            </div>

        </div>

        <div class="rs-stat">

            <div class="rs-stat-label">
                Biaya di Luar RAB
            </div>

            <div class="rs-stat-value">
                {{ $money($unbudgetedCents) }}
            </div>

            <div class="rs-stat-note">

                {{ $unbudgetedCount }}

                rincian biaya tambahan

            </div>

        </div>

        <div class="rs-stat">

            <div class="rs-stat-label">
                Total Realisasi Transaksi
            </div>

            <div class="rs-stat-value">
                {{ $money($totalCents) }}
            </div>

            <div class="rs-stat-note">

                {{ $realization->details->count() }}

                rincian biaya aktual

            </div>

        </div>

    </div>

    {{-- PEMERIKSAAN TOTAL --}}

    @if(!$isBalanced)

        <div class="rs-alert rs-no-print">

            <strong>
                Peringatan ketidaksesuaian data.
            </strong>

            Total rincian biaya berbeda dengan total
            transaksi sebesar

            {{ $money($differenceCents) }}.

            Mohon lakukan pemeriksaan sebelum
            menggunakan dokumen ini.

        </div>

    @endif

    {{-- DOKUMEN FORMAL --}}

    <div class="rs-document-area">

        <article
            class="rs-paper"
            id="realization-paper"
        >

            {{-- KOP DOKUMEN --}}

            <div class="rs-letterhead">

                <h2 class="rs-company">
                    PROVESTA
                </h2>

                <div class="rs-company-description">
                    PROPERTY DEVELOPMENT &amp; INVESTMENT
                </div>

            </div>

            <h2 class="rs-document-title">

                LAPORAN DETAIL REALISASI BIAYA
                PEMBANGUNAN

            </h2>

            <div class="rs-document-number">

                Nomor:
                {{ $realization->realization_number }}

            </div>

            {{-- IDENTITAS TRANSAKSI --}}

            <div class="rs-meta">

                <div class="rs-meta-row">

                    <span class="rs-meta-label">
                        Nama Proyek
                    </span>

                    <span>:</span>

                    <span>{{ $projectName }}</span>

                </div>

                <div class="rs-meta-row">

                    <span class="rs-meta-label">
                        Nomor RAB
                    </span>

                    <span>:</span>

                    <span>

                        {{ $realization->budget
                            ?->budget_number ?? '-' }}

                    </span>

                </div>

                <div class="rs-meta-row">

                    <span class="rs-meta-label">
                        Unit Pembangunan
                    </span>

                    <span>:</span>

                    <span>
                        {{ $projectUnitCodes }}
                    </span>

                </div>

                <div class="rs-meta-row">

                    <span class="rs-meta-label">
                        Tanggal Realisasi
                    </span>

                    <span>:</span>

                    <span>

                        {{ $realization->realization_date
                            ?->locale('id')
                            ->translatedFormat('d F Y')
                            ?? '-' }}

                    </span>

                </div>

                <div class="rs-meta-row">

                    <span class="rs-meta-label">
                        Periode Proyek
                    </span>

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

                <div class="rs-meta-row">

                    <span class="rs-meta-label">
                        Referensi Transaksi
                    </span>

                    <span>:</span>

                    <span>

                        {{ $realization->reference_number
                            ?: '-' }}

                    </span>

                </div>

                <div class="rs-meta-row">

                    <span class="rs-meta-label">
                        Jumlah Rincian
                    </span>

                    <span>:</span>

                    <span>

                        {{ $realization->details->count() }}

                        rincian biaya

                    </span>

                </div>

                <div class="rs-meta-row">

                    <span class="rs-meta-label">
                        Status RAB
                    </span>

                    <span>:</span>

                    <span>

                        {{ ucfirst(
                            $realization->budget?->status
                            ?? '-'
                        ) }}

                        @if($realization->budget?->is_locked)

                            (Terkunci)

                        @endif

                    </span>

                </div>

            </div>

            {{-- TABEL RINCIAN REALISASI --}}

            <table class="rs-table">

                <colgroup>

                    <col style="width:4%">

                    <col style="width:29%">

                    <col style="width:16%">

                    <col style="width:9%">

                    <col style="width:9%">

                    <col style="width:16%">

                    <col style="width:17%">

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Komponen Biaya</th>

                        <th>Pembebanan Biaya</th>

                        <th>Volume</th>

                        <th>Satuan</th>

                        <th>Harga Satuan (Rp)</th>

                        <th>Total (Rp)</th>

                    </tr>

                </thead>

                <tbody>

                    @php
                        $categoryIndex = 0;
                        $rowNumber = 1;
                    @endphp

                    @foreach($categories as $category)

                        {{-- KATEGORI BIAYA --}}

                        <tr class="rs-category-row">

                            <td colspan="7">

                                {{ chr(65 + $categoryIndex++) }}.

                                {{ \Illuminate\Support\Str::upper(
                                    $category['label']
                                ) }}

                            </td>

                        </tr>

                        @forelse($category['details'] as $detail)

                            <tr>

                                <td class="rs-center">

                                    {{ $rowNumber++ }}

                                </td>

                                <td>

                                    <div class="rs-item-name">

                                        {{ $detail->item_label }}

                                    </div>

                                    <div class="rs-item-note">

                                        {{ $detail->work_component
                                            ?: (
                                                $detail->budgetDetail
                                                    ?->work_component
                                                ?? '-'
                                            ) }}

                                    </div>

                                    <div class="rs-source
                                        {{ $detail->is_unbudgeted
                                            ? 'rs-source-extra'
                                            : '' }}">

                                        {{ $detail->source_label }}

                                    </div>

                                </td>

                                <td>

                                    {{ $detail->allocation_label }}

                                </td>

                                <td class="rs-right">

                                    {{ $quantity(
                                        $detail->quantity
                                    ) }}

                                </td>

                                <td class="rs-center">

                                    {{ $detail->unit_label }}

                                </td>

                                <td class="rs-right">

                                    {{ number_format(
                                        (float) $detail->unit_price,
                                        2,
                                        ',',
                                        '.'
                                    ) }}

                                </td>

                                <td class="rs-right">

                                    {{ number_format(
                                        (float) $detail->total_amount,
                                        2,
                                        ',',
                                        '.'
                                    ) }}

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="7"
                                    class="rs-empty"
                                >

                                    Tidak terdapat realisasi
                                    pada kategori ini.

                                </td>

                            </tr>

                        @endforelse

                        {{-- SUBTOTAL KATEGORI --}}

                        <tr class="rs-subtotal">

                            <td colspan="6"
                                class="rs-right">

                                Subtotal

                                {{ $category['label'] }}

                            </td>

                            <td class="rs-right">

                                {{ number_format(
                                    $category['subtotal_cents']
                                        / 100,
                                    2,
                                    ',',
                                    '.'
                                ) }}

                            </td>

                        </tr>

                    @endforeach

                    {{-- GRAND TOTAL --}}

                    <tr class="rs-grand-total">

                        <td
                            colspan="6"
                            class="rs-right"
                        >

                            TOTAL RINCIAN REALISASI

                        </td>

                        <td class="rs-right">

                            {{ number_format(
                                $totalDetailCents / 100,
                                2,
                                ',',
                                '.'
                            ) }}

                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- RINGKASAN TOTAL --}}

            <table class="rs-total-summary">

                <tbody>

                    <tr>

                        <td>Biaya sesuai RAB</td>

                        <td>
                            {{ $money($budgetedCents) }}
                        </td>

                    </tr>

                    <tr>

                        <td>Biaya di luar RAB</td>

                        <td>
                            {{ $money($unbudgetedCents) }}
                        </td>

                    </tr>

                    <tr class="rs-final">

                        <td>Total Realisasi</td>

                        <td>
                            {{ $money($totalCents) }}
                        </td>

                    </tr>

                </tbody>

            </table>

            {{-- PERINGATAN KETIDAKSESUAIAN --}}

            @if(!$isBalanced)

                <div class="rs-paper-warning">

                    PERHATIAN:

                    Total rincian tidak sesuai dengan
                    total transaksi.

                    Selisih:

                    {{ $money($differenceCents) }}.

                    Dokumen memerlukan pemeriksaan.

                </div>

            @endif

            {{-- CATATAN TRANSAKSI --}}

            <div class="rs-notes">

                <strong>
                    Catatan Transaksi:
                </strong>

                <div class="rs-notes-content">{{ $realization->notes ?: '-' }}</div>

            </div>

            {{-- ALASAN BIAYA TAMBAHAN --}}

            @if($unbudgetedCount > 0)

                <div class="rs-extra-notes">

                    <strong>

                        Keterangan Biaya di Luar RAB

                    </strong>

                    @foreach(
                        $realization->details
                            ->filter(
                                fn ($detail) =>
                                    $detail->is_unbudgeted
                            )
                        as $detail
                    )

                        <div class="rs-extra-note">

                            <strong>

                                {{ $detail->item_label }}

                            </strong>

                            —

                            {{ $detail->cost_type_label }}

                            ({{ $detail->allocation_label }})

                            <div class="rs-extra-reason">{{ $detail->additional_reason ?: '-' }}</div>

                        </div>

                    @endforeach

                </div>

            @endif

            {{-- PETUGAS PENCATATAN --}}

            <div class="rs-signatures">

                <div class="rs-signature">

                    <div>
                        Dicatat oleh,
                    </div>

                    <div class="rs-signature-space"></div>

                    <div class="rs-signature-name">

                        {{ $realization->recorder?->name
                            ?? 'Petugas Pencatatan' }}

                    </div>

                    <div style="margin-top:5px">

                        Petugas Pencatatan Realisasi

                    </div>

                </div>

            </div>

            {{-- FOOTER DOKUMEN --}}

            <div class="rs-footer">

                Dokumen ini merupakan catatan biaya
                aktual pembangunan pada sistem PROVESTA.

                Dokumen ini bukan bukti pembayaran,
                persetujuan tambahan anggaran, maupun
                bukti posting jurnal akuntansi.

                <br>

                Nomor dokumen:
                {{ $realization->realization_number }}

            </div>

        </article>

    </div>

</div>

@endsection