@extends('provesta.layout')
@section('title', 'Kelola RAB Unit')
@section('content')
<h1 class="heading">Kelola RAB Unit</h1>
<p class="lead">Penyusunan anggaran pembangunan berdasarkan unit properti, tanpa estimasi AI.</p>
<div class="notice">RAB yang sudah disetujui dan dikunci tidak dapat diubah. Untuk skenario demo: Accounting membuat dan mengedit RAB berstatus Submitted; Owner menyetujui RAB setelah rinciannya lengkap. RAB approved terkunci.</div>
@if($canManage)
<section class="panel">
    <h2>Buat RAB</h2>
    <form class="accounting-form" action="{{ route('provesta.rab.store') }}" method="POST">
        @csrf
        <label>Unit properti
            <select name="unit_id" required><option value="">Pilih unit</option>
                @foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('unit_id') == $unit->id)>{{ $unit->code }}</option>@endforeach
            </select>
        </label>
        <label>Catatan (opsional)<input type="text" name="notes" maxlength="2000" value="{{ old('notes') }}" placeholder="Misalnya RAB pekerjaan interior"></label>
        <div class="form-full"><button type="submit" class="primary">Buat RAB</button></div>
    </form>
</section>
@endif
<section class="panel">
    <h2>Daftar RAB</h2>
    <form method="GET" class="filters" action="{{ route('provesta.rab.index') }}">
        <select name="unit_id"><option value="">Semua unit</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit_id') == $unit->id)>{{ $unit->code }}</option>@endforeach</select>
        <button type="submit">Filter</button>
    </form>
    <div class="tablewrap"><table>
        <thead><tr><th>Nomor RAB</th><th>Unit</th><th>Nilai RAB</th><th>Status</th><th>Detail</th></tr></thead>
        <tbody>
        @forelse($budgets as $budget)
            <tr><td><strong>{{ $budget->budget_number }}</strong></td><td>{{ $budget->unit?->code }}</td><td>{{ \App\Support\DisplayMoney::idr($budget->total_amount) }}</td><td><span class="badge {{ $budget->status }}">{{ ucfirst($budget->status === 'draft' ? 'submitted' : $budget->status) }}</span> @if($budget->is_locked)🔒@endif</td><td><a href="{{ route('provesta.rab.show', $budget) }}" style="color:#2855a2;text-decoration:underline">{{ $budget->status === 'submitted' && !$budget->is_locked && $canManage ? 'Edit' : 'Buka' }}</a> &nbsp; <a href="{{ route('provesta.rab.variance', $budget) }}" style="color:#2855a2;text-decoration:underline">Bandingkan</a></td></tr>
        @empty<tr><td colspan="6" class="empty">Belum ada RAB.</td></tr>@endforelse
        </tbody>
    </table></div>
    <div class="pagination">{{ $budgets->links() }}</div>
</section>
@endsection
