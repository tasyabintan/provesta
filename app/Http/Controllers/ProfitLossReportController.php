<?php

namespace App\Http\Controllers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfitLossReportController extends Controller
{
    public function index(Request $request): View
    {

        if (true) {

            $bulan = request('bulan', now()->format('Y-m'));

            validator(
                ['bulan' => $bulan],
                ['bulan' => ['required', 'date_format:Y-m']]
            )->validate();

            $start = \Carbon\Carbon::createFromFormat(
                'Y-m-d',
                $bulan.'-01'
            )->startOfDay();

            $end = $start->copy()->endOfMonth();

            $user = request()->user();

            abort_unless(
                $user && $user->hasAnyRole([
                    'Owner',
                    'Departemen Accounting',
                ]),
                403
            );

            $rows = \Illuminate\Support\Facades\DB::table('journal_details as d')
                ->join('journals as j', 'j.id', '=', 'd.journal_id')
                ->join('accounts as a', 'a.id', '=', 'd.account_id')
                ->where('j.status', 'posted')
                ->whereBetween('j.journal_date', [
                    $start->toDateString(),
                    $end->toDateString(),
                ])
                ->where('a.code', '1101')
                ->select(
                    'j.source_type',
                    'j.source_id',
                    'j.description',
                    'j.journal_date',
                    'j.journal_number'
                )
                ->selectRaw('SUM(d.debit) as penerimaan')
                ->selectRaw('SUM(d.credit) as pengeluaran')
                ->groupBy(
                    'j.id',
                    'j.source_type',
                    'j.source_id',
                    'j.description',
                    'j.journal_date',
                    'j.journal_number'
                )
                ->orderBy('j.journal_date')
                ->orderBy('j.id')
                ->get();

            $penerimaan = [
                'Pembayaran Pembeli' => 0,
            ];

            $pengeluaran = [
                'Pembelian Material' => 0,
                'Biaya Pembangunan' => 0,
                'Beban Operasional Kantor' => 0,
            ];

            $transaksi = [];
            $kasLainMasuk = 0;
            $kasLainKeluar = 0;

            foreach ($rows as $row) {

                $masuk = (float) $row->penerimaan;
                $keluar = (float) $row->pengeluaran;

                $kategori = match ($row->source_type) {

                    \App\Models\Payment::class =>
                        'Pembayaran Pembeli',

                    \App\Models\MaterialPurchase::class =>
                        'Pembelian Material',

                    \App\Models\CostRealization::class =>
                        'Biaya Pembangunan',

                    \App\Models\OperatingExpense::class =>
                        'Beban Operasional Kantor',

                    default => 'Arus Kas Lainnya',
                };

                if ($kategori === 'Pembayaran Pembeli') {

                    $penerimaan[$kategori] += $masuk - $keluar;

                } elseif (isset($pengeluaran[$kategori])) {

                    $pengeluaran[$kategori] += $keluar - $masuk;

                } else {

                    $kasLainMasuk += $masuk;
                    $kasLainKeluar += $keluar;
                }

                $transaksi[] = [

                    'tanggal' => $row->journal_date,
                    'nomor' => $row->journal_number,
                    'keterangan' => $row->description,
                    'kategori' => $kategori,
                    'masuk' => $masuk,
                    'keluar' => $keluar,
                ];
            }

            $totalPenerimaan = array_sum($penerimaan);

            $totalPembangunan =
                $pengeluaran['Pembelian Material']
                + $pengeluaran['Biaya Pembangunan'];

            $totalOperasional =
                $pengeluaran['Beban Operasional Kantor'];

            $totalPengeluaran = array_sum($pengeluaran);

            $surplus = $totalPenerimaan - $totalPengeluaran;

                        $tanggal = Carbon::createFromFormat('!Y-m', $bulan);

            $kelompok = [

                'pendapatan' => [
                    [
                        'kode' => '1101',
                        'nama' => 'Pembayaran Pembeli',
                        'nilai' => $totalPenerimaan,
                    ],
                ],

                'hpp' => [
                    [
                        'kode' => '1103',
                        'nama' => 'Pembelian Material',
                        'nilai' => $pengeluaran['Pembelian Material'],
                    ],
                    [
                        'kode' => '1104',
                        'nama' => 'Biaya Pembangunan',
                        'nilai' => $pengeluaran['Biaya Pembangunan'],
                    ],
                ],

                'beban_penjualan' => [],

                'beban_administrasi' => [
                    [
                        'kode' => '6100',
                        'nama' => 'Beban Operasional Kantor',
                        'nilai' => $totalOperasional,
                    ],
                ],

                'pendapatan_lain' => [],
                'beban_lain' => [],
                'pajak' => [],
            ];

            $total = [];

            foreach ($kelompok as $key => $daftarAkun) {
                $total[$key] = array_sum(
                    array_column($daftarAkun, 'nilai')
                );
            }

            $pendapatanBersih = $totalPenerimaan;

            $labaKotor = $pendapatanBersih
                - $totalPembangunan;

            $labaOperasional = $labaKotor
                - $totalOperasional;

            $labaSebelumPajak = $labaOperasional;

            $labaBersih = $surplus;

            return view(
                'provesta.reports.profit-loss',
                compact(
                    'bulan',
                    'tanggal',
                    'kelompok',
                    'total',
                    'pendapatanBersih',
                    'labaKotor',
                    'totalOperasional',
                    'labaOperasional',
                    'labaSebelumPajak',
                    'labaBersih'
                )
            );
        }

        // Hak akses Owner dan Departemen Accounting
        abort_unless(
            $request->user()->hasAnyRole([
                'Owner',
                'Departemen Accounting',
            ]),
            403
        );

        // Validasi periode bulan
        $validated = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
        ]);

        $bulan = $validated['bulan'] ?? now()->format('Y-m');

        $tanggal = Carbon::createFromFormat('!Y-m', $bulan);

        $awal = $tanggal->copy()->startOfMonth();
        $akhir = $tanggal->copy()->endOfMonth();

        // Mengambil saldo akun pendapatan dan beban
        // dari jurnal yang sudah diposting
        $rows = DB::table('journal_details as jd')
            ->join(
                'journals as j',
                'j.id',
                '=',
                'jd.journal_id'
            )
            ->join(
                'accounts as a',
                'a.id',
                '=',
                'jd.account_id'
            )
            ->where('j.status', 'posted')
            ->whereBetween('j.journal_date', [
                $awal->toDateString(),
                $akhir->toDateString(),
            ])
            ->whereIn('a.type', [
                'revenue',
                'expense',
            ])
            ->select(
                'a.id',
                'a.code',
                'a.name',
                'a.type'
            )
            ->selectRaw('SUM(jd.debit) AS debit')
            ->selectRaw('SUM(jd.credit) AS credit')
            ->groupBy(
                'a.id',
                'a.code',
                'a.name',
                'a.type'
            )
            ->orderBy('a.code')
            ->get();

        // Kelompok akun laporan laba rugi multiple step
        $kelompok = [
            'pendapatan' => [],
            'hpp' => [],
            'beban_penjualan' => [],
            'beban_administrasi' => [],
            'pendapatan_lain' => [],
            'beban_lain' => [],
            'pajak' => [],
        ];

        foreach ($rows as $row) {
            $nama = strtolower($row->name);

            // Saldo normal pendapatan ada di kredit,
            // sedangkan saldo normal beban ada di debit.
            if ($row->type === 'revenue') {
                $nilai = (float) $row->credit
                    - (float) $row->debit;
            } else {
                $nilai = (float) $row->debit
                    - (float) $row->credit;
            }

            $akun = [
                'kode' => $row->code,
                'nama' => $row->name,
                'nilai' => $nilai,
            ];

            // Mengelompokkan akun pendapatan
            if ($row->type === 'revenue') {
                if (
                    preg_match(
                        '/bunga|lain.lain|keuntungan|non[\s-]?operasional/i',
                        $nama
                    )
                ) {
                    $kelompok['pendapatan_lain'][] = $akun;
                } else {
                    $kelompok['pendapatan'][] = $akun;
                }

                continue;
            }

            // Mengelompokkan akun beban
            if (
                preg_match(
                    '/hpp|harga pokok|pokok penjualan/i',
                    $nama
                )
            ) {
                $kelompok['hpp'][] = $akun;
            } elseif (
                preg_match(
                    '/pajak penghasilan|beban pajak/i',
                    $nama
                )
            ) {
                $kelompok['pajak'][] = $akun;
            } elseif (
                preg_match(
                    '/promosi|iklan|pemasaran|beban penjualan/i',
                    $nama
                )
            ) {
                $kelompok['beban_penjualan'][] = $akun;
            } elseif (
                preg_match(
                    '/bunga|kerugian|non[\s-]?operasional/i',
                    $nama
                )
            ) {
                $kelompok['beban_lain'][] = $akun;
            } else {
                $kelompok['beban_administrasi'][] = $akun;
            }
        }

        // Total setiap kelompok akun
        $total = [];

        foreach ($kelompok as $key => $daftarAkun) {
            $total[$key] = array_sum(
                array_column($daftarAkun, 'nilai')
            );
        }

        // Perhitungan laporan laba rugi
        $pendapatanBersih = $total['pendapatan'];

        $labaKotor = $pendapatanBersih
            - $total['hpp'];

        $totalOperasional =
            $total['beban_penjualan']
            + $total['beban_administrasi'];

        $labaOperasional = $labaKotor
            - $totalOperasional;

        $labaSebelumPajak =
            $labaOperasional
            + $total['pendapatan_lain']
            - $total['beban_lain'];

        $labaBersih = $labaSebelumPajak
            - $total['pajak'];

        // Menampilkan laporan laba rugi
        return view(
            'provesta.reports.profit-loss',
            compact(
                'bulan',
                'tanggal',
                'kelompok',
                'total',
                'pendapatanBersih',
                'labaKotor',
                'totalOperasional',
                'labaOperasional',
                'labaSebelumPajak',
                'labaBersih'
            )
        );
    }
}
