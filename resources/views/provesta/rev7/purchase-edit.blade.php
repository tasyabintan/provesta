@extends('provesta.layout')
@section('title','Edit Pembelian Material')
@section('content')
<h1 class="heading">Edit Pembelian — {{ $purchase->purchase_number }}</h1>
<section class="panel">
<form method="POST" action="{{ route('provesta.rev7.purchases.update',$purchase) }}" class="accounting-form">@csrf @method('PATCH')
<label>Supplier<select required name="supplier_id">@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id',$purchase->supplier_id)==$s->id)>{{ $s->name }}</option>@endforeach</select></label>
<label>Tanggal pembelian<input required type="date" name="purchase_date" value="{{ old('purchase_date',$purchase->purchase_date?->format('Y-m-d')) }}"></label>
<label>Metode pembayaran<select required name="payment_method">@foreach(['tunai'=>'Tunai','transfer'=>'Transfer','kredit'=>'Kredit'] as $key=>$value)<option value="{{ $key }}" @selected(old('payment_method',$purchase->payment_method)===$key)>{{ $value }}</option>@endforeach</select></label>
<div class="form-full"><h2>Detail Pembelian</h2><div class="tablewrap"><table><thead><tr><th>Material</th><th>Jumlah</th><th>Satuan</th><th>Harga (Rp)</th></tr></thead><tbody>
@php $lines=old('items',$purchase->details->map(fn($d)=>['material_id'=>$d->material_id,'quantity'=>$d->quantity,'unit_price'=>$d->unit_price])->toArray()); @endphp
@foreach($lines as $i=>$line)<tr><td><select name="items[{{ $i }}][material_id]" required>@foreach($materials as $m)<option value="{{ $m->id }}" @selected(($line['material_id']??null)==$m->id)>{{ $m->name }} ({{ $m->unit_name }})</option>@endforeach</select></td><td><input type="number" min="0.001" step="0.001" name="items[{{ $i }}][quantity]" value="{{ $line['quantity']??'' }}" required></td><td>{{ $materials->firstWhere('id',(int)($line['material_id']??0))?->unit_name }}</td><td><input type="number" min="0" step="0.01" name="items[{{ $i }}][unit_price]" value="{{ $line['unit_price']??'' }}" required></td></tr>@endforeach
</tbody></table></div></div>
<div class="form-full"><button class="primary" type="submit">Simpan Perubahan</button> <a href="{{ route('provesta.rev7.purchases.show',$purchase) }}">Batal</a></div>
</form></section>
@endsection
