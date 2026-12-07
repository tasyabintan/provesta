<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Budget;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('dashboard.view') || $user->hasRole('Pembeli'), 403);

        if ($user->hasRole('Pembeli')) {
            $buyerId = $user->buyer?->id;
            return response()->json([
                'role' => 'Pembeli',
                'available_units' => Unit::where('status', 'available')->count(),
                'my_bookings' => $buyerId ? Booking::where('buyer_id', $buyerId)->count() : 0,
            ]);
        }

        return response()->json([
            'role' => $user->getRoleNames()->first(),
            'units_total' => Unit::count(),
            'units_available' => Unit::where('status', 'available')->count(),
            'units_reserved' => Unit::where('status', 'reserved')->count(),
            'units_sold' => Unit::where('status', 'sold')->count(),
            'bookings_confirmed' => Booking::where('status', 'confirmed')->count(),
            'approved_budgets' => Budget::where('status', 'approved')->count(),
        ]);
    }
}
