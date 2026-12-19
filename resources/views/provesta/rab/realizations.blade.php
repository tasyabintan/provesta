@extends('provesta.layout')

@section('title', 'Realisasi Biaya Pembangunan')

@section('content')

@php
    $money = fn ($cents) =>
        \App\Support\DisplayMoney::idr(
            \App\Support\DecimalAmount::format(
                abs((int) $cents)
            )
        );
@endphp

<style>
    .rc-page {
        --rc-navy: #162032;
        --rc-pink: #D5A6A5;
        --rc-muted: #64748b;
        --rc-border: #e2e8f0;
        --rc-red: #b91c1c;
        --rc-green: #15803d;
    }

    .rc-page * {
        box-sizing: border-box;
    }

    .rc-page .rc-heading {
        font-size: 27px;
        font-weight: 750;
        color: var(--rc-navy);
        margin: 0 0 6px;
    }

    .rc-page .rc-lead {
        color: var(--rc-muted);
        font-size: 14px;
        margin: 0 0 24px;
        line-height: 1.6;
    }

    .rc-page .rc-panel {
        background: #fff;
        border: 1px solid var(--rc-border);
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 22px;
    }

    .rc-page .rc-panel-head {
        background: var(--rc-navy);
        padding: 18px 22px;
        color: #fff;
        display: flex;
        align-items: center;
        gap: 13px;
    }

    .rc-page .rc-panel-head h2 {
        color: #fff;
        font-size: 16px;
        font-weight: 650;
        margin: 0;
    }

    .rc-page .rc-panel-head p {
        color: #cbd5e1;
        font-size: 12px;
        margin: 4px 0 0;
        line-height: 1.5;
    }

    .rc-page .rc-icon {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border-radius: 9px;
        background: rgba(255,255,255,.1);
        color: var(--rc-pink);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .rc-page .rc-icon svg {
        width: 21px;
        height: 21px;
    }

    .rc-page .rc-body {
        padding: 24px;
    }

    .rc-page .rc-grid {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 18px;
    }

    .rc-page .rc-full {
        grid-column: 1 / -1;
    }

    .rc-page label {
        display: block;
        color: var(--rc-navy);
        font-weight: 600;
        font-size: 13px;
        margin: 0;
    }

    .rc-page input,
    .rc-page select,
    .rc-page textarea {
        width: 100%;
        min-width: 0;
        min-height: 42px;
        margin-top: 7px;
        border: 1px solid #d5dce5;
        border-radius: 7px;
        padding: 10px 12px;
        background: #fff;
        color: var(--rc-navy);
        font-size: 13px;
        font-family: inherit;
    }

    .rc-page input:focus,
    .rc-page select:focus,
    .rc-page textarea:focus {
        outline: none;
        border-color: var(--rc-pink);
        box-shadow: 0 0 0 3px rgba(213,166,165,.18);
    }

    .rc-page input[readonly] {
        background: #f1f5f9;
    }

    .rc-page textarea {
        resize: vertical;
        min-height: 85px;
    }

    .rc-page .rc-required {
        color: #b45353;
    }

    .rc-page .rc-help {
        color: var(--rc-muted);
        font-size: 12px;
        line-height: 1.6;
        margin-top: 6px;
    }

    .rc-page .rc-stats {
        display: grid;
        grid-template-columns: repeat(4,minmax(0,1fr));
        gap: 16px;
        margin-bottom: 22px;
    }

    .rc-page .rc-stat {
        background: #fff;
        border: 1px solid var(--rc-border);
        border-radius: 11px;
        padding: 19px;
    }

    .rc-page .rc-stat-label {
        color: var(--rc-muted);
        font-size: 12px;
        margin-bottom: 9px;
    }

    .rc-page .rc-stat-value {
        color: var(--rc-navy);
        font-size: clamp(16px,1.5vw,23px);
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .rc-page .rc-stat-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #f5e8e8;
        color: var(--rc-navy);
        display: grid;
        place-items: center;
        margin-bottom: 13px;
    }

    .rc-page .rc-stat-icon svg {
        width: 19px;
        height: 19px;
    }

    .rc-page .rc-red {
        color: var(--rc-red) !important;
    }

    .rc-page .rc-green {
        color: var(--rc-green) !important;
    }

    .rc-page .rc-category {
        padding: 14px 0;
        border-bottom: 1px solid #edf0f4;
    }

    .rc-page .rc-category:first-child {
        padding-top: 0;
    }

    .rc-page .rc-category:last-child {
        border-bottom: 0;
    }

    .rc-page .rc-flex {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .rc-page .rc-category-name {
        font-size: 13px;
        font-weight: 650;
        color: var(--rc-navy);
    }

    .rc-page .rc-progress {
        height: 9px;
        background: #e8edf3;
        border-radius: 20px;
        overflow: hidden;
        margin: 10px 0;
    }

    .rc-page .rc-progress-fill {
        height: 100%;
        background: var(--rc-navy);
        border-radius: 20px;
    }

    .rc-page .rc-progress-fill.over {
        background: #c65a5a;
    }

    .rc-page .rc-small {
        font-size: 12px;
        color: var(--rc-muted);
        line-height: 1.6;
    }

    .rc-page .rc-alert {
        border: 1px solid #e2e8f0;
        border-left: 4px solid #64748b;
        border-radius: 7px;
        padding: 13px 16px;
        background: #f8fafc;
        font-size: 13px;
        line-height: 1.7;
        margin: 16px 0;
    }

    .rc-page .rc-alert.success {
        background: #f0fdf4;
        border-color: #bbf7d0;
        border-left-color: #15803d;
        color: #166534;
    }

    .rc-page .rc-alert.warning {
        background: #fffbeb;
        border-color: #fde68a;
        border-left-color: #d97706;
        color: #92400e;
    }

    .rc-page .rc-alert.danger {
        background: #fef2f2;
        border-color: #fecaca;
        border-left-color: #b91c1c;
        color: #991b1b;
    }

    .rc-page .rc-section-title {
        font-size: 11px;
        letter-spacing: 1.1px;
        font-weight: 750;
        color: var(--rc-muted);
        margin: 0 0 16px;
    }

    .rc-page .rc-divider {
        border: 0;
        border-top: 1px solid var(--rc-border);
        margin: 23px 0;
    }

    .rc-page .rc-line {
        border: 1px solid var(--rc-border);
        border-radius: 10px;
        padding: 18px;
        margin-bottom: 14px;
    }

    .rc-page .rc-line-title {
        font-weight: 700;
        font-size: 14px;
        color: var(--rc-navy);
    }

    .rc-page .rc-line-heading {
        padding-bottom: 15px;
        margin-bottom: 15px;
        border-bottom: 1px solid #edf0f4;
    }

    .rc-page .rc-info {
        background: #f5f7fa;
        border: 1px solid #e5eaf0;
        padding: 14px;
        border-radius: 8px;
        font-size: 13px;
        line-height: 1.7;
    }

    .rc-page .rc-info strong {
        color: var(--rc-navy);
    }

    .rc-page .rc-line-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px solid var(--rc-border);
        margin-top: 17px;
        padding-top: 15px;
        gap: 12px;
    }

    .rc-page .rc-line-total strong {
        color: var(--rc-navy);
        font-size: 17px;
    }

    .rc-page .rc-btn {
        border: 0;
        border-radius: 7px;
        padding: 11px 17px;
        cursor: pointer;
        font-family: inherit;
        font-size: 13px;
        font-weight: 650;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
    }

    .rc-page .rc-btn-primary {
        background: var(--rc-navy);
        color: #fff;
    }

    .rc-page .rc-btn-secondary {
        background: #fff;
        color: var(--rc-navy);
        border: 1px solid #d5dce5;
    }

    .rc-page .rc-btn-add {
        width: 100%;
        background: #f8fafc;
        color: var(--rc-navy);
        border: 1px dashed #94a3b8;
        margin-top: 3px;
    }

    .rc-page .rc-btn-danger {
        color: #b91c1c;
        background: #fff1f2;
        padding: 7px 11px;
    }

    .rc-page .rc-btn:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .rc-page .rc-total-box {
        border-radius: 9px;
        background: #f3f5f8;
        padding: 19px;
        margin: 20px 0;
    }

    .rc-page .rc-total-value {
        font-size: 24px;
        color: var(--rc-navy);
        font-weight: 750;
    }

    .rc-page .rc-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        flex-wrap: wrap;
    }

    .rc-page .rc-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .rc-page .rc-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .rc-page .rc-table th {
        background: #f1f4f8;
        color: var(--rc-navy);
        font-weight: 650;
        text-align: left;
        padding: 13px 14px;
        white-space: nowrap;
    }

    .rc-page .rc-table td {
        padding: 14px;
        border-bottom: 1px solid #edf0f4;
        vertical-align: top;
    }

    .rc-page .rc-table tr:last-child td {
        border-bottom: 0;
    }

    .rc-page .rc-tag {
        display: inline-block;
        background: #eef2f6;
        color: #334155;
        padding: 5px 9px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 650;
    }

    .rc-page .rc-tag-approved {
        color: #166534;
        background: #dcfce7;
    }

    .rc-page .rc-tag-extra {
        color: #92400e;
        background: #fef3c7;
    }

    .rc-page .rc-link {
        font-size: 12px;
        font-weight: 650;
        color: #2855a2;
        text-decoration: none;
    }

    .rc-page .rc-empty {
        color: var(--rc-muted);
        text-align: center;
        padding: 28px;
        font-size: 13px;
    }

    .rc-page .rc-pagination {
        margin-top: 20px;
    }

    .rc-page .rc-hidden,
    .rc-page [hidden] {
        display: none !important;
    }

    @media (max-width: 1100px) {
        .rc-page .rc-stats {
            grid-template-columns: repeat(2,minmax(0,1fr));
        }
    }

    @media (max-width: 640px) {
        .rc-page .rc-grid {
            grid-template-columns: 1fr;
        }

        .rc-page .rc-stats {
            gap: 10px;
        }

        .rc-page .rc-stat {
            padding: 13px;
        }

        .rc-page .rc-body {
            padding: 16px;
        }

        .rc-page .rc-panel-head {
            padding: 15px;
        }

        .rc-page .rc-line {
            padding: 13px;
        }

        .rc-page .rc-heading {
            font-size: 23px;
        }
    }
