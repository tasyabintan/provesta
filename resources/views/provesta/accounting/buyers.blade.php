@extends('provesta.layout')
@section('title', 'Data Pembeli')
@section('content')
<h1 class="heading">Data Pembeli</h1><p class="lead">Daftar biodata yang diisi Pembeli melalui akun masing-masing (hanya baca).</p>
<div class="notice">Data pribadi diisi oleh Pembeli melalui menu Profil Saya. Accounting hanya melihat data dan memeriksa screening.</div>
<section class="panel"><h2>Daftar Pembeli</h2><form class="filters" method="GET"><input name="q" value="{{ $search }}" placeholder="Cari pembeli" aria-label="Cari pembeli"><button type="submit">Cari</button></form>
<div class="tablewrap"><table><thead><tr><th>Nama</th><th>Telepon</th><th>Email</th><th>Status</th></tr></thead><tbody>
@forelse($items as $item)<tr><td><strong>{{ $item->name }}</strong></td><td>{{ $item->phone }}</td><td>{{ $item->email ?: '-' }}</td><td><span class="badge">{{ $item->status }}</span></td></tr>
@empty<tr><td colspan="4" class="empty">Belum ada pembeli.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $items->links() }}</div></section>
@endsection
