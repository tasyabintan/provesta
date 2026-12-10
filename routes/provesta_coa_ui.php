<?php

use App\Http\Controllers\ProvestaCoaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('app')->group(function (): void {
    Route::get('/coa', [ProvestaCoaController::class, 'index'])->name('provesta.coa.index');
    Route::post('/coa', [ProvestaCoaController::class, 'store'])->name('provesta.coa.store');
    Route::get('/coa/{account}/edit', [ProvestaCoaController::class, 'edit'])->whereNumber('account')->name('provesta.coa.edit');
    Route::patch('/coa/{account}', [ProvestaCoaController::class, 'update'])->whereNumber('account')->name('provesta.coa.update');
});
