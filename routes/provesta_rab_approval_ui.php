<?php

use App\Http\Controllers\RabApprovalUiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('app')->name('provesta.rab.')->group(function (): void {
    Route::patch('/rab/{budget}/approve', [RabApprovalUiController::class, 'approve'])
        ->whereNumber('budget')->name('approve');
});
