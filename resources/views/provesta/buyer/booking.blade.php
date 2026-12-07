@extends('provesta.layout')
@section('title', 'Detail Pemesanan Saya')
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
<p><a class="bp-link" href="{{ route('provesta.buyer.index') }}">← Kembali ke Portal Pembeli</a></p>
<h1 class="heading">{{ $booking->booking_number }}</h1>
<p class="lead">Detail transaksi dan jadwal cicilan unit {{ $booking->unit?->code ?? '-' }}.</p>
<div class="bp-grid">
    <div class="bp-tile"><small>Harga Disepakati</small><strong>{{ \App\Support\DisplayMoney::idr($booking->agreed_price) }}</strong></div>
    <div class="bp-tile"><small>DP Direncanakan</small><strong>{{ \App\Support\DisplayMoney::idr($booking->planned_dp) }}</strong></div>
    <div class="bp-tile"><small>Pembayaran Terverifikasi (Alokasi)</small><strong>{{ \App\Support\DisplayMoney::idr($totalReceived) }}</strong></div>
</div>
<div class="bp-alert">Pembayaran hanya dihitung sebagai diterima setelah diverifikasi oleh Accounting. Nilai DP direncanakan bukan bukti penerimaan kas. Informasi ini bukan kuitansi resmi.</div>
<section class="panel"><h2>Informasi Pemesanan</h2><div class="bp-detail">
    <div><small>Unit</small><strong>{{ $booking->unit?->code ?? '-' }} — {{ $booking->unit?->type ?? '-' }}</strong></div>
    <div><small>Lokasi</small><strong>{{ $booking->unit?->location ?? '-' }}</strong></div>
    <div><small>Tanggal Pemesanan</small><strong>{{ $booking->booking_date?->format('d/m/Y') }}</strong></div>
    <div><small>Status</small><span class="badge {{ $booking->status }}">{{ ['pending'=>'Menunggu', 'confirmed'=>'Disetujui', 'rejected'=>'Ditolak', 'cancelled'=>'Dibatalkan', 'completed'=>'Selesai'][$booking->status] ?? $booking->status }}</span></div>
</div></section>
<section class="panel"><h2>Jadwal Cicilan</h2>
    <div class="tablewrap"><table><thead><tr><th>Termin</th><th>Jatuh Tempo</th><th>Tagihan</th><th>Diterima (Terverifikasi)</th><th>Status</th></tr></thead><tbody>
        @forelse($booking->installments as $installment)
        <tr><td>{{ $installment->installment_number }}</td><td>{{ $installment->due_date?->format('d/m/Y') }}</td><td>{{ \App\Support\DisplayMoney::idr($installment->amount) }}</td><td>{{ \App\Support\DisplayMoney::idr($receivedByInstallment->get($installment->id, '0')) }}</td><td><span class="badge {{ $installment->status }}">{{ ['unpaid'=>'Belum dibayar', 'partial'=>'Dibayar sebagian', 'paid'=>'Lunas', 'overdue'=>'Jatuh tempo'][$installment->status] ?? $installment->status }}</span></td></tr>
        @empty
        <tr><td class="empty" colspan="5">Jadwal cicilan akan dibuat otomatis setelah pengajuan disetujui Accounting.</td></tr>
        @endforelse
    </tbody></table></div>
    <div class="bp-links" style="margin-top:16px"><a class="bp-link" href="{{ route('provesta.buyer.payments') }}">Lihat Riwayat Pembayaran</a></div>
</section>
@endsection
