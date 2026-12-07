@extends('provesta.layout')
@section('title', 'Pembayaran Saya')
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
<h1 class="heading">Riwayat Pembayaran Saya</h1>
<p class="lead">Hanya alokasi pembayaran yang terkait dengan pemesanan akun Anda.</p>
@if(!$buyer)<div class="bp-alert">Akun belum terhubung dengan profil pembeli. Hubungi Accounting.</div>@endif
<div class="bp-alert">Pembayaran yang menunggu verifikasi belum mengurangi tagihan. Jumlah yang ditampilkan adalah <strong>alokasi pembayaran untuk pemesanan Anda</strong>, bukan seluruh nominal pembayaran apabila dialokasikan ke transaksi lain.</div>
@if($nextDue)
<section class="panel" aria-label="Tagihan terdekat" style="border-left:5px solid #D5A6A5">
 <h2>Termin belum lunas — jatuh tempo terdekat</h2>
 <p><strong>{{ $nextDue['booking_number'] }} · {{ $nextDue['unit'] }} · Termin {{ $nextDue['number'] }}</strong></p>
 <p>Jatuh tempo: {{ $nextDue['due_date'] ?? '-' }}</p>
 <p class="heading" style="font-size:22px">{{ \App\Support\DisplayMoney::idr($nextDue['remaining']) }}</p>
 <p class="subtle">Termin lewat jatuh tempo yang masih belum lunas diprioritaskan. Pengajuan menunggu verifikasi tidak bisa dikirim ulang.</p>
 <p><a class="primary" style="display:inline-block" href="{{ route('provesta.buyer.payment-proof.create') }}">Bayar Termin Ini</a></p>
</section>
@endif
@if(!$nextDue)
<p class="notice">Tidak ada termin yang dapat diajukan sekarang. Jika masih ada pengajuan menunggu verifikasi, periksa statusnya pada daftar pembayaran.</p>
@endif
<section class="panel"><h2>Daftar Pembayaran</h2>
<div class="tablewrap"><table><thead><tr><th>No. Pembayaran</th><th>Pemesanan</th><th>Termin</th><th>Tanggal</th><th>Jenis</th><th>Alokasi</th><th>Status</th><th>Bukti transfer</th></tr></thead><tbody>
@forelse($allocations as $allocation)
<tr><td>{{ $allocation->payment?->payment_number ?? '-' }}</td><td>{{ $allocation->booking?->booking_number ?? '-' }}</td><td>{{ $allocation->installmentSchedule?->installment_number ?? '-' }}</td><td>{{ $allocation->payment?->payment_date?->format('d/m/Y') ?? '-' }}</td><td>{{ ['DP'=>'Uang Muka (DP)', 'INSTALLMENT'=>'Cicilan', 'FULL'=>'Pelunasan', 'OTHER'=>'Lainnya'][strtoupper($allocation->payment?->payment_type ?? '')] ?? ($allocation->payment?->payment_type ?? '-') }}</td><td>{{ \App\Support\DisplayMoney::idr($allocation->allocated_amount) }}</td><td><span class="badge {{ $allocation->payment?->status ?? '' }}">{{ ['pending'=>'Menunggu', 'verified'=>'Terverifikasi', 'rejected'=>'Ditolak'][$allocation->payment?->status ?? ''] ?? ($allocation->payment?->status ?? '-') }}</span></td><td>
@if($allocation->payment?->proof_path)
  <a href="{{ route('provesta.payments.proof.preview', $allocation->payment) }}" target="_blank" rel="noopener">Lihat bukti</a>
@else
  <span class="subtle">Belum ada</span>
@endif
</td></tr>
@empty<tr><td colspan="8" class="empty">Belum ada alokasi pembayaran untuk akun ini.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $allocations->links() }}</div></section>
@endsection
