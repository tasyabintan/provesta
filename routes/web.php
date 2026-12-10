
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ScreeningController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\ProfitLossReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HALAMAN UTAMA
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/login');

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    // Login
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.submit');

    // Registrasi Pembeli
    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.submit');
});

/*
|--------------------------------------------------------------------------
| ROUTE YANG MEMERLUKAN LOGIN
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function (): void {

    // Logout
    Route::post('/logout', [
        AuthController::class,
        'logout'
    ])->name('logout');

    // Dashboard
    Route::redirect('/dashboard', '/app')
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | UNIT
    |--------------------------------------------------------------------------
    */

    Route::get('/units', [
        UnitController::class,
        'index'
    ])->name('units.index');

    Route::get('/units/{unit}', [
        UnitController::class,
        'show'
    ])->whereNumber('unit');

    Route::post('/units', [
        UnitController::class,
        'store'
    ])->name('units.store');

    Route::put('/units/{unit}', [
        UnitController::class,
        'update'
    ])->whereNumber('unit');

    /*
    |--------------------------------------------------------------------------
    | BUYERS
    |--------------------------------------------------------------------------
    */

    Route::get('/buyers', [
        BuyerController::class,
        'index'
    ])->name('buyers.index');

    Route::post('/buyers', [
        BuyerController::class,
        'store'
    ])->name('buyers.store');

    Route::get('/buyers/{buyer}', [
        BuyerController::class,
        'show'
    ])->whereNumber('buyer');

    /*
    |--------------------------------------------------------------------------
    | SCREENINGS
    |--------------------------------------------------------------------------
    */

    Route::get('/screenings', [
        ScreeningController::class,
        'index'
    ])->name('screenings.index');

    Route::post('/screenings', [
        ScreeningController::class,
        'store'
    ])->name('screenings.store');

    Route::patch('/screenings/{screening}/review', [
        ScreeningController::class,
        'review'
    ])->whereNumber('screening');

    /*
    |--------------------------------------------------------------------------
    | BOOKINGS
    |--------------------------------------------------------------------------
    */

    Route::get('/bookings', [
        BookingController::class,
        'index'
    ])->name('bookings.index');

    Route::post('/bookings', [
        BookingController::class,
        'store'
    ])->name('bookings.store');

    Route::get('/bookings/{booking}', [
        BookingController::class,
        'show'
    ])->whereNumber('booking');

    Route::patch('/bookings/{booking}/cancel', [
        BookingController::class,
        'cancel'
    ])->whereNumber('booking');

});

/*
|--------------------------------------------------------------------------
| ROUTE MODUL PROVESTA
|--------------------------------------------------------------------------
| Seluruh modul lama tetap digunakan.
|--------------------------------------------------------------------------
*/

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

require __DIR__.'/provesta_coa_ui.php';
require __DIR__.'/provesta_master_edit_ui.php';

/*
|--------------------------------------------------------------------------
| LAPORAN LABA RUGI BULANAN
|--------------------------------------------------------------------------
| Akses: Owner dan Departemen Accounting
| Pembatasan role dilakukan dalam controller.
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function (): void {

    Route::get(
        '/app/laporan/laba-rugi',
        [
            ProfitLossReportController::class,
            'index'
        ]
    )->name('provesta.reports.profit-loss');

});

