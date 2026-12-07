@extends('provesta.layout')
@section('title', 'Profil Saya')
@section('content')
<h1 class="heading">Profil Saya</h1>
<p class="lead">Lengkapi data diri Anda sendiri. Setelah NIK, telepon, jenis kelamin, pekerjaan, dan alamat lengkap, screening pertama otomatis dikirim ke Accounting.</p>
<section class="panel" style="max-width:860px">
    <h2>Data Pribadi Pembeli</h2>
    <div class="notice">Email akun tidak dapat diganti melalui halaman ini. Jika data identitas perlu dikoreksi setelah verifikasi, hubungi petugas.</div>
    <form method="POST" enctype="multipart/form-data" action="{{ route('provesta.buyer.profile.update') }}" class="accounting-form">
        @csrf
        <label>Nama lengkap <input name="name" required maxlength="255" autocomplete="name" value="{{ old('name', $buyer?->name ?? auth()->user()->name) }}"></label>
        <label>NIK (16 digit) <input name="nik" required inputmode="numeric" pattern="[0-9]{16}" maxlength="16" placeholder="16 digit NIK" value="{{ old('nik', $buyer?->nik) }}"></label>
        <label>Nomor telepon <input name="phone" required maxlength="30" autocomplete="tel" value="{{ old('phone', $buyer?->phone) }}"></label>
        <label>Email akun <input value="{{ auth()->user()->email }}" disabled></label>
        <label>Jenis kelamin <select name="gender" required><option value="">Pilih jenis kelamin</option>@foreach(['Laki-laki', 'Perempuan'] as $gender)<option value="{{ $gender }}" @selected(old('gender', $buyer?->gender) === $gender)>{{ $gender }}</option>@endforeach</select></label>
        <label>Pekerjaan <input required name="occupation" maxlength="255" value="{{ old('occupation', $buyer?->occupation) }}"></label>
        <label class="form-full">Alamat lengkap <textarea required name="address" rows="4" maxlength="2000">{{ old('address', $buyer?->address) }}</textarea></label>
        <label>Pendapatan per tahun (Rp)<input name="annual_income" type="number" min="0" step="0.01" required value="{{ old('annual_income', $buyer?->annual_income) }}"></label>
        <label>Status perkawinan<select name="marital_status" required><option value="">Pilih status</option>@foreach(['Belum menikah','Menikah','Cerai hidup','Cerai mati'] as $status)<option value="{{ $status }}" @selected(old('marital_status', $buyer?->marital_status) === $status)>{{ $status }}</option>@endforeach</select></label>
        <label>Unggah KTP (JPG, PNG, PDF; maks. 4 MB)<input type="file" name="ktp" accept=".jpg,.jpeg,.png,.pdf" @required(!$buyer?->ktp_path)>@if($buyer?->ktp_path)<small>Dokumen sudah tersimpan. Unggah lagi untuk mengganti.</small>@endif</label>
        <label>Unggah slip gaji (JPG, PNG, PDF; maks. 4 MB)<input type="file" name="salary_slip" accept=".jpg,.jpeg,.png,.pdf" @required(!$buyer?->salary_slip_path)>@if($buyer?->salary_slip_path)<small>Dokumen sudah tersimpan. Unggah lagi untuk mengganti.</small>@endif</label>
        <div class="form-full"><button type="submit" class="primary">Simpan Profil</button></div>
    </form>
</section>
@endsection
