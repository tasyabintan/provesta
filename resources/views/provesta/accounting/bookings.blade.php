@extends('provesta.layout')
@section('title', 'Pengajuan Transaksi Unit')
@section('content')
<h1 class="heading">Pengajuan Transaksi Unit</h1>
<p class="lead">Pembeli mengajukan pemesanan dari katalog. Accounting hanya memeriksa lalu menyetujui atau menolak.</p>
<div class="panel"><h2>Daftar Pengajuan</h2>
<div class="tablewrap"><table><thead><tr><th>Nomor</th><th>Pembeli</th><th>Unit</th><th>Harga</th><th>DP</th><th>Rencana Cicilan</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
@forelse($items as $item)
<tr>
<td><strong>{{ $item->booking_number }}</strong></td>
<td>{{ $item->buyer?->name ?? '-' }}</td>
<td>{{ $item->unit?->code ?? '-' }}</td>
<td>{{ \App\Support\DisplayMoney::idr($item->agreed_price) }}</td>
<td>{{ \App\Support\DisplayMoney::idr($item->planned_dp) }}</td>
<td>@if($item->installment_count){{ $item->installment_count }} bulan<br><small>Mulai {{ $item->first_due_date?->format('d/m/Y') }}</small>@else<span class="subtle">Data lama</span>@endif</td>
<td><span class="badge {{ $item->status }}">{{ ['pending'=>'Menunggu', 'confirmed'=>'Disetujui','rejected'=>'Ditolak','cancelled'=>'Dibatalkan','completed'=>'Selesai'][$item->status] ?? $item->status }}</span></td>
<td>
@if($item->status === 'pending')
<form method="POST" action="{{ route('provesta.accounting.bookings.decide', $item) }}" style="display:grid;gap:7px;min-width:190px">@csrf @method('PATCH')
<button type="submit" class="primary" name="decision" value="approve" onclick="return confirm('Setujui transaksi dan buat jadwal cicilan otomatis?')">Setujui</button>
<label>Alasan jika ditolak<input type="text" name="reason" maxlength="1000" placeholder="Alasan penolakan"></label>
<button type="submit" name="decision" value="reject" onclick="return confirm('Tolak pengajuan ini?')">Tolak</button>
</form>
@elseif($item->status === 'confirmed' || $item->status === 'completed')
<a href="{{ route('provesta.accounting.installments.show', $item) }}">Lihat jadwal</a>
@else - @endif
</td>
</tr>
@empty<tr><td colspan="8" class="empty">Belum ada transaksi.</td></tr>@endforelse
</tbody></table></div>
<div class="pagination">{{ $items->links() }}</div></div>
@endsection
