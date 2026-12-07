<?php

use App\Http\Controllers\ProvestaAccountProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('app')->group(function (): void {
    Route::get('/profil-akun', [ProvestaAccountProfileController::class, 'show'])
        ->name('provesta.account.profile');
    Route::post('/profil-akun', [ProvestaAccountProfileController::class, 'update'])
        ->name('provesta.account.profile.update');
});
