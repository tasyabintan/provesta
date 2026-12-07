@extends('provesta.layout')
@section('title', 'Detail Jadwal Cicilan')
@section('content')
<p><a href="{{ route('provesta.accounting.installments.index') }}" style="color:#355986">← Kembali ke Jadwal Cicilan</a></p>
<h1 class="heading">Jadwal Cicilan — {{ $booking->booking_number }}</h1>
<p class="lead">Pembeli: {{ $booking->buyer?->name ?? '-' }} · Unit: {{ $booking->unit?->code ?? '-' }}</p>
<div class="cards" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <div class="card"><div class="subtle">Harga Disepakati</div><div class="stat" style="font-size:23px">{{ \App\Support\DisplayMoney::idr($booking->agreed_price) }}</div></div>
    <div class="card"><div class="subtle">DP Direncanakan</div><div class="stat" style="font-size:23px">{{ \App\Support\DisplayMoney::idr($booking->planned_dp) }}</div></div>
    <div class="card"><div class="subtle">Status Pemesanan</div><div style="margin-top:15px"><span class="badge {{ $booking->status }}">{{ $booking->status }}</span></div></div>
</div>
<div class="notice">DP yang direncanakan belum dianggap diterima. Pembayaran hanya dinyatakan diterima setelah diverifikasi pada modul Pembayaran. Total seluruh termin harus tepat sama dengan harga yang disepakati.</div>
@if($booking->installments->isNotEmpty())
    <section class="panel">
        <h2>Jadwal yang Tersimpan</h2>
        <div class="tablewrap">
            <table>
                <thead><tr><th>Termin</th><th>Jatuh Tempo</th><th>Tagihan</th><th>Diterima (Terverifikasi)</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($booking->installments as $line)
                    @php
                        $verifiedCents = 0;
                        foreach ($line->allocations as $allocation) {
                            if ($allocation->payment?->status === 'verified') {
                                $verifiedCents += \App\Support\DecimalAmount::cents((string) $allocation->allocated_amount);
                            }
                        }
                    @endphp
                    <tr>
                        <td>{{ $line->installment_number }}</td>
                        <td>{{ $line->due_date->format('d/m/Y') }}</td>
                        <td>{{ \App\Support\DisplayMoney::idr($line->amount) }}</td>
                        <td>{{ \App\Support\DisplayMoney::idr(\App\Support\DecimalAmount::format($verifiedCents)) }}</td>
                        <td><span class="badge {{ $line->status }}">{{ $line->status }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="subtle" style="margin-top:18px">Jadwal yang telah dibuat tidak dapat ditambah ulang melalui formulir ini. Perubahan kontrak atau koreksi memerlukan prosedur khusus, bukan penghapusan jadwal.</p>
    </section>
@elseif($booking->status !== 'confirmed')
    <section class="panel"><div class="empty">Jadwal hanya dapat dibuat untuk pemesanan berstatus confirmed.</div></section>
@else
    <section class="panel"><div class="empty">Belum ada jadwal pada transaksi lama ini. Jadwal otomatis dibuat untuk transaksi baru saat Accounting mengonfirmasi pemesanan. Data lama tidak diubah secara otomatis.</div></section>
@endif
@endsection
