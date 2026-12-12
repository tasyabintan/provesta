<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Booking;
use App\Models\Budget;
use App\Models\CostRealization;
use App\Models\InstallmentSchedule;
use App\Models\PaymentAllocation;
use App\Services\BudgetVarianceService;
use App\Support\DecimalAmount;
use App\Support\ProvestaXlsx;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ProvestaExcelController extends Controller
{
    public function __construct(
        private readonly BudgetVarianceService $varianceService
    ) {}

    public function export(
        ReportFilterRequest $request,
        string $kind
    ): BinaryFileResponse
    {
        abort_unless(
            in_array(
                $kind,
                [
                    'penjualan',
                    'penerimaan',
                    'cicilan',
                    'rab',
                    'realisasi',
                    'penyimpangan',
                ],
                true
            ),
            404
        );

        $f = $request->validated();

        $headers = [];

        $rows = [];

        $sheet = 'Laporan';

        switch ($kind) {

            /*
            |--------------------------------------------------------------------------
            | EXPORT LAPORAN PENJUALAN
            |--------------------------------------------------------------------------
            */

            case 'penjualan':

                $sheet = 'Penjualan';

                $headers = [

                    'No Pemesanan',

                    'Tanggal Pemesanan',

                    'Unit',

                    'Pembeli',

                    'Harga Disepakati (Rp)',

                    'Status',

                ];

                $q = Booking::query()
                    ->with(['unit', 'buyer']);

                $this->dates(
                    $q,
                    'booking_date',
                    $f
                );

                $this->unit($q, $f);

                $rows = (function () use ($q) {

                    foreach (
                        $q->orderBy('id')->lazy(250)
                        as $r
                    ) {

                        yield [

                            $r->booking_number,

                            $r->booking_date
                                ?->format('Y-m-d'),

                            $r->unit?->code,

                            $r->buyer?->name,

                            $this->money(
                                $r->agreed_price
                            ),

                            $r->status,

                        ];
                    }

                })();

                break;

            /*
            |--------------------------------------------------------------------------
            | EXPORT LAPORAN PENERIMAAN
            |--------------------------------------------------------------------------
            */

            case 'penerimaan':

                $sheet = 'Penerimaan';

                $headers = [

                    'No Pembayaran',

                    'Tanggal Pembayaran',

                    'No Pemesanan',

                    'Pembeli',

                    'Unit',

                    'Termin',

                    'Jenis',

                    'Alokasi (Rp)',

                ];

                $q = PaymentAllocation::query()
                    ->with([
                        'payment',
                        'booking.unit',
                        'booking.buyer',
                        'installmentSchedule',
                    ])
                    ->whereHas(
                        'payment',
                        function (Builder $q) use ($f) {

                            $q->where(
                                'status',
                                'verified'
                            );

                            $this->dates(
                                $q,
                                'payment_date',
                                $f
                            );
                        }
                    );

                if (isset($f['unit_id'])) {

                    $q->whereHas(
                        'booking',
                        fn (Builder $b) =>
                            $b->where(
                                'unit_id',
                                $f['unit_id']
                            )
                    );
                }

                $rows = (function () use ($q) {

                    foreach (
                        $q->orderBy('id')->lazy(250)
                        as $r
                    ) {

                        yield [

                            $r->payment
                                ?->payment_number,

                            $r->payment
                                ?->payment_date
                                ?->format('Y-m-d'),

                            $r->booking
                                ?->booking_number,

                            $r->booking
                                ?->buyer
                                ?->name,

                            $r->booking
                                ?->unit
                                ?->code,

                            $r->installmentSchedule
                                ?->installment_number,

                            strtoupper(
                                $r->payment
                                    ?->payment_type ?? ''
                            ),

                            $this->money(
                                $r->allocated_amount
                            ),

                        ];
                    }

                })();

                break;

            /*
            |--------------------------------------------------------------------------
            | EXPORT JADWAL CICILAN
            |--------------------------------------------------------------------------
            */

            case 'cicilan':

                $sheet = 'Jadwal Cicilan';

                $headers = [

                    'No Pemesanan',

                    'Pembeli',

                    'Unit',

                    'Termin',

                    'Jatuh Tempo',

                    'Tagihan (Rp)',

                    'Status',

                ];

                $q = InstallmentSchedule::query()
                    ->with([
                        'booking.unit',
                        'booking.buyer',
                    ]);

                $this->dates(
                    $q,
                    'due_date',
                    $f
                );

                if (isset($f['unit_id'])) {

                    $q->whereHas(
                        'booking',
                        fn (Builder $b) =>
                            $b->where(
                                'unit_id',
                                $f['unit_id']
                            )
                    );
                }

                $rows = (function () use ($q) {

                    foreach (
                        $q->orderBy('due_date')
                            ->orderBy('id')
                            ->lazy(250)
                        as $r
                    ) {

                        yield [

                            $r->booking
                                ?->booking_number,

                            $r->booking
                                ?->buyer
                                ?->name,

                            $r->booking
                                ?->unit
                                ?->code,

                            $r->installment_number,

                            $r->due_date
                                ?->format('Y-m-d'),

                            $this->money(
                                $r->amount
                            ),

                            $r->status,

                        ];
                    }

                })();

                break;

            /*
            |--------------------------------------------------------------------------
            | EXPORT LAPORAN RAB
            |--------------------------------------------------------------------------
            */

            case 'rab':

                $sheet = 'RAB';

                $headers = [

                    'Nomor RAB',

                    'Unit',

                    'Revisi',

                    'Tanggal Dibuat',

                    'Anggaran (Rp)',

                    'Status',

                ];

                $q = Budget::query()
                    ->with('unit');

                $this->dates(
                    $q,
                    'created_at',
                    $f
                );

                $this->unit($q, $f);

                $rows = (function () use ($q) {

                    foreach (
                        $q->orderBy('id')->lazy(250)
                        as $r
                    ) {

                        yield [

                            $r->budget_number,

                            $r->unit?->code,

                            $r->revision_number,

                            $r->created_at
                                ?->format('Y-m-d'),

                            $this->money(
                                $r->total_amount
                            ),

                            $r->status,

                        ];
                    }

                })();

                break;

            /*
            |--------------------------------------------------------------------------
            | EXPORT LAPORAN REALISASI
            |--------------------------------------------------------------------------
            */

            case 'realisasi':

                $sheet = 'Rekap Realisasi';

                $headers = [

                    'Nomor RAB',

                    'Unit',

                    'Jumlah Pencatatan',

                    'Anggaran RAB (Rp)',

                    'Realisasi Periode (Rp)',

                    'Selisih (Rp)',

                    'Penggunaan (%)',

                    'Kondisi',

                ];

                $q = CostRealization::query()
                    ->with([
                        'unit',
                        'budget',
                    ]);

                $this->dates(
                    $q,
                    'realization_date',
                    $f
                );

                $this->unit($q, $f);

                $groups = [];

                foreach (
                    $q->orderBy('budget_id')
                        ->orderBy('id')
                        ->lazy(250)
                    as $r
                ) {

                    $key = $r->budget_id
                        ?? 'tanpa-rab-'.$r->unit_id;

                    if (!isset($groups[$key])) {

                        $limit = $r->budget
                            ? DecimalAmount::cents(
                                (string) $r->budget
                                    ->total_amount
                            )
                            : 0;

                        $groups[$key] = [

                            'rab' =>
                                $r->budget
                                    ?->budget_number
                                ?? 'Tanpa RAB',

                            'unit' =>
                                $r->unit?->code
                                ?? '-',

                            'budget' => $limit,

                            'actual' => 0,

                            'count' => 0,

                        ];
                    }

                    $groups[$key]['actual'] +=
                        DecimalAmount::cents(
                            (string) $r->total_amount
                        );

                    $groups[$key]['count']++;
                }

                $rows = (function () use ($groups) {

                    foreach ($groups as $g) {

                        $variance =
                            $g['budget']
                            - $g['actual'];

                        $usage =
                            $g['budget'] > 0
                                ? round(
                                    $g['actual']
                                    / $g['budget']
                                    * 100,
                                    2
                                )
                                : null;

                        yield [

                            $g['rab'],

                            $g['unit'],

                            $g['count'],

                            $g['budget'] / 100,

                            $g['actual'] / 100,

                            $variance / 100,

                            $usage,

                            $g['budget'] <= 0
                                ? 'Tanpa anggaran'
                                : (
                                    $variance < 0
                                        ? 'Melebihi anggaran'
                                        : 'Dalam anggaran'
                                ),

                        ];
                    }

                })();

                break;

            /*
            |--------------------------------------------------------------------------
            | EXPORT LAPORAN PENYIMPANGAN ANGGARAN
            |--------------------------------------------------------------------------
            */

            case 'penyimpangan':

                $sheet = 'Penyimpangan Anggaran';

                $headers = [

                    'Bagian Laporan',

                    'Nomor RAB',

                    'Nama Proyek',

                    'Unit Pembangunan',

                    'Kategori Biaya',

                    'Komponen / Item Biaya',

                    'Pembebanan Biaya',

                    'Satuan',

                    'Volume RAB',

                    'Volume Aktual',

                    'Selisih Volume',

                    'Harga RAB (Rp)',

                    'Harga Aktual (Rp)',

                    'Selisih Harga (Rp)',

                    'Anggaran (Rp)',

                    'Realisasi (Rp)',

                    'Selisih Anggaran (Rp)',

                    'Biaya di Luar RAB (Rp)',

                    'Pemakaian (%)',

                    'Kondisi',

                    'Nomor Realisasi',

                    'Tanggal Realisasi',

                    'Alasan / Keterangan',

                ];

                /*
                |--------------------------------------------------------------------------
                | SUMBER PERHITUNGAN TERPUSAT
                |--------------------------------------------------------------------------
                */

                $report = $this->varianceService
                    ->overview($f);

                /*
                |--------------------------------------------------------------------------
                | GENERATOR BARIS EXCEL
                |--------------------------------------------------------------------------
                */

                $rows = $this->varianceRows(
                    $report,
                    $f
                );

                break;
        }

        /*
        |--------------------------------------------------------------------------
        | DOWNLOAD FILE EXCEL
        |--------------------------------------------------------------------------
        */

        $filename = 'PROVESTA_'
            .$kind
            .'_'
            .now()->format('Ymd_His')
            .'.xlsx';

        return ProvestaXlsx::download(
            $filename,
            $sheet,
            $headers,
            $rows
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATOR EXPORT PENYIMPANGAN ANGGARAN
    |--------------------------------------------------------------------------
    */

    private function varianceRows(
        array $report,
        array $filters
    ): iterable
    {
        /*
        |--------------------------------------------------------------------------
        | A. INFORMASI FILTER LAPORAN
        |--------------------------------------------------------------------------
        */

        $period = 'Seluruh periode realisasi';

        if (
            !empty($filters['from'])
            || !empty($filters['to'])
        ) {

            $period =
                ($filters['from'] ?? 'Awal')
                .' s.d. '
                .($filters['to'] ?? 'Terakhir');
        }

        yield $this->varianceRow([

            'section' => 'INFORMASI LAPORAN',

            'item' => 'Periode realisasi',

            'notes' => $period,

        ]);

        yield $this->varianceRow([

            'section' => 'INFORMASI LAPORAN',

            'item' => 'Dasar anggaran',

            'notes' =>
                'RAB Approved terbaru per proyek. '
                .'Filter tanggal hanya berlaku '
                .'untuk biaya aktual.',

        ]);

        yield $this->varianceRow([

            'section' => 'INFORMASI LAPORAN',

            'item' => 'Filter unit',

            'notes' =>
                isset($filters['unit_id'])
                    ? 'Unit ID: '.$filters['unit_id']
                        .'. Seluruh proyek terkait '
                        .'diperhitungkan.'
                    : 'Semua unit pembangunan',

        ]);

        yield $this->varianceRow([

            'section' => 'INFORMASI LAPORAN',

            'item' => 'Petunjuk pembacaan',

            'notes' =>
                'Jangan menjumlahkan seluruh baris '
                .'lintas bagian laporan. Ringkasan, '
                .'kategori dan komponen menyajikan '
                .'data yang saling berkaitan.',

        ]);

        /*
        |--------------------------------------------------------------------------
        | B. RINGKASAN KESELURUHAN PROYEK
        |--------------------------------------------------------------------------
        */

        yield $this->varianceRow([

            'section' => 'TOTAL SELURUH PROYEK',

            'item' =>
                $report['projectCount']
                .' proyek Approved',

            'budget' =>
                $this->centsToRupiah(
                    $report['budgetTotal']
                ),

            'actual' =>
                $this->centsToRupiah(
                    $report['actualTotal']
                ),

            'variance' =>
                $this->centsToRupiah(
                    $report['varianceTotal']
                ),

            'unbudgeted' =>
                $this->centsToRupiah(
                    $report['unbudgetedTotal']
                ),

            'usage' =>
                $report['usagePercentage'],

            'status' =>
                $report['overProjectCount']
                .' proyek overbudget',

            'notes' =>
                'Selisih agregat tidak menggantikan '
                .'evaluasi masing-masing proyek.',

        ]);

        /*
        |--------------------------------------------------------------------------
        | C. RINGKASAN SETIAP PROYEK
        |--------------------------------------------------------------------------
        */

        foreach (
            $report['projectRows'] as $row
        ) {

            $notes =
                $row['transaction_count']
                .' transaksi realisasi; '
                .$row['unbudgeted_count']
                .' rincian di luar RAB.';

            if (!$row['is_balanced']) {

                $notes .=
                    ' PERHATIAN: terdapat '
                    .'ketidaksesuaian data RAB '
                    .'atau realisasi.';
            }

            yield $this->varianceRow([

                'section' => 'RINGKASAN PROYEK',

                'rab' =>
                    $row['budget']->budget_number,

                'project' =>
                    $row['project_name'],

                'units' =>
                    $row['unit_codes'],

                'budget' =>
                    $this->centsToRupiah(
                        $row['budget_cents']
                    ),

                'actual' =>
                    $this->centsToRupiah(
                        $row['actual_cents']
                    ),

                'variance' =>
                    $this->centsToRupiah(
                        $row['variance_cents']
                    ),

                'unbudgeted' =>
                    $this->centsToRupiah(
                        $row['unbudgeted_cents']
                    ),

                'usage' =>
                    $row['usage_percentage'],

                'status' =>
                    $row['over']
                        ? 'Overbudget'
                        : 'Dalam anggaran',

                'notes' => $notes,

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | D. PENYIMPANGAN PER KATEGORI BIAYA
        |--------------------------------------------------------------------------
        */

        foreach (
            $report['categoryRows'] as $row
        ) {

            yield $this->varianceRow([

                'section' => 'KATEGORI BIAYA',

                'rab' =>
                    $row['budget']->budget_number,

                'project' =>
                    $row['project_name'],

                'units' =>
                    $this->budgetUnitCodes(
                        $row['budget']
                    ),

                'category' =>
                    $row['label'],

                'budget' =>
                    $this->centsToRupiah(
                        $row['budget_cents']
                    ),

                'actual' =>
                    $this->centsToRupiah(
                        $row['actual_cents']
                    ),

                'variance' =>
                    $this->centsToRupiah(
                        $row['variance_cents']
                    ),

                'unbudgeted' =>
                    $this->centsToRupiah(
                        $row['unbudgeted_cents']
                    ),

                'usage' =>
                    $row['usage_percentage'],

                'status' =>
                    $row['budget_cents'] === 0
                    && $row['actual_cents'] === 0

                        ? 'Nihil'

                        : (
                            $row['over']
                                ? 'Overbudget'
                                : 'Dalam anggaran'
                        ),

                'notes' =>
                    'Biaya di luar RAB sudah '
                    .'termasuk dalam realisasi.',

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | E. PENYIMPANGAN KOMPONEN RAB
        |--------------------------------------------------------------------------
        */

        foreach (
            $report['rows'] as $row
        ) {

            $notes = $row['work_component'] ?? '';

            if ($row['quantity_over']) {

                $notes .=
                    ' | Volume aktual melebihi RAB.';
            }

            if ($row['price_over']) {

                $notes .=
                    ' | Harga aktual melebihi RAB.';
            }

            yield $this->varianceRow([

                'section' => 'KOMPONEN RAB',

                'rab' =>
                    $row['budget']->budget_number,

                'project' =>
                    $row['project_name'],

                'units' =>
                    $row['unit_codes'],

                'category' =>
                    $row['cost_type'],

                'item' =>
                    $row['item_name'],

                'allocation' =>
                    $row['allocation'],

                'unit_name' =>
                    $row['unit_name'],

                'planned_quantity' =>
                    $row['planned_quantity'],

                'actual_quantity' =>
                    $row['actual_quantity'],

                'quantity_variance' =>
                    $row['quantity_variance'],

                'planned_price' =>
                    $this->money(
                        $row['planned_unit_price']
                    ),

                'actual_price' =>
                    $row['average_actual_price'],

                'price_variance' =>
                    $row['price_variance'],

                'budget' =>
                    $this->centsToRupiah(
                        $row['budget_cents']
                    ),

                'actual' =>
                    $this->centsToRupiah(
                        $row['actual_cents']
                    ),

                'variance' =>
                    $this->centsToRupiah(
                        $row['variance_cents']
                    ),

                'unbudgeted' => 0,

                'usage' =>
                    $row['usage_percentage'],

                'status' =>
                    $row['over']
                        ? 'Overbudget'
                        : 'Dalam anggaran',

                'notes' => trim($notes),

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | F. BIAYA DI LUAR RAB
        |--------------------------------------------------------------------------
        */

        foreach (
            $report['unbudgetedRows'] as $row
        ) {

            yield $this->varianceRow([

                'section' => 'BIAYA DI LUAR RAB',

                'rab' =>
                    $row['budget']->budget_number,

                'project' =>
                    $row['project_name'],

                'units' =>
                    $this->budgetUnitCodes(
                        $row['budget']
                    ),

                'category' =>
                    $row['cost_type'],

                'item' =>
                    $row['item_name'],

                'allocation' =>
                    $row['allocation'],

                'unit_name' =>
                    $row['unit_name'],

                'planned_quantity' => 0,

                'actual_quantity' =>
                    (float) $row['quantity'],

                'actual_price' =>
                    $this->money(
                        $row['unit_price']
                    ),

                'budget' => 0,

                'actual' =>
                    $this->centsToRupiah(
                        $row['actual_cents']
                    ),

                'variance' =>
                    $this->centsToRupiah(
                        -$row['actual_cents']
                    ),

                'unbudgeted' =>
                    $this->centsToRupiah(
                        $row['actual_cents']
                    ),

                'status' =>
                    'Di luar RAB',

                'realization_number' =>
                    $row['realization_number'],

                'realization_date' =>
                    $row['realization_date']
                        ?->format('Y-m-d'),

                'notes' =>
                    $row['reason'] ?: '-',

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | G. REALISASI HISTORIS VERSI SEBELUMNYA
        |--------------------------------------------------------------------------
        */

        foreach (
            $report['priorRevisionRows'] as $row
        ) {

            yield $this->varianceRow([

                'section' => 'REALISASI HISTORIS',

                'rab' =>
                    $row['budget']->budget_number,

                'project' =>
                    $row['project_name'],

                'units' =>
                    $this->budgetUnitCodes(
                        $row['budget']
                    ),

                'category' =>
                    $row['cost_type'],

                'item' =>
                    $row['item_name'],

                'allocation' =>
                    $row['allocation'],

                'actual' =>
                    $this->centsToRupiah(
                        $row['actual_cents']
                    ),

                'status' =>
                    'Referensi RAB sebelumnya',

                'realization_number' =>
                    $row['realization_number'],

                'realization_date' =>
                    $row['realization_date']
                        ?->format('Y-m-d'),

                'notes' =>
                    'Sudah termasuk dalam total '
                    .'realisasi proyek dan kategori. '
                    .'Tidak dipetakan secara paksa '
                    .'ke komponen RAB terbaru.',

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | H. CATATAN PENUTUP
        |--------------------------------------------------------------------------
        */

        yield $this->varianceRow([

            'section' => 'CATATAN LAPORAN',

            'notes' =>
                'Selisih = Anggaran dikurangi Realisasi. '
                .'Selisih negatif berarti biaya aktual '
                .'melebihi anggaran terkait.',

        ]);

        yield $this->varianceRow([

            'section' => 'CATATAN LAPORAN',

            'notes' =>
                'Selisih positif bukan penghematan '
                .'akhir proyek. Komitmen biaya yang '
                .'belum direalisasikan belum '
                .'diperhitungkan.',

        ]);

        yield $this->varianceRow([

            'section' => 'CATATAN LAPORAN',

            'notes' =>
                'Laporan ini bukan persetujuan '
                .'tambahan anggaran, bukti pembayaran, '
                .'atau bukti posting jurnal akuntansi.',

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STRUKTUR BARIS PENYIMPANGAN
    |--------------------------------------------------------------------------
    */

    private function varianceRow(
        array $data
    ): array
    {
        return [

            $data['section'] ?? '',

            $data['rab'] ?? '',

            $data['project'] ?? '',

            $data['units'] ?? '',

            $data['category'] ?? '',

            $data['item'] ?? '',

            $data['allocation'] ?? '',

            $data['unit_name'] ?? '',

            $data['planned_quantity'] ?? null,

            $data['actual_quantity'] ?? null,

            $data['quantity_variance'] ?? null,

            $data['planned_price'] ?? null,

            $data['actual_price'] ?? null,

            $data['price_variance'] ?? null,

            $data['budget'] ?? null,

            $data['actual'] ?? null,

            $data['variance'] ?? null,

            $data['unbudgeted'] ?? null,

            $data['usage'] ?? null,

            $data['status'] ?? '',

            $data['realization_number'] ?? '',

            $data['realization_date'] ?? '',

            $data['notes'] ?? '',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR UNIT DALAM PROYEK
    |--------------------------------------------------------------------------
    */

    private function budgetUnitCodes(
        Budget $budget
    ): string
    {
        if ($budget->project) {

            return $budget->project
                ->units
                ->pluck('code')
                ->implode(', ') ?: '-';
        }

        return $budget->unit?->code ?? '-';
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER TANGGAL
    |--------------------------------------------------------------------------
    */

    private function dates(
        Builder $query,
        string $column,
        array $filters
    ): void
    {
        if (isset($filters['from'])) {

            $query->whereDate(
                $column,
                '>=',
                $filters['from']
            );
        }

        if (isset($filters['to'])) {

            $query->whereDate(
                $column,
                '<=',
                $filters['to']
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER UNIT EXISTING
    |--------------------------------------------------------------------------
    */

    private function unit(
        Builder $query,
        array $filters
    ): void
    {
        if (isset($filters['unit_id'])) {

            $query->where(
                'unit_id',
                $filters['unit_id']
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT NOMINAL EXCEL
    |--------------------------------------------------------------------------
    */

    private function money(
        mixed $value
    ): float
    {
        return round(
            (float) $value,
            2
        );
    }

    private function centsToRupiah(
        int $cents
    ): float
    {
        return round(
            $cents / 100,
            2
        );
    }
}