@extends('provesta.layout')
@section('title', 'Realisasi Biaya')
@section('content')
<h1 class="heading">Catat Realisasi Biaya</h1>
<p class="lead">Realisasi pembangunan harus terhubung dengan komponen RAB yang sudah disetujui.</p>
<div class="notice">Data ini adalah realisasi biaya pembangunan, belum menjadi jurnal otomatis. Gunakan data simulasi sampai kebijakan akuntansi pembangunan ditentukan.</div>
@if($canManage)
<section class="panel"><h2>Tambah Realisasi</h2>
    @if($approvedBudgets->isEmpty())
        <p class="empty">Belum tersedia RAB approved yang terkunci.</p>
    @else
    <form method="POST" action="{{ route('provesta.rab.realizations.store') }}" class="accounting-form">
        @csrf
        <label>RAB Disetujui
            <select name="budget_id" id="rab-budget" required>
                <option value="">Pilih RAB</option>
                @foreach($approvedBudgets as $budget)<option value="{{ $budget->id }}" @selected(old('budget_id') == $budget->id)>{{ $budget->budget_number }} — {{ $budget->unit?->code }}</option>@endforeach
            </select>
        </label>
        <label>Detail komponen RAB
            <select name="details[0][budget_detail_id]" id="rab-component" required><option value="">Pilih RAB terlebih dahulu</option></select>
        </label>
        <label>Tanggal realisasi<input type="date" name="realization_date" required value="{{ old('realization_date', now()->format('Y-m-d')) }}"></label>
        <label>Volume realisasi<input type="number" min="0.001" step="0.001" name="details[0][quantity]" value="{{ old('details.0.quantity') }}" required></label>
        <label>Harga satuan aktual (Rp)<input type="number" min="0.01" step="0.01" name="details[0][unit_price]" value="{{ old('details.0.unit_price') }}" required></label>
        <label>Catatan (opsional)<input name="notes" maxlength="2000" value="{{ old('notes') }}"></label>
        <div class="form-full"><button type="submit" class="primary" onclick="return confirm('Simpan catatan realisasi biaya ini?')">Simpan Realisasi</button></div>
    </form>
    <script type="application/json" id="rab-components-data">@json($componentMap)</script>
    <script>
    (() => {
        const data = JSON.parse(document.getElementById('rab-components-data').textContent);
        const budget = document.getElementById('rab-budget');
        const component = document.getElementById('rab-component');
        const original = @json($oldDetailId);
        const refresh = () => {
            component.replaceChildren(new Option('Pilih komponen', ''));
            for (const line of (data[budget.value] || [])) {
                const option = new Option(line.label, String(line.id));
                option.selected = String(line.id) === String(original);
                component.add(option);
            }
        };
        budget.addEventListener('change', refresh);
        refresh();
    })();
    </script>
    @endif
</section>
@endif
<section class="panel"><h2>Riwayat Realisasi</h2><div class="tablewrap"><table>
    <thead><tr><th>Nomor</th><th>Unit</th><th>RAB</th><th>Tanggal</th><th>Nilai</th><th>Keterangan</th><th>Detail</th><th>Perbandingan</th></tr></thead>
    <tbody>@forelse($records as $record)
    <tr><td>{{ $record->realization_number }}</td><td>{{ $record->unit?->code }}</td><td>{{ $record->budget?->budget_number }}</td><td>{{ $record->realization_date?->format('d/m/Y') }}</td><td>{{ \App\Support\DisplayMoney::idr($record->total_amount) }}</td><td>{{ $record->notes ?: '-' }}</td><td><a href="{{ route('provesta.rev7.realizations.show',$record) }}">Lihat detail</a></td><td><a style="color:#2855a2;text-decoration:underline" href="{{ route('provesta.rab.variance', $record->budget_id) }}">Lihat</a></td></tr>
    @empty<tr><td colspan="8" class="empty">Belum ada realisasi.</td></tr>@endforelse</tbody></table></div>
    <div class="pagination">{{ $records->links() }}</div>
</section>
@endsection
