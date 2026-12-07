<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('payments.view') || $user->can('payments.own'), 403);
        $query = Payment::query()->with(['allocations.booking.unit']);
        if (!$user->can('payments.view')) {
            $query->whereHas('allocations.booking.buyer', fn ($q) => $q->where('user_id', $user->id));
        }
        return response()->json($query->latest('id')->paginate(15));
    }

    public function store(Request $request, PaymentService $service): JsonResponse
    {
        abort(403, 'Pengajuan pembayaran hanya dilakukan Pembeli melalui unggah bukti transfer.');
    }

    public function verify(Request $request, Payment $payment, PaymentService $service): JsonResponse
    {
        abort(403, 'Verifikasi dilakukan melalui halaman Accounting setelah memeriksa bukti transfer.');
    }
}
