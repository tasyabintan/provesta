<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Buyer;
use App\Models\BuyerScreening;
use App\Services\ScreeningService;
use App\Services\BuyerDueTermService;
use App\Models\PaymentAllocation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

final class BuyerPortalController extends Controller
{
    private function buyer(Request $request): ?Buyer
    {
        abort_unless($request->user()?->hasRole('Pembeli'), 403);

        return Buyer::query()->where('user_id', $request->user()->id)->first();
    }

    public function overview(Request $request): View
    {
        $buyer = $this->buyer($request);

        $bookings = $buyer
            ? Booking::query()->with('unit')->where('buyer_id', $buyer->id)
                ->orderByDesc('booking_date')->orderByDesc('id')->paginate(10)
            : Booking::query()->whereRaw('1 = 0')->paginate(10);

        $screening = $buyer
            ? BuyerScreening::query()->where('buyer_id', $buyer->id)->latest('screening_date')->first()
            : null;

        return view('provesta.buyer.overview', compact('buyer', 'bookings', 'screening'));
    }

    public function booking(Request $request, Booking $booking): View
    {
        $buyer = $this->buyer($request);
        abort_unless($buyer !== null && $booking->buyer_id === $buyer->id, 404);

        $booking->load(['unit', 'installments' => function ($query): void {
            $query->orderBy('installment_number');
        }]);

        $receivedByInstallment = PaymentAllocation::query()
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->where('payment_allocations.booking_id', $booking->id)
            ->where('payments.status', 'verified')
            ->whereNotNull('payment_allocations.installment_schedule_id')
            ->select('payment_allocations.installment_schedule_id', DB::raw('SUM(payment_allocations.allocated_amount) AS received'))
            ->groupBy('payment_allocations.installment_schedule_id')
            ->pluck('received', 'installment_schedule_id');

        $totalReceived = PaymentAllocation::query()
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->where('payment_allocations.booking_id', $booking->id)
            ->where('payments.status', 'verified')
            ->selectRaw('COALESCE(SUM(payment_allocations.allocated_amount), 0) AS received')
            ->value('received');

        return view('provesta.buyer.booking', compact('booking', 'receivedByInstallment', 'totalReceived'));
    }

    public function payments(Request $request, BuyerDueTermService $dueTerms): View
    {
        $buyer = $this->buyer($request);

        $allocations = PaymentAllocation::query()
            ->with(['payment', 'booking.unit', 'installmentSchedule'])
            ->whereHas('booking', function ($query) use ($buyer): void {
                $query->where('buyer_id', $buyer?->id ?? -1);
            })
            ->orderByDesc('id')->paginate(15);

        // Kartu pengingat dan form pembayaran menggunakan satu urutan termin yang sama.
        $nextDue = $buyer ? $dueTerms->nearest($buyer) : null;
        return view('provesta.buyer.payments', compact('buyer', 'allocations', 'nextDue'));
    }

    public function screenings(Request $request): View
    {
        $buyer = $this->buyer($request);

        $screenings = $buyer
            ? BuyerScreening::query()->where('buyer_id', $buyer->id)
                ->orderByDesc('screening_date')->orderByDesc('id')->paginate(15)
            : BuyerScreening::query()->whereRaw('1 = 0')->paginate(15);

        return view('provesta.buyer.screenings', compact('buyer', 'screenings'));
    }
    public function profile(Request $request): View
    {
        $buyer = $this->buyer($request);
        return view('provesta.buyer.profile', compact('buyer'));
    }

    public function updateProfile(Request $request, ScreeningService $screeningService)
    {
        $buyer = $this->buyer($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', Rule::unique('buyers', 'nik')->ignore($buyer?->id)->whereNull('deleted_at')],
            'phone' => ['required', 'string', 'max:30'],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'occupation' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'annual_income' => ['required', 'numeric', 'min:0', 'max:99999999999999.99', 'decimal:0,2'],
            'marital_status' => ['required', Rule::in(['Belum menikah', 'Menikah', 'Cerai hidup', 'Cerai mati'])],
            'ktp' => [$buyer?->ktp_path ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'salary_slip' => [$buyer?->salary_slip_path ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        // Dokumen privat; perubahan kedua dokumen disimpan bersama biodata.
        $previousPaths = ['ktp' => $buyer?->ktp_path, 'salary_slip' => $buyer?->salary_slip_path];
        $stored = [];
        foreach (['ktp', 'salary_slip'] as $field) {
            if ($request->hasFile($field)) {
                $stored[$field] = $request->file($field)->store('provesta/buyer-documents', 'local');
            }
        }
        try {
        $screeningCreated = DB::transaction(function () use ($request, $buyer, $validated, $screeningService, $stored): bool {
            $user = $request->user();
            $values = array_merge(collect($validated)->except(['ktp', 'salary_slip'])->all(), ['email' => $user->email]);
            if (isset($stored['ktp'])) $values['ktp_path'] = $stored['ktp'];
            if (isset($stored['salary_slip'])) $values['salary_slip_path'] = $stored['salary_slip'];
            if ($buyer) {
                $buyer->update($values);
                $currentBuyer = $buyer;
            } else {
                $currentBuyer = Buyer::query()->create(array_merge($values, [
                    'user_id' => $user->id, 'status' => 'active',
                ]));
            }

            // Nama di header dan nama pada profil pembeli selalu sama.
            $user->update(['name' => $validated['name']]);

            // Screening dibuat sekali setelah biodata benar-benar lengkap.
            // Jika sudah pernah discreening, perubahan profil TIDAK menghapus keputusan.
            $complete = collect(['nik', 'phone', 'gender', 'occupation', 'address'])
                ->every(fn (string $field): bool => filled($validated[$field] ?? null));
            if (!$complete || $currentBuyer->screenings()->whereIn('status', ['pending', 'approved'])->exists()) {
                return false;
            }

            $screeningService->submit($user, [
                'notes' => 'Pengajuan otomatis saat pembeli melengkapi profil.',
            ]);
            return true;
        });

        } catch (\Throwable $e) {
            Storage::disk('local')->delete(array_values($stored));
            throw $e;
        }
        // Hapus file lama hanya setelah transaksi berhasil.
        foreach (['ktp' => 'ktp_path', 'salary_slip' => 'salary_slip_path'] as $field => $column) {
            if (isset($stored[$field]) && $previousPaths[$field]) Storage::disk('local')->delete($previousPaths[$field]);
        }
        return redirect()->route('provesta.buyer.profile')->with(
            'success',
            $screeningCreated
                ? 'Profil disimpan. Screening otomatis telah dikirim dan menunggu pemeriksaan Accounting.'
                : 'Profil pembeli berhasil disimpan.'
        );
    }
}
