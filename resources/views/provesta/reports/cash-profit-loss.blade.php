@extends('provesta.layout')

@section('title','Laporan Laba Rugi')

@section('content')

<style>
.cb-page{color:#162032}
.cb-panel{background:#fff;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;overflow:hidden}
.cb-head{background:#162032;color:white;padding:22px 25px}
.cb-head h2{color:white;margin:0 0 5px;font-size:18px}
.cb-head p{color:#cbd5e1;margin:0;font-size:12px}
.cb-body{padding:24px}
.cb-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:15px;margin-bottom:22px}
.cb-stat{background:white;border:1px solid #e2e8f0;border-radius:12px;padding:20px}
.cb-stat span{font-size:12px;color:#64748b}
.cb-stat strong{display:block;font-size:24px;margin-top:10px}
.cb-row{display:flex;justify-content:space-between;gap:16px;padding:13px 0;border-bottom:1px solid #edf0f4}
.cb-total{font-weight:700;background:#f1f5f9;padding:14px}
.cb-btn{display:inline-block;background:#162032;color:white;text-decoration:none;border:0;border-radius:7px;padding:11px 18px;cursor:pointer}
.cb-muted{font-size:12px;color:#64748b}
.cb-table{width:100%;border-collapse:collapse;font-size:13px}
.cb-table th,.cb-table td{padding:12px;border-bottom:1px solid #e2e8f0;text-align:left}
.cb-money{text-align:right!important;white-space:nowrap}
@media print{.cb-controls{display:none}}
</style>

@php
    $rupiah = fn ($n) =>
        ($n < 0 ? '-' : '')
        .'Rp'.number_format(abs($n),0,',','.');
@endphp

<div class="cb-page">

    <h1 style="margin-bottom:5px">Laporan Laba Rugi</h1>

    <p class="cb-muted">
        Basis kas — berdasarkan penerimaan dan pengeluaran
        yang telah diposting ke jurnal.
    </p>

    <section class="cb-panel cb-controls">

        <div class="cb-body"
             style="display:flex;align-items:end;gap:15px;flex-wrap:wrap">

            <form method="GET"
                  style="display:flex;align-items:end;gap:12px;flex-wrap:wrap">

                <input type="hidden" name="basis" value="cash">

                <label>
                    Periode Bulan
                    <input type="month"
                           name="bulan"
                           value="{{ $bulan }}"
                           required>
                </label>

                <button class="cb-btn" type="submit">
                    Tampilkan
                </button>

            </form>



            <button class="cb-btn" onclick="window.print()">
                Cetak Laporan
            </button>

        </div>

    </section>

    <div class="cb-grid">

        <div class="cb-stat">
            <span>Total Penerimaan</span>
            <strong style="color:#15803d">
                {{ $rupiah($totalPenerimaan) }}
            </strong>
        </div>

        <div class="cb-stat">
            <span>Total Pengeluaran</span>
            <strong style="color:#b91c1c">
                {{ $rupiah($totalPengeluaran) }}
            </strong>
        </div>

        <div class="cb-stat">
            <span>{{ $surplus >= 0 ? 'Surplus Kas' : 'Defisit Kas' }}</span>
            <strong style="color:{{ $surplus >= 0 ? '#15803d' : '#b91c1c' }}">
                {{ $rupiah($surplus) }}
            </strong>
        </div>

    </div>

    <section class="cb-panel">

        <div class="cb-head">

            <h2>Laporan Penerimaan dan Pengeluaran</h2>

            <p>Periode {{ $bulan }} | PROVESTA</p>

        </div>

        <div class="cb-body">

            <h3>PENERIMAAN</h3>

            @foreach($penerimaan as $nama => $jumlah)

                <div class="cb-row">
                    <span>{{ $nama }}</span>
                    <strong>{{ $rupiah($jumlah) }}</strong>
                </div>

            @endforeach

            <div class="cb-row cb-total">
                <span>Total Penerimaan</span>
                <span>{{ $rupiah($totalPenerimaan) }}</span>
            </div>

            <h3 style="margin-top:25px">PENGELUARAN PEMBANGUNAN</h3>

            @foreach(['Pembelian Material','Biaya Pembangunan'] as $nama)

                <div class="cb-row">
                    <span>{{ $nama }}</span>
                    <strong>{{ $rupiah($pengeluaran[$nama]) }}</strong>
                </div>

            @endforeach

            <div class="cb-row cb-total">
                <span>Total Pengeluaran Pembangunan</span>
                <span>{{ $rupiah($totalPembangunan) }}</span>
            </div>

            <h3 style="margin-top:25px">BEBAN OPERASIONAL</h3>

            <div class="cb-row">
                <span>Beban Operasional Kantor</span>
                <strong>{{ $rupiah($totalOperasional) }}</strong>
            </div>

            <div class="cb-row cb-total">
                <span>Total Seluruh Pengeluaran</span>
                <span>{{ $rupiah($totalPengeluaran) }}</span>
            </div>

            <div style="background:#162032;color:white;border-radius:9px;padding:22px;margin-top:25px;display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap">

                <strong>
                    {{ $surplus >= 0 ? 'SURPLUS KAS' : 'DEFISIT KAS' }}
                </strong>

                <strong style="font-size:24px">
                    {{ $rupiah($surplus) }}
                </strong>

            </div>

            <p class="cb-muted" style="margin-top:16px">
                Pembayaran pembeli langsung diperhitungkan ketika
                kas diterima. Transaksi kredit yang belum dibayar
                dan pemakaian persediaan tanpa arus kas tidak
                dihitung sebagai pengeluaran.
                Surplus kas berbeda dari laba bersih basis akrual.
            </p>

            @if($kasLainMasuk != 0 || $kasLainKeluar != 0)

                <h3>ARUS KAS LAINNYA</h3>

                <div class="cb-row">
                    <span>Penerimaan lainnya</span>
                    <strong>{{ $rupiah($kasLainMasuk) }}</strong>
                </div>

                <div class="cb-row">
                    <span>Pengeluaran lainnya</span>
                    <strong>{{ $rupiah($kasLainKeluar) }}</strong>
                </div>

                <p class="cb-muted">
                    Arus kas lainnya ditampilkan terpisah
                    dan tidak termasuk surplus kegiatan utama.
                </p>

            @endif

        </div>

    </section>

    <section class="cb-panel">

        <div class="cb-head">
            <h2>Rincian Transaksi Kas</h2>
        </div>

        <div class="cb-body" style="overflow-x:auto">

            <table class="cb-table">

                <thead>

                    <tr>
                        <th>Tanggal</th>
                        <th>Jurnal</th>
                        <th>Keterangan</th>
                        <th>Kategori</th>
                        <th class="cb-money">Masuk</th>
                        <th class="cb-money">Keluar</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($transaksi as $row)

                        <tr>

                            <td>{{ $row['tanggal'] }}</td>

                            <td>{{ $row['nomor'] }}</td>

                            <td>{{ $row['keterangan'] }}</td>

                            <td>{{ $row['kategori'] }}</td>

                            <td class="cb-money">
                                {{ $rupiah($row['masuk']) }}
                            </td>

                            <td class="cb-money">
                                {{ $rupiah($row['keluar']) }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" style="text-align:center">
                                Belum ada transaksi pada periode ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

</div>

@endsection