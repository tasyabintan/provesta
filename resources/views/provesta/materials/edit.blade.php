@extends('provesta.layout')
@section('title', 'Edit Material')
@section('content')
<h1 class="heading">Edit Material — MAT-{{ str_pad($material->id,6,'0',STR_PAD_LEFT) }}</h1>
<section class="panel"><form class="accounting-form" method="POST" action="{{ route('provesta.materials.update', $material) }}">@csrf @method('PATCH')
<label>Nama material<input name="name" value="{{ old('name',$material->name) }}" required minlength="3" maxlength="255"></label>
<label>Satuan<input name="unit_name" value="{{ old('unit_name',$material->unit_name) }}" required minlength="1" maxlength="30"></label>
<label>Harga acuan (Rp)<input name="reference_price" value="{{ old('reference_price',$material->reference_price) }}" type="number" required min="0.01" max="99999999999999.99" step="0.01"></label>
<div class="form-full"><button type="submit" class="primary">Simpan Perubahan</button> <a href="{{ route('provesta.materials.index') }}">Batal</a></div>
</form></section>
@endsection
