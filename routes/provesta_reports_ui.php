<?php

use App\Http\Controllers\ManagementReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('app/laporan')->name('provesta.reports.')->group(function (): void {
    Route::get('/penjualan', [ManagementReportController::class, 'sales'])->name('sales');
    Route::get('/penerimaan', [ManagementReportController::class, 'receipts'])->name('receipts');
    Route::get('/cicilan', [ManagementReportController::class, 'installments'])->name('installments');
});
