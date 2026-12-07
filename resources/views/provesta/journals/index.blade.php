@extends('provesta.layout')
@section('title', 'Jurnal Umum')
@section('content')
<h1 class="heading">Jurnal Umum</h1>
<p class="lead">Filter periode serta lihat debit dan kredit langsung per baris jurnal.</p>
<section class="panel">
    <form class="filters" action="{{ route('provesta.journals.index') }}" method="GET">
        <label>Dari tanggal <input type="date" name="dari" value="{{ request('dari') }}"></label>
        <label>Sampai tanggal <input type="date" name="sampai" value="{{ request('sampai') }}"></label>
        <button class="primary" type="submit">Tampilkan</button>
        <a class="primary" href="{{ route('provesta.journals.csv', request()->only(['dari', 'sampai'])) }}">Unduh CSV</a>
    </form>
    <div class="notice">CSV berisi baris debit dan kredit sesuai periode yang dipilih, dalam nilai numerik tanpa pemisah ribuan. Tidak termasuk jurnal yang belum tersimpan.</div>
    <div class="tablewrap"><table><thead><tr><th>Tanggal</th><th>No. Jurnal</th><th>Akun</th><th>Keterangan</th><th>Debit</th><th>Kredit</th><th>Status</th></tr></thead><tbody>
    @forelse($journals as $journal)
        @forelse($journal->details as $detail)
            <tr><td>{{ $journal->journal_date?->format('d/m/Y') }}</td><td><a style="color:#2855a2;text-decoration:underline" href="{{ route('provesta.ui.journals.show', $journal) }}">{{ $journal->journal_number }}</a></td><td>{{ $detail->account?->code }} — {{ $detail->account?->name }}</td><td>{{ $detail->description ?: $journal->description }}</td><td>{{ \App\Support\DisplayMoney::idr($detail->debit) }}</td><td>{{ \App\Support\DisplayMoney::idr($detail->credit) }}</td><td>{{ $journal->status }}</td></tr>
        @empty<tr><td colspan="7">Jurnal tanpa baris detail: {{ $journal->journal_number }}</td></tr>@endforelse
    @empty<tr><td colspan="7" class="empty">Tidak ada jurnal pada periode ini.</td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $journals->links() }}</div>
</section>
@endsection
