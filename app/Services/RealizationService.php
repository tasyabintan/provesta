<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\ConstructionProject;
use App\Models\CostRealization;
use App\Models\Material;
use App\Models\Unit;
use App\Models\User;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RealizationService
{
    private const MAX_CENTS = 999999999999999999;

    public function __construct(
        private readonly RealizationJournalService $journalService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | PENCATATAN REALISASI BIAYA PEMBANGUNAN
    |--------------------------------------------------------------------------
    */

    public function record(
        User $actor,
        array $data
    ): CostRealization
    {
        abort_unless(
            $actor->can('realizations.manage'),
            403
        );

        return DB::transaction(function () use (
            $actor,
            $data
        ): CostRealization {

            /*
            |--------------------------------------------------------------------------
            | VALIDASI PROYEK DAN RAB
            |--------------------------------------------------------------------------
            */

            $budget = Budget::query()
                ->findOrFail($data['budget_id']);

            if (!$budget->project_id) {
                $this->fail(
                    'budget_id',
                    'RAB belum terhubung dengan proyek pembangunan.'
                );
            }

            $project = ConstructionProject::query()
                ->lockForUpdate()
                ->findOrFail($budget->project_id);

            $budget = Budget::query()
                ->lockForUpdate()
                ->findOrFail($budget->id);

            if (
                $budget->status !== 'approved'
                || !$budget->is_locked
            ) {
                $this->fail(
                    'budget_id',
                    'Realisasi hanya untuk RAB yang telah disetujui Owner.'
                );
            }

            $activeBudget = Budget::query()
                ->where('project_id', $project->id)
                ->where('status', 'approved')
                ->where('is_locked', true)
                ->orderByDesc('revision_number')
                ->first();

            if ($activeBudget?->id !== $budget->id) {
                $this->fail(
                    'budget_id',
                    'Gunakan RAB Approved terbaru.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI TANGGAL REALISASI
            |--------------------------------------------------------------------------
            */

            $realizationDate =
                (string) ($data['realization_date'] ?? '');

            $date = \DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $realizationDate
            );

            if (
                !$date
                || $date->format('Y-m-d') !== $realizationDate
                || $realizationDate > now()->toDateString()
            ) {
                $this->fail(
                    'realization_date',
                    'Tanggal realisasi tidak valid.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | ANGGOTA PROYEK PEMBANGUNAN
            |--------------------------------------------------------------------------
            */

            $projectUnitIds = DB::table(
                'construction_project_units'
            )
                ->where('project_id', $project->id)
                ->pluck('unit_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($projectUnitIds)) {
                $this->fail(
                    'budget_id',
                    'Proyek belum memiliki unit pembangunan.'
                );
            }

            $projectUnits = Unit::query()
                ->whereIn('id', $projectUnitIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (
                $projectUnits->count()
                !== count($projectUnitIds)
            ) {
                $this->fail(
                    'budget_id',
                    'Terdapat unit proyek yang tidak tersedia.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI RINCIAN
            |--------------------------------------------------------------------------
            */

            $details = $data['details'] ?? [];

            if (
                !is_array($details)
                || count($details) < 1
                || count($details) > 100
            ) {
                $this->fail(
                    'details',
                    'Tambahkan 1 sampai 100 rincian biaya.'
                );
            }

            $mapped = [];

            // Reservasi pemakaian material dalam
            // transaksi yang sama.
            $reserved = [];

            foreach ($details as $index => $line) {

                $sourceType = $line['source_type']
                    ?? (
                        !empty($line['budget_detail_id'])
                            ? 'budgeted'
                            : null
                    );

                if (!in_array(
                    $sourceType,
                    ['budgeted', 'unbudgeted'],
                    true
                )) {
                    $this->fail(
                        "details.$index.source_type",
                        'Sumber komponen biaya tidak valid.'
                    );
                }

                $budgetDetailId = null;
                $materialId = null;
                $costType = null;
                $itemName = null;
                $unitName = null;
                $workComponent = null;
                $additionalReason = null;
                $unitId = null;

                /*
                |--------------------------------------------------------------------------
                | REALISASI SESUAI RAB
                |--------------------------------------------------------------------------
                */

                if ($sourceType === 'budgeted') {

                    $detail = BudgetDetail::query()
                        ->where('budget_id', $budget->id)
                        ->findOrFail(
                            $line['budget_detail_id']
                        );

                    $budgetDetailId = $detail->id;

                    $materialId = $detail->material_id;

                    $costType = $detail->cost_type;

                    $itemName = $detail->item_label;

                    $unitName = $detail->unit_label;

                    $workComponent =
                        $detail->work_component;

                    $unitId = $detail->unit_id;

                    if (array_key_exists(
                        'unit_id',
                        $line
                    )) {

                        $requestedUnitId =
                            $line['unit_id'] !== null
                            && $line['unit_id'] !== ''
                                ? (int) $line['unit_id']
                                : null;

                        $originalUnitId =
                            $unitId !== null
                                ? (int) $unitId
                                : null;

                        if (
                            $requestedUnitId
                            !== $originalUnitId
                        ) {
                            $this->fail(
                                "details.$index.unit_id",
                                'Pembebanan harus mengikuti komponen RAB.'
                            );
                        }
                    }

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | REALISASI DI LUAR RAB
                    |--------------------------------------------------------------------------
                    */

                    $costType =
                        $line['cost_type'] ?? '';

                    $unitId = isset($line['unit_id'])
                        && $line['unit_id'] !== ''
                            ? (int) $line['unit_id']
                            : null;

                    $workComponent = trim(
                        $line['work_component'] ?? ''
                    );

                    $additionalReason = trim(
                        $line['additional_reason'] ?? ''
                    );

                    if ($workComponent === '') {
                        $this->fail(
                            "details.$index.work_component",
                            'Komponen pekerjaan wajib diisi.'
                        );
                    }

                    if ($additionalReason === '') {
                        $this->fail(
                            "details.$index.additional_reason",
                            'Alasan biaya tambahan wajib diisi.'
                        );
                    }

                    if ($costType === 'material') {

                        $material = Material::query()
                            ->findOrFail(
                                $line['material_id']
                            );

                        $materialId = $material->id;

                        $itemName = $material->name;

                        $unitName = $material->unit_name;

                    } else {

                        $itemName = trim(
                            $line['item_name'] ?? ''
                        );

                        $unitName = trim(
                            $line['unit_name'] ?? ''
                        );

                        if ($itemName === '') {
                            $this->fail(
                                "details.$index.item_name",
                                'Nama biaya tambahan wajib diisi.'
                            );
                        }

                        if ($unitName === '') {
                            $this->fail(
                                "details.$index.unit_name",
                                'Satuan biaya tambahan wajib diisi.'
                            );
                        }
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI KATEGORI DAN PEMBEBANAN
                |--------------------------------------------------------------------------
                */

                if (!array_key_exists(
                    $costType ?? '',
                    BudgetDetail::COST_TYPES
                )) {
                    $this->fail(
                        "details.$index.cost_type",
                        'Kategori biaya tidak valid.'
                    );
                }

                if (
                    $unitId !== null
                    && !in_array(
                        (int) $unitId,
                        $projectUnitIds,
                        true
                    )
                ) {
                    $this->fail(
                        "details.$index.unit_id",
                        'Unit pembebanan bukan anggota proyek.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | PERLINDUNGAN UNIT SELESAI DIBANGUN
                |--------------------------------------------------------------------------
                |
                | Biaya baru tidak langsung dimasukkan ke
                | unit selesai sebelum tersedia mekanisme
                | penyesuaian nilai persediaan properti.
                |
                */

                $affectedUnits = $unitId !== null
                    ? collect([
                        $projectUnits->get((int) $unitId)
                    ])
                    : $projectUnits->values();

                foreach ($affectedUnits as $unit) {

                    if (
                        !$unit
                        || $unit->cost_finalized_at !== null
                        || $unit->final_cost !== null
                        || $unit->status === 'sold'
                        || !in_array(
                            $unit->construction_status,
                            ['not_started', 'in_progress'],
                            true
                        )
                    ) {
                        $this->fail(
                            "details.$index.unit_id",
                            'Pembebanan biaya baru hanya untuk unit yang belum selesai dibangun. Biaya unit selesai memerlukan rekonsiliasi.'
                        );
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | INTEGRASI AKUNTANSI
                |--------------------------------------------------------------------------
                |
                | Material:
                | Debit 1104 / Kredit 1103
                |
                | Nonmaterial tunai atau transfer:
                | Debit 1104 / Kredit 1101
                |
                | Nonmaterial kredit:
                | Debit 1104 / Kredit 2102
                |
                */

                if ($costType === 'material') {

                    $purchaseDetail = \App\Models\MaterialPurchaseDetail::query()
                        ->with('materialPurchase.budget')
                        ->lockForUpdate()
                        ->find($line['material_purchase_detail_id'] ?? null);

                    if (!$purchaseDetail) {
                        $this->fail(
                            "details.$index.material_purchase_detail_id",
                            'Pilih sumber pembelian material yang valid.'
                        );
                    }

                    $purchase = $purchaseDetail->materialPurchase;

                    if (
                        $purchase?->budget_id !== null
                        && (int) $purchase->budget?->project_id
                            !== (int) $project->id
                    ) {
                        $this->fail(
                            "details.$index.material_purchase_detail_id",
                            'Material dibeli untuk proyek lain.'
                        );
                    }

                    if (!$budget->details()
                        ->where('cost_type', 'material')
                        ->where('material_id', $materialId)
                        ->exists()) {

                        $this->fail(
                            "details.$index.material_id",
                            'Material tidak tercantum dalam RAB terpilih.'
                        );
                    }
                }

                $accountingLine =
                    $this->journalService->prepareLine(
                        $line,
                        $materialId !== null
                            ? (int) $materialId
                            : null,
                        $costType,
                        $realizationDate,
                        (int) $index,
                        $reserved
                    );

                /*
                |--------------------------------------------------------------------------
                | SNAPSHOT REALISASI
                |--------------------------------------------------------------------------
                */

                $mapped[] = array_merge([

                    'budget_detail_id' =>
                        $budgetDetailId,

                    'unit_id' =>
                        $unitId,

                    'material_id' =>
                        $materialId,

                    'cost_type' =>
                        $costType,

                    'item_name' =>
                        $itemName,

                    'unit_name' =>
                        $unitName,

                    'work_component' =>
                        $workComponent,

                    'additional_reason' =>
                        $additionalReason,

                ], $accountingLine);
            }

            /*
            |--------------------------------------------------------------------------
            | TOTAL REALISASI
            |--------------------------------------------------------------------------
            */

            $total = 0;

            foreach ($mapped as $line) {

                $lineCents = DecimalAmount::cents(
                    (string) $line['total_amount']
                );

                if (
                    $lineCents <= 0
                    || $lineCents > self::MAX_CENTS - $total
                ) {
                    $this->fail(
                        'details',
                        'Total realisasi tidak valid atau terlalu besar.'
                    );
                }

                $total += $lineCents;
            }

            /*
            |--------------------------------------------------------------------------
            | MONITORING ANGGARAN PROYEK
            |--------------------------------------------------------------------------
            */

            $reference = trim(
                (string) ($data['reference_number'] ?? '')
            );

            if ($reference === '') {
                $this->fail(
                    'reference_number',
                    'Referensi bukti transaksi wajib diisi.'
                );
            }

            $duplicate = CostRealization::query()
                ->whereIn(
                    'budget_id',
                    Budget::query()
                        ->where('project_id', $project->id)
                        ->select('id')
                )
                ->where('reference_number', $reference)
                ->lockForUpdate()
                ->first();

            if ($duplicate) {
                $this->fail(
                    'reference_number',
                    'Referensi transaksi sudah digunakan pada proyek ini.'
                );
            }

            $data['reference_number'] = $reference;

            $previousActualCents = 0;

            foreach (
                CostRealization::forProject($project->id)
                    ->pluck('total_amount') as $amount
            ) {

                $previousCents = DecimalAmount::cents(
                    (string) $amount
                );

                if (
                    $previousCents >
                    PHP_INT_MAX - $previousActualCents
                ) {
                    $this->fail(
                        'details',
                        'Akumulasi realisasi terlalu besar.'
                    );
                }

                $previousActualCents += $previousCents;
            }

            if (
                $total >
                PHP_INT_MAX - $previousActualCents
            ) {
                $this->fail(
                    'details',
                    'Akumulasi realisasi terlalu besar.'
                );
            }

            $budgetCents = DecimalAmount::cents(
                (string) $budget->total_amount
            );

            $newActualCents =
                $previousActualCents + $total;

            $isOverBudget =
                $newActualCents > $budgetCents;

            $overBudgetCents = max(
                0,
                $newActualCents - $budgetCents
            );

            /*
            |--------------------------------------------------------------------------
            | SIMPAN HEADER REALISASI
            |--------------------------------------------------------------------------
            */

            $realization = CostRealization::create([

                'unit_id' => null,

                'budget_id' => $budget->id,

                'recorded_by' => $actor->id,

                'realization_number' =>
                    'TMP-'.Str::uuid(),

                'realization_date' =>
                    $realizationDate,

                'reference_number' =>
                    $data['reference_number'] ?? null,

                'total_amount' =>
                    DecimalAmount::format($total),

                'notes' =>
                    $data['notes'] ?? null,
            ]);

            $realization->update([

                'realization_number' => sprintf(
                    'REAL-%s-%06d',
                    now()->format('Y'),
                    $realization->id
                ),
            ]);

            /*
            |--------------------------------------------------------------------------
            | SIMPAN RINCIAN REALISASI
            |--------------------------------------------------------------------------
            */

            foreach ($mapped as $line) {

                $realization->details()
                    ->create($line);
            }

            /*
            |--------------------------------------------------------------------------
            | POSTING JURNAL UMUM OTOMATIS
            |--------------------------------------------------------------------------
            */

            $journal = $this->journalService->post(
                $actor,
                $realization
            );

            /*
            |--------------------------------------------------------------------------
            | AUDIT LOG
            |--------------------------------------------------------------------------
            */

            AuditLog::create([

                'user_id' => $actor->id,

                'action' => 'realization.recorded',

                'entity_type' =>
                    CostRealization::class,

                'entity_id' =>
                    $realization->id,

                'old_values' => null,

                'new_values' => [

                    'project_id' =>
                        $project->id,

                    'budget_id' =>
                        $budget->id,

                    'reference_number' =>
                        $realization->reference_number,

                    'total_amount' =>
                        $realization->total_amount,

                    'budget_total' =>
                        DecimalAmount::format(
                            $budgetCents
                        ),

                    'previous_actual' =>
                        DecimalAmount::format(
                            $previousActualCents
                        ),

                    'project_actual_total' =>
                        DecimalAmount::format(
                            $newActualCents
                        ),

                    'is_over_budget' =>
                        $isOverBudget,

                    'over_budget_amount' =>
                        DecimalAmount::format(
                            $overBudgetCents
                        ),

                    'journal_id' =>
                        $journal->id,

                    'journal_number' =>
                        $journal->journal_number,

                    'journal_status' =>
                        $journal->status,

                    'details' =>
                        $mapped,
                ],
            ]);

            /*
            |--------------------------------------------------------------------------
            | HASIL TRANSAKSI
            |--------------------------------------------------------------------------
            */

            return $realization->load([

                'budget.project.units',

                'details.budgetDetail',

                'details.material',

                'details.unit',

                'details.materialPurchaseDetail.materialPurchase',

                'recorder',
            ]);

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATION EXCEPTION
    |--------------------------------------------------------------------------
    */

    private function fail(
        string $field,
        string $message
    ): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}