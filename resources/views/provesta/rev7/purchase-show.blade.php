@extends('provesta.layout')

@section('title','Detail Pembelian Material')

@section('content')

<style>
    .purchase-detail-table thead th {
        background: #162032;
        color: white;
        padding: 13px;
    }

    .purchase-detail-table td {
        padding: 13px;
    }

    .purchase-metadata {
        display: grid;
        grid-template-columns: repeat(2, minmax(0,1fr));
        gap: 20px;
        margin: 20px 0;
    }

    .purchase-meta-label {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 6px;
    }

    .purchase-meta-value {
        font-size: 15px;
        font-weight: 600;
        color: #162032;
    }

    .purchase-notice {
        padding: 15px;
        border-radius: 8px;
        font-size: 13px;
        line-height: 1.7;
        margin-top: 16px;
    }

    .purchase-notice.success {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .purchase-notice.warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    @media(max-width:600px) {

        .purchase-metadata {
            grid-template-columns: 1fr;
        }

    }
</style>

<a
    href="{{ route('provesta.rev7.purchases') }}"
    style="color:#2855a2;text-decoration:none"
>
    ← Kembali ke Pembelian Material
</a>

<h1 class="heading" style="margin-top:16px">
    Detail Pembelian
</h1>

<section class="panel">

    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">

        <div>

            <div style="font-size:12px;color:#64748b">
                Nomor Pembelian
            </div>

            <h2 style="margin:6px 0">
                {{ $purchase->purchase_number }}
            </h2>

        </div>

        @if($isPosted)

            <span style="background:#dcfce7;color:#166534;padding:7px 12px;border-radius:6px;font-size:12px;font-weight:600">
                Posted · Terkunci
            </span>

        @else

            <span style="background:#fef3c7;color:#92400e;padding:7px 12px;border-radius:6px;font-size:12px;font-weight:600">
                {{ $journalStatus }}
            </span>

        @endif

    </div>

    <div class="purchase-metadata">

        <div>

            <div class="purchase-meta-label">
                Supplier
            </div>

            <div class="purchase-meta-value">
                {{ $purchase->supplier?->name ?? '-' }}
            </div>

        </div>

        <div>

            <div class="purchase-meta-label">
                Tanggal Pembelian
            </div>

            <div class="purchase-meta-value">
                {{ $purchase->purchase_date?->format('d/m/Y') }}
            </div>

        </div>

        <div>

            <div class="purchase-meta-label">
                Metode Pembayaran
            </div>

            <div class="purchase-meta-value">
                {{ ucfirst($purchase->payment_method) }}
            </div>

        </div>

        <div>

            <div class="purchase-meta-label">
                Nomor Jurnal
            </div>

            <div class="purchase-meta-value">
                {{ $journal?->journal_number ?? '-' }}
            </div>

        </div>

    </div>

    <h2>Rincian Material</h2>

    <div class="tablewrap">

        <table class="purchase-detail-table">

            <thead>

                <tr>
                    <th>No.</th>
                    <th>Material</th>
                    <th>Jumlah</th>
                    <th>Satuan</th>
                    <th>Harga Satuan</th>
                    <th>Total</th>
                </tr>

            </thead>

            <tbody>

                @forelse($purchase->details as $d)

                    <tr>

                        <td>
                            {{ $loop->iteration }}
                        </td>

                        <td>
                            {{ $d->material?->name ?? '-' }}
                        </td>

                        <td>
                            {{ $d->quantity }}
                        </td>

                        <td>
                            {{ $d->material?->unit_name ?? '-' }}
                        </td>

                        <td style="white-space:nowrap">

                            {{ \App\Support\DisplayMoney::idr(
                                $d->unit_price
                            ) }}

                        </td>

                        <td style="white-space:nowrap">

                            {{ \App\Support\DisplayMoney::idr(
                                $d->total_amount
                            ) }}

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6">
                            Belum ada rincian pembelian.
                        </td>

                    </tr>

                @endforelse

            </tbody>

            <tfoot>

                <tr style="background:#f8fafc;font-weight:700">

                    <td colspan="5" style="text-align:right">
                        Total Pembelian
                    </td>

                    <td style="white-space:nowrap">

                        {{ \App\Support\DisplayMoney::idr(
                            $purchase->total_amount
                        ) }}

                    </td>

                </tr>

            </tfoot>

        </table>

    </div>

    @if($isPosted)

        <div class="purchase-notice success">

            <strong>Jurnal telah diposting.</strong>

            <br>

            Transaksi pembelian ini telah dicatat dalam
            Jurnal Umum dengan nomor
            {{ $journal->journal_number }}.

            Transaksi tidak dapat diedit secara langsung
            untuk menjaga konsistensi pencatatan akuntansi.

        </div>

    @else

        <div class="purchase-notice warning">

            <strong>{{ $journalStatus }}</strong>

            <br>

            @if($hasJournal)

                Jurnal transaksi ini belum berstatus posted.
                Pengeditan transaksi sementara dinonaktifkan.

            @else

                Pembelian ini merupakan transaksi historis
                yang belum memiliki jurnal.

                Transaksi perlu direkonsiliasi oleh
                Departemen Accounting sebelum diposting.

            @endif

        </div>

    @endif

</section>

@endsection