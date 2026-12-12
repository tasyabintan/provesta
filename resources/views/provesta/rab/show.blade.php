@extends('provesta.layout')

@section('title', 'Detail RAB Pembangunan')

@section('content')

@php
    $project = $budget->project;

    $budgetUnits = $project?->units
        ?? collect($budget->unit ? [$budget->unit] : []);

    $canEdit = $canManage
        && $budget->status === 'submitted'
        && !$budget->is_locked;

    $canApprove = auth()->user()->hasRole('Owner')
        && $budget->status === 'submitted'
        && !$budget->is_locked
        && $budget->details->isNotEmpty()
        && $budgetCents > 0;

    $displayStatus = $budget->status === 'draft'
        ? 'submitted'
        : $budget->status;

    $difference = $budgetCents - $actualCents;

    $money = fn ($value) =>
        \App\Support\DisplayMoney::idr($value);

    $formatCents = fn ($value) =>
        \App\Support\DecimalAmount::format($value);
@endphp

<style>
    .rd-page {
        --rd-navy: #162032;
        --rd-pink: #D5A6A5;
        --rd-border: #e2e8f0;
        --rd-muted: #64748b;
        color: var(--rd-navy);
    }

    .rd-page * {
        box-sizing: border-box;
    }

    .rd-page [hidden] {
        display: none !important;
    }

    .rd-page .rd-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--rd-muted);
        font-size: 13px;
        text-decoration: none;
        margin-bottom: 18px;
    }

    .rd-page .rd-back:hover {
        color: var(--rd-navy);
    }

    .rd-page .rd-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 22px;
    }

    .rd-page .rd-heading h1 {
        color: var(--rd-navy);
        font-size: 26px;
        margin: 0 0 7px;
    }

    .rd-page .rd-subtitle {
        font-size: 13px;
        color: var(--rd-muted);
        line-height: 1.6;
    }

    .rd-page .rd-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: #fff4dc;
        color: #946520;
        border-radius: 7px;
        padding: 8px 12px;
        font-size: 12px;
        font-weight: 600;
    }

    .rd-page .rd-status.approved {
        background: #e7f4eb;
        color: #276749;
    }

    .rd-page .rd-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 22px;
    }

    .rd-page .rd-summary-card {
        background: white;
        border: 1px solid var(--rd-border);
        border-radius: 12px;
        padding: 20px;
        min-width: 0;
    }

    .rd-page .rd-summary-label {
        font-size: 12px;
        color: var(--rd-muted);
        margin-bottom: 11px;
    }

    .rd-page .rd-summary-value {
        font-size: 23px;
        font-weight: 700;
        color: var(--rd-navy);
        overflow-wrap: anywhere;
    }

    .rd-page .rd-summary-value.negative {
        color: #b91c1c;
    }

    .rd-page .rd-panel {
        background: #ffffff;
        border: 1px solid var(--rd-border);
        border-radius: 14px;
        overflow: hidden;
        margin-bottom: 24px;
        box-shadow: 0 3px 12px rgba(22, 32, 50, .04);
    }

    .rd-page .rd-panel-header {
        background: var(--rd-navy);
        color: #ffffff;
        padding: 21px 24px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .rd-page .rd-header-icon {
        width: 46px;
        height: 46px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        color: var(--rd-pink);
        background: rgba(213, 166, 165, .14);
        flex-shrink: 0;
    }

    .rd-page .rd-header-icon svg {
        width: 24px;
        height: 24px;
    }

    .rd-page .rd-panel-header h2 {
        font-size: 18px;
        font-weight: 600;
        color: white;
        margin: 0 0 5px;
    }

    .rd-page .rd-panel-header p {
        font-size: 12px;
        color: #cbd5e1;
        line-height: 1.5;
        margin: 0;
    }

    .rd-page .rd-panel-body {
        padding: 24px;
    }

    .rd-page .rd-project-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .rd-page .rd-info-label {
        font-size: 12px;
        color: var(--rd-muted);
        margin-bottom: 7px;
    }

    .rd-page .rd-info-value {
        font-size: 14px;
        font-weight: 600;
        line-height: 1.7;
    }

    .rd-page .rd-unit-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }

    .rd-page .rd-unit-tag {
        font-size: 12px;
        padding: 6px 10px;
        background: #f1f5f9;
        color: #475569;
        border-radius: 6px;
    }

    .rd-page .rd-section-title {
        font-size: 11px;
        font-weight: 700;
        color: var(--rd-muted);
        letter-spacing: 1px;
        text-transform: uppercase;
        margin-bottom: 16px;
    }

    .rd-page .rd-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .rd-page .rd-full {
        grid-column: 1 / -1;
    }

    .rd-page .rd-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
    }

    .rd-page .rd-label {
        font-size: 13px;
        font-weight: 600;
        color: var(--rd-navy);
    }

    .rd-page .rd-required {
        color: #b45353;
    }

    .rd-page .rd-field input,
    .rd-page .rd-field select {
        width: 100%;
        padding: 11px 13px;
        font-family: inherit;
        font-size: 13px;
        background: white;
        color: var(--rd-navy);
        border: 1px solid #d7dee8;
        border-radius: 8px;
        outline: none;
    }

    .rd-page .rd-field input:focus,
    .rd-page .rd-field select:focus {
        border-color: #94a3b8;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, .13);
    }

    .rd-page .rd-field input[readonly] {
        background: #f1f5f9;
        color: #475569;
        cursor: default;
    }

    .rd-page .rd-help {
        color: var(--rd-muted);
        font-size: 12px;
        line-height: 1.7;
    }

    .rd-page .rd-divider {
        border: 0;
        border-top: 1px solid var(--rd-border);
        margin: 24px 0;
    }

    .rd-page .rd-form-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        border-top: 1px solid var(--rd-border);
        padding-top: 22px;
        margin-top: 24px;
    }

    .rd-page .rd-subtotal-label {
        font-size: 12px;
        color: var(--rd-muted);
        margin-bottom: 5px;
    }

    .rd-page .rd-subtotal-value {
        color: var(--rd-navy);
        font-size: 26px;
        font-weight: 700;
    }

    .rd-page .rd-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: var(--rd-navy);
        border: 1px solid var(--rd-navy);
        border-radius: 8px;
        padding: 12px 18px;
        font-size: 13px;
        font-weight: 600;
        color: white;
        text-decoration: none;
        cursor: pointer;
    }

    .rd-page .rd-button:hover {
        background: #26354c;
    }

    .rd-page .rd-button.secondary {
        background: white;
        border-color: var(--rd-border);
        color: var(--rd-navy);
    }

    .rd-page .rd-button.secondary:hover {
        background: #f1f5f9;
    }

    .rd-page .rd-button.approve {
        background: #276749;
        border-color: #276749;
    }

    .rd-page .rd-button svg {
        width: 17px;
        height: 17px;
    }

    .rd-page .rd-information {
        background: #f8fafc;
        border: 1px solid var(--rd-border);
        border-radius: 9px;
        padding: 14px 16px;
        font-size: 12px;
        color: var(--rd-muted);
        line-height: 1.7;
        margin-bottom: 22px;
    }

    .rd-page .rd-information a {
        color: var(--rd-navy);
        font-weight: 600;
        text-decoration: underline;
    }

    .rd-page .rd-error {
        background: #fff5f5;
        border: 1px solid #fecaca;
        color: #991b1b;
        padding: 14px 18px;
        border-radius: 8px;
        font-size: 13px;
        margin-bottom: 20px;
    }

    .rd-page .rd-error ul {
        padding-left: 20px;
        margin-bottom: 0;
    }

    .rd-page .rd-document-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin: 25px 0 15px;
    }

    .rd-page .rd-document-toolbar h2 {
        font-size: 18px;
        color: var(--rd-navy);
        margin: 0 0 6px;
    }

    .rd-page .rd-document-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
    }

    .rd-page .rd-paper-wrapper {
        padding: 24px;
        background: #e9edf2;
        border: 1px solid #dce2e9;
        border-radius: 12px;
        overflow-x: auto;
        margin-bottom: 24px;
    }

    .rd-page .rd-paper {
        background: white;
        color: #111111;
        font-family: "Times New Roman", Times, serif;
        font-size: 12pt;
        line-height: 1.5;
        width: 100%;
        min-width: 950px;
        max-width: 1123px;
        min-height: 794px;
        margin: 0 auto;
        padding: 42px;
        box-shadow: 0 5px 18px rgba(0,0,0,.08);
    }

    .rd-page .rd-paper * {
        font-family: "Times New Roman", Times, serif;
        color: #111111;
    }

    .rd-page .rd-letterhead {
        text-align: center;
        border-bottom: 4px double #111111;
        padding-bottom: 14px;
        margin-bottom: 22px;
    }

    .rd-page .rd-company-name {
        font-size: 25pt;
        font-weight: 700;
        letter-spacing: 2px;
        line-height: 1.2;
    }

    .rd-page .rd-company-subtitle {
        font-size: 10pt;
        letter-spacing: .6px;
        margin-top: 6px;
    }

    .rd-page .rd-paper-title {
        text-align: center;
        font-size: 17pt;
        font-weight: 700;
        margin: 0 0 3px;
    }

    .rd-page .rd-paper-subtitle {
        text-align: center;
        font-size: 11pt;
        margin-bottom: 24px;
    }

    .rd-page .rd-document-meta {
        display: grid;
        grid-template-columns: 160px 12px minmax(0, 1fr);
        gap: 5px;
        font-size: 11pt;
        margin-bottom: 22px;
    }

    .rd-page .rd-document-meta strong {
        font-weight: 600;
    }

    .rd-page .rd-report-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 10pt;
        background: #ffffff;
    }

    .rd-page .rd-report-table th,
    .rd-page .rd-report-table td {
        border: 1px solid #333333;
        padding: 8px 6px;
        vertical-align: top;
        overflow-wrap: anywhere;
        line-height: 1.4;
    }

    .rd-page .rd-report-table th {
        background: #e6e6e6;
        font-size: 10pt;
        font-weight: 700;
        text-align: center;
        white-space: normal;
    }

    .rd-page .rd-report-table .rd-center {
        text-align: center;
    }

    .rd-page .rd-report-table .rd-number {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .rd-page .rd-report-table .rd-category-row td {
        background: #eeeeee;
        font-weight: 700;
        font-size: 10pt;
    }

    .rd-page .rd-report-table .rd-category-total td {
        background: #f7f7f7;
        font-weight: 700;
    }

    .rd-page .rd-report-table .rd-grand-total td {
        background: #dedede;
        font-weight: 700;
        font-size: 11pt;
        padding-top: 12px;
        padding-bottom: 12px;
    }

    .rd-page .rd-report-description {
        display: block;
        font-weight: 700;
        margin-bottom: 3px;
    }

    .rd-page .rd-report-item {
        font-size: 10pt;
    }

    .rd-page .rd-report-note {
        font-size: 9pt;
        font-style: italic;
        color: #444444;
        margin-top: 4px;
    }

    .rd-page .rd-delete-button {
        background: white;
        border: 1px solid #fecaca;
        color: #b91c1c;
        border-radius: 5px;
        padding: 6px 9px;
        font-family: Arial, sans-serif;
        font-size: 10px;
        cursor: pointer;
    }

    .rd-page .rd-signatures {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 60px;
        margin-top: 45px;
        text-align: center;
        font-size: 11pt;
    }

    .rd-page .rd-signature-space {
        height: 75px;
    }

    .rd-page .rd-signature-name {
        display: inline-block;
        min-width: 175px;
        border-bottom: 1px solid #111111;
        font-weight: 700;
        padding-bottom: 4px;
    }

    .rd-page .rd-signature-role {
        margin-top: 6px;
        font-size: 10pt;
    }

    .rd-page .rd-approval-note {
        text-align: center;
        font-size: 10pt;
        font-style: italic;
        margin-top: 28px;
    }

    .rd-page .rd-paper-notes {
        margin-top: 16px;
        font-size: 10pt;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    @media (max-width: 760px) {

        .rd-page .rd-summary,
        .rd-page .rd-form-grid,
        .rd-page .rd-project-grid {
            grid-template-columns: 1fr;
        }

        .rd-page .rd-panel-header,
        .rd-page .rd-panel-body {
            padding: 17px;
        }

        .rd-page .rd-heading h1 {
            font-size: 22px;
        }

        .rd-page .rd-summary-value {
            font-size: 21px;
        }

        .rd-page .rd-paper-wrapper {
            padding: 12px;
        }

        .rd-page .rd-form-footer .rd-button {
            width: 100%;
        }
    }

    @page {
        size: A4 landscape;
        margin: 12mm;
    }

    @media print {

        /* Hanya tampilkan dokumen RAB dan jalur
           elemen induknya. Sidebar, form input,
           toolbar dan tombol tidak ikut tercetak. */

        body *:not(:has(#rab-paper)):not(#rab-paper):not(#rab-paper *) {
            display: none !important;
        }

        html,
        body,
        body *:has(#rab-paper) {
            display: block !important;
            position: static !important;
            width: auto !important;
            min-width: 0 !important;
            max-width: none !important;
            height: auto !important;
            min-height: 0 !important;
            max-height: none !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            background: white !important;
            box-shadow: none !important;
            overflow: visible !important;
            transform: none !important;
        }

        .rd-page #rab-paper {
            display: block !important;
            position: static !important;
            width: 100% !important;
            min-width: 0 !important;
            max-width: none !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            box-shadow: none !important;
            font-size: 11pt;
            background: white !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .rd-page .rd-no-print {
            display: none !important;
        }

        .rd-page .rd-report-table {
            width: 100% !important;
        }

        .rd-page .rd-report-table thead {
            display: table-header-group;
        }

        .rd-page .rd-report-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rd-page .rd-category-row {
            break-after: avoid;
        }

        .rd-page .rd-signatures {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .rd-page .rd-letterhead,
        .rd-page .rd-document-meta {
            break-inside: avoid;
        }
    }
</style>

<div class="rd-page">

    {{-- NAVIGASI DAN JUDUL --}}

    <a class="rd-back"
       href="{{ route('provesta.rab.index') }}">

        <svg width="17"
             height="17"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="2"
             stroke-linecap="round"
             stroke-linejoin="round">

            <path d="M19 12H5M12 19l-7-7 7-7"/>

        </svg>

        Kembali ke Daftar RAB

    </a>

    <div class="rd-heading">

        <div>

            <h1>Detail RAB Pembangunan</h1>

            <div class="rd-subtitle">
                {{ $budget->budget_number }}
                &middot;
                Revisi {{ $budget->revision_number }}
            </div>

        </div>

        <span class="rd-status {{ $displayStatus }}">

            @if($budget->is_locked)

                <svg width="14"
                     height="14"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2">

                    <rect x="5" y="10"
                          width="14" height="11" rx="2"/>

                    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                </svg>

            @endif

            {{ ucfirst($displayStatus) }}

            @if($budget->is_locked)
                &middot; Terkunci
            @endif

        </span>

    </div>

    {{-- PESAN VALIDASI --}}

    @if($errors->any())

        <div class="rd-error" role="alert">

            <strong>
                Mohon periksa kembali penginputan.
            </strong>

            <ul>

                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach

            </ul>

        </div>

    @endif

    {{-- RINGKASAN ANGGARAN --}}

    <div class="rd-summary">

        <div class="rd-summary-card">

            <div class="rd-summary-label">
                Total Rencana Anggaran Biaya
            </div>

            <div class="rd-summary-value">
                {{ $money($budget->total_amount) }}
            </div>

        </div>

        <div class="rd-summary-card">

            <div class="rd-summary-label">
                Realisasi Dicatat
            </div>

            <div class="rd-summary-value">
                {{ $money($formatCents($actualCents)) }}
            </div>

        </div>

        <div class="rd-summary-card">

            <div class="rd-summary-label">
                Selisih Anggaran
            </div>

            <div class="rd-summary-value {{ $difference < 0 ? 'negative' : '' }}">

                {{ $difference < 0 ? '-' : '' }}{{ $money(
                    $formatCents(abs($difference))
                ) }}

            </div>

        </div>

    </div>

    {{-- INFORMASI PROYEK --}}

    <section class="rd-panel">

        <div class="rd-panel-header">

            <div class="rd-header-icon">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M3 21h18M5 21V8l7-5 7 5v13"/>
                    <path d="M9 21v-7h6v7"/>
                    <path d="M9 9h6"/>

                </svg>

            </div>

            <div>

                <h2>Informasi Proyek Pembangunan</h2>

                <p>
                    Identitas proyek dan unit yang
                    tercakup dalam anggaran.
                </p>

            </div>

        </div>

        <div class="rd-panel-body">

            <div class="rd-project-grid">

                <div>

                    <div class="rd-info-label">
                        Nama Proyek
                    </div>

                    <div class="rd-info-value">

                        {{ $project?->project_name
                            ?? (
                                'Pembangunan '
                                . ($budget->unit?->code ?? '-')
                            )
                        }}

                    </div>

                </div>

                <div>

                    <div class="rd-info-label">
                        Periode Pembangunan
                    </div>

                    <div class="rd-info-value">

                        @if(
                            $project?->start_date
                            && $project?->end_date
                        )

                            {{ $project->start_date->format('d/m/Y') }}

                            s.d.

                            {{ $project->end_date->format('d/m/Y') }}

                        @else

                            Belum ditentukan

                        @endif

                    </div>

                </div>

                <div>

                    <div class="rd-info-label">
                        Unit Pembangunan
                        ({{ $budgetUnits->count() }} Unit)
                    </div>

                    <div class="rd-unit-tags">

                        @forelse($budgetUnits as $unit)

                            <span class="rd-unit-tag">
                                {{ $unit->code }}
                            </span>

                        @empty

                            <span>-</span>

                        @endforelse

                    </div>

                </div>

                <div>

                    <div class="rd-info-label">
                        Catatan Pembangunan
                    </div>

                    <div class="rd-info-value">

                        {{ $project?->notes
                            ?? $budget->notes
                            ?? '-'
                        }}

                    </div>

                </div>

            </div>

        </div>

    </section>

    {{-- INFORMASI STATUS DAN REALISASI --}}

    <div class="rd-information">

        RAB berstatus Submitted dapat diedit Accounting
        hingga disetujui Owner.

        RAB Approved tidak dapat diubah secara langsung.

        Angka realisasi di atas merupakan biaya tercatat
        pada versi RAB ini, bukan otomatis jurnal
        atau kas keluar.

        @if(auth()->user()->can('realizations.view'))

            <a href="{{ route('provesta.rab.variance', $budget) }}">
                Lihat perbandingan detail
            </a>.

        @endif

    </div>

    {{-- FORM TAMBAH KOMPONEN RAB --}}

    @if($canEdit)

        <section class="rd-panel">

            <div class="rd-panel-header">

                <div class="rd-header-icon">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <rect x="5" y="4"
                              width="14" height="18" rx="2"/>

                        <rect x="9" y="2"
                              width="6" height="4" rx="1"/>

                        <path d="M12 10v8M8 14h8"/>

                    </svg>

                </div>

                <div>

                    <h2>Tambah Komponen RAB</h2>

                    <p>
                        Susun rincian kebutuhan biaya
                        berdasarkan kategori pembangunan.
                    </p>

                </div>

            </div>

            <div class="rd-panel-body">

                <form
                    id="rd-component-form"
                    method="POST"
                    action="{{ route(
                        'provesta.rab.details.store',
                        $budget
                    ) }}">

                    @csrf

                    <div class="rd-section-title">
                        Informasi Komponen Biaya
                    </div>

                    <div class="rd-form-grid">

                        <label class="rd-field">

                            <span class="rd-label">
                                Jenis Biaya
                                <span class="rd-required">*</span>
                            </span>

                            <select
                                id="rd-cost-type"
                                name="cost_type"
                                required>

                                @foreach($costTypes as $key => $label)

                                    <option
                                        value="{{ $key }}"
                                        @selected(
                                            old('cost_type', 'material') === $key
                                        )>

                                        {{ $label }}

                                    </option>

                                @endforeach

                            </select>

                        </label>

                        <label class="rd-field">

                            <span class="rd-label">
                                Pembebanan Biaya
                            </span>

                            <select name="unit_id">

                                <option value="">
                                    Bersama Proyek
                                </option>

                                @foreach($projectUnits as $unit)

                                    <option
                                        value="{{ $unit->id }}"
                                        @selected(
                                            old('unit_id') == $unit->id
                                        )>

                                        {{ $unit->code }}

                                    </option>

                                @endforeach

                            </select>

                            <span class="rd-help">
                                Pilih unit tertentu apabila biaya
                                hanya digunakan untuk unit tersebut.
                            </span>

                        </label>

                        {{-- INPUT MATERIAL --}}

                        <label
                            class="rd-field rd-full"
                            id="rd-material-field">

                            <span class="rd-label">
                                Material
                                <span class="rd-required">*</span>
                            </span>

                            <select
                                id="rd-material"
                                name="material_id">

                                <option value="">
                                    Pilih material
                                </option>

                                @foreach($materials as $material)

                                    <option
                                        value="{{ $material->id }}"
                                        data-price="{{ $material->reference_price }}"
                                        data-unit="{{ $material->unit_name }}"
                                        @selected(
                                            old('material_id') == $material->id
                                        )>

                                        {{ $material->name }}

                                        &mdash;

                                        {{ $money(
                                            $material->reference_price
                                        ) }}

                                        / {{ $material->unit_name }}

                                    </option>

                                @endforeach

                            </select>

                            <span class="rd-help">
                                Harga dan satuan diambil otomatis
                                dari master Data Material.
                            </span>

                        </label>

                        {{-- INPUT NONMATERIAL --}}

                        <label
                            class="rd-field rd-full"
                            id="rd-item-field"
                            hidden>

                            <span class="rd-label">
                                Nama Komponen Biaya
                                <span class="rd-required">*</span>
                            </span>

                            <input
                                type="text"
                                name="item_name"
                                id="rd-item-name"
                                maxlength="255"
                                value="{{ old('item_name') }}"
                                placeholder="Contoh: Upah tukang bangunan"
                                disabled>

                        </label>

                        <label class="rd-field">

                            <span class="rd-label">
                                Komponen Pekerjaan
                                <span class="rd-required">*</span>
                            </span>

                            <input
                                type="text"
                                name="work_component"
                                maxlength="255"
                                value="{{ old('work_component') }}"
                                placeholder="Contoh: Pekerjaan struktur"
                                required>

                        </label>

                        <label class="rd-field">

                            <span class="rd-label">
                                Periode (Opsional)
                            </span>

                            <input
                                type="text"
                                name="period"
                                maxlength="30"
                                value="{{ old('period') }}"
                                placeholder="Contoh: 2026-12">

                        </label>

                    </div>

                    <hr class="rd-divider">

                    <div class="rd-section-title">
                        Estimasi Biaya Pembangunan
                    </div>

                    <div class="rd-form-grid">

                        <label class="rd-field">

                            <span class="rd-label">
                                Volume
                                <span class="rd-required">*</span>
                            </span>

                            <input
                                type="number"
                                id="rd-quantity"
                                name="quantity"
                                step="0.001"
                                min="0.001"
                                max="999999999.999"
                                value="{{ old('quantity') }}"
                                placeholder="Contoh: 200"
                                required>

                        </label>

                        {{-- SATUAN OTOMATIS MATERIAL --}}

                        <label
                            class="rd-field"
                            id="rd-auto-unit-field">

                            <span class="rd-label">
                                Satuan Material
                            </span>

                            <input
                                type="text"
                                id="rd-auto-unit"
                                placeholder="Otomatis dari material"
                                readonly>

                        </label>

                        {{-- SATUAN MANUAL NONMATERIAL --}}

                        <label
                            class="rd-field"
                            id="rd-manual-unit-field"
                            hidden>

                            <span class="rd-label">
                                Satuan
                                <span class="rd-required">*</span>
                            </span>

                            <input
                                type="text"
                                id="rd-manual-unit"
                                name="unit_name"
                                maxlength="100"
                                value="{{ old('unit_name') }}"
                                placeholder="Contoh: HOK"
                                disabled>

                        </label>

                        {{-- HARGA OTOMATIS MATERIAL --}}

                        <label
                            class="rd-field rd-full"
                            id="rd-auto-price-field">

                            <span class="rd-label">
                                Harga Satuan Material (Rp)
                            </span>

                            <input
                                type="text"
                                id="rd-auto-price"
                                placeholder="Otomatis dari Data Material"
                                readonly>

                            <span class="rd-help">
                                Harga acuan tidak dapat diubah
                                melalui form RAB.
                            </span>

                        </label>

                        {{-- HARGA MANUAL NONMATERIAL --}}

                        <label
                            class="rd-field rd-full"
                            id="rd-manual-price-field"
                            hidden>

                            <span class="rd-label">
                                Estimasi Harga Satuan (Rp)
                                <span class="rd-required">*</span>
                            </span>

                            <input
                                type="number"
                                id="rd-manual-price"
                                name="unit_price"
                                step="0.01"
                                min="0.01"
                                max="99999999999999.99"
                                value="{{ old('unit_price') }}"
                                placeholder="Contoh: 150000"
                                disabled>

                            <span class="rd-help">
                                Masukkan estimasi harga sesuai
                                kebutuhan pembangunan.
                            </span>

                        </label>

                    </div>

                    <div class="rd-form-footer">

                        <div>

                            <div class="rd-subtotal-label">
                                Estimasi Subtotal Anggaran
                            </div>

                            <div
                                class="rd-subtotal-value"
                                id="rd-subtotal">

                                Rp0

                            </div>

                        </div>

                        <button
                            type="submit"
                            class="rd-button primary">

                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round">

                                <path d="M12 5v14M5 12h14"/>

                            </svg>

                            Tambah Komponen

                        </button>

                    </div>

                </form>

            </div>

        </section>

    @endif

    {{-- TOOLBAR DOKUMEN --}}

    <div class="rd-document-toolbar rd-no-print">

        <div>

            <h2>Dokumen Rencana Anggaran Biaya</h2>

            <div class="rd-help">
                Format dokumen A4 Landscape.
            </div>

        </div>

        <div class="rd-document-actions">

            @if(auth()->user()->can('realizations.view'))

                <a
                    class="rd-button secondary"
                    href="{{ route(
                        'provesta.rab.variance',
                        $budget
                    ) }}">

                    Bandingkan Realisasi

                </a>

            @endif

            <button
                type="button"
                class="rd-button"
                onclick="window.print()">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M6 9V3h12v6"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="8"/>

                </svg>

                Cetak / Simpan PDF

            </button>

        </div>

    </div>

    {{-- LEMBAR RAB FORMAL --}}

    <div class="rd-paper-wrapper">

        <div class="rd-paper" id="rab-paper">

            {{-- KOP DOKUMEN --}}

            <header class="rd-letterhead">

                <div class="rd-company-name">
                    PROVESTA
                </div>

                <div class="rd-company-subtitle">
                    PROPERTY DEVELOPMENT &amp; INVESTMENT
                </div>

            </header>

            <div class="rd-paper-title">
                RENCANA ANGGARAN BIAYA
            </div>

            <div class="rd-paper-subtitle">
                (RAB PEMBANGUNAN PROPERTI)
            </div>

            {{-- IDENTITAS DOKUMEN --}}

            <div class="rd-document-meta">

                <strong>Nomor RAB</strong>
                <span>:</span>
                <span>{{ $budget->budget_number }}</span>

                <strong>Nama Proyek</strong>
                <span>:</span>
                <span>

                    {{ $project?->project_name
                        ?? (
                            'Pembangunan '
                            . ($budget->unit?->code ?? '-')
                        )
                    }}

                </span>

                <strong>Periode</strong>
                <span>:</span>
                <span>

                    @if(
                        $project?->start_date
                        && $project?->end_date
                    )

                        {{ $project->start_date->format('d/m/Y') }}

                        s.d.

                        {{ $project->end_date->format('d/m/Y') }}

                    @else

                        Belum ditentukan

                    @endif

                </span>

                <strong>Unit Pembangunan</strong>
                <span>:</span>
                <span>

                    {{ $budgetUnits->pluck('code')->implode(', ') ?: '-' }}

                    ({{ $budgetUnits->count() }} Unit)

                </span>

                <strong>Nomor Revisi</strong>
                <span>:</span>
                <span>{{ $budget->revision_number }}</span>

                <strong>Status RAB</strong>
                <span>:</span>
                <span>{{ ucfirst($displayStatus) }}</span>

            </div>

            {{-- TABEL ANGGARAN PER KATEGORI --}}

            @php
                $rowNumber = 1;
                $categoryNumber = 0;
                $columnCount = $canEdit ? 9 : 8;
            @endphp

            <table class="rd-report-table">

                <colgroup>

                    <col style="width:4%">
                    <col style="width:25%">
                    <col style="width:13%">
                    <col style="width:10%">
                    <col style="width:9%">
                    <col style="width:8%">
                    <col style="width:15%">
                    <col style="width:16%">

                    @if($canEdit)
                        <col
                            class="rd-no-print"
                            style="width:7%">
                    @endif

                </colgroup>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>
                            Uraian Pekerjaan / Komponen
                        </th>

                        <th>Pembebanan</th>

                        <th>Periode</th>

                        <th>Volume</th>

                        <th>Satuan</th>

                        <th>Harga Satuan (Rp)</th>

                        <th>Jumlah (Rp)</th>

                        @if($canEdit)

                            <th class="rd-no-print">
                                Aksi
                            </th>

                        @endif

                    </tr>

                </thead>

                <tbody>

                    @foreach($costTypes as $key => $categoryLabel)

                        @php

                            $categoryDetails = $budget->details
                                ->where('cost_type', $key);

                            $categoryCents = 0;

                            $categoryLetter = chr(
                                65 + $categoryNumber
                            );

                            $categoryNumber++;

                        @endphp

                        <tr class="rd-category-row">

                            <td
                                colspan="{{ $columnCount }}"
                                data-print-colspan="8">

                                {{ $categoryLetter }}.
                                {{ mb_strtoupper($categoryLabel) }}

                            </td>

                        </tr>

                        @forelse($categoryDetails as $detail)

                            @php

                                $categoryCents +=
                                    \App\Support\DecimalAmount::cents(
                                        (string) $detail->total_amount
                                    );

                            @endphp

                            <tr>

                                <td class="rd-center">

                                    {{ $rowNumber++ }}

                                </td>

                                <td>

                                    <span class="rd-report-description">

                                        {{ $detail->work_component }}

                                    </span>

                                    <span class="rd-report-item">

                                        {{ $detail->item_label }}

                                    </span>

                                </td>

                                <td>

                                    {{ $detail->allocation_label }}

                                </td>

                                <td class="rd-center">

                                    {{ $detail->period ?: '-' }}

                                </td>

                                <td class="rd-number">

                                    {{ rtrim(
                                        rtrim(
                                            (string) $detail->quantity,
                                            '0'
                                        ),
                                        '.'
                                    ) }}

                                </td>

                                <td class="rd-center">

                                    {{ $detail->unit_label }}

                                </td>

                                <td class="rd-number">

                                    {{ $money($detail->unit_price) }}

                                </td>

                                <td class="rd-number">

                                    {{ $money($detail->total_amount) }}

                                </td>

                                @if($canEdit)

                                    <td class="rd-center rd-no-print">

                                        <form
                                            method="POST"
                                            action="{{ route(
                                                'provesta.rab.details.destroy',
                                                [$budget, $detail]
                                            ) }}"
                                            onsubmit="return confirm('Hapus komponen RAB ini?');">

                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="rd-delete-button">

                                                Hapus

                                            </button>

                                        </form>

                                    </td>

                                @endif

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="{{ $columnCount }}"
                                    data-print-colspan="8"
                                    style="text-align:center;font-style:italic;">

                                    Belum ada komponen biaya.

                                </td>

                            </tr>

                        @endforelse

                        <tr class="rd-category-total">

                            <td colspan="7">

                                Subtotal {{ $categoryLabel }}

                            </td>

                            <td class="rd-number">

                                {{ $money(
                                    $formatCents($categoryCents)
                                ) }}

                            </td>

                            @if($canEdit)

                                <td class="rd-no-print"></td>

                            @endif

                        </tr>

                    @endforeach

                    <tr class="rd-grand-total">

                        <td colspan="7">

                            TOTAL RENCANA ANGGARAN BIAYA

                        </td>

                        <td class="rd-number">

                            {{ $money($budget->total_amount) }}

                        </td>

                        @if($canEdit)

                            <td class="rd-no-print"></td>

                        @endif

                    </tr>

                </tbody>

            </table>

            {{-- CATATAN DOKUMEN --}}

            <div class="rd-paper-notes">

                <strong>Catatan:</strong>

                <div>

                    {{ $budget->notes
                        ?? $project?->notes
                        ?? 'Tidak ada catatan tambahan.'
                    }}

                </div>

                <div>

                    Dokumen ini merupakan rencana anggaran
                    pembangunan dan bukan bukti pengeluaran kas.

                </div>

            </div>

            {{-- KOLOM PENGESAHAN --}}

            <div class="rd-signatures">

                <div>

                    <div>Disusun oleh,</div>

                    <div class="rd-signature-space"></div>

                    <div class="rd-signature-name">

                        {{ $budget->creator?->name
                            ?? 'Departemen Accounting'
                        }}

                    </div>

                    <div class="rd-signature-role">

                        Departemen Accounting

                    </div>

                </div>

                <div>

                    <div>Disetujui oleh,</div>

                    <div class="rd-signature-space"></div>

                    <div class="rd-signature-name">

                        {{ $budget->approver?->name
                            ?? '........................'
                        }}

                    </div>

                    <div class="rd-signature-role">

                        Owner

                    </div>

                    @if($budget->approved_at)

                        <div class="rd-signature-role">

                            {{ $budget->approved_at->format('d/m/Y') }}

                        </div>

                    @endif

                </div>

            </div>

            @if(!$budget->is_locked)

                <div class="rd-approval-note">

                    Dokumen belum memperoleh persetujuan Owner.

                </div>

            @else

                <div class="rd-approval-note">

                    RAB telah disetujui dan dikunci dalam sistem.

                </div>

            @endif

        </div>

    </div>

    {{-- PERSETUJUAN OWNER --}}

    @if($canApprove)

        <section class="rd-panel rd-no-print">

            <div class="rd-panel-header">

                <div class="rd-header-icon">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>

                        <path d="m9 12 2 2 4-4"/>

                    </svg>

                </div>

                <div>

                    <h2>Persetujuan Owner</h2>

                    <p>
                        Pengesahan rencana anggaran pembangunan.
                    </p>

                </div>

            </div>

            <div class="rd-panel-body">

                <div class="rd-help">

                    Periksa seluruh komponen, volume,
                    harga satuan, dan total anggaran.

                    Setelah disetujui, RAB akan dikunci.
                    Perubahan selanjutnya memerlukan revisi.

                </div>

                <div class="rd-form-footer">

                    <div>

                        <div class="rd-subtotal-label">
                            Total Anggaran Disetujui
                        </div>

                        <div class="rd-subtotal-value">

                            {{ $money($budget->total_amount) }}

                        </div>

                    </div>

                    <form
                        method="POST"
                        action="{{ route(
                            'provesta.rab.approve',
                            $budget
                        ) }}"
                        onsubmit="return confirm('Setujui dan kunci RAB ini? Perubahan memerlukan proses revisi.');">

                        @csrf
                        @method('PATCH')

                        <button
                            type="submit"
                            class="rd-button approve">

                            Setujui &amp; Kunci RAB

                        </button>

                    </form>

                </div>

            </div>

        </section>

    @endif

