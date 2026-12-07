@extends('provesta.layout')
@section('title', 'Perbandingan Anggaran dan Realisasi')
@section('content')
<a href="{{ route('provesta.rab.show', $budget) }}" style="color:#2855a2">← Kembali ke detail RAB</a>
<h1 class="heading" style="margin-top:16px">Perbandingan Anggaran vs Realisasi</h1>
<p class="lead">{{ $budget->budget_number }} · Unit {{ $budget->unit?->code }}</p>
<div class="cards" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <div class="card"><div class="subtle">Anggaran disetujui / tercatat</div><div class="stat">{{ \App\Support\DisplayMoney::idr($budget->total_amount) }}</div></div>
    <div class="card"><div class="subtle">Total realisasi</div><div class="stat">{{ \App\Support\DisplayMoney::idr(\App\Support\DecimalAmount::format($actualCents)) }}</div></div>
    <div class="card"><div class="subtle">Sisa / Selisih</div><div class="stat">{{ $budgetCents < $actualCents ? '-' : '' }}{{ \App\Support\DisplayMoney::idr(\App\Support\DecimalAmount::format(abs($budgetCents-$actualCents))) }}</div></div>
</div>
@if($actualCents > $budgetCents)
    <div class="validation-errors"><strong>Exception Report:</strong> Realisasi biaya lebih besar daripada total anggaran RAB sebesar {{ \App\Support\DisplayMoney::idr(\App\Support\DecimalAmount::format($actualCents-$budgetCents)) }}.</div>
@else
    <div class="notice">Total realisasi belum melebihi anggaran. Perbandingan tetap perlu ditinjau pada tiap komponen.</div>
@endif
<section class="panel"><h2>Perbandingan per komponen RAB</h2>
    <div class="tablewrap"><table>
        <thead><tr><th>Komponen</th><th>Material</th><th>Anggaran</th><th>Realisasi</th><th>Selisih</th><th>Kondisi</th></tr></thead>
        <tbody>
        @forelse($budget->details as $detail)
            @php
                $planned = \App\Support\DecimalAmount::cents((string) $detail->total_amount);
                $used = $actualByDetail[$detail->id] ?? 0;
                $difference = $planned - $used;
            @endphp
            <tr><td>{{ $detail->work_component }}</td><td>{{ $detail->material?->name }}</td><td>{{ \App\Support\DisplayMoney::idr($detail->total_amount) }}</td><td>{{ \App\Support\DisplayMoney::idr(\App\Support\DecimalAmount::format($used)) }}</td><td>{{ $difference < 0 ? '-' : '' }}{{ \App\Support\DisplayMoney::idr(\App\Support\DecimalAmount::format(abs($difference))) }}</td><td>@if($difference < 0)<span class="badge pending">Melebihi anggaran</span>@else<span class="badge approved">Dalam anggaran</span>@endif</td></tr>
        @empty<tr><td colspan="6" class="empty">Belum ada komponen.</td></tr>@endforelse
        </tbody>
    </table></div>
</section>
<section class="panel"><h2>Riwayat Realisasi</h2><div class="tablewrap"><table>
    <thead><tr><th>Nomor Realisasi</th><th>Tanggal</th><th>Nilai</th><th>Catatan</th></tr></thead>
    <tbody>@forelse($records as $record)<tr><td>{{ $record->realization_number }}</td><td>{{ $record->realization_date?->format('d/m/Y') }}</td><td>{{ \App\Support\DisplayMoney::idr($record->total_amount) }}</td><td>{{ $record->notes ?: '-' }}</td></tr>
    @empty<tr><td colspan="4" class="empty">Belum ada realisasi.</td></tr>@endforelse</tbody>
    </table></div>
</section>
<div class="notice">Exception Report berbasis selisih nominal. Perbandingan ini tidak membuktikan pembayaran ke supplier, dan belum memposting jurnal akuntansi.</div>
@endsection
