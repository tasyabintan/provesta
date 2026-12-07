@extends('provesta.layout')
@section('title','Laporan Realisasi Biaya')
@section('content')
<h1 class="heading">Laporan Realisasi Biaya</h1>
<p class="lead">Rekapitulasi realisasi pembangunan per RAB dan unit, bukan riwayat input transaksi.</p>
@include('provesta.reports.budget-nav')
@include('provesta.reports.filter')
@include('provesta.reports.export-button', ['exportKind' => 'realisasi'])
<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(210px,1fr))">
  <div class="card">Jumlah pencatatan<div class="stat">{{ $count }}</div></div>
  <div class="card">Total anggaran RAB terkait<div class="stat">{{ \App\Support\DisplayMoney::idr($budgetCents / 100) }}</div></div>
  <div class="card">Total realisasi periode<div class="stat">{{ \App\Support\DisplayMoney::idr($totalCents / 100) }}</div></div>
  <div class="card">Selisih periode dibanding RAB<div class="stat">{{ \App\Support\DisplayMoney::idr(($budgetCents-$totalCents) / 100) }}</div></div>
</div>
<div class="notice">Filter tanggal berlaku pada realisasi, sedangkan nilai anggaran RAB ditampilkan penuh sebagai pembanding. Jika hanya sebagian periode dipilih, selisih bukan sisa anggaran kumulatif. Beberapa revisi RAB ditampilkan terpisah.</div>
<section class="panel">
  <h2>Rekapitulasi per RAB</h2>
  <div class="tablewrap"><table>
    <thead><tr><th>Nomor RAB</th><th>Unit</th><th>Jumlah pencatatan</th><th>Anggaran RAB</th><th>Realisasi periode</th><th>Selisih</th><th>Penggunaan</th><th>Kondisi</th></tr></thead>
    <tbody>
    @forelse($summaryRows as $row)
      @php
        $variance=$row['budget_cents']-$row['actual_cents'];
        $usage=$row['budget_cents']>0 ? $row['actual_cents']/$row['budget_cents']*100 : null;
      @endphp
      <tr>
        <td><strong>{{ $row['rab'] }}</strong></td><td>{{ $row['unit'] }}</td>
        <td>{{ $row['count'] }}</td>
        <td>{{ \App\Support\DisplayMoney::idr($row['budget_cents']/100) }}</td>
        <td>{{ \App\Support\DisplayMoney::idr($row['actual_cents']/100) }}</td>
        <td>{{ \App\Support\DisplayMoney::idr($variance/100) }}</td>
        <td>{{ $usage===null ? '-' : number_format($usage, 2, ',', '.').'%' }}</td>
        <td><span class="badge {{ $usage===null ? 'pending' : ($variance<0 ? 'rejected' : 'approved') }}">{{ $usage===null ? 'Tanpa Anggaran' : ($variance<0 ? 'Melebihi Anggaran' : 'Dalam Anggaran') }}</span></td>
      </tr>
    @empty
      <tr><td colspan="8" class="empty">Belum ada realisasi pada filter ini.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</section>
@endsection
