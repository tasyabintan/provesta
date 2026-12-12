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

@if($item->is_handed_over)
    <div style="margin-top:8px;color:#17633d">
        Sudah Serah Terima
        <br>{{ $item->handover_date->format('d/m/Y') }}
        <br>{{ $item->handover_reference }}
    </div>
@elseif($item->status === 'confirmed'
    && $item->unit?->is_ready_for_handover
    && auth()->user()->hasRole('Departemen Accounting')
    && auth()->user()->can('sales.manage'))

    <form method="POST"
        action="{{ route('provesta.property.handover', $item) }}"
        style="display:grid;gap:8px;margin-top:12px;min-width:220px">

        @csrf

        <label>
            Tanggal serah terima
            <input type="date"
                name="date"
                max="{{ now()->toDateString() }}"
                required>
        </label>

        <label>
            Nomor BAST
            <input name="reference" maxlength="255" required>
        </label>

        <label>
            <input type="checkbox"
                name="confirmed" value="1" required>
            Pengendalian properti telah diserahkan.
        </label>

        <button type="submit" class="primary"
            onclick="return confirm('Catat serah terima, pendapatan dan HPP?')">
            Serah Terima
        </button>

    </form>
@else
    <div style="margin-top:8px;font-size:12px;color:#657084">
        Menunggu finalisasi pembangunan.
    </div>
@endif
@else - @endif
</td>
</tr>
@empty<tr><td colspan="8" class="empty">Belum ada transaksi.</td></tr>@endforelse
</tbody></table></div>
<div class="pagination">{{ $items->links() }}</div></div>
@endsection