</style>

<div class="rc-page">

    {{-- JUDUL HALAMAN --}}

    <h1 class="rc-heading">
        Realisasi Biaya Pembangunan
    </h1>

    <p class="rc-lead">
        Pencatatan biaya aktual dan monitoring penggunaan
        anggaran proyek pembangunan.
    </p>

    {{-- VALIDASI ERROR --}}

    @if($errors->any())
        <div class="rc-alert danger">
            <strong>
                Data realisasi belum dapat disimpan.
            </strong>

            <ul style="margin:8px 0 0;padding-left:20px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- PEMILIHAN PROYEK --}}

    <section class="rc-panel">
        <div class="rc-body">

            <form method="GET"
                  action="{{ route('provesta.rab.realizations') }}">

                <div class="rc-grid">

                    <label class="rc-full">

                        Proyek Pembangunan

                        <select name="budget_id"
                                onchange="this.form.submit()">

                            @if($approvedBudgets->isEmpty())
                                <option value="">
                                    Belum tersedia RAB Approved
                                </option>
                            @endif

                            @foreach($approvedBudgets as $item)

                                <option
                                    value="{{ $item->id }}"
                                    @selected(
                                        $selectedBudgetId == $item->id
                                    )
                                >

                                    {{ $item->budget_number }}
                                    —
                                    {{ $item->project?->project_name
                                        ?? 'Proyek Pembangunan' }}

                                </option>

                            @endforeach

                        </select>
                    </label>

                </div>

            </form>

            @if($selectedBudget)

                <div class="rc-flex"
                     style="margin-top:16px">

                    <div>

                        <span class="rc-tag rc-tag-approved">
                            Approved
                        </span>

                        <span class="rc-small"
                              style="margin-left:7px">

                            {{ $selectedBudget->project?->units
                                ->pluck('code')
                                ->implode(', ') }}

                        </span>

                    </div>

                    <a class="rc-link"
                       href="{{ route(
                           'provesta.rab.show',
                           $selectedBudget
                       ) }}">

                        Lihat RAB awal →

                    </a>

                </div>

            @endif

        </div>
    </section>

    @if($selectedBudget)

        {{-- RINGKASAN PROYEK --}}

        <div class="rc-stats">

            <div class="rc-stat">

                <div class="rc-stat-icon">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8">

                        <rect x="3" y="5"
                              width="18" height="15"
                              rx="3"/>

                        <path d="M3 9h18M16 14h2"/>

                    </svg>

                </div>

                <div class="rc-stat-label">
                    Total Anggaran RAB
                </div>

                <div class="rc-stat-value">
                    {{ $money($budgetCents) }}
                </div>

            </div>

            <div class="rc-stat">

                <div class="rc-stat-icon">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8">

                        <path d="M5 3h14v18l-3-2-4 2-4-2-3 2z"/>
                        <path d="M8 8h8M8 12h8M8 16h5"/>

                    </svg>

                </div>

                <div class="rc-stat-label">
                    Total Realisasi
                </div>

                <div class="rc-stat-value">
                    {{ $money($actualCents) }}
                </div>

            </div>

            <div class="rc-stat">

                <div class="rc-stat-icon">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8">

                        <ellipse cx="12" cy="6"
                                 rx="8" ry="3"/>

                        <path d="M4 6v5c0 4 16 4 16 0V6"/>
                        <path d="M4 11v5c0 4 16 4 16 0v-5"/>

                    </svg>

                </div>

                <div class="rc-stat-label">

                    {{ $isOverBudget
                        ? 'Kelebihan Biaya'
                        : 'Sisa Anggaran' }}

                </div>

                <div class="rc-stat-value
                    {{ $isOverBudget ? 'rc-red' : '' }}">

                    {{ $money(abs($remainingCents)) }}

                </div>

            </div>

            <div class="rc-stat">

                <div class="rc-stat-icon">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8">

                        <path d="M11 3v10h10"/>
                        <path d="M21 13A9 9 0 1 1 11 3"/>
                        <path d="M14 3a8 8 0 0 1 7 7h-7z"/>

                    </svg>

                </div>

                <div class="rc-stat-label">
                    Pemakaian Anggaran
                </div>

                <div class="rc-stat-value
                    {{ $isOverBudget ? 'rc-red' : '' }}">

                    {{ $usagePercentage === null
                        ? 'Tanpa RAB'
                        : number_format(
                            $usagePercentage,
                            2,
                            ',',
                            '.'
                        ).'%' }}

                </div>

            </div>

        </div>

        {{-- MONITORING ANGGARAN --}}

        <section class="rc-panel">

            <div class="rc-panel-head">

                <div class="rc-icon">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8">

                        <path d="M4 19V5M4 19h17"/>
                        <path d="M8 16v-4M13 16V8M18 16V4"/>

                    </svg>

                </div>

                <div>

                    <h2>Monitoring Anggaran Proyek</h2>

                    <p>
                        Perbandingan anggaran awal dengan
                        biaya aktual pembangunan.
                    </p>

                </div>

            </div>

            <div class="rc-body">

                @foreach($categorySummary as $category)

                    @php

                        $progress = $category['percentage']
                            === null
                                ? 100
                                : min(
                                    100,
                                    max(
                                        0,
                                        $category['percentage']
                                    )
                                );

                    @endphp

                    <div class="rc-category">

                        <div class="rc-flex">

                            <span class="rc-category-name">

                                {{ $category['label'] }}

                            </span>

                            <strong class="
                                {{ $category['is_over_budget']
                                    ? 'rc-red'
                                    : 'rc-small' }}
                            ">

                                @if($category['percentage'] === null)

                                    Di luar anggaran

                                @else

                                    {{ number_format(
                                        $category['percentage'],
                                        2,
                                        ',',
                                        '.'
                                    ) }}%

                                @endif

                            </strong>

                        </div>

                        <div class="rc-progress">

                            <div
                                class="rc-progress-fill
                                    {{ $category['is_over_budget']
                                        ? 'over'
                                        : '' }}"

                                style="width:{{ $progress }}%">
                            </div>

                        </div>

                        <div class="rc-flex rc-small">

                            <span>
                                Aktual:
                                {{ $money(
                                    $category['actual_cents']
                                ) }}
                            </span>

                            <span>
                                RAB:
                                {{ $money(
                                    $category['budget_cents']
                                ) }}
                            </span>

                        </div>

                        @if($category['is_over_budget'])

                            <div class="rc-small rc-red"
                                 style="margin-top:6px">

                                Melebihi anggaran kategori sebesar

                                {{ $money(
                                    abs(
                                        $category[
                                            'difference_cents'
                                        ]
                                    )
                                ) }}.

                            </div>

                        @endif

                    </div>

                @endforeach

                <hr class="rc-divider">

                <div class="rc-grid">

                    <div>

                        <div class="rc-small">
                            Biaya di Luar RAB
                        </div>

                        <strong style="font-size:20px">

                            {{ $money($unbudgetedCents) }}

                        </strong>

                    </div>

                    <div>

                        <div class="rc-small">
                            Jumlah Rincian di Luar RAB
                        </div>

                        <strong style="font-size:20px">

                            {{ $unbudgetedCount }}

                        </strong>

                    </div>

                </div>

                @if($isOverBudget)

                    <div class="rc-alert danger">

                        <strong>
                            Total realisasi melebihi RAB.
                        </strong>

                        <br>

                        Kelebihan biaya sebesar
                        {{ $money($overBudgetCents) }}.

                        RAB awal tetap terkunci.

                        Biaya aktual tetap dicatat,
                        tetapi persetujuan tambahan anggaran
                        belum tersedia pada sistem.

                    </div>

                @else

                    <div class="rc-alert success">

                        Total realisasi tercatat masih berada
                        dalam batas anggaran RAB.

                        Sisa anggaran belum memperhitungkan
                        seluruh komitmen biaya yang belum
                        direalisasikan.

                    </div>

                @endif

                <div class="rc-actions">

                    <a class="rc-btn rc-btn-secondary"
                       href="{{ route(
                           'provesta.rab.variance',
                           $selectedBudget
                       ) }}">

                        Lihat Laporan Penyimpangan →

                    </a>

                </div>

            </div>

        </section>

    @endif

    {{-- FORM REALISASI --}}

    @if($canManage && $selectedBudget)

        <section class="rc-panel">

            <div class="rc-panel-head">

                <div class="rc-icon">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8">

                        <rect x="5" y="4"
                              width="14" height="17"
                              rx="2"/>

                        <path d="M9 4V2h6v2M8 10h8M8 14h8M8 18h5"/>

                    </svg>

                </div>

                <div>

                    <h2>Catat Realisasi Biaya</h2>

                    <p>
                        Masukkan biaya pembangunan yang
                        benar-benar telah terjadi.
                    </p>

                </div>

            </div>

            <div class="rc-body">

                <form
                    method="POST"
                    action="{{ route(
                        'provesta.rab.realizations.store'
                    ) }}"
                    id="rc-form"
                >

                    @csrf

                    <input type="hidden"
                           name="budget_id"
                           value="{{ $selectedBudgetId }}">

                    <div class="rc-section-title">
                        INFORMASI TRANSAKSI
                    </div>

                    <div class="rc-grid">

                        <label>

                            Tanggal Realisasi
                            <span class="rc-required">*</span>

                            <input
                                type="date"
                                name="realization_date"
                                value="{{ old(
                                    'realization_date',
                                    now()->toDateString()
                                ) }}"
                                max="{{ now()->toDateString() }}"
                                required
                            >

                        </label>

                        <label>

                            Referensi Transaksi

                            <input
                                type="text"
                                name="reference_number" required
                                minlenght="10"
                                maxlength="15"
                                value="{{ old(
                                    'reference_number'
                                ) }}"
                                placeholder="Nomor invoice / bukti transaksi"
                            >

                        </label>

                        <label class="rc-full">

                            Catatan Transaksi

                            <textarea
                                name="notes"
                                maxlength="80"
                                placeholder="Keterangan biaya pembangunan..."
                            >{{ old('notes') }}</textarea>

                        </label>

                    </div>

                    <hr class="rc-divider">

                    <div class="rc-section-title">
                        RINCIAN BIAYA AKTUAL
                    </div>

                    {{-- RINCIAN DINAMIS --}}

                    <div id="rc-lines"></div>

                    <button
                        type="button"
                        class="rc-btn rc-btn-add"
                        id="rc-add-line"
                    >

                        + Tambah Rincian Biaya

                    </button>

                    {{-- TOTAL TRANSAKSI --}}

                    <div class="rc-total-box">

                        <div class="rc-flex">

                            <span class="rc-category-name">
                                Total Transaksi
                            </span>

                            <span
                                class="rc-total-value"
                                id="rc-grand-total"
                            >

                                Rp0

                            </span>

                        </div>

                    </div>

                    <div class="rc-alert rc-hidden"
                         id="rc-projection">
                    </div>

                    <div class="rc-alert">

                        <strong>Catatan:</strong>

                        Realisasi merupakan pencatatan
                        biaya aktual.

                        Realisasi biaya yang berhasil disimpan
                        akan menghasilkan jurnal otomatis.
                        Harga material mengikuti biaya perolehan
                        dari pembelian yang dipilih.
                        Biaya nonmaterial menggunakan metode
                        pembayaran yang dicatat Accounting.
                        Pencatatan biaya melebihi anggaran bukan
                        persetujuan tambahan anggaran dari Owner.

                    </div>

                    <div class="rc-actions">

                        <button
                            type="submit"
                            class="rc-btn rc-btn-primary"
                            id="rc-submit"
                        >

                            Simpan Realisasi &amp; Posting Jurnal

                        </button>

                    </div>

                </form>

            </div>

        </section>

    @elseif($canManage)

        <div class="rc-alert warning">

            Belum tersedia RAB yang telah disetujui Owner.

            Realisasi dapat dicatat setelah RAB Approved.

        </div>

    @endif

    {{-- RIWAYAT REALISASI --}}

    <section class="rc-panel">

        <div class="rc-panel-head">

            <div class="rc-icon">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8">

                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 7v5l4 2"/>

                </svg>

            </div>

            <div>

                <h2>Riwayat Realisasi Biaya</h2>

                <p>
                    Daftar transaksi biaya aktual
                    yang telah dicatat.
                </p>

            </div>

        </div>

        <div class="rc-body">

            <div class="rc-table-wrap">

                <table class="rc-table">

                    <thead>

                        <tr>

                            <th>Nomor Realisasi</th>

                            <th>Proyek Pembangunan</th>

                            <th>Tanggal</th>

                            <th>Rincian Biaya</th>

                            <th>Referensi</th>

                            <th>Total Realisasi</th>

                            <th>Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($records as $record)

                            <tr>

                                <td>

                                    <strong>
                                        {{ $record->realization_number }}
                                    </strong>

                                    <div class="rc-small">

                                        {{ $record->budget?->budget_number }}

                                    </div>

                                </td>

                                <td>

                                    <strong>

                                        {{ $record->project_name }}

                                    </strong>

                                    <div class="rc-small">

                                        {{ $record->project_unit_codes }}

                                    </div>

                                </td>

                                <td style="white-space:nowrap">

                                    {{ $record->realization_date
                                        ?->format('d/m/Y') }}

                                </td>

                                <td>

                                    {{ $record->details->count() }}
                                    rincian

                                    @foreach(
                                        $record->details->take(2)
                                        as $line
                                    )

                                        <div class="rc-small">

                                            {{ $line->item_label }}

                                        </div>

                                    @endforeach

                                    @if($record->details->count() > 2)

                                        <div class="rc-small">

                                            +{{ $record->details->count() - 2 }}
                                            rincian lainnya

                                        </div>

                                    @endif

                                    @if($record->has_unbudgeted_costs)

                                        <span
                                            class="rc-tag rc-tag-extra"
                                            style="margin-top:6px"
                                        >

                                            Di Luar RAB

                                        </span>

                                    @endif

                                </td>

                                <td>

                                    {{ $record->reference_number ?: '-' }}

                                </td>

                                <td style="white-space:nowrap">

                                    <strong>

                                        {{ \App\Support\DisplayMoney::idr(
                                            $record->total_amount
                                        ) }}

                                    </strong>

                                </td>

                                <td>

                                    <a class="rc-link"
                                       href="{{ route(
                                           'provesta.rev7.realizations.show',
                                           $record
                                       ) }}">

                                        Lihat Detail

                                    </a>

                                    <div style="margin-top:7px">

                                        <a class="rc-link"
                                           href="{{ route(
                                               'provesta.rab.variance',
                                               $record->budget_id
                                           ) }}">

                                            Perbandingan

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="7"
                                    class="rc-empty">

                                    Belum ada transaksi
                                    Realisasi Biaya.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="rc-pagination">

                {{ $records->links() }}

            </div>

        </div>

    </section>

