@extends('provesta.layout')
@section('title','Detail Pemeriksaan Pembeli')
@section('content')
<style>
.provesta-doc-button{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border-radius:9px;text-decoration:none;font-size:13px;font-weight:650;line-height:1.3;transition:background .18s ease,border-color .18s ease}
.provesta-doc-button.ktp{background:#e8eeff;color:#234d9a;border:1px solid #bfd1fb}
.provesta-doc-button.ktp:hover{background:#d7e4ff}
.provesta-doc-button.slip{background:#e5f5ed;color:#147344;border:1px solid #bce5ce}
.provesta-doc-button.slip:hover{background:#d0eedd}
.provesta-doc-button:focus-visible{outline:3px solid #d5a6a5;outline-offset:3px}
.provesta-doc-note{display:inline-block;margin-left:8px;font-size:12px;color:#64748b}
@media(max-width:600px){.provesta-doc-note{display:block;margin:5px 0 0}}
</style>
<h1 class="heading">Detail Pemeriksaan Pembeli</h1>
<p class="lead">Periksa kelengkapan biodata dan dokumen Pembeli sebelum memberi keputusan.</p>
<p><a href="{{ route('provesta.accounting.screenings') }}">← Kembali ke Pemeriksaan Pembeli</a></p>
@php
    $buyer = $screening->buyer;
    $fields = ['Nama' => $buyer?->name, 'NIK' => $buyer?->nik, 'Telepon' => $buyer?->phone,
        'Email' => $buyer?->email, 'Jenis kelamin' => $buyer?->gender,
        'Pekerjaan' => $buyer?->occupation, 'Alamat' => $buyer?->address,
        'Pendapatan per tahun' => $buyer?->annual_income !== null ? \App\Support\DisplayMoney::idr($buyer->annual_income) : null,
        'Status perkawinan' => $buyer?->marital_status];
    $missing = collect($fields)->filter(fn ($value) => blank($value))->keys();
    if (!$buyer?->ktp_path) $missing->push('KTP');
    if (!$buyer?->salary_slip_path) $missing->push('Slip gaji');
@endphp
<section class="panel">
  <h2>{{ $buyer?->name ?? 'Pembeli tidak ditemukan' }} — {{ $screening->status === 'approved' ? 'Disetujui' : ($screening->status === 'pending' ? 'Menunggu' : 'Ditolak') }}</h2>
  <p>Pengajuan: {{ $screening->screening_date?->format('d/m/Y') ?? '-' }}</p>
  <div class="tablewrap"><table><tbody>
  @foreach($fields as $label=>$value)
      <tr><th scope="row">{{ $label }}</th><td>{{ filled($value) ? $value : 'Belum diisi' }}</td></tr>
  @endforeach
  <tr>
    <th scope="row">KTP</th>
    <td>
      @if($buyer?->ktp_path)
        <a class="provesta-doc-button ktp" href="{{ route('provesta.rev7.buyer.document', [$buyer, 'ktp']) }}" target="_blank" rel="noopener noreferrer" aria-label="Lihat dokumen KTP pembeli">👁 Lihat KTP</a>
        <span class="provesta-doc-note">Akses terbatas</span>
      @else
        Belum diunggah
      @endif
    </td>
  </tr>
  <tr>
    <th scope="row">Slip gaji</th>
    <td>
      @if($buyer?->salary_slip_path)
        <a class="provesta-doc-button slip" href="{{ route('provesta.rev7.buyer.document', [$buyer, 'slip-gaji']) }}" target="_blank" rel="noopener noreferrer" aria-label="Lihat dokumen slip gaji pembeli">👁 Lihat Slip Gaji</a>
        <span class="provesta-doc-note">Akses terbatas</span>
      @else
        Belum diunggah
      @endif
    </td>
  </tr>
  </tbody></table></div>
</section>
<section class="panel">
<h2>Hasil Pemeriksaan</h2>
@if($missing->isNotEmpty())
    <div class="validation-errors" role="alert">Data belum lengkap: {{ $missing->implode(', ') }}. Screening baru tidak dapat disetujui sebelum diperbaiki.</div>
@else
    <div class="flash-success">Biodata dan kedua dokumen sudah tercatat. Tetap periksa keaslian dokumen dan informasi.</div>
@endif
<p><strong>Catatan:</strong> {{ $screening->notes ?: '-' }}</p>
@if($screening->status === 'pending')
<form method="POST" action="{{ route('provesta.accounting.screenings.review',$screening) }}" class="accounting-form" onsubmit="return confirm('Simpan keputusan screening?')">
 @csrf @method('PATCH')
 <label>Keputusan<select name="status" required><option value="approved" @disabled($missing->isNotEmpty())>Setujui</option><option value="rejected">Tolak</option></select></label>
 <label>Alasan / catatan<input name="notes" maxlength="2000" placeholder="Isi alasan jika ditolak" required></label>
 <div class="form-full"><button class="primary" type="submit">Simpan Keputusan</button></div>
</form>
@endif
</section>
@endsection
