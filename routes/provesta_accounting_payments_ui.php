<?php

use App\Http\Controllers\AccountingPaymentUiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('app/accounting/payments')
    ->name('provesta.accounting.payments.')
    ->group(function (): void {
        Route::get('/', [AccountingPaymentUiController::class, 'index'])->name('index');
        Route::patch('/{payment}/verify', [AccountingPaymentUiController::class, 'verify'])
            ->whereNumber('payment')->name('verify');
        Route::patch('/{payment}/reject', [AccountingPaymentUiController::class, 'reject'])
            ->whereNumber('payment')->name('reject');
    });
