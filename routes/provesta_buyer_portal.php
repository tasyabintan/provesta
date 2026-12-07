<?php

use App\Http\Controllers\BuyerPortalController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('app/pembeli')->name('provesta.buyer.')->group(function (): void {
    Route::get('/profil', [BuyerPortalController::class, 'profile'])->name('profile');
    Route::post('/profil', [BuyerPortalController::class, 'updateProfile'])->name('profile.update');
    Route::get('/', [BuyerPortalController::class, 'overview'])->name('index');
    Route::get('/pemesanan/{booking}', [BuyerPortalController::class, 'booking'])->whereNumber('booking')->name('booking');
    Route::get('/pembayaran', [BuyerPortalController::class, 'payments'])->name('payments');
    Route::get('/screening', [BuyerPortalController::class, 'screenings'])->name('screenings');
});
