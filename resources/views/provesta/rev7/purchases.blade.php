@extends('provesta.layout')
@section('title','Pembelian Material')
@section('content')
<h1 class="heading">Pembelian Material</h1><p class="lead">Pembelian dan rincian bahan bangunan berdasarkan supplier.</p>
<div class="notice">Pembelian ini belum membuat jurnal kas, utang, atau persediaan secara otomatis.</div>
@if(auth()->user()->hasRole('Departemen Accounting'))
<section class="panel"><h2>Catat Pembelian Material</h2><form action="{{ route('provesta.rev7.purchases.store') }}" method="POST" class="accounting-form">@csrf
<label>Supplier<select name="supplier_id" required><option value="">Pilih supplier</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></label>
<label>Tanggal pembelian<input type="date" name="purchase_date" value="{{ old('purchase_date', now()->toDateString()) }}" required></label>
<label>Metode pembayaran<select name="payment_method" required><option value="tunai">Tunai</option><option value="transfer">Transfer</option><option value="kredit">Kredit</option></select></label>
<div class="form-full"><strong>Detail Pembelian</strong><div class="tablewrap"><table><thead><tr><th>Material</th><th>Jumlah</th><th>Harga Satuan (Rp)</th><th>Total</th></tr></thead><tbody id="purchase-lines">
@for($i=0;$i<3;$i++)<tr><td><select name="items[{{ $i }}][material_id]"><option value="">Pilih material</option>@foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }} ({{ $m->unit_name }})</option>@endforeach</select></td><td><input type="number" step="0.001" min="0.001" name="items[{{ $i }}][quantity]"></td><td><input type="number" step="0.01" min="0" name="items[{{ $i }}][unit_price]"></td><td class="line-total">Rp0,00</td></tr>@endfor
</tbody></table></div><p id="grand-total"><strong>Total: Rp0,00</strong></p></div>
<div class="form-full"><button class="primary" type="submit">Simpan Pembelian</button></div></form></section>
<script>document.querySelectorAll('#purchase-lines tr').forEach(row=>{const inputs=row.querySelectorAll('input');inputs.forEach(i=>i.addEventListener('input',()=>{let total=0;document.querySelectorAll('#purchase-lines tr').forEach(r=>{const [q,p]=r.querySelectorAll('input');const t=(Number(q.value)||0)*(Number(p.value)||0);r.querySelector('.line-total').textContent=new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR'}).format(t);total+=t});document.getElementById('grand-total').textContent='Total: '+new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR'}).format(total)}))});</script>
@endif
<section class="panel"><h2>Riwayat Pembelian</h2><div class="tablewrap"><table><thead><tr><th>ID Pembelian</th><th>Tanggal</th><th>Supplier</th><th>Metode</th><th>Total</th><th>Rincian</th></tr></thead><tbody>
@forelse($purchases as $p)<tr><td>{{ $p->purchase_number }}</td><td>{{ $p->purchase_date?->format('d/m/Y') }}</td><td>{{ $p->supplier?->name }}</td><td>{{ ucfirst($p->payment_method) }}</td><td>{{ \App\Support\DisplayMoney::idr($p->total_amount) }}</td><td><a href="{{ route('provesta.rev7.purchases.show',$p) }}">Lihat detail</a></td></tr>@empty<tr><td colspan="6">Belum ada pembelian.</td></tr>@endforelse
</tbody></table></div>{{ $purchases->links() }}</section>
@endsection
