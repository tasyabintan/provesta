@extends('provesta.layout')
@section('title','Master Data Supplier')
@section('content')
<style>
.supplier-panel{overflow:hidden}
.supplier-header{display:flex;align-items:center;gap:15px;background:#162032;color:#fff;padding:21px 24px;margin:-24px -24px 24px}
.supplier-header h2{font-size:23px;line-height:1.3;color:#fff;margin:0 0 5px}
.supplier-header p{font-size:13px;color:#d6dce8;margin:0}
.supplier-icon{display:grid;place-items:center;flex-shrink:0;width:48px;height:48px;border-radius:12px;background:#2c384d;color:#d5a6a5}
.supplier-section{font-size:12px;font-weight:750;letter-spacing:1px;text-transform:uppercase;color:#5d6880;border-bottom:1px solid #e6e9ef;padding:8px 0}
.supplier-footer{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;border-top:1px solid #e6e9ef;padding-top:16px}
@media(max-width:700px){.supplier-header{margin:-16px -16px 18px;padding:16px;gap:12px}.supplier-header h2{font-size:20px}.supplier-footer .primary{width:100%}}
</style>
<h1 class="heading">Master Data Supplier</h1>
@if(auth()->user()->hasRole('Departemen Accounting'))
<section class="panel supplier-panel">
    <div class="supplier-header">
        <span class="supplier-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5h12v13H3zM15 9h4l3 4v5h-7"/><circle cx="7" cy="18" r="2" fill="#2c384d"/><circle cx="18" cy="18" r="2" fill="#2c384d"/></svg></span>
        <div><h2>Tambah Supplier Baru</h2><p>Daftarkan supplier baru untuk mendukung kebutuhan pengadaan material PROVESTA.</p></div>
    </div>
<form method="POST" action="{{ route('provesta.rev7.suppliers.store') }}" class="accounting-form">
    @csrf
    <div class="form-full supplier-section">Informasi Supplier</div>
<label>Nama Supplier<input required name="name" maxlength="255" value="{{ old('name') }}"></label>
<label>Nomor telepon<input required name="phone" maxlength="30" value="{{ old('phone') }}"></label>
<label class="form-full">Alamat<textarea required name="address" maxlength="2000">{{ old('address') }}</textarea></label>
<div class="form-full supplier-footer"><button class="primary" type="submit">+ Simpan Supplier Baru</button></div></form></section>@endif
<section class="panel supplier-panel">
    <div class="supplier-header">
        <span class="supplier-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M3 14h18M9 9v11"/></svg></span>
        <div><h2>Daftar Supplier</h2><p>Lihat dan kelola informasi supplier yang terdaftar dalam sistem.</p></div>
    </div>
<div class="tablewrap"><table><thead><tr><th>ID Supplier</th><th>Nama</th><th>Alamat</th><th>No. Telepon</th><th>Tindakan</th></tr></thead><tbody>
@forelse($suppliers as $s)<tr><td>SUP-{{ str_pad($s->id,6,'0',STR_PAD_LEFT) }}</td><td>{{ $s->name }}</td><td>{{ $s->address }}</td><td>{{ $s->phone }}</td><td>@if(auth()->user()->hasRole('Departemen Accounting'))<a class="primary" href="{{ route('provesta.rev7.suppliers.edit',$s) }}" style="display:inline-block">✎ Edit</a>@endif</td></tr>
@empty<tr><td colspan="5">Belum ada supplier.</td></tr>@endforelse
</tbody></table></div>{{ $suppliers->links() }}</section>
@endsection
