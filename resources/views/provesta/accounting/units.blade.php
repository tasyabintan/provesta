@extends('provesta.layout')
@section('title', 'Kelola Data Unit')
@section('content')

@php
    $constructionStatuses = [
        'not_started' => 'Belum Dibangun',
        'in_progress' => 'Dalam Pembangunan',
        'completed' => 'Selesai Dibangun',
    ];

    $constructionBadgeClasses = [
        'not_started' => 'construction-not-started',
        'in_progress' => 'construction-in-progress',
        'completed' => 'construction-completed',
    ];

    $unitTypes = [
        'Rumah Kos (Rukost)',
        'Rumah',
        'Rumah Toko (Ruko)',
    ];
@endphp

<style>
.unit-thumb{
    width:90px;
    height:64px;
    object-fit:cover;
    border-radius:8px;
    background:#f5f1de
}

.unit-edit-action{
    display:inline-flex;
    align-items:center;
    gap:7px;
    padding:9px 13px;
    border:1px solid #d5a6a5;
    border-radius:9px;
    color:#162032;
    background:#f5f1de;
    text-decoration:none;
    font-weight:700;
    white-space:nowrap
}

.unit-edit-action:hover{
    background:#f0e1df;
    border-color:#ac7c7b
}

.unit-edit-action:focus-visible{
    outline:3px solid #7c90a0;
    outline-offset:2px
}

.unit-photo-preview{
    width:165px;
    height:118px;
    object-fit:cover;
    border-radius:10px;
    border:1px solid #e4e7ee;
    display:block;
    margin:9px 0
}

.unit-edit-help{
    font-size:13px;
    color:#5d6880;
    margin:7px 0
}

/* SPESIFIKASI DESKRIPSI UNIT */
.spec-box{
    display:grid;
    gap:12px;
    padding:14px;
    border:1px solid #dce0e7;
    border-radius:10px;
    background:#f8fafc;
    margin-top:6px
}

.spec-group-title{
    font-size:12px;
    font-weight:700;
    color:#475569;
    margin-bottom:6px
}

.spec-options{
    display:flex;
    gap:16px;
    flex-wrap:wrap;
    align-items:center
}

.spec-option{
    display:inline-flex !important;
    flex-direction:row !important;
    align-items:center;
    gap:7px;
    font-weight:500 !important;
    color:#162032;
    cursor:pointer;
    margin:0 !important
}

.spec-option input[type="radio"]{
    width:auto !important;
    margin:0
}

.spec-option.is-disabled{
    opacity:0.45;
    cursor:not-allowed
}

.spec-preview{
    font-size:13px;
    font-weight:600;
    color:#162032;
    background:#fff;
    border:1px solid #dce0e7;
    border-radius:8px;
    padding:9px 12px
}

/* HEADER FORM DAN TABEL */

.unit-form-panel{
    overflow:hidden
}

.unit-form-header{
    display:flex;
    align-items:center;
    gap:15px;
    background:#162032;
    color:#fff;
    padding:21px 24px;
    margin:-24px -24px 24px
}

.unit-form-icon{
    display:grid;
    place-items:center;
    flex-shrink:0;
    width:48px;
    height:48px;
    border-radius:12px;
    background:#2c384d;
    color:#d5a6a5
}

.unit-form-header h2{
    font-size:23px;
    line-height:1.3;
    color:#fff !important;
    margin:0 0 5px
}

.unit-form-header p{
    font-size:13px;
    color:#d6dce8;
    margin:0
}

.unit-form-section{
    font-size:12px;
    font-weight:750;
    letter-spacing:1px;
    text-transform:uppercase;
    color:#5d6880;
    border-bottom:1px solid #e6e9ef;
    padding:8px 0
}

.unit-form-footer{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    flex-wrap:wrap;
    border-top:1px solid #e6e9ef;
    padding-top:16px
}

/* STATUS PEMBANGUNAN */

.construction-badge{
    display:inline-block;
    padding:6px 11px;
    border-radius:20px;
    font-size:12px;
    font-weight:650;
    white-space:nowrap
}

