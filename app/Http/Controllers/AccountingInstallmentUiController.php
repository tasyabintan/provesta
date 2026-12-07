<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInstallmentScheduleRequest;
use App\Models\Booking;
use App\Services\InstallmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountingInstallmentUiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAccounting($request);

        $search = trim((string) $request->query('q', ''));
        $query = Booking::query()->with(['buyer:id,name', 'unit:id,code'])
            ->withCount('installments');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('booking_number', 'like', "%{$search}%")
                    ->orWhereHas('buyer', fn ($buyer) => $buyer->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('unit', fn ($unit) => $unit->where('code', 'like', "%{$search}%"));
            });
        }

        return view('provesta.accounting.installments-index', [
            'items' => $query->latest('id')->paginate(10)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(Request $request, Booking $booking): View
    {
        $this->authorizeAccounting($request);

        $booking->load(['buyer:id,name', 'unit:id,code', 'installments' => function ($query): void {
            $query->with(['allocations.payment'])->orderBy('installment_number');
        }]);

        return view('provesta.accounting.installments-show', [
            'booking' => $booking,
        ]);
    }

    public function store(
        StoreInstallmentScheduleRequest $request,
        Booking $booking,
        InstallmentService $service
    ): RedirectResponse {
        $this->authorizeAccounting($request);

        $service->create($request->user(), $booking, $request->validated('installments'));

        return redirect()
            ->route('provesta.accounting.installments.show', $booking)
            ->with('success', 'Jadwal cicilan berhasil disimpan. Belum ada pembayaran yang diterima.');
    }

    private function authorizeAccounting(Request $request): void
    {
        abort_unless(
            $request->user()?->hasRole('Departemen Accounting')
                && $request->user()->can('installments.manage'),
            403
        );
    }
}
