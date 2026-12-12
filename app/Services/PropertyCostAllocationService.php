<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ConstructionProject;
use App\Models\PropertyCostAllocation;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PropertyCostAllocationService
{
    private const TOTAL_BASIS_POINTS = 10000;

    private const MAX_CENTS = 999999999999999999;

    /*
    |--------------------------------------------------------------------------
    | SIMPAN RANCANGAN ALOKASI
    |--------------------------------------------------------------------------
    */

    public function saveDraft(
        User $actor,
        ConstructionProject $project,
        array $allocations,
        string $basis,
        string $reference,
        ?string $notes = null
    ): array {

        abort_unless(
            $actor->hasRole('Departemen Accounting')
                && $actor->can('realizations.manage'),
            403
        );

        return DB::transaction(function () use (
            $actor,
            $project,
            $allocations,
            $basis,
            $reference,
            $notes
        ): array {

            $project = ConstructionProject::query()
                ->lockForUpdate()
                ->findOrFail($project->id);

            $units = $this->lockProjectUnits($project);

            $this->assertUnitsMutable($units);

            $basis = trim($basis);
            $reference = trim($reference);

            if (
                $basis === ''
                || mb_strlen($basis) > 255
                || $reference === ''
                || mb_strlen($reference) > 255
                || mb_strlen($notes ?? '') > 5000
            ) {

                $this->fail(
                    'Dasar alokasi, referensi atau catatan tidak valid.'
                );
            }

            $existing = PropertyCostAllocation::query()
                ->forProject($project->id)
                ->lockForUpdate()
                ->get();

            foreach ($existing as $allocation) {

                if ($allocation->finalized_at !== null) {

                    $this->fail(
                        'Alokasi biaya yang sudah difinalisasi tidak dapat diubah.'
                    );
                }

                if (
                    $allocation->approved_at !== null
                    || $allocation->approved_by !== null
                ) {

                    $this->fail(
                        'Alokasi yang sudah disetujui tidak dapat diedit langsung.'
                    );
                }
            }

            $normalized = $this->normalizeAllocations(
                $units,
                $allocations
            );

            $oldValues = $existing->toArray();

            PropertyCostAllocation::query()
                ->forProject($project->id)
                ->delete();

            $results = [];

            foreach ($normalized as $unitId => $points) {

                $allocation = PropertyCostAllocation::create([
                    'project_id' => $project->id,
                    'unit_id' => $unitId,
                    'allocation_basis_points' => $points,
                    'allocation_basis' => $basis,
                    'reference_number' => $reference,
                    'notes' => $notes,
                    'created_by' => $actor->id,
                ]);

                $results[] = $allocation->toArray();
            }

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'property_cost_allocation.saved',
                'entity_type' => ConstructionProject::class,
                'entity_id' => $project->id,
                'old_values' => $oldValues,
                'new_values' => $results,
            ]);

            return $results;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | PERSETUJUAN OWNER
    |--------------------------------------------------------------------------
    */

    public function approve(
        User $actor,
        ConstructionProject $project
    ): array {

        abort_unless(
            $actor->hasRole('Owner'),
            403
        );

        return DB::transaction(function () use (
            $actor,
            $project
        ): array {

            $project = ConstructionProject::query()
                ->lockForUpdate()
                ->findOrFail($project->id);

            $units = $this->lockProjectUnits($project);

            $this->assertUnitsMutable($units);

            $allocations = PropertyCostAllocation::query()
                ->forProject($project->id)
                ->orderBy('unit_id')
                ->lockForUpdate()
                ->get();

            $points = [];

            foreach ($allocations as $allocation) {

                if (
                    $allocation->approved_at !== null
                    || $allocation->approved_by !== null
                    || $allocation->finalized_at !== null
                ) {

                    $this->fail(
                        'Alokasi sudah pernah disetujui atau difinalisasi.'
                    );
                }

                $points[$allocation->unit_id] =
                    $allocation->allocation_basis_points;
            }

            $this->normalizeAllocations(
                $units,
                $points
            );

            $oldValues = $allocations->toArray();

            foreach ($allocations as $allocation) {

                $allocation->forceFill([
                    'approved_by' => $actor->id,
                    'approved_at' => now(),
                ])->save();
            }

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'property_cost_allocation.approved',
                'entity_type' => ConstructionProject::class,
                'entity_id' => $project->id,
                'old_values' => $oldValues,
                'new_values' => $allocations->toArray(),
            ]);

            return $allocations->toArray();

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMULASI PEMBAGIAN BIAYA
    |--------------------------------------------------------------------------
    |
    | Metode ini hanya menghitung nominal.
    | Tidak membuat jurnal atau mengubah database.
    |
    */

    public function calculate(
        int $sharedCents,
        array $basisPoints
    ): array {

        if (
            $sharedCents < 0
            || $sharedCents > self::MAX_CENTS
        ) {

            $this->fail(
                'Nominal biaya bersama tidak valid.'
            );
        }

        if (empty($basisPoints)) {

            $this->fail(
                'Daftar alokasi tidak boleh kosong.'
            );
        }

        $totalPoints = 0;

        foreach ($basisPoints as $unitId => $points) {

            if (
                !is_int($unitId)
                || $unitId <= 0
                || !is_int($points)
                || $points <= 0
                || $points > self::TOTAL_BASIS_POINTS
            ) {

                $this->fail(
                    'Proporsi alokasi tidak valid.'
                );
            }

            $totalPoints += $points;

            if ($totalPoints > self::TOTAL_BASIS_POINTS) {

                $this->fail(
                    'Total proporsi melebihi 100%.'
                );
            }
        }

        if ($totalPoints !== self::TOTAL_BASIS_POINTS) {

            $this->fail(
                'Total proporsi alokasi harus tepat 100%.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | PEMBAGIAN PRESISI TANPA INTEGER OVERFLOW
        |--------------------------------------------------------------------------
        */

        $quotient = intdiv(
            $sharedCents,
            self::TOTAL_BASIS_POINTS
        );

        $remainder =
            $sharedCents % self::TOTAL_BASIS_POINTS;

        $results = [];
        $remainders = [];
        $allocated = 0;

        ksort($basisPoints, SORT_NUMERIC);

        foreach ($basisPoints as $unitId => $points) {

            $fraction = $remainder * $points;

            $amount =
                ($quotient * $points)
                + intdiv(
                    $fraction,
                    self::TOTAL_BASIS_POINTS
                );

            $results[$unitId] = $amount;

            $remainders[] = [
                'unit_id' => $unitId,
                'remainder' =>
                    $fraction % self::TOTAL_BASIS_POINTS,
            ];

            $allocated += $amount;
        }

        /*
        |--------------------------------------------------------------------------
        | DISTRIBUSI SELISIH PEMBULATAN
        |--------------------------------------------------------------------------
        |
        | Largest remainder method.
        | Jika sisa sama, unit dengan ID terkecil didahulukan.
        |
        */

        usort(
            $remainders,
            function ($a, $b) {

                return
                    ($b['remainder'] <=> $a['remainder'])
                    ?: ($a['unit_id'] <=> $b['unit_id']);
            }
        );

        $remaining =
            $sharedCents - $allocated;

        for ($i = 0; $i < $remaining; $i++) {

            $unitId = $remainders[$i]['unit_id'];

            $results[$unitId]++;
        }

        if (array_sum($results) !== $sharedCents) {

            $this->fail(
                'Total alokasi tidak sama dengan biaya bersama.'
            );
        }

        return $results;
    }

    /*
    |--------------------------------------------------------------------------
    | AMBIL DAN KUNCI ANGGOTA PROYEK
    |--------------------------------------------------------------------------
    */

    private function lockProjectUnits(
        ConstructionProject $project
    ) {

        $unitIds = DB::table('construction_project_units')
            ->where('project_id', $project->id)
            ->orderBy('unit_id')
            ->lockForUpdate()
            ->pluck('unit_id');

        if ($unitIds->isEmpty()) {

            $this->fail(
                'Proyek belum memiliki unit properti.'
            );
        }

        $units = Unit::query()
            ->whereIn('id', $unitIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($units->count() !== $unitIds->count()) {

            $this->fail(
                'Terdapat unit proyek yang tidak aktif atau tidak ditemukan.'
            );
        }

        return $units;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI PENGUNCIAN BIAYA
    |--------------------------------------------------------------------------
    */

    private function assertUnitsMutable(\Illuminate\Database\Eloquent\Collection $units): void
    {
        foreach ($units as $unit) {

            if (
                $unit->cost_finalized_at !== null
                || $unit->final_cost !== null
                || $unit->cost_finalized_by !== null
                || $unit->status === 'sold'
                || $unit->bookings()
                    ->where(function ($query) {
                        $query->whereNotNull('handover_date')
                            ->orWhereNotNull('revenue_recognized_at');
                    })
                    ->exists()
            ) {

                $this->fail(
                    'Biaya unit '.$unit->code
                    .' sudah terkunci atau properti telah diserahkan.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI KEANGGOTAAN DAN PROPORSI
    |--------------------------------------------------------------------------
    */

    private function normalizeAllocations(
        \Illuminate\Database\Eloquent\Collection $units,
        array $allocations
    ): array {

        $expectedIds = $units
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $normalized = [];

        foreach ($allocations as $unitId => $points) {

            if (
                !preg_match('/^[1-9][0-9]*$/D', (string) $unitId)
                || !preg_match('/^[1-9][0-9]{0,4}$/D', (string) $points)
            ) {

                $this->fail(
                    'Unit atau persentase alokasi tidak valid.'
                );
            }

            $unitId = (int) $unitId;
            $points = (int) $points;

            if (
                $points > self::TOTAL_BASIS_POINTS
                || isset($normalized[$unitId])
            ) {

                $this->fail(
                    'Proporsi alokasi tidak valid atau unit duplikat.'
                );
            }

            $normalized[$unitId] = $points;
        }

        ksort($normalized, SORT_NUMERIC);

        if (array_keys($normalized) !== $expectedIds) {

            $this->fail(
                'Alokasi wajib mencakup seluruh unit anggota proyek dan tidak boleh mencakup unit lain.'
            );
        }

        if (
            array_sum($normalized)
                !== self::TOTAL_BASIS_POINTS
        ) {

            $this->fail(
                'Total proporsi alokasi wajib tepat 100%.'
            );
        }

        return $normalized;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'allocation' => $message,
        ]);
    }
}
