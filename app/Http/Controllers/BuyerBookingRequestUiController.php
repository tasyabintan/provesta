<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Buyer;
use App\Models\Unit;
use App\Services\BuyerBookingApprovalService;
use App\Services\InstallmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class BuyerBookingRequestUiController extends Controller
{
    public function create(Request $request, Unit $unit): View
    {
        abort_unless($request->user()?->hasRole('Pembeli'), 403);
        $buyer = Buyer::query()->where('user_id', $request->user()->id)->first();
        abort_unless($unit->status === 'available', 404);
        return view('provesta.buyer.book-unit', [
            'unit' => $unit,
            'screeningApproved' => (bool) $buyer?->screenings()->where('status', 'approved')->exists(),
        ]);
    }

    public function store(Request $request, BuyerBookingApprovalService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('Pembeli'), 403);
        $data = $request->validate([
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            'planned_dp' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'installment_count' => ['required', 'integer', 'min:1', 'max:120'],
            'first_due_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $service->submit($request->user(), $data);
        return redirect()->route('provesta.buyer.index')
            ->with('success', 'Pengajuan pemesanan berhasil dikirim. Menunggu persetujuan Accounting.');
    }

    public function decide(Request $request, Booking $booking, BuyerBookingApprovalService $service, InstallmentService $installments): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('Departemen Accounting'), 403);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:1000'],
        ]);
        if ($data['decision'] === 'approve') {
            $service->approve($request->user(), $booking, $installments);
            $message = 'Pengajuan disetujui. Jadwal DP dan cicilan otomatis dibuat.';
        } else {
            $service->reject($request->user(), $booking, $data['reason']);
            $message = 'Pengajuan ditolak dan unit dilepaskan jika tidak digunakan transaksi lain.';
        }
        return redirect()->route('provesta.accounting.bookings')->with('success', $message);
    }
}
