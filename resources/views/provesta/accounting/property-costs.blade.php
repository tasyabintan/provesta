@extends('provesta.layout')

@section('title', 'Alokasi Biaya Bersama Proyek')

@section('content')

<style>
.pc-header{
    background:#162032;
    color:#fff;
    padding:22px;
    border-radius:12px;
    margin-bottom:20px
}
.pc-header h1{
    color:#fff;
    margin:0 0 8px
}
.pc-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(190px,1fr));
    gap:12px;
    margin:15px 0
}
.pc-stat{
    background:#f5f6f9;
    padding:15px;
    border-radius:9px
}
.pc-stat small{
    display:block;
    color:#657084;
    margin-bottom:7px
}
.pc-stat strong{
    font-size:18px;
    color:#162032
}
.pc-warning{
    background:#fff4df;
    border:1px solid #ead5ad;
    color:#855b17;
    padding:12px;
    border-radius:8px;
    margin:12px 0
}
.pc-success{
    background:#eaf5ee;
    color:#17633d;
    padding:12px;
    border-radius:8px
}
.pc-form{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
    gap:12px;
    margin-top:15px
}
.pc-full{
    grid-column:1/-1
}
.pc-unit{
    border:1px solid #e1e5eb;
    padding:16px;
    border-radius:10px;
    margin:15px 0
}
.pc-unit h3{
    margin-top:0
}
.pc-form input:not([type=checkbox]){
    width:100%
}
.pc-form button{
    justify-self:start
}
</style>

<div class="pc-header">
    <h1>Alokasi Biaya Bersama Proyek</h1>
    <div>
        Pengaturan pembagian biaya bersama
        untuk proyek dengan beberapa unit.
    </div>
</div>

@if($errors->any())
    <div class="pc-warning">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@if(session('success'))
    <div class="pc-success">
        {{ session('success') }}
    </div>
@endif

@forelse($projects as $project)

    @php
        $allocations = $project->propertyCostAllocations->keyBy('unit_id');

        $approved = $allocations->isNotEmpty()
            && $allocations->every(fn($item) => $item->is_approved);

        $locked = $project->units->contains(
            fn($unit) => $unit->cost_finalized_at !== null
        ) || $allocations->contains(
            fn($item) => $item->finalized_at !== null
        );

        $canManage = !$isOwner
            && auth()->user()->can('realizations.manage');
    @endphp

    <section class="panel" style="margin-bottom:20px">

        <h2>{{ $project->project_name }}</h2>

        <p>{{ $project->units->count() }} unit properti</p>

        @if($project->units->count() === 1)

            <div class="pc-success">
                Proyek satu unit: seluruh biaya bersama
                dialokasikan otomatis sebesar 100%.
            </div>

        @elseif($project->units->count() > 1)

            <h3>Alokasi Biaya Bersama</h3>

            @if($canManage && !$approved && !$locked)

                <form class="pc-form"
                    method="POST"
                    action="{{ route('provesta.property.allocation.store', $project) }}">

                    @csrf

                    @foreach($project->units as $unit)

                        <label>
                            {{ $unit->code }} (basis points)

                            <input type="number"
                                name="allocations[{{ $unit->id }}]"
                                min="1"
                                max="10000"
                                required
                                value="{{ $allocations->get($unit->id)?->allocation_basis_points }}">
                        </label>

                    @endforeach

                    <div class="pc-full">
                        Total wajib 10.000 basis points (100%).
                        Contoh: 40% = 4.000.
                    </div>

                    <label>
                        Dasar alokasi
                        <input name="basis" required maxlength="255"
                            value="{{ $allocations->first()?->allocation_basis }}"
                            placeholder="Contoh: luas tanah">
                    </label>

                    <label>
                        Referensi
                        <input name="reference" required maxlength="255"
                            value="{{ $allocations->first()?->reference_number }}"
                            placeholder="Nomor dokumen">
                    </label>

                    <label class="pc-full">
                        Catatan
                        <textarea name="notes" maxlength="5000">{{ $allocations->first()?->notes }}</textarea>
                    </label>

                    <button class="primary" type="submit">
                        Simpan Alokasi
                    </button>

                </form>

            @else

                <div class="tablewrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Unit</th>
                                <th>Proporsi</th>
                                <th>Dasar</th>
                                <th>Referensi</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                        @forelse($allocations as $allocation)

                            <tr>
                                <td>{{ $allocation->unit?->code }}</td>
                                <td>{{ $allocation->allocation_percentage }}%</td>
                                <td>{{ $allocation->allocation_basis }}</td>
                                <td>{{ $allocation->reference_number }}</td>
                                <td>{{ $allocation->status_label }}</td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="5">
                                    Belum tersedia rancangan alokasi.
                                </td>
                            </tr>

                        @endforelse

                        </tbody>
                    </table>
                </div>

            @endif

            @if($isOwner && !$approved && !$locked && $allocations->isNotEmpty())

                <form method="POST"
                    action="{{ route('provesta.property.allocation.approve', $project) }}"
                    style="margin-top:15px">

                    @csrf
                    @method('PATCH')

                    <button class="primary" type="submit"
                        onclick="return confirm('Setujui dasar alokasi biaya proyek?')">
                        Setujui Alokasi
                    </button>

                </form>

            @endif

        @endif

        @foreach($project->units as $unit)

            <div class="pc-unit">

                <h3>{{ $unit->code }} — {{ $unit->type }}</h3>

                <p>{{ $unit->construction_status_label }}</p>

                @php
                    $summary = app(
                        \App\Services\PropertyCostService::class
                    )->summarize($unit);
                @endphp

                <div class="pc-grid">

                    <div class="pc-stat">
                        <small>Biaya langsung aktual</small>
                        <strong>
                            {{ \App\Support\DisplayMoney::idr($summary['direct_cost']) }}
                        </strong>
                    </div>

                    <div class="pc-stat">
                        <small>Biaya langsung terposting</small>
                        <strong>
                            {{ \App\Support\DisplayMoney::idr($summary['posted_direct_cost']) }}
                        </strong>
                    </div>

                    <div class="pc-stat">
                        <small>Biaya bersama seluruh proyek</small>
                        <strong>
                            {{ \App\Support\DisplayMoney::idr($summary['shared_project_cost']) }}
                        </strong>
                    </div>

                    <div class="pc-stat">
                        <small>Biaya perolehan final unit</small>
                        <strong>
                            {{ $unit->final_cost !== null
                                ? \App\Support\DisplayMoney::idr($unit->final_cost)
                                : 'Belum difinalisasi' }}
                        </strong>
                    </div>

                </div>

                @if($summary['has_unposted_realizations'])

                    <div class="pc-warning">
                        Realisasi belum direkonsiliasi:
                        {{ implode(', ', $summary['unposted_realizations']) }}
                    </div>

                @endif

                @if($summary['has_invalid_realizations'])

                    <div class="pc-warning">
                        Terdapat jurnal realisasi yang tidak valid.
                    </div>

                @endif

                @if($unit->is_cost_finalized)

                    <div class="pc-success">
                        Biaya perolehan sudah dikunci.
                        Referensi: {{ $unit->completion_reference }}.
                    </div>

                @else

                    <p>Finalisasi pembangunan dilakukan melalui Data Unit.</p>

                @endif

            </div>

        @endforeach

    </section>

@empty

    <section class="panel">
        Tidak ada proyek multi-unit yang membutuhkan alokasi biaya bersama.
    </section>

@endforelse

@endsection