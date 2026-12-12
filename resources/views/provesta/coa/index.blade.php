@extends('provesta.layout')
@section('title', 'Master Data COA')
@section('content')

@php
    $types = [
        'asset' => 'Aset',
        'liability' => 'Liabilitas',
        'equity' => 'Ekuitas',
        'revenue' => 'Pendapatan',
        'expense' => 'Beban'
    ];
@endphp

<style>
.coa-panel {
    overflow: hidden;
}

.coa-header {
    display: flex;
    align-items: center;
    gap: 15px;
    background: #162032;
    color: #fff;
    padding: 21px 24px;
    margin: -24px -24px 24px;
}

.coa-header h2 {
    font-size: 23px;
    line-height: 1.3;
    color: #fff;
    margin: 0 0 5px;
}

.coa-header p {
    font-size: 13px;
    color: #d6dce8;
    margin: 0;
}

.coa-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: #2c384d;
    color: #d5a6a5;
}

.coa-form {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 15px;
    align-items: end;
}

.coa-form label,
.coa-edit label {
    display: flex;
    flex-direction: column;
    gap: 5px;
    font-weight: 600;
    font-size: 13px;
}

.coa-form input,
.coa-form select,
.coa-edit input,
.coa-edit select {
    width: 100%;
    min-width: 0;
    border: 1px solid #dce0e7;
    border-radius: 9px;
    padding: 10px;
    background: #fff;
}

.coa-form-section {
    grid-column: 1 / -1;
    font-size: 12px;
    font-weight: 750;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: #5d6880;
    border-bottom: 1px solid #e6e9ef;
    padding: 8px 0;
}

.coa-footer {
    grid-column: 1 / -1;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    border-top: 1px solid #e6e9ef;
    padding-top: 16px;
    margin-top: 5px;
}

.coa-edit-button {
    display: inline-flex;
    gap: 7px;
    align-items: center;
    justify-content: center;
    padding: 9px 13px;
    border-radius: 9px;
    border: 1px solid #d5a6a5;
    background: #fff5f5;
    color: #162032;
    font-weight: 650;
    text-decoration: none;
    white-space: nowrap;
}

.coa-edit-button:hover {
    background: #f5e3e3;
}

.coa-edit-button:focus-visible {
    outline: 3px solid #d5a6a5;
    outline-offset: 2px;
}

.coa-help {
    color: #718094;
    font-size: 12px;
}

.coa-link {
    color: #2855a2;
    text-decoration: underline;
}

@media(max-width: 800px) {
    .coa-form {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 700px) {
    .coa-header {
        margin: -16px -16px 18px;
        padding: 16px;
        gap: 12px;
    }

    .coa-header h2 {
        font-size: 20px;
    }

    .coa-footer .primary {
        width: 100%;
    }
}
</style>

<h1 class="heading">
    Master Data COA (Chart of Accounts)
</h1>

@if(session('success'))
    <div class="flash-success">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="validation-errors">
        <strong>Data belum valid:</strong>
        <ul>
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- FORM TAMBAH AKUN COA --}}

<section class="panel coa-panel">

    <div class="coa-header">
        <span class="coa-icon" aria-hidden="true">
            <svg width="28" height="28"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">
                <rect x="4" y="3" width="16"
                    height="18" rx="2"/>
                <path d="M8 3v18"/>
                <path d="M14 9v6M11 12h6"/>
            </svg>
        </span>

        <div>
            <h2>Tambah Akun COA Baru</h2>
            <p>
                Daftarkan akun baru untuk mendukung
                pencatatan transaksi keuangan PROVESTA.
            </p>
        </div>
    </div>

    <form class="coa-form"
        method="POST"
        action="{{ route('provesta.coa.store') }}">

        @csrf

        <div class="coa-form-section">
            Informasi Akun
        </div>

        <label>
            Nama akun
            <input
                type="text"
                name="name"
                required
                maxlength="255"
                placeholder="Contoh: Beban Operasional"
                value="{{ old('name') }}">
        </label>

        <label>
            Jenis akun

            <select name="type" required>
                @foreach($types as $key => $label)
                    <option
                        value="{{ $key }}"
                        @selected(old('type') === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </label>

        <div class="coa-footer">
            <button class="primary" type="submit">
                + Simpan Akun Baru
            </button>
        </div>

    </form>

</section>

{{-- TABEL DAFTAR AKUN COA --}}

<section class="panel coa-panel">

    <div class="coa-header">
        <span class="coa-icon" aria-hidden="true">
            <svg width="28" height="28"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">
                <rect x="3" y="4" width="18"
                    height="16" rx="2"/>
                <path d="M3 9h18M3 14h18M9 9v11"/>
            </svg>
        </span>

        <div>
            <h2>Daftar Akun COA</h2>
            <p>
                Lihat dan kelola daftar akun yang
                digunakan dalam pencatatan akuntansi.
            </p>
        </div>
    </div>

    <form
        method="GET"
        action="{{ route('provesta.coa.index') }}"
        class="filters">

        <input
            name="q"
            placeholder="Cari kode atau nama akun"
            value="{{ request('q') }}"
            aria-label="Cari akun">

        <select name="type" aria-label="Jenis akun">

            <option value="">Semua jenis</option>

            @foreach($types as $key => $label)
                <option
                    value="{{ $key }}"
                    @selected(request('type') === $key)>
                    {{ $label }}
                </option>
            @endforeach

        </select>

        <select name="status" aria-label="Status akun">

            <option value="">Semua status</option>

            <option
                value="active"
                @selected(request('status') === 'active')>
                Aktif
            </option>

            <option
                value="inactive"
                @selected(request('status') === 'inactive')>
                Tidak aktif
            </option>

        </select>

        <button type="submit">Filter</button>

    </form>

    <div class="tablewrap">

        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Jenis</th>
                    <th>Status</th>
                    <th>Baris Jurnal</th>
                    <th>Tindakan</th>
                </tr>
            </thead>

            <tbody>

                @forelse($accounts as $account)

                    <tr>

                        <td>
                            <strong>{{ $account->code }}</strong>
                        </td>

                        <td>
                            {{ $account->name }}
                        </td>

                        <td>
                            {{ $types[$account->type] ?? ucfirst($account->type) }}
                        </td>

                        <td>
                            <span class="badge {{ $account->is_active ? 'available' : '' }}">
                                {{ $account->is_active ? 'Aktif' : 'Tidak Aktif' }}
                            </span>
                        </td>

                        <td>
                            {{ $account->journal_details_count }}

                            <a
                                class="coa-link"
                                href="{{ route('provesta.journals.index') }}"
                                title="Buka Jurnal Umum">
                                Lihat jurnal
                            </a>
                        </td>

                        <td>
                            <a
                                class="coa-edit-button"
                                href="{{ route('provesta.coa.edit', $account) }}"
                                aria-label="Edit akun {{ $account->code }}"
                                title="Edit akun {{ $account->code }}">

                                <svg
                                    aria-hidden="true"
                                    width="16"
                                    height="16"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round">

                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L9 17l-4 1 1-4Z"/>

                                </svg>

                                Edit

                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="empty">
                            Belum ada akun yang sesuai.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="pagination">
        {{ $accounts->links() }}
    </div>

</section>

@endsection
