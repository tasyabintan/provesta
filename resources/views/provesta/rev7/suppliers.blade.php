@extends('provesta.layout')
@section('title','Supplier')
@section('content')
<h1 class="heading">Master Data Supplier</h1>
@if(auth()->user()->hasRole('Departemen Accounting'))
<section class="panel"><h2>Tambah Supplier</h2><form method="POST" action="{{ route('provesta.rev7.suppliers.store') }}" class="accounting-form">@csrf
<label>Nama Supplier<input required name="name" maxlength="255" value="{{ old('name') }}"></label>
<label>Nomor telepon<input required name="phone" maxlength="30" value="{{ old('phone') }}"></label>
<label class="form-full">Alamat<textarea required name="address" maxlength="2000">{{ old('address') }}</textarea></label>
<div><button class="primary" type="submit">Simpan Supplier</button></div></form></section>@endif
<section class="panel"><h2>Daftar Supplier</h2><div class="tablewrap"><table><thead><tr><th>ID Supplier</th><th>Nama</th><th>Alamat</th><th>No. Telepon</th><th>Tindakan</th></tr></thead><tbody>
@forelse($suppliers as $s)<tr><td>SUP-{{ str_pad($s->id,6,'0',STR_PAD_LEFT) }}</td><td>{{ $s->name }}</td><td>{{ $s->address }}</td><td>{{ $s->phone }}</td><td>@if(auth()->user()->hasRole('Departemen Accounting'))<a class="primary" href="{{ route('provesta.rev7.suppliers.edit',$s) }}" style="display:inline-block">✎ Edit</a>@endif</td></tr>
@empty<tr><td colspan="5">Belum ada supplier.</td></tr>@endforelse
</tbody></table></div>{{ $suppliers->links() }}</section>
@endsection
