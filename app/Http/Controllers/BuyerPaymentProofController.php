<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Buyer;
use App\Models\InstallmentSchedule;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Services\PaymentService;
use App\Services\BuyerDueTermService;
use App\Support\DecimalAmount;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class BuyerPaymentProofController extends Controller
{
    private function buyer(Request $request): Buyer
    {
        abort_unless($request->user()?->hasRole('Pembeli'), 403);
        return Buyer::query()->where('user_id', $request->user()->id)->firstOrFail();
    }

    public function create(Request $request, BuyerDueTermService $dueTerms): View
    {
        $buyer = $this->buyer($request);
        $nearest = $dueTerms->nearest($buyer);
        return view('provesta.buyer.payment-proof-create', compact('nearest'));
    }

    public function submit(Request $request, PaymentService $service, BuyerDueTermService $dueTerms): RedirectResponse
    {
        $buyer = $this->buyer($request);
        $data = $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'installment_schedule_id' => ['required', 'integer', 'exists:installment_schedules,id'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);
        // Server menentukan termin yang harus dibayar; field tersembunyi tidak dipercaya.
        $nearest = $dueTerms->nearest($buyer);
        if (!$nearest || (int) $data['booking_id'] !== $nearest['booking_id']
            || (int) $data['installment_schedule_id'] !== $nearest['schedule_id']) {
            throw ValidationException::withMessages([
                'installment_schedule_id' => 'Termin pembayaran telah berubah. Muat ulang halaman untuk membayar tagihan terdekat.',
            ]);
        }
        $booking = Booking::query()->where('buyer_id', $buyer->id)->findOrFail($data['booking_id']);
        $schedule = InstallmentSchedule::query()->where('booking_id', $booking->id)
            ->findOrFail($data['installment_schedule_id']);
        abort_unless($booking->status === 'confirmed', 422);

        // Tanggal pembayaran wajib paling lambat saat jatuh tempo termin.
        // Validasi dilakukan di server agar tidak bisa dilewati melalui DevTools/API.
        $tanggalJatuhTempo = $schedule->due_date?->format('Y-m-d');
        if ($tanggalJatuhTempo === null) {
            throw ValidationException::withMessages([
                'payment_date' => 'Tanggal jatuh tempo termin tidak tersedia. Hubungi Accounting.',
            ]);
        }
        if ($data['payment_date'] > $tanggalJatuhTempo) {
            throw ValidationException::withMessages([
                'payment_date' => 'Tanggal pembayaran tidak boleh melewati tanggal jatuh tempo ('
                    . $schedule->due_date->format('d/m/Y') . ').',
            ]);
        }

        // Verifikasi bahwa termin belum memiliki pembayaran pending.
        if (PaymentAllocation::query()->where('booking_id', $booking->id)
            ->where('installment_schedule_id', $schedule->id)
            ->whereHas('payment', fn ($q) => $q->where('status', 'pending'))->exists()) {
            throw ValidationException::withMessages(['installment_schedule_id' => 'Termin ini masih menunggu verifikasi pembayaran sebelumnya.']);
        }

        // Besaran pembayaran dihitung ulang di server, tidak menerima nominal dari browser.
        $received = PaymentAllocation::query()->where('booking_id',$booking->id)
            ->where('installment_schedule_id',$schedule->id)
            ->whereHas('payment',fn($q)=>$q->where('status','verified'))
            ->sum('allocated_amount');
        $remaining = DecimalAmount::cents((string)$schedule->amount) - DecimalAmount::cents((string)$received);
        if ($remaining <= 0) throw ValidationException::withMessages(['installment_schedule_id'=>'Termin sudah lunas.']);
        $isDp = (int) $schedule->installment_number === 1 && DecimalAmount::cents((string) $booking->planned_dp) > 0;
        $stored = $request->file('proof')->store('provesta/payment-proofs', 'local');
        try {
            $payment = $service->submit($request->user(), [
                'booking_id' => $booking->id,
                'installment_schedule_id' => $schedule->id,
                'payment_date' => $data['payment_date'],
                'amount' => DecimalAmount::format($remaining),
                'payment_type' => $isDp ? 'dp' : 'installment',
                'payment_method' => 'transfer',
                'reference_number' => null, // Nomor referensi tidak diperlukan untuk pengajuan Pembeli.
            ]);
            $payment->update(['proof_path' => $stored]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }
        return redirect()->route('provesta.buyer.payments')
            ->with('success', 'Bukti transfer diterima. Pembayaran menunggu verifikasi Accounting.');
    }

    public function preview(Request $request, Payment $payment): BinaryFileResponse
    {
        $this->assertCanReadProof($request, $payment);
        $path = Storage::disk('local')->path($payment->proof_path);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'pdf' => 'application/pdf',
            default => abort(404),
        };
        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="bukti-transfer-'.$payment->id.'.'.$extension.'"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; sandbox",
        ]);
    }

    public function download(Request $request, Payment $payment): BinaryFileResponse
    {
        $this->assertCanReadProof($request, $payment);
        $ext = strtolower(pathinfo($payment->proof_path, PATHINFO_EXTENSION));
        return response()->download(
            Storage::disk('local')->path($payment->proof_path),
            'bukti-transfer-'.$payment->id.'.'.$ext,
            ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']
        );
    }

    private function assertCanReadProof(Request $request, Payment $payment): void
    {
        $user = $request->user();
        $allowedAccounting = $user?->hasRole('Departemen Accounting') && $user->can('payments.manage');
        $allowedOwner = $user?->hasRole('Owner') && $user->can('payments.view');
        $allowedBuyer = false;
        if ($user?->hasRole('Pembeli')) {
            $buyer = $this->buyer($request);
            $allowedBuyer = $payment->allocations()->whereHas('booking',
                fn ($q) => $q->where('buyer_id', $buyer->id))->exists();
        }
        abort_unless($allowedAccounting || $allowedOwner || $allowedBuyer, 404);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

    }
}
