<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'Beranda') — PROVESTA</title>

    <style>

        :root{--navy:#162032;--brown:#5D5347;--pink:#D5A6A5;--slate:#7C90A0;--ivory:#F5F1DE;--line:#e6e9ef;--text:#293247}

        *{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,-apple-system,Segoe UI,sans-serif;background:#f6f7fa;color:var(--text)}a{text-decoration:none;color:inherit}button,input,select{font:inherit}

        .shell{display:flex;min-height:100vh}.sidebar{width:250px;background:var(--navy);color:#e8edf7;padding:28px 16px;flex-shrink:0}.brand{display:flex;align-items:center;gap:10px;padding:4px 10px 26px;font-weight:800;font-size:21px;letter-spacing:.5px}.mark{width:30px;height:30px;border-radius:10px;background:var(--pink);display:grid;place-items:center;color:var(--navy)}.navheading{font-size:11px;text-transform:uppercase;color:#8795aa;margin:20px 12px 8px;letter-spacing:1.3px}.navlink{display:block;padding:11px 13px;border-radius:10px;color:#d6dce8;margin:3px 0}.navlink:hover,.navlink.active{background:#2c384d;color:white}.main{flex:1;min-width:0}.topbar{background:white;border-bottom:1px solid var(--line);height:74px;display:flex;justify-content:space-between;align-items:center;padding:0 34px}.subtle{color:#727e90;font-size:13px}.account{display:flex;align-items:center;gap:14px}.avatar{width:36px;height:36px;border-radius:50%;background:var(--ivory);color:var(--navy);display:grid;place-items:center;font-weight:700}.logout{border:1px solid var(--line);background:white;padding:8px 12px;border-radius:9px;cursor:pointer}.content{padding:32px;max-width:1400px;margin:auto}.heading{font-size:27px;color:var(--navy);margin:0 0 5px}.lead{margin:0 0 28px;color:#758093}.cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:26px}.card,.panel{background:#fff;border:1px solid var(--line);border-radius:15px;box-shadow:0 5px 18px #16203209}.card{padding:21px}.card .stat{font-size:29px;font-weight:750;color:var(--navy);margin-top:12px}.panel{padding:24px;margin-bottom:20px}.panel h2{font-size:17px;margin:0 0 16px;color:var(--navy)}.tablewrap{overflow:auto}table{width:100%;border-collapse:collapse;text-align:left}th{background:#f9fafc;font-weight:650;color:#6e788b;font-size:12px;white-space:nowrap}th,td{padding:14px 13px;border-bottom:1px solid #edf0f4}td{font-size:14px}.badge{display:inline-block;background:#eef2f7;padding:5px 10px;border-radius:30px;font-size:12px;color:#41526a}.badge.available,.badge.approved,.badge.verified{background:#e5f5ed;color:#147344}.badge.reserved,.badge.pending,.badge.submitted{background:#fff3dc;color:#986316}.badge.sold,.badge.confirmed{background:#e4edff;color:#2855a2}.empty{padding:28px;text-align:center;color:#718094}.filters{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 17px}.filters input,.filters select{padding:11px 12px;border-radius:9px;border:1px solid #dce0e7;background:#fff}.filters button,.primary{padding:11px 16px;background:var(--navy);color:white;border:0;border-radius:9px;cursor:pointer}.pagination{margin-top:18px}.notice{padding:12px 16px;background:var(--ivory);border-radius:10px;color:#5d5347;font-size:13px;margin-bottom:22px}.mobile-brand{display:none}

        @media(max-width:1050px){.cards{grid-template-columns:repeat(2,minmax(0,1fr))}.sidebar{width:205px}.content{padding:24px}}

        @media(max-width:700px){.shell{display:block}.sidebar{width:100%;padding:14px}.brand{padding:2px 6px 8px}.navheading{display:none}.sidebar nav{display:flex;gap:5px;overflow:auto}.navlink{white-space:nowrap;font-size:13px;padding:8px 10px}.topbar{height:auto;padding:15px;gap:10px}.content{padding:17px}.cards{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.card{padding:16px}.card .stat{font-size:23px}.heading{font-size:23px}.account .subtle{display:none}}

        .accounting-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px;margin-top:12px}.accounting-form label{display:flex;flex-direction:column;gap:6px;font-size:13px;font-weight:600;color:var(--navy)}.accounting-form input,.accounting-form select,.accounting-form textarea,.inline-review input,.inline-review select{font:inherit;width:100%;padding:10px 12px;border:1px solid #dce0e7;border-radius:9px;background:white;color:var(--text)}.accounting-form .form-full{grid-column:1/-1}.inline-review{display:flex;gap:6px;min-width:320px}.inline-review button{white-space:nowrap}.flash-success,.validation-errors{margin-bottom:20px;padding:12px 16px;border-radius:10px;background:#e9f8ef;color:#176c44}.validation-errors{background:#fff0f0;color:#a52222}.validation-errors ul{margin:7px 0 0;padding-left:20px}@media(max-width:700px){.accounting-form{grid-template-columns:1fr}.inline-review{flex-direction:column;min-width:170px}}

        a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{outline:3px solid #d5a6a5;outline-offset:2px}

        .navlink{transition:background .16s ease,color .16s ease}.primary:hover,.filters button:hover{background:#2c384d}

        .toast-stack{position:fixed;z-index:9999;top:18px;right:18px;display:grid;gap:10px;width:min(380px,calc(100vw - 36px));pointer-events:none}

        .pv-toast{pointer-events:auto;background:#fff;border:1px solid #e6e9ef;border-left:5px solid #64748b;border-radius:12px;box-shadow:0 12px 36px #16203220;padding:14px 15px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px}

        .pv-toast.success{border-left-color:#15803d}.pv-toast.error{border-left-color:#dc2626}.pv-toast.warning{border-left-color:#d97706}.pv-toast.info{border-left-color:#2563eb}

        .pv-toast strong{font-size:14px;color:#162032}.pv-toast p{margin:4px 0 0;color:#475569;font-size:13px;overflow-wrap:anywhere}

        .pv-toast button{background:transparent;border:0;font-size:22px;line-height:1;cursor:pointer;color:#64748b;padding:1px 4px}

        @media(max-width:700px){.toast-stack{top:10px;right:10px;width:calc(100vw - 20px)}.topbar{flex-wrap:wrap}.account{margin-left:auto}.content{overflow-wrap:anywhere}th,td{padding:10px 9px}.sidebar nav{scrollbar-width:thin}}

        @media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;transition:none!important}}

        .account-profile{display:flex;align-items:center;gap:10px;border-radius:10px;padding:4px}.account-profile:hover,.account-profile:focus-visible{background:#f5f1de}

        /* Revisi 06: aksesibilitas dan konsistensi lintas modul */
        :root{color-scheme:light}html{scroll-behavior:smooth}body{line-height:1.55}
        .topbar{gap:18px}.account-profile{min-width:0}.account-profile strong{display:block;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .navlink{min-height:44px;display:flex;align-items:center}.navlink.active{box-shadow:inset 3px 0 0 var(--pink)}
        button,.primary,.logout{min-height:42px}button:disabled{cursor:not-allowed;opacity:.65}
        input,select,textarea{max-width:100%;color:var(--navy)}textarea{font:inherit}input[type=file]{padding:10px}
        .panel,.card{overflow-wrap:anywhere}td,th{vertical-align:middle}.tablewrap{-webkit-overflow-scrolling:touch}
        .badge{white-space:nowrap}.content a:not(.primary):focus-visible{outline-offset:3px}
        .account-profile{text-decoration:none;color:inherit}.account-profile:focus-visible{outline:3px solid var(--pink)}
        @media(max-width:950px){.topbar{padding:14px 20px}.account-profile strong{max-width:145px}.sidebar{width:210px}.content{padding:22px}}
        @media(max-width:700px){.sidebar{width:100%}.sidebar nav{display:flex;flex-wrap:nowrap;gap:4px;padding-bottom:4px}.navlink{min-height:40px}.navheading{display:none}.topbar{align-items:flex-start}.topbar>div:first-child{max-width:45%}.account{gap:7px}.account-profile strong{max-width:120px}.account-profile{padding:2px}.logout{padding:8px 10px}.content{padding:16px}.panel{padding:16px}.cards{grid-template-columns:repeat(auto-fit,minmax(150px,1fr))}}
        @media(max-width:420px){.topbar>div:first-child{max-width:35%}.account-profile strong{max-width:95px}.content{padding:12px}.heading{font-size:22px}}
    .tablewrap td{font-variant-numeric:tabular-nums}.tablewrap td:nth-last-child(2){white-space:nowrap}input[type="number"]{font-variant-numeric:tabular-nums} .financial-amount{font-variant-numeric:tabular-nums;white-space:nowrap;text-align:right}

        /* Logo kecil bulat di samping tulisan PROVESTA (menggantikan ikon P lama). */
        .brand{color:#fff;text-decoration:none;gap:10px;white-space:nowrap}
        .brand-name{font-size:19px;font-weight:800;letter-spacing:.5px}
        .brand .provesta-logo-circle{width:34px;height:34px;min-width:34px;min-height:34px;border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0}
        .brand .provesta-logo-icon{width:31px;height:31px;object-fit:contain;display:block}
        .brand:hover{color:#fff;opacity:.95}
        @media(max-width:700px){.brand-name{font-size:17px}.brand .provesta-logo-circle{width:32px;height:32px;min-width:32px;min-height:32px}.brand .provesta-logo-icon{width:29px;height:29px}}
    /* Revisi tampilan: hapus deskripsi pembuka dan kotak keterangan umum */
main.content > .lead { display:none !important; }

/* PROVESTA - Merapikan tampilan */

/* Hilangkan deskripsi kecil di bawah judul halaman */
main.content > .lead,
main.content > h1 + .lead,
main.content > h1 + p {
    display: none !important;
}

/* Hilangkan kotak keterangan pada halaman */
main.content > .notice,
main.content > .panel + .notice {
    display: none !important;
}

/* Perbaiki panah pagination Laravel yang membesar */
.pagination svg,
nav[role="navigation"] svg {
    width: 18px !important;
    height: 18px !important;
    max-width: 18px !important;
    max-height: 18px !important;
    display: inline-block;
    vertical-align: middle;
}

        .pv-required{color:#b42335;font-weight:700;margin-left:3px}

        /* Independent scrolling: sidebar dan konten utama terpisah (desktop) */
        @media (min-width: 701px) {
            html, body {
                height: 100%;
                overflow: hidden;
            }
            .shell {
                height: 100vh;
                overflow: hidden;
            }
            .sidebar {
                height: 100vh;
                overflow-y: auto;
                overscroll-behavior: contain;
                scrollbar-width: thin;
                scrollbar-color: #3c4b66 transparent;
            }
            .main {
                height: 100vh;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .topbar {
                flex-shrink: 0;
            }
            .content {
                flex: 1;
                width: 100%;
                max-width: none;
                overflow-y: auto;
                overscroll-behavior: contain;
            }
        }
    </style>

</head>

<body>

<div class="shell">

    <aside class="sidebar">

        <a class="brand" href="{{ route('provesta.ui.home') }}" aria-label="PROVESTA — Beranda">
            <span class="mark provesta-logo-circle">
                <img src="{{ asset('images/provesta-icon.png') }}" alt="" class="provesta-logo-icon">
            </span>
            <span class="brand-name">PROVESTA</span>
        </a>

        <div class="navheading">{{ auth()->user()->hasRole('Owner') ? 'Menu Owner' : 'Menu Utama' }}</div>

        <nav aria-label="Navigasi utama">

            @if(auth()->user()->hasRole('Pembeli'))
            <a class="navlink {{ request()->routeIs('provesta.buyer.profile') ? 'active' : '' }}" href="{{ route('provesta.buyer.profile') }}">♙ &nbsp; Profil</a>
            @endif

            @unless(auth()->user()->hasRole('Owner'))
            <a class="navlink {{ request()->routeIs('provesta.ui.home') ? 'active' : '' }}" href="{{ route('provesta.ui.home') }}">▦ &nbsp; {{ auth()->user()->hasRole('Departemen Accounting') && !auth()->user()->hasRole('Pembeli') ? 'Dashboard' : 'Beranda' }}</a>
            @endunless

            @if(auth()->user()->hasRole('Pembeli'))
            <a class="navlink {{ request()->routeIs('provesta.ui.units') ? 'active' : '' }}" href="{{ route('provesta.ui.units') }}">▤ &nbsp; Katalog Unit</a>
            @endif

            @if(auth()->user()->hasRole('Pembeli'))
                <a class="navlink {{ request()->routeIs('provesta.buyer.screenings') ? 'active' : '' }}" href="{{ route('provesta.buyer.screenings') }}">◈ &nbsp; Status Screening</a>
                <a class="navlink {{ request()->routeIs('provesta.buyer.payments') ? 'active' : '' }}" href="{{ route('provesta.buyer.payments') }}">◉ &nbsp; Pembayaran Unit</a>
                <a class="navlink {{ request()->routeIs('provesta.buyer.index', 'provesta.buyer.booking') ? 'active' : '' }}" href="{{ route('provesta.buyer.index') }}">▣ &nbsp; Riwayat Transaksi</a>
            @endif

            @if(auth()->user()->hasRole('Departemen Accounting'))

                <div class="navheading">Master Data</div>

                <a class="navlink {{ request()->routeIs('provesta.accounting.units*') ? 'active' : '' }}" href="{{ route('provesta.accounting.units') }}">▤ &nbsp; Data Unit</a>

                <a class="navlink {{ request()->routeIs('provesta.accounting.buyers*') ? 'active' : '' }}" href="{{ route('provesta.accounting.buyers') }}">♙ &nbsp; Data Pembeli</a>

                @if(!auth()->user()->hasRole('Owner') && !auth()->user()->hasRole('Pembeli'))
                <a class="navlink {{ request()->routeIs('provesta.materials.*') ? 'active' : '' }}" href="{{ route('provesta.materials.index') }}">▤ &nbsp; Data Material</a>
                <a class="navlink {{ request()->routeIs('provesta.rev7.suppliers*') ? 'active' : '' }}" href="{{ route('provesta.rev7.suppliers') }}">♙ &nbsp; Data Supplier</a>
                <a class="navlink {{ request()->routeIs('provesta.coa.*') ? 'active' : '' }}" href="{{ route('provesta.coa.index') }}">▤ &nbsp; Chart of Accounts (COA)</a>
                @endif

                <div class="navheading">Transaksi</div>

                @php
    $pendingScreeningCount = \App\Models\BuyerScreening::withStatus('pending')->count();
@endphp

<a class="navlink {{ request()->routeIs('provesta.accounting.screenings*') ? 'active' : '' }}"
   href="{{ route('provesta.accounting.screenings') }}">

    <span>◈ &nbsp; Screening</span>

    @if($pendingScreeningCount > 0)
        <span
            style="margin-left:auto;min-width:22px;height:22px;padding:0 6px;background:#dc2626;color:#fff;border-radius:50px;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;"
            title="{{ $pendingScreeningCount }} screening menunggu peninjauan"
            aria-label="{{ $pendingScreeningCount }} screening menunggu peninjauan">
            {{ $pendingScreeningCount }}
        </span>
    @endif

</a>

                @php
    $pendingBookingCount = \App\Models\Booking::withStatus('pending')->count();

    $pendingPaymentCount = auth()->user()->can('payments.manage')
        ? \App\Models\Payment::withStatus('pending')->count()
        : 0;

    $pendingTransactionCount = $pendingBookingCount + $pendingPaymentCount;
@endphp

<a class="navlink {{ request()->routeIs('provesta.accounting.bookings*', 'provesta.accounting.payments.*', 'provesta.rev7.transactions') ? 'active' : '' }}"
   href="{{ route('provesta.rev7.transactions') }}">

    <span>▣ &nbsp; Transaksi Penjualan</span>

    @if($pendingTransactionCount > 0)
        <span
            style="margin-left:auto;min-width:22px;height:22px;padding:0 6px;background:#dc2626;color:#fff;border-radius:50px;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;"
            title="{{ $pendingBookingCount }} pengajuan unit dan {{ $pendingPaymentCount }} pembayaran menunggu peninjauan"
            aria-label="{{ $pendingTransactionCount }} transaksi menunggu peninjauan">
            {{ $pendingTransactionCount }}
        </span>
    @endif

</a>

                @if(!auth()->user()->hasRole('Owner') && !auth()->user()->hasRole('Pembeli'))
                <a class="navlink {{ request()->routeIs('provesta.rev7.purchases*') ? 'active' : '' }}" href="{{ route('provesta.rev7.purchases') }}">▤ &nbsp; Pengeluaran</a>

                <div class="navheading">Anggaran & Biaya</div>

                <a class="navlink {{ request()->routeIs('provesta.rab.index', 'provesta.rab.show', 'provesta.rab.variance') ? 'active' : '' }}" href="{{ route('provesta.rab.index') }}">◫ &nbsp; RAB Unit</a>

                <a class="navlink {{ request()->routeIs('provesta.rab.realizations') ? 'active' : '' }}" href="{{ route('provesta.rab.realizations') }}">◈ &nbsp; Realisasi Biaya</a>

                <div class="navheading">Akuntansi</div>

                <a class="navlink {{ request()->route('section') === 'journals' ? 'active' : '' }}" href="{{ route('provesta.journals.index') }}">▥ &nbsp; Jurnal Umum</a>

                <div class="navheading">Laporan Manajemen</div>

                <a class="navlink {{ request()->routeIs('provesta.reports.profit-loss') ? 'active' : '' }}" href="{{ route('provesta.reports.profit-loss') }}">▥ &nbsp; Laporan Laba Rugi</a>

                <a class="navlink {{ request()->is('app/laporan/penjualan') ? 'active' : '' }}" href="{{ url('/app/laporan/penjualan') }}">▤ &nbsp; Laporan Penjualan</a>

                <a class="navlink {{ request()->is('app/laporan/cicilan') ? 'active' : '' }}" href="{{ url('/app/laporan/cicilan') }}">▦ &nbsp; Laporan Cicilan</a>

                <a class="navlink {{ request()->is('app/laporan/rab') ? 'active' : '' }}" href="{{ url('/app/laporan/rab') }}">▤ &nbsp; Laporan RAB</a>

                <a class="navlink {{ request()->is('app/laporan/realisasi') ? 'active' : '' }}" href="{{ url('/app/laporan/realisasi') }}">◈ &nbsp; Laporan Realisasi</a>

                <a class="navlink {{ request()->is('app/laporan/penyimpangan') ? 'active' : '' }}" href="{{ url('/app/laporan/penyimpangan') }}">⚑ &nbsp; Laporan Penyimpangan</a>

                @endif

            @endif

            @if(auth()->user()->hasRole('Owner'))
                {{-- Owner: Dashboard, Jurnal Umum, dan laporan manajemen --}}
                <a class="navlink {{ request()->routeIs('provesta.ui.home') ? 'active' : '' }}" href="{{ route('provesta.ui.home') }}">▦ &nbsp; Dashboard</a>
                <a class="navlink {{ request()->routeIs('provesta.journals.index') ? 'active' : '' }}" href="{{ route('provesta.journals.index') }}">▥ &nbsp; Jurnal Umum</a>
                <div class="navheading">Laporan Manajemen</div>
                <a class="navlink {{ request()->routeIs('provesta.reports.profit-loss') ? 'active' : '' }}" href="{{ route('provesta.reports.profit-loss') }}">▥ &nbsp; Laporan Laba Rugi</a>
                <a class="navlink {{ request()->routeIs('provesta.reports.sales') ? 'active' : '' }}" href="{{ route('provesta.reports.sales') }}">▤ &nbsp; Laporan Penjualan</a>
                <a class="navlink {{ request()->routeIs('provesta.reports.installments') ? 'active' : '' }}" href="{{ route('provesta.reports.installments') }}">▦ &nbsp; Laporan Cicilan</a>
                <a class="navlink {{ request()->routeIs('provesta.reports.budgets') ? 'active' : '' }}" href="{{ route('provesta.reports.budgets') }}">▤ &nbsp; Laporan RAB</a>
                <a class="navlink {{ request()->routeIs('provesta.reports.realizations') ? 'active' : '' }}" href="{{ route('provesta.reports.realizations') }}">◈ &nbsp; Laporan Realisasi</a>
                <a class="navlink {{ request()->routeIs('provesta.reports.exceptions') ? 'active' : '' }}" href="{{ route('provesta.reports.exceptions') }}">⚑ &nbsp; Laporan Penyimpangan</a>
            @endif

        </nav>

    </aside>

    <div class="main">

        <header class="topbar">

            <div><strong>@yield('title', 'Beranda')</strong><div class="subtle">Pengelolaan Properti, Investasi, dan Penjualan</div></div>

            <div class="account">@if(auth()->user()->hasRole('Pembeli'))<a href="{{ route('provesta.buyer.profile') }}" class="account-profile" title="Buka Profil Saya" aria-label="Buka profil"><div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div><div><strong>{{ auth()->user()->name }}</strong><div class="subtle">{{ auth()->user()->getRoleNames()->first() }}</div></div></a>@else<a href="{{ route('provesta.account.profile') }}" class="account-profile" title="Buka Profil Akun" aria-label="Buka profil akun"><div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div><div><strong>{{ auth()->user()->name }}</strong><div class="subtle">{{ auth()->user()->hasRole('Owner') ? 'Pemilik' : 'Departemen Akuntansi' }}</div></div></a>@endif<form method="POST" action="{{ route('logout') }}">@csrf<button class="logout">Keluar</button></form></div>

        </header>

        <main class="content">

            @if($errors->any())

                <div class="validation-errors" role="alert"><strong>Periksa kembali isian:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>

            @endif

            @if(auth()->check()
    && auth()->user()->hasRole('Owner')
    && request()->routeIs('provesta.rab.*'))

    <div style="margin-bottom:16px">
        <a class="primary"
            href="{{ route('provesta.property.index') }}">
            Persetujuan Alokasi Biaya Properti
        </a>
    </div>

@endif

@yield('content')

        </main>

    </div>

</div>

<div class="toast-stack" role="region" aria-label="Notifikasi sistem" aria-live="polite">

    @foreach(['success' => 'Berhasil', 'error' => 'Gagal', 'warning' => 'Perhatian', 'info' => 'Informasi'] as $toastType => $toastTitle)

        @if(session()->has($toastType) && is_scalar(session($toastType)))

            <div class="pv-toast {{ $toastType }}" role="{{ $toastType === 'error' ? 'alert' : 'status' }}">

                <div><strong>{{ $toastTitle }}</strong><p>{{ session($toastType) }}</p></div>

                <button type="button" aria-label="Tutup notifikasi" onclick="this.closest('.pv-toast').remove()">×</button>

            </div>

        @endif

    @endforeach

</div>

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const toasts = document.querySelectorAll('.pv-toast');

        toasts.forEach(function (toast) {

            window.setTimeout(function () { toast.remove(); }, 6500);

        });

        document.querySelectorAll('form').forEach(function (form) {

            form.addEventListener('submit', function () {

                if (!form.checkValidity()) return;

                const submit = form.querySelector('button[type="submit"], input[type="submit"]');

                if (!submit || submit.disabled) return;

                window.setTimeout(function () {

                    submit.disabled = true;

                    submit.setAttribute('aria-busy', 'true');

                }, 0);

            });

        });

    });

</script>

</body>

</html>