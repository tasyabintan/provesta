@extends('provesta.layout')
@section('title', 'Laporan Cicilan')
@section('content')
<h1 class="heading">Laporan Jadwal Cicilan</h1>
<p class="lead">Filter tanggal mengikuti jatuh tempo, bukan tanggal penerimaan pembayaran.</p>
@include('provesta.reports.nav')
@include('provesta.reports.filter')
@include('provesta.reports.export-button', ['exportKind' => 'cicilan'])
<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))"><div class="card">Jumlah termin<div class="stat">{{ $total_count }}</div></div><div class="card">Termin unpaid<div class="stat">{{ $unpaid_count }}</div></div><div class="card">Total tagihan terjadwal<div class="stat">{{ \App\Support\DisplayMoney::idr($scheduled_total) }}</div></div></div>
<section class="panel"><h2>Jadwal Pembayaran</h2><div class="tablewrap"><table><thead><tr><th>Pemesanan</th><th>Pembeli</th><th>Unit</th><th>Termin</th><th>Jatuh tempo</th><th>Tagihan</th><th>Status</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ $row->booking?->booking_number ?? '-' }}</td><td>{{ $row->booking?->buyer?->name ?? '-' }}</td><td>{{ $row->booking?->unit?->code ?? '-' }}</td><td>{{ $row->installment_number }}</td><td>{{ $row->due_date?->format('d/m/Y') }}</td><td>{{ \App\Support\DisplayMoney::idr($row->amount) }}</td><td>{{ ucfirst($row->status) }}</td></tr>
@empty<tr><td colspan="7" class="empty">Tidak ada jadwal cicilan pada filter ini.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $rows->links() }}</div></section>
@endsection
