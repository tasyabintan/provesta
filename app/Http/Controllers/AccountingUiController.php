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

        // Kode ditampilkan sebelum disimpan. Token terenkripsi mencegah penggantian kode melalui browser.
        $previewCode = UnitCodeGenerator::generate();

        return view('provesta.accounting.units', [
            'previewCode' => $previewCode,
            'previewCodeToken' => Crypt::encryptString($previewCode . '|' . $request->user()->id),
            'items' => $query->orderBy('code')->paginate(10)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function storeUnit(StoreUnitRequest $request): RedirectResponse
    {
        $this->accounting($request);
        $data = $request->safe()->except('image', 'code_token');
        try {
            $tokenValue = Crypt::decryptString($request->validated('code_token'));
        } catch (DecryptException $exception) {
            throw ValidationException::withMessages(['code_token' => 'Kode unit tidak valid. Muat ulang halaman untuk mendapatkan kode baru.']);
        }

        $pieces = explode('|', $tokenValue, 2);
        $code = $pieces[0] ?? '';
        $tokenUserId = $pieces[1] ?? '';
        if (!preg_match('/^UNIT-A[0-9]{2,}$/', $code)
            || $tokenUserId !== (string) $request->user()->id
            || Unit::query()->where('code', $code)->exists()) {
            throw ValidationException::withMessages(['code_token' => 'Kode unit sudah tidak berlaku. Muat ulang halaman untuk mendapatkan kode baru.']);
        }
        $data['code'] = $code;
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('units', 'public');
        }
        Unit::create([...$data, 'status' => 'available']);

        return redirect()->route('provesta.accounting.units')->with('success', 'Unit berhasil ditambahkan.');
    }

    public function updateUnitImage(Request $request, Unit $unit): RedirectResponse
    {
        $this->accounting($request);
        abort_unless($request->user()->can('units.manage'), 403);

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $newPath = $request->file('image')->store('units', 'public');
        $oldPath = $unit->image_path;

        try {
            $unit->update(['image_path' => $newPath]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($newPath);
            throw $exception;
        }

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('provesta.accounting.units')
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
            'items' => $query->orderBy('name')->paginate(10)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function screenings(Request $request): View
    {
        $this->accounting($request);
        return view('provesta.accounting.screenings', [
            'items' => BuyerScreening::with(['buyer', 'reviewer'])->latest('id')->paginate(10),
        ]);
    }

    public function screeningDetail(Request $request, BuyerScreening $screening): View
    {
        $this->accounting($request);
        abort_unless($request->user()->can('screenings.manage'), 403);

        $screening->load(['buyer', 'reviewer']);

        return view('provesta.accounting.screening-detail', compact('screening'));
    }

    public function reviewScreening(ReviewScreeningRequest $request, BuyerScreening $screening, ScreeningService $service): RedirectResponse
    {
        $this->accounting($request);
        $service->review($request->user(), $screening, $request->validated());

        return redirect()->route('provesta.accounting.screenings')->with('success', 'Keputusan screening berhasil disimpan.');
    }

    public function bookings(Request $request): View
    {
        $this->accounting($request);
        return view('provesta.accounting.bookings', [
            'items' => Booking::with(['unit', 'buyer'])->latest('id')->paginate(10),
        ]);
    }

    // Jalur pembuatan pemesanan lama sengaja dinonaktifkan.
    public function storeBooking(Request $request): RedirectResponse
    {
        abort(403, 'Pemesanan harus diajukan Pembeli melalui katalog.');
    }

    private function accounting(Request $request): void
    {
        abort_unless($request->user()?->hasRole('Departemen Accounting'), 403);
    }
}
