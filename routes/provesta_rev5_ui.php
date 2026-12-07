<?php

use App\Http\Controllers\ProvestaMaterialUiController;
use App\Http\Controllers\ProvestaJournalUiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('app')->group(function (): void {
    Route::get('/material', [ProvestaMaterialUiController::class, 'index'])->name('provesta.materials.index');
    Route::post('/material', [ProvestaMaterialUiController::class, 'store'])->name('provesta.materials.store');
    Route::patch('/material/{material}', [ProvestaMaterialUiController::class, 'update'])->whereNumber('material')->name('provesta.materials.update');
    Route::get('/jurnal-umum', [ProvestaJournalUiController::class, 'index'])->name('provesta.journals.index');
    Route::get('/jurnal-umum/ekspor-csv', [ProvestaJournalUiController::class, 'csv'])->name('provesta.journals.csv');
});
