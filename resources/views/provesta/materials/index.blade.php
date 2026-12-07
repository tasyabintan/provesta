@extends('provesta.layout')
@section('title', 'Master Data Material')
@section('content')
<h1 class="heading">Master Data Material</h1>
<p class="lead">Kelola daftar material, satuan, dan harga acuan untuk penyusunan RAB.</p>
<div class="notice">Harga material di sini hanya harga referensi. Perubahan harga acuan tidak mengubah komponen RAB yang sudah disetujui.</div>
@if(auth()->user()->hasRole('Departemen Accounting'))
<section class="panel">
    <h2>Tambah Material</h2>
    <form method="POST" action="{{ route('provesta.materials.store') }}" class="accounting-form">
        @csrf
        <label>Nama material<input name="name" required maxlength="255" value="{{ old('name') }}" placeholder="Contoh: Semen Portland"></label>
        <label>Satuan<input name="unit_name" required maxlength="30" value="{{ old('unit_name') }}" placeholder="Contoh: sak"></label>
        <label>Harga acuan (Rp)<input type="number" step="0.01" min="0" name="reference_price" required value="{{ old('reference_price', '0') }}"></label>
        <div class="form-full"><button type="submit" class="primary">Simpan Material</button></div>
    </form>
</section>
@endif
<section class="panel">
<h2>Daftar Material</h2>
<form class="filters" method="GET" action="{{ route('provesta.materials.index') }}"><input name="q" value="{{ $search }}" placeholder="Cari nama material"><button type="submit">Cari</button></form>
<div class="tablewrap"><table><thead><tr><th>Nama Material</th><th>Satuan</th><th>Harga Acuan</th>@if(auth()->user()->hasRole('Departemen Accounting'))<th>Perbarui</th>@endif</tr></thead><tbody>
@forelse($materials as $material)
<tr><td><strong>{{ $material->name }}</strong></td><td>{{ $material->unit_name }}</td><td>{{ \App\Support\DisplayMoney::idr($material->reference_price) }}</td>
@if(auth()->user()->hasRole('Departemen Accounting'))
<td><form method="POST" action="{{ route('provesta.materials.update', $material) }}" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">@csrf @method('PATCH')<input name="name" aria-label="Nama material" value="{{ $material->name }}" required style="width:170px;padding:9px;border:1px solid #dce0e7;border-radius:8px"><input name="unit_name" aria-label="Satuan" value="{{ $material->unit_name }}" required maxlength="30" style="width:75px;padding:9px;border:1px solid #dce0e7;border-radius:8px"><input name="reference_price" aria-label="Harga acuan" type="number" step="0.01" min="0" value="{{ $material->reference_price }}" required style="width:150px;padding:9px;border:1px solid #dce0e7;border-radius:8px"><button class="primary" type="submit">Simpan</button></form></td>
@endif
</tr>
@empty<tr><td colspan="4" class="empty">Belum ada material.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $materials->links() }}</div>
</section>
@endsection
