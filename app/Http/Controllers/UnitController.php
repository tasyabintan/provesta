<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Models\Unit;
use App\Support\UnitCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('units.view'), 403);
        $query = Unit::query();
        if ($request->user()->hasRole('Pembeli')) {
            $query->where('status', 'available');
        } elseif ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(fn ($q) => $q->where('code', 'like', "%{$search}%")->orWhere('location', 'like', "%{$search}%"));
        }
        return response()->json($query->orderBy('id')->paginate(15));
    }

    public function show(Request $request, Unit $unit): JsonResponse
    {
        abort_unless($request->user()->can('units.view'), 403);
        abort_if($request->user()->hasRole('Pembeli') && $unit->status !== 'available', 404);
        return response()->json($unit);
    }

    public function store(StoreUnitRequest $request): JsonResponse
    {
        $unit = Unit::create([...$request->validated(), 'code' => UnitCodeGenerator::generate(), 'status' => 'available']);
        return response()->json($unit, 201);
    }

    public function update(UpdateUnitRequest $request, Unit $unit): JsonResponse
    {
        $updated = DB::transaction(function () use ($unit, $request): Unit {
            $locked = Unit::query()->lockForUpdate()->findOrFail($unit->id);
            if ($locked->status !== 'available') {
                throw ValidationException::withMessages(['unit' => 'Unit dalam transaksi aktif tidak boleh diubah.']);
            }
            $locked->update($request->validated());
            return $locked->refresh();
        });
        return response()->json($updated);
    }
}
