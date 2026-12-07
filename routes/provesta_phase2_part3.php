<?php

use App\Http\Controllers\AiEstimateController;
use App\Http\Controllers\BudgetManagementController;
use App\Http\Controllers\RealizationManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('management')->group(function (): void {
    Route::get('/budgets', [BudgetManagementController::class, 'index']);
    Route::post('/budgets', [BudgetManagementController::class, 'store']);
    Route::get('/budgets/{budget}', [BudgetManagementController::class, 'show'])->whereNumber('budget');
    Route::post('/budgets/{budget}/details', [BudgetManagementController::class, 'addDetail'])->whereNumber('budget');
    Route::delete('/budgets/{budget}/details/{detail}', [BudgetManagementController::class, 'deleteDetail'])->whereNumber(['budget', 'detail']);
    Route::patch('/budgets/{budget}/submit', [BudgetManagementController::class, 'submit'])->whereNumber('budget');
    Route::patch('/budgets/{budget}/approve', [BudgetManagementController::class, 'approve'])->whereNumber('budget');
    Route::post('/budgets/{budget}/revisions', [BudgetManagementController::class, 'revise'])->whereNumber('budget');
    Route::post('/budgets/{budget}/ai-estimates', [AiEstimateController::class, 'store'])->whereNumber('budget');
    Route::patch('/budgets/{budget}/ai-estimates/{estimate}/review', [AiEstimateController::class, 'review'])->whereNumber(['budget', 'estimate']);
    Route::post('/realizations', [RealizationManagementController::class, 'store']);
    Route::get('/budgets/{budget}/variance', [RealizationManagementController::class, 'report'])->whereNumber('budget');
});
