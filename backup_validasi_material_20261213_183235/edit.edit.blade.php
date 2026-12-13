@extends('provesta.layout')
@section('title', 'Edit Material')
@section('content')
<h1 class="heading">Edit Material — MAT-{{ str_pad($material->id,6,'0',STR_PAD_LEFT) }}</h1>
<section class="panel"><form class="accounting-form" method="POST" action="{{ route('provesta.materials.update', $material) }}">@csrf @method('PATCH')
<label>Nama material<input required name="name" minlength="3" maxlength="255" value="{{ old('name',$material->name) }}"></label>
<label>Satuan<input required name="unit_name" maxlength="30" value="{{ old('unit_name',$material->unit_name) }}"></label>
<label>Harga acuan (Rp)<input required type="number" step="0.01" min="0.01" name="reference_price" value="{{ old('reference_price',$material->reference_price) }}"></label>
<div class="form-full"><button type="submit" class="primary">Simpan Perubahan</button> <a href="{{ route('provesta.materials.index') }}">Batal</a></div>
</form></section>
@endsection
