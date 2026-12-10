@extends('provesta.layout')
@section('title', 'Edit COA')
@section('content')
@php
    $types = ['asset'=>'Aset', 'liability'=>'Liabilitas', 'equity'=>'Ekuitas', 'revenue'=>'Pendapatan', 'expense'=>'Beban'];
    $used = $account->journal_details_count > 0;
    $protected = in_array($account->code, ['1101', '2101'], true);
@endphp
<style>
.coa-edit-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;max-width:840px}
.coa-edit-form label{display:flex;flex-direction:column;gap:6px;font-size:13px;font-weight:650;color:#162032}
.coa-edit-form input,.coa-edit-form select{width:100%;padding:11px 12px;border:1px solid #dce0e7;border-radius:9px;background:white}
.coa-edit-form .full{grid-column:1/-1}.coa-action{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.coa-cancel{display:inline-flex;padding:10px 16px;border:1px solid #dce0e7;border-radius:9px;color:#162032;background:#fff}
.coa-note{font-size:13px;color:#6e788b;margin:0}.coa-readonly{background:#f4f5f7!important;color:#586476}
@media(max-width:700px){.coa-edit-form{grid-template-columns:1fr}}
</style>
<h1 class="heading">Edit Akun COA</h1>
<p class="lead">Perbarui informasi akun tanpa mengubah kode akun yang sudah terdaftar.</p>
<section class="panel">
 <h2>{{ $account->code }} — {{ $account->name }}</h2>
 @if($used || $protected)
  <div class="notice">Akun ini digunakan pada jurnal atau proses pembayaran. Jenis akun dan status aktif tidak dapat diubah agar pencatatan tetap konsisten.</div>
 @endif
 <form method="POST" action="{{ route('provesta.coa.update', $account) }}" class="coa-edit-form">
  @csrf
  @method('PATCH')
  <label>Kode akun
   <input type="text" class="coa-readonly" value="{{ $account->code }}" readonly aria-readonly="true">
  </label>
  <label>Nama akun
   <input type="text" name="name" required maxlength="255" value="{{ old('name', $account->name) }}">
  </label>
  <label>Jenis akun
   <select name="type" required @disabled($used)>
    @foreach($types as $key => $label)
     <option value="{{ $key }}" @selected(old('type', $account->type) === $key)>{{ $label }}</option>
    @endforeach
   </select>
   @if($used)<input type="hidden" name="type" value="{{ $account->type }}">@endif
  </label>
  <label>Status akun
   <select name="is_active" required @disabled($used || $protected)>
    <option value="1" @selected((string)old('is_active', (int)$account->is_active)==='1')>Aktif</option>
    <option value="0" @selected((string)old('is_active', (int)$account->is_active)==='0')>Tidak Aktif</option>
   </select>
   @if($used || $protected)<input type="hidden" name="is_active" value="{{ (int)$account->is_active }}">@endif
  </label>
  <div class="full coa-action">
   <button type="submit" class="primary">Simpan Perubahan</button>
   <a class="coa-cancel" href="{{ route('provesta.coa.index') }}">Batal / Kembali</a>
  </div>
  <p class="full coa-note">Akun ini terhubung dengan {{ $account->journal_details_count }} baris jurnal. Mengubah nama akun dapat mengubah nama yang ditampilkan pada jurnal, tetapi kode dan nilai jurnal tidak berubah.</p>
 </form>
</section>
@endsection
