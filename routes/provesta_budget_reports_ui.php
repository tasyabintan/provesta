<?php
use App\Http\Controllers\BudgetReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('app/laporan')->name('provesta.reports.')->group(function (): void {
    Route::get('/rab', [BudgetReportController::class, 'budgets'])->name('budgets');
    Route::get('/realisasi', [BudgetReportController::class, 'realizations'])->name('realizations');
    Route::get('/penyimpangan', [BudgetReportController::class, 'exceptions'])->name('exceptions');
});
