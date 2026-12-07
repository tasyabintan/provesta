@extends('provesta.layout')

@section('title', 'Detail Jurnal')

@section('content')
<a href="{{ route('provesta.ui.finance', 'journals') }}" style="display:inline-block;color:#2855a2;margin-bottom:18px">← Kembali ke Jurnal Umum</a>
<h1 class="heading">Detail Jurnal — {{ $journal->journal_number }}</h1>
<p class="lead">Rincian pencatatan dan pemeriksaan keseimbangan debit-kredit.</p>

<div class="cards" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <div class="card"><div class="subtle">Tanggal Jurnal</div><div class="stat" style="font-size:19px">{{ $journal->journal_date?->format('d/m/Y') ?? '-' }}</div></div>
    <div class="card"><div class="subtle">Status</div><div class="stat" style="font-size:19px"><span class="badge {{ $journal->status }}">{{ ucfirst($journal->status) }}</span></div></div>
    <div class="card"><div class="subtle">Keseimbangan Jurnal</div><div class="stat" style="font-size:19px;color:{{ $isBalanced ? '#147344' : '#a52222' }}">{{ $isBalanced ? 'Seimbang' : 'Perlu diperiksa' }}</div></div>
</div>

<section class="panel">
    <h2>Informasi Jurnal</h2>
    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px">
        <div><div class="subtle">Nomor jurnal</div><strong>{{ $journal->journal_number }}</strong></div>
        <div><div class="subtle">Dibuat oleh</div><strong>{{ $journal->creator?->name ?? '-' }}</strong></div>
        <div><div class="subtle">Jenis transaksi sumber</div><strong>{{ $journal->source_type ? class_basename($journal->source_type) : '-' }}</strong></div>
        <div><div class="subtle">ID transaksi sumber</div><strong>{{ $journal->source_id ?? '-' }}</strong></div>
        <div><div class="subtle">Waktu posting</div><strong>{{ $journal->posted_at?->format('d/m/Y H:i') ?? '-' }}</strong></div>
        <div><div class="subtle">Uraian</div><strong>{{ $journal->description ?? '-' }}</strong></div>
    </div>
</section>

<section class="panel">
    <h2>Detail Debit dan Kredit</h2>
    <div class="tablewrap">
        <table>
            <thead><tr><th>Kode Akun</th><th>Nama Akun</th><th>Keterangan</th><th style="text-align:right">Debit</th><th style="text-align:right">Kredit</th></tr></thead>
            <tbody>
                @forelse($journal->details as $detail)
                    <tr>
                        <td>{{ $detail->account?->code ?? '-' }}</td>
                        <td>{{ $detail->account?->name ?? 'Akun tidak ditemukan' }}</td>
                        <td>{{ $detail->description ?? '-' }}</td>
                        <td style="text-align:right;white-space:nowrap">{{ \App\Support\DisplayMoney::idr($detail->debit) }}</td>
                        <td style="text-align:right;white-space:nowrap">{{ \App\Support\DisplayMoney::idr($detail->credit) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada detail jurnal.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="font-weight:700;background:#f9fafc">
                    <td colspan="3">Total</td>
                    <td style="text-align:right;white-space:nowrap">{{ \App\Support\DisplayMoney::idr($totalDebit) }}</td>
                    <td style="text-align:right;white-space:nowrap">{{ \App\Support\DisplayMoney::idr($totalCredit) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="notice" style="margin-top:20px">
        {{ $isBalanced ? 'Total debit dan kredit sama. Ini memeriksa keseimbangan jurnal, bukan ketepatan klasifikasi akun.' : 'Periksa detail: total debit dan kredit belum seimbang, atau jumlah baris jurnal kurang dari dua.' }}
    </div>
    <p class="subtle">Halaman ini hanya untuk melihat data. Tidak menyediakan pengeditan ataupun pembatalan jurnal yang sudah diposting.</p>
</section>
@endsection
