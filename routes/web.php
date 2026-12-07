<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ScreeningController;
use App\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::redirect('/dashboard', '/app')->name('dashboard');

    Route::get('/units', [UnitController::class, 'index'])->name('units.index');
    Route::get('/units/{unit}', [UnitController::class, 'show'])->whereNumber('unit');
    Route::post('/units', [UnitController::class, 'store'])->name('units.store');
    Route::put('/units/{unit}', [UnitController::class, 'update'])->whereNumber('unit');

    Route::get('/buyers', [BuyerController::class, 'index'])->name('buyers.index');
    Route::post('/buyers', [BuyerController::class, 'store'])->name('buyers.store');
    Route::get('/buyers/{buyer}', [BuyerController::class, 'show'])->whereNumber('buyer');

    Route::get('/screenings', [ScreeningController::class, 'index'])->name('screenings.index');
    Route::post('/screenings', [ScreeningController::class, 'store'])->name('screenings.store');
    Route::patch('/screenings/{screening}/review', [ScreeningController::class, 'review'])->whereNumber('screening');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->whereNumber('booking');
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->whereNumber('booking');
});
require __DIR__.'/provesta_phase2_part2.php';
require __DIR__.'/provesta_phase2_part3.php';
require __DIR__.'/provesta_ui.php';
require __DIR__.'/provesta_accounting_ui.php';
require __DIR__.'/provesta_accounting_installments_ui.php';
require __DIR__.'/provesta_accounting_payments_ui.php';
require __DIR__.'/provesta_journal_detail_ui.php';
require __DIR__.'/provesta_rab_manual_ui.php';
require __DIR__.'/provesta_buyer_portal.php';
require __DIR__.'/provesta_reports_ui.php';
require __DIR__.'/provesta_budget_reports_ui.php';
require __DIR__.'/provesta_exports_ui.php';
require __DIR__.'/provesta_rab_approval_ui.php';
require __DIR__.'/provesta_payment_proofs_ui.php';
require __DIR__.'/provesta_buyer_booking_ui.php';
require __DIR__.'/provesta_rev5_ui.php';
require __DIR__.'/provesta_rev6_ui.php';
require __DIR__.'/provesta_rev7_ui.php';