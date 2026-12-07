<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstallmentScheduleRequest;
use App\Models\Booking;
use App\Services\InstallmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InstallmentController extends Controller
{
    public function index(Request $request, Booking $booking): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('installments.manage') || $user->can('sales.view') || (
            $user->can('installments.own') && $booking->buyer?->user_id === $user->id
        ), 403);
        return response()->json($booking->installments()->orderBy('installment_number')->get());
    }

    public function store(StoreInstallmentScheduleRequest $request, Booking $booking, InstallmentService $service): JsonResponse
    {
        return response()->json($service->create($request->user(), $booking, $request->validated('installments')), 201);
    }
}
