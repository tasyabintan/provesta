@extends('provesta.layout')
@section('title', 'Laporan Penjualan')
@section('content')
<h1 class="heading">Laporan Pemesanan Unit</h1>
<p class="lead">Nilai pemesanan confirmed bukan otomatis pendapatan yang diakui dalam akuntansi.</p>
@include('provesta.reports.nav')
@include('provesta.reports.filter')
@include('provesta.reports.export-button', ['exportKind' => 'penjualan'])
<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
    <div class="card">Total pemesanan<div class="stat">{{ $count }}</div></div>
    <div class="card">Pemesanan confirmed<div class="stat">{{ $confirmed_count }}</div></div>
    <div class="card">Nilai pemesanan confirmed<div class="stat">{{ \App\Support\DisplayMoney::idr($confirmed_value) }}</div></div>
</div>
<section class="panel"><h2>Daftar Pemesanan</h2><div class="tablewrap"><table><thead><tr><th>Nomor</th><th>Tanggal</th><th>Unit</th><th>Pembeli</th><th>Harga disepakati</th><th>Status</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->booking_number }}</td><td>{{ $row->booking_date?->format('d/m/Y') }}</td><td>{{ $row->unit?->code ?? '-' }}</td><td>{{ $row->buyer?->name ?? '-' }}</td><td>{{ \App\Support\DisplayMoney::idr($row->agreed_price) }}</td><td>{{ ucfirst($row->status) }}</td></tr>
@empty<tr><td colspan="6" class="empty">Tidak ada pemesanan pada filter ini.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $rows->links() }}</div></section>
@endsection
