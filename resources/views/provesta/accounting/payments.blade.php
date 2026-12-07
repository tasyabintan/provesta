@extends('provesta.layout')
@section('title', 'Verifikasi Pembayaran')
@section('content')
<h1 class="heading">Verifikasi Pembayaran</h1>
<p class="lead">Pembeli mengirim bukti transfer melalui akun mereka. Accounting memeriksa penerimaan dana dan memilih verifikasi atau penolakan.</p>
<div class="notice">Pembayaran menunggu tidak mengurangi tagihan. Verifikasi memposting jurnal Kas/Bank dan Uang Muka Pelanggan satu kali. Periksa mutasi rekening sebelum memverifikasi.</div>
@if($errors->any())
<div class="notice" role="alert" style="color:#9b2020"><strong>Terjadi kesalahan:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<section class="panel">
    <h2>Daftar Pembayaran</h2>
    <form method="GET" class="filters">
        <label for="payment-status">Filter status</label>
        <select id="payment-status" name="status">
            <option value="all" @selected($status === 'all')>Semua status</option>
            <option value="pending" @selected($status === 'pending')>Menunggu verifikasi</option>
            <option value="verified" @selected($status === 'verified')>Terverifikasi</option>
            <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
        </select>
        <button type="submit">Tampilkan</button>
    </form>
    <div class="tablewrap"><table>
        <thead><tr><th>No. pembayaran</th><th>Pembeli / Unit</th><th>Termin</th><th>Tanggal</th><th>Nominal</th><th>Bukti</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>
        @forelse($payments as $payment)
            @php($allocation = $payment->allocations->first())
            <tr>
                <td><strong>{{ $payment->payment_number }}</strong><div class="subtle">{{ $payment->reference_number ?? '-' }}</div></td>
                <td>{{ $allocation?->booking?->buyer?->name ?? '-' }}<div class="subtle">{{ $allocation?->booking?->unit?->code ?? '-' }}</div></td>
                <td>{{ $allocation?->installmentSchedule?->installment_number ?? '-' }}</td>
                <td>{{ $payment->payment_date?->format('d/m/Y') }}</td>
                <td>{{ \App\Support\DisplayMoney::idr($payment->amount) }}</td>
                <td>@if($payment->proof_path)
                    <a href="{{ route('provesta.payments.proof.preview', $payment) }}" target="_blank" rel="noopener" aria-label="Lihat bukti transfer {{ $payment->payment_number }}" title="Lihat bukti transfer" style="display:inline-flex;align-items:center;gap:5px">👁 Lihat Bukti</a>
                    @else <span class="subtle">Tidak ada (data lama)</span> @endif</td>
                <td><span class="badge {{ $payment->status }}">{{ match($payment->status) {'pending'=>'Menunggu', 'verified'=>'Terverifikasi', 'rejected'=>'Ditolak', default=>$payment->status} }}</span></td>
                <td>
                    @if($payment->status === 'pending' && $payment->proof_path)
                        <form method="POST" action="{{ route('provesta.accounting.payments.verify', $payment) }}" onsubmit="return confirm('Sudah memeriksa bukti dan memastikan dana masuk rekening? Verifikasi akan membuat jurnal.');" style="margin-bottom:10px">
                            @csrf @method('PATCH')
                            <label style="font-size:12px;display:flex;align-items:center;gap:6px;margin-bottom:5px"><input type="checkbox" name="confirmation" value="1" required> Dana masuk dan cocok dengan bukti</label>
                            <button type="submit" class="primary" style="padding:7px 11px">Verifikasi</button>
                        </form>
                        <form method="POST" action="{{ route('provesta.accounting.payments.reject', $payment) }}" onsubmit="return confirm('Tolak pembayaran ini?');">
                            @csrf @method('PATCH')
                            <label style="font-size:12px">Alasan penolakan
                                <input type="text" name="reason" minlength="5" maxlength="500" placeholder="Contoh: Dana belum diterima" required>
                            </label>
                            <button type="submit" style="margin-top:5px">Tolak</button>
                        </form>
                    @elseif($payment->status === 'pending')
                        <span class="subtle">Data lama tanpa bukti — tidak bisa diverifikasi melalui UI ini</span>
                    @else
                        <span class="subtle">Sudah diproses</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">Belum ada pembayaran untuk filter ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pagination">{{ $payments->links() }}</div>
</section>
@endsection
