<?php

use App\Http\Controllers\FinanceReadController;
use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/bookings/{booking}/installments', [InstallmentController::class, 'index'])->whereNumber('booking');
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::patch('/payments/{payment}/verify', [PaymentController::class, 'verify'])->whereNumber('payment');
    Route::get('/finance/budgets', [FinanceReadController::class, 'budgets']);
    Route::get('/finance/realizations', [FinanceReadController::class, 'realizations']);
    Route::get('/finance/journals', [FinanceReadController::class, 'journals']);
});
