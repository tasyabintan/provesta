<?php

use App\Http\Controllers\AccountingInstallmentUiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('app/accounting/installments')
    ->name('provesta.accounting.installments.')
    ->group(function (): void {
        Route::get('/', [AccountingInstallmentUiController::class, 'index'])->name('index');
        Route::get('/{booking}', [AccountingInstallmentUiController::class, 'show'])
            ->whereNumber('booking')->name('show');
    });
