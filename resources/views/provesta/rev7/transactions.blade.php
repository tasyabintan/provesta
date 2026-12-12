@extends('provesta.layout')
@section('title','Transaksi')
@section('content')

@php
    $pendingBookingCount = \App\Models\Booking::withStatus('pending')->count();

    $pendingPaymentCount = auth()->user()->can('payments.manage')
        ? \App\Models\Payment::withStatus('pending')->count()
        : 0;
@endphp

<h1 class="heading">Transaksi</h1>



<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">

    <section class="panel">

        <h2 style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <span>Pengajuan Unit</span>

            @if($pendingBookingCount > 0)
                <span style="min-width:24px;height:24px;padding:0 7px;background:#dc2626;color:#fff;border-radius:50px;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;"
                      title="{{ $pendingBookingCount }} pengajuan menunggu peninjauan">
                    {{ $pendingBookingCount }}
                </span>
            @endif
        </h2>

        <p>Periksa detail pemesanan, lalu setujui atau tolak.</p>

        <a class="primary" style="display:inline-block" href="{{ route('provesta.accounting.bookings') }}">
            Lihat Pengajuan & Detail
        </a>

    </section>

    <section class="panel">

        <h2 style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <span>Verifikasi Pembayaran</span>

            @if($pendingPaymentCount > 0)
                <span style="min-width:24px;height:24px;padding:0 7px;background:#dc2626;color:#fff;border-radius:50px;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;"
                      title="{{ $pendingPaymentCount }} pembayaran menunggu verifikasi">
                    {{ $pendingPaymentCount }}
                </span>
            @endif
        </h2>

        <p>Periksa bukti transfer pembeli, lalu verifikasi atau tolak.</p>

        <a class="primary" style="display:inline-block" href="{{ route('provesta.accounting.payments.index') }}">
            Lihat Pembayaran & Bukti
        </a>

    </section>

</div>

@endsection
