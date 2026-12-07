@extends('provesta.layout')
@section('title','Laporan RAB Unit')
@section('content')
<h1 class="heading">Laporan RAB Unit</h1>
<p class="lead">Daftar versi RAB per unit. Filter tanggal mengikuti tanggal RAB dibuat, bukan tanggal persetujuan.</p>
@include('provesta.reports.budget-nav')
@include('provesta.reports.filter')
@include('provesta.reports.export-button', ['exportKind' => 'rab'])
<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(210px,1fr))">
 <div class="card">Jumlah RAB<div class="stat">{{ $count }}</div></div>
 <div class="card">RAB Approved<div class="stat">{{ $approvedCount }}</div></div>
 <div class="card">Total RAB Approved<div class="stat">{{ \App\Support\DisplayMoney::idr($approvedTotal) }}</div></div>
</div>
<div class="notice">Total seluruh versi RAB approved dapat menghitung revisi yang berbeda. Jangan menganggapnya otomatis sebagai anggaran aktif per unit.</div>
<section class="panel"><h2>Daftar RAB</h2><div class="tablewrap"><table><thead><tr><th>Nomor RAB</th><th>Unit</th><th>Revisi</th><th>Tanggal dibuat</th><th>Total</th><th>Status</th><th>Detail</th></tr></thead><tbody>
@forelse($rows as $row)
<tr><td>{{ $row->budget_number }}</td><td>{{ $row->unit?->code ?? '-' }}</td><td>{{ $row->revision_number }}</td><td>{{ $row->created_at?->format('d/m/Y') }}</td><td>{{ \App\Support\DisplayMoney::idr($row->total_amount) }}</td><td><span class="badge {{ $row->status }}">{{ ucfirst($row->status) }}</span></td><td><a href="{{ route('provesta.rab.show',$row) }}" style="text-decoration:underline">Buka</a></td></tr>
@empty<tr><td colspan="7" class="empty">Tidak ada RAB pada filter ini.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $rows->links() }}</div></section>
@endsection
