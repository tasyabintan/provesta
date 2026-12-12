<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\ConstructionProject;
use App\Models\Unit;
use App\Support\BudgetMath;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseBudgetService
{
    public function availableBudgets()
    {
        return Budget::query()
            ->whereNotNull('project_id')
            ->where('status', 'approved')
            ->where('is_locked', true)
            ->with(['project.units', 'details'])
            ->orderByDesc('revision_number')
            ->orderByDesc('id')
            ->get()
            ->unique('project_id')
            ->filter(fn ($budget) =>
                $budget->project?->units->contains(
                    fn ($unit) =>
                        in_array($unit->construction_status, [
                            'not_started',
                            'in_progress',
                        ], true)
                        && $unit->status !== 'sold'
                        && $unit->cost_finalized_at === null
                )
            )->values();
    }

    public function lockBudget(array $data): Budget
    {
        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException(
                'Validasi pembelian memerlukan transaksi database.'
            );
        }

        $budget = Budget::find($data['budget_id'] ?? null);

        if (!$budget || !$budget->project_id) {
            $this->fail('budget_id', 'Pilih RAB pembangunan.');
        }

        $project = ConstructionProject::query()
            ->lockForUpdate()
            ->findOrFail($budget->project_id);

        $budget = Budget::query()
            ->lockForUpdate()
            ->findOrFail($budget->id);

        $latest = Budget::query()
            ->where('project_id', $project->id)
            ->where('status', 'approved')
            ->where('is_locked', true)
            ->orderByDesc('revision_number')
            ->first();

        if (!$latest || $latest->id !== $budget->id) {
            $this->fail(
                'budget_id',
                'Gunakan RAB approved terbaru.'
            );
        }

        $unitIds = DB::table('construction_project_units')
            ->where('project_id', $project->id)
            ->pluck('unit_id');

        $units = Unit::whereIn('id', $unitIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if (!$units->contains(fn ($unit) =>
            in_array($unit->construction_status, [
                'not_started',
                'in_progress',
            ], true)
            && $unit->status !== 'sold'
            && $unit->cost_finalized_at === null
        )) {
            $this->fail(
                'budget_id',
                'Proyek tidak memiliki unit aktif untuk pembangunan.'
            );
        }

        return $budget;
    }

    public function classify(
        Budget $budget,
        array $item,
        int $index,
        int $actualCents
    ): array {
        $rows = $budget->details()
            ->where('cost_type', 'material')
            ->where('material_id', $item['material_id'])
            ->get();

        $budgeted = $rows->isNotEmpty();

        $reason = trim(
            (string) ($item['additional_reason'] ?? '')
        );

        if (mb_strlen($reason) > 2000) {
            $this->fail(
                "items.$index.additional_reason",
                'Alasan maksimal 2000 karakter.'
            );
        }

        if (!$budgeted) {
            $this->fail(
                "items.$index.material_id",
                'Material tidak terdaftar dalam RAB terpilih.'
            );
        }

        $quantity = $rows->sum(
            fn ($row) => (float) $row->quantity
        );

        $amount = $rows->sum(
            fn ($row) => (float) $row->total_amount
        );

        if ($quantity <= 0) {
            $this->fail(
                "items.$index.material_id",
                'Kuantitas acuan RAB tidak valid.'
            );
        }

        // Harga acuan rata-rata tertimbang.
        // Nilai ini bersifat informasi anggaran,
        // bukan nominal jurnal akuntansi.

        $referencePrice = number_format(
            $amount / $quantity,
            2,
            '.',
            ''
        );

        $expectedCents = BudgetMath::lineCents(
            (string) $item['quantity'],
            $referencePrice
        );

        return [
            'budget_status' => 'budgeted',
            'additional_reason' => $reason ?: null,
            'budget_quantity' => number_format(
                $quantity, 3, '.', ''
            ),
            'budget_amount' => number_format(
                $amount, 2, '.', ''
            ),
            'price_variance' =>
                ($actualCents < $expectedCents ? '-' : '')
                .DecimalAmount::format(
                    abs($actualCents - $expectedCents)
                ),
        ];
    }

    public function cumulativeSummary(Budget $budget): array
    {
        $planned = $budget->details()
            ->where('cost_type', 'material')
            ->get()
            ->groupBy('material_id');

        $purchased = \App\Models\MaterialPurchaseDetail::query()
            ->whereHas('materialPurchase.budget', fn ($query) =>
                $query->where('project_id', $budget->project_id)
            )
            ->get()
            ->groupBy('material_id');

        $result = [];

        foreach ($planned as $materialId => $rows) {

            $actual = $purchased->get($materialId, collect());

            $budgetQuantity = $rows->sum('quantity');
            $budgetAmount = $rows->sum('total_amount');

            $actualQuantity = $actual->sum('quantity');
            $actualAmount = $actual->sum('total_amount');

            $referencePrice = $budgetQuantity > 0
                ? $budgetAmount / $budgetQuantity
                : 0;

            $expectedAmount = round(
                $actualQuantity * $referencePrice,
                2
            );

            $result[] = [
                'material_id' => $materialId,
                'name' => $rows->first()->item_name,
                'unit' => $rows->first()->unit_name,
                'budget_quantity' => $budgetQuantity,
                'purchased_quantity' => $actualQuantity,
                'remaining_quantity' => round(
                    $budgetQuantity - $actualQuantity, 3
                ),
                'budget_amount' => $budgetAmount,
                'purchased_amount' => $actualAmount,
                'remaining_amount' => round(
                    $budgetAmount - $actualAmount, 2
                ),
                'price_variance' => round(
                    $actualAmount - $expectedAmount, 2
                ),
            ];
        }

        return $result;
    }

    private function fail(
        string $field,
        string $message
    ): never {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}