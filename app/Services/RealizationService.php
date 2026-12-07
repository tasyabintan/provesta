<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\CostRealization;
use App\Models\CostRealizationDetail;
use App\Models\Unit;
use App\Models\User;
use App\Support\BudgetMath;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RealizationService
{
    public function record(User $actor, array $data): CostRealization
    {
        return DB::transaction(function () use ($actor, $data): CostRealization {
            $budget = Budget::query()->lockForUpdate()->findOrFail($data['budget_id']);
            if ($budget->status !== 'approved' || !$budget->is_locked) {
                throw ValidationException::withMessages(['budget_id' => 'Realisasi hanya untuk RAB yang sudah disetujui.']);
            }
            Unit::findOrFail($budget->unit_id);
            $mapped = [];
            foreach ($data['details'] as $line) {
                $detail = BudgetDetail::query()->where('budget_id', $budget->id)->findOrFail($line['budget_detail_id']);
                $amount = BudgetMath::lineCents((string) $line['quantity'], (string) $line['unit_price']);
                if ($amount <= 0) {
                    throw ValidationException::withMessages(['details' => 'Nominal realisasi harus lebih dari nol.']);
                }
                $mapped[] = [
                    'budget_detail_id' => $detail->id, 'material_id' => $detail->material_id,
                    'quantity' => $line['quantity'], 'unit_price' => $line['unit_price'],
                    'total_amount' => DecimalAmount::format($amount),
                ];
            }
            $total = BudgetMath::sumCents($mapped);
            $realization = CostRealization::create([
                'unit_id' => $budget->unit_id, 'budget_id' => $budget->id,
                'recorded_by' => $actor->id,
                'realization_number' => 'TMP-'.Str::uuid(),
                'realization_date' => $data['realization_date'],
                'total_amount' => DecimalAmount::format($total),
                'notes' => $data['notes'] ?? null,
            ]);
            $realization->update(['realization_number' => sprintf('REAL-%s-%06d', now()->format('Y'), $realization->id)]);
            foreach ($mapped as $line) {
                $realization->details()->create($line);
            }
            AuditLog::create([
                'user_id' => $actor->id, 'action' => 'realization.recorded',
                'entity_type' => CostRealization::class, 'entity_id' => $realization->id,
                'old_values' => null, 'new_values' => ['budget_id' => $budget->id, 'total_amount' => $realization->total_amount],
            ]);
            return $realization->load('details');
        }, 3);
    }
}
