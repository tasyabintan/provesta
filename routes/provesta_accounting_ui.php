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

        // Route baru untuk pembaruan status pembangunan unit
        Route::patch('/units/{unit}/construction-status', [AccountingUiController::class, 'updateConstructionStatus'])->name('units.construction-status');

        Route::get('/buyers', [AccountingUiController::class, 'buyers'])->name('buyers');

        Route::get('/screenings', [AccountingUiController::class, 'screenings'])->name('screenings');

        Route::get('/screenings/{screening}/detail', [AccountingUiController::class, 'screeningDetail'])->name('screenings.detail');

        Route::patch('/screenings/{screening}/review', [AccountingUiController::class, 'reviewScreening'])->name('screenings.review');

        Route::get('/bookings', [AccountingUiController::class, 'bookings'])->name('bookings');

    });


Route::middleware('auth')
    ->prefix('app/property-accounting')
    ->name('provesta.property.')
    ->group(function (): void {

        Route::get('/', [
            \App\Http\Controllers\PropertyAccountingController::class,
            'index'
        ])->name('index');

        Route::post('/projects/{project}/allocation', [
            \App\Http\Controllers\PropertyAccountingController::class,
            'saveAllocation'
        ])->name('allocation.store');

        Route::patch('/projects/{project}/allocation/approve', [
            \App\Http\Controllers\PropertyAccountingController::class,
            'approveAllocation'
        ])->name('allocation.approve');

        Route::post('/units/{unit}/finalize', [
            \App\Http\Controllers\PropertyAccountingController::class,
            'finalize'
        ])->name('finalize');

        Route::post('/bookings/{booking}/handover', [
            \App\Http\Controllers\PropertyAccountingController::class,
            'handover'
        ])->name('handover');
    });