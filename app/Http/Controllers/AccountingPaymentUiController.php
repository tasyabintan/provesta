<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountingPaymentUiController extends Controller
{
    private function authorizeAccounting(Request $request): void
    {
        abort_unless(
            $request->user()?->hasRole('Departemen Accounting')
            && $request->user()->can('payments.manage'),
            403
        );
    }

    public function index(Request $request): View
    {
        $this->authorizeAccounting($request);

        $query = Payment::query()
            ->with(['allocations.booking.buyer', 'allocations.booking.unit', 'allocations.installmentSchedule'])
            ->orderByDesc('id');

        $status = (string) $request->query('status', 'all');
        if (in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }

        return view('provesta.accounting.payments', [
            'payments' => $query->paginate(12)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function verify(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $this->authorizeAccounting($request);
        $request->validate(['confirmation' => ['required', 'accepted']]);
        abort_unless(!empty($payment->proof_path), 422, 'Bukti transfer wajib tersedia untuk verifikasi melalui halaman ini.');
        $service->verify($request->user(), $payment);

        return redirect()
            ->route('provesta.accounting.payments.index')
            ->with('success', 'Pembayaran '.$payment->payment_number.' berhasil diverifikasi dan jurnal penerimaannya dibuat.');
    }
    public function reject(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $this->authorizeAccounting($request);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $service->reject($request->user(), $payment, $validated['reason']);
        return redirect()->route('provesta.accounting.payments.index')
            ->with('success', 'Pembayaran '.$payment->payment_number.' ditolak. Tidak ada jurnal yang dibuat.');
    }
}
