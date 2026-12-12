@extends('provesta.layout')

@section('title', 'Kelola RAB Pembangunan')

@section('content')

<style>
    .rab-page {
        --rab-navy: #162032;
        --rab-pink: #D5A6A5;
        --rab-border: #e2e8f0;
        --rab-muted: #64748b;
    }

    .rab-page * {
        box-sizing: border-box;
    }

    .rab-page .rab-heading {
        font-size: 26px;
        font-weight: 700;
        color: var(--rab-navy);
        margin: 0 0 24px;
    }

    .rab-page .rab-panel {
        background: #ffffff;
        border: 1px solid var(--rab-border);
        border-radius: 14px;
        overflow: hidden;
        margin-bottom: 24px;
        padding: 0;
        box-shadow: 0 3px 12px rgba(22, 32, 50, .04);
    }

    .rab-page .rab-panel-header {
        background: var(--rab-navy);
        color: #ffffff;
        padding: 21px 24px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .rab-page .rab-header-icon {
        width: 46px;
        height: 46px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: rgba(213, 166, 165, .14);
        color: var(--rab-pink);
    }

    .rab-page .rab-header-icon svg {
        width: 24px;
        height: 24px;
    }

    .rab-page .rab-panel-header h2 {
        color: #ffffff;
        font-size: 18px;
        font-weight: 600;
        margin: 0 0 5px;
    }

    .rab-page .rab-panel-header p {
        color: #cbd5e1;
        font-size: 12px;
        line-height: 1.5;
        margin: 0;
    }

    .rab-page .rab-panel-body {
        padding: 24px;
    }

    .rab-page .rab-section-title {
        color: var(--rab-muted);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        margin: 0 0 16px;
    }

    .rab-page .rab-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .rab-page .rab-full {
        grid-column: 1 / -1;
    }

    .rab-page .rab-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
    }

    .rab-page .rab-field-label {
        font-size: 13px;
        font-weight: 600;
        color: var(--rab-navy);
    }

    .rab-page .rab-required {
        color: #b45353;
    }

    .rab-page input[type="text"],
    .rab-page input[type="date"],
    .rab-page select,
    .rab-page textarea {
        width: 100%;
        padding: 11px 13px;
        border: 1px solid #d7dee8;
        border-radius: 8px;
        background: #ffffff;
        color: var(--rab-navy);
        font-size: 13px;
        font-family: inherit;
        outline: none;
    }

    .rab-page input:focus,
    .rab-page select:focus,
    .rab-page textarea:focus {
        border-color: #94a3b8;
        box-shadow: 0 0 0 3px rgba(148, 163, 184, .13);
    }

    .rab-page textarea {
        min-height: 85px;
        resize: vertical;
    }

    .rab-page .rab-help {
        font-size: 12px;
        color: var(--rab-muted);
        line-height: 1.6;
    }

    .rab-page .rab-divider {
        border: 0;
        border-top: 1px solid var(--rab-border);
        margin: 24px 0;
    }

    .rab-page .rab-unit-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 15px;
    }

    .rab-page .rab-unit-tools {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .rab-page .rab-small-button {
        padding: 8px 12px;
        background: #ffffff;
        border: 1px solid var(--rab-border);
        border-radius: 7px;
        color: var(--rab-navy);
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }

    .rab-page .rab-small-button:hover {
        background: #f1f5f9;
    }

    .rab-page .rab-unit-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        max-height: 340px;
        overflow-y: auto;
        padding: 2px;
    }

    .rab-page .rab-unit-option {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 15px;
        border: 1px solid var(--rab-border);
        border-radius: 9px;
        background: #ffffff;
        cursor: pointer;
        transition: .15s ease;
    }

    .rab-page .rab-unit-option:hover {
        border-color: #94a3b8;
    }

    .rab-page .rab-unit-option.is-selected {
        border-color: var(--rab-navy);
        background: #f1f5f9;
    }

    .rab-page .rab-unit-option input {
        width: 17px;
        height: 17px;
        margin: 3px 0 0;
        flex-shrink: 0;
        accent-color: var(--rab-navy);
    }

    .rab-page .rab-unit-code {
        display: block;
        font-size: 14px;
        font-weight: 700;
        color: var(--rab-navy);
        margin-bottom: 5px;
    }

    .rab-page .rab-unit-type {
        display: block;
        font-size: 12px;
        color: var(--rab-muted);
        margin-bottom: 8px;
    }

    .rab-page .rab-construction-status {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 5px;
        font-size: 10px;
        font-weight: 600;
        background: #edf2f7;
        color: #475569;
    }

    .rab-page .rab-construction-status.in_progress {
        background: #fff5df;
        color: #926520;
    }

    .rab-page .rab-unit-information {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        background: #f8fafc;
        border: 1px solid var(--rab-border);
        border-radius: 8px;
        padding: 12px 14px;
        color: var(--rab-muted);
        font-size: 12px;
        line-height: 1.6;
        margin-top: 15px;
    }

    .rab-page .rab-unit-information svg {
        flex-shrink: 0;
        width: 16px;
        height: 16px;
        margin-top: 2px;
    }

    .rab-page .rab-form-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        border-top: 1px solid var(--rab-border);
        padding-top: 20px;
        margin-top: 24px;
    }

    .rab-page .rab-count-label {
        font-size: 12px;
        color: var(--rab-muted);
        margin-bottom: 5px;
    }

    .rab-page .rab-count-value {
        font-size: 24px;
        font-weight: 700;
        color: var(--rab-navy);
    }

    .rab-page .rab-primary-button {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        background: var(--rab-navy);
        color: #ffffff;
        border: 1px solid var(--rab-navy);
        border-radius: 8px;
        padding: 12px 20px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }

    .rab-page .rab-primary-button:hover {
        background: #26354c;
    }

    .rab-page .rab-primary-button:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .rab-page .rab-primary-button svg {
        width: 16px;
        height: 16px;
    }

    .rab-page .rab-empty {
        text-align: center;
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        border-radius: 9px;
        padding: 25px;
        color: var(--rab-muted);
        font-size: 13px;
        line-height: 1.7;
    }

    .rab-page .rab-filters {
        display: flex;
        align-items: flex-end;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .rab-page .rab-filter-field {
        min-width: 200px;
        flex: 1;
        max-width: 350px;
    }

    .rab-page .rab-reset-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 11px 16px;
        border: 1px solid var(--rab-border);
        border-radius: 8px;
        background: #ffffff;
        color: var(--rab-muted);
        font-size: 13px;
        text-decoration: none;
    }

    .rab-page .rab-tablewrap {
        overflow-x: auto;
        border: 1px solid var(--rab-border);
        border-radius: 9px;
    }

    .rab-page .rab-table {
        width: 100%;
        min-width: 980px;
        border-collapse: collapse;
        font-size: 13px;
    }

    .rab-page .rab-table th {
        background: #f1f5f9;
        color: var(--rab-navy);
        padding: 13px 15px;
        text-align: left;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        border-bottom: 1px solid var(--rab-border);
    }

    .rab-page .rab-table td {
        padding: 16px 15px;
        border-bottom: 1px solid #edf0f4;
        vertical-align: middle;
    }

    .rab-page .rab-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .rab-page .rab-table tbody tr:hover {
        background: #fafbfd;
    }

    .rab-page .rab-project-name {
        font-weight: 600;
        color: var(--rab-navy);
    }

    .rab-page .rab-meta {
        display: block;
        color: var(--rab-muted);
        font-size: 11px;
        line-height: 1.6;
        margin-top: 5px;
    }

    .rab-page .rab-unit-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        max-width: 240px;
    }

    .rab-page .rab-unit-tag {
        font-size: 10px;
        padding: 5px 7px;
        background: #f1f5f9;
        color: #475569;
        border-radius: 5px;
        white-space: nowrap;
    }

    .rab-page .rab-money {
        font-weight: 700;
        white-space: nowrap;
        color: var(--rab-navy);
    }

    .rab-page .rab-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 9px;
        border-radius: 5px;
        font-size: 11px;
        font-weight: 600;
        background: #f1f5f9;
        color: #475569;
        white-space: nowrap;
    }

    .rab-page .rab-status.approved {
        background: #e7f4eb;
        color: #276749;
    }

    .rab-page .rab-status.submitted {
        background: #fff4dc;
        color: #946520;
    }

    .rab-page .rab-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }

    .rab-page .rab-action {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 7px 10px;
        border-radius: 6px;
        border: 1px solid var(--rab-border);
        text-decoration: none;
        color: var(--rab-navy);
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
        background: #ffffff;
    }

    .rab-page .rab-action.main {
        background: var(--rab-navy);
        color: #ffffff;
        border-color: var(--rab-navy);
    }

    .rab-page .rab-pagination-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 18px;
        font-size: 12px;
        color: var(--rab-muted);
    }

    .rab-page .rab-error-box {
        background: #fff5f5;
        border: 1px solid #fecaca;
        color: #991b1b;
        padding: 13px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 13px;
    }

    .rab-page .rab-error-box ul {
        padding-left: 20px;
        margin: 8px 0 0;
    }

    @media (max-width: 1000px) {
        .rab-page .rab-unit-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .rab-page .rab-form-grid,
        .rab-page .rab-unit-grid {
            grid-template-columns: 1fr;
        }

        .rab-page .rab-panel-header,
        .rab-page .rab-panel-body {
            padding: 17px;
        }

        .rab-page .rab-heading {
            font-size: 22px;
        }

        .rab-page .rab-form-footer .rab-primary-button {
            width: 100%;
        }

        .rab-page .rab-filter-field {
            max-width: none;
            min-width: 100%;
        }
    }
</style>

<div class="rab-page">

    <h1 class="rab-heading">
        Kelola RAB Pembangunan
    </h1>

    @if($errors->any())
        <div class="rab-error-box" role="alert">
            <strong>Mohon periksa kembali penginputan.</strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FORM PEMBUATAN RAB --}}

    @if($canManage)

        <section class="rab-panel">

            <div class="rab-panel-header">

                <div class="rab-header-icon">
                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <rect x="5" y="4" width="14"
                              height="18" rx="2"/>

                        <rect x="9" y="2" width="6"
                              height="4" rx="1"/>

                        <path d="M9 11h6M9 15h6M9 19h4"/>

                    </svg>
                </div>

                <div>
                    <h2>Buat RAB Pembangunan</h2>

                    <p>
                        Susun anggaran berdasarkan proyek
                        dan periode pembangunan properti.
                    </p>
                </div>

            </div>

            <div class="rab-panel-body">

                <form
                    id="rab-create-form"
                    action="{{ route('provesta.rab.store') }}"
                    method="POST">

                    @csrf

                    <div class="rab-section-title">
                        Informasi Proyek Pembangunan
                    </div>

                    <div class="rab-form-grid">

                        <label class="rab-field rab-full">

                            <span class="rab-field-label">
                                Nama Proyek Pembangunan
                                <span class="rab-required">*</span>
                            </span>

                            <input
                                type="text"
                                name="project_name"
                                maxlength="255"
                                value="{{ old('project_name') }}"
                                placeholder="Contoh: Pembangunan Tahap II"
                                required>

                        </label>

                        <label class="rab-field">

                            <span class="rab-field-label">
                                Tanggal Mulai Pembangunan
                                <span class="rab-required">*</span>
                            </span>

                            <input
                                type="date"
                                id="rab-start-date"
                                name="start_date"
                                value="{{ old('start_date') }}"
                                required>

                        </label>

                        <label class="rab-field">

                            <span class="rab-field-label">
                                Target Selesai Pembangunan
                                <span class="rab-required">*</span>
                            </span>

                            <input
                                type="date"
                                id="rab-end-date"
                                name="end_date"
                                value="{{ old('end_date') }}"
                                required>

                        </label>

                    </div>

                    <hr class="rab-divider">

                    <div class="rab-section-title">
                        Pemilihan Unit Pembangunan
                    </div>

                    <div class="rab-help">
                        Pilih satu atau beberapa unit yang akan
                        dibangun dalam proyek ini.
                    </div>

                    <div class="rab-unit-toolbar"
                         style="margin-top:16px;">

                        <div class="rab-help">
                            <strong>
                                {{ $eligibleUnits->count() }} unit
                            </strong>
                            tersedia untuk RAB baru.
                        </div>

                        @if($eligibleUnits->isNotEmpty())

                            <div class="rab-unit-tools">

                                <button
                                    type="button"
                                    class="rab-small-button"
                                    id="rab-select-all">
                                    Pilih Semua
                                </button>

                                <button
                                    type="button"
                                    class="rab-small-button"
                                    id="rab-clear-all">
                                    Kosongkan
                                </button>

                            </div>

                        @endif

                    </div>

                    @php
                        $oldUnitIds = collect((array) old('unit_ids', []))
                            ->map(fn ($id) => (string) $id)
                            ->all();
                    @endphp

                    @if($eligibleUnits->isNotEmpty())

                        <div class="rab-unit-grid">

                            @foreach($eligibleUnits as $unit)

                                <label class="rab-unit-option">

                                    <input
                                        type="checkbox"
                                        class="rab-unit-checkbox"
                                        name="unit_ids[]"
                                        value="{{ $unit->id }}"
                                        @checked(in_array(
                                            (string) $unit->id,
                                            $oldUnitIds,
                                            true
                                        ))>

                                    <div>

                                        <span class="rab-unit-code">
                                            {{ $unit->code }}
                                        </span>

                                        <span class="rab-unit-type">
                                            {{ $unit->type }}
                                        </span>

                                        <span class="rab-construction-status {{ $unit->construction_status }}">

                                            @if($unit->construction_status === 'in_progress')
                                                Dalam Pembangunan
                                            @else
                                                Belum Dibangun
                                            @endif

                                        </span>

                                    </div>

                                </label>

                            @endforeach

                        </div>

                    @else

                        <div class="rab-empty">
                            <strong>
                                Tidak ada unit yang tersedia.
                            </strong>

                            <br>

                            Tambahkan unit baru atau atur status
                            pembangunannya melalui Data Unit.
                        </div>

                    @endif

                    @if($excludedUnitCount > 0)

                        <div class="rab-unit-information">

                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.8">

                                <circle cx="12" cy="12" r="10"/>
                                <path d="M12 11v5M12 7h.01"/>

                            </svg>

                            <span>
                                {{ $excludedUnitCount }} unit tidak
                                ditampilkan karena sudah selesai
                                dibangun, sudah terikat RAB sebelumnya,
                                atau belum memiliki status pembangunan
                                yang sesuai.
                            </span>

                        </div>

                    @endif

                    <hr class="rab-divider">

                    <label class="rab-field">

                        <span class="rab-field-label">
                            Catatan Pembangunan (Opsional)
                        </span>

                        <textarea
                            name="notes"
                            maxlength="2000"
                            placeholder="Masukkan keterangan tambahan mengenai proyek pembangunan.">{{ old('notes') }}</textarea>

                    </label>

                    <div class="rab-form-footer">

                        <div>

                            <div class="rab-count-label">
                                Total Unit Pembangunan
                            </div>

                            <div class="rab-count-value">
                                <span id="rab-selected-count">0</span>
                                Unit
                            </div>

                        </div>

                        <button
                            type="submit"
                            class="rab-primary-button primary"
                            id="rab-create-button"
                            @disabled($eligibleUnits->isEmpty())>

                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round">

                                <path d="M12 5v14M5 12h14"/>

                            </svg>

                            Buat RAB

                        </button>

                    </div>

                </form>

            </div>

        </section>

    @endif

    {{-- DAFTAR RAB PEMBANGUNAN --}}

    <section class="rab-panel">

        <div class="rab-panel-header">

            <div class="rab-header-icon">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M4 4h6l2 3h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/>

                    <path d="M7 12h10M7 16h7"/>

                </svg>

            </div>

            <div>

                <h2>Daftar RAB Pembangunan</h2>

                <p>
                    Riwayat anggaran, periode pembangunan,
                    dan status persetujuan Owner.
                </p>

            </div>

        </div>

        <div class="rab-panel-body">

            <form
                class="rab-filters"
                method="GET"
                action="{{ route('provesta.rab.index') }}">

                <label class="rab-field rab-filter-field">

                    <span class="rab-field-label">
                        Filter Berdasarkan Unit
                    </span>

                    <select name="unit_id">

                        <option value="">
                            Semua Unit
                        </option>

                        @foreach($units as $unit)

                            <option
                                value="{{ $unit->id }}"
                                @selected(
                                    request('unit_id') == $unit->id
                                )>

                                {{ $unit->code }}

                            </option>

                        @endforeach

                    </select>

                </label>

                <button
                    type="submit"
                    class="rab-primary-button">

                    Filter

                </button>

                <a
                    class="rab-reset-button"
                    href="{{ route('provesta.rab.index') }}">

                    Reset

                </a>

            </form>

            <div class="rab-tablewrap">

                <table class="rab-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nomor RAB</th>
                            <th>Proyek Pembangunan</th>
                            <th>Periode</th>
                            <th>Unit Pembangunan</th>
                            <th>Nilai RAB</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($budgets as $budget)

                            @php

                                $project = $budget->project;

                                $budgetUnits = $project?->units
                                    ?? collect(
                                        $budget->unit
                                            ? [$budget->unit]
                                            : []
                                    );

                                $displayStatus =
                                    $budget->status === 'draft'
                                        ? 'submitted'
                                        : $budget->status;

                            @endphp

                            <tr>

                                <td>
                                    {{ $budgets->firstItem() + $loop->index }}
                                </td>

                                <td>

                                    <strong>
                                        {{ $budget->budget_number }}
                                    </strong>

                                    <span class="rab-meta">
                                        Revisi {{ $budget->revision_number }}
                                    </span>

                                </td>

                                <td>

                                    <span class="rab-project-name">

                                        {{ $project?->project_name
                                            ?? (
                                                'Pembangunan '
                                                . ($budget->unit?->code ?? '-')
                                            )
                                        }}

                                    </span>

                                </td>

                                <td>

                                    @if(
                                        $project?->start_date
                                        && $project?->end_date
                                    )

                                        <span>
                                            {{ $project->start_date->format('d/m/Y') }}
                                        </span>

                                        <span class="rab-meta">
                                            s.d.
                                            {{ $project->end_date->format('d/m/Y') }}
                                        </span>

                                    @else

                                        <span class="rab-meta">
                                            Belum ditentukan
                                        </span>

                                    @endif

                                </td>

                                <td>

                                    <div class="rab-unit-tags">

                                        @foreach($budgetUnits as $unit)

                                            <span class="rab-unit-tag">
                                                {{ $unit->code }}
                                            </span>

                                        @endforeach

                                    </div>

                                    <span class="rab-meta">
                                        {{ $budgetUnits->count() }} Unit
                                    </span>

                                </td>

                                <td>

                                    <span class="rab-money">

                                        {{ \App\Support\DisplayMoney::idr(
                                            $budget->total_amount
                                        ) }}

                                    </span>

                                </td>

                                <td>

                                    <span class="rab-status {{ $displayStatus }}">

                                        @if($budget->is_locked)

                                            <svg
                                                width="12"
                                                height="12"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2">

                                                <rect x="5" y="10"
                                                      width="14"
                                                      height="11" rx="2"/>

                                                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>

                                            </svg>

                                        @endif

                                        {{ ucfirst($displayStatus) }}

                                    </span>

                                    @if($budget->is_locked)

                                        <span class="rab-meta">
                                            Anggaran terkunci
                                        </span>

                                    @endif

                                </td>

                                <td>

                                    <div class="rab-actions">

                                        <a
                                            class="rab-action main"
                                            href="{{ route(
                                                'provesta.rab.show',
                                                $budget
                                            ) }}">

                                            {{
                                                $budget->status === 'submitted'
                                                && !$budget->is_locked
                                                && $canManage
                                                    ? 'Edit RAB'
                                                    : 'Buka RAB'
                                            }}

                                        </a>

                                        @if(auth()->user()->can('realizations.view'))

                                            <a
                                                class="rab-action"
                                                href="{{ route(
                                                    'provesta.rab.variance',
                                                    $budget
                                                ) }}">

                                                Bandingkan

                                            </a>

                                        @endif

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="8"
                                    style="text-align:center;padding:30px;">

                                    Belum ada RAB pembangunan.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="rab-pagination-footer">

                <span>

                    Menampilkan {{ $budgets->count() }}
                    dari {{ $budgets->total() }} RAB pembangunan.

                </span>

                <div class="pagination">

                    {{ $budgets->links() }}

                </div>

            </div>

        </div>

    </section>

