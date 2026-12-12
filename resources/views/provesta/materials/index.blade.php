@extends('provesta.layout')
@section('title', 'Master Data Material')
@section('content')
<style>
.material-panel{overflow:hidden}
.material-header{display:flex;align-items:center;gap:15px;background:#162032;color:#fff;padding:21px 24px;margin:-24px -24px 24px}
.material-header h2{font-size:23px;line-height:1.3;color:#fff;margin:0 0 5px}
.material-header p{font-size:13px;color:#d6dce8;margin:0}
.material-icon{display:grid;place-items:center;flex-shrink:0;width:48px;height:48px;border-radius:12px;background:#2c384d;color:#d5a6a5}
.material-section{font-size:12px;font-weight:750;letter-spacing:1px;text-transform:uppercase;color:#5d6880;border-bottom:1px solid #e6e9ef;padding:8px 0}
.material-footer{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;border-top:1px solid #e6e9ef;padding-top:16px}
@media(max-width:700px){.material-header{margin:-16px -16px 18px;padding:16px;gap:12px}.material-header h2{font-size:20px}.material-footer .primary{width:100%}}
</style>
<h1 class="heading">Master Data Material</h1>


@if(auth()->user()->hasRole('Departemen Accounting'))
<section class="panel material-panel">
    <div class="material-header">
        <span class="material-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 3 7v10l9 4 9-4V7zM3 7l9 4 9-4M12 11v10"/><path d="m7.5 5 9 4"/></svg></span>
        <div><h2>Tambah Material Baru</h2><p>Daftarkan material pembangunan baru ke dalam sistem PROVESTA.</p></div>
    </div>
    <form method="POST" action="{{ route('provesta.materials.store') }}" class="accounting-form">
        @csrf
        <div class="form-full material-section">Informasi Material</div>
        <label>Nama material<input name="name" required maxlength="255" value="{{ old('name') }}" placeholder="Contoh: Semen Portland"></label>
        <label>Satuan<input name="unit_name" required maxlength="30" value="{{ old('unit_name') }}" placeholder="Contoh: sak"></label>
        <label>Harga acuan (Rp)<input type="number" step="0.01" min="0" name="reference_price" required value="{{ old('reference_price', '0') }}"></label>
        <div class="form-full material-footer"><button type="submit" class="primary">+ Simpan Material Baru</button></div>
    </form>
</section>
@endif
<section class="panel material-panel">
    <div class="material-header">
        <span class="material-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M3 14h18M9 9v11"/></svg></span>
        <div><h2>Daftar Material</h2><p>Lihat data material, satuan, dan harga acuan pembangunan.</p></div>
    </div>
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
