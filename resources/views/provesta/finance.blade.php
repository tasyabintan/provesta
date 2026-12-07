@extends('provesta.layout')
@section('title', ['payments'=>'Pembayaran','budgets'=>'RAB Unit','realizations'=>'Realisasi Biaya','journals'=>'Jurnal Umum'][$section])
@section('content')
<h1 class="heading">{{ ['payments'=>'Daftar Pembayaran','budgets'=>'RAB Unit Properti','realizations'=>'Realisasi Biaya','journals'=>'Jurnal Umum'][$section] }}</h1>
<p class="lead">Data keuangan tercatat — tampilan baca saja untuk pemeriksaan awal.</p>
<div class="notice">Perubahan transaksi keuangan dilakukan melalui backend yang memiliki validasi dan otorisasi; halaman ini tidak melakukan posting atau persetujuan.</div>
<section class="panel"><div class="tablewrap"><table><thead><tr>
@if($section === 'payments')<th>No. Pembayaran</th><th>Tanggal</th><th>Jenis</th><th>Nominal</th><th>Status</th>
@elseif($section === 'budgets')<th>No. RAB</th><th>Unit</th><th>Revisi</th><th>Nilai</th><th>Status</th>
@elseif($section === 'realizations')<th>No. Realisasi</th><th>Unit</th><th>Tanggal</th><th>Nilai</th><th>RAB</th>
@else<th>No. Jurnal</th><th>Tanggal</th><th>Uraian</th><th>Baris Jurnal</th><th>Status</th>@endif
</tr></thead><tbody>
@forelse($items as $item)
<tr>
@if($section === 'payments')<td>{{ $item->payment_number }}</td><td>{{ $item->payment_date?->format('d/m/Y') }}</td><td>{{ $item->payment_type }}</td><td>{{ \App\Support\DisplayMoney::idr($item->amount) }}</td><td><span class="badge {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
@elseif($section === 'budgets')<td>{{ $item->budget_number }}</td><td>{{ $item->unit?->code ?? '-' }}</td><td>{{ $item->revision_number }}</td><td>{{ \App\Support\DisplayMoney::idr($item->total_amount) }}</td><td><span class="badge {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
@elseif($section === 'realizations')<td>{{ $item->realization_number }}</td><td>{{ $item->unit?->code ?? '-' }}</td><td>{{ $item->realization_date?->format('d/m/Y') }}</td><td>{{ \App\Support\DisplayMoney::idr($item->total_amount) }}</td><td>{{ $item->budget?->budget_number ?? '-' }}</td>
@else<td><a style="color:#2855a2;font-weight:700;text-decoration:underline" href="{{ route('provesta.ui.journals.show', $item) }}">{{ $item->journal_number }}</a></td><td>{{ $item->journal_date?->format('d/m/Y') }}</td><td>{{ $item->description }}</td><td>{{ $item->details_count }}</td><td><span class="badge {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>@endif
</tr>
@empty<tr><td colspan="5" class="empty">Belum ada data.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $items->links() }}</div></section>
@endsection
