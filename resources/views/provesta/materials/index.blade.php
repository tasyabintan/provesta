@extends('provesta.layout')
@section('title', 'Master Data Material')
@section('content')
<h1 class="heading">Master Data Material</h1>


@if(auth()->user()->hasRole('Departemen Accounting'))
<section class="panel">
    <h2>Tambah Material</h2>
    <form method="POST" action="{{ route('provesta.materials.store') }}" class="accounting-form">
        @csrf
        <label>Nama material<input name="name" value="{{ old('name') }}" placeholder="Contoh: Semen Portland" required minlength="3" maxlength="255"></label>
        <label>Satuan<input name="unit_name" value="{{ old('unit_name') }}" placeholder="Contoh: sak" required minlength="1" maxlength="30"></label>
        <label>Harga acuan (Rp)<input name="reference_price" value="{{ old('reference_price') }}" type="number" required min="0.01" max="99999999999999.99" step="0.01"></label>
        <div class="form-full"><button type="submit" class="primary">Simpan Material</button></div>
    </form>
</section>
@endif
<section class="panel">
<h2>Daftar Material</h2>
<form class="filters" method="GET" action="{{ route('provesta.materials.index') }}"><input name="q" value="{{ $search }}" placeholder="Cari nama material"><button type="submit">Cari</button></form>
<div class="tablewrap"><table><thead><tr><th>ID Material</th><th>Nama Material</th><th>Satuan</th><th>Harga Acuan</th>@if(auth()->user()->hasRole('Departemen Accounting'))<th>Tindakan</th>@endif</tr></thead><tbody>
@forelse($materials as $material)
<tr><td><strong>MAT-{{ str_pad($material->id, 6, '0', STR_PAD_LEFT) }}</strong></td><td><strong>{{ $material->name }}</strong></td><td>{{ $material->unit_name }}</td><td>{{ \App\Support\DisplayMoney::idr($material->reference_price) }}</td>
@if(auth()->user()->hasRole('Departemen Accounting'))
<td><a class="primary" href="{{ route('provesta.materials.edit', $material) }}" aria-label="Edit material {{ $material->name }}" style="display:inline-flex;align-items:center;gap:6px;text-decoration:none">✎ Edit</a></td>
@endif
</tr>
@empty<tr><td colspan="5" class="empty">Belum ada material.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $materials->links() }}</div>
</section>
@endsection
