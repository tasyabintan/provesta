<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewScreeningRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\StoreBuyerRequest;
use App\Http\Requests\StoreScreeningRequest;
use App\Http\Requests\StoreUnitRequest;
use App\Models\Booking;
use App\Models\Buyer;
use App\Models\BuyerScreening;
use App\Models\Unit;
use App\Services\BookingService;
use App\Services\InstallmentService;
use App\Support\DecimalAmount;
use App\Support\UnitCodeGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\ScreeningService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class AccountingUiController extends Controller
{
    public function units(Request $request): View
    {
        $this->accounting($request);
        $query = Unit::query();
        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('code', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        // Kode ditampilkan sebelum disimpan.
        // Token terenkripsi mencegah penggantian kode melalui browser.
        $previewCode = UnitCodeGenerator::generate();

        $editingUnit = null;

        if ($request->filled('edit')) {
            abort_unless($request->user()->can('units.manage'), 403);

            $editingUnit = Unit::query()->findOrFail(
                $request->query('edit')
            );

            abort_unless(
                $editingUnit->status === 'available',
                403,
                'Hanya unit tersedia yang dapat diedit.'
            );
        }

        return view('provesta.accounting.units', [
            'editingUnit' => $editingUnit,
            'previewCode' => $previewCode,
            'previewCodeToken' => Crypt::encryptString(
                $previewCode . '|' . $request->user()->id
            ),
            'items' => $query->orderBy('code')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function storeUnit(StoreUnitRequest $request): RedirectResponse
    {
        $this->accounting($request);

        $data = $request->safe()->except('image', 'code_token');

        if (($data['construction_status'] ?? null) === 'completed') {
            throw ValidationException::withMessages([
                'construction_status' =>
                    'Unit baru tidak boleh langsung berstatus selesai. Gunakan finalisasi biaya properti.',
            ]);
        }

        try {
            $tokenValue = Crypt::decryptString(
                $request->validated('code_token')
            );
        } catch (DecryptException $exception) {
            throw ValidationException::withMessages([
                'code_token' => 'Kode unit tidak valid. Muat ulang halaman untuk mendapatkan kode baru.'
            ]);
        }

        $pieces = explode('|', $tokenValue, 2);
        $code = $pieces[0] ?? '';
        $tokenUserId = $pieces[1] ?? '';

        if (
            !preg_match('/^UNIT-A[0-9]{2,}$/', $code)
            || $tokenUserId !== (string) $request->user()->id
            || Unit::query()->where('code', $code)->exists()
        ) {
            throw ValidationException::withMessages([
                'code_token' => 'Kode unit sudah tidak berlaku. Muat ulang halaman untuk mendapatkan kode baru.'
            ]);
        }

        $data['code'] = $code;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request
                ->file('image')
                ->store('units', 'public');
        }

        Unit::create([
            ...$data,
            'status' => 'available'
        ]);

        return redirect()
            ->route('provesta.accounting.units')
            ->with('success', 'Unit berhasil ditambahkan.');
    }

    public function updateUnit(
        Request $request,
        Unit $unit
    ): RedirectResponse
    {
        $this->accounting($request);

        abort_unless(
            $request->user()->can('units.manage'),
            403
        );

        abort_unless(
            $unit->status === 'available',
            403,
            'Hanya unit tersedia yang dapat diedit.'
        );

        $validated = $request->validate([
            'type' => ['nullable', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'sale_price' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $newPath = null;
        $oldPath = null;

        try {
            DB::transaction(function () use (
                $unit,
                $request,
                $validated,
                &$newPath,
                &$oldPath
            ): void {

                // Kunci baris agar status tidak berubah
                // menjadi dipesan/terjual saat diubah.
                $currentUnit = Unit::query()
                    ->lockForUpdate()
                    ->findOrFail($unit->getKey());

                abort_unless(
                    $currentUnit->status === 'available',
                    403,
                    'Hanya unit tersedia yang dapat diedit.'
                );

                $data = collect($validated)
                    ->except('image')
                    ->all();

                $oldPath = $currentUnit->image_path;

                if ($request->hasFile('image')) {
                    $newPath = $request
                        ->file('image')
                        ->store('units', 'public');

                    $data['image_path'] = $newPath;
                }

                $currentUnit->update($data);
            });

        } catch (\Throwable $exception) {

            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath && $oldPath && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('provesta.accounting.units')
            ->with(
                'success',
                'Data unit dan foto berhasil diperbarui.'
            );
    }

    // ==================================================
    // FITUR BARU: PEMBARUAN STATUS PEMBANGUNAN UNIT
    // ==================================================

    public function updateConstructionStatus(
        Request $request,
        Unit $unit
    ): RedirectResponse
    {
        $this->accounting($request);

        abort_unless(
            $request->user()->can('units.manage'),
            403
        );

        $validated = $request->validate([
            'construction_status' => [
                'required',
                'string',
                'in:not_started,in_progress,completed'
            ],
        ]);

        if ($validated['construction_status'] === 'completed') {

            $completion = $request->validate([
                'completion_date' => [
                    'required',
                    'date_format:Y-m-d',
                    'before_or_equal:today'
                ],
                'completion_reference' => [
                    'required',
                    'string',
                    'max:255'
                ],
                'cost_confirmed' => ['required', 'accepted'],
            ]);

            $journal = app(
                \App\Services\PropertyCostFinalizationService::class
            )->finalize(
                $request->user(),
                $unit,
                $completion['completion_date'],
                $completion['completion_reference'],
                true
            );

            return redirect()
                ->route('provesta.accounting.units')
                ->with(
                    'success',
                    'Pembangunan selesai. Biaya perolehan dihitung otomatis dan jurnal '
                    .$journal->journal_number
                    .' berhasil diposting.'
                );
        }

        DB::transaction(function () use (
            $unit,
            $validated
        ): void {

            $currentUnit = Unit::query()
                ->lockForUpdate()
                ->findOrFail($unit->getKey());

            if (
                $currentUnit->cost_finalized_at !== null
                || $currentUnit->final_cost !== null
                || $currentUnit->status === 'sold'
                || $currentUnit->construction_status === 'completed'
            ) {
                throw ValidationException::withMessages([
                    'construction_status' =>
                        'Status pembangunan terkunci dan tidak dapat diubah langsung.',
                ]);
            }

            if ($validated['construction_status'] === 'completed') {
                throw ValidationException::withMessages([
                    'construction_status' =>
                        'Gunakan menu Finalisasi Biaya Properti untuk menyelesaikan pembangunan.',
                ]);
            }

            // Hanya memperbarui status pembangunan.
            // Status penjualan dan data lainnya tidak diubah.
            $currentUnit->update([
                'construction_status' =>
                    $validated['construction_status']
            ]);
        });

        return redirect()
            ->route('provesta.accounting.units')
            ->with(
                'success',
                'Status pembangunan unit berhasil diperbarui.'
            );
    }

    public function updateUnitImage(
        Request $request,
        Unit $unit
    ): RedirectResponse
    {
        $this->accounting($request);

        abort_unless(
            $request->user()->can('units.manage'),
            403
        );

        abort_unless(
            $unit->status === 'available',
            403,
            'Hanya unit tersedia yang dapat diedit.'
        );

        $request->validate([
            'image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096'
            ],
        ]);

        $newPath = null;
        $oldPath = null;

        try {
            DB::transaction(function () use (
                $unit,
                $request,
                &$newPath,
                &$oldPath
            ): void {

                $currentUnit = Unit::query()
                    ->lockForUpdate()
                    ->findOrFail($unit->getKey());

                abort_unless(
                    $currentUnit->status === 'available',
                    403,
                    'Hanya unit tersedia yang dapat diedit.'
                );

                $oldPath = $currentUnit->image_path;

                $newPath = $request
                    ->file('image')
                    ->store('units', 'public');

                $currentUnit->update([
                    'image_path' => $newPath
                ]);
            });

        } catch (\Throwable $exception) {

            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }

            throw $exception;
        }

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('provesta.accounting.units')
            ->with('success', 'Foto unit berhasil diperbarui.');
    }

    public function buyers(Request $request): View
    {
        $this->accounting($request);

        $search = trim((string) $request->query('q', ''));
        $query = Buyer::query();

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return view('provesta.accounting.buyers', [
            'items' => $query->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function screenings(Request $request): View
    {
        $this->accounting($request);

        return view('provesta.accounting.screenings', [
            'items' => BuyerScreening::with([
                'buyer',
                'reviewer'
            ])->latest('id')->paginate(10),
        ]);
    }

    public function screeningDetail(
        Request $request,
        BuyerScreening $screening
    ): View
    {
        $this->accounting($request);

        abort_unless(
            $request->user()->can('screenings.manage'),
            403
        );

        $screening->load(['buyer', 'reviewer']);

        return view(
            'provesta.accounting.screening-detail',
            compact('screening')
        );
    }

    public function reviewScreening(
        ReviewScreeningRequest $request,
        BuyerScreening $screening,
        ScreeningService $service
    ): RedirectResponse
    {
        $this->accounting($request);

        $service->review(
            $request->user(),
            $screening,
            $request->validated()
        );

        return redirect()
            ->route('provesta.accounting.screenings')
            ->with(
                'success',
                'Keputusan screening berhasil disimpan.'
            );
    }

    public function bookings(Request $request): View
    {
        $this->accounting($request);

        return view('provesta.accounting.bookings', [
            'items' => Booking::with([
                'unit',
                'buyer'
            ])->latest('id')->paginate(10),
        ]);
    }

    // Jalur pembuatan pemesanan lama sengaja dinonaktifkan.
    public function storeBooking(
        StoreBookingRequest $request
    ): RedirectResponse
    {
        abort(
            403,
            'Pemesanan harus diajukan Pembeli melalui katalog.'
        );
    }

    private function accounting(Request $request): void
    {
        abort_unless(
            $request->user()?->hasRole('Departemen Accounting'),
            403
        );
    }
}
