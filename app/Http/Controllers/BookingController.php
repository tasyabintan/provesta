<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user->hasRole('Owner'), 403);
        abort_unless($user->can('sales.view') || $user->can('bookings.own'), 403);
        $query = Booking::query()->with(['unit', 'buyer']);
        if (!$user->can('sales.view')) {
            $query->whereHas('buyer', fn ($q) => $q->where('user_id', $user->id));
        }
        return response()->json($query->latest('id')->paginate(15));
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        $user = $request->user();
        abort_if($user->hasRole('Owner'), 403);
        abort_unless($user->can('sales.view') || ($user->can('bookings.own') && $booking->buyer?->user_id === $user->id), 403);
        return response()->json($booking->load(['buyer', 'unit', 'installments', 'allocations.payment']));
    }

    public function store(StoreBookingRequest $request, BookingService $service): JsonResponse
    {
        abort(403, 'Pemesanan hanya dapat diajukan oleh Pembeli melalui Katalog Unit.');
    }

    public function cancel(Request $request, Booking $booking, BookingService $service): JsonResponse
    {
        abort_unless($request->user()->can('sales.manage'), 403);
        return response()->json($service->cancel($request->user(), $booking));
    }
}
