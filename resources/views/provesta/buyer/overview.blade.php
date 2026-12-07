@extends('provesta.layout')
@section('title', 'Portal Pembeli')
@section('content')
<style>
.bp-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px;margin-bottom:22px}
.bp-tile{background:#fff;border:1px solid #e6e9ef;border-radius:14px;padding:20px}
.bp-tile small{display:block;color:#69778b;margin-bottom:9px}.bp-tile strong{font-size:20px;color:#162032}
.bp-links{display:flex;gap:9px;flex-wrap:wrap}.bp-link{display:inline-block;padding:9px 13px;border:1px solid #dce0e7;border-radius:9px;color:#162032;background:#fff}
.bp-link:hover{background:#f5f1de}.bp-alert{background:#f5f1de;color:#5D5347;border-radius:10px;padding:12px 16px;margin-bottom:20px}
.bp-detail{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.bp-detail small{display:block;color:#6d7a8d;margin-bottom:4px}.bp-detail strong{color:#162032}
@media(max-width:800px){.bp-grid{grid-template-columns:1fr 1fr}}
@media(max-width:550px){.bp-grid,.bp-detail{grid-template-columns:1fr}}
</style>
<h1 class="heading">Portal Pembeli</h1>
<p class="lead">Informasi transaksi, pemeriksaan pembeli, dan cicilan yang terhubung dengan akun Anda.</p>
@if(!$buyer)
    <div class="bp-alert" role="status">Akun ini belum terhubung dengan profil pembeli. Silakan lengkapi profil Anda terlebih dahulu. <a href="{{ route('provesta.buyer.profile') }}" style="text-decoration:underline;font-weight:700">Isi Profil Saya</a>.</div>
@else
    <div class="bp-grid">
        <div class="bp-tile"><small>Nama Pembeli</small><strong>{{ $buyer->name }}</strong></div>
        <div class="bp-tile"><small>Jumlah Pemesanan Saya</small><strong>{{ $bookings->total() }}</strong></div>
        <div class="bp-tile"><small>Status Pemeriksaan Terakhir</small><strong>{{ $screening ? (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$screening->status] ?? $screening->status) : 'Belum ada' }}</strong></div>
    </div>
    <div class="bp-links" style="margin-bottom:20px">
        <a class="bp-link" href="{{ route('provesta.buyer.profile') }}">Ubah Data Diri</a>
        <a class="bp-link" href="{{ route('provesta.buyer.screenings') }}">Status Pemeriksaan</a>
        <a class="bp-link" href="{{ route('provesta.buyer.payments') }}">Riwayat Pembayaran Saya</a>
        <a class="bp-link" href="{{ route('provesta.ui.units') }}">Lihat Unit Tersedia</a>
    </div>
    <section class="panel"><h2>Transaksi Saya</h2>
        <div class="tablewrap"><table><thead><tr><th>No. Pemesanan</th><th>Unit</th><th>Tanggal</th><th>Harga Disepakati</th><th>Status</th><th>Detail</th></tr></thead><tbody>
        @forelse($bookings as $booking)
            <tr><td>{{ $booking->booking_number }}</td><td>{{ $booking->unit?->code ?? '-' }}</td><td>{{ $booking->booking_date?->format('d/m/Y') }}</td><td>{{ \App\Support\DisplayMoney::idr($booking->agreed_price) }}</td><td><span class="badge {{ $booking->status }}">{{ ['pending'=>'Menunggu', 'confirmed'=>'Disetujui', 'rejected'=>'Ditolak', 'cancelled'=>'Dibatalkan', 'completed'=>'Selesai'][$booking->status] ?? $booking->status }}</span></td><td><a class="bp-link" href="{{ route('provesta.buyer.booking', $booking) }}">Lihat transaksi</a></td></tr>
        @empty
            <tr><td colspan="6" class="empty">Belum ada pemesanan yang terhubung dengan akun ini.</td></tr>
        @endforelse
        </tbody></table></div><div class="pagination">{{ $bookings->links() }}</div>
    </section>
@endif
@endsection
