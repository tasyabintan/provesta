@extends('provesta.layout')
@section('title', 'Laporan Penerimaan')
@section('content')
<h1 class="heading">Laporan Alokasi Penerimaan Terverifikasi</h1>
<p class="lead">Hanya alokasi dari pembayaran verified yang dihitung. Ini adalah laporan alokasi kas masuk, bukan laporan pendapatan.</p>
@include('provesta.reports.nav')
@include('provesta.reports.filter')
@include('provesta.reports.export-button', ['exportKind' => 'penerimaan'])
<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))"><div class="card">Jumlah alokasi<div class="stat">{{ $allocations_count }}</div></div><div class="card">Total alokasi verified<div class="stat">{{ \App\Support\DisplayMoney::idr($verified_allocated_total) }}</div></div></div>
<section class="panel"><h2>Rincian Alokasi Pembayaran</h2><div class="tablewrap"><table><thead><tr><th>Pembayaran</th><th>Tanggal</th><th>Pemesanan</th><th>Pembeli</th><th>Unit</th><th>Termin</th><th>Jenis</th><th>Alokasi</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->payment?->payment_number ?? '-' }}</td><td>{{ $row->payment?->payment_date?->format('d/m/Y') ?? '-' }}</td><td>{{ $row->booking?->booking_number ?? '-' }}</td><td>{{ $row->booking?->buyer?->name ?? '-' }}</td><td>{{ $row->booking?->unit?->code ?? '-' }}</td><td>{{ $row->installmentSchedule?->installment_number ?? '-' }}</td><td>{{ strtoupper($row->payment?->payment_type ?? '-') }}</td><td>{{ \App\Support\DisplayMoney::idr($row->allocated_amount) }}</td></tr>
@empty<tr><td colspan="8" class="empty">Belum ada alokasi pembayaran terverifikasi.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $rows->links() }}</div></section>
@endsection