.construction-not-started{
    background:#eef2f7;
    color:#475569
}

.construction-in-progress{
    background:#fff3dc;
    color:#986316
}

.construction-completed{
    background:#e5f5ed;
    color:#147344
}

.construction-unset{
    background:#f1f3f6;
    color:#727e90
}

.construction-form{
    display:flex;
    flex-direction:column;
    gap:7px;
    min-width:190px
}

.construction-form select{
    width:100%;
    padding:9px 10px;
    border:1px solid #dce0e7;
    border-radius:8px;
    background:#fff;
    color:#162032;
    font-size:13px
}

.construction-update-button{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    padding:8px 12px;
    border:0;
    border-radius:8px;
    background:#162032;
    color:#fff;
    font-size:12px;
    font-weight:650;
    cursor:pointer;
    white-space:nowrap
}

.construction-update-button:hover{
    background:#2c384d
}

.unit-readonly{
    background:#f3f5f8 !important;
    color:#162032;
    font-weight:700;
    cursor:default
}

.unit-status-help{
    font-size:12px;
    font-weight:400;
    color:#727e90;
    line-height:1.5
}

.unit-table{
    min-width:1050px
}

@media(max-width:700px){
    .unit-form-header{
        margin:-16px -16px 18px;
        padding:16px;
        gap:12px
    }

    .unit-form-header h2{
        font-size:20px
    }

    .unit-form-footer .primary{
        width:100%
    }
}
</style>

<h1 class="heading">Kelola Data Unit</h1>

<div style="margin-bottom:20px">
    <a class="primary"
        href="{{ route('provesta.property.index') }}">
        Alokasi Biaya Bersama Proyek
    </a>
</div>

<p class="lead">
    Tambah unit atau ubah data dan foto properti.
    Perubahan langsung tampil pada katalog Pembeli.
</p>

@if($editingUnit)

{{-- FORM EDIT DATA UNIT --}}

