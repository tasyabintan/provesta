@extends('provesta.layout')
@section('title', 'Kirim Bukti Transfer')
@section('content')
<h1 class="heading">Kirim Bukti Transfer</h1>
<p class="lead">Termin belum lunas dengan jatuh tempo paling awal diprioritaskan, termasuk yang sudah lewat jatuh tempo. Nominal tagihan terisi otomatis. Masukkan tanggal pembayaran dan unggah bukti transfer sesuai transaksi.</p>
<div class="notice">Pengiriman bukti tidak otomatis melunasi cicilan. Pembayaran harus diperiksa dan diverifikasi Accounting terlebih dahulu. Gunakan data simulasi untuk pengujian.</div>
<section class="panel">
    <h2>Pengajuan Pembayaran</h2>
    @if($errors->any())
      <div class="notice" role="alert" style="border-color:#dc7777;color:#9b2020">
        <strong>Periksa data berikut:</strong>
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif
    @if(!$nearest)
        <p class="empty">Tidak ada cicilan yang dapat diajukan saat ini. Cicilan mungkin sudah lunas atau masih menunggu verifikasi.</p>
    @else
        <form method="POST" enctype="multipart/form-data" action="{{ route('provesta.buyer.payment-proof.submit') }}" id="proof-form">
            @csrf
            <div class="accounting-form">
                <div class="notice form-full" role="status">Prioritas: termin jatuh tempo paling awal yang belum lunas dan tidak sedang menunggu verifikasi. DP yang belum lunas juga termasuk.</div>
                <div class="form-full" style="padding:15px;border:1px solid #e6e9ef;border-radius:10px;background:#f9fafc">
                    <strong>Termin otomatis sesuai pengingat</strong>
                    <p style="margin:8px 0">{{ $nearest['booking_number'] }} — {{ $nearest['unit'] }} — Termin {{ $nearest['number'] }}</p>
                    <p class="subtle" style="margin:0 0 10px">Jatuh tempo: {{ $nearest['due_date'] ?? '-' }}</p>
                    <label>Nominal tagihan (otomatis)
                        <input type="text" value="{{ \App\Support\DisplayMoney::idr($nearest['remaining']) }}" readonly aria-readonly="true">
                    </label>
                    <input type="hidden" name="booking_id" value="{{ $nearest['booking_id'] }}">
                    <input type="hidden" name="installment_schedule_id" value="{{ $nearest['schedule_id'] }}">
                    <p class="subtle" style="margin:8px 0 0">Termin dan nominal ditentukan oleh sistem dan tidak dapat diubah.</p>
                </div>
                <label>Tanggal pembayaran
                    @php
                        // due_sort disediakan oleh BuyerDueTermService dalam format YYYY-MM-DD.
                        $maxTanggalBayar = min(now()->format('Y-m-d'), $nearest['due_sort']);
                    @endphp
                    <input type="date" name="payment_date"
                           value="{{ old('payment_date', $maxTanggalBayar) }}"
                           max="{{ $maxTanggalBayar }}" required>
                    <small class="subtle">Tanggal pembayaran maksimal {{ \Carbon\Carbon::parse($maxTanggalBayar)->format('d/m/Y') }} (tidak melewati jatuh tempo).</small>
                </label>
                <label class="form-full">Bukti transfer (JPG, PNG, atau PDF; maks. 4 MB)
                    <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required>
                </label>
                <div class="form-full"><button type="submit" class="primary" id="send-proof">Kirim Bukti Transfer</button></div>
            </div>
        </form>
        <script>
        document.getElementById('proof-form').addEventListener('submit', function () {
            if (!this.checkValidity()) return;
            const btn = document.getElementById('send-proof');
            setTimeout(() => { btn.disabled = true; btn.textContent = 'Mengirim...'; }, 0);
        });
        </script>
    @endif
</section>
@endsection