</div>

<script>
    (function () {

        // Sesuaikan colspan ketika kolom aksi
        // disembunyikan dalam mode cetak.

        const paper = document.getElementById('rab-paper');

        const printCells = paper
            ? Array.from(
                paper.querySelectorAll('[data-print-colspan]')
            )
            : [];

        printCells.forEach(function (cell) {
            cell.dataset.screenColspan = cell.colSpan;
        });

        window.addEventListener('beforeprint', function () {

            printCells.forEach(function (cell) {

                cell.colSpan = Number(
                    cell.dataset.printColspan
                );

            });

        });

        window.addEventListener('afterprint', function () {

            printCells.forEach(function (cell) {

                cell.colSpan = Number(
                    cell.dataset.screenColspan
                );

            });

        });

        // Form hanya tersedia bagi pengguna
        // yang berhak mengedit RAB.

        const form = document.getElementById(
            'rd-component-form'
        );

        if (!form) {
            return;
        }

        const costType = document.getElementById(
            'rd-cost-type'
        );

        const material = document.getElementById(
            'rd-material'
        );

        const itemName = document.getElementById(
            'rd-item-name'
        );

        const quantity = document.getElementById(
            'rd-quantity'
        );

        const autoUnit = document.getElementById(
            'rd-auto-unit'
        );

        const autoPrice = document.getElementById(
            'rd-auto-price'
        );

        const manualUnit = document.getElementById(
            'rd-manual-unit'
        );

        const manualPrice = document.getElementById(
            'rd-manual-price'
        );

        const subtotal = document.getElementById(
            'rd-subtotal'
        );

        const materialField = document.getElementById(
            'rd-material-field'
        );

        const itemField = document.getElementById(
            'rd-item-field'
        );

        const autoUnitField = document.getElementById(
            'rd-auto-unit-field'
        );

        const autoPriceField = document.getElementById(
            'rd-auto-price-field'
        );

        const manualUnitField = document.getElementById(
            'rd-manual-unit-field'
        );

        const manualPriceField = document.getElementById(
            'rd-manual-price-field'
        );

        const examples = {

            land_acquisition: {
                name: 'Contoh: Pembelian tanah kavling',
                unit: 'Contoh: m2 / kavling'
            },

            labor: {
                name: 'Contoh: Upah tukang bangunan',
                unit: 'Contoh: HOK'
            },

            transportation: {
                name: 'Contoh: Pengiriman material',
                unit: 'Contoh: Rit'
            },

            equipment_rental: {
                name: 'Contoh: Sewa mesin molen',
                unit: 'Contoh: Hari'
            },

            other: {
                name: 'Contoh: Kebersihan proyek',
                unit: 'Contoh: Paket'
            }

        };

        function formatRupiah(value) {

            return 'Rp' + new Intl.NumberFormat(
                'id-ID',
                {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                }
            ).format(value);

        }

        function getSelectedMaterial() {

            const option =
                material.options[material.selectedIndex];

            return {
                price: option?.dataset.price || '0',
                unit: option?.dataset.unit || ''
            };

        }

        // Konversi angka desimal ke integer
        // agar preview subtotal tidak menggunakan
        // perkalian floating point biasa.

        function scaledInteger(value, scale) {

            const text = String(value || '0').trim();

            if (!/^\d+(\.\d+)?$/.test(text)) {
                return 0n;
            }

            const parts = text.split('.');

            const whole = parts[0];

            const fraction = (parts[1] || '')
                .padEnd(scale, '0')
                .slice(0, scale);

            return BigInt(whole + fraction);

        }

        function formatMoneyCents(cents) {

            const whole = cents / 100n;

            const fraction = cents % 100n;

            const formatted = new Intl.NumberFormat(
                'id-ID'
            ).format(whole);

            return 'Rp' + formatted
                + (
                    fraction > 0n
                        ? ',' + fraction.toString().padStart(2, '0')
                        : ''
                );

        }

        function updateSubtotal() {

            const isMaterial =
                costType.value === 'material';

            const price = isMaterial
                ? getSelectedMaterial().price
                : manualPrice.value;

            const quantityInteger = scaledInteger(
                quantity.value,
                3
            );

            const priceInteger = scaledInteger(
                price,
                2
            );

            const totalCents = (
                quantityInteger * priceInteger + 500n
            ) / 1000n;

            subtotal.textContent = formatMoneyCents(
                totalCents
            );

        }

        function updateMaterial() {

            const selected = getSelectedMaterial();

            autoUnit.value = selected.unit;

            autoPrice.value = material.value
                ? formatRupiah(Number(selected.price))
                : '';

            updateSubtotal();

        }

        function setFieldState(
            wrapper,
            input,
            enabled
        ) {

            wrapper.hidden = !enabled;

            input.disabled = !enabled;

            input.required = enabled;

        }

        function updateCostType() {

            const isMaterial =
                costType.value === 'material';

            setFieldState(
                materialField,
                material,
                isMaterial
            );

            setFieldState(
                itemField,
                itemName,
                !isMaterial
            );

            setFieldState(
                manualUnitField,
                manualUnit,
                !isMaterial
            );

            setFieldState(
                manualPriceField,
                manualPrice,
                !isMaterial
            );

            autoUnitField.hidden = !isMaterial;

            autoPriceField.hidden = !isMaterial;

            if (isMaterial) {

                updateMaterial();

            } else {

                const example = examples[costType.value];

                if (example) {

                    itemName.placeholder = example.name;

                    manualUnit.placeholder = example.unit;

                }

                updateSubtotal();

            }

        }

        costType.addEventListener(
            'change',
            updateCostType
        );

        material.addEventListener(
            'change',
            updateMaterial
        );

        quantity.addEventListener(
            'input',
            updateSubtotal
        );

        manualPrice.addEventListener(
            'input',
            updateSubtotal
        );

        updateCostType();

    })();
</script>

@endsection