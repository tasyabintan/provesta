<?php

use App\Http\Controllers\ProvestaUiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('app')->name('provesta.ui.')->group(function (): void {
    Route::get('/', [ProvestaUiController::class, 'dashboard'])->name('home');
    Route::get('/units', [ProvestaUiController::class, 'units'])->name('units');
    Route::get('/bookings', [ProvestaUiController::class, 'bookings'])->name('bookings');
    Route::get('/finance/{section}', [ProvestaUiController::class, 'finance'])->name('finance');
});
