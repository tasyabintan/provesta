<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\Material;
use App\Models\Unit;
use App\Models\User;
use App\Support\BudgetMath;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BudgetService
{
    public function create(User $actor, array $data): Budget
    {
        return DB::transaction(function () use ($actor, $data): Budget {
            Unit::query()->lockForUpdate()->findOrFail($data['unit_id']);
            $revision = (int) Budget::where('unit_id', $data['unit_id'])->max('revision_number') + 1;
            $budget = Budget::create([
                'unit_id' => $data['unit_id'], 'created_by' => $actor->id,
                'budget_number' => 'TMP-'.(string) \Illuminate\Support\Str::uuid(),
                'revision_number' => $revision, 'status' => 'submitted',
                'is_locked' => false, 'notes' => $data['notes'] ?? null, 'total_amount' => '0.00',
            ]);
            $budget->update(['budget_number' => sprintf('RAB-%s-%06d', now()->format('Y'), $budget->id)]);
            $this->audit($actor, 'budget.created', $budget, null, $budget->toArray());
            return $budget->refresh();
        }, 3);
    }

    public function addDetail(User $actor, Budget $budget, array $data): BudgetDetail
    {
        return DB::transaction(function () use ($actor, $budget, $data): BudgetDetail {
            $budget = Budget::query()->lockForUpdate()->findOrFail($budget->id);
            $this->assertEditable($budget);
            Material::findOrFail($data['material_id']);
            $cents = BudgetMath::lineCents((string) $data['quantity'], (string) $data['unit_price']);
            if ($cents === 0) {
                throw ValidationException::withMessages(['quantity' => 'Total komponen harus lebih dari nol.']);
            }
            $total = DecimalAmount::cents((string) $budget->total_amount);
            if ($cents > PHP_INT_MAX - $total) {
                throw ValidationException::withMessages(['quantity' => 'Total anggaran terlalu besar.']);
            }
            $detail = BudgetDetail::create([
                'budget_id' => $budget->id, 'material_id' => $data['material_id'],
                'work_component' => $data['work_component'], 'period' => $data['period'] ?? null,
                'quantity' => $data['quantity'], 'unit_price' => $data['unit_price'],
                'total_amount' => DecimalAmount::format($cents),
            ]);
            $budget->update(['total_amount' => DecimalAmount::format($total + $cents)]);
            $this->audit($actor, 'budget.detail.created', $detail, null, $detail->toArray());
            return $detail;
        }, 3);
    }

    public function removeDetail(User $actor, BudgetDetail $detail): void
    {
        DB::transaction(function () use ($actor, $detail): void {
            $budget = Budget::query()->lockForUpdate()->findOrFail($detail->budget_id);
            $this->assertEditable($budget);
            $detail = BudgetDetail::where('budget_id', $budget->id)->findOrFail($detail->id);
            $before = $detail->toArray();
            $difference = DecimalAmount::cents((string) $detail->total_amount);
            $total = DecimalAmount::cents((string) $budget->total_amount);
            $detail->delete();
            $budget->update(['total_amount' => DecimalAmount::format($total - $difference)]);
            $this->audit($actor, 'budget.detail.deleted', $detail, $before, null);
        }, 3);
    }

    // Kompatibilitas untuk route/API submit lama: tidak ada lagi perubahan status.
    // Draft dan Submitted kini digabung menjadi Submitted yang tetap dapat diedit.
    public function submit(User $actor, Budget $budget): Budget
    {
        return DB::transaction(function () use ($actor, $budget): Budget {
            $budget = Budget::query()->lockForUpdate()->findOrFail($budget->id);
            $this->assertEditable($budget);
            if (!$budget->details()->exists() || DecimalAmount::cents((string) $budget->total_amount) <= 0) {
                throw ValidationException::withMessages(['budget' => 'RAB harus memiliki komponen dan total positif.']);
            }
            return $budget;
        }, 3);
    }

    public function approve(User $actor, Budget $budget): Budget
    {
        // Defense in depth: also protects the older /management API endpoint.
        abort_unless($actor->hasRole('Owner'), 403);
        return DB::transaction(function () use ($actor, $budget): Budget {
            $budget = Budget::query()->lockForUpdate()->findOrFail($budget->id);
            if ($budget->status !== 'submitted' || $budget->is_locked) {
                throw ValidationException::withMessages(['budget' => 'Hanya RAB submitted yang belum terkunci dapat disetujui.']);
            }
            if (!$budget->details()->exists() || DecimalAmount::cents((string) $budget->total_amount) <= 0) {
                throw ValidationException::withMessages(['budget' => 'RAB wajib memiliki rincian komponen dan nilai positif sebelum disetujui.']);
            }
            $old = $budget->toArray();
            $budget->update(['status' => 'approved', 'is_locked' => true, 'approved_by' => $actor->id, 'approved_at' => now()]);
            $this->audit($actor, 'budget.approved', $budget, $old, $budget->toArray());
            return $budget;
        }, 3);
    }

    public function revise(User $actor, Budget $approved): Budget
    {
        return DB::transaction(function () use ($actor, $approved): Budget {
            $unit = Unit::query()->lockForUpdate()->findOrFail($approved->unit_id);
            $original = Budget::query()->where('unit_id', $unit->id)->findOrFail($approved->id);
            if ($original->status !== 'approved' || !$original->is_locked) {
                throw ValidationException::withMessages(['budget' => 'Revisi hanya dapat berasal dari RAB yang telah disetujui.']);
            }
            if (Budget::where('unit_id', $unit->id)->where('status', 'submitted')->exists()) {
                throw ValidationException::withMessages(['budget' => 'Selesaikan RAB draft/submitted yang ada sebelum revisi.']);
            }
            $revision = (int) Budget::where('unit_id', $unit->id)->max('revision_number') + 1;
            $new = Budget::create([
                'unit_id' => $unit->id, 'created_by' => $actor->id,
                'budget_number' => 'TMP-'.(string) \Illuminate\Support\Str::uuid(),
                'revision_number' => $revision, 'status' => 'submitted', 'is_locked' => false,
                'notes' => 'Revisi dari '.$original->budget_number,
                'total_amount' => $original->total_amount,
            ]);
            $new->update(['budget_number' => sprintf('RAB-%s-%06d', now()->format('Y'), $new->id)]);
            foreach ($original->details as $detail) {
                BudgetDetail::create([
                    'budget_id' => $new->id, 'material_id' => $detail->material_id,
                    'work_component' => $detail->work_component, 'period' => $detail->period,
                    'quantity' => $detail->quantity, 'unit_price' => $detail->unit_price,
                    'total_amount' => $detail->total_amount,
                ]);
            }
            $this->audit($actor, 'budget.revised', $new, null, ['original_id' => $original->id, 'revision_number' => $revision]);
            return $new->load('details');
        }, 3);
    }

    public function assertEditable(Budget $budget): void
    {
        if ($budget->is_locked || $budget->status !== 'submitted') {
            throw ValidationException::withMessages(['budget' => 'Hanya RAB Submitted yang belum disetujui dapat diedit.']);
        }
    }

    private function audit(User $actor, string $action, object $entity, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'user_id' => $actor->id, 'action' => $action,
            'entity_type' => $entity::class, 'entity_id' => $entity->id,
            'old_values' => $old, 'new_values' => $new,
        ]);
    }
}