</div>

@if($canManage && $selectedBudget)

{{-- DATA JAVASCRIPT --}}

<script>
(() => {

    const budgetId =
        {{ (int) $selectedBudgetId }};

    const componentMap =
        {{ \Illuminate\Support\Js::from(
            $componentMap
        ) }};

    const projectUnitMap =
        {{ \Illuminate\Support\Js::from(
            $projectUnitMap
        ) }};

    const materials =
        {{ \Illuminate\Support\Js::from(
            $materialMap
        ) }};

    const costTypes =
        {{ \Illuminate\Support\Js::from(
            $costTypes
        ) }};

    const actualByDetail =
        {{ \Illuminate\Support\Js::from(
            $actualByDetail
        ) }};

    const oldDetails =
        {{ \Illuminate\Support\Js::from(
            old('details', [])
        ) }};

    const budgetCents = BigInt(
        '{{ $budgetCents }}'
    );

    const actualCents = BigInt(
        '{{ $actualCents }}'
    );

    const components =
        componentMap[budgetId] || [];

    const projectUnits =
        projectUnitMap[budgetId] || [];

    const container =
        document.getElementById('rc-lines');

    const addButton =
        document.getElementById('rc-add-line');

    const grandTotal =
        document.getElementById('rc-grand-total');

    const projection =
        document.getElementById('rc-projection');

    const form =
        document.getElementById('rc-form');

    const submitButton =
        document.getElementById('rc-submit');

    const purchaseMaterials =
        {{ \Illuminate\Support\Js::from($purchaseMaterialMap ?? []) }};

    form.querySelector('[name="realization_date"]')
        .addEventListener('change', updateTotals);

    let nextIndex = 0;

    /*
    |--------------------------------------------------------------------------
    | FORMAT NOMINAL
    |--------------------------------------------------------------------------
    */

    function formatCents(cents) {

        const negative = cents < 0n;

        const absolute =
            negative ? -cents : cents;

        const whole = absolute / 100n;

        const fraction = absolute % 100n;

        return (negative ? '-' : '')
            + 'Rp'
            + whole.toLocaleString('id-ID')
            + (
                fraction > 0n
                    ? ',' + String(fraction).padStart(2, '0')
                    : ''
            );
    }

    function decimalInteger(value, scale) {

        const raw = String(value || '').trim();

        const parts = raw.split('.');

        if (
            !/^\d+$/.test(parts[0])
            || parts.length > 2
            || (
                parts[1] !== undefined
                && (
                    !/^\d+$/.test(parts[1])
                    || parts[1].length > scale
                )
            )
        ) {
            return 0n;
        }

        return BigInt(parts[0]) * (10n ** BigInt(scale))
            + BigInt(
                (parts[1] || '').padEnd(scale, '0')
            );
    }

    function calculateLine(row) {

        const quantity = row.querySelector(
            '[data-field="quantity"]'
        ).value;

        const price = row.querySelector(
            '[data-field="unit_price"]'
        ).value;

        const qtyMilli =
            decimalInteger(quantity, 3);

        const priceCents =
            decimalInteger(price, 2);

        const total =
            (qtyMilli * priceCents + 500n)
            / 1000n;

        row.querySelector(
            '[data-role="subtotal"]'
        ).textContent = formatCents(total);

        return total;
    }

    /*
    |--------------------------------------------------------------------------
    | UTILITAS FORM
    |--------------------------------------------------------------------------
    */

    function field(row, name) {

        return row.querySelector(
            `[data-field="${name}"]`
        );
    }

    function fillSelect(
        select,
        options,
        placeholder,
        selectedValue = ''
    ) {

        select.replaceChildren(
            new Option(placeholder, '')
        );

        options.forEach(item => {

            select.add(
                new Option(
                    item.label,
                    String(item.value)
                )
            );
        });

        select.value =
            selectedValue == null
                ? ''
                : String(selectedValue);
    }

    function toggleGroup(
        row,
        groupName,
        visible
    ) {

        const group = row.querySelector(
            `[data-group="${groupName}"]`
        );

        if (!group) return;

        group.hidden = !visible;

        group.querySelectorAll(
            'input, select, textarea'
        ).forEach(element => {

            element.disabled = !visible;

            element.required =
                visible
                && element.dataset.required === '1';
        });
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMASI KOMPONEN RAB
    |--------------------------------------------------------------------------
    */

    function refreshBudgetInfo(row) {

        const component = components.find(
            item =>
                String(item.id)
                === field(
                    row,
                    'budget_detail_id'
                ).value
        );

        const info = row.querySelector(
            '[data-role="budget-info"]'
        );

        info.replaceChildren();

        if (!component) {

            info.textContent =
                'Pilih komponen RAB terlebih dahulu.';

            return;
        }

        const actual =
            actualByDetail[component.id]
            || {};

        const plannedQuantity =
            Number(component.quantity || 0);

        const usedQuantity =
            Number(actual.quantity || 0);

        const remainingQuantity =
            plannedQuantity - usedQuantity;

        const lines = [

            [
                'Kategori biaya',
                component.cost_type_label
            ],

            [
                'Pembebanan',
                component.allocation_label
            ],

            [
                'Volume RAB',
                plannedQuantity.toLocaleString(
                    'id-ID',
                    { maximumFractionDigits: 3 }
                ) + ' ' + component.unit_name
            ],

            [
                'Volume terealisasi',
                usedQuantity.toLocaleString(
                    'id-ID',
                    { maximumFractionDigits: 3 }
                ) + ' ' + component.unit_name
            ],

            [
                'Sisa volume RAB',
                remainingQuantity.toLocaleString(
                    'id-ID',
                    { maximumFractionDigits: 3 }
                ) + ' ' + component.unit_name
            ],

            [
                'Harga RAB',
                formatCents(
                    decimalInteger(
                        component.unit_price,
                        2
                    )
                )
            ]

        ];

        const grid = document.createElement('div');

        grid.className = 'rc-grid';

        lines.forEach(([label, value]) => {

            const cell =
                document.createElement('div');

            const caption =
                document.createElement('div');

            caption.className = 'rc-small';

            caption.textContent = label;

            const content =
                document.createElement('strong');

            content.textContent = value;

            cell.append(caption, content);

            grid.append(cell);
        });

        info.append(grid);

        const qtyLabel =
            row.querySelector(
                '[data-role="quantity-unit"]'
            );

        qtyLabel.textContent =
            '(' + component.unit_name + ')';
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMASI MATERIAL TAMBAHAN
    |--------------------------------------------------------------------------
    */

    function refreshMaterialInfo(row) {

        const material = materials.find(
            item =>
                String(item.id)
                === field(row, 'material_id').value
        );

        const info = row.querySelector(
            '[data-role="material-info"]'
        );

        const qtyLabel = row.querySelector(
            '[data-role="quantity-unit"]'
        );

        if (!material) {

            info.textContent =
                'Pilih material dari Data Material.';

            qtyLabel.textContent = '';

            return;
        }

        info.textContent =
            'Satuan: '
            + material.unit_name
            + ' | Harga acuan: '
            + formatCents(
                decimalInteger(
                    material.reference_price,
                    2
                )
            )
            + '. Gunakan harga aktual transaksi.';

        qtyLabel.textContent =
            '(' + material.unit_name + ')';
    }

    /*
    |--------------------------------------------------------------------------
    | SWITCH SUMBER BIAYA
    |--------------------------------------------------------------------------
    */

    function refreshSource(row) {

        const source =
            field(row, 'source_type').value;

        const isBudgeted =
            source === 'budgeted';

        const isMaterial =
            field(row, 'cost_type').value
            === 'material';

        toggleGroup(
            row,
            'budgeted',
            isBudgeted
        );

        toggleGroup(
            row,
            'unbudgeted-common',
            !isBudgeted
        );

        toggleGroup(
            row,
            'unbudgeted-material',
            !isBudgeted && isMaterial
        );

        toggleGroup(
            row,
            'unbudgeted-other',
            !isBudgeted && !isMaterial
        );

        row.querySelector(
            '[data-role="quantity-unit"]'
        ).textContent = '';

        if (isBudgeted) {

            refreshBudgetInfo(row);

        } else if (isMaterial) {

            refreshMaterialInfo(row);

        } else {

            const unitName =
                field(row, 'unit_name').value;

            row.querySelector(
                '[data-role="quantity-unit"]'
            ).textContent =
                unitName
                    ? '(' + unitName + ')'
                    : '';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH RINCIAN BIAYA
    |--------------------------------------------------------------------------
    */

    function refreshAccounting(row) {

        const source = field(row, 'source_type').value;

        const component = components.find(item =>
            String(item.id) === field(row, 'budget_detail_id').value
        );

        const costType = source === 'budgeted'
            ? component?.cost_type
            : field(row, 'cost_type').value;

        const materialId = source === 'budgeted'
            ? component?.material_id
            : field(row, 'material_id').value;

        const isMaterial = costType === 'material';

        const isNonMaterial = Boolean(costType) && !isMaterial;

        toggleGroup(row, 'accounting-material', isMaterial);
        toggleGroup(row, 'accounting-nonmaterial', isNonMaterial);

        const price = field(row, 'unit_price');

        const purchaseSelect =
            field(row, 'material_purchase_detail_id');

        const purchaseInfo = row.querySelector(
            '[data-role="purchase-info"]'
        );

        if (!isMaterial) {

            if (row.dataset.materialPricing === '1') {
                price.value = '';
            }

            row.dataset.materialPricing = '0';

            price.readOnly = false;

            purchaseSelect.value = '';

            return;
        }

        row.dataset.materialPricing = '1';

        price.readOnly = true;

        const realizationDate =
            form.querySelector('[name="realization_date"]').value;

        const eligiblePurchases = purchaseMaterials.filter(item =>
            String(item.material_id) === String(materialId)
            && item.purchase_date <= realizationDate
        );

        const selectedId =
            purchaseSelect.value
            || row.dataset.initialPurchase
            || '';

        fillSelect(
            purchaseSelect,

            eligiblePurchases.map(item => ({
                value: item.id,

                label:
                    item.purchase_number
                    + ' - '
                    + item.material_name
                    + ' | Sisa: '
                    + item.remaining_quantity
                    + ' '
                    + item.unit_name
                    + ' | '
                    + formatCents(decimalInteger(item.unit_price, 2))
            })),

            'Pilih pembelian material',

            selectedId
        );

        delete row.dataset.initialPurchase;

        const selectedPurchase = eligiblePurchases.find(item =>
            String(item.id) === purchaseSelect.value
        );

        field(row, 'payment_method').value = '';

        field(row, 'capitalization_confirmed').checked = false;

        if (!selectedPurchase) {

            price.value = '';

            purchaseInfo.textContent = eligiblePurchases.length
                ? 'Pilih sumber pembelian untuk menentukan harga aktual.'
                : 'Tidak tersedia pembelian yang sudah diposting, sesuai tanggal, dan memiliki sisa material. Periksa Pembelian Material atau rekonsiliasi transaksi historis.';

            return;
        }

        price.value = selectedPurchase.unit_price;

        purchaseInfo.textContent =
            'Pembelian: '
            + selectedPurchase.purchase_number
            + ' | Tanggal: '
            + selectedPurchase.purchase_date
            + ' | Sisa: '
            + selectedPurchase.remaining_quantity
            + ' '
            + selectedPurchase.unit_name
            + ' | Harga perolehan: '
            + formatCents(
                decimalInteger(selectedPurchase.unit_price, 2)
            );
    }

    function addLine(initial = {}) {

        if (
            container.querySelectorAll('.rc-line').length
            >= 100
        ) {
            return;
        }

        const index = nextIndex++;

        const row = document.createElement('div');

        row.className = 'rc-line';

        row.innerHTML = `

            <div class="rc-line-heading rc-flex">

                <span class="rc-line-title"
                      data-role="line-title">
                    Rincian Biaya
                </span>

                <button
                    type="button"
                    class="rc-btn rc-btn-danger"
                    data-role="remove-line"
                >
                    Hapus
                </button>

            </div>

            <div class="rc-grid">

                <label class="rc-full">

                    Sumber Komponen Biaya
                    <span class="rc-required">*</span>

                    <select
                        data-field="source_type"
                        required
                    >

                        <option value="budgeted">
                            Komponen sesuai RAB
                        </option>

                        <option value="unbudgeted">
                            Komponen tambahan di luar RAB
                        </option>

                    </select>

                </label>

                <div
                    class="rc-full rc-grid"
                    data-group="budgeted"
                >

                    <label class="rc-full">

                        Komponen RAB
                        <span class="rc-required">*</span>

                        <select
                            data-field="budget_detail_id"
                            data-required="1"
                        ></select>

                    </label>

                    <div class="rc-full rc-info"
                         data-role="budget-info">
                    </div>

                </div>

                <div
                    class="rc-full rc-grid"
                    data-group="unbudgeted-common"
                    hidden
                >

                    <label>

                        Jenis Biaya
                        <span class="rc-required">*</span>

                        <select
                            data-field="cost_type"
                            data-required="1"
                        ></select>

                    </label>

                    <label>

                        Pembebanan Biaya

                        <select
                            data-field="unit_id"
                        ></select>

                    </label>

                    <label class="rc-full">

                        Komponen Pekerjaan
                        <span class="rc-required">*</span>

                        <input
                            type="text"
                            data-field="work_component"
                            data-required="1"
                            maxlength="255"
                            placeholder="Contoh: Pekerjaan struktur"
                        >

                    </label>

                    <label class="rc-full">

                        Alasan Biaya di Luar RAB
                        <span class="rc-required">*</span>

                        <textarea
                            data-field="additional_reason"
                            data-required="1"
                            maxlength="2000"
                            placeholder="Jelaskan alasan kebutuhan biaya tambahan..."
                        ></textarea>

                    </label>

                </div>

                <div
                    class="rc-full rc-grid"
                    data-group="unbudgeted-material"
                    hidden
                >

                    <label class="rc-full">

                        Material Tambahan
                        <span class="rc-required">*</span>

                        <select
                            data-field="material_id"
                            data-required="1"
                        ></select>

                    </label>

                    <div
                        class="rc-full rc-info"
                        data-role="material-info"
                    ></div>

                </div>

                <div
                    class="rc-full rc-grid"
                    data-group="unbudgeted-other"
                    hidden
                >

                    <label>

                        Nama Biaya Tambahan
                        <span class="rc-required">*</span>

                        <input
                            type="text"
                            data-field="item_name"
                            data-required="1"
                            maxlength="255"
                            placeholder="Nama jasa atau biaya"
                        >

                    </label>

                    <label>

                        Satuan
                        <span class="rc-required">*</span>

                        <input
                            type="text"
                            data-field="unit_name"
                            data-required="1"
                            maxlength="100"
                            placeholder="HOK / hari / rit / paket"
                        >

                    </label>

                </div>

                <div class="rc-full rc-grid"
                     data-group="accounting-material" hidden>

                    <label class="rc-full">
                        Sumber Pembelian Material
                        <span class="rc-required">*</span>

                        <select
                            data-field="material_purchase_detail_id"
                            data-required="1"
                        ></select>
                    </label>

                    <div class="rc-full rc-info"
                         data-role="purchase-info">
                    </div>

                </div>

                <div class="rc-full rc-grid"
                     data-group="accounting-nonmaterial" hidden>

                    <label>
                        Metode Pembayaran
                        <span class="rc-required">*</span>

                        <select
                            data-field="payment_method"
                            data-required="1"
                        >
                            <option value="">Pilih metode pembayaran</option>
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer</option>
                            <option value="kredit">Kredit / Belum Dibayar</option>
                        </select>
                    </label>

                    <label class="rc-full"
                           style="display:flex;align-items:center;gap:10px">

                        <input
                            type="checkbox"
                            data-field="capitalization_confirmed"
                            data-required="1"
                            value="1"
                            style="width:18px;min-height:18px;margin:0"
                        >

                        Biaya ini berkaitan langsung dengan pembangunan
                        dan memenuhi kriteria kapitalisasi.

                    </label>

                </div>

                <label>

                    Volume Aktual

                    <span data-role="quantity-unit"></span>

                    <span class="rc-required">*</span>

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
                    <span class="rc-required">*</span>

                    <input
                        type="number"
                        data-field="unit_price"
                        min="0.01"
                        max="99999999999999.99"
                        step="0.01"
                        placeholder="0"
                        required
                    >

                </label>

            </div>

            <div class="rc-line-total">

                <span class="rc-small">
                    Subtotal Biaya
                </span>

                <strong data-role="subtotal">
                    Rp0
                </strong>

            </div>

        `;

        /*
        |--------------------------------------------------------------------------
        | PENAMAAN INPUT
        |--------------------------------------------------------------------------
        */

        row.querySelectorAll(
            '[data-field]'
        ).forEach(element => {

            const fieldName =
                element.dataset.field;

            element.name =
                `details[${index}][${fieldName}]`;
        });

        /*
        |--------------------------------------------------------------------------
        | ISI DROPDOWN
        |--------------------------------------------------------------------------
        */

        fillSelect(
            field(row, 'budget_detail_id'),

            components.map(item => ({
                value: item.id,
                label: item.label
            })),

            'Pilih komponen RAB',

            initial.budget_detail_id
        );

        fillSelect(
            field(row, 'cost_type'),

            Object.entries(costTypes).map(
                ([value, label]) => ({
                    value,
                    label
                })
            ),

            'Pilih jenis biaya',

            initial.cost_type || 'material'
        );

        fillSelect(
            field(row, 'unit_id'),

            projectUnits.map(item => ({
                value: item.id,
                label: item.code
            })),

            'Bersama Proyek',

            initial.unit_id
        );

        fillSelect(
            field(row, 'material_id'),

            materials.map(item => ({
                value: item.id,
                label:
                    item.name
                    + ' — '
                    + item.unit_name
            })),

            'Pilih material',

            initial.material_id
        );

        /*
        |--------------------------------------------------------------------------
        | RESTORE INPUT LAMA
        |--------------------------------------------------------------------------
        */

        field(row, 'source_type').value =
            initial.source_type || 'budgeted';

        [
            'item_name',
            'unit_name',
            'work_component',
            'additional_reason',
            'quantity',
            'unit_price'

        ].forEach(name => {

            field(row, name).value =
                initial[name] ?? '';
        });

        /*
        |--------------------------------------------------------------------------
        | EVENT LISTENER
        |--------------------------------------------------------------------------
        */

        field(
            row,
            'source_type'
        ).addEventListener('change', () => {

            refreshSource(row);

            updateTotals();
        });

        field(
            row,
            'cost_type'
        ).addEventListener('change', () => {

            refreshSource(row);

            updateTotals();
        });

        field(
            row,
            'budget_detail_id'
        ).addEventListener('change', () => {

            refreshBudgetInfo(row);
            updateTotals();
        });

        field(
            row,
            'material_id'
        ).addEventListener('change', () => {

            refreshMaterialInfo(row);
            updateTotals();
        });

        field(
            row,
            'unit_name'
        ).addEventListener('input', () => {

            refreshSource(row);
        });

        [
            'quantity',
            'unit_price'

        ].forEach(name => {

            field(row, name)
                .addEventListener(
                    'input',
                    updateTotals
                );
        });

        row.querySelector(
            '[data-role="remove-line"]'
        ).addEventListener('click', () => {

            const rows =
                container.querySelectorAll('.rc-line');

            if (rows.length <= 1) {

                return;
            }

            row.remove();

            updateTotals();
        });

        row.dataset.initialPurchase =
            initial.material_purchase_detail_id ?? '';

        field(row, 'payment_method').value =
            initial.payment_method ?? '';

        field(row, 'capitalization_confirmed').checked =
            initial.capitalization_confirmed === true
            || String(initial.capitalization_confirmed) === '1';

        field(row, 'material_purchase_detail_id')
            .addEventListener('change', updateTotals);

        field(row, 'payment_method')
            .addEventListener('change', updateTotals);

        container.append(row);

        refreshSource(row);

        updateTotals();
    }

    /*
    |--------------------------------------------------------------------------
    | TOTAL DAN PROYEKSI OVERBUDGET
    |--------------------------------------------------------------------------
    */

    function updateTotals() {

        const rows =
            container.querySelectorAll('.rc-line');

        let total = 0n;

        rows.forEach((row, index) => {

            row.querySelector(
                '[data-role="line-title"]'
            ).textContent =
                'Rincian Biaya ' + (index + 1);

            row.querySelector(
                '[data-role="remove-line"]'
            ).disabled = rows.length <= 1;

            refreshAccounting(row);

            total += calculateLine(row);
        });

        addButton.disabled =
            rows.length >= 100;

        grandTotal.textContent =
            formatCents(total);

        projection.className =
            'rc-alert rc-hidden';

        projection.textContent = '';

        submitButton.disabled =
            total <= 0n
            || total > 999999999999999999n;

        if (total <= 0n) return;

        if (total > 999999999999999999n) {

            projection.className =
                'rc-alert danger';

            projection.textContent =
                'Total transaksi melebihi kapasitas penyimpanan.';

            return;
        }

        const projectedActual =
            actualCents + total;

        const remaining =
            budgetCents - projectedActual;

        if (remaining < 0n) {

            projection.className =
                'rc-alert danger';

            projection.textContent =
                'Proyeksi overbudget: '
                + formatCents(-remaining)
                + '. Biaya aktual tetap dapat dicatat, '
                + 'tetapi pencatatan ini bukan persetujuan '
                + 'tambahan pengeluaran dari Owner.';

        } else {

            projection.className =
                'rc-alert success';

            projection.textContent =
                'Proyeksi sisa anggaran setelah transaksi: '
                + formatCents(remaining)
                + '. Belum termasuk komitmen biaya '
                + 'yang belum direalisasikan.';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | INISIALISASI
    |--------------------------------------------------------------------------
    */

    addButton.addEventListener('click', () => {

        addLine();
    });

    const initialRows =
        Object.values(oldDetails || {})
            .filter(item =>
                item
                && typeof item === 'object'
            )
            .slice(0, 100);

    if (initialRows.length > 0) {

        initialRows.forEach(item => {

            addLine(item);
        });

    } else {

        addLine();
    }

    form.addEventListener('submit', event => {

        if (!window.confirm(
            'Simpan transaksi Realisasi Biaya ini? '
            + 'Pastikan nominal sesuai bukti transaksi.'
        )) {

            event.preventDefault();
        }
    });

})();
</script>

@endif

@endsection