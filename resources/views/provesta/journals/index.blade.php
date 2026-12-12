@extends('provesta.layout')

@section('title', 'Jurnal Umum')

@section('content')

@php
    $tanggalAwal = request('dari');
    $tanggalAkhir = request('sampai');

    $formatTanggal = static fn ($tanggal) =>
        \Carbon\Carbon::parse($tanggal)
            ->locale('id')
            ->translatedFormat('d F Y');
@endphp

<style>

    /* ==========================================
       JURNAL UMUM PROVESTA
       ========================================== */

    .ju-actionbar {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 20px;
    }

    .ju-filter {
        display: flex;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 10px;
    }

    .ju-filter label {
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 13px;
        color: #162032;
    }

    .ju-filter input[type="date"] {
        padding: 9px 12px;
        border: 1px solid #ccd1da;
        border-radius: 8px;
        background: #fff;
        color: #162032;
        min-height: 42px;
    }

    .ju-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .ju-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 10px 16px;
        background: #162032 !important;
        color: #fff !important;
        border: 0;
        border-radius: 8px;
        text-decoration: none;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
    }

    .ju-action:hover {
        background: #2c384d !important;
    }

    /* Lembar jurnal formal */

    .ju-paper {
        box-sizing: border-box;
        width: 100%;
        max-width: 297mm;
        min-height: 210mm;
        padding: 19mm 12mm;
        margin: 0 auto 24px;
        background: #fff !important;
        color: #171717 !important;
        border: 1px solid #e3e3e3;
        box-shadow: 0 7px 26px #1620321c;
        font: 11pt/1.35 'Times New Roman', Times, serif;
    }

    .ju-paper * {
        box-sizing: border-box;
    }

    /* Kop laporan */

    .ju-head {
        text-align: center;
        margin-bottom: 24px;
    }

    .ju-head h2 {
        font-size: 16pt;
        margin: 0;
        font-weight: 700;
        color: #111;
    }

    .ju-head h3 {
        font-size: 13pt;
        margin: 3px 0;
        font-weight: 700;
        color: #111;
    }

    .ju-head p {
        font-size: 10pt;
        margin: 3px 0;
        color: #111;
    }

    /* Tabel jurnal umum */

    .ju-tablewrap {
        width: 100%;
        overflow-x: auto;
    }

    .ju-table {
        width: 100%;
        min-width: 850px;
        border-collapse: collapse;
        font: 10pt/1.4 'Times New Roman', Times, serif;
        color: #111;
    }

    .ju-table th {
        background: #f0f0f0 !important;
        color: #111 !important;
        font-size: 10pt;
        font-weight: 700;
        padding: 10px 6px !important;
        border: 1px solid #777 !important;
        text-align: center;
        vertical-align: middle;
        white-space: normal;
    }

    .ju-table td {
        background: #fff !important;
        color: #111 !important;
        font-size: 10pt;
        padding: 9px 7px !important;
        border: 1px solid #aaa !important;
        vertical-align: top;
    }

    /* Pengelompokan satu transaksi */

    .ju-table .ju-date {
        white-space: nowrap;
        text-align: center;
    }

    .ju-table .ju-number {
        text-align: center;
        overflow-wrap: anywhere;
    }

    .ju-table .ju-number a {
        color: #2855a2 !important;
        text-decoration: underline;
        font-weight: 600;
    }

    .ju-table .ju-account {
        text-align: left;
        min-width: 135px;
    }

    .ju-table .ju-credit-account {
        display: block;
        padding-left: 15px;
    }

    .ju-table .ju-description {
        min-width: 120px;
        overflow-wrap: anywhere;
    }

    .ju-table .ju-ref {
        text-align: center;
        white-space: nowrap;
    }

    .ju-table .ju-amount {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .ju-table .ju-status {
        text-align: center;
    }

    .ju-table .ju-group-first td {
        border-top: 1.5px solid #555 !important;
    }

    /* Total jurnal */

    .ju-table .ju-total td {
        font-weight: 700;
        background: #f0f0f0 !important;
        border-top: 2px solid #111 !important;
        border-bottom: 3px double #111 !important;
        padding-top: 12px !important;
        padding-bottom: 12px !important;
    }

    .ju-table .ju-total-label {
        text-align: center;
    }

    .ju-table .ju-empty {
        text-align: center;
        padding: 25px 10px !important;
        color: #666 !important;
    }

    /* Informasi keseimbangan jurnal */

    .ju-balance {
        margin-top: 18px;
        font-size: 10pt;
        color: #111;
        line-height: 1.6;
    }

    .ju-balance-ok {
        color: #147344;
        font-weight: 700;
    }

    .ju-balance-error {
        color: #b42335;
        font-weight: 700;
    }

    .ju-source {
        margin-top: 28px;
        padding-top: 10px;
        border-top: 1px solid #ddd;
        color: #666;
        font-size: 9pt;
    }

    .ju-page-info {
        margin-top: 12px;
        font-size: 9pt;
        color: #555;
        text-align: right;
    }

    .ju-pagination {
        max-width: 297mm;
        margin: 18px auto 24px;
    }

    .ju-print-note {
        font-size: 9pt;
        color: #555;
        margin-top: 8px;
    }

    /* Responsive */

    @media(max-width: 700px) {

        .ju-paper {
            min-height: 0;
            padding: 12mm 6mm;
        }

        .ju-filter {
            width: 100%;
        }

        .ju-actions {
            width: 100%;
        }

    }

    /* Pengaturan cetak A4 landscape */

    @page {
        size: A4 landscape;
        margin: 13mm;
    }

    @media print {

        html,
        body {
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .sidebar,
        .topbar,
        .toast-stack,
        .validation-errors,
        .ju-screen-only,
        .ju-pagination {
            display: none !important;
        }

        .shell,
        .main,
        main.content {
            display: block !important;
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .ju-paper {
            width: 100% !important;
            max-width: none !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            box-shadow: none !important;
            background: #fff !important;
            overflow: visible !important;
        }

        .ju-tablewrap {
            overflow: visible !important;
        }

        .ju-table {
            min-width: 0 !important;
            width: 100% !important;
            font-size: 9pt;
        }

        .ju-table th,
        .ju-table td {
            font-size: 9pt !important;
            padding: 6px 4px !important;
        }

        .ju-table .ju-account,
        .ju-table .ju-description {
            min-width: 0 !important;
        }

        .ju-table thead {
            display: table-header-group;
        }

        .ju-table tbody {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .ju-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .ju-table tfoot {
            display: table-row-group;
        }

        .ju-table th,
        .ju-table .ju-total td {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }

        .ju-table .ju-number a {
            color: #111 !important;
            text-decoration: none !important;
        }

        .ju-balance-ok,
        .ju-balance-error {
            color: #111 !important;
        }

    }

</style>

{{-- Judul halaman dan filter periode --}}

<div class="ju-screen-only">

    <h1 class="heading">Jurnal Umum</h1>

    @if(auth()->user()->hasRole('Owner'))

        <p class="subtle" style="margin-bottom:14px">
            Mode baca saja — Owner dapat melihat
            dan mencetak jurnal umum.
        </p>

    @endif

    <div class="ju-actionbar">

        <form
            class="ju-filter"
            action="{{ route('provesta.journals.index') }}"
            method="GET"
        >

            <label>
                Dari tanggal

                <input
                    type="date"
                    name="dari"
                    value="{{ request('dari') }}"
                >
            </label>

            <label>
                Sampai tanggal

                <input
                    type="date"
                    name="sampai"
                    value="{{ request('sampai') }}"
                >
            </label>

            <button class="ju-action" type="submit">
                Tampilkan
            </button>

        </form>

        <div class="ju-actions">

            <a
                class="ju-action"
                href="{{ route('provesta.journals.csv', request()->only(['dari', 'sampai'])) }}"
            >
                Unduh CSV
            </a>

            <button
                class="ju-action"
                type="button"
                onclick="window.print()"
            >
                Cetak / Simpan PDF
            </button>

        </div>

    </div>

</div>

{{-- Lembar Jurnal Umum --}}

<div class="ju-paper" id="laporan-jurnal-umum">

    <header class="ju-head">

        <h2>PROVESTA</h2>

        <h3>JURNAL UMUM</h3>

        @if($tanggalAwal && $tanggalAkhir)

            <p>
                Periode {{ $formatTanggal($tanggalAwal) }}
                sampai {{ $formatTanggal($tanggalAkhir) }}
            </p>

        @elseif($tanggalAwal)

            <p>
                Periode mulai {{ $formatTanggal($tanggalAwal) }}
            </p>

        @elseif($tanggalAkhir)

            <p>
                Periode sampai {{ $formatTanggal($tanggalAkhir) }}
            </p>

        @else

            <p>Periode Seluruh Transaksi</p>

        @endif

        <p>(Dalam Rupiah)</p>

    </header>

    {{-- Tabel jurnal umum --}}

    <div class="ju-tablewrap">

        <table
            class="ju-table"
            aria-label="Laporan jurnal umum"
        >

            <thead>

                <tr>
                    <th>Tanggal</th>
                    <th>No. Jurnal</th>
                    <th>Nama Akun</th>
                    <th>Keterangan</th>
                    <th>Ref.</th>
                    <th>Debit</th>
                    <th>Kredit</th>
                    <th>Status</th>
                </tr>

            </thead>

            @forelse($journals as $journal)

                @php
                    $details = $journal->details
                        ->sortBy(fn ($detail) =>
                            (float) $detail->credit > 0 ? 1 : 0
                        )
                        ->values();

                    $detailCount = max($details->count(), 1);
                @endphp

                <tbody>

                    @forelse($details as $detail)

                        <tr class="{{ $loop->first ? 'ju-group-first' : '' }}">

                            {{-- Tanggal dan nomor jurnal
                                 ditampilkan satu kali --}}

                            @if($loop->first)

                                <td
                                    class="ju-date"
                                    rowspan="{{ $detailCount }}"
                                >
                                    {{ $journal->journal_date?->format('d/m/Y') }}
                                </td>

                                <td
                                    class="ju-number"
                                    rowspan="{{ $detailCount }}"
                                >

                                    <a href="{{ route('provesta.ui.journals.show', $journal) }}">

                                        {{ $journal->journal_number }}

                                    </a>

                                </td>

                            @endif

                            {{-- Nama akun debit dan kredit --}}

                            <td class="ju-account">

                                @if((float) $detail->credit > 0)

                                    <span class="ju-credit-account">

                                        {{ $detail->account?->name ?? '-' }}

                                    </span>

                                @else

                                    {{ $detail->account?->name ?? '-' }}

                                @endif

                            </td>

                            {{-- Keterangan tetap terpisah --}}

                            <td class="ju-description">

                                {{ $detail->description ?: ($journal->description ?: '-') }}

                            </td>

                            {{-- Referensi kode akun COA --}}

                            <td class="ju-ref">

                                {{ $detail->account?->code ?? '-' }}

                            </td>

                            {{-- Debit --}}

                            <td class="ju-amount">

                                @if((float) $detail->debit != 0)

                                    {{ \App\Support\DisplayMoney::idr($detail->debit) }}

                                @endif

                            </td>

                            {{-- Kredit --}}

                            <td class="ju-amount">

                                @if((float) $detail->credit != 0)

                                    {{ \App\Support\DisplayMoney::idr($detail->credit) }}

                                @endif

                            </td>

                            {{-- Status satu kali per jurnal --}}

                            @if($loop->first)

                                <td
                                    class="ju-status"
                                    rowspan="{{ $detailCount }}"
                                >

                                    {{ ucfirst($journal->status) }}

                                </td>

                            @endif

                        </tr>

                    @empty

                        <tr class="ju-group-first">

                            <td class="ju-date">

                                {{ $journal->journal_date?->format('d/m/Y') }}

                            </td>

                            <td class="ju-number">

                                <a href="{{ route('provesta.ui.journals.show', $journal) }}">

                                    {{ $journal->journal_number }}

                                </a>

                            </td>

                            <td colspan="5">

                                Jurnal tanpa baris detail.

                            </td>

                            <td class="ju-status">

                                {{ ucfirst($journal->status) }}

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            @empty

                <tbody>

                    <tr>

                        <td colspan="8" class="ju-empty">

                            Tidak ada jurnal pada periode ini.

                        </td>

                    </tr>

                </tbody>

            @endforelse

            {{-- Total seluruh periode filter --}}

            <tfoot>

                <tr class="ju-total">

                    <td colspan="5" class="ju-total-label">

                        TOTAL SELURUH PERIODE

                    </td>

                    <td class="ju-amount">

                        {{ \App\Support\DisplayMoney::idr($totalDebit) }}

                    </td>

                    <td class="ju-amount">

                        {{ \App\Support\DisplayMoney::idr($totalCredit) }}

                    </td>

                    <td></td>

                </tr>

            </tfoot>

        </table>

    </div>

    {{-- Informasi pagination --}}

    @if($journals->total() > 0)

        <div class="ju-page-info">

            Menampilkan jurnal
            {{ $journals->firstItem() }}
            sampai {{ $journals->lastItem() }}
            dari {{ $journals->total() }} jurnal.

        </div>

    @endif

    {{-- Informasi total debit dan kredit --}}

    <div class="ju-balance">

        <div>

            Selisih total debit dan kredit:

            <strong>

                {{ \App\Support\DisplayMoney::idr($difference) }}

            </strong>

        </div>

        <div>

            Keterangan:

            @if($journals->total() === 0)

                Tidak ada data jurnal.

            @elseif($isBalanced)

                <span class="ju-balance-ok">

                    Total Debit dan Kredit Seimbang

                </span>

            @else

                <span class="ju-balance-error">

                    Total Debit dan Kredit Tidak Seimbang

                </span>

            @endif

        </div>

    </div>

    @if($journals->hasPages())

        <p class="ju-print-note">

            Rincian jurnal pada lembar ini mengikuti halaman
            yang sedang ditampilkan. Total debit dan kredit
            mencakup seluruh periode filter.

        </p>

    @endif

    <footer class="ju-source">

        Sumber: Data jurnal akuntansi PROVESTA

    </footer>

</div>

{{-- Pagination asli tetap dipertahankan --}}

<div class="ju-pagination ju-screen-only">

    <div class="pagination">

        {{ $journals->links() }}

    </div>

</div>

@endsection
