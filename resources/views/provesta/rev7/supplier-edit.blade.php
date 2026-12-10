@extends('provesta.layout')
@section('title','Edit Supplier')
@section('content')
<h1 class="heading">Edit Supplier — SUP-{{ str_pad($supplier->id,6,'0',STR_PAD_LEFT) }}</h1>
<section class="panel"><form class="accounting-form" method="POST" action="{{ route('provesta.rev7.suppliers.update',$supplier) }}">@csrf @method('PATCH')
<label>Nama Supplier<input required name="name" maxlength="255" value="{{ old('name',$supplier->name) }}"></label>
<label>Nomor telepon<input required name="phone" maxlength="30" value="{{ old('phone',$supplier->phone) }}"></label>
<label class="form-full">Alamat<textarea name="address" required maxlength="2000">{{ old('address',$supplier->address) }}</textarea></label>
<div class="form-full"><button type="submit" class="primary">Simpan Perubahan</button> <a href="{{ route('provesta.rev7.suppliers') }}">Batal</a></div>
</form></section>
@endsection
