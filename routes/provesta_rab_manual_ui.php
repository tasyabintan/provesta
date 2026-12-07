<?php

use App\Http\Controllers\RabManualUiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('app')->name('provesta.rab.')->group(function (): void {
    Route::get('/rab', [RabManualUiController::class, 'index'])->name('index');
    Route::post('/rab', [RabManualUiController::class, 'store'])->name('store');
    Route::get('/rab/{budget}', [RabManualUiController::class, 'show'])->whereNumber('budget')->name('show');
    Route::post('/rab/{budget}/details', [RabManualUiController::class, 'addDetail'])->whereNumber('budget')->name('details.store');
    Route::delete('/rab/{budget}/details/{detail}', [RabManualUiController::class, 'deleteDetail'])->whereNumber('budget')->whereNumber('detail')->name('details.destroy');
    Route::patch('/rab/{budget}/submit', [RabManualUiController::class, 'submit'])->whereNumber('budget')->name('submit');
    Route::get('/rab-realisasi', [RabManualUiController::class, 'realizations'])->name('realizations');
    Route::post('/rab-realisasi', [RabManualUiController::class, 'storeRealization'])->name('realizations.store');
    Route::get('/rab/{budget}/variance', [RabManualUiController::class, 'variance'])->whereNumber('budget')->name('variance');
});
