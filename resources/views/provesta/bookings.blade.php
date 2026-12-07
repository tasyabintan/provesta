@extends('provesta.layout')
@section('title', 'Pemesanan')
@section('content')
<h1 class="heading">{{ auth()->user()->hasRole('Pembeli') ? 'Pemesanan Saya' : 'Data Pemesanan' }}</h1>
<p class="lead">Daftar pemesanan yang tercatat dalam database.</p>
<section class="panel"><div class="tablewrap"><table><thead><tr><th>Nomor</th><th>Unit</th>@unless(auth()->user()->hasRole('Pembeli'))<th>Pembeli</th>@endunless<th>Tanggal</th><th>Harga</th><th>Status</th></tr></thead><tbody>
@forelse($bookings as $booking)<tr><td><strong>{{ $booking->booking_number }}</strong></td><td>{{ $booking->unit?->code ?? '-' }}</td>@unless(auth()->user()->hasRole('Pembeli'))<td>{{ $booking->buyer?->name ?? '-' }}</td>@endunless<td>{{ $booking->booking_date?->format('d/m/Y') ?? '-' }}</td><td>{{ \App\Support\DisplayMoney::idr($booking->agreed_price) }}</td><td><span class="badge {{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td></tr>
@empty<tr><td colspan="6" class="empty">Belum ada pemesanan.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $bookings->links() }}</div></section>
@endsection