<section class="panel" id="form-unit">

    <h2>Edit Unit — {{ $editingUnit->code }}</h2>

    <p class="unit-edit-help">
        Hanya unit berstatus Tersedia yang dapat diubah.
        Kode unit dan status penjualan tidak bisa diganti.
        Status pembangunan dapat diperbarui melalui tabel Daftar Unit Properti.
    </p>

    <form
        method="POST"
        action="{{ route('provesta.accounting.units.update', $editingUnit) }}"
        class="accounting-form"
        enctype="multipart/form-data">

        @csrf
        @method('PATCH')

        <label>
            Kode unit

            <input
                value="{{ $editingUnit->code }}"
                readonly
                class="unit-readonly"
                aria-label="Kode unit tidak bisa diubah">
        </label>

        <label>
            Tipe unit

            <select name="type" required>
                <option value="" disabled
                    @selected(!old('type', $editingUnit->type))>
                    Pilih tipe unit
                </option>

                @foreach($unitTypes as $typeOption)
                    <option
                        value="{{ $typeOption }}"
                        @selected(old('type', $editingUnit->type) === $typeOption)>
                        {{ $typeOption }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            Lokasi

            <input
                name="location"
                required
                minlength="5"
                maxlength="255"
                value="{{ old('location', $editingUnit->location) }}"
                placeholder="Bekasi">
        </label>

        <label>
            Harga jual (Rp)

            <input
                name="sale_price"
                required
                type="number"
                min="500000000"
                step="0.01"
                value="{{ old('sale_price', $editingUnit->sale_price) }}">
        </label>

        <div class="form-full">
            <label style="margin-bottom:4px">Deskripsi (Spesifikasi Unit)</label>
            <input type="hidden" name="description" class="spec-description-input" value="{{ old('description', $editingUnit->description) }}">

            <div class="spec-box" data-spec-builder>
                <div>
                    <div class="spec-group-title">1. Pilih Jumlah Lantai</div>
                    <div class="spec-options">
                        <label class="spec-option">
                            <input type="radio" name="spec_floor" value="2 lantai"> 2 lantai
                        </label>
                        <label class="spec-option">
                            <input type="radio" name="spec_floor" value="3 lantai"> 3 lantai
                        </label>
                    </div>
                </div>

                <div>
                    <div class="spec-group-title">2. Pilih Jumlah Kamar</div>
                    <div class="spec-options">
                        <label class="spec-option">
                            <input type="radio" name="spec_room" value="4 kamar"> 4 kamar
                        </label>
                        <label class="spec-option">
                            <input type="radio" name="spec_room" value="6 kamar"> 6 kamar
                        </label>
                        <label class="spec-option">
                            <input type="radio" name="spec_room" value="10 kamar"> 10 kamar
                        </label>
                    </div>
                </div>

                <div>
                    <div class="spec-group-title">3. Luas Bangunan (Otomatis)</div>
                    <input type="text" class="unit-readonly spec-area-display" readonly placeholder="Pilih lantai dan kamar terlebih dahulu">
                </div>

                <div>
                    <div class="spec-group-title">Hasil Deskripsi yang Disimpan:</div>
                    <div class="spec-preview">-</div>
                </div>
            </div>
        </div>

        <div class="form-full">

            <strong>Foto saat ini</strong>

            <img
                class="unit-photo-preview"
                loading="lazy"
                src="{{ $editingUnit->image_path ? asset('storage/'.$editingUnit->image_path) : asset('images/provesta-unit-placeholder.svg') }}"
                alt="Foto {{ $editingUnit->code }}">

            <label>
                Ganti foto unit (opsional, JPG, PNG, WebP maksimal 4 MB)

                <input
                    type="file"
                    name="image"
                    accept="image/jpeg,image/png,image/webp">
            </label>

            <p class="unit-edit-help">
                Kosongkan jika tidak ingin mengubah foto.
            </p>

        </div>

        <div class="form-full"
            style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">

            <button class="primary" type="submit">
                Simpan Perubahan
            </button>

            <a
                href="{{ route('provesta.accounting.units') }}"
                class="unit-edit-action">
                Batal Edit
            </a>

        </div>

    </form>

</section>

@else

{{-- FORM TAMBAH UNIT BARU --}}

<section class="panel unit-form-panel" id="form-unit">

    <div class="unit-form-header">

        <span class="unit-form-icon" aria-hidden="true">

            <svg
                width="28"
                height="28"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M3 10l9-7 9 7v10H3z"/>
                <path d="M12 10v7M8.5 13.5h7"/>

            </svg>

        </span>

        <div>
            <h2>Tambah Unit Baru</h2>

            <p>
                Daftarkan unit properti baru dengan
                mengisi informasi di bawah ini.
            </p>
        </div>

    </div>

    <form
        method="POST"
        action="{{ route('provesta.accounting.units.store') }}"
        class="accounting-form"
        enctype="multipart/form-data">

        @csrf

        <div class="form-full unit-form-section">
            Informasi Unit
        </div>

        <label>
            Kode unit (otomatis)

            <input
                value="{{ $previewCode }}"
                readonly
                class="unit-readonly"
                aria-label="Kode unit yang akan disimpan">
        </label>

        <input
            type="hidden"
            name="code_token"
            value="{{ $previewCodeToken }}">

        <label>
            Tipe unit

            <select name="type" required>
                <option value="" disabled
                    @selected(!old('type'))>
                    Pilih tipe unit
                </option>

                @foreach($unitTypes as $typeOption)
                    <option
                        value="{{ $typeOption }}"
                        @selected(old('type') === $typeOption)>
                        {{ $typeOption }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            Lokasi

            <input
                name="location"
                required
                minlength="5"
                maxlength="255"
                value="{{ old('location') }}"
                placeholder="Bekasi">
        </label>

        <label>
            Harga jual (Rp)

            <input
                name="sale_price"
                required
                type="number"
                min="500000000"
                step="0.01"
                value="{{ old('sale_price') }}">
        </label>

        {{-- STATUS UNIT --}}

        <div class="form-full unit-form-section">
            Status Unit
        </div>

        <label>
            Status penjualan (otomatis)

            <input
                value="Tersedia"
                readonly
                class="unit-readonly">

            <span class="unit-status-help">
                Status penjualan akan mengikuti transaksi pembeli secara otomatis.
            </span>
        </label>

        <label>
            Status pembangunan

            <select name="construction_status" required>

                <option value="" disabled
                    @selected(!old('construction_status'))>
                    Pilih status pembangunan
                </option>

                @foreach($constructionStatuses as $value => $label)
                        @continue($value === 'completed')

                    <option
                        value="{{ $value }}"
                        @selected(old('construction_status') === $value)>

                        {{ $label }}

                    </option>

                @endforeach

            </select>

            <span class="unit-status-help">
                Status pembangunan dapat diperbarui meskipun unit sudah dipesan atau terjual.
            </span>
        </label>

        {{-- INFORMASI TAMBAHAN --}}

        <div class="form-full unit-form-section">
            Informasi Tambahan
        </div>

        <div class="form-full">
            <label style="margin-bottom:4px">Deskripsi (Spesifikasi Unit)</label>
            <input type="hidden" name="description" class="spec-description-input" value="{{ old('description') }}">

            <div class="spec-box" data-spec-builder>
                <div>
                    <div class="spec-group-title">1. Pilih Jumlah Lantai</div>
                    <div class="spec-options">
                        <label class="spec-option">
                            <input type="radio" name="spec_floor" value="2 lantai"> 2 lantai
                        </label>
                        <label class="spec-option">
                            <input type="radio" name="spec_floor" value="3 lantai"> 3 lantai
                        </label>
                    </div>
                </div>

                <div>
                    <div class="spec-group-title">2. Pilih Jumlah Kamar</div>
                    <div class="spec-options">
                        <label class="spec-option">
                            <input type="radio" name="spec_room" value="4 kamar"> 4 kamar
                        </label>
                        <label class="spec-option">
                            <input type="radio" name="spec_room" value="6 kamar"> 6 kamar
                        </label>
                        <label class="spec-option">
                            <input type="radio" name="spec_room" value="10 kamar"> 10 kamar
                        </label>
                    </div>
                </div>

                <div>
                    <div class="spec-group-title">3. Luas Bangunan (Otomatis)</div>
                    <input type="text" class="unit-readonly spec-area-display" readonly placeholder="Pilih lantai dan kamar terlebih dahulu">
                </div>

                <div>
                    <div class="spec-group-title">Hasil Deskripsi yang Disimpan:</div>
                    <div class="spec-preview">-</div>
                </div>
            </div>
        </div>

        <label class="form-full">
            Foto unit (JPG, PNG, WebP, maksimal 4 MB)

            <input
                type="file"
                name="image"
                accept="image/jpeg,image/png,image/webp">
        </label>

        <div class="form-full unit-form-footer">

            <button class="primary" type="submit">
                + Simpan Unit Baru
            </button>

        </div>

    </form>

</section>

@endif

{{-- TABEL DAFTAR UNIT PROPERTI --}}

<section
    class="panel unit-form-panel"
    id="daftar-unit-properti">

    <div class="unit-form-header"
        style="background:#162032 !important;color:#fff !important;">

        <span class="unit-form-icon" aria-hidden="true">

            <svg
                width="28"
                height="28"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <rect x="3" y="4" width="18" height="16" rx="2"/>
                <path d="M3 9h18M3 14h18M9 9v11"/>

            </svg>

        </span>

        <div>

            <h2 style="color:#fff !important;">
                Daftar Unit Properti
            </h2>

            <p>
                Kelola data unit, status penjualan,
                dan status pembangunan properti.
            </p>

        </div>

    </div>

    <form
        class="filters"
        method="GET"
        action="{{ route('provesta.accounting.units') }}">

        <input
            name="q"
            value="{{ $search }}"
            placeholder="Cari unit, tipe, lokasi"
            aria-label="Cari unit">

        <button type="submit">
            Cari
        </button>

    </form>

    <div class="tablewrap">

        <table class="unit-table">

            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Kode</th>
                    <th>Tipe</th>
                    <th>Lokasi</th>
                    <th>Harga jual</th>
                    <th>Status Penjualan</th>
                    <th>Status Pembangunan</th>
                    <th>Edit Data</th>
                    <th>Update Pembangunan</th>
                </tr>
            </thead>

            <tbody>

                @forelse($items as $item)

                    <tr>

                        {{-- FOTO UNIT --}}

                        <td>

                            <img
                                class="unit-thumb"
                                loading="lazy"
                                src="{{ $item->image_path ? asset('storage/'.$item->image_path) : asset('images/provesta-unit-placeholder.svg') }}"
                                alt="Foto {{ $item->code }}">

                        </td>

                        {{-- INFORMASI UNIT --}}

                        <td>
                            <strong>{{ $item->code }}</strong>
                        </td>

                        <td>{{ $item->type ?: '-' }}</td>

                        <td>{{ $item->location }}</td>

                        <td>
                            {{ \App\Support\DisplayMoney::idr($item->sale_price) }}
                        </td>

                        {{-- STATUS PENJUALAN --}}

                        <td>

                            <span class="badge {{ $item->status }}">

                                {{ [
                                    'available' => 'Tersedia',
                                    'reserved' => 'Dipesan',
                                    'sold' => 'Terjual'
                                ][$item->status] ?? ucfirst($item->status) }}

                            </span>

                        </td>

                        {{-- STATUS PEMBANGUNAN --}}

                        <td>

                            <span class="construction-badge {{ $constructionBadgeClasses[$item->construction_status] ?? 'construction-unset' }}">

                                {{ $constructionStatuses[$item->construction_status] ?? 'Belum Diatur' }}

                            </span>

                        </td>

                        {{-- EDIT DATA UNIT --}}

                        <td>

                            @if($item->status === 'available')

                                <a
                                    class="unit-edit-action"
                                    href="{{ route('provesta.accounting.units', ['edit' => $item->id]) }}#form-unit"
                                    aria-label="Edit unit {{ $item->code }}"
                                    title="Edit data dan foto {{ $item->code }}">

                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        width="17"
                                        height="17"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true">

                                        <path d="M12 20h9"/>

                                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z"/>

                                    </svg>

                                    Edit

                                </a>

                            @else

                                <span
                                    class="unit-edit-help"
                                    title="Unit telah dipesan atau terjual dan tidak dapat diedit">

                                    Terkunci

                                </span>

                            @endif

                        </td>

                        {{-- UPDATE STATUS PEMBANGUNAN --}}

                        <td>

                            @if($item->is_cost_finalized || $item->status === 'sold')
    <span class="unit-edit-help">
        Biaya dan status pembangunan terkunci
    </span>
@elseif(auth()->user()->hasRole('Departemen Accounting') && auth()->user()->can('units.manage'))

                                <form
                                    method="POST"
                                    action="{{ route('provesta.accounting.units.construction-status', $item) }}"
                                    class="construction-form"
    onchange="const done=this.elements.construction_status.value==='completed';const fields=this.querySelector('.completion-fields');fields.hidden=!done;fields.querySelectorAll('input').forEach(el=>{el.disabled=!done;el.required=done;});">

                                    @csrf
                                    @method('PATCH')

                                    <select
                                        name="construction_status"
                                        required
                                        aria-label="Status pembangunan {{ $item->code }}">

                                        <option
                                            value=""
                                            disabled
                                            @selected(!isset($constructionStatuses[$item->construction_status]))>

                                            Pilih status

                                        </option>

                                        @foreach($constructionStatuses as $value => $label)


                                            <option
                                                value="{{ $value }}"
                                                @selected($item->construction_status === $value)>

                                                {{ $label }}

                                            </option>

                                        @endforeach

                                    </select>

                                    <div class="completion-fields" hidden>

    <label>
        Tanggal pembangunan selesai
        <input type="date"
            name="completion_date"
            max="{{ now()->toDateString() }}"
            disabled>
    </label>

    <label>
        Referensi penyelesaian
        <input type="text"
            name="completion_reference"
            maxlength="255"
            disabled>
    </label>

    <label style="font-size:12px">
        <input type="checkbox"
            name="cost_confirmed"
            value="1"
            disabled>

        Pembangunan selesai dan seluruh biaya
        perolehan sudah dicatat.
    </label>

    <small style="color:#657084">
        Biaya perolehan dan jurnal dihitung otomatis
        dari realisasi aktual.
    </small>

</div>
<button
                                        type="submit"
                                        class="construction-update-button">

                                        <svg
                                            width="15"
                                            height="15"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            aria-hidden="true">

                                            <path d="M20 6L9 17l-5-5"/>

                                        </svg>

                                        Update Status

                                    </button>

                                </form>

                            @else

                                <span class="unit-edit-help">
                                    Tidak ada akses
                                </span>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="9" class="empty">
                            Belum ada unit.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="pagination">
        {{ $items->links() }}
    </div>

</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const specRules = {
        '2 lantai': {
            '4 kamar': 'Luas Bangunan 115 m²',
            '6 kamar': 'Luas Bangunan 155 m²',
        },
        '3 lantai': {
            '6 kamar': 'Luas Bangunan 190 m²',
            '10 kamar': 'Luas Bangunan 250 m²',
        }
    };

    document.querySelectorAll('[data-spec-builder]').forEach((builder) => {
        const hiddenInput = builder.parentElement.querySelector('.spec-description-input');
        const floorRadios = builder.querySelectorAll('input[name="spec_floor"]');
        const roomRadios = builder.querySelectorAll('input[name="spec_room"]');
        const areaDisplay = builder.querySelector('.spec-area-display');
        const preview = builder.querySelector('.spec-preview');

        const updateSpec = () => {
            const selectedFloor = builder.querySelector('input[name="spec_floor"]:checked')?.value || '';
            const allowedRooms = selectedFloor ? Object.keys(specRules[selectedFloor] || {}) : [];

            roomRadios.forEach((radio) => {
                const isAllowed = selectedFloor && allowedRooms.includes(radio.value);
                radio.disabled = !isAllowed;
                radio.closest('.spec-option').classList.toggle('is-disabled', !isAllowed);
                if (!isAllowed && radio.checked) {
                    radio.checked = false;
                }
            });

            const selectedRoom = builder.querySelector('input[name="spec_room"]:checked')?.value || '';
            const autoArea = (selectedFloor && selectedRoom && specRules[selectedFloor]?.[selectedRoom]) || '';

            areaDisplay.value = autoArea;

            if (selectedFloor && selectedRoom && autoArea) {
                const resultText = `${selectedFloor}, ${selectedRoom}, ${autoArea}`;
                hiddenInput.value = resultText;
                preview.textContent = resultText;
            } else {
                preview.textContent = hiddenInput.value || '-';
            }
        };

        // Pre-fill saat mode Edit Unit jika data lama sesuai format
        const initialVal = hiddenInput.value || '';
        if (initialVal.includes('2 lantai')) {
            const el = builder.querySelector('input[name="spec_floor"][value="2 lantai"]');
            if (el) el.checked = true;
        } else if (initialVal.includes('3 lantai')) {
            const el = builder.querySelector('input[name="spec_floor"][value="3 lantai"]');
            if (el) el.checked = true;
        }
        updateSpec();

        ['4 kamar', '6 kamar', '10 kamar'].forEach((roomVal) => {
            if (initialVal.includes(roomVal)) {
                const el = builder.querySelector(`input[name="spec_room"][value="${roomVal}"]`);
                if (el && !el.disabled) el.checked = true;
            }
        });
        updateSpec();

        floorRadios.forEach((r) => r.addEventListener('change', updateSpec));
        roomRadios.forEach((r) => r.addEventListener('change', updateSpec));
    });
});
</script>

@endsection