@extends('provesta.layout')
@section('title','Detail Pembelian Material')
@section('content')
<h1 class="heading">Detail Pembelian — {{ $purchase->purchase_number }}</h1>
@if(auth()->user()->hasRole('Departemen Accounting'))<p><a href="{{ route('provesta.rev7.purchases.edit',$purchase) }}" class="primary" style="display:inline-block">✎ Edit Pembelian</a></p>@endif
<section class="panel"><p><strong>Supplier:</strong> {{ $purchase->supplier?->name }}</p><p><strong>Tanggal:</strong> {{ $purchase->purchase_date?->format('d/m/Y') }}</p><p><strong>Metode:</strong> {{ ucfirst($purchase->payment_method) }}</p>
<div class="tablewrap"><table><thead><tr><th>Material</th><th>Jumlah</th><th>Satuan</th><th>Harga</th><th>Total</th></tr></thead><tbody>
@foreach($purchase->details as $d)<tr><td>{{ $d->material?->name }}</td><td>{{ $d->quantity }}</td><td>{{ $d->material?->unit_name }}</td><td>{{ \App\Support\DisplayMoney::idr($d->unit_price) }}</td><td>{{ \App\Support\DisplayMoney::idr($d->total_amount) }}</td></tr>@endforeach
</tbody></table></div><h2>Total: {{ \App\Support\DisplayMoney::idr($purchase->total_amount) }}</h2></section>
@endsection
