@extends('provesta.layout')
@section('title', 'Kelola Katalog Unit')
@section('content')
<style>
.unit-thumb{width:90px;height:64px;object-fit:cover;border-radius:8px;background:#f5f1de}
.unit-edit-action{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border:1px solid #d5a6a5;border-radius:9px;color:#162032;background:#f5f1de;text-decoration:none;font-weight:700;white-space:nowrap}
.unit-edit-action:hover{background:#f0e1df;border-color:#ac7c7b}
.unit-edit-action:focus-visible{outline:3px solid #7c90a0;outline-offset:2px}
.unit-photo-preview{width:165px;height:118px;object-fit:cover;border-radius:10px;border:1px solid #e4e7ee;display:block;margin:9px 0}
.unit-edit-help{font-size:13px;color:#5d6880;margin:7px 0}
</style>
<h1 class="heading">Kelola Katalog Unit</h1>
<p class="lead">Tambah unit atau ubah data dan foto properti. Perubahan langsung tampil pada katalog Pembeli.</p>

@if($editingUnit)
<section class="panel" id="form-unit">
    <h2>Edit Unit — {{ $editingUnit->code }}</h2>
    <p class="unit-edit-help">Hanya unit berstatus Tersedia yang dapat diubah. Kode unit dan status tidak bisa diganti.</p>
    <form method="POST" action="{{ route('provesta.accounting.units.update', $editingUnit) }}" class="accounting-form" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <label>Kode unit
            <input value="{{ $editingUnit->code }}" readonly style="background:#f3f5f8;font-weight:700;color:#162032" aria-label="Kode unit tidak bisa diubah">
        </label>
        <label>Tipe unit
            <input name="type" maxlength="255" value="{{ old('type', $editingUnit->type) }}" placeholder="Studio">
        </label>
        <label>Lokasi
            <input name="location" required maxlength="255" value="{{ old('location', $editingUnit->location) }}" placeholder="Bekasi">
        </label>
        <label>Harga jual (Rp)
            <input name="sale_price" required type="number" min="0.01" step="0.01" value="{{ old('sale_price', $editingUnit->sale_price) }}">
        </label>
        <label class="form-full">Deskripsi
            <textarea name="description" rows="3">{{ old('description', $editingUnit->description) }}</textarea>
        </label>
        <div class="form-full">
            <strong>Foto saat ini</strong>
            <img class="unit-photo-preview" loading="lazy" src="{{ $editingUnit->image_path ? asset('storage/'.$editingUnit->image_path) : asset('images/provesta-unit-placeholder.svg') }}" alt="Foto {{ $editingUnit->code }}">
            <label>Ganti foto unit (opsional, JPG, PNG, WebP maksimal 4 MB)
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            </label>
            <p class="unit-edit-help">Kosongkan jika tidak ingin mengubah foto.</p>
        </div>
        <div class="form-full" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <button class="primary" type="submit">Simpan Perubahan</button>
            <a href="{{ route('provesta.accounting.units') }}" class="unit-edit-action">Batal Edit</a>
        </div>
    </form>
</section>
@else
<section class="panel" id="form-unit">
    <h2>Tambah Unit Baru</h2>
    <form method="POST" action="{{ route('provesta.accounting.units.store') }}" class="accounting-form" enctype="multipart/form-data">
        @csrf
        <label>Kode unit (otomatis)
            <input value="{{ $previewCode }}" readonly aria-label="Kode unit yang akan disimpan" style="background:#f3f5f8;color:#162032;font-weight:700;cursor:default">
        </label>
        <input type="hidden" name="code_token" value="{{ $previewCodeToken }}">
        <label>Tipe unit <input name="type" maxlength="255" value="{{ old('type') }}" placeholder="Studio"></label>
        <label>Lokasi <input name="location" required maxlength="255" value="{{ old('location') }}" placeholder="Bekasi"></label>
        <label>Harga jual (Rp) <input name="sale_price" required type="number" min="0.01" step="0.01" value="{{ old('sale_price') }}"></label>
        <label class="form-full">Deskripsi <textarea name="description" rows="2">{{ old('description') }}</textarea></label>
        <label class="form-full">Foto unit (JPG, PNG, WebP, maksimal 4 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
        <div class="form-full"><button class="primary" type="submit">Simpan Unit</button></div>
    </form>
</section>
@endif

<section class="panel">
    <h2>Daftar Unit dan Foto</h2>
    <form class="filters" method="GET" action="{{ route('provesta.accounting.units') }}">
        <input name="q" value="{{ $search }}" placeholder="Cari unit, tipe, lokasi" aria-label="Cari unit">
        <button type="submit">Cari</button>
    </form>
    <div class="tablewrap">
        <table>
            <thead><tr><th>Foto</th><th>Kode</th><th>Tipe</th><th>Lokasi</th><th>Harga jual</th><th>Status</th><th>Edit</th></tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td><img class="unit-thumb" loading="lazy" src="{{ $item->image_path ? asset('storage/'.$item->image_path) : asset('images/provesta-unit-placeholder.svg') }}" alt="Foto {{ $item->code }}"></td>
                        <td><strong>{{ $item->code }}</strong></td>
                        <td>{{ $item->type ?: '-' }}</td>
                        <td>{{ $item->location }}</td>
                        <td>{{ \App\Support\DisplayMoney::idr($item->sale_price) }}</td>
                        <td><span class="badge {{ $item->status }}">{{ ['available'=>'Tersedia','reserved'=>'Dipesan','sold'=>'Terjual'][$item->status] ?? ucfirst($item->status) }}</span></td>
                        <td>
                            @if($item->status === 'available')
                                <a class="unit-edit-action" href="{{ route('provesta.accounting.units', ['edit' => $item->id]) }}#form-unit" aria-label="Edit unit {{ $item->code }}" title="Edit data dan foto {{ $item->code }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z"/>
                                    </svg>
                                    Edit
                                </a>
                            @else
                                <span class="unit-edit-help" title="Unit telah dipesan atau terjual dan tidak dapat diedit">Terkunci</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada unit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $items->links() }}</div>
</section>
@endsection
