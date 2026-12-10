@extends('provesta.layout')
@section('title', 'Master Data COA')
@section('content')
@php
    $types = ['asset'=>'Aset', 'liability'=>'Liabilitas', 'equity'=>'Ekuitas', 'revenue'=>'Pendapatan', 'expense'=>'Beban'];
@endphp
<style>
.coa-form{display:grid;grid-template-columns:2fr 1fr auto;gap:12px;align-items:end}
.coa-form label,.coa-edit label{display:flex;flex-direction:column;gap:5px;font-weight:600;font-size:13px}
.coa-form input,.coa-form select,.coa-edit input,.coa-edit select{width:100%;min-width:0;border:1px solid #dce0e7;border-radius:9px;padding:10px;background:#fff}
.coa-edit-button{display:inline-flex;gap:7px;align-items:center;justify-content:center;padding:9px 13px;border-radius:9px;border:1px solid #d5a6a5;background:#fff5f5;color:#162032;font-weight:650;text-decoration:none;white-space:nowrap}
.coa-edit-button:hover{background:#f5e3e3}.coa-edit-button:focus-visible{outline:3px solid #d5a6a5;outline-offset:2px}
.coa-help{color:#718094;font-size:12px}.coa-link{color:#2855a2;text-decoration:underline}
@media(max-width:800px){.coa-form{grid-template-columns:1fr}}
</style>
<h1 class="heading">Master Data COA (Chart of Accounts)</h1>

@if(session('success'))<div class="flash-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="validation-errors"><strong>Data belum valid:</strong><ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>@endif
<section class="panel">
 <h2>Tambah Akun COA</h2>
 <form class="coa-form" method="POST" action="{{ route('provesta.coa.store') }}">
  @csrf
  
  <label>Nama akun <input type="text" name="name" required maxlength="255" placeholder="Contoh: Beban Operasional" value="{{ old('name') }}"></label>
  <label>Jenis akun <select name="type" required>@foreach($types as $key=>$label)<option value="{{ $key }}" @selected(old('type')===$key)>{{ $label }}</option>@endforeach</select></label>
  <button class="primary" type="submit">Simpan Akun</button>
 </form>
 
</section>
<section class="panel">
 <h2>Daftar COA</h2>
 <form method="GET" action="{{ route('provesta.coa.index') }}" class="filters">
  <input name="q" placeholder="Cari kode atau nama akun" value="{{ request('q') }}" aria-label="Cari akun">
  <select name="type" aria-label="Jenis akun"><option value="">Semua jenis</option>@foreach($types as $key=>$label)<option value="{{ $key }}" @selected(request('type')===$key)>{{ $label }}</option>@endforeach</select>
  <select name="status" aria-label="Status akun"><option value="">Semua status</option><option value="active" @selected(request('status')==='active')>Aktif</option><option value="inactive" @selected(request('status')==='inactive')>Tidak aktif</option></select>
  <button type="submit">Filter</button>
 </form>
 <div class="tablewrap"><table><thead><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th>Status</th><th>Baris Jurnal</th><th>Tindakan</th></tr></thead><tbody>
 @forelse($accounts as $account)
 <tr>
  <td><strong>{{ $account->code }}</strong></td>
  <td>{{ $account->name }}</td>
  <td>{{ $types[$account->type] ?? ucfirst($account->type) }}</td>
  <td><span class="badge {{ $account->is_active ? 'available' : '' }}">{{ $account->is_active ? 'Aktif' : 'Tidak Aktif' }}</span></td>
  <td>{{ $account->journal_details_count }} <a class="coa-link" href="{{ route('provesta.journals.index') }}" title="Buka Jurnal Umum">Lihat jurnal</a></td>
  <td>
   <a class="coa-edit-button" href="{{ route('provesta.coa.edit', $account) }}" aria-label="Edit akun {{ $account->code }}" title="Edit akun {{ $account->code }}">
    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L9 17l-4 1 1-4Z"/></svg>
    Edit
   </a>
  </td>
 </tr>
 @empty <tr><td colspan="6" class="empty">Belum ada akun yang sesuai.</td></tr> @endforelse
 </tbody></table></div>
 <div class="pagination">{{ $accounts->links() }}</div>
 
</section>
@endsection
