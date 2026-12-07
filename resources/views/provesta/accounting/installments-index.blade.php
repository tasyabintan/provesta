@extends('provesta.layout')
@section('title', 'Jadwal Cicilan')
@section('content')
<h1 class="heading">Jadwal Cicilan</h1>
<p class="lead">Pilih pemesanan untuk melihat atau menyusun termin pembayaran. Nilai DP yang direncanakan bukan bukti pembayaran.</p>
<section class="panel">
    <h2>Daftar Pemesanan</h2>
    <form class="filters" method="GET" action="{{ route('provesta.accounting.installments.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari nomor, pembeli, unit" aria-label="Cari pemesanan">
        <button type="submit">Cari</button>
    </form>
    <div class="tablewrap">
        <table>
            <thead><tr><th>Nomor</th><th>Pembeli</th><th>Unit</th><th>Harga Disepakati</th><th>Jadwal</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td><strong>{{ $item->booking_number }}</strong></td>
                        <td>{{ $item->buyer?->name ?? '-' }}</td>
                        <td>{{ $item->unit?->code ?? '-' }}</td>
                        <td>{{ \App\Support\DisplayMoney::idr($item->agreed_price) }}</td>
                        <td><span class="badge {{ $item->installments_count > 0 ? 'approved' : 'pending' }}">{{ $item->installments_count > 0 ? $item->installments_count . ' termin' : 'Belum dibuat' }}</span></td>
                        <td><a href="{{ route('provesta.accounting.installments.show', $item) }}" style="color:#244d9d;font-weight:700">Lihat / Kelola</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada pemesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $items->links() }}</div>
</section>
@endsection
