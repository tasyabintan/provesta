<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\ConstructionProject;
use App\Models\Material;
use App\Models\Unit;
use App\Models\User;
use App\Support\BudgetMath;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BudgetService
{
    /**
     * Membuat RAB berbasis proyek pembangunan.
     */
    public function create(User $actor, array $data): Budget
    {
        abort_unless($actor->can('budgets.manage'), 403);

        return DB::transaction(function () use ($actor, $data): Budget {

            $unitIds = collect($data['unit_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values();

            if ($unitIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'unit_ids' => 'Pilih minimal satu unit pembangunan.',
                ]);
            }

            if ($unitIds->unique()->count() !== $unitIds->count()) {
                throw ValidationException::withMessages([
                    'unit_ids' => 'Unit yang sama tidak boleh dipilih lebih dari satu kali.',
                ]);
            }

            // Kunci seluruh unit yang dipilih.
            $units = Unit::query()
                ->whereIn('id', $unitIds->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($units->count() !== $unitIds->count()) {
                throw ValidationException::withMessages([
                    'unit_ids' => 'Terdapat unit yang tidak tersedia.',
                ]);
            }

            // Pemeriksaan ulang status pembangunan.
            foreach ($units as $unit) {

                if (!in_array(
                    $unit->construction_status,
                    ['not_started', 'in_progress'],
                    true
                )) {
                    throw ValidationException::withMessages([
                        'unit_ids' =>
                            $unit->code .
                            ' tidak memenuhi syarat pembangunan.',
                    ]);
                }
            }

            // Pemeriksaan keterikatan proyek sebelumnya.
            $existingProject = DB::table('construction_project_units')
                ->whereIn('unit_id', $unitIds->all())
                ->lockForUpdate()
                ->first();

            if ($existingProject) {
                throw ValidationException::withMessages([
                    'unit_ids' =>
                        'Terdapat unit yang sudah terikat proyek pembangunan sebelumnya.',
                ]);
            }

            // Perlindungan tambahan untuk RAB historis.
            $existingBudget = Budget::query()
                ->whereIn('unit_id', $unitIds->all())
                ->lockForUpdate()
                ->first();

            if ($existingBudget) {
                throw ValidationException::withMessages([
                    'unit_ids' =>
                        'Terdapat unit yang sudah memiliki RAB sebelumnya.',
                ]);
            }

            // Membuat proyek pembangunan.
            $project = ConstructionProject::create([
                'project_name' => $data['project_name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'created_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            // Menghubungkan seluruh unit dengan proyek.
            $project->units()->attach($unitIds->all());

            // Membuat RAB pertama dalam proyek.
            $budget = Budget::create([
                'project_id' => $project->id,
                'unit_id' => null,
                'created_by' => $actor->id,
                'budget_number' => 'TMP-' . (string) Str::uuid(),
                'revision_number' => 1,
                'status' => 'submitted',
                'is_locked' => false,
                'notes' => $data['notes'] ?? null,
                'total_amount' => '0.00',
            ]);

            $budget->update([
                'budget_number' => sprintf(
                    'RAB-%s-%06d',
                    now()->format('Y'),
                    $budget->id
                ),
            ]);

            $this->audit(
                $actor,
                'budget.created',
                $budget,
                null,
                array_merge(
                    $budget->toArray(),
                    [
                        'project_name' => $project->project_name,
                        'unit_ids' => $unitIds->all(),
                    ]
                )
            );

            return $budget->refresh()->load('project.units');

        }, 3);
    }

    /**
     * Menambahkan komponen anggaran pembangunan.
     */
    public function addDetail(
        User $actor,
        Budget $budget,
        array $data
    ): BudgetDetail
    {
        abort_unless($actor->can('budgets.manage'), 403);

        return DB::transaction(function () use (
            $actor,
            $budget,
            $data
        ): BudgetDetail {

            $budget = Budget::query()
                ->lockForUpdate()
                ->findOrFail($budget->id);

            $this->assertEditable($budget);

            $costType = $data['cost_type'] ?? null;

            if (!array_key_exists(
                $costType ?? '',
                BudgetDetail::COST_TYPES
            )) {
                throw ValidationException::withMessages([
                    'cost_type' => 'Jenis biaya tidak valid.',
                ]);
            }

            // NULL berarti biaya bersama proyek.
            $unitId = isset($data['unit_id'])
                ? (int) $data['unit_id']
                : null;

            // Pastikan proyek tersedia.
            $project = $budget->project;

            if (!$project) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'RAB belum terhubung dengan proyek pembangunan.',
                ]);
            }

            // Jika pembebanan spesifik unit,
            // unit wajib menjadi anggota proyek tersebut.
            if ($unitId !== null) {

                $belongsToProject = $project->units()
                    ->where('units.id', $unitId)
                    ->exists();

                if (!$belongsToProject) {
                    throw ValidationException::withMessages([
                        'unit_id' =>
                            'Unit pembebanan biaya bukan bagian dari proyek pembangunan ini.',
                    ]);
                }
            }

            $materialId = null;
            $itemName = null;
            $unitName = null;
            $unitPrice = null;

            // Harga material otomatis dari master data.
            if ($costType === 'material') {

                $material = Material::query()
                    ->findOrFail($data['material_id']);

                $materialId = $material->id;
                $itemName = $material->name;
                $unitName = $material->unit_name;
                $unitPrice = (string) $material->reference_price;

            } else {

                // Biaya nonmaterial menggunakan estimasi manual.
                $itemName = $data['item_name'];
                $unitName = $data['unit_name'];
                $unitPrice = (string) $data['unit_price'];
            }

            if (DecimalAmount::cents($unitPrice) <= 0) {
                throw ValidationException::withMessages([
                    'unit_price' =>
                        'Harga satuan harus lebih dari nol.',
                ]);
            }

            // Perhitungan menggunakan helper asli.
            $cents = BudgetMath::lineCents(
                (string) $data['quantity'],
                $unitPrice
            );

            if ($cents <= 0) {
                throw ValidationException::withMessages([
                    'quantity' =>
                        'Total komponen harus lebih dari nol.',
                ]);
            }

            $total = DecimalAmount::cents(
                (string) $budget->total_amount
            );

            if ($cents > PHP_INT_MAX - $total) {
                throw ValidationException::withMessages([
                    'quantity' => 'Total anggaran terlalu besar.',
                ]);
            }

            // Batas kapasitas database DECIMAL(18,2).
            if ($total + $cents > 999999999999999999) {
                throw ValidationException::withMessages([
                    'quantity' =>
                        'Total anggaran melebihi kapasitas penyimpanan.',
                ]);
            }

            // Simpan snapshot komponen dan harga anggaran.
            $detail = BudgetDetail::create([
                'budget_id' => $budget->id,
                'unit_id' => $unitId,
                'material_id' => $materialId,
                'cost_type' => $costType,
                'item_name' => $itemName,
                'unit_name' => $unitName,
                'work_component' => $data['work_component'],
                'period' => $data['period'] ?? null,
                'quantity' => $data['quantity'],
                'unit_price' => $unitPrice,
                'total_amount' => DecimalAmount::format($cents),
            ]);

            $budget->update([
                'total_amount' =>
                    DecimalAmount::format($total + $cents),
            ]);

            $this->audit(
                $actor,
                'budget.detail.created',
                $detail,
                null,
                $detail->toArray()
            );

            return $detail->load(['material', 'unit']);

        }, 3);
    }

    /**
     * Menghapus komponen RAB yang belum disetujui.
     */
    public function removeDetail(
        User $actor,
        BudgetDetail $detail
    ): void
    {
        abort_unless($actor->can('budgets.manage'), 403);

        DB::transaction(function () use ($actor, $detail): void {

            $budget = Budget::query()
                ->lockForUpdate()
                ->findOrFail($detail->budget_id);

            $this->assertEditable($budget);

            $detail = BudgetDetail::where(
                'budget_id',
                $budget->id
            )->findOrFail($detail->id);

            $before = $detail->toArray();

            $difference = DecimalAmount::cents(
                (string) $detail->total_amount
            );

            $total = DecimalAmount::cents(
                (string) $budget->total_amount
            );

            $detail->delete();

            $budget->update([
                'total_amount' =>
                    DecimalAmount::format($total - $difference),
            ]);

            $this->audit(
                $actor,
                'budget.detail.deleted',
                $detail,
                $before,
                null
            );

        }, 3);
    }

    /**
     * Kompatibilitas route submit lama.
     * RAB tetap menggunakan status Submitted.
     */
    public function submit(
        User $actor,
        Budget $budget
    ): Budget
    {
        abort_unless($actor->can('budgets.manage'), 403);

        return DB::transaction(function () use (
            $actor,
            $budget
        ): Budget {

            $budget = Budget::query()
                ->lockForUpdate()
                ->findOrFail($budget->id);

            $this->assertEditable($budget);

            if (
                !$budget->details()->exists()
                ||
                DecimalAmount::cents(
                    (string) $budget->total_amount
                ) <= 0
            ) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'RAB harus memiliki komponen dan total positif.',
                ]);
            }

            return $budget;

        }, 3);
    }

    /**
     * Persetujuan RAB oleh Owner.
     */
    public function approve(
        User $actor,
        Budget $budget
    ): Budget
    {
        abort_unless($actor->hasRole('Owner'), 403);

        return DB::transaction(function () use (
            $actor,
            $budget
        ): Budget {

            $budget = Budget::query()
                ->lockForUpdate()
                ->findOrFail($budget->id);

            if (
                $budget->status !== 'submitted'
                ||
                $budget->is_locked
            ) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'Hanya RAB submitted yang belum terkunci dapat disetujui.',
                ]);
            }

            if (
                !$budget->details()->exists()
                ||
                DecimalAmount::cents(
                    (string) $budget->total_amount
                ) <= 0
            ) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'RAB wajib memiliki rincian komponen dan nilai positif sebelum disetujui.',
                ]);
            }

            if (!$budget->project?->units()->exists()) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'RAB wajib memiliki proyek dan unit pembangunan.',
                ]);
            }

            $old = $budget->toArray();

            $budget->update([
                'status' => 'approved',
                'is_locked' => true,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            $this->audit(
                $actor,
                'budget.approved',
                $budget,
                $old,
                $budget->toArray()
            );

            // Persetujuan RAB tidak menghasilkan jurnal.
            return $budget->refresh();

        }, 3);
    }

    /**
     * Membuat revisi RAB dalam proyek yang sama.
     */
    public function revise(
        User $actor,
        Budget $approved
    ): Budget
    {
        abort_unless($actor->can('budgets.manage'), 403);

        return DB::transaction(function () use (
            $actor,
            $approved
        ): Budget {

            if (!$approved->project_id) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'RAB belum terhubung dengan proyek pembangunan.',
                ]);
            }

            $project = ConstructionProject::query()
                ->lockForUpdate()
                ->findOrFail($approved->project_id);

            $original = Budget::query()
                ->where('project_id', $project->id)
                ->lockForUpdate()
                ->findOrFail($approved->id);

            if (
                $original->status !== 'approved'
                ||
                !$original->is_locked
            ) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'Revisi hanya dapat berasal dari RAB yang telah disetujui.',
                ]);
            }

            $latestApproved = Budget::query()
                ->where('project_id', $project->id)
                ->where('status', 'approved')
                ->orderByDesc('revision_number')
                ->first();

            if ($latestApproved?->id !== $original->id) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'Revisi harus berasal dari RAB approved terbaru.',
                ]);
            }

            if (
                Budget::query()
                    ->where('project_id', $project->id)
                    ->whereIn('status', ['draft', 'submitted'])
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'budget' =>
                        'Selesaikan revisi RAB yang masih tersedia sebelum membuat revisi baru.',
                ]);
            }

            $revision = (int) Budget::query()
                ->where('project_id', $project->id)
                ->max('revision_number') + 1;

            $new = Budget::create([
                'project_id' => $project->id,
                'unit_id' => null,
                'created_by' => $actor->id,
                'budget_number' => 'TMP-' . (string) Str::uuid(),
                'revision_number' => $revision,
                'status' => 'submitted',
                'is_locked' => false,
                'notes' => 'Revisi dari ' . $original->budget_number,
                'total_amount' => $original->total_amount,
            ]);

            $new->update([
                'budget_number' => sprintf(
                    'RAB-%s-%06d',
                    now()->format('Y'),
                    $new->id
                ),
            ]);

            // Salin seluruh snapshot komponen anggaran.
            foreach ($original->details as $detail) {

                BudgetDetail::create([
                    'budget_id' => $new->id,
                    'unit_id' => $detail->unit_id,
                    'material_id' => $detail->material_id,
                    'cost_type' => $detail->cost_type,
                    'item_name' => $detail->item_name,
                    'unit_name' => $detail->unit_name,
                    'work_component' => $detail->work_component,
                    'period' => $detail->period,
                    'quantity' => $detail->quantity,
                    'unit_price' => $detail->unit_price,
                    'total_amount' => $detail->total_amount,
                ]);
            }

            $this->audit(
                $actor,
                'budget.revised',
                $new,
                null,
                [
                    'original_id' => $original->id,
                    'project_id' => $project->id,
                    'revision_number' => $revision,
                ]
            );

            return $new->load([
                'project.units',
                'details',
            ]);

        }, 3);
    }

    /**
     * Memastikan RAB masih dapat diedit.
     */
    public function assertEditable(Budget $budget): void
    {
        if (
            $budget->is_locked
            ||
            $budget->status !== 'submitted'
        ) {
            throw ValidationException::withMessages([
                'budget' =>
                    'Hanya RAB Submitted yang belum disetujui dapat diedit.',
            ]);
        }
    }

    /**
     * Audit log perubahan data RAB.
     */
    private function audit(
        User $actor,
        string $action,
        object $entity,
        ?array $old,
        ?array $new
    ): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'entity_type' => $entity::class,
            'entity_id' => $entity->id,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}