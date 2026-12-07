@extends('provesta.layout')
@section('title','Detail Realisasi')
@section('content')
<h1 class="heading">Detail Realisasi — {{ $realization->realization_number }}</h1>
<section class="panel"><p><strong>RAB:</strong> <a href="{{ route('provesta.rab.variance',$realization->budget_id) }}">{{ $realization->budget?->budget_number }}</a> — {{ $realization->budget?->unit?->code }}</p>
<p><strong>Tanggal:</strong> {{ $realization->realization_date?->format('d/m/Y') }}</p><p><strong>Keterangan:</strong> {{ $realization->notes ?: '-' }}</p>
<div class="tablewrap"><table><thead><tr><th>Komponen RAB</th><th>Material</th><th>Jumlah Material</th><th>Harga Satuan</th><th>Total</th></tr></thead><tbody>
@foreach($realization->details as $d)<tr><td>{{ $d->budgetDetail?->work_component }}</td><td>{{ $d->material?->name }}</td><td>{{ $d->quantity }}</td><td>{{ \App\Support\DisplayMoney::idr($d->unit_price) }}</td><td>{{ \App\Support\DisplayMoney::idr($d->total_amount) }}</td></tr>@endforeach
</tbody></table></div><h2>Total Realisasi: {{ \App\Support\DisplayMoney::idr($realization->total_amount) }}</h2></section>
@endsection
