@extends('provesta.layout')

@section('title', 'Laporan Penjualan')

@section('content')

@php
    $statusLabels = [
        'pending' => 'Menunggu Persetujuan',
        'confirmed' => 'Dikonfirmasi',
        'rejected' => 'Ditolak',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'canceled' => 'Dibatalkan',
    ];

    $tanggalAwal = request('date_from')
        ?? request('from')
        ?? request('start_date');

    $tanggalAkhir = request('date_to')
        ?? request('to')
        ?? request('end_date');
@endphp

<style>
    /* ==========================================
       LAPORAN PENJUALAN PROVESTA
       ========================================== */

    .sales-actionbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 20px;
    }

    .sales-action {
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

    .sales-action:hover {
        background: #2c384d !important;
    }

    /* Lembar laporan formal */

    .sales-paper {
        box-sizing: border-box;
        width: 100%;
        max-width: 297mm;
        min-height: 210mm;
        padding: 19mm 16mm;
        margin: 0 auto 24px;
        background: #fff !important;
        color: #171717 !important;
        border: 1px solid #e3e3e3;
        box-shadow: 0 7px 26px #1620321c;
        font: 11pt/1.35 'Times New Roman', Times, serif;
    }

    .sales-paper * {
        box-sizing: border-box;
    }

    /* Kop laporan */

    .sales-head {
        text-align: center;
        margin-bottom: 22px;
        padding-bottom: 15px;
        border-bottom: 1px solid #111;
    }

    .sales-head h2 {
        font-size: 16pt;
        margin: 0;
        font-weight: 700;
        color: #111;
    }

    .sales-head h3 {
        font-size: 13pt;
        margin: 3px 0;
        font-weight: 700;
        color: #111;
    }

    .sales-head p {
        font-size: 10pt;
        margin: 3px 0;
        color: #111;
    }

    /* Judul bagian laporan */

    .sales-section-title {
        font-size: 11pt;
        font-weight: 700;
        text-decoration: underline;
        color: #111;
        margin: 24px 0 12px;
    }

    /* Ringkasan penjualan */

    .sales-summary {
        width: 100%;
        border-collapse: collapse;
        font: 11pt/1.35 'Times New Roman', Times, serif;
        color: #111;
        margin-bottom: 24px;
    }

    .sales-summary td {
        border: 0 !important;
        background: transparent !important;
        padding: 6px 2px !important;
        color: #111 !important;
        font-size: 11pt;
    }

    .sales-summary .summary-description {
        width: 65%;
        padding-left: 7mm !important;
    }

    .sales-summary .summary-value {
        width: 35%;
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .sales-summary .summary-total td {
        font-weight: 700;
        padding-top: 10px !important;
        padding-bottom: 9px !important;
    }

    .sales-summary .summary-total .summary-value {
        border-top: 1px solid #111 !important;
        border-bottom: 3px double #111 !important;
    }

    /* Tabel rincian transaksi */

    .sales-tablewrap {
        width: 100%;
        overflow-x: auto;
    }

    .sales-table {
        width: 100%;
        border-collapse: collapse;
        font: 10pt/1.4 'Times New Roman', Times, serif;
        color: #111;
    }

    .sales-table th {
        background: #f2f2f2 !important;
        color: #111 !important;
        font-size: 10pt;
        font-weight: 700;
        padding: 10px 7px !important;
        border-top: 1px solid #111 !important;
        border-bottom: 1px solid #111 !important;
        text-align: left;
        white-space: normal;
        vertical-align: middle;
    }

    .sales-table td {
        background: transparent !important;
        color: #111 !important;
        font-size: 10pt;
        padding: 11px 7px !important;
        border-bottom: 1px solid #d4d4d4 !important;
        vertical-align: top;
    }

    .sales-table tbody tr:last-child td {
        border-bottom: 1px solid #111 !important;
    }

    .sales-table .sales-amount {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .sales-table .sales-date {
        white-space: nowrap;
    }

    .sales-table .sales-status {
        white-space: normal;
    }

    .sales-table .sales-empty {
        padding: 24px 10px !important;
        text-align: center;
        color: #666 !important;
    }

    /* Catatan akuntansi */

    .sales-note {
        margin-top: 26px;
        color: #333;
        font-size: 10pt;
        line-height: 1.5;
    }

    .sales-note strong {
        color: #111;
    }

    .sales-source {
        margin-top: 30px;
        padding-top: 10px;
        border-top: 1px solid #ddd;
        font-size: 9pt;
        color: #666;
    }

    .sales-pagination {
        margin: 18px auto 24px;
        max-width: 297mm;
    }

    .sales-page-info {
        margin-top: 12px;
        font-size: 9pt;
        color: #555;
        text-align: right;
    }

    /* Responsive */

    @media(max-width: 700px) {

        .sales-paper {
            min-height: 0;
            padding: 12mm 7mm;
        }

        .sales-table {
            min-width: 660px;
        }

        .sales-summary {
            font-size: 10pt;
        }

        .sales-summary td {
            font-size: 10pt;
        }

        .sales-summary .summary-description {
            padding-left: 2mm !important;
        }

        .sales-summary .summary-value {
            white-space: normal;
        }

    }

    /* Pengaturan cetak */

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
        .sales-screen-only,
        .sales-pagination,
        .validation-errors {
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

        .sales-paper {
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

        .sales-tablewrap {
            overflow: visible !important;
        }

        .sales-table {
            min-width: 0 !important;
            width: 100% !important;
        }

        .sales-table thead {
            display: table-header-group;
        }

        .sales-table tr,
        .sales-summary tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .sales-head,
        .sales-note {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .sales-section-title {
            break-after: avoid;
            page-break-after: avoid;
        }

        .sales-table th {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }

    }

</style>

{{-- Judul dan navigasi website --}}

<div class="sales-screen-only">

    <h1 class="heading">Laporan Penjualan</h1>

    @if(auth()->user()->hasRole('Owner'))
        <p class="subtle" style="margin-bottom:14px">
            Mode baca saja — Owner dapat melihat dan mencetak laporan.
        </p>
    @endif

    @include('provesta.reports.nav')

    @include('provesta.reports.filter')

    <div class="sales-actionbar">

        <div>
            @include('provesta.reports.export-button', [
                'exportKind' => 'penjualan'
            ])
        </div>

        <button
            class="sales-action"
            type="button"
            onclick="window.print()">
            Cetak / Simpan PDF
        </button>

    </div>

</div>

{{-- Lembar laporan formal --}}

<div class="sales-paper" id="laporan-penjualan">

    <header class="sales-head">

        <h2>PROVESTA</h2>

        <h3>LAPORAN PENJUALAN</h3>

        @if($tanggalAwal && $tanggalAkhir)

            <p>
                Periode {{ $tanggalAwal }}
                sampai {{ $tanggalAkhir }}
            </p>

        @elseif($tanggalAwal)

            <p>Periode mulai {{ $tanggalAwal }}</p>

        @elseif($tanggalAkhir)

            <p>Periode sampai {{ $tanggalAkhir }}</p>

        @else

            <p>Periode sesuai filter laporan</p>

        @endif

        <p>(Dalam Rupiah)</p>

    </header>

    {{-- I. Ringkasan Penjualan --}}

    <h4 class="sales-section-title">
        I. Ringkasan Penjualan
    </h4>

    <table class="sales-summary">

        <tbody>

            <tr>
                <td class="summary-description">
                    Total pemesanan unit
                </td>

                <td class="summary-value">
                    {{ $count }} pemesanan
                </td>
            </tr>

            <tr>
                <td class="summary-description">
                    Jumlah pemesanan dikonfirmasi
                </td>

                <td class="summary-value">
                    {{ $confirmed_count }} pemesanan
                </td>
            </tr>

            <tr class="summary-total">
                <td class="summary-description">
                    Total nilai pemesanan dikonfirmasi
                </td>

                <td class="summary-value">
                    {{ \App\Support\DisplayMoney::idr($confirmed_value) }}
                </td>
            </tr>

        </tbody>

    </table>

    {{-- II. Rincian Transaksi Penjualan --}}

    <h4 class="sales-section-title">
        II. Rincian Transaksi Penjualan
    </h4>

    <div class="sales-tablewrap">

        <table
            class="sales-table"
            aria-label="Rincian transaksi penjualan">

            <thead>

                <tr>
                    <th>Nomor Pemesanan</th>
                    <th>Tanggal</th>
                    <th>Unit</th>
                    <th>Pembeli</th>
                    <th class="sales-amount">Harga Disepakati</th>
                    <th>Status</th>
                </tr>

            </thead>

            <tbody>

                @forelse($rows as $row)

                    <tr>

                        <td>
                            {{ $row->booking_number }}
                        </td>

                        <td class="sales-date">
                            {{ $row->booking_date?->format('d/m/Y') }}
                        </td>

                        <td>
                            {{ $row->unit?->code ?? '-' }}
                        </td>

                        <td>
                            {{ $row->buyer?->name ?? '-' }}
                        </td>

                        <td class="sales-amount">
                            {{ \App\Support\DisplayMoney::idr($row->agreed_price) }}
                        </td>

                        <td class="sales-status">
                            {{ $statusLabels[$row->status] ?? ucfirst($row->status) }}
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="sales-empty">
                            Tidak ada transaksi pemesanan
                            pada filter yang dipilih.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="sales-page-info">
        @if($rows->total() > 0)
            Menampilkan transaksi
            {{ $rows->firstItem() }}
            sampai {{ $rows->lastItem() }}
            dari {{ $rows->total() }} transaksi.
        @endif
    </div>

    {{-- Catatan akuntansi --}}

    <div class="sales-note">

        <strong>Catatan:</strong>

        <p style="margin:5px 0">
            Nilai pemesanan yang telah dikonfirmasi tidak
            secara otomatis merupakan pendapatan yang
            diakui dalam akuntansi. Pengakuan pendapatan
            mengikuti kebijakan akuntansi perusahaan dan
            kriteria pengakuan pendapatan yang berlaku.
        </p>

    </div>

    <footer class="sales-source">
        Sumber: Data transaksi PROVESTA
    </footer>

</div>

{{-- Pagination tetap menggunakan sistem asli --}}

<div class="sales-pagination sales-screen-only">
    <div class="pagination">
        {{ $rows->links() }}
    </div>
</div>

@endsection
