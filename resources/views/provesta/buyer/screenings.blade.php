@extends('provesta.layout')
@section('title', 'Screening Saya')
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
<h1 class="heading">Status Screening Saya</h1>
<p class="lead">Riwayat keputusan screening atas profil pembeli Anda.</p>
@if(!$buyer)<div class="bp-alert">Akun belum terhubung dengan profil pembeli. Hubungi Accounting.</div>@endif
<section class="panel"><h2>Riwayat Screening</h2>
<div class="tablewrap"><table><thead><tr><th>Tanggal</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
@forelse($screenings as $screening)
<tr><td>{{ $screening->screening_date?->format('d/m/Y') }}</td><td><span class="badge {{ $screening->status }}">{{ ucfirst($screening->status) }}</span></td><td>{{ $screening->notes ?: '-' }}</td></tr>
@empty<tr><td colspan="3" class="empty">Belum ada screening untuk profil Anda.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $screenings->links() }}</div></section>
@endsection
