<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ConstructionProject;
use App\Models\Unit;
use App\Services\PropertyCostService;
use App\Services\PropertyCostAllocationService;
use App\Services\PropertyCostFinalizationService;
use App\Services\PropertyHandoverService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PropertyAccountingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user->hasRole('Owner')
            || $user->hasRole('Departemen Accounting'),
            403
        );

        $projects = ConstructionProject::with([
            'units',
            'propertyCostAllocations',
        ])->has('units', '>', 1)
            ->latest('id')
            ->get()
            ->filter(function ($project) {
                return $project->propertyCostAllocations->isNotEmpty()
                    || \App\Models\CostRealizationDetail::query()
                        ->whereNull('unit_id')
                        ->whereHas(
                            'costRealization.budget',
                            fn ($query) => $query->where(
                                'project_id',
                                $project->id
                            )
                        )->exists();
            });

        return view('provesta.accounting.property-costs', [
            'projects' => $projects,
            'isOwner' => $user->hasRole('Owner'),
        ]);
    }

    public function saveAllocation(
        Request $request,
        ConstructionProject $project,
        PropertyCostAllocationService $service
    ) {
        $data = $request->validate([
            'allocations' => ['required', 'array'],
            'allocations.*' => ['required', 'integer', 'min:1', 'max:10000'],
            'basis' => ['required', 'string', 'max:255'],
            'reference' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $service->saveDraft(
            $request->user(),
            $project,
            $data['allocations'],
            $data['basis'],
            $data['reference'],
            $data['notes'] ?? null
        );

        return back()->with(
            'success',
            'Rancangan alokasi berhasil disimpan.'
        );
    }

    public function approveAllocation(
        Request $request,
        ConstructionProject $project,
        PropertyCostAllocationService $service
    ) {
        $service->approve(
            $request->user(),
            $project
        );

        return back()->with(
            'success',
            'Alokasi biaya berhasil disetujui.'
        );
    }

    public function finalize(
        Request $request,
        Unit $unit,
        PropertyCostFinalizationService $service
    ) {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reference' => ['required', 'string', 'max:255'],
            'confirmed' => ['required', 'accepted'],
        ]);

        $journal = $service->finalize(
            $request->user(),
            $unit,
            $data['date'],
            $data['reference'],
            true
        );

        return back()->with(
            'success',
            'Pembangunan selesai dan jurnal '
                .$journal->journal_number
                .' berhasil diposting.'
        );
    }

    public function handover(
        Request $request,
        Booking $booking,
        PropertyHandoverService $service
    ) {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reference' => ['required', 'string', 'max:255'],
            'confirmed' => ['required', 'accepted'],
        ]);

        $journal = $service->handover(
            $request->user(),
            $booking,
            $data['date'],
            $data['reference'],
            true
        );

        return back()->with(
            'success',
            'Serah terima berhasil. Pendapatan dan HPP tercatat pada '
                .$journal->journal_number.'.'
        );
    }
}