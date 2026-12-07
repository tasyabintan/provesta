@extends('provesta.layout')
@section('title','Transaksi & Pembayaran')
@section('content')
<h1 class="heading">Transaksi & Pembayaran</h1><p class="lead">Satu pusat operasional untuk pengajuan unit dan verifikasi bukti pembayaran.</p>
<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
<section class="panel"><h2>Pengajuan Transaksi Unit</h2><p>Periksa detail pemesanan, lalu setujui atau tolak.</p><a class="primary" style="display:inline-block" href="{{ route('provesta.accounting.bookings') }}">Lihat Pengajuan & Detail</a></section>
<section class="panel"><h2>Verifikasi Pembayaran</h2><p>Periksa bukti transfer pembeli, lalu verifikasi atau tolak.</p><a class="primary" style="display:inline-block" href="{{ route('provesta.accounting.payments.index') }}">Lihat Pembayaran & Bukti</a></section>
</div><div class="notice">Semua tindakan tetap menggunakan otorisasi dan penguncian transaksi lama. Halaman ini menyatukan akses, bukan mengubah aturan verifikasi.</div>
@endsection
