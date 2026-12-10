<?php

use App\Http\Controllers\AccountingUiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('app/accounting')
    ->name('provesta.accounting.')
    ->group(function (): void {
        Route::get('/units', [AccountingUiController::class, 'units'])->name('units');
        Route::post('/units', [AccountingUiController::class, 'storeUnit'])->name('units.store');
        Route::patch('/units/{unit}', [AccountingUiController::class, 'updateUnit'])->name('units.update');
        Route::patch('/units/{unit}/image', [AccountingUiController::class, 'updateUnitImage'])->name('units.image');
        Route::get('/buyers', [AccountingUiController::class, 'buyers'])->name('buyers');
        Route::get('/screenings', [AccountingUiController::class, 'screenings'])->name('screenings');
        Route::get('/screenings/{screening}/detail', [AccountingUiController::class, 'screeningDetail'])->name('screenings.detail');
        Route::patch('/screenings/{screening}/review', [AccountingUiController::class, 'reviewScreening'])->name('screenings.review');
        Route::get('/bookings', [AccountingUiController::class, 'bookings'])->name('bookings');
    });
