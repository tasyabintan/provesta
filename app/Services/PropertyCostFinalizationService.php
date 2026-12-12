<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\ConstructionProject;
use App\Models\CostRealization;
use App\Models\Journal;
use App\Models\PropertyCostAllocation;
use App\Models\Unit;
use App\Models\User;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PropertyCostFinalizationService
{
    public function __construct(
        private PropertyCostService $costService,
        private PropertyCostAllocationService $allocationService
    ) {}

    public function finalize(
        User $actor,
        Unit $unit,
        string $date,
        string $reference,
        bool $confirmed
    ): Journal {

        abort_unless(
            $actor->hasRole('Departemen Accounting')
            && $actor->can('units.manage'),
            403
        );

        validator([
            'date' => $date,
            'reference' => $reference,
            'confirmed' => $confirmed,
        ], [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reference' => ['required', 'string', 'max:255'],
            'confirmed' => ['accepted'],
        ])->validate();

        return DB::transaction(function () use (
            $actor, $unit, $date, $reference
        ): Journal {

            $projectIds = $unit->constructionProjects()
                ->pluck('construction_projects.id');

            if ($projectIds->count() !== 1) {
                $this->fail('Unit harus terhubung dengan satu proyek pembangunan.');
            }

            $project = ConstructionProject::query()
                ->lockForUpdate()
                ->findOrFail($projectIds->first());

            $budgets = Budget::query()
                ->where('project_id', $project->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $approved = $budgets->where('status', 'approved')
                ->where('is_locked', true)
                ->sortByDesc('revision_number')
                ->first();

            if (!$approved) {
                $this->fail('Proyek belum memiliki RAB yang disetujui.');
            }

            $unitIds = DB::table('construction_project_units')
                ->where('project_id', $project->id)
                ->orderBy('unit_id')
                ->lockForUpdate()
                ->pluck('unit_id');

            $units = Unit::query()
                ->whereIn('id', $unitIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $current = $units->firstWhere('id', $unit->id);

            if (!$current || $units->count() !== $unitIds->count()) {
                $this->fail('Keanggotaan unit proyek tidak valid.');
            }

            if (
                $current->final_cost !== null
                || $current->cost_finalized_at !== null
                || $current->cost_finalized_by !== null
                || $current->status === 'sold'
            ) {
                $this->fail('Biaya unit sudah terkunci.');
            }

            if (!in_array(
                $current->construction_status,
                ['in_progress', 'completed'],
                true
            )) {
                $this->fail('Status pembangunan belum memenuhi syarat.');
            }

            if ($current->bookings()
                ->where(function ($q) {
                    $q->whereNotNull('handover_date')
                      ->orWhereNotNull('revenue_recognized_at');
                })->exists()) {
                $this->fail('Unit sudah memiliki pengakuan pendapatan atau serah terima.');
            }

            if (Journal::query()
                ->where('source_type', Unit::class)
                ->where('source_id', $current->id)
                ->exists()) {
                $this->fail('Jurnal penyelesaian unit sudah tersedia.');
            }

            // Pastikan seluruh biaya proyek mempunyai
            // sumber dan pembebanan yang dapat ditelusuri.

            $realizations = CostRealization::query()
                ->with('details')
                ->whereIn('budget_id', $budgets->pluck('id'))
                ->get();

            foreach ($realizations as $realization) {

                if ($realization->details->isEmpty()) {
                    $this->fail('Terdapat realisasi tanpa rincian biaya.');
                }

                foreach ($realization->details as $detail) {

                    if (
                        $detail->unit_id !== null
                        && !$unitIds->contains($detail->unit_id)
                    ) {
                        $this->fail('Pembebanan biaya proyek tidak valid.');
                    }

                    if (!array_key_exists(
                        $detail->cost_type,
                        \App\Models\BudgetDetail::COST_TYPES
                    )) {
                        $this->fail('Kategori biaya tidak valid.');
                    }
                }
            }

            // Seluruh anggota diperiksa agar biaya bersama
            // tidak berasal dari realisasi yang belum sah.

            foreach ($units as $member) {

                $memberSummary = $this->costService->summarize($member);

                if (
                    $memberSummary['has_unposted_realizations']
                    || $memberSummary['has_invalid_realizations']
                ) {
                    $this->fail(
                        'Masih ada realisasi proyek yang belum direkonsiliasi atau jurnalnya tidak valid.'
                    );
                }
            }

            $summary = $this->costService->summarize($current);

            foreach (array_merge(
                $summary['direct_details'],
                $summary['shared_details']
            ) as $detail) {

                if (
                    !$detail['journal_valid']
                    || !$detail['realization_date']
                    || $detail['realization_date'] > $date
                ) {
                    $this->fail(
                        'Tanggal penyelesaian mendahului biaya aktual atau jurnal biaya belum valid.'
                    );
                }
            }

            $direct = $summary['direct_cost_cents'];
            $shared = $summary['shared_project_cost_cents'];

            $allocated = 0;
            $allocatedLand = 0;
            $allocations = collect();

            $sharedLand = 0;

            foreach ($summary['shared_details'] as $detail) {

                if ($detail['cost_type'] === 'land_acquisition') {
                    $sharedLand += $detail['amount_cents'];
                }
            }

            if ($units->count() === 1) {

                $allocated = $shared;
                $allocatedLand = $sharedLand;

            } elseif ($shared > 0) {

                $allocations = PropertyCostAllocation::query()
                    ->forProject($project->id)
                    ->orderBy('unit_id')
                    ->lockForUpdate()
                    ->get();

                $actualIds = $allocations->pluck('unit_id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()->values()->all();

                $expectedIds = $unitIds
                    ->map(fn ($id) => (int) $id)
                    ->sort()->values()->all();

                if ($actualIds !== $expectedIds) {
                    $this->fail('Alokasi belum mencakup seluruh anggota proyek.');
                }

                $points = [];

                foreach ($allocations as $allocation) {

                    if (!$allocation->is_approved) {
                        $this->fail('Alokasi biaya bersama belum disetujui Owner.');
                    }

                    $points[$allocation->unit_id] =
                        $allocation->allocation_basis_points;
                }

                $amounts = $this->allocationService->calculate(
                    $shared, $points
                );

                $landAmounts = $this->allocationService->calculate(
                    $sharedLand, $points
                );

                $allocated = $amounts[$current->id];
                $allocatedLand = $landAmounts[$current->id];

                foreach ($allocations as $allocation) {

                    $amount = $amounts[$allocation->unit_id];

                    if ($allocation->finalized_at !== null) {

                        if (
                            !$allocation->is_finalized
                            || DecimalAmount::cents(
                                (string) $allocation->shared_cost_snapshot
                            ) !== $shared
                            || DecimalAmount::cents(
                                (string) $allocation->allocated_amount
                            ) !== $amount
                        ) {
                            $this->fail('Snapshot alokasi biaya tidak konsisten.');
                        }

                        continue;
                    }

                    $allocation->forceFill([
                        'allocated_amount' => DecimalAmount::format($amount),
                        'shared_cost_snapshot' => DecimalAmount::format($shared),
                        'finalized_at' => now(),
                    ])->save();
                }
            }

            $land = ($summary['category_costs']['land_acquisition'] ?? 0)
                + $allocatedLand;

            if ($land <= 0) {
                $this->fail(
                    'Biaya perolehan tanah belum tercatat. Lengkapi biaya tanah atau rekonsiliasi saldo awal terlebih dahulu.'
                );
            }

            if ($allocated > 999999999999999999 - $direct) {
                $this->fail('Total biaya perolehan melebihi batas nominal.');
            }

            $total = $direct + $allocated;

            if ($total <= 0) {
                $this->fail('Biaya perolehan aktual belum tersedia.');
            }

            $amount = DecimalAmount::format($total);

            $wip = Account::query()
                ->where('code', '1104')
                ->where('type', 'asset')
                ->where('is_active', true)
                ->first();

            $finished = Account::query()
                ->where('code', '1105')
                ->where('type', 'asset')
                ->where('is_active', true)
                ->first();

            if (!$wip || !$finished) {
                $this->fail('Akun persediaan properti belum tersedia.');
            }

            $journal = Journal::create([
                'journal_number' => 'TMP-'.Str::uuid(),
                'journal_date' => $date,
                'source_type' => Unit::class,
                'source_id' => $current->id,
                'status' => 'posted',
                'description' => 'Penyelesaian pembangunan '.$current->code,
                'created_by' => $actor->id,
                'posted_at' => now(),
            ]);

            $journal->update([
                'journal_number' => sprintf(
                    'JRN-%s-%06d',
                    substr($date, 0, 4),
                    $journal->id
                ),
            ]);

            $journal->details()->create([
                'account_id' => $finished->id,
                'debit' => $amount,
                'credit' => '0.00',
                'description' => 'Persediaan properti siap jual',
            ]);

            $journal->details()->create([
                'account_id' => $wip->id,
                'debit' => '0.00',
                'credit' => $amount,
                'description' => 'Pemindahan biaya pembangunan',
            ]);

            $old = $current->toArray();

            $current->forceFill([
                'construction_status' => 'completed',
                'construction_completed_date' => $date,
                'completion_reference' => trim($reference),
                'final_cost' => $amount,
                'cost_finalized_at' => now(),
                'cost_finalized_by' => $actor->id,
            ])->save();

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'property_cost.finalized',
                'entity_type' => Unit::class,
                'entity_id' => $current->id,
                'old_values' => $old,
                'new_values' => [
                    'final_cost' => $amount,
                    'direct_cost' => DecimalAmount::format($direct),
                    'allocated_cost' => DecimalAmount::format($allocated),
                    'land_cost' => DecimalAmount::format($land),
                    'completion_date' => $date,
                    'reference' => $reference,
                    'cost_confirmed' => true,
                    'journal_id' => $journal->id,
                ],
            ]);

            return $journal->load('details.account');

        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'final_cost' => $message,
        ]);
    }
}