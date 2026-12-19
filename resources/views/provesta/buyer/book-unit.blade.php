@extends('provesta.layout')
@section('title', 'Ajukan Pemesanan Unit')
@section('content')
<h1 class="heading">Ajukan Pemesanan Unit</h1>
<p class="lead">Pemesanan dikirim untuk disetujui oleh Accounting. Jangan melakukan transfer sebelum melihat jadwal yang dikonfirmasi.</p>
<section class="panel" style="max-width:820px">
<h2>{{ $unit->code }} — {{ \App\Support\DisplayMoney::idr($unit->sale_price) }}</h2>
<p>{{ $unit->type }} · {{ $unit->location }}</p>
@if(!$screeningApproved)
<div style="padding:14px;border-radius:10px;background:#f5f1de;margin:16px 0">Screening kamu belum disetujui Accounting. Lengkapi profil, tunggu persetujuan screening, lalu ajukan pemesanan.<p><a href="{{ route('provesta.buyer.profile') }}">Buka Profil</a></p></div>
@else
@php
    $hargaSen = \App\Support\DecimalAmount::cents((string) $unit->sale_price);
    $minimumDp = \App\Support\DecimalAmount::format(intdiv($hargaSen + 3, 4));
    $maksimumDp = \App\Support\DecimalAmount::format($hargaSen - 1);
@endphp
<form method="POST" action="{{ route('provesta.buyer.book-unit.store') }}" class="accounting-form">@csrf
<input type="hidden" name="unit_id" value="{{ $unit->id }}">
<label>DP direncanakan (minimal 25% harga unit) <span class="pv-required" aria-hidden="true">*</span>
<input type="number" name="planned_dp" min="{{ $minimumDp }}" max="{{ $maksimumDp }}" step="0.01" value="{{ old('planned_dp', '') }}" placeholder="Masukkan nominal DP" required>
<small style="font-weight:400;color:#687588">Minimal {{ \App\Support\DisplayMoney::idr($minimumDp) }} dari harga unit.</small>
</label>
<label>Jumlah cicilan bulanan <span class="pv-required" aria-hidden="true">*</span><input type="number" name="installment_count" min="1" max="120" value="{{ old('installment_count', '12') }}" required></label>
<label>Jatuh tempo cicilan pertama <span class="pv-required" aria-hidden="true">*</span><input type="date" name="first_due_date" min="{{ now()->toDateString() }}" value="{{ old('first_due_date', now()->addMonth()->toDateString()) }}" required></label>
<label>Catatan (opsional)<input type="text" name="notes" maxlength="2000" value="{{ old('notes') }}"></label>
<div class="form-full"><p>Harga mengikuti harga katalog. DP dan cicilan masih berupa rencana; pembayaran diverifikasi terpisah.</p><button class="primary" type="submit" onclick="return confirm('Kirim pengajuan pemesanan ke Accounting?')">Ajukan Pemesanan</button></div>
</form>
@endif
<p style="margin-top:20px"><a href="{{ route('provesta.ui.units') }}">← Kembali ke Katalog</a></p>
</section>
@endsection
