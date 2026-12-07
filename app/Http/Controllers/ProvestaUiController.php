<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Budget;
use App\Models\CostRealization;
use App\Models\InstallmentSchedule;
use App\Models\Journal;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProvestaUiController extends Controller
{
    public function dashboard(Request $request, \App\Services\ManagementDashboardService $management): View
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['Owner', 'Departemen Accounting', 'Pembeli']), 403);

        if ($user->hasRole('Pembeli')) {
            $buyerId = $user->buyer?->id;

            return view('provesta.dashboard', [
                'role' => 'Pembeli',
                'totalUnits' => Unit::query()->count(),
                'availableUnits' => Unit::query()->where('status', 'available')->count(),
                'bookingCount' => $buyerId ? Booking::query()->where('buyer_id', $buyerId)->count() : 0,
                'latestBookings' => $buyerId
                    ? Booking::query()->with('unit')->where('buyer_id', $buyerId)->latest()->limit(5)->get()
                    : collect(),
            ]);
        }

        return view('provesta.dashboard', array_merge(
            ['role' => $user->hasRole('Owner') ? 'Owner' : 'Departemen Accounting'],
            $management->summary()
        ));
    }

    public function units(Request $request): View
    {
        $query = Unit::query();
        $status = $request->query('status', 'all');
        if (!in_array($status, ['all', 'available', 'reserved', 'sold'], true)) {
            $status = 'all';
        }
        if ($request->user()->hasRole('Pembeli')) {
            $query->where('status', 'available');
            $status = 'available';
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($subquery) use ($search): void {
                $subquery->where('code', 'like', '%' . $search . '%')
                    ->orWhere('type', 'like', '%' . $search . '%')
                    ->orWhere('location', 'like', '%' . $search . '%');
            });
        }
        return view('provesta.units', [
            'units' => $query->orderBy('code')->paginate(10)->withQueryString(),
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function bookings(Request $request): View
    {
        $query = Booking::with(['unit', 'buyer']);
        if ($request->user()->hasRole('Pembeli')) {
            $buyerId = $request->user()->buyer?->id;
            $query->where('buyer_id', $buyerId ?? -1);
        }
        return view('provesta.bookings', [
            'bookings' => $query->latest()->paginate(10),
        ]);
    }

    public function finance(Request $request): View
    {
        abort_unless($request->user()->hasAnyRole(['Owner', 'Departemen Accounting']), 403);
        $section = (string) $request->route('section');
        abort_unless(in_array($section, ['payments', 'budgets', 'realizations', 'journals'], true), 404);
        $items = match ($section) {
            'payments' => Payment::orderByDesc('payment_date')->paginate(10),
            'budgets' => Budget::with('unit')->latest()->paginate(10),
            'realizations' => CostRealization::with(['unit', 'budget'])->orderByDesc('realization_date')->paginate(10),
            'journals' => Journal::withCount('details')->orderByDesc('journal_date')->paginate(10),
        };
        return view('provesta.finance', compact('section', 'items'));
    }
}