</div>

<script>
    (function () {

        const form = document.getElementById('rab-create-form');

        if (!form) {
            return;
        }

        const checkboxes = Array.from(
            form.querySelectorAll('.rab-unit-checkbox')
        );

        const counter = document.getElementById(
            'rab-selected-count'
        );

        const createButton = document.getElementById(
            'rab-create-button'
        );

        const selectAll = document.getElementById(
            'rab-select-all'
        );

        const clearAll = document.getElementById(
            'rab-clear-all'
        );

        const startDate = document.getElementById(
            'rab-start-date'
        );

        const endDate = document.getElementById(
            'rab-end-date'
        );

        function updateSelectedUnits() {

            let count = 0;

            checkboxes.forEach(function (checkbox) {

                const option = checkbox.closest(
                    '.rab-unit-option'
                );

                if (checkbox.checked) {
                    count++;
                }

                if (option) {

                    option.classList.toggle(
                        'is-selected',
                        checkbox.checked
                    );

                }

            });

            counter.textContent = count;

            createButton.disabled = count === 0;

        }

        checkboxes.forEach(function (checkbox) {

            checkbox.addEventListener(
                'change',
                updateSelectedUnits
            );

        });

        if (selectAll) {

            selectAll.addEventListener('click', function () {

                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = true;
                });

                updateSelectedUnits();

            });

        }

        if (clearAll) {

            clearAll.addEventListener('click', function () {

                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = false;
                });

                updateSelectedUnits();

            });

        }

        function updateDateLimit() {

            endDate.min = startDate.value || '';

        }

        startDate.addEventListener(
            'change',
            updateDateLimit
        );

        form.addEventListener('submit', function (event) {

            const selected = checkboxes.some(
                checkbox => checkbox.checked
            );

            if (!selected) {

                event.preventDefault();

                alert(
                    'Pilih minimal satu unit pembangunan.'
                );

            }

        });

        updateDateLimit();
        updateSelectedUnits();

    })();
</script>

@endsection