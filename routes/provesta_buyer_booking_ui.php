<?php

use App\Http\Controllers\BuyerBookingRequestUiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/app/pembeli/pesan/{unit}', [BuyerBookingRequestUiController::class, 'create'])
        ->whereNumber('unit')->name('provesta.buyer.book-unit');
    Route::post('/app/pembeli/pesan', [BuyerBookingRequestUiController::class, 'store'])
        ->name('provesta.buyer.book-unit.store');
    Route::patch('/app/accounting/bookings/{booking}/decision', [BuyerBookingRequestUiController::class, 'decide'])
        ->whereNumber('booking')->name('provesta.accounting.bookings.decide');
});
