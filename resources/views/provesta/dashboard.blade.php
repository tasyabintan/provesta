@extends('provesta.layout')
@section('title', 'Dashboard')
@section('content')
<style>
    .pv7-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap}
    .pv7-kicker{font-size:12px;text-transform:uppercase;letter-spacing:.1em;color:#7C90A0;font-weight:700}
    .pv7-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px;margin:0 0 24px}
    .pv7-stat{border:1px solid #e4e8ef;background:#fff;border-radius:15px;padding:20px;min-width:0}
    .pv7-stat small{display:block;color:#68758b;font-weight:550;font-size:13px;margin-bottom:12px}
    .pv7-stat strong{display:block;font-size:25px;color:#162032;line-height:1.25;overflow-wrap:anywhere}
    .pv7-stat span{display:block;font-size:12px;color:#77849a;margin-top:8px}
    .pv7-grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(0,1fr);gap:18px;align-items:start}
    .pv7-barrow{display:grid;grid-template-columns:78px 1fr;gap:12px;align-items:center;margin:13px 0}
    .pv7-barlabel{font-size:12px;color:#64748b}
    .pv7-tracks{display:flex;flex-direction:column;gap:5px}
    .pv7-track{background:#edf1f6;height:12px;border-radius:5px;overflow:hidden}
    .pv7-fill{height:100%;border-radius:5px;background:#162032}
    .pv7-fill.alt{background:#D5A6A5}
    .pv7-legend{display:flex;gap:18px;flex-wrap:wrap;margin:0 0 14px;font-size:12px;color:#64748b}
    .pv7-legend b{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px}
    .pv7-help{font-size:12px;color:#7b8496;margin-top:14px}
    .pv7-actions{display:flex;gap:9px;flex-wrap:wrap;margin-top:17px}
    .pv7-link{border:1px solid #dce0e7;background:white;border-radius:9px;padding:9px 12px;font-size:13px;color:#162032}
    .pv7-link:hover{background:#f5f1de}
    .pv7-mini{display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid #edf0f4;padding:12px 0;font-size:13px}
    .pv7-mini:last-child{border:0}
    .pv7-mini strong{color:#162032}
    @media(max-width:1100px){.pv7-cards{grid-template-columns:repeat(2,minmax(0,1fr))}.pv7-grid{grid-template-columns:1fr}}
    @media(max-width:620px){.pv7-cards{grid-template-columns:1fr}.pv7-stat strong{font-size:23px}}
</style>
<div class="pv7-heading">
    <div>
        <div class="pv7-kicker">{{ $role === 'Owner' ? 'Ringkasan Manajemen' : ($role === 'Pembeli' ? 'Portal Pembeli' : 'Operasional Accounting') }}</div>
        <h1 class="heading">Selamat datang, {{ auth()->user()->name }}!</h1>
        <p class="lead">{{ $role === 'Owner' ? 'Pantau unit, penjualan, pembayaran, dan anggaran secara ringkas.' : ($role === 'Pembeli' ? 'Lihat informasi unit dan pemesanan milik Anda.' : 'Pantau transaksi yang membutuhkan perhatian dan data operasional terbaru.') }}</p>
    </div>
</div>

@if($role === 'Pembeli')
    <div class="pv7-cards">
        <div class="pv7-stat"><small>Total Unit Terdaftar</small><strong>{{ number_format($totalUnits, 0, ',', '.') }}</strong><span>Informasi katalog</span></div>
        <div class="pv7-stat"><small>Unit Tersedia</small><strong>{{ number_format($availableUnits, 0, ',', '.') }}</strong><span>Unit yang dapat dilihat</span></div>
        <div class="pv7-stat"><small>Pemesanan Saya</small><strong>{{ number_format($bookingCount, 0, ',', '.') }}</strong><span>Hanya akun pembeli ini</span></div>
    </div>
    <section class="panel">
        <h2>Pemesanan Saya</h2>
        <div class="tablewrap"><table><thead><tr><th>No. Pemesanan</th><th>Unit</th><th>Harga Disepakati</th><th>Status</th></tr></thead><tbody>
        @forelse($latestBookings as $booking)
            <tr><td>{{ $booking->booking_number }}</td><td>{{ $booking->unit?->code ?? '-' }}</td><td>{{ \App\Support\DisplayMoney::idr($booking->agreed_price) }}</td><td><span class="badge {{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td></tr>
        @empty
            <tr><td colspan="4" class="empty">Belum ada pemesanan.</td></tr>
        @endforelse
        </tbody></table></div>
        <div class="pv7-actions"><a class="pv7-link" href="{{ route('provesta.ui.units') }}">Lihat unit tersedia</a><a class="pv7-link" href="{{ route('provesta.ui.bookings') }}">Riwayat pemesanan saya</a></div>
    </section>
@else
    <div class="pv7-cards">
        <div class="pv7-stat"><small>Total Unit</small><strong>{{ number_format($totalUnits, 0, ',', '.') }}</strong><span>{{ $availableUnits }} tersedia · {{ $reservedUnits }} dipesan · {{ $soldUnits }} terjual</span></div>
        <div class="pv7-stat"><small>Pemesanan Confirmed</small><strong>{{ $confirmedCount }}</strong><span>Jumlah transaksi berstatus confirmed</span></div>
        <div class="pv7-stat"><small>Nilai Pemesanan Confirmed</small><strong>{{ \App\Support\DisplayMoney::idr($confirmedValue) }}</strong><span>Bukan pendapatan yang diakui</span></div>
        <div class="pv7-stat"><small>Pembayaran Terverifikasi</small><strong>{{ \App\Support\DisplayMoney::idr($verifiedPaymentValue) }}</strong><span>{{ $verifiedPaymentCount }} pembayaran · bukan laba</span></div>
        <div class="pv7-stat"><small>Anggaran RAB Disetujui</small><strong>{{ \App\Support\DisplayMoney::idr($approvedBudgetValue) }}</strong><span>{{ $approvedBudgetCount }} RAB approved (agregat semua versi)</span></div>
        <div class="pv7-stat"><small>Realisasi Biaya Tercatat</small><strong>{{ \App\Support\DisplayMoney::idr($realizationValue) }}</strong><span>Belum otomatis berarti kas keluar atau jurnal</span></div>
    </div>

    @if($role === 'Departemen Accounting')
        <div class="notice"><strong>Perlu ditindaklanjuti:</strong> {{ $pendingPaymentCount }} pembayaran pending dan {{ $pendingScreeningCount }} pengajuan screening pending. Verifikasi harus dilakukan setelah pemeriksaan bukti transaksi.</div>
    @else
        <div class="notice">Dashboard Owner bersifat baca-saja. Nilai pemesanan bukan laporan pendapatan; total RAB juga dapat mencakup beberapa versi persetujuan. Gunakan laporan akuntansi final untuk pelaporan resmi.</div>
    @endif

    <div class="pv7-grid">
        <section class="panel">
            <h2>Aktivitas 6 Bulan Terakhir</h2>
            <div class="pv7-legend"><span><b style="background:#162032"></b>Pemesanan confirmed (jumlah)</span><span><b style="background:#D5A6A5"></b>Pembayaran verified (jumlah)</span></div>
            @foreach($periods as $period)
                <div class="pv7-barrow">
                    <div class="pv7-barlabel">{{ $period['label'] }}</div>
                    <div class="pv7-tracks">
                        <div class="pv7-track" title="{{ $period['bookings'] }} pemesanan confirmed"><div class="pv7-fill" style="width:{{ $period['booking_width'] }}%"></div></div>
                        <div class="pv7-track" title="{{ $period['payments'] }} pembayaran verified"><div class="pv7-fill alt" style="width:{{ $period['payment_width'] }}%"></div></div>
                    </div>
                </div>
            @endforeach
            <p class="pv7-help">Grafik menampilkan <strong>jumlah transaksi berdasarkan tanggal dokumen</strong>, bukan nominal pendapatan. Periode menggunakan waktu aplikasi.</p>
        </section>
        <section class="panel">
            <h2>{{ $role === 'Owner' ? 'Ringkasan Portofolio' : 'Ringkasan Operasional' }}</h2>
            <div class="pv7-mini"><span>Unit Tersedia</span><strong>{{ $availableUnits }}</strong></div>
            <div class="pv7-mini"><span>Unit Dipesan</span><strong>{{ $reservedUnits }}</strong></div>
            <div class="pv7-mini"><span>Pembeli Terdaftar</span><strong>{{ $buyerCount }}</strong></div>
            <div class="pv7-mini"><span>Jurnal Posted</span><strong>{{ $postedJournalCount }}</strong></div>
            <div class="pv7-mini"><span>RAB Approved</span><strong>{{ $approvedBudgetCount }}</strong></div>
            @if($role === 'Departemen Accounting')
                <div class="pv7-mini"><span>Pembayaran Pending</span><strong>{{ $pendingPaymentCount }}</strong></div>
                <div class="pv7-mini"><span>Screening Pending</span><strong>{{ $pendingScreeningCount }}</strong></div>
            @endif
            <div class="pv7-actions">
                <a class="pv7-link" href="{{ route('provesta.rab.index') }}">Daftar RAB</a>
                <a class="pv7-link" href="{{ route('provesta.rab.realizations') }}">Realisasi</a>
                @if($role === 'Departemen Accounting')
                    <a class="pv7-link" href="{{ route('provesta.accounting.payments.index') }}">Kelola pembayaran</a>
                @endif
            </div>
        </section>
    </div>

    <section class="panel">
        <h2>Pemesanan Terbaru</h2>
        <div class="tablewrap"><table><thead><tr><th>No. Pemesanan</th><th>Unit</th><th>Pembeli</th><th>Harga Disepakati</th><th>Status</th></tr></thead><tbody>
        @forelse($latestBookings as $booking)
            <tr><td>{{ $booking->booking_number }}</td><td>{{ $booking->unit?->code ?? '-' }}</td><td>{{ $booking->buyer?->name ?? '-' }}</td><td>{{ \App\Support\DisplayMoney::idr($booking->agreed_price) }}</td><td><span class="badge {{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td></tr>
        @empty
            <tr><td colspan="5" class="empty">Belum ada pemesanan.</td></tr>
        @endforelse
        </tbody></table></div>
    </section>

    <section class="panel">
        <h2>Pembayaran Terbaru</h2>
        <div class="tablewrap"><table><thead><tr><th>No. Pembayaran</th><th>Pemesanan</th><th>Tanggal</th><th>Nominal</th><th>Status</th></tr></thead><tbody>
        @forelse($latestPayments as $payment)
            <tr>
                <td>{{ $payment->payment_number }}</td>
                <td>{{ $payment->allocations->first()?->booking?->booking_number ?? '-' }}</td>
                <td>{{ $payment->payment_date?->format('d/m/Y') ?? '-' }}</td>
                <td>{{ \App\Support\DisplayMoney::idr($payment->amount) }}</td>
                <td><span class="badge {{ $payment->status }}">{{ ucfirst($payment->status) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">Belum ada pembayaran.</td></tr>
        @endforelse
        </tbody></table></div>
    </section>
@endif
@endsection
