<?php

use App\Http\Controllers\JournalDetailUiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])
    ->get('/app/finance/journals/{journal}', [JournalDetailUiController::class, 'show'])
    ->whereNumber('journal')
    ->name('provesta.ui.journals.show');
