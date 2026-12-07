@extends('provesta.layout')
@section('title', 'Detail RAB Unit')
@section('content')
<a href="{{ route('provesta.rab.index') }}" style="color:#2855a2">← Kembali ke daftar RAB</a>
<h1 class="heading" style="margin-top:16px">{{ $budget->budget_number }}</h1>
<p class="lead">Unit {{ $budget->unit?->code }} · Revisi {{ $budget->revision_number }} · <span class="badge {{ $budget->status }}">{{ ucfirst($budget->status) }}</span> @if($budget->is_locked)🔒 Terkunci @endif</p>
<div class="cards" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <div class="card"><div class="subtle">Total RAB</div><div class="stat">{{ \App\Support\DisplayMoney::idr($budget->total_amount) }}</div></div>
    <div class="card"><div class="subtle">Realisasi dicatat</div><div class="stat">{{ \App\Support\DisplayMoney::idr(\App\Support\DecimalAmount::format($actualCents)) }}</div></div>
    <div class="card"><div class="subtle">Selisih anggaran</div><div class="stat">{{ ($budgetCents-$actualCents) < 0 ? '-' : '' }}{{ \App\Support\DisplayMoney::idr(\App\Support\DecimalAmount::format(abs($budgetCents-$actualCents))) }}</div></div>
</div>
@if(auth()->user()->hasRole('Owner') && $budget->status === 'submitted' && !$budget->is_locked)
<section class="panel">
    <h2>Persetujuan Owner</h2>
    <p>Periksa komponen, volume, harga satuan, dan total sebelum menyetujui. Setelah disetujui, RAB terkunci.</p>
    <form method="POST" action="{{ route('provesta.rab.approve', $budget) }}"
          onsubmit="return confirm('Setujui dan kunci RAB ini? Perubahan memerlukan proses revisi.');">
        @csrf
        @method('PATCH')
        <button type="submit" class="primary">Setujui &amp; Kunci RAB</button>
    </form>
</section>
@endif
<div class="notice">RAB berstatus approved dikunci. Angka realisasi yang tampil adalah biaya tercatat, bukan otomatis jurnal atau kas keluar. <a href="{{ route('provesta.rab.variance', $budget) }}" style="text-decoration:underline">Lihat perbandingan detail</a>.</div>
@if($canManage && $budget->status === 'draft' && !$budget->is_locked)
<section class="panel"><h2>Tambah Komponen RAB</h2>
    <form method="POST" action="{{ route('provesta.rab.details.store', $budget) }}" class="accounting-form">
        @csrf
        <label>Material<select name="material_id" required><option value="">Pilih material</option>@foreach($materials as $material)<option value="{{ $material->id }}" @selected(old('material_id') == $material->id)>{{ $material->name }} ({{ $material->unit_name }})</option>@endforeach</select></label>
        <label>Komponen pekerjaan<input name="work_component" maxlength="255" required value="{{ old('work_component') }}" placeholder="Contoh pekerjaan struktur"></label>
        <label>Periode (opsional)<input name="period" maxlength="30" value="{{ old('period') }}" placeholder="2026-12"></label>
        <label>Volume<input type="number" step="0.001" min="0.001" name="quantity" required value="{{ old('quantity') }}" placeholder="10.000"></label>
        <label>Harga satuan (Rp)<input type="number" step="0.01" min="0.01" name="unit_price" required value="{{ old('unit_price') }}" placeholder="65000"></label>
        <div class="form-full"><button class="primary">Simpan Komponen</button></div>
    </form>
</section>
@endif
<section class="panel"><h2>Rincian Anggaran</h2><div class="tablewrap"><table>
    <thead><tr><th>Komponen</th><th>Material</th><th>Volume</th><th>Harga satuan</th><th>Jumlah</th>@if($canManage && $budget->status === 'draft' && !$budget->is_locked)<th>Tindakan</th>@endif</tr></thead>
    <tbody>@forelse($budget->details as $detail)
    <tr><td>{{ $detail->work_component }}</td><td>{{ $detail->material?->name }}</td><td>{{ $detail->quantity }}</td><td>{{ \App\Support\DisplayMoney::idr($detail->unit_price) }}</td><td>{{ \App\Support\DisplayMoney::idr($detail->total_amount) }}</td>
    @if($canManage && $budget->status === 'draft' && !$budget->is_locked)<td><form method="POST" action="{{ route('provesta.rab.details.destroy', [$budget, $detail]) }}" onsubmit="return confirm('Hapus komponen RAB draft ini?')">@csrf @method('DELETE')<button type="submit" class="logout">Hapus</button></form></td>@endif</tr>
    @empty<tr><td colspan="6" class="empty">Belum ada komponen.</td></tr>@endforelse</tbody>
    </table></div>
    @if($canManage && $budget->status === 'draft' && !$budget->is_locked && $budget->details->isNotEmpty())
    <form method="POST" action="{{ route('provesta.rab.submit', $budget) }}" onsubmit="return confirm('Ajukan RAB untuk persetujuan? Setelah diajukan, rincian tidak dapat diedit melalui halaman ini.')" style="margin-top:18px">@csrf @method('PATCH')<button type="submit" class="primary">Ajukan RAB</button></form>
    @endif
</section>
@endsection
