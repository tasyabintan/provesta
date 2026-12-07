@extends('provesta.layout')
@section('title', 'Screening Pembeli')
@section('content')
<h1 class="heading">Screening Pembeli</h1><p class="lead">Periksa dan putuskan screening yang diajukan otomatis dari profil Pembeli.</p>
<div class="notice">Pengajuan screening dibuat otomatis ketika Pembeli melengkapi Profil Saya. Accounting hanya meninjau pengajuan yang menunggu.</div>
<section class="panel"><h2>Daftar Screening</h2><div class="tablewrap"><table><thead><tr><th>Pembeli</th><th>Tanggal</th><th>Status</th><th>Catatan</th><th>Tindakan</th></tr></thead><tbody>
@forelse($items as $item)<tr><td>{{ $item->buyer?->name ?? '-' }}</td><td>{{ $item->screening_date?->format('d/m/Y') ?? '-' }}</td><td><span class="badge {{ $item->status }}">{{ $item->status }}</span></td><td>{{ $item->notes ?: '-' }}</td><td><a href="{{ route('provesta.accounting.screenings.detail', $item) }}" class="primary" style="display:inline-block;margin-bottom:8px;padding:7px 12px">Lihat Detail</a> 
@if($item->status === 'pending')<span class="subtle">Buka detail untuk memutuskan</span>@else Ditinjau @endif
</td></tr>
@empty<tr><td colspan="5" class="empty">Belum ada pengajuan screening.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $items->links() }}</div></section>
@endsection
