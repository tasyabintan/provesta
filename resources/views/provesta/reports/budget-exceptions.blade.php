@extends('provesta.layout')
@section('title','Exception Report Anggaran')
@section('content')
<h1 class="heading">Exception Report — Anggaran vs Realisasi</h1>
<p class="lead">Penyimpangan dihitung per komponen pada RAB approved. Filter tanggal berlaku untuk periode realisasi, bukan RAB.</p>
@include('provesta.reports.budget-nav')
@include('provesta.reports.filter')
@include('provesta.reports.export-button', ['exportKind' => 'penyimpangan'])
<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(210px,1fr))">
 <div class="card">Komponen Overbudget<div class="stat">{{ $overCount }}</div></div>
 <div class="card">Total Anggaran Komponen<div class="stat">{{ \App\Support\DisplayMoney::idr(number_format($budgetTotal/100,2,'.','')) }}</div></div>
 <div class="card">Total Realisasi Komponen<div class="stat">{{ \App\Support\DisplayMoney::idr(number_format($actualTotal/100,2,'.','')) }}</div></div>
</div>
<div class="notice">Selisih negatif berarti realisasi melebihi anggaran. Jika ada beberapa versi RAB approved, setiap versi dihitung sendiri. Baris realisasi yang tidak terkait detail RAB tidak termasuk perbandingan komponen ini.</div>
<section class="panel"><h2>Komponen Melebihi Anggaran</h2><div class="tablewrap"><table><thead><tr><th>RAB / Unit</th><th>Komponen</th><th>Anggaran</th><th>Realisasi</th><th>Kelebihan</th></tr></thead><tbody>
@forelse($overRows as $row)
<tr><td>{{ $row['budget']->budget_number }} / {{ $row['budget']->unit?->code }}</td><td>{{ $row['detail']->work_component }} — {{ $row['detail']->material?->name }}</td><td>{{ \App\Support\DisplayMoney::idr(number_format($row['budget_cents']/100,2,'.','')) }}</td><td>{{ \App\Support\DisplayMoney::idr(number_format($row['actual_cents']/100,2,'.','')) }}</td><td style="color:#a52222">{{ \App\Support\DisplayMoney::idr(number_format(abs($row['variance_cents'])/100,2,'.','')) }}</td></tr>
@empty<tr><td colspan="5" class="empty">Tidak ada komponen overbudget pada filter ini.</td></tr>@endforelse
</tbody></table></div></section>
<section class="panel"><h2>Semua Komponen</h2><div class="tablewrap"><table><thead><tr><th>RAB / Unit</th><th>Komponen</th><th>Anggaran</th><th>Realisasi</th><th>Sisa / Selisih</th><th>Kondisi</th></tr></thead><tbody>
@forelse($rows as $row)
<tr><td>{{ $row['budget']->budget_number }} / {{ $row['budget']->unit?->code }}</td><td>{{ $row['detail']->work_component }} — {{ $row['detail']->material?->name }}</td><td>{{ \App\Support\DisplayMoney::idr(number_format($row['budget_cents']/100,2,'.','')) }}</td><td>{{ \App\Support\DisplayMoney::idr(number_format($row['actual_cents']/100,2,'.','')) }}</td><td>{{ \App\Support\DisplayMoney::idr(number_format($row['variance_cents']/100,2,'.','')) }}</td><td><span class="badge {{ $row['over'] ? 'pending' : 'approved' }}">{{ $row['over'] ? 'Overbudget' : 'Dalam anggaran' }}</span></td></tr>
@empty<tr><td colspan="6" class="empty">Tidak ada komponen RAB approved pada filter ini.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
