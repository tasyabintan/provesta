@extends('provesta.layout')
@section('title', 'Profil Akun')
@section('content')
<h1 class="heading">Profil Akun</h1>
<p class="lead">Lihat informasi akun dan ubah nama yang ditampilkan pada navigasi PROVESTA.</p>
<section class="panel" style="max-width:760px">
    <h2>Informasi Pengguna</h2>
    <p><strong>Peran:</strong> {{ auth()->user()->hasRole('Owner') ? 'Pemilik' : 'Departemen Akuntansi' }}</p>
    <p><strong>Email:</strong> {{ auth()->user()->email }}</p>
    <p class="notice">Perubahan email dan kata sandi tidak tersedia melalui halaman ini. Hubungi administrator jika perlu penggantian kredensial.</p>
    <form method="POST" action="{{ route('provesta.account.profile.update') }}" class="accounting-form">
        @csrf
        <label class="form-full">Nama tampilan
            <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="255" autocomplete="name">
        </label>
        <div class="form-full"><button class="primary" type="submit">Simpan Profil</button></div>
    </form>
</section>
@endsection
