@extends('provesta.layout')
@section('title','Transaksi')
@section('content')
<h1 class="heading">Transaksi</h1>
<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
<section class="panel"><h2>Pengajuan Unit</h2><p>Periksa detail pemesanan, lalu setujui atau tolak.</p><a class="primary" style="display:inline-block" href="{{ route('provesta.accounting.bookings') }}">Lihat Pengajuan & Detail</a></section>
<section class="panel"><h2>Verifikasi Pembayaran</h2><p>Periksa bukti transfer pembeli, lalu verifikasi atau tolak.</p><a class="primary" style="display:inline-block" href="{{ route('provesta.accounting.payments.index') }}">Lihat Pembayaran & Bukti</a></section>
</div>
@endsection
