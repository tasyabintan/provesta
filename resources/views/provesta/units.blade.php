@extends('provesta.layout')
@section('title', 'Katalog Unit')
@section('content')
<style>
.catalog-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(255px,1fr));gap:18px;margin-top:20px}
.catalog-card{border:1px solid #e4e7ee;border-radius:16px;overflow:hidden;background:white;box-shadow:0 4px 14px rgba(22,32,50,.045)}
.catalog-image{display:block;width:100%;height:192px;object-fit:cover;background:#f5f1de}
.catalog-body{padding:18px;display:grid;gap:10px}
.catalog-title{font-weight:800;font-size:18px;color:#162032}
.catalog-meta{color:#66758c;font-size:13px}
.catalog-price{font-weight:800;font-size:20px;color:#162032}
.catalog-desc{font-size:13px;color:#45516a;line-height:1.6}
.catalog-status{display:inline-flex;width:max-content;background:#e6f6ed;color:#14643b;border-radius:20px;padding:5px 10px;font-size:12px;font-weight:700}
</style>
<h1 class="heading">Katalog Unit Properti</h1>
<p class="lead">Jelajahi foto, harga, lokasi, dan informasi unit properti PROVESTA.</p>
<section class="panel">
    <form class="filters" method="GET" action="{{ route('provesta.ui.units') }}">
        <input name="q" value="{{ $search }}" placeholder="Cari kode unit, tipe, atau lokasi" aria-label="Cari unit">
        @unless(auth()->user()->hasRole('Pembeli'))
        <select name="status" aria-label="Filter status">
            @foreach(['all'=>'Semua status','available'=>'Tersedia','reserved'=>'Dipesan','sold'=>'Terjual'] as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @endunless
        <button type="submit">Cari Unit</button>
    </form>
    <div class="catalog-grid">
        @forelse($units as $unit)
        <article class="catalog-card">
            <img class="catalog-image" loading="lazy" src="{{ $unit->image_path ? asset('storage/'.$unit->image_path) : asset('images/provesta-unit-placeholder.svg') }}" alt="Foto unit {{ $unit->code }}">
            <div class="catalog-body">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
                    <span class="catalog-title">{{ $unit->code }}</span>
                    <span class="catalog-status">{{ ['available'=>'Tersedia','reserved'=>'Dipesan','sold'=>'Terjual'][$unit->status] ?? ucfirst($unit->status) }}</span>
                </div>
                <div class="catalog-meta">{{ $unit->type ?: 'Tipe belum diisi' }} · {{ $unit->location }}</div>
                <div class="catalog-price">{{ \App\Support\DisplayMoney::idr($unit->sale_price) }}</div>
                @if($unit->description)<div class="catalog-desc">{{ \Illuminate\Support\Str::limit($unit->description, 140) }}</div>@endif
                @if(auth()->user()->hasRole('Pembeli'))
                    <a href="{{ route('provesta.buyer.book-unit', $unit) }}" class="primary" style="display:inline-block;text-align:center;text-decoration:none;padding:11px 16px;border-radius:9px">Pesan Unit</a>
                @else
                    <div class="catalog-meta">Pengajuan pemesanan dilakukan oleh Pembeli.</div>
                @endif
            </div>
        </article>
        @empty
        <div class="empty" style="grid-column:1/-1;display:grid;justify-items:center;gap:10px;padding:42px 18px" role="status">
    <div aria-hidden="true" style="font-size:38px">⌂</div>
    @if(trim((string) $search) !== '')
        <strong style="color:#162032">Unit tidak ditemukan</strong>
        <span>Tidak ada unit yang cocok dengan kata kunci pencarian Anda.</span>
        <a href="{{ route('provesta.ui.units') }}" class="primary" style="display:inline-block">Lihat seluruh katalog</a>
    @elseif(auth()->user()->hasRole('Pembeli'))
        <strong style="color:#162032">Belum ada unit tersedia</strong>
        <span>Saat ini seluruh unit sedang dipesan atau sudah terjual. Silakan periksa kembali katalog secara berkala.</span>
    @else
        <strong style="color:#162032">Belum ada data unit untuk filter ini</strong>
        <span>Gunakan status lain atau periksa data unit di menu Kelola Katalog Unit.</span>
    @endif
</div>
        @endforelse
    </div>
    <div class="pagination">{{ $units->links() }}</div>
</section>
@endsection
