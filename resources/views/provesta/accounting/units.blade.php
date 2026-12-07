@extends('provesta.layout')
@section('title', 'Kelola Katalog Unit')
@section('content')
<style>.unit-thumb{width:90px;height:64px;object-fit:cover;border-radius:8px;background:#f5f1de}.upload-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.upload-row input{max-width:215px}.upload-row button{white-space:nowrap}</style>
<h1 class="heading">Kelola Katalog Unit</h1>
<p class="lead">Tambah unit dan foto properti. Data yang diubah otomatis tampil pada katalog Pembeli.</p>
<section class="panel"><h2>Tambah Unit Baru</h2>
<form method="POST" action="{{ route('provesta.accounting.units.store') }}" class="accounting-form" enctype="multipart/form-data">
    @csrf
    <label>Kode unit (otomatis)
        <input type="text" value="{{ $previewCode }}" readonly aria-label="Kode unit yang akan disimpan" style="background:#f3f5f8;color:#162032;font-weight:700;cursor:default">
    </label>
    <input type="hidden" name="code_token" value="{{ $previewCodeToken }}">
    <label>Tipe unit <input name="type" maxlength="255" value="{{ old('type') }}" placeholder="Studio"></label>
    <label>Lokasi <input name="location" required maxlength="255" value="{{ old('location') }}" placeholder="Bekasi"></label>
    <label>Harga jual (Rp) <input name="sale_price" required type="number" min="0.01" step="0.01" value="{{ old('sale_price') }}"></label>
    <label class="form-full">Deskripsi <textarea name="description" rows="2">{{ old('description') }}</textarea></label>
    <label class="form-full">Foto unit (JPG, PNG, WebP, maksimal 4 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
    <div class="form-full"><button class="primary" type="submit">Simpan Unit</button></div>
</form></section>
<section class="panel"><h2>Daftar Unit dan Foto</h2>
<form class="filters" method="GET"><input name="q" value="{{ $search }}" placeholder="Cari unit, tipe, lokasi" aria-label="Cari unit"><button type="submit">Cari</button></form>
<div class="tablewrap"><table><thead><tr><th>Foto</th><th>Kode</th><th>Tipe</th><th>Lokasi</th><th>Harga jual</th><th>Status</th><th>Ganti Foto</th></tr></thead><tbody>
@forelse($items as $item)
<tr>
    <td><img class="unit-thumb" loading="lazy" src="{{ $item->image_path ? asset('storage/'.$item->image_path) : asset('images/provesta-unit-placeholder.svg') }}" alt="Foto {{ $item->code }}"></td>
    <td><strong>{{ $item->code }}</strong></td><td>{{ $item->type ?: '-' }}</td><td>{{ $item->location }}</td>
    <td>{{ \App\Support\DisplayMoney::idr($item->sale_price) }}</td>
    <td><span class="badge {{ $item->status }}">{{ ['available'=>'Tersedia','reserved'=>'Dipesan','sold'=>'Terjual'][$item->status] ?? ucfirst($item->status) }}</span></td>
    <td><form method="POST" action="{{ route('provesta.accounting.units.image', $item) }}" enctype="multipart/form-data" class="upload-row">
        @csrf @method('PATCH')
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required aria-label="Foto baru untuk {{ $item->code }}">
        <button type="submit">Unggah</button>
    </form></td>
</tr>
@empty<tr><td colspan="7" class="empty">Belum ada unit.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $items->links() }}</div>
</section>
@endsection
