@extends('provesta.layout')

@section('title', 'Laporan Laba Rugi')

@section('content')
@php
    $rupiah = static fn ($nilai) => number_format((float) $nilai, 0, ',', '.');
    $rowsCount = array_sum(array_map('count', $kelompok));
@endphp

<style>
    .pl-actionbar{display:flex;justify-content:space-between;align-items:end;flex-wrap:wrap;gap:14px;margin-bottom:20px}
    .pl-actionbar form{display:flex;align-items:end;gap:10px;flex-wrap:wrap}
    .pl-actionbar label{display:flex;flex-direction:column;gap:6px;font-size:13px;color:#162032}
    .pl-actionbar input[type=month]{padding:9px 12px;border:1px solid #ccd1da;border-radius:8px;background:#fff;color:#162032}
    .pl-action{padding:10px 16px;background:#162032!important;color:#fff!important;border:0;border-radius:8px;text-decoration:none;cursor:pointer;font-size:13px;font-weight:600}
    .pl-paper{box-sizing:border-box;width:100%;max-width:210mm;min-height:297mm;padding:19mm 16mm;margin:0 auto 24px;background:#fff!important;color:#171717!important;border:1px solid #e3e3e3;box-shadow:0 7px 26px #1620321c;font:11pt/1.35 'Times New Roman',Times,serif}
    .pl-paper *{box-sizing:border-box}
    .pl-head{text-align:center;margin-bottom:19px}
    .pl-head h2{font-size:16pt;margin:0;font-weight:700;color:#111}
    .pl-head h3{font-size:13pt;margin:3px 0;font-weight:700;color:#111}
    .pl-head p{font-size:10pt;margin:2px 0;color:#111}
    .pl-report{width:100%;border-collapse:collapse;table-layout:fixed;font:10.5pt/1.35 'Times New Roman',Times,serif;color:#111}
    .pl-report td{border:0!important;background:transparent!important;box-shadow:none!important;padding:3px 2px!important;vertical-align:top;color:#111!important}
    .pl-report .pl-description{width:58%;text-align:left;overflow-wrap:anywhere}
    .pl-report .pl-detail{width:20%;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
    .pl-report .pl-summary{width:22%;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
    .pl-report .pl-level1{padding-left:7mm!important}
    .pl-report .pl-level2{padding-left:14mm!important}
    .pl-report .pl-section td{font-weight:700;text-decoration:underline;padding-top:12px!important}
    .pl-report .pl-subheading td{font-weight:700;padding-top:8px!important}
    .pl-report .pl-total td{font-weight:700;padding-top:6px!important}
    .pl-report .pl-total .pl-summary{border-top:1px solid #555!important}
    .pl-report .pl-profit td{font-weight:700;padding-top:9px!important}
    .pl-report .pl-final td{font-weight:700;border-top:1px solid #111!important;border-bottom:3px double #111!important;padding-top:9px!important;padding-bottom:8px!important}
    .pl-empty{margin:20px 0 0;text-align:center;font:12px Arial,sans-serif;color:#666}
    .pl-print-only{display:none}
    @media(max-width:640px){.pl-paper{min-height:0;padding:12mm 7mm}.pl-report{font-size:9pt}.pl-report .pl-level1{padding-left:4mm!important}.pl-report .pl-level2{padding-left:8mm!important}}
    @page{size:A4 portrait;margin:13mm}
    @media print{
        html,body{background:#fff!important;margin:0!important;padding:0!important}
        body *{visibility:hidden!important}
        .pl-paper,.pl-paper *{visibility:visible!important}
        .pl-paper{position:absolute!important;left:0!important;top:0!important;width:100%!important;max-width:none!important;min-height:0!important;margin:0!important;padding:0!important;border:0!important;box-shadow:none!important;background:#fff!important;overflow:visible!important}
        .pl-paper .pl-report tr{break-inside:avoid;page-break-inside:avoid}
        .pl-print-only{display:block}
    }
</style>

<h1 class="heading">Laporan Laba Rugi</h1>
@if(auth()->user()->hasRole('Owner'))
<p class="subtle" style="margin-top:-10px;margin-bottom:14px">Mode baca saja — Owner dapat melihat dan mencetak laporan, tanpa mengubah data jurnal.</p>
@endif

<div class="pl-actionbar">
    <form method="GET" action="{{ route('provesta.reports.profit-loss') }}">
        <label for="pl-bulan">Bulan dan Tahun
            <input id="pl-bulan" type="month" name="bulan" value="{{ $bulan }}" required>
        </label>
        <button class="pl-action" type="submit">Tampilkan</button>
    </form>
    <button class="pl-action" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<div class="pl-paper" id="laporan-laba-rugi">
    <header class="pl-head">
        <h2>PROVESTA</h2>
        <h3>LAPORAN LABA RUGI</h3>
        <p>Untuk Periode {{ $tanggal->locale('id')->translatedFormat('F Y') }}</p>
        <p>(Dalam Rupiah)</p>
    </header>

    <table class="pl-report" aria-label="Laporan laba rugi multiple step">
        <colgroup><col style="width:58%"><col style="width:20%"><col style="width:22%"></colgroup>
        <tbody>
        <tr class="pl-section"><td colspan="3">Pendapatan Penjualan</td></tr>
        @forelse($kelompok['pendapatan'] as $akun)
            <tr><td class="pl-description pl-level1">{{ $akun['nama'] }}</td><td class="pl-detail">{{ $rupiah($akun['nilai']) }}</td><td class="pl-summary"></td></tr>
        @empty
            <tr><td class="pl-description pl-level1">Tidak ada pendapatan yang diakui</td><td class="pl-detail">0</td><td></td></tr>
        @endforelse
        <tr class="pl-total"><td class="pl-description">Pendapatan Penjualan Bersih</td><td></td><td class="pl-summary">{{ $rupiah($pendapatanBersih) }}</td></tr>

        <tr class="pl-section"><td colspan="3">Harga Pokok Penjualan</td></tr>
        @forelse($kelompok['hpp'] as $akun)
            <tr><td class="pl-description pl-level1">{{ $akun['nama'] }}</td><td class="pl-detail">{{ $rupiah($akun['nilai']) }}</td><td></td></tr>
        @empty
            <tr><td class="pl-description pl-level1">HPP Unit Terjual</td><td class="pl-detail">0</td><td></td></tr>
        @endforelse
        <tr class="pl-total"><td class="pl-description">Total Harga Pokok Penjualan</td><td></td><td class="pl-summary">{{ $rupiah($total['hpp']) }}</td></tr>
        <tr class="pl-profit"><td class="pl-description">Laba Kotor</td><td></td><td class="pl-summary">{{ $rupiah($labaKotor) }}</td></tr>

        <tr class="pl-section"><td colspan="3">Beban Operasional</td></tr>
        <tr class="pl-subheading"><td class="pl-description pl-level1" colspan="3">Beban Penjualan</td></tr>
        @foreach($kelompok['beban_penjualan'] as $akun)
            <tr><td class="pl-description pl-level2">{{ $akun['nama'] }}</td><td class="pl-detail">{{ $rupiah($akun['nilai']) }}</td><td></td></tr>
        @endforeach
        <tr class="pl-subheading"><td class="pl-description pl-level1" colspan="3">Beban Administrasi dan Umum</td></tr>
        @foreach($kelompok['beban_administrasi'] as $akun)
            <tr><td class="pl-description pl-level2">{{ $akun['nama'] }}</td><td class="pl-detail">{{ $rupiah($akun['nilai']) }}</td><td></td></tr>
        @endforeach
        <tr class="pl-total"><td class="pl-description">Total Beban Operasional</td><td></td><td class="pl-summary">{{ $rupiah($totalOperasional) }}</td></tr>
        <tr class="pl-profit"><td class="pl-description">Laba Operasional</td><td></td><td class="pl-summary">{{ $rupiah($labaOperasional) }}</td></tr>

        <tr class="pl-section"><td colspan="3">Pendapatan dan Keuntungan Lain-Lain</td></tr>
        @foreach($kelompok['pendapatan_lain'] as $akun)
            <tr><td class="pl-description pl-level2">{{ $akun['nama'] }}</td><td class="pl-detail">{{ $rupiah($akun['nilai']) }}</td><td></td></tr>
        @endforeach
        <tr class="pl-total"><td class="pl-description">Total Pendapatan dan Keuntungan Lain-Lain</td><td></td><td class="pl-summary">{{ $rupiah($total['pendapatan_lain']) }}</td></tr>

        <tr class="pl-section"><td colspan="3">Beban dan Kerugian Lain-Lain</td></tr>
        @foreach($kelompok['beban_lain'] as $akun)
            <tr><td class="pl-description pl-level2">{{ $akun['nama'] }}</td><td class="pl-detail">{{ $rupiah($akun['nilai']) }}</td><td></td></tr>
        @endforeach
        <tr class="pl-total"><td class="pl-description">Total Beban dan Kerugian Lain-Lain</td><td></td><td class="pl-summary">{{ $rupiah($total['beban_lain']) }}</td></tr>

        <tr class="pl-profit"><td class="pl-description">Laba Sebelum Pajak Penghasilan</td><td></td><td class="pl-summary">{{ $rupiah($labaSebelumPajak) }}</td></tr>
        @foreach($kelompok['pajak'] as $akun)
            <tr><td class="pl-description pl-level1">{{ $akun['nama'] }}</td><td class="pl-detail">{{ $rupiah($akun['nilai']) }}</td><td></td></tr>
        @endforeach
        <tr class="pl-total"><td class="pl-description">Total Beban Pajak Penghasilan</td><td></td><td class="pl-summary">{{ $rupiah($total['pajak']) }}</td></tr>
        <tr class="pl-final"><td class="pl-description">LABA (RUGI) BERSIH</td><td></td><td class="pl-summary">Rp {{ $rupiah($labaBersih) }}</td></tr>
        </tbody>
    </table>

    @if ($rowsCount === 0)
        <p class="pl-empty">Belum ada jurnal pendapatan atau beban terposting pada periode ini.</p>
    @endif
</div>
@endsection
